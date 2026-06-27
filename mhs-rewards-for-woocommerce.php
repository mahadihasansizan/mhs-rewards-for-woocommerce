<?php
/**
 * Plugin Name:       MHS Rewards for WooCommerce
 * Description:       Complete WooCommerce loyalty programme with points, fixed reward vouchers, membership tiers, birthday perks, point expiry, customer controls, and Elementor support.
 * Version:           2.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Mahadi Hasan Sizan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mhs-rewards-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 8.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MHS_REWARDS_VERSION', '2.1.0' );
define( 'MHS_REWARDS_PLUGIN_FILE', __FILE__ );
define( 'MHS_REWARDS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'MHS_REWARDS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once MHS_REWARDS_PLUGIN_PATH . 'includes/Autoloader.php';

MHS\Rewards\Autoloader::register();

register_activation_hook( __FILE__, array( 'MHS\\Rewards\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MHS\\Rewards\\Plugin', 'deactivate' ) );

add_action(
    'before_woocommerce_init',
    static function () {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MHS_REWARDS_PLUGIN_FILE, true );
        }
    }
);

add_action(
    'plugins_loaded',
    static function () {
        MHS\Rewards\Plugin::instance()->boot();
    }
);
