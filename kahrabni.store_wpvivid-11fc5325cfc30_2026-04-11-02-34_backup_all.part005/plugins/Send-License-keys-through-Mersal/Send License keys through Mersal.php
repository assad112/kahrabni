<?php
/*
Plugin Name: Send License keys through Mersal
Description: Send WhatsApp messages through OpenClaw Gateway and deliver WooCommerce license keys plus unified per-product delivery messages.
Version: 1.4.0
Author: Majan Software
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'msw_starts_with' ) ) {
    function msw_starts_with( $haystack, $needle ) {
        if ( $needle === '' ) {
            return false;
        }

        return strncmp( $haystack, $needle, strlen( $needle ) ) === 0;
    }
}

add_action( 'admin_init', function () {
    register_setting( 'msw_settings_group', 'msw_openclaw_gateway_url' );
    register_setting( 'msw_settings_group', 'msw_openclaw_gateway_token' );
    register_setting( 'msw_settings_group', 'msw_openclaw_account_id' );
    register_setting( 'msw_settings_group', 'msw_openclaw_container_name' );
    register_setting( 'msw_settings_group', 'msw_default_message' );

    add_settings_section(
        'msw_main_sec',
        'OpenClaw WhatsApp Settings',
        function () {
            echo '<p>Configure your local OpenClaw Gateway so WooCommerce can deliver products through the connected WhatsApp channel.</p>';
            echo '<p>This plugin can:</p>';
            echo '<ul style="list-style:disc;margin-left:20px">';
            echo '<li>Send license keys via WhatsApp for License Manager orders.</li>';
            echo '<li>Send unified per-product delivery messages when the order reaches processing or completed.</li>';
            echo '</ul>';
            echo '<p><strong>Per-product placeholders:</strong> <code>{customer_name}</code>, <code>{order_id}</code>, <code>{product_name}</code>, <code>{quantity}</code>.</p>';
            echo '<p><strong>Default local setup:</strong> <code>ws://host.docker.internal:18789</code> and your OpenClaw gateway token.</p>';
        },
        'msw-settings'
    );

    add_settings_field(
        'msw_openclaw_gateway_url',
        'Gateway WebSocket URL',
        function () {
            $val = get_option( 'msw_openclaw_gateway_url', 'ws://host.docker.internal:18789' );
            echo '<input type="text" name="msw_openclaw_gateway_url" value="' . esc_attr( $val ) . '" class="regular-text code" />';
            echo '<p class="description">Use the OpenClaw Gateway URL reachable from inside the WordPress container.</p>';
        },
        'msw-settings',
        'msw_main_sec'
    );

    add_settings_field(
        'msw_openclaw_gateway_token',
        'Gateway Token',
        function () {
            $val = get_option( 'msw_openclaw_gateway_token', 'kahrabni-local-openclaw-token' );
            echo '<input type="text" name="msw_openclaw_gateway_token" value="' . esc_attr( $val ) . '" class="regular-text code" />';
            echo '<p class="description">This is the same token you use in the OpenClaw dashboard.</p>';
        },
        'msw-settings',
        'msw_main_sec'
    );

    add_settings_field(
        'msw_openclaw_account_id',
        'WhatsApp Account ID',
        function () {
            $val = get_option( 'msw_openclaw_account_id', 'default' );
            echo '<input type="text" name="msw_openclaw_account_id" value="' . esc_attr( $val ) . '" class="regular-text" />';
            echo '<p class="description">Usually <code>default</code> unless OpenClaw uses multiple WhatsApp accounts.</p>';
        },
        'msw-settings',
        'msw_main_sec'
    );

    add_settings_field(
        'msw_openclaw_container_name',
        'OpenClaw Container Name',
        function () {
            $val = get_option( 'msw_openclaw_container_name', 'openclaw-official-openclaw-gateway-1' );
            echo '<input type="text" name="msw_openclaw_container_name" value="' . esc_attr( $val ) . '" class="regular-text code" />';
            echo '<p class="description">The running Docker container that owns the active OpenClaw WhatsApp session.</p>';
        },
        'msw-settings',
        'msw_main_sec'
    );

    add_settings_field(
        'msw_default_message',
        'Default message text (for license keys)',
        function () {
            $val = get_option( 'msw_default_message', '' );
            echo '<textarea name="msw_default_message" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
            echo '<p class="description">This text is used as the base for license key delivery. Keys are appended automatically.</p>';
        },
        'msw-settings',
        'msw_main_sec'
    );
} );

add_action( 'admin_menu', function () {
    add_options_page(
        'Mersal WhatsApp',
        'Mersal WhatsApp',
        'manage_options',
        'msw-settings',
        'msw_render_settings_page'
    );
} );

if ( ! function_exists( 'msw_render_settings_page' ) ) {
    function msw_render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_GET['msw_test'] ) ) {
            $status  = sanitize_text_field( wp_unslash( $_GET['msw_test'] ) );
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
            <h1>OpenClaw WhatsApp Delivery</h1>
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
                            <input type="text" id="msw_test_number" name="msw_test_number" class="regular-text" placeholder="+9689xxxxxxx or local 9-digit number" />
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
}

if ( ! function_exists( 'msw_normalize_phone' ) ) {
    function msw_normalize_phone( $phone ) {
        $p = preg_replace( '/[^0-9+]/', '', $phone );
        if ( empty( $p ) ) {
            return '';
        }

        if ( msw_starts_with( $p, '+968' ) ) {
            return $p;
        }
        if ( msw_starts_with( $p, '00968' ) ) {
            return '+' . substr( $p, 2 );
        }
        if ( msw_starts_with( $p, '968' ) ) {
            return '+' . $p;
        }

        return '+968' . ltrim( $p, '0' );
    }
}

if ( ! function_exists( 'msw_get_openclaw_gateway_url' ) ) {
    function msw_get_openclaw_gateway_url() {
        $url = trim( (string) get_option( 'msw_openclaw_gateway_url', 'ws://host.docker.internal:18789' ) );
        return '' !== $url ? $url : 'ws://host.docker.internal:18789';
    }
}

if ( ! function_exists( 'msw_get_openclaw_gateway_token' ) ) {
    function msw_get_openclaw_gateway_token() {
        $token = trim( (string) get_option( 'msw_openclaw_gateway_token', 'kahrabni-local-openclaw-token' ) );
        return $token;
    }
}

if ( ! function_exists( 'msw_get_openclaw_account_id' ) ) {
    function msw_get_openclaw_account_id() {
        $account_id = trim( (string) get_option( 'msw_openclaw_account_id', 'default' ) );
        return '' !== $account_id ? $account_id : 'default';
    }
}

if ( ! function_exists( 'msw_get_openclaw_container_name' ) ) {
    function msw_get_openclaw_container_name() {
        $container_name = trim( (string) get_option( 'msw_openclaw_container_name', 'openclaw-official-openclaw-gateway-1' ) );
        return '' !== $container_name ? $container_name : 'openclaw-official-openclaw-gateway-1';
    }
}

if ( ! function_exists( 'msw_openclaw_build_frame' ) ) {
    function msw_openclaw_build_frame( $payload, $opcode = 0x1 ) {
        $fin_and_opcode = 0x80 | ( $opcode & 0x0f );
        $length         = strlen( $payload );
        $mask           = random_bytes( 4 );
        $frame          = chr( $fin_and_opcode );

        if ( $length <= 125 ) {
            $frame .= chr( 0x80 | $length );
        } elseif ( $length <= 65535 ) {
            $frame .= chr( 0x80 | 126 ) . pack( 'n', $length );
        } else {
            $upper = (int) floor( $length / 4294967296 );
            $lower = $length % 4294967296;
            $frame .= chr( 0x80 | 127 ) . pack( 'NN', $upper, $lower );
        }

        $frame .= $mask;

        $masked = '';
        for ( $i = 0; $i < $length; $i++ ) {
            $masked .= $payload[ $i ] ^ $mask[ $i % 4 ];
        }

        return $frame . $masked;
    }
}

if ( ! function_exists( 'msw_openclaw_read_frame' ) ) {
    function msw_openclaw_read_frame( $socket ) {
        $header = fread( $socket, 2 );
        if ( ! is_string( $header ) || strlen( $header ) < 2 ) {
            return new WP_Error( 'openclaw_read_failed', 'Failed to read frame header from OpenClaw.' );
        }

        $first_byte   = ord( $header[0] );
        $second_byte  = ord( $header[1] );
        $opcode       = $first_byte & 0x0f;
        $is_masked    = ( $second_byte & 0x80 ) === 0x80;
        $payload_size = $second_byte & 0x7f;

        if ( 126 === $payload_size ) {
            $extended = fread( $socket, 2 );
            if ( ! is_string( $extended ) || strlen( $extended ) < 2 ) {
                return new WP_Error( 'openclaw_read_failed', 'Failed to read extended frame size.' );
            }
            $data         = unpack( 'nlength', $extended );
            $payload_size = (int) $data['length'];
        } elseif ( 127 === $payload_size ) {
            $extended = fread( $socket, 8 );
            if ( ! is_string( $extended ) || strlen( $extended ) < 8 ) {
                return new WP_Error( 'openclaw_read_failed', 'Failed to read large frame size.' );
            }
            $data         = unpack( 'Nhigh/Nlow', $extended );
            $payload_size = ( (int) $data['high'] * 4294967296 ) + (int) $data['low'];
        }

        $mask = '';
        if ( $is_masked ) {
            $mask = fread( $socket, 4 );
            if ( ! is_string( $mask ) || strlen( $mask ) < 4 ) {
                return new WP_Error( 'openclaw_read_failed', 'Failed to read frame mask.' );
            }
        }

        $payload = '';
        while ( strlen( $payload ) < $payload_size ) {
            $chunk = fread( $socket, $payload_size - strlen( $payload ) );
            if ( ! is_string( $chunk ) || '' === $chunk ) {
                return new WP_Error( 'openclaw_read_failed', 'Failed to read frame payload.' );
            }
            $payload .= $chunk;
        }

        if ( $is_masked ) {
            $unmasked = '';
            for ( $i = 0; $i < $payload_size; $i++ ) {
                $unmasked .= $payload[ $i ] ^ $mask[ $i % 4 ];
            }
            $payload = $unmasked;
        }

        return array(
            'opcode'  => $opcode,
            'payload' => $payload,
        );
    }
}

if ( ! function_exists( 'msw_openclaw_wait_for_response' ) ) {
    function msw_openclaw_wait_for_response( $socket, $request_id ) {
        while ( true ) {
            $frame = msw_openclaw_read_frame( $socket );
            if ( is_wp_error( $frame ) ) {
                return $frame;
            }

            if ( (int) $frame['opcode'] === 0x8 ) {
                return new WP_Error( 'openclaw_closed', 'OpenClaw closed the WebSocket connection unexpectedly.' );
            }

            if ( (int) $frame['opcode'] === 0x9 ) {
                fwrite( $socket, msw_openclaw_build_frame( (string) $frame['payload'], 0xA ) );
                continue;
            }

            if ( (int) $frame['opcode'] !== 0x1 ) {
                continue;
            }

            $decoded = json_decode( (string) $frame['payload'], true );
            if ( ! is_array( $decoded ) ) {
                continue;
            }

            if ( isset( $decoded['type'], $decoded['id'] ) && $decoded['type'] === 'res' && $decoded['id'] === $request_id ) {
                return $decoded;
            }
        }
    }
}

if ( ! function_exists( 'msw_openclaw_gateway_send' ) ) {
    function msw_openclaw_gateway_send( $recipient, $message ) {
        $gateway_url = msw_get_openclaw_gateway_url();
        $gateway_token = msw_get_openclaw_gateway_token();
        $account_id = msw_get_openclaw_account_id();

        if ( '' === $gateway_url ) {
            return array(
                'success' => false,
                'message' => 'OpenClaw Gateway URL is not configured.',
            );
        }

        if ( '' === $gateway_token ) {
            return array(
                'success' => false,
                'message' => 'OpenClaw Gateway token is not configured.',
            );
        }

        $parts = wp_parse_url( $gateway_url );
        if ( empty( $parts['host'] ) ) {
            return array(
                'success' => false,
                'message' => 'OpenClaw Gateway URL is invalid.',
            );
        }

        $scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : 'ws';
        if ( ! in_array( $scheme, array( 'ws', 'wss' ), true ) ) {
            return array(
                'success' => false,
                'message' => 'OpenClaw Gateway URL must use ws:// or wss://.',
            );
        }

        $host      = $parts['host'];
        $port      = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'wss' === $scheme ? 443 : 80 );
        $path      = isset( $parts['path'] ) && '' !== $parts['path'] ? $parts['path'] : '/';
        $transport = 'wss' === $scheme ? 'ssl' : 'tcp';
        $remote    = $transport . '://' . $host . ':' . $port;
        $socket    = @stream_socket_client( $remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT );

        if ( ! $socket ) {
            return array(
                'success' => false,
                'message' => sprintf( 'Failed to connect to OpenClaw Gateway: %s (%s).', $errstr, $errno ),
            );
        }

        stream_set_timeout( $socket, 20 );

        $key = base64_encode( random_bytes( 16 ) );
        $headers = array(
            "GET {$path} HTTP/1.1",
            'Host: ' . $host . ':' . $port,
            'Upgrade: websocket',
            'Connection: Upgrade',
            'Sec-WebSocket-Key: ' . $key,
            'Sec-WebSocket-Version: 13',
            "\r\n",
        );

        fwrite( $socket, implode( "\r\n", $headers ) );

        $response_headers = '';
        while ( ! feof( $socket ) ) {
            $line = fgets( $socket );
            if ( false === $line ) {
                break;
            }
            $response_headers .= $line;
            if ( "\r\n" === $line ) {
                break;
            }
        }

        if ( false === strpos( $response_headers, ' 101 ' ) ) {
            fclose( $socket );
            return array(
                'success' => false,
                'message' => 'OpenClaw WebSocket upgrade failed: ' . trim( preg_replace( "/\s+/", ' ', $response_headers ) ),
            );
        }

        $connect_id = wp_generate_uuid4();
        $connect_request = array(
            'type'   => 'req',
            'id'     => $connect_id,
            'method' => 'connect',
            'params' => array(
                'minProtocol' => 3,
                'maxProtocol' => 3,
                'client'      => array(
                    'id'          => 'cli',
                    'displayName' => 'woocommerce-openclaw-delivery',
                    'version'     => '1.4.0',
                    'platform'    => 'wordpress',
                    'mode'        => 'cli',
                ),
                'role'        => 'operator',
                'scopes'      => array( 'operator.write' ),
                'auth'        => array(
                    'token' => $gateway_token,
                ),
            ),
        );

        fwrite( $socket, msw_openclaw_build_frame( wp_json_encode( $connect_request ) ) );

        $connect_response = msw_openclaw_wait_for_response( $socket, $connect_id );
        if ( is_wp_error( $connect_response ) ) {
            fclose( $socket );
            return array(
                'success' => false,
                'message' => $connect_response->get_error_message(),
            );
        }

        if ( empty( $connect_response['ok'] ) ) {
            fclose( $socket );
            $error_message = isset( $connect_response['error']['message'] ) ? $connect_response['error']['message'] : 'OpenClaw connect failed.';
            return array(
                'success' => false,
                'message' => 'OpenClaw connect failed: ' . $error_message,
            );
        }

        $request_id = wp_generate_uuid4();
        $send_request = array(
            'type'   => 'req',
            'id'     => $request_id,
            'method' => 'send',
            'params' => array(
                'channel'        => 'whatsapp',
                'accountId'      => $account_id,
                'to'             => $recipient,
                'message'        => $message,
                'idempotencyKey' => wp_generate_uuid4(),
            ),
        );

        fwrite( $socket, msw_openclaw_build_frame( wp_json_encode( $send_request ) ) );

        $send_response = msw_openclaw_wait_for_response( $socket, $request_id );
        fwrite( $socket, msw_openclaw_build_frame( '', 0x8 ) );
        fclose( $socket );

        if ( is_wp_error( $send_response ) ) {
            return array(
                'success' => false,
                'message' => $send_response->get_error_message(),
            );
        }

        if ( empty( $send_response['ok'] ) ) {
            $error_message = isset( $send_response['error']['message'] ) ? $send_response['error']['message'] : 'OpenClaw send failed.';
            error_log( 'OpenClaw WhatsApp send failed: ' . $error_message );
            return array(
                'success' => false,
                'message' => $error_message,
            );
        }

        return array(
            'success' => true,
            'message' => 'Message sent via OpenClaw.',
            'payload' => isset( $send_response['payload'] ) ? $send_response['payload'] : null,
        );
    }
}

if ( ! function_exists( 'msw_openclaw_cli_send' ) ) {
    function msw_openclaw_cli_send( $recipient, $message ) {
        if ( ! function_exists( 'shell_exec' ) ) {
            return array(
                'success' => false,
                'message' => 'shell_exec is not available in PHP.',
            );
        }

        $container_name = msw_get_openclaw_container_name();

        if ( '' === $container_name ) {
            return array(
                'success' => false,
                'message' => 'OpenClaw container name is not configured.',
            );
        }

        $inner_command = implode(
            ' ',
            array(
                'export OPENCLAW_HIDE_BANNER=1;',
                'export OPENCLAW_SUPPRESS_NOTES=1;',
                'export HOME=/home/node;',
                'openclaw message send',
                '--channel whatsapp',
                '--account ' . escapeshellarg( msw_get_openclaw_account_id() ),
                '--target ' . escapeshellarg( $recipient ),
                '--message ' . escapeshellarg( $message ),
                '--json',
                '2>&1',
            )
        );

        $host_command = implode(
            ' ',
            array(
                'export OPENCLAW_HIDE_BANNER=1;',
                'export OPENCLAW_SUPPRESS_NOTES=1;',
                'timeout 120',
                'docker exec ' . escapeshellarg( $container_name ) . ' sh -lc ' . escapeshellarg( $inner_command ),
                '2>&1',
            )
        );

        $command = '/bin/sh -lc ' . escapeshellarg( $host_command );
        $output  = shell_exec( $command );

        if ( ! is_string( $output ) || '' === trim( $output ) ) {
            return array(
                'success' => false,
                'message' => 'OpenClaw CLI returned no output.',
            );
        }

        $trimmed_output = trim( $output );
        $decoded        = json_decode( $trimmed_output, true );

        if ( ! is_array( $decoded ) ) {
            $first_brace = strpos( $trimmed_output, '{' );
            $last_brace  = strrpos( $trimmed_output, '}' );

            if ( false !== $first_brace && false !== $last_brace && $last_brace > $first_brace ) {
                $json_block = substr( $trimmed_output, $first_brace, $last_brace - $first_brace + 1 );
                $decoded    = json_decode( $json_block, true );
            }
        }

        if ( is_array( $decoded ) && ( ! empty( $decoded['messageId'] ) || ! empty( $decoded['runId'] ) ) ) {
            return array(
                'success' => true,
                'message' => 'Message sent via OpenClaw CLI.',
                'payload' => $decoded,
            );
        }

        if (
            is_array( $decoded ) &&
            isset( $decoded['payload']['result'] ) &&
            is_array( $decoded['payload']['result'] ) &&
            ( ! empty( $decoded['payload']['result']['messageId'] ) || ! empty( $decoded['payload']['result']['runId'] ) )
        ) {
            return array(
                'success' => true,
                'message' => 'Message sent via OpenClaw CLI.',
                'payload' => $decoded,
            );
        }

        if ( is_array( $decoded ) && ! empty( $decoded['error'] ) ) {
            return array(
                'success' => false,
                'message' => is_string( $decoded['error'] ) ? $decoded['error'] : wp_json_encode( $decoded['error'] ),
            );
        }

        if ( false !== stripos( $trimmed_output, 'sent via gateway' ) ) {
            preg_match( '/Message ID:\s*([^\r\n]+)/i', $trimmed_output, $matches );

            return array(
                'success' => true,
                'message' => 'Message sent via OpenClaw CLI.',
                'payload' => array(
                    'messageId' => isset( $matches[1] ) ? trim( $matches[1] ) : '',
                    'raw'       => $trimmed_output,
                ),
            );
        }

        return array(
            'success' => false,
            'message' => 'OpenClaw CLI returned an unexpected response: ' . $trimmed_output,
        );
    }
}

if ( ! function_exists( 'msw_send_whatsapp_message' ) ) {
    function msw_send_whatsapp_message( $phone, $message = null ) {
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

        $cli_result = msw_openclaw_cli_send( $recipient, $message );
        if ( ! empty( $cli_result['success'] ) ) {
            return $cli_result;
        }

        return msw_openclaw_gateway_send( $recipient, $message );
    }
}

if ( ! function_exists( 'msw_order_flag_is_set' ) ) {
    function msw_order_flag_is_set( $order_id, $meta_key, $value = 'yes' ) {
        return get_post_meta( $order_id, $meta_key, true ) === $value;
    }
}

if ( ! function_exists( 'msw_mark_order_flag' ) ) {
    function msw_mark_order_flag( $order_id, $meta_key, $value = 'yes' ) {
        update_post_meta( $order_id, $meta_key, $value );
    }
}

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

add_action( 'lmfwc_event_post_order_license_keys', 'msw_lmfwc_send_keys_via_whatsapp', 10, 1 );

function msw_lmfwc_send_keys_via_whatsapp( $args ) {
    if ( empty( $args['orderId'] ) || empty( $args['licenses'] ) || ! is_array( $args['licenses'] ) ) {
        return;
    }

    if ( ! function_exists( 'wc_get_order' ) ) {
        return;
    }

    $order_id = (int) $args['orderId'];
    $order    = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    $phone = $order->get_billing_phone();
    if ( empty( $phone ) ) {
        return;
    }

    $keys = array();
    foreach ( $args['licenses'] as $license ) {
        if ( ! is_object( $license ) ) {
            continue;
        }

        if ( method_exists( $license, 'getDecryptedLicenseKey' ) ) {
            $keys[] = $license->getDecryptedLicenseKey();
        } elseif ( method_exists( $license, 'getLicenseKey' ) ) {
            $keys[] = $license->getLicenseKey();
        }
    }

    $keys = array_values( array_unique( array_filter( $keys ) ) );
    if ( empty( $keys ) ) {
        return;
    }

    $keys_hash = md5( implode( '|', $keys ) );
    if ( msw_order_flag_is_set( $order_id, '_msw_license_delivery_hash', $keys_hash ) ) {
        return;
    }

    $base_message = trim( get_option( 'msw_default_message', '' ) );
    if ( $base_message === '' ) {
        $base_message = "شكراً لطلبك من متجرنا.";
    }

    $message  = rtrim( $base_message ) . "\n\n";
    $message .= "مفاتيح التفعيل الخاصة بك:\n";
    foreach ( $keys as $index => $key ) {
        $message .= sprintf( "%d) %s\n", $index + 1, $key );
    }

    $result = msw_send_whatsapp_message( $phone, $message );
    if ( ! empty( $result['success'] ) ) {
        msw_mark_order_flag( $order_id, '_msw_license_delivery_hash', $keys_hash );
        $order->add_order_note( 'WhatsApp license delivery sent successfully.' );
    } else {
        $order->add_order_note( 'WhatsApp license delivery failed: ' . ( isset( $result['message'] ) ? $result['message'] : 'unknown error' ) );
    }
}

add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'msw_product_whatsapp_box',
        'Mersal WhatsApp (Per-product delivery)',
        'msw_render_product_metabox',
        'product',
        'normal',
        'default'
    );
} );

function msw_render_product_metabox( $post ) {
    wp_nonce_field( 'msw_save_product_meta', 'msw_product_meta_nonce' );

    $enabled = get_post_meta( $post->ID, '_msw_enable_product_message', true );
    $msg     = get_post_meta( $post->ID, '_msw_product_message', true );
    ?>
    <p>
        <label>
            <input type="checkbox" name="msw_enable_product_message" value="1" <?php checked( $enabled === 'yes' ); ?> />
            Enable WhatsApp delivery message for this product.
        </label>
    </p>
    <p>
        <strong>Delivery message:</strong><br />
        <small>Available placeholders: <code>{customer_name}</code>, <code>{order_id}</code>, <code>{product_name}</code>, <code>{quantity}</code>.</small>
    </p>
    <textarea name="msw_product_message" rows="6" class="large-text"><?php echo esc_textarea( $msg ); ?></textarea>
    <p class="description">Use this for account details, subscription instructions, links, or any delivery text that should be sent automatically on WhatsApp.</p>
    <?php
}

add_action( 'save_post_product', function ( $post_id ) {
    if ( ! isset( $_POST['msw_product_meta_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['msw_product_meta_nonce'] ), 'msw_save_product_meta' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_product', $post_id ) ) {
        return;
    }

    update_post_meta( $post_id, '_msw_enable_product_message', isset( $_POST['msw_enable_product_message'] ) ? 'yes' : 'no' );

    if ( isset( $_POST['msw_product_message'] ) ) {
        update_post_meta( $post_id, '_msw_product_message', wp_kses_post( wp_unslash( $_POST['msw_product_message'] ) ) );
    }
} );

function msw_get_item_delivery_config( $item ) {
    $ids = array_filter(
        array(
            $item->get_variation_id(),
            $item->get_product_id(),
        )
    );

    foreach ( $ids as $post_id ) {
        $enabled = get_post_meta( $post_id, '_msw_enable_product_message', true );
        $message = get_post_meta( $post_id, '_msw_product_message', true );

        if ( $enabled === 'yes' || '' !== trim( (string) $message ) ) {
            return array(
                'enabled' => $enabled === 'yes',
                'message' => (string) $message,
            );
        }
    }

    return array(
        'enabled' => false,
        'message' => '',
    );
}

function msw_collect_order_product_messages( $order ) {
    $sections = array();
    $customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
    if ( $customer_name === '' ) {
        $customer_name = $order->get_billing_first_name();
    }

    foreach ( $order->get_items( 'line_item' ) as $item ) {
        $config = msw_get_item_delivery_config( $item );
        if ( ! $config['enabled'] ) {
            continue;
        }

        $template = trim( $config['message'] );
        if ( $template === '' ) {
            continue;
        }

        $sections[] = strtr(
            $template,
            array(
                '{customer_name}' => $customer_name,
                '{order_id}'      => $order->get_order_number(),
                '{product_name}'  => $item->get_name(),
                '{quantity}'      => (string) max( 1, (int) $item->get_quantity() ),
            )
        );
    }

    return $sections;
}

function msw_send_order_product_messages( $order_id ) {
    if ( ! function_exists( 'wc_get_order' ) ) {
        return;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    if ( msw_order_flag_is_set( $order_id, '_msw_product_delivery_sent' ) ) {
        return;
    }

    $phone = $order->get_billing_phone();
    if ( empty( $phone ) ) {
        return;
    }

    $sections = msw_collect_order_product_messages( $order );
    if ( empty( $sections ) ) {
        return;
    }

    $message  = "شكراً لطلبك من متجرنا.\n";
    $message .= 'رقم الطلب: ' . $order->get_order_number() . "\n\n";
    $message .= implode( "\n\n--------------------\n\n", $sections );

    $result = msw_send_whatsapp_message( $phone, $message );
    if ( ! empty( $result['success'] ) ) {
        msw_mark_order_flag( $order_id, '_msw_product_delivery_sent' );
        $order->add_order_note( 'WhatsApp product delivery message sent successfully.' );
    } else {
        $order->add_order_note( 'WhatsApp product delivery failed: ' . ( isset( $result['message'] ) ? $result['message'] : 'unknown error' ) );
    }
}

add_action( 'woocommerce_order_status_processing', 'msw_send_order_product_messages', 10, 1 );
add_action( 'woocommerce_order_status_completed', 'msw_send_order_product_messages', 10, 1 );
