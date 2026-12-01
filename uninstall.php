<?php








if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$si_starter_table = $wpdb->prefix . 'si_starter_requests';

$wpdb->query(
    "DROP TABLE IF EXISTS `{$si_starter_table}`"
);
