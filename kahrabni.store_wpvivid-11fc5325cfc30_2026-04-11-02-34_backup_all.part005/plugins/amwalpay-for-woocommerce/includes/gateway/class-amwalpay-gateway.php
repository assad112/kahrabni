<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
class AmwalPayWcPayment extends WC_Payment_Gateway
{
    public $medthod_title;
    public $merchant_id;
    public $logo;
    public $live;
    public $complete_paid_order;
    public $secret_key;
    public $terminal_id;
    public $liveurl;
    public $amwal_supported_currencies;
    public $conversion_rates;
    public $debug;
    public $log_file;
    public $smartbox_url;
    public $webhook_url;
    public $apple_cert;
    public $payment_view;
    public $has_items;
    public $has_apple_pay;
    public $contact_info_type;
    public $applepay_button_positions;
    public function __construct()
    {
        $this->id = 'amwal';
        $this->supports = array('products', 'refunds');
        $this->method_title = esc_html__('Amwal Pay', 'amwalpay-for-woocommerce');
        $this->method_description = esc_html__('Amwal Payment Gateway for Oman  and supports all card and wallet payment', 'amwalpay-for-woocommerce');
        $this->has_fields = false;
        $this->init_settings();
        $this->init_form_fields();
        //fetch data from admin setting
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->logo = $this->get_option('logo');
        $this->live = $this->get_option('live');
        $this->complete_paid_order = $this->get_option('complete_paid_order');
        $this->secret_key = $this->get_option('secret_key');
        $this->merchant_id = $this->get_option('merchant_id');
        $this->terminal_id = $this->get_option('terminal_id');
        $this->amwal_supported_currencies = $this->get_option('amwal_supported_currencies');
        $this->conversion_rates = $this->get_option('conversion_rates');
        $this->debug = $this->get_option('debug') ? '1' : '0';
        $this->log_file = WC_LOG_DIR . 'amwalpay.log';

        $api_url = AmwalPay::getApiUrl($this->live);
        $this->smartbox_url = $api_url['smartbox'];
        $this->webhook_url = $api_url['webhook'];

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('wp_enqueue_scripts', array($this, 'amwal_scripts'));
        add_action(
            'template_redirect',
            function () {
                if (is_cart() && AmwalPay::sanitizeVar('smartbox') && AmwalPay::sanitizeVar('smartbox') === 'true') {
                    wp_safe_redirect(AmwalPay::amwalpay_get_checkout_url() . '?smartbox=true');
                    exit;
                }
            }
        );
        add_action('woocommerce_api_amwalpay_callback', array($this, 'callback'));
        add_action('woocommerce_api_amwalpay_cloud_notification', array($this, 'call_cloud_notification'));
    }

    public function is_available()
    {
        $available = parent::is_available() && $this->enabled === 'yes';
        error_log('Amwal Payment Gateway is_available: ' . ($available ? 'yes' : 'no'));
        return $available;
    }
    /**
     * Return the gateway's title.
     *
     * @return string
     */
    public function get_title()
    {
        return apply_filters('woocommerce_gateway_title', $this->title, $this->id);
    }
    /**
     * Return the gateway's icon.
     *
     * @return string
     */
    public function get_icon()
    {
        $icon = '<img id="amwal-logo" src="' . $this->logo . '"/>';
        return apply_filters('woocommerce_gateway_icon', $icon, $this->id);
    }

    //admin form fields or setting on wocommerce
    public function init_form_fields()
    {
        $this->form_fields = include AMPR_PLUGIN_PATH . 'includes/admin/settings.php';
    }

    /**
     *  There are no payment fields for amwal, but we want to show the description if set.
     **/
    public function payment_fields()
    {
        if ($this->description) {
            echo wp_kses_post(wpautop(esc_html($this->description)));
        }
    }

