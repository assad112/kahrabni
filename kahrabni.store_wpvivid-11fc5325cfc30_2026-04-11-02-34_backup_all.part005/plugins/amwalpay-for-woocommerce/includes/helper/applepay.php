<?php
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
// Create or update the apple association file when settings are saved
add_action('update_option_woocommerce_amwal_settings', 'amwalpay_create_apple_association_file_on_save', 10, 2);
function amwalpay_create_apple_association_file_on_save($old_value, $new_value)
{
    global $wp_filesystem;
    // Run only in admin to prevent accidental overwrite on frontend
    if (!is_admin()) {
        return;
    }

    if (!$wp_filesystem) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
    }
    $apple_cert = isset($new_value['apple_cert']) ? trim(wp_kses_post($new_value['apple_cert'])) : '';
    // Build the path safely
    $root_path = trailingslashit(ABSPATH);
    $wellknown_path = $root_path . '.well-known/';
    $apple_file = $wellknown_path . 'apple-developer-merchantid-domain-association.txt';

    // Ensure directory exists
    if (!$wp_filesystem->is_dir(dirname($wellknown_path))) {
        $wp_filesystem->mkdir($directory);
    }

    // Check write permissions before writing
    if (!$wp_filesystem->is_writable($wellknown_path)) {
        error_log("[AmwalPay] Cannot write to $wellknown_path. Check permissions.");
        AmwalPay::addLogs('1', WC_LOG_DIR . 'amwalpay.log', "[AmwalPay] Cannot write to $wellknown_path. Check permissions.");
        return;
    }

    if (empty($apple_cert)) {
        // Remove file if no content is provided
        if ($wp_filesystem->exists($apple_file)) {
            $wp_filesystem->delete($apple_file);
        }
    } else {
        // Always write the file (not just when content changes)
        $wp_filesystem->put_contents($apple_file, $apple_cert, FS_CHMOD_FILE);
    }
}
// Display Apple Pay button before place order button
add_action('woocommerce_review_order_before_submit', function () {
    $amwal = get_option('woocommerce_amwal_settings');
    if (is_checkout() && (isset($amwal['has_apple_pay']) && $amwal['has_apple_pay'] == 'yes') && (isset($amwal['applepay_button_positions']) && $amwal['applepay_button_positions'] === '2')) {

        ?>

        <div id="amwal-applepay-after-placeorder">
            <div id="place_order_apple_pay_button"></div>
        </div>
        <?php
    }
});
// AJAX handler for processing Apple Pay
add_action('wp_ajax_amwalpay_process_apple_pay', 'amwalpay_process_apple_pay');
add_action('wp_ajax_nopriv_amwalpay_process_apple_pay', 'amwalpay_process_apple_pay');
function amwalpay_process_apple_pay()
{
    // Ensure AJAX security check is performed
    check_ajax_referer('amwal_apple_pay_checkout', 'security');

    $billing_data = AmwalPay::sanitizeVar('billing_data', 'POST');
    $total_amount = AmwalPay::sanitizeVar('total_amount', 'POST');
    $apple_data = AmwalPay::sanitizeVar('apple_data', 'POST');
    $product_id = intval($_POST['product_id']);

    if (!$billing_data || !$total_amount || !$apple_data) {

        wp_send_json_error(['success' => 0]);
        return;
    }

    $amwalOptions = get_option('woocommerce_amwal_settings');
    $merchant_id = $amwalOptions['merchant_id'] ?? '';
    $terminal_id = $amwalOptions['terminal_id'] ?? '';
    $secret_key = $amwalOptions['secret_key'] ?? '';
    $debug = !empty($amwalOptions['debug']) ? '1' : '0';
    $conversion_rates = $amwalOptions['conversion_rates'] ?? '';
    $supported_currencies = $amwalOptions['amwal_supported_currencies'] ?? '';

    $billing_data = wc_clean($billing_data);
    $billing = [
        'email' => $billing_data['email'] ?? 'apple-pay@customer.com',
        'first_name' => $billing_data['first_name'] ?? 'NA',
        'last_name' => $billing_data['last_name'] ?? 'NA',
        'address_1' => $billing_data['address'] ?? '',
        'phone' => $billing_data['phone'] ?? '',
        'city' => $billing_data['city'] ?? '',
        'country' => $billing_data['country'] ?? '',
        'state' => $billing_data['state'] ?? '',
        'postcode' => $billing_data['postcode'] ?? '',
    ];

    // Recalculate shipping and totals to populate packages based on the set address
    WC()->cart->calculate_shipping();
    WC()->cart->calculate_totals();

    try {
        $order_id = WC()->session->get('amwal_order_id');
        $order = $order_id ? wc_get_order($order_id) : false;
        // 🟢 Create or update order 
        if (
            !$order ||
            !$order->get_id() ||
            $order->has_status(['processing', 'completed']) ||
            $order->get_currency() !== get_woocommerce_currency()
        ) {
            // Create new order if missing or already paid
            $order = wc_create_order();
            WC()->session->set('amwal_order_id', $order->get_id());
        } else {
            //Clear existing items, fees, etc. before updating
            foreach ($order->get_items() as $item_id => $item) {
                $order->remove_item($item_id);
            }
            foreach ($order->get_fees() as $fee_id => $fee) {
                $order->remove_item($fee_id);
            }
            // Ensure shipping methods are cleared as well
            foreach ($order->get_shipping_methods() as $ship_id => $ship) {
                $order->remove_item($ship_id);
            }
        }
        if (WC()->cart->is_empty()) {
            wp_send_json_error(['message' => esc_html__('Empty cart', 'amwalpay-for-woocommerce')]);
        }
        // 🛒 Add products
        $cart = WC()->cart->get_cart();

        if ($product_id) {
            $order->add_product(wc_get_product($product_id), 1);
        } elseif (!empty($cart)) {
            foreach ($cart as $item) {
                $order->add_product(wc_get_product($item['product_id']), $item['quantity'], [
                    'subtotal' => $item['line_subtotal'],
                    'total' => $item['line_total'],
                ]);
            }
        }

        // Apply coupons & fees
        foreach (WC()->cart->get_applied_coupons() as $coupon_code) {
            $order->apply_coupon(new WC_Coupon($coupon_code));
        }
        $fees = WC()->cart->get_fees();
        foreach ($fees as $fee) {
            $order->add_fee([
                'name' => $fee->name,
                'amount' => $fee->amount,
                'tax_class' => $fee->taxable ? $fee->tax_class : '',
            ]);
        }

        // Add taxes to the order
        $cart_taxes = WC()->cart->get_cart_contents_taxes(); // Cart item taxes
        $shipping_taxes = WC()->cart->get_shipping_taxes();  // Shipping taxes

        // Combine taxes
        $all_taxes = array_replace_recursive($cart_taxes, $shipping_taxes);

        foreach ($all_taxes as $tax_rate_id => $tax_amount) {
            if ($tax_amount > 0) {
                $tax_item = new WC_Order_Item_Tax();
                $tax_item->set_rate_id($tax_rate_id); // Set the tax rate ID
                $tax_item->set_tax_total($tax_amount); // Set the total tax amount
                $tax_item->set_label(WC_Tax::get_rate_label($tax_rate_id)); // Set the tax label

                // Add tax item to the order
                $order->add_item($tax_item);
            }
        }

        // ✅ Add chosen shipping method and ensure it’s reflected in totals
        // This is the robust logic provided, now working because packages are calculated.
        $chosen_methods = WC()->session->get('chosen_shipping_methods');
        $packages = WC()->shipping->get_packages();

        if (!empty($chosen_methods) && !empty($packages)) {
            // Iterate over chosen methods (one per package is typical for standard WC setup)
            foreach ($chosen_methods as $package_key => $method_id) {
                // Check if the rate exists in the calculated package rates
                if (isset($packages[$package_key]['rates'][$method_id])) {
                    $rate = $packages[$package_key]['rates'][$method_id];

                    // Create a real WC_Order_Item_Shipping object
                    $shipping_item = new WC_Order_Item_Shipping();
                    $shipping_item->set_method_title($rate->get_label());
                    $shipping_item->set_method_id($rate->get_id());
                    $shipping_item->set_total(wc_format_decimal($rate->get_cost()));

                    // Add taxes if available
                    // Note: get_taxes() returns an array keyed by tax rate ID.
                    $shipping_item->set_taxes(['total' => $rate->get_taxes()]);

                    // Add shipping item to order
                    $order->add_item($shipping_item);
                }
            }
        }

        $order->set_address($billing, 'shipping');
        $order->set_address($billing, 'billing');
        $order->set_payment_method('amwal');
        $order->set_payment_method_title(esc_html__('Apple Pay (AmwalPay)', 'amwalpay-for-woocommerce'));
        $order->calculate_totals();
        $order->update_status('auto-draft');
        $order->add_order_note(esc_html__('AmwalPay: Apple Pay payment pending', 'amwalpay-for-woocommerce'));
        $order->save();

        // 🧮 Generate payment request
        $apple_data = json_decode(stripslashes($_POST['apple_data']), true);
        $converted_total = AmwalPay::conversionToOmr($order, $supported_currencies, $conversion_rates);
        $datetime = (new DateTime())->format('ymds');
        $refNumber = $order->get_id() . '_' . $datetime;
        $secureHash = AmwalPay::generateString(
            $converted_total,
            512,
            $merchant_id,
            $refNumber,
            $terminal_id,
            $secret_key,
            $apple_data['TrxDateTime'],
            ''
        );

        $apple_data_merged = array_merge($apple_data, [
            'MerchantReference' => $refNumber,
            'AmountTrxn' => $converted_total,
            'SecureHash' => $secureHash,
            'ApplePayButtonDisabled' => false
        ]);

        AmwalPay::addLogs($debug, WC_LOG_DIR . 'amwalpay.log', 'Apple Pay Request:', print_r($apple_data_merged, true));

        wp_send_json_success(['apple_data' => wp_json_encode($apple_data_merged)]);
    } catch (Exception $e) {
        // Log the exception for debugging
        AmwalPay::addLogs($debug, WC_LOG_DIR . 'amwalpay.log', 'Apple Pay Error:', $e->getMessage());
        wp_send_json_error(['message' => $e->getMessage()]);
    }
}