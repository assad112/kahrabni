<?php

namespace KeyManager\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Notices class.
 *
 * @since 1.0.0
 */
class Notices {

	/**
	 * Notices constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'admin_notices' ) );
	}

	/**
	 * Admin notices.
	 *
	 * @since 1.0.0
	 */
	public function admin_notices() {
		$installed_time = absint( get_option( 'wckm_installed' ) );
		$current_time   = absint( wp_date( 'U' ) );

		// Special offer notice.
		$special_offer_end_time = strtotime( '2026-02-28 00:00:00' );
		if ( ! defined( 'WCKM_PRO_VERSION' ) && $current_time < $special_offer_end_time ) {
			WCKM()->notices->add(
				array(
					'message'     => __DIR__ . '/views/notices/special-offer.php',
					'dismissible' => false,
					'notice_id'   => 'wckm_feb_special_2026',
					'style'       => 'border-left-color: #0542fa;',
					'class'       => 'notice-special-offer',
				)
			);
		}

		if ( ! defined( 'WCKM_PRO_VERSION' ) ) {
			WCKM()->notices->add(
				array(
					'message'     => __DIR__ . '/views/notices/upgrade.php',
					'notice_id'   => 'wckm_upgrade_2026',
					'style'       => 'border-left-color: #0542fa;',
					'dismissible' => false,
				)
			);
		}

		// Show after 5 days.
		if ( $installed_time && $current_time > ( $installed_time + ( 5 * DAY_IN_SECONDS ) ) ) {
			WCKM()->notices->add(
				array(
					'message'     => __DIR__ . '/views/notices/review.php',
					'dismissible' => false,
					'notice_id'   => 'wckm_review',
					'style'       => 'border-left-color: #0542fa;',
				)
			);
		}
	}
}