    /**
     * Process the payment and return the result
     **/
    public function process_payment($order_id)
    {
        $order = new WC_Order($order_id);
        $converted_total = AmwalPay::conversionToOmr($order, $this->amwal_supported_currencies, $this->conversion_rates);
        WC()->session->set('amount', $converted_total);
        WC()->session->set('ref_number', $order->get_id());
        $checkout_page_url = AmwalPay::amwalpay_get_checkout_url();
        $redirect_url = add_query_arg('smartbox', 'true', $checkout_page_url);
        if (AmwalPay::sanitizeVar('pay_for_order') === 'true') {
            $order_key = AmwalPay::sanitizeVar('key');
            if ($order && $order->get_order_key() === $order_key) {
                WC()->session->set('cancel_url', $order->get_checkout_payment_url());
                $redirect_url = add_query_arg('smartbox', 'true', $order->get_checkout_payment_url());
            } else {
                wc_add_notice(esc_html__('Sorry, this order is invalid and cannot be paid for.', 'amwalpay-for-woocommerce'), 'error');
                return array(
                    'result' => 'failure',
                );
            }
        }

        return array(
            'result' => 'success',
            'redirect' => $redirect_url,
        );
    }
    /**
     * Process the refund
     **/
    public function process_refund($order_id, $amount = null, $reason = '')
    {

        $order = wc_get_order($order_id);
        // Check if the order exists
        if (!$order) {
            return new WP_Error('invalid_order', esc_html__('Order not found.', 'amwalpay-for-woocommerce'));
        }

        $transaction_id = end(explode(' ', $order->get_transaction_id()));

        $transaction = AmwalPay::getByTransactionId($this->webhook_url, $transaction_id, $this->settings);
        if ($transaction->success === false) {
            return new WP_Error('error', esc_html__('Refund failed: ', 'amwalpay-for-woocommerce') . $transaction->errorList[0]);
        }

        if ($transaction->data->transactionActions->canVoid ?? false) {
            $voidResponse = AmwalPay::processVoidAndRefundTransaction($this->webhook_url, 'Execute/Void', $transaction_id, $amount, $this->settings);
            if ($voidResponse->success === false) {
                return new WP_Error('error', esc_html__('Refund failed: ', 'amwalpay-for-woocommerce') . $voidResponse->errorList[0]);
            }
            $this->can_refund_orders($order, $amount);
            return true;
        }

        if ($transaction->data->transactionActions->canRefund ?? false) {
            $refundResponse = AmwalPay::processVoidAndRefundTransaction($this->webhook_url, 'Execute/Refund', $transaction_id, $amount, $this->settings);
            if ($refundResponse->success === false) {
                return new WP_Error('error', esc_html__('Refund failed: ', 'amwalpay-for-woocommerce') . $refundResponse->errorList[0]);
            }
            $this->can_refund_orders($order, $amount);
            return true;
        }
        return new WP_Error('refund_not_supported', esc_html__('Neither refund nor void is allowed for this transaction.', 'amwalpay-for-woocommerce'));
    }

    public function can_refund_orders($order, $amount)
    {

        $order_total = $order->get_total();
        if ($amount < $order_total) {
            // Partial refund
            $msg = esc_html__('AmwalPay : Partial refund of ', 'amwalpay-for-woocommerce') . $amount;

        } elseif ($amount == $order_total) {
            // Full refund
            $msg = esc_html__('AmwalPay : Full refund of ', 'amwalpay-for-woocommerce') . $amount;
        }
        $order->add_order_note($msg);
        return $msg;
    }

