<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SI_Starter_Storage
{
    public static function table_name()
    {
        global $wpdb;

        return $wpdb->prefix . 'si_starter_requests';
    }

    public static function insert_request(
        $country,
        $method,
        $status,
        $path = '/',
        $request_type = 'unknown'
    )
    {
        global $wpdb;

        $country = strtoupper((string) $country);

        if (!preg_match('/^[A-Z]{2}$/', $country)) {
            $country = 'XX';
        }

        $method = strtoupper((string) $method);

        if (!in_array($method, ['GET', 'POST', 'HEAD'], true)) {
            $method = 'OTHER';
        }

        $status = (int) $status;

        if ($status < 100 || $status > 599) {
            $status = 200;
        }

        $table = self::table_name();

        



        $lock_name = 'si_starter_' . md5($table . DB_NAME);

        $lock_acquired = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT GET_LOCK(%s, %d)',
                $lock_name,
                3
            )
        );

        if ((string) $lock_acquired !== '1') {
            return false;
        }

        try {
            $accessed_at = current_time('mysql', true);

            $hour_start = substr($accessed_at, 0, 13) . ':00:00';
            $hour_end = gmdate(
                'Y-m-d H:i:s',
                strtotime($hour_start . ' UTC') + 3600
            );

            $last = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT id
                     FROM {$table}
                     WHERE accessed_at >= %s
                       AND accessed_at < %s
                       AND country_code = %s
                       AND request_method = %s
                       AND request_type = %s
                       AND request_path = %s
                       AND http_status = %d
                     ORDER BY id DESC
                     LIMIT 1",
                    $hour_start,
                    $hour_end,
                    $country,
                    $method,
                    $request_type,
                    $path,
                    $status
                )
            );

            if ($last) {
                $updated = $wpdb->query(
                    $wpdb->prepare(
                        "UPDATE {$table}
                         SET request_count = request_count + 1,
                             last_seen_at = %s
                         WHERE id = %d",
                        $accessed_at,
                        (int) $last->id
                    )
                );

                return $updated === 1;
            }

            $inserted = $wpdb->insert(
                $table,
                [
                    'accessed_at'    => $accessed_at,
                    'country_code'   => $country,
                    'request_method' => $method,
                    'request_type'   => $request_type,
                    'request_path'   => $path,
                    'http_status'    => $status,
                    'request_count'  => 1,
                ],
                ['%s', '%s', '%s', '%s', '%s', '%d', '%d']
            );

            if ($inserted === false) {
                return false;
            }

            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$table}
                     WHERE id NOT IN (
                         SELECT id FROM (
                             SELECT id FROM {$table}
                             ORDER BY id DESC
                             LIMIT %d
                         ) AS recent_requests
                     )",
                    5000
                )
            );

            return true;
        } finally {
            $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT RELEASE_LOCK(%s)',
                    $lock_name
                )
            );
        }
    }

    public static function activate()
    {
        global $wpdb;

        $table = self::table_name();
        $charset = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            accessed_at datetime NOT NULL,
            country_code char(2) NOT NULL DEFAULT '',
            request_method varchar(10) NOT NULL DEFAULT '',
            request_type varchar(30) NOT NULL DEFAULT 'unknown',
            request_path text NOT NULL,
            http_status smallint(5) unsigned NOT NULL DEFAULT 0,
            request_count int unsigned NOT NULL DEFAULT 1,
            last_seen_at datetime NULL,
            PRIMARY KEY  (id),
            KEY accessed_at (accessed_at),
            KEY country_code (country_code)
        ) {$charset};";

        dbDelta($sql);
    }

    public static function maybe_upgrade()
    {
        global $wpdb;

        if (!current_user_can('manage_options')) {
            return;
        }

        $table = self::table_name();

        $exists = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))
        );

        if ($exists !== $table) {
            return;
        }

        $request_type = $wpdb->get_var(
            "SHOW COLUMNS FROM {$table} LIKE 'request_type'"
        );

        $request_count = $wpdb->get_var(
            "SHOW COLUMNS FROM {$table} LIKE 'request_count'"
        );

        $last_seen_at = $wpdb->get_var(
            "SHOW COLUMNS FROM {$table} LIKE 'last_seen_at'"
        );

        if (
            $request_type === null
            || $request_count === null
            || $last_seen_at === null
        ) {
            self::activate();
        }
    }
}
