<?php
if (!defined('ABSPATH')) {
    exit;
}

return array(
    'enabled' => array(
        'title' => esc_html__('Enable/Disable', 'amwalpay-for-woocommerce'),
        'type' => 'checkbox',
        'label' => esc_html__('Enable Amwal Pay Gateway', 'amwalpay-for-woocommerce'),
        'default' => 'no'
    ),
    'title' => array(
        'title' => esc_html__('Payment Method - Title', 'amwalpay-for-woocommerce'),
        'type' => 'text',
        'description' => esc_html__('This controls the title which the user sees during checkout.', 'amwalpay-for-woocommerce'),
        'default' => esc_html__('Amwal pay', 'amwalpay-for-woocommerce'),
        'custom_attributes' => array('required' => 'required'),
    ),
    'description' => array(
        'title' => esc_html__('Payment Method - Description', 'amwalpay-for-woocommerce'),
        'type' => 'textarea',
        'default' => esc_html__('Amwal Payment Gateway for Oman  and supports all card and wallet payment', 'amwalpay-for-woocommerce'),
        'description' => esc_html__('This controls the description which the user sees during checkout.', 'amwalpay-for-woocommerce'),
        'custom_attributes' => array('required' => 'required'),
    ),
    'logo' => array(
        'title' => esc_html__('Payment Method - Logo URL', 'amwalpay-for-woocommerce'),
        'default' => plugins_url(AMPR_PLUGIN_NAME) . '/assets/img/amwalpay.svg',
        'type' => 'text',
        'description' => esc_html__('Add a Logo URL for checkout icon.', 'amwalpay-for-woocommerce'),
        'custom_attributes' => array('required' => 'required'),
    ),
    'live' => array(
        'title' => esc_html__('Environment', 'amwalpay-for-woocommerce'),
        'type' => 'select',
        'options' => array(
            'prod' => esc_html__('Production', 'amwalpay-for-woocommerce'),
            'sit' => esc_html__('SIT', 'amwalpay-for-woocommerce'),
            'uat' => esc_html__('UAT', 'amwalpay-for-woocommerce'),
        ),
        'description' => esc_html__('Select the environment for Amwal PayForm Gateway.', 'amwalpay-for-woocommerce'),
        'default' => 'uat',
    ),

    'merchant_id' => array(
        'title' => esc_html__('Merchant id', 'amwalpay-for-woocommerce'),
        'type' => 'text',
        'value' => '',
        'description' => esc_html__('Please enter the merchant ID', 'amwalpay-for-woocommerce'),
        'default' => '',
        'custom_attributes' => array('required' => 'required'),
    ),
    'terminal_id' => array(
        'title' => esc_html__('Terminal id', 'amwalpay-for-woocommerce'),
        'type' => 'text',
        'value' => '',
        'description' => esc_html__('Please enter Terminal ID of your amwal merchant', 'amwalpay-for-woocommerce'),
        'default' => '',
        'size' => '15',
        'custom_attributes' => array('required' => 'required'),
    ),
    'secret_key' => array(
        'title' => esc_html__('Secret key', 'amwalpay-for-woocommerce'),
        'type' => 'text',
        'value' => '',
        'description' => esc_html__('Please enter  Secret key', 'amwalpay-for-woocommerce'),
        'default' => '',
        'size' => '50',
        'custom_attributes' => array('required' => 'required'),
    ),
    'payment_view' => array(
        'title' => esc_html__('Payment Page View', 'amwalpay-for-woocommerce'),
        'description' => esc_html__('Select the preferred payment view.', 'amwalpay-for-woocommerce'),
        'type' => 'select',
        'default' => 1,
        'options' => array(
            1 => esc_html__('Onsite Pop Up', 'amwalpay-for-woocommerce'),
            2 => esc_html__('Onsite Full Page', 'amwalpay-for-woocommerce'),
            3 => esc_html__('Offsite Redirection', 'amwalpay-for-woocommerce'),
        ),
    ),
    'contact_info_type' => array(
        'title' => esc_html__('Contact Info Type', 'amwalpay-for-woocommerce'),
        'description' => esc_html__('Select the preferred contact info type.', 'amwalpay-for-woocommerce'),
        'type' => 'select',
        'default' => 1,
        'options' => array(
            1 => esc_html__('All', 'amwalpay-for-woocommerce'),
            2 => esc_html__('Email Only', 'amwalpay-for-woocommerce'),
            3 => esc_html__('Phone Only', 'amwalpay-for-woocommerce'),
            4 => esc_html__('None', 'amwalpay-for-woocommerce'),
        ),
    ),
    'has_items'         => array(
		'title'   => __( "Show Product Details on Amwal's Checkout", 'amwalpay-for-woocommerce' ),
		'label'   => ' ',
		'type'    => 'checkbox',
		'default' => 'no',
	),
    'has_apple_pay'         => array(
		'title'   => __( "Show Apple Pay Button on Checkout", 'amwalpay-for-woocommerce' ),
		'label'   => ' ',
		'type'    => 'checkbox',
		'default' => 'no',
	),
    'applepay_button_positions' => array(
        'title' => esc_html__('Apple Pay Button Position', 'amwalpay-for-woocommerce'),
        'type' => 'select',
        'options' => array(
            '1' => esc_html__('Express Checkout', 'amwalpay-for-woocommerce'),
            '2' => esc_html__('On Bottom', 'amwalpay-for-woocommerce'),
        ),
        'description' => esc_html__('If you have free shipping or one fixed shipping option, use "Express Checkout." If you have more than one shipping option, then use "On Bottom."', 'amwalpay-for-woocommerce'),
        'default' => '1',
    ),
    'apple_cert' => array(
        'title' => esc_html__('Apple Pay Certificate', 'amwalpay-for-woocommerce'),
        'type' => 'textarea',
        'description' => esc_html__('Paste the contents of your Apple Pay certificate here. This certificate is required to enable Apple Pay on your site. Please contact our sales team to obtain your certificate if you haven’t already.', 'amwalpay-for-woocommerce'),
    ),
    'amwal_supported_currencies' => array(
        'title' => esc_html__('Supported Currencies', 'amwalpay-for-woocommerce'),
        'description' => esc_html__('Select one or more currencies.', 'amwalpay-for-woocommerce'),
        'id' => 'amwal_supported_currencies',
        'type' => 'multiselect',
        'class' => 'wc-enhanced-select',
        'options' => AmwalPay::getWooCurrencies(),
    ),
    'conversion_rates' => array(
        'title' => esc_html__('Currency Conversion Rates', 'amwalpay-for-woocommerce'),
        'type' => 'text',
        'description' => esc_html__('Add the OMR conversion rates based on the currency selection order, separated by commas. (Example: 0.123, 0.456, 0.789)', 'amwalpay-for-woocommerce')
    ),
    'complete_paid_order' => array(
        'title' => esc_html__('Complete order after payment', 'amwalpay-for-woocommerce'),
        'type' => 'checkbox',
        'label' => esc_html__('set order status completed after payment instead of processing', 'amwalpay-for-woocommerce'),
        'default' => 'no'
    ),
    'debug' => array(
        'title' => esc_html__('Debug Log', 'amwalpay-for-woocommerce'),
        'label' => esc_html__('Enable debug log', 'amwalpay-for-woocommerce'),
        'type' => 'checkbox',
        'description' => esc_html__('Log file will be saved in ', 'amwalpay-for-woocommerce') . (defined('WC_LOG_DIR') ? WC_LOG_DIR . 'amwalpay.log' : WC()->plugin_path() . '/logs/amwalpay.log'),
        'default' => 'yes',
    ),
);