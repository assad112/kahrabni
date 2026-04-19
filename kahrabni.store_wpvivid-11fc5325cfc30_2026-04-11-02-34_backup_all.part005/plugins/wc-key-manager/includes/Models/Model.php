<?php

namespace KeyManager\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Model class.
 *
 * @since 1.0.0
 * @package KeyManager\Models
 */
abstract class Model extends \KeyManager\ByteKit\Models\Model {
	/**
	 * The name of the "date created" column.
	 *
	 * This constant defines the name of the column used to store the creation date of the model.
	 * It is typically set to 'date_created'.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DATE_CREATED = 'created_at';

	/**
	 * The name of the "date updated" column.
	 *
	 * This constant defines the name of the column used to store the last update date of the model.
	 * It is typically set to 'date_updated'.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DATE_UPDATED = 'updated_at';

	/**
	 * Get hook prefix. Default is the object type.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function get_hook_prefix() {
		return 'wc_key_manager_' . $this->get_object_type();
	}
}