    /*
    When transaction completed it is check the status
    is transaction completed or rejected
    */
    public function callback()
    {
        global $woocommerce;
        list($order_id, ) = explode('_', AmwalPay::sanitizeVar('merchantReference'));
        $order = new WC_Order($order_id);
        if (!$order) {
            wp_safe_redirect(AmwalPay::amwalpay_get_checkout_url() . '?error=' . esc_html__('Sorry, you are accessing wrong data', 'amwalpay-for-woocommerce'));
            exit();
        }
        $status = $order->get_status();
        if (!in_array($status, ['auto-draft', 'draft', 'pending', 'failed', 'on-hold'], true)) {
            wp_safe_redirect($order->get_checkout_order_received_url());
            exit();
        }

        $integrityParameters = [
            "amount" => AmwalPay::sanitizeVar('amount'),
            "currencyId" => AmwalPay::sanitizeVar('currencyId'),
            "customerId" => AmwalPay::sanitizeVar('customerId'),
            "customerTokenId" => AmwalPay::sanitizeVar('customerTokenId'),
            "merchantId" => $this->settings['merchant_id'],
            "merchantReference" => AmwalPay::sanitizeVar('merchantReference'),
            "responseCode" => AmwalPay::sanitizeVar('responseCode'),
            "terminalId" => $this->settings['terminal_id'],
            "transactionId" => AmwalPay::sanitizeVar('transactionId'),
            "transactionTime" => AmwalPay::sanitizeVar('transactionTime')
        ];

        AmwalPay::addLogs($this->debug, $this->log_file, esc_html__('Callback Response: ', 'amwalpay-for-woocommerce'), print_r($integrityParameters, 1));
        $this->save_card_token(AmwalPay::sanitizeVar('customerId'));

        $secureHashValue = AmwalPay::generateStringForFilter($integrityParameters, $this->settings['secret_key']);
        $integrityParameters['secureHashValue'] = $secureHashValue;
        $integrityParameters['secureHashValueOld'] = AmwalPay::sanitizeVar('secureHashValue');

        $info = 'Old Hash -- ' . AmwalPay::sanitizeVar('secureHashValue') . '  New Hash -- ' . $secureHashValue;
        AmwalPay::addLogs($this->debug, $this->log_file, $info);
        if ($secureHashValue != AmwalPay::sanitizeVar('secureHashValue')) {
            wp_safe_redirect(AmwalPay::amwalpay_get_checkout_url() . '?error=' . esc_html__('Sorry, you are accessing wrong data', 'amwalpay-for-woocommerce'));
            exit();
        }

        if (AmwalPay::sanitizeVar('applePayContactInfo')) {
            $this->update_billing_shipping_info_for_applepay($order, wp_unslash($_GET['applePayContactInfo']));
        }

        $info = "<br/>Transaction ID: " . AmwalPay::sanitizeVar('transactionId') . "<br/>Transaction Msg: <b style='color:DodgerBlue;'>" . AmwalPay::sanitizeVar('message') . "</b>";
        if (AmwalPay::sanitizeVar('responseCode') === '00') {

            $payRef = esc_html__('Payment Reference Number', 'amwalpay-for-woocommerce') . " " . AmwalPay::sanitizeVar('transactionId');
            $order->payment_complete($payRef);
            // Reduce stock levels
            $order->reduce_order_stock();
            // Remove cart
            $woocommerce->cart->empty_cart();
            if ($this->complete_paid_order == 'yes') {
                $order->update_status('completed');
            }
            $order->add_order_note(esc_html__('AmwalPay Payment has Successful', 'amwalpay-for-woocommerce') . $info);
            $redirect_url = $this->get_return_url($order);
        } else {
            // payment declined.
            $order->update_status('failed');
            $order->add_order_note(esc_html__('AmwalPay Payment has Failed', 'amwalpay-for-woocommerce') . $info);
            // Add error for the customer when we return back to the cart
            $redirect_url = AmwalPay::amwalpay_get_checkout_url() . '?error=' . esc_html__('Sorry, Your order has been failed.', 'amwalpay-for-woocommerce');
        }

        $order->save();
        // Redirect back to the last step in the checkout process
        wp_safe_redirect($redirect_url);
        exit();
    }
    public function call_cloud_notification()
    {
        $post_data = file_get_contents('php://input');
        $json_data = json_decode($post_data, true);


        $amwal = get_option('woocommerce_amwal_settings');
        $debug = $amwal['debug'] ? '1' : '0';
        $log_file = WC_LOG_DIR . 'amwalpay.log';

        AmwalPay::addLogs(
            $debug,
            $log_file,
            esc_html__('In Cloud Notification Response: ', 'amwalpay-for-woocommerce'),
            print_r($json_data, 1)
        );

        // Validate payload
        if (empty($json_data)) {
            AmwalPay::addLogs($debug, $log_file, 'Empty JSON data');
            return wp_send_json_error(['message' => 'Invalid payload'], 400);
        }

        // Validate Merchant & Terminal IDs
        if ($json_data['MerchantId'] != $amwal['merchant_id'] || $json_data['TerminalId'] != $amwal['terminal_id']) {
            AmwalPay::addLogs($debug, $log_file, 'Merchant/Terminal mismatch');
            return wp_send_json_error(['message' => 'Configuration mismatch'], 403);
        }

        // Extract order ID
        list($order_id, ) = explode('_', $json_data['MerchantReference']);
        $order = AmwalPay::getOrder($order_id);

        if (empty($order)) {
            AmwalPay::addLogs($debug, $log_file, 'Order not found: ' . $order_id);
            return wp_send_json_error(['message' => 'Order not found'], 404);
        }

        $status = $order->get_status();
        if (!in_array($status, ['auto-draft', 'draft', 'pending', 'failed', 'on-hold'], true)) {
            AmwalPay::addLogs($debug, $log_file, "Cannot change status of order: $order_id");
            return wp_send_json_error(['message' => "Cannot change status of order: $order_id"], 409);
        }

        $integrityParameters = [
            "Amount" => $json_data['Amount'],
            "AuthorizationDateTime" => $json_data['AuthorizationDateTime'],
            "CurrencyId" => $json_data['CurrencyId'],
            "DateTimeLocalTrxn" => $json_data['DateTimeLocalTrxn'],
            "MerchantId" => $amwal['merchant_id'],
            "MerchantReference" => $json_data['MerchantReference'],
            "Message" => $json_data['Message'],
            "PaidThrough" => $json_data['PaidThrough'],
            "ResponseCode" => $json_data['ResponseCode'],
            "SystemReference" => $json_data['SystemReference'],
            "TerminalId" => $amwal['terminal_id'],
            "TxnType" => $json_data['TxnType'],
        ];

        $secureHashValue = AmwalPay::generateStringForFilter($integrityParameters, $amwal['secret_key']);
        $integrityParameters['secureHashValue'] = $secureHashValue;
        $integrityParameters['secureHashValueOld'] = $json_data['SecureHash'];

        AmwalPay::addLogs($debug, $log_file, 'Calculated Hash: ', print_r($integrityParameters, 1));
        if ($secureHashValue != $json_data['SecureHash']) {
            AmwalPay::addLogs($debug, $log_file, 'Invalid Hash');
            return wp_send_json_error(['message' => 'Invalid Hash'], 403);
        }
        if (isset($json_data['ApplePayShippingAndBillingInfo'])) {
            $this->update_billing_shipping_info_for_applepay($order, $json_data['ApplePayShippingAndBillingInfo']);
        }
        // Extra info
        $info = "<br/>Transaction ID: {$json_data['SystemReference']}<br/>Transaction done by: {$json_data['PaidThrough']} </br>Transaction Msg: <b style='color:DodgerBlue;'>{$json_data['Message']}</b>";

        if ($json_data['ResponseCode'] === '00') {
            // Success
            $note = __('AmwalPay Payment Successful', 'amwalpay-for-woocommerce');
            $order->add_order_note($note . $info);

            if ($amwal->complete_paid_order === 'yes') {
                $order->update_status('completed');
            }

            $order->payment_complete(
                esc_html__('Payment Reference Number', 'amwalpay-for-woocommerce') . " " . $json_data['SystemReference']
            );

            AmwalPay::addLogs($debug, $log_file, "Order #$order_id marked as paid");
        } else {
            // Failed
            $note = __('AmwalPay Payment Failed', 'amwalpay-for-woocommerce');
            $order->update_status('failed');
            $order->add_order_note($note . $info);

            AmwalPay::addLogs($debug, $log_file, "Order #$order_id marked as failed");
        }

        return wp_send_json_success([
            'order_id' => $order_id,
            'status' => $order->get_status(),
            'message' => 'Order updated successfully',
        ]);
    }
    public function update_billing_shipping_info_for_applepay($order, $applePayContactInfo)
    {
        $cleanData = sanitize_text_field($applePayContactInfo);
        $data = json_decode(stripslashes($cleanData), true);

        if (!is_array($data)) {
            return;
        }
        $data = AmwalPay::lcfirst_keys($data);
        // Extract billing and shipping info
        $billing_data = $data['billingAddress'] ?? [];
        $shipping_data = $data['shippingAddress'] ?? [];

        // 🔹 Get available email (fallback logic)
        $billing_email = $billing_data['emailAddress'] ?? '';
        $shipping_email = $shipping_data['emailAddress'] ?? '';

        // If one is empty, use the other
        if (empty($billing_email) && !empty($shipping_email)) {
            $billing_email = $shipping_email;
        } elseif (empty($shipping_email) && !empty($billing_email)) {
            $shipping_email = $billing_email;
        }

        // 🔹 Billing address
        if (!empty($billing_data)) {
            $billing = [
                'email' => $billing_email ?: 'NA',
                'first_name' => $billing_data['givenName'] ?? 'NA',
                'last_name' => $billing_data['familyName'] ?? 'NA',
                'address_1' => $billing_data['addressLines'][0] ?? '',
                'phone' => $billing_data['phoneNumber'] ?? '',
                'city' => $billing_data['locality'] ?? '',
                'country' => $billing_data['country'] ?? '',
                'state' => $billing_data['administrativeArea'] ?? '',
                'postcode' => $billing_data['postalCode'] ?? '',
            ];

            $order->set_address($billing, 'billing');
        }

        // 🔹 Shipping address
        if (!empty($shipping_data)) {
            $shipping = [
                'email' => $shipping_email ?: 'NA',
                'first_name' => $shipping_data['givenName'] ?? 'NA',
                'last_name' => $shipping_data['familyName'] ?? 'NA',
                'address_1' => $shipping_data['addressLines'][0] ?? '',
                'phone' => $shipping_data['phoneNumber'] ?? '',
                'city' => $shipping_data['locality'] ?? '',
                'country' => $shipping_data['country'] ?? '',
                'state' => $shipping_data['administrativeArea'] ?? '',
                'postcode' => $shipping_data['postalCode'] ?? '',
            ];

            $order->set_address($shipping, 'shipping');
        }
        if ($order->get_status() === 'auto-draft' || $order->get_status() === 'draft') {
            $order->set_status('pending');
            $order->save();
        }
    }
    public function save_card_token($customerTokenId)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'amwalpay_cards_token';
        if (is_user_logged_in()) {
            if (!empty($customerTokenId) && $customerTokenId !== 'null') {
                $current_user = wp_get_current_user();
                $user_id = $current_user->ID;
                $user_email = $current_user->user_email;
                AmwalPay::addLogs($this->debug, $this->log_file, ' Customer save Card Token , for User -- ' . $user_email, wp_json_encode($customerTokenId));

                $token = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}amwalpay_cards_token WHERE user_id = %d and merchant_id = %s and environment = %s",
                        $user_id,
                        $this->settings['merchant_id'],
                        $this->settings['live']
                    ),
                    OBJECT
                );
                if (!$token) {
                    $wpdb->insert(
                        $table_name,
                        array(
                            'user_id' => $user_id,
                            'token' => $customerTokenId,
                            'merchant_id' => $this->settings['merchant_id'],
                            'environment' => $this->settings['live']
                        )
                    );
                } else {
                    $wpdb->update(
                        $table_name,
                        array(
                            'token' => $customerTokenId,
                        ),
                        array(
                            'user_id' => $user_id,
                            'merchant_id' => $this->settings['merchant_id'],
                            'environment' => $this->settings['live']
                        )
                    );
                }
            }
        }
    }
    public function amwal_scripts()
    {
        if (is_checkout()) {
            wp_enqueue_script('smartbox-url-js', $this->smartbox_url, array(), AMPR_VERSION, true);
            wp_enqueue_style('amwal-css', plugins_url(AMPR_PLUGIN_NAME) . '/assets/css/amwal.css', array(), AMPR_VERSION);
            wp_enqueue_script('amwal-error-massege', plugins_url(AMPR_PLUGIN_NAME) . '/assets/js/error_massege.js', array('jquery'), AMPR_VERSION, true);
            wp_enqueue_script('amwal-unified_script', plugins_url(AMPR_PLUGIN_NAME) . '/assets/js/configure.js', array('jquery'), AMPR_VERSION, true);
            if (
                (isset($this->settings['has_apple_pay']) && $this->settings['has_apple_pay'] == 'yes') && (isset($this->settings['payment_view']) && in_array($this->settings['payment_view'], [1, 2])) &&
                (isset($this->settings['enabled']) && $this->settings['enabled'] == 'yes') && !WC()->cart->is_empty() && AmwalPay::sanitizeVar('smartbox') === null
            ) {
                wp_enqueue_script('amwal-apple-pay', plugins_url(AMPR_PLUGIN_NAME) . '/assets/js/apple_pay.js', array('jquery'), AMPR_VERSION, true);
                wp_localize_script(
                    'amwal-apple-pay',
                    'amp_apple_pay',
                    array(
                        'appleJsonData' => AmwalPay::apple_pay_data($this->settings),
                        'callback' => add_query_arg(array('wc-api' => 'amwalpay_callback'), home_url()),
                        'apple_pay_nonce' => wp_create_nonce('amwal_apple_pay_checkout'),
                        'product_id' => is_product() ? get_the_ID() : 0,
                        'ajax_url' => admin_url('admin-ajax.php'),
                        'position' => isset($this->settings['applepay_button_positions']) ? $this->settings['applepay_button_positions'] : 1,
                    )
                );
            }
            if (AmwalPay::sanitizeVar('smartbox') == 'true') {
                wp_enqueue_script('smart-box-js', plugins_url(AMPR_PLUGIN_NAME) . '/assets/js/smart_box.js', array('jquery'), AMPR_VERSION, true);

                wp_localize_script(
                    'smart-box-js',
                    'sm',
                    array(
                        'jsonData' => AmwalPay::excuse_hook_javascript(WC()->session->get('amount'), $this->settings, WC()->session->get('ref_number')),
                        'callback' => add_query_arg(array('wc-api' => 'amwalpay_callback'), home_url()),
                        'cancel_url' => AmwalPay::sanitizeVar('pay_for_order') === 'true' ? WC()->session->get('cancel_url') ?: AmwalPay::amwalpay_get_checkout_url() : AmwalPay::amwalpay_get_checkout_url(),
                        'payment_view' => $this->settings['payment_view']
                    )
                );
            }
        }
    }
}