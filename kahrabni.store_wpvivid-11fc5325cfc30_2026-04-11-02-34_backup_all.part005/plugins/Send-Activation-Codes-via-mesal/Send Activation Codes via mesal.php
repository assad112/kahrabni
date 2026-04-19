<?php
/*
Plugin Name: Send License keys through Mersal
Description: Send WhatsApp messages through Mersal/Zender with configurable API credentials and a text message. Also sends License Manager for WooCommerce keys via WhatsApp.
Version: 1.1.0
Author: Majan Software
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register settings for Mersal / Zender WhatsApp.
 */
add_action( 'admin_init', function () {
    register_setting( 'msw_settings_group', 'msw_zender_api_key' );
    register_setting( 'msw_settings_group', 'msw_zender_account_id' );
    register_setting( 'msw_settings_group', 'msw_default_message' );

    add_settings_section(
        'msw_main_sec',
        'Mersal / Zender WhatsApp Settings',
        function () {
            echo '<p>Configure your Mersal (Zender) API credentials and default message text. This plugin can also send License Manager for WooCommerce keys via WhatsApp.</p>';
        },
        'msw-settings'
    );

    add_settings_field(
        'msw_zender_api_key',
        'API Key (secret)',
        function () {
            $val = get_option( 'msw_zender_api_key', '' );
            echo '<input type="text" name="msw_zender_api_key" value="' . esc_attr( $val ) . '" class="regular-text" />';
        },
        'msw-settings',
        'msw_main_sec'
    );

    add_settings_field(
        'msw_zender_account_id',
        'Account ID',
        function () {
            $val = get_option( 'msw_zender_account_id', '' );
            echo '<input type="text" name="msw_zender_account_id" value="' . esc_attr( $val ) . '" class="regular-text" />';
        },
        'msw-settings',
        'msw_main_sec'
    );

    add_settings_field(
        'msw_default_message',
        'Default message text',
        function () {
            $val = get_option( 'msw_default_message', '' );
            echo '<textarea name="msw_default_message" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
            echo '<p class="description">This text will be used as the base for messages. When sending license keys, the keys will be appended after this text.</p>';
        },
        'msw-settings',
        'msw_main_sec'
    );
} );

/**
 * Add settings page under Settings → Mersal WhatsApp.
 */
add_action( 'admin_menu', function () {
    add_options_page(
        'Mersal WhatsApp',
        'Mersal WhatsApp',
        'manage_options',
        'msw-settings',
        'msw_render_settings_page'
    );
} );

/**
 * Render settings page.
 */
function msw_render_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( isset( $_GET['msw_test'] ) ) {
        $status  = sanitize_text_field( $_GET['msw_test'] );
        $message = '';
        if ( $status === 'ok' ) {
            $message = 'Test message has been sent (check your WhatsApp).';
        } elseif ( $status === 'error' && ! empty( $_GET['msw_msg'] ) ) {
            $message = 'Error sending test message: ' . esc_html( wp_unslash( $_GET['msw_msg'] ) );
        }
        if ( $message ) {
            echo '<div class="notice notice-info"><p>' . $message . '</p></div>';
        }
    }

    ?>
    <div class="wrap">
        <h1>Mersal / Zender WhatsApp</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'msw_settings_group' );
            do_settings_sections( 'msw-settings' );
            submit_button();
            ?>
        </form>

        <hr />
        <h2>Send test message</h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'msw_send_test', 'msw_nonce' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="msw_test_number">Recipient WhatsApp number</label></th>
                    <td>
                        <input type="text" id="msw_test_number" name="msw_test_number" class="regular-text"
                               placeholder="+9689xxxxxxx or local 9-digit number" />
                        <p class="description">Local Omani numbers will be auto-normalized to +968.</p>
                    </td>
                </tr>
            </table>
            <input type="hidden" name="action" value="msw_send_test" />
            <?php submit_button( 'Send Test Message' ); ?>
        </form>
    </div>
    <?php
}

/**
 * Normalize Omani phone numbers like the original plugin.
 */
function msw_normalize_phone( $phone ) {
    $p = preg_replace( '/[^0-9+]/', '', $phone );
    if ( empty( $p ) ) {
        return '';
    }

    if ( str_starts_with( $p, '+968' ) ) {
        return $p;
    }
    if ( str_starts_with( $p, '00968' ) ) {
        return '+' . substr( $p, 2 );
    }
    if ( str_starts_with( $p, '968' ) ) {
        return '+' . $p;
    }

    // Assume local 9-digit number
    return '+968' . ltrim( $p, '0' );
}

/**
 * Low-level sender based on original LAMS Reports:
 * sends either a text message or a PDF document via Mersal/Zender.
 *
 * @param string $secret    API key.
 * @param string $account   Account ID.
 * @param string $recipient Recipient phone (E.164).
 * @param string $caption   Message text / caption.
 * @param string $pdf_path  Optional PDF file path to attach.
 * @param int    $priority  Priority (default 2).
 *
 * @return array ['success' => bool, 'message' => string]
 */
