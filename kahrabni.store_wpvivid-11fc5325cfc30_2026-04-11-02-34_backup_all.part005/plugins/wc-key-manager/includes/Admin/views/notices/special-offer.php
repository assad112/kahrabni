<?php
/**
 * Admin notice for special.
 *
 * @since 1.3.4
 * @package KeyManager\Admin\Views\Notices
 * @return void
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

?>
<div class="notice-body">
	<div class="notice-icon">
		<img src="<?php echo esc_attr( WCKM()->get_assets_url( 'images/plugin-icon.png' ) ); ?>" alt="Key Manager">
	</div>
	<div class="notice-content">
		<h3><?php esc_html_e( 'Special Offer!', 'wc-key-manager' ); ?></h3>
		<p>
			<?php
			echo wp_kses_post(
				sprintf(
				// translators: %1$s: Key Manager Pro link, %2$s: Coupon code.
					__( '🎉 Save <strong>20%% discount</strong> on %1$s! Upgrade now for enhanced license management, advanced controls, and priority support. Use code: %2$s at checkout to grab the deal.', 'wc-key-manager' ),
					'<a href="https://wckeymanager.com/?utm_source=plugin-notice&utm_medium=admin-notice&utm_campaign=february-special&utm_id=february-special&discount=KEYMGR20#pricing-list" target="_blank"><strong>Key Manager Pro</strong></a>',
					'<strong>KEYMGR20</strong>'
				)
			);
			?>
		</p>
	</div>
</div>
<div class="notice-footer">
	<a class="primary" href="https://wckeymanager.com/?utm_source=plugin-notice&utm_medium=admin-notice&utm_campaign=february-special&utm_id=february-special&discount=KEYMGR20#pricing-list" target="_blank">
		<span class="dashicons dashicons-cart"></span>
		<?php esc_html_e( 'Grab the Deal', 'wc-key-manager' ); ?>
	</a>
	<a href="#" data-snooze="<?php echo esc_attr( MONTH_IN_SECONDS ); ?>">
		<span class="dashicons dashicons-clock"></span>
		<?php esc_html_e( 'Maybe later', 'wc-key-manager' ); ?>
	</a>
	<a href="#" data-dismiss>
		<span class="dashicons dashicons-no-alt"></span>
		<?php esc_html_e( 'Close permanently', 'wc-key-manager' ); ?>
	</a>
</div>
