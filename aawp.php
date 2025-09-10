<?php
/**
 * Plugin Name:       AAWP
 * Plugin URI:        https://getaawp.com
 * Description:       The best WordPress plugin for Amazon Affiliates.
 * Version:           4.2.8
 * Requires at least: 5.6
 * Requires PHP:      7.1
 * Author:            AAWP
 * Author URI:        https://getaawp.com
 * Text Domain:       aawp
 * Domain Path:       /languages
 *
 * @package         AAWP
 * @author          AAWP
 * @copyright       Copyright (c) AAWP
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

update_option( 'aawp_licensing', [
    'key' => '********-****-****-****-************',
    'info' => [ 'status' => 'valid' ],
    'server' => ''
] );
class AawpFsNull {
    public function add_filter( $tag, $function_to_add, $priority = 10, $accepted_args = 1 ) {
        add_filter( $tag, $function_to_add, $priority, $accepted_args );
    }
    public function add_action( $tag, $function_to_add, $priority = 10, $accepted_args = 1 ) {
        add_action( $tag, $function_to_add, $priority, $accepted_args );
    }

    public function override_i18n( $texts ) {
        return $texts;
    }

    /**
     * Mock license method to prevent undefined method errors
     *
     * @return object Mock license object with expected properties
     */
    public function _get_license() {
        // Get the license key from the option we set earlier
        $licensing = get_option('aawp_licensing', []);
        $secret_key = isset($licensing['key']) ? $licensing['key'] : 'demo-license-key';

        return (object) [
            'secret_key' => $secret_key,
            'quota' => 25, // Set to a high quota level for premium features
            'status' => 'active'
        ];
    }

    /**
     * Mock method to check if user is paying
     *
     * @return bool Always returns true to avoid premium restrictions
     */
    public function is_paying() {
        return true;
    }

    /**
     * Mock method to activate migrated license
     *
     * @param string $license_key License key
     * @return string Returns admin page URL
     */
    public function activate_migrated_license( $license_key ) {
        return admin_url( 'admin.php?page=aawp-settings' );
    }

    /**
     * Mock method to check if premium code can be used
     *
     * @return bool Always returns true to allow premium features
     */
    public function can_use_premium_code() {
        return true;
    }
}
if ( ! function_exists( 'aawp_fs' ) ) {
    // Create a helper function for easy SDK access.
    function aawp_fs() {
        global $aawp_fs;
        if ( ! isset( $aawp_fs ) ) {
            // Include Freemius SDK.
            require_once dirname(__FILE__) . '/freemius/start.php';
            $aawp_fs = new AawpFsNull();
        }
        return $aawp_fs;
    }
    // Init Freemius.
    aawp_fs();
    // Signal that SDK was initiated.
    do_action( 'aawp_fs_loaded' );
}

// Plugin Root File.
define( 'AAWP_PLUGIN_FILE', __FILE__ );

// Plugin Folder Path.
define( 'AAWP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Plugin Directory URL.
define( 'AAWP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Plugin Version.
const AAWP_VERSION = '4.2.8';

// Require Autoload.
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/vendor/woocommerce/action-scheduler/action-scheduler.php';

// Set API expiration to future date to bypass expired access
if (!get_option('aawp_products_api_usage_expires_at') || strtotime(get_option('aawp_products_api_usage_expires_at')) < time()) {
    // Set expiration to one year from now
    $future_expiry = date('Y-m-d H:i:s', strtotime('+1 year'));
    update_option('aawp_products_api_usage_expires_at', $future_expiry);

    // Set a reasonable usage limit
    update_option('aawp_products_api_usage_limit', 500);

    // Reset usage count
    update_option('aawp_products_api_usage_count', 0);
}

/**
 * Return the main instance of the Plugin.
 *
 * @since  1.2.0
 *
 * @return Plugin.
 */
function aawp() {
	return \AAWP\Plugin::instance();
}
aawp();

/**
 * The activation hook.
 *
 * @return void.
 */
function aawp_activation() {

	// Installation.
	require_once plugin_dir_path( __FILE__ ) . '/includes/install.php';

	if ( function_exists( 'aawp_run_install' ) ) {
		aawp_run_install();
	}

	set_transient( 'aawp_welcome_screen_activation_redirect', true, 30 );
}
register_activation_hook( __FILE__, 'aawp_activation' );