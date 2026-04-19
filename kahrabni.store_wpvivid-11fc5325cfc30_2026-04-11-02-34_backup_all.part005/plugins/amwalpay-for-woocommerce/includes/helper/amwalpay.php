<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
class AmwalPay
{
    public static function HttpRequest($apiPath, $data = array())
    {
        try {
            $args = array(
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'User-Agent' => self::sanitizeVar('HTTP_USER_AGENT', 'SERVER')
                ),
                'body' => wp_json_encode($data),
                'method' => 'POST',
                'data_format' => 'body',
                'timeout' => 15,
            );

            $response = wp_remote_post($apiPath, $args);

            if (is_wp_error($response)) {
                throw new Exception('HTTP request error: ' . $response->get_error_message());
            }

            $body = wp_remote_retrieve_body($response);

            return json_decode($body, false);
        } catch (\Exception $e) {
            WC_Admin_Settings::add_error($e->getMessage());
        }
    }
    public static function create_amwalpay_cards_token_table()
    {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}amwalpay_cards_token (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			token varchar(56) DEFAULT '' NOT NULL,
            merchant_id varchar(56) DEFAULT '' NOT NULL,
			environment varchar(56) DEFAULT '' NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id)
		) $charset_collate;";
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    public static function getOrder($orderId)
    {
        if (function_exists('wc_get_order')) {
            $order = wc_get_order($orderId);
        } else {
            $order = new WC_Order($orderId);
        }
        if (empty($order)) {
            AmwalPay::addLogs('1', WC_LOG_DIR . 'amwalpay.log', esc_html__('can not verify order', 'amwalpay-for-woocommerce'));
            die('can not verify order');
        }
        return $order;
    }
    public static function amwalpay_get_checkout_url()
    {

        // WooCommerce checkout page ID
        $checkout_page_id = wc_get_page_id('checkout');
        // Case 1: Checkout page is properly set
        if ($checkout_page_id && $checkout_page_id > 0) {
            return wc_get_checkout_url();
        }

        // Case 2: Checkout page is NOT set → use Cart page URL
        $cart_page_id = wc_get_page_id('cart');

        if ($cart_page_id && $cart_page_id > 0) {
            $cart_url = get_permalink($cart_page_id);
            // WooCommerce checkout endpoint
            $endpoint = $cart_url;

            return $endpoint;
        }

        // Fallback (rare)
        return wc_get_checkout_url();
    }
    public static function excuse_hook_javascript($amount, $setting, $order_id)
    {
        $locale = get_locale(); // Get the current language locale
        $currentDate = new DateTime();
        $datetime = $currentDate->format('YmdHis');
        $refNumber = $order_id . '_' . $currentDate->format('ymds');
        // if $locale content en make $locale = "en"
        if (strpos($locale, 'en') !== false) {
            $locale = "en";
        } else {
            $locale = "ar";
        }
        $has_items = isset($setting['has_items']) ? $setting['has_items'] : 'no';
        $items = null;
        if ($has_items == 'yes') {
            $items = self::getInvoiceItems($order_id, $setting['amwal_supported_currencies'], $setting['conversion_rates']);
            $amount = $items['total'];

        }
        $sessionToken = self::getUserTokens($setting);
        // Generate secure hash
        $SecureHash = self::generateString(
            $amount,
            512,
            $setting['merchant_id'],
            $refNumber,
            $setting['terminal_id'],
            $setting['secret_key'],
            $datetime,
            $sessionToken
        );
        $urls = (isset($setting['payment_view']) && in_array($setting['payment_view'], [1, 2]))
            ? ['', '']
            : [add_query_arg(['wc-api' => 'amwalpay_callback'], home_url()), self::amwalpay_get_checkout_url()];

        list($returnUrl, $cancelUrl) = $urls;

        $data = [
            'AmountTrxn' => "$amount",
            'MerchantReference' => "$refNumber",
            'MID' => $setting['merchant_id'],
            'TID' => $setting['terminal_id'],
            'CurrencyId' => 512,
            'LanguageId' => $locale,
            'SecureHash' => $SecureHash,
            'TrxDateTime' => $datetime,
            'PaymentViewType' => (isset($setting['payment_view']) && in_array($setting['payment_view'], [1, 2])) ? $setting['payment_view'] : 1,
            'RequestSource' => 'Checkout_WooCommerce',
            'SessionToken' => $sessionToken,
            'ReturnUrl' => $returnUrl,
            'CancelUrl' => $cancelUrl,
            'ContactInfoType' => isset($setting['contact_info_type']) ? $setting['contact_info_type'] : '1'
        ];
        if (!empty($items)) {
            $data['OrderItems'] = $items['items'];
        }
        $jsonData = wp_json_encode($data);
        AmwalPay::addLogs($setting['debug'] ? '1' : '0', WC_LOG_DIR . 'amwalpay.log', esc_html__('Payment Request: ', 'amwalpay-for-woocommerce'), print_r($data, 1));
        return $jsonData;
    }
    public static function getInvoiceItems($order_id, $amwal_supported_currencies = array(), $conversion_rates = '')
    {
        $Items = array();
        $order = wc_get_order($order_id);
        $order = new WC_Order($order_id);
        if (!$order) {
            return $Items;
        }
        $amount = 0;
        // ✅ Get conversion rate
        $order_currency = $order->get_currency();
        $rates = explode(',', $conversion_rates);
        $conversion_rate = 1; // default no conversion

        if (is_array($amwal_supported_currencies) && !empty($amwal_supported_currencies)) {
            $index = array_search($order_currency, $amwal_supported_currencies);
            if ($index !== false && isset($rates[$index])) {
                $conversion_rate = floatval($rates[$index]);
            }
        }

        // -----------------------------
        // Product items
        // -----------------------------
        foreach ($order->get_items() as $item) {

            $itemName = self::amwalpay_sanitize_string($item->get_name());
            $itemSubtotalPrice = $order->get_line_subtotal($item, false);
            $quantity = $item->get_quantity();

            if (!is_numeric($itemSubtotalPrice)) {
                return $Items;
            }

            $itemPrice = $quantity > 0 ? $itemSubtotalPrice / $quantity : 0;

            // ✅ Apply conversion
            $itemPrice = round($itemPrice * $conversion_rate, 3);
            $amount += $itemPrice * $quantity;

            $Items[] = array(
                'Name' => $itemName,
                'DescriptionTwo' => 'Quantity: ' . $quantity,
                'Price' => 'OMR ' . $itemPrice,
            );
        }

        // -----------------------------
        // Shipping
        // -----------------------------
        if ($order->get_shipping_total() > 0) {
            $rateLabel = self::amwalpay_sanitize_string($order->get_shipping_method());
            $shipping = round($order->get_shipping_total() * $conversion_rate, 3);
            $amount += $shipping;

            $Items[] = array(
                'Name' => $rateLabel,
                'DescriptionTwo' => 'Quantity: 1',
                'Price' => 'OMR ' . $shipping,
            );
        }

        // -----------------------------
        // Discounts
        // -----------------------------
        if ($order->get_discount_total() > 0) {
            $discount = round($order->get_discount_total() * $conversion_rate, 3);
            $amount -= $discount;

            $Items[] = array(
                'Name' => __('Discount', 'amwalpay-for-woocommerce'),
                'DescriptionTwo' => 'Quantity: 1',
                'Price' => 'OMR ' . -$discount,
            );
        }

        // -----------------------------
        // Fees
        // -----------------------------
        foreach ($order->get_items('fee') as $item_fee) {
            $feeTotal = round($item_fee->get_total() * $conversion_rate, 3);
            $amount += $feeTotal;
            $itemFee = self::amwalpay_sanitize_string($item_fee->get_name());
            $Items[] = array(
                'Name' => $itemFee,
                'DescriptionTwo' => 'Quantity: 1',
                'Price' => 'OMR ' . $feeTotal,
            );
        }

        // -----------------------------
        // Gift Cards
        // -----------------------------
        foreach ($order->get_items('pw_gift_card') as $line) {
            $giftAmount = round((float) $line->get_amount() * $conversion_rate, 3);
            $amount -= $giftAmount;

            $Items[] = array(
                'Name' => __('Gift Card', 'amwalpay-for-woocommerce'),
                'DescriptionTwo' => 'Quantity: 1',
                'Price' => 'OMR ' . -$giftAmount,
            );
        }

        // -----------------------------
        // Tax
        // -----------------------------
        if ($order->get_total_tax() > 0) {
            $tax = round($order->get_total_tax() * $conversion_rate, 3);
            $amount += $tax;

            $Items[] = array(
                'Name' => __('Tax', 'amwalpay-for-woocommerce'),
                'DescriptionTwo' => 'Quantity: 1',
                'Price' => 'OMR ' . $tax,
            );
        }

        return array(
            'items' => $Items,
            'total' => $amount
        );
    }
    public static function apple_pay_data($setting)
    {
        $locale = get_locale(); // Get the current language locale
        $currentDate = new DateTime();
        $datetime = $currentDate->format('YmdHis');

        // if $locale content en make $locale = "en"
        if (strpos($locale, 'en') !== false) {
            $locale = "en";
        } else {
            $locale = "ar";
        }

        $urls = (isset($setting['payment_view']) && in_array($setting['payment_view'], [1, 2]))
            ? ['', '']
            : [add_query_arg(['wc-api' => 'amwalpay_callback'], home_url()), wc_get_checkout_url()];

        list($returnUrl, $cancelUrl) = $urls;
        $data = (object) [
            'MID' => $setting['merchant_id'],
            'TID' => $setting['terminal_id'],
            'CurrencyId' => 512,
            'LanguageId' => $locale,
            'TrxDateTime' => $datetime,
            'PaymentViewType' => 1,
            'RequestSource' => 'Checkout_WooCommerce',
            'SessionToken' => '',
            'ReturnUrl' => $returnUrl,
            'CancelUrl' => $cancelUrl,
            'ApplePayElementId' => 'apple_pay_button',
            'RequiredBillingContactFields' => ["postalAddress", "name", "email", "phone"],
            'RequiredShippingContactFields' => ["postalAddress", "name", "email", "phone"]
        ];

        $jsonData = wp_json_encode($data);
        return $jsonData;
    }
    public static function getUserTokens($setting)
    {
        $token = '';
        if (is_user_logged_in()) {
            global $wpdb;
            $current_user = wp_get_current_user();
            $user_id = $current_user->ID;
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}amwalpay_cards_token WHERE user_id = %d and merchant_id = %s and environment = %s",
                    $user_id,
                    $setting['merchant_id'],
                    $setting['live']
                ),
                OBJECT
            );
            if ($results) {
                $api_url = self::getApiUrl($setting['live']);
                $data['customerId'] = $results[0]->token;
                $data['merchantId'] = $setting['merchant_id'];
                $data['secureHashValue'] = self::generateStringForFilter($data, $setting['secret_key']);

                $webhook_url = $api_url['webhook'];
                $sessionTokenRes = self::HttpRequest($webhook_url . 'Customer/GetSmartboxDirectCallSessionToken', $data);
                AmwalPay::addLogs($setting['debug'] ? '1' : '0', WC_LOG_DIR . 'amwalpay.log', 'In api Customer/GetSmartboxDirectCallSessionToken: ', print_r($sessionTokenRes, 1));
                if (isset($sessionTokenRes) && isset($sessionTokenRes->data) && isset($sessionTokenRes->data->sessionToken)) {
                    $token = $sessionTokenRes->data->sessionToken;
                }
            }
        }
        return $token;
    }
    public static function getByTransactionId($webhook_url, $transaction_id, $setting)
    {
        $data['merchantId'] = $setting['merchant_id'];
        $data['transactionId'] = $transaction_id;
        $data['secureHashValue'] = self::generateStringForFilter($data, $setting['secret_key']);
        $GetByTransactionIdRes = self::HttpRequest($webhook_url . 'Transaction/GetByTransactionId', $data);
        AmwalPay::addLogs('1', WC_LOG_DIR . 'amwalpay.log', 'In api Transaction/GetByTransactionId: ', print_r($GetByTransactionIdRes, 1));
        return $GetByTransactionIdRes;
    }
    public static function processVoidAndRefundTransaction($webhook_url, $api, $transaction_id, $amount, $setting)
    {
        $currentDate = new DateTime();
        $datetime = $currentDate->format('Y-m-d\TH:i:s.v\Z');
        $data['amount'] = $amount;
        $data['currencyCode'] = 512;
        $data['merchantId'] = $setting['merchant_id'];
        $data['requestDateTime'] = $datetime;
        $data['terminalId'] = $setting['terminal_id'];
        $data['transactionId'] = $transaction_id;
        $data['transactionIdentifierType'] = 2;
        $data['transactionIdentifierValue'] = $transaction_id;
        $data['secureHashValue'] = self::generateStringForFilter($data, $setting['secret_key']);
        $RefundRes = self::HttpRequest($webhook_url . $api, $data);
        AmwalPay::addLogs('1', WC_LOG_DIR . 'amwalpay.log', 'In api ' . $api . ': ', print_r($RefundRes, 1));
        return $RefundRes;
    }
    public static function conversionToOmr($order, $amwal_supported_currencies, $conversion_rates)
    {
        $order_currency = $order->get_currency();
        $supported_currencies = $amwal_supported_currencies; // array
        $rates = explode(',', $conversion_rates); // convert to array
        $conversion_rate = 1; // default is 1: no conversion
        if (is_array($supported_currencies) && !empty($supported_currencies)) {
            $index = array_search($order_currency, $supported_currencies);
            if ($index !== false && isset($rates[$index])) {
                $conversion_rate = floatval($rates[$index]);
            }
        }
        // ✅ Now use $conversion_rate to calculate the converted total
        $converted_total = round($order->get_total() * $conversion_rate, 3);
        return $converted_total;
    }
    public static function amwalpay_sanitize_string($string)
    {
        $string = preg_replace('/[^\p{L}\p{N}\s]/u', '', $string);
        return $string ?: 'Item';
    }
    /**
     * Normalize array keys (make first letter lowercase recursively)
     */
    public static function lcfirst_keys($array)
    {
        $newArray = [];
        foreach ($array as $key => $value) {
            $newKey = is_string($key) ? lcfirst($key) : $key;
            $newArray[$newKey] = is_array($value) ? self::lcfirst_keys($value) : $value;
        }
        return $newArray;
    }
    public static function generateString(
        $amount,
        $currencyId,
        $merchantId,
        $merchantReference,
        $terminalId,
        $hmacKey,
        $trxDateTime,
        $sessionToken
    ) {

        $string = "Amount={$amount}&CurrencyId={$currencyId}&MerchantId={$merchantId}&MerchantReference={$merchantReference}&RequestDateTime={$trxDateTime}&SessionToken={$sessionToken}&TerminalId={$terminalId}";
        $sign = self::encryptWithSHA256($string, $hmacKey);
        return strtoupper($sign);
    }
    public static function getApiUrl($env)
    {
        if ($env == "prod") {
            return ['smartbox' => 'https://checkout.amwalpg.com/js/SmartBox.js?v=1.1', 'webhook' => 'https://webhook.amwalpg.com/'];
        } else if ($env == "uat") {
            return ['smartbox' => 'https://test.amwalpg.com:7443/js/SmartBox.js?v=1.1', 'webhook' => 'https://test.amwalpg.com:14443/'];
        } else if ($env == "sit") {
            return ['smartbox' => 'https://test.amwalpg.com:19443/js/SmartBox.js?v=1.1', 'webhook' => 'https://test.amwalpg.com:24443/'];
        }
    }
    public static function getWooCurrencies()
    {
        $currency_code_options = get_woocommerce_currencies();
        foreach ($currency_code_options as $code => $name) {
            if ($code === 'OMR') {
                unset($currency_code_options[$code]); // ❌ Remove OMR
                continue;
            }
            $currency_code_options[$code] = $name . ' (' . get_woocommerce_currency_symbol($code) . ') — ' . esc_html($code);
        }
        return $currency_code_options;
    }
    public static function encryptWithSHA256($input, $hexKey)
    {
        // Convert the hex key to binary
        $binaryKey = hex2bin($hexKey);
        // Calculate the SHA-256 hash using hash_hmac
        $hash = hash_hmac('sha256', $input, $binaryKey);
        return $hash;
    }
    public static function generateStringForFilter(
        $data,
        $hmacKey

    ) {
        // Convert data array to string key value with and sign
        $string = '';
        foreach ($data as $key => $value) {
            $string .= $key . '=' . ($value === "null" || $value === "undefined" ? '' : $value) . '&';
        }
        $string = rtrim($string, '&');
        // Generate SIGN
        $sign = self::encryptWithSHA256($string, $hmacKey);
        return strtoupper($sign);
    }
    public static function sanitizeVar($name, $global = 'GET')
    {
        if (isset($GLOBALS['_' . $global][$name])) {
            if (is_array($GLOBALS['_' . $global][$name])) {
                return $GLOBALS['_' . $global][$name];
            }
            return htmlspecialchars($GLOBALS['_' . $global][$name], ENT_QUOTES);
        }
        return null;
    }
    public static function addLogs($debug, $file, $note, $data = false)
    {
        if (is_bool($data)) {
            ('1' === $debug) ? error_log(PHP_EOL . gmdate('d.m.Y h:i:s') . ' - ' . $note, 3, $file) : false;
        } else {
            ('1' === $debug) ? error_log(PHP_EOL . gmdate('d.m.Y h:i:s') . ' - ' . $note . ' -- ' . json_encode($data), 3, $file) : false;
        }
    }

}