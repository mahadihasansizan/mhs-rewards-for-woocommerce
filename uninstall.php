<?php
/**
 * Uninstall MHS Rewards for WooCommerce.
 *
 * Customer reward data is intentionally preserved unless the site owner defines
 * MHS_REWARDS_REMOVE_DATA as true before uninstalling.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

wp_clear_scheduled_hook( 'mhs_rewards_daily_maintenance' );

if ( ! defined( 'MHS_REWARDS_REMOVE_DATA' ) || true !== MHS_REWARDS_REMOVE_DATA ) {
    return;
}

delete_option( 'mhs_rewards_settings' );

global $wpdb;

$meta_keys = array(
    'mhs_rewards_points_balance',
    'mhs_rewards_points_lots',
    'mhs_rewards_points_log',
    'mhs_rewards_legacy_points_migrated',
    'mhs_rewards_birthday',
    'mhs_rewards_manual_tier',
);

foreach ( $meta_keys as $meta_key ) {
    $wpdb->delete( $wpdb->usermeta, array( 'meta_key' => $meta_key ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'mhs_rewards_birthday_used_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