function msw_send_to_zender_api( $secret, $account, $recipient, $caption, $pdf_path = '', $priority = 2 ) {
    $endpoint = 'https://mersal-wa.com/api/send/whatsapp'; // same endpoint as original code

    $boundary = wp_generate_password( 16, false );
    $eol      = "\r\n";
    $body     = '';

    $fields = array(
        'secret'    => $secret,
        'account'   => $account,
        'recipient' => $recipient,
        'type'      => empty( $pdf_path ) ? 'text' : 'document',
        'message'   => $caption,
        'priority'  => $priority,
    );

    foreach ( $fields as $name => $value ) {
        $body .= "--{$boundary}{$eol}";
        $body .= "Content-Disposition: form-data; name=\"{$name}\"{$eol}{$eol}{$value}{$eol}";
    }

    if ( $pdf_path && file_exists( $pdf_path ) ) {
        $body .= "--{$boundary}{$eol}";
        $body .= 'Content-Disposition: form-data; name="document_file"; filename="' . basename( $pdf_path ) . '"' . "{$eol}";
        $body .= "Content-Type: application/pdf{$eol}{$eol}";
        $body .= file_get_contents( $pdf_path ) . $eol;
    }

    $body .= "--{$boundary}--{$eol}";

    $response = wp_remote_post(
        $endpoint,
        array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => "multipart/form-data; boundary={$boundary}",
            ),
            'body'    => $body,
        )
    );

    if ( is_wp_error( $response ) ) {
        error_log( 'Mersal WhatsApp send error: ' . $response->get_error_message() );
        return array(
            'success' => false,
            'message' => $response->get_error_message(),
        );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $json = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 200 === $code && ! empty( $json['status'] ) ) {
        return array(
            'success' => true,
            'message' => 'Message sent',
        );
    }

    $msg = isset( $json['message'] ) ? $json['message'] : "HTTP {$code} — unexpected response";
    error_log( 'Mersal WhatsApp send failed: ' . $msg );

    return array(
        'success' => false,
        'message' => $msg,
    );
}

/**
 * Convenience wrapper using saved settings and default message.
 *
 * @param string      $phone   Recipient phone (local or E.164).
 * @param string|null $message Optional override message text.
 *
 * @return array ['success' => bool, 'message' => string]
 */
function msw_send_whatsapp_message( $phone, $message = null ) {
    $secret  = trim( get_option( 'msw_zender_api_key', '' ) );
    $account = trim( get_option( 'msw_zender_account_id', '' ) );

    if ( empty( $secret ) || empty( $account ) ) {
        return array(
            'success' => false,
            'message' => 'API Key or Account ID is not configured.',
        );
    }

    $recipient = msw_normalize_phone( $phone );
    if ( empty( $recipient ) ) {
        return array(
            'success' => false,
            'message' => 'Invalid phone number.',
        );
    }

    if ( null === $message || '' === $message ) {
        $message = get_option( 'msw_default_message', '' );
    }

    if ( '' === trim( $message ) ) {
        return array(
            'success' => false,
            'message' => 'Message text is empty.',
        );
    }

    return msw_send_to_zender_api( $secret, $account, $recipient, $message );
}

/**
 * Handle test send form submission.
 */
add_action( 'admin_post_msw_send_test', function () {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Not allowed.' );
    }

    check_admin_referer( 'msw_send_test', 'msw_nonce' );

    $phone = isset( $_POST['msw_test_number'] ) ? sanitize_text_field( wp_unslash( $_POST['msw_test_number'] ) ) : '';
    $res   = msw_send_whatsapp_message( $phone );

    $status = $res['success'] ? 'ok' : 'error';
    $msg    = $res['success'] ? '' : $res['message'];

    $url = add_query_arg(
        array(
            'page'     => 'msw-settings',
            'msw_test' => $status,
            'msw_msg'  => rawurlencode( $msg ),
        ),
        admin_url( 'options-general.php' )
    );

    wp_safe_redirect( $url );
    exit;
} );

/**
 * ========= NEW PART =========
 * Integration with License Manager for WooCommerce
 * Sends license keys via WhatsApp when they are generated/delivered.
 */

/**
 * Called by License Manager after order license keys are generated.
 *
 * @param array $args [
 *   'orderId'  => (int),
 *   'licenses' => array of License objects
 * ]
 */
add_action( 'lmfwc_event_post_order_license_keys', 'msw_lmfwc_send_keys_via_whatsapp', 10, 1 );

function msw_lmfwc_send_keys_via_whatsapp( $args ) {

    if ( empty( $args['orderId'] ) || empty( $args['licenses'] ) || ! is_array( $args['licenses'] ) ) {
        return;
    }

    $order_id = (int) $args['orderId'];
    $licenses = $args['licenses'];

    if ( ! function_exists( 'wc_get_order' ) ) {
        return; // WooCommerce not loaded
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    // Get billing phone
    $phone = $order->get_billing_phone();
    if ( empty( $phone ) ) {
        return;
    }

    // Collect license keys
    $keys = array();

    foreach ( $licenses as $license ) {
        if ( is_object( $license ) ) {
            if ( method_exists( $license, 'getDecryptedLicenseKey' ) ) {
                $keys[] = $license->getDecryptedLicenseKey();
            } elseif ( method_exists( $license, 'getLicenseKey' ) ) {
                $keys[] = $license->getLicenseKey();
            }
        }
    }

    if ( empty( $keys ) ) {
        return;
    }

    // Base message from settings (if any)
    $base_message = trim( get_option( 'msw_default_message', '' ) );

    if ( $base_message === '' ) {
        $base_message = "شكراً لطلبك من موقعنا.\n";
    }

    // Append license keys list
    $message  = rtrim( $base_message ) . "\n\n";
    $message .= "مفاتيح التفعيل الخاصة بك:\n";

    foreach ( $keys as $i => $key ) {
        $message .= sprintf( "%d) %s\n", $i + 1, $key );
    }

    // Send via existing helper
    msw_send_whatsapp_message( $phone, $message );
}
