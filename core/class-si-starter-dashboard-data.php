<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SI_Starter_Dashboard_Data
{
    public static function get_range(): string
    {
        $range = isset($_GET['range'])
            ? sanitize_key(wp_unslash($_GET['range']))
            : 'today';

        return in_array(
            $range,
            ['today', 'yesterday', '7d', '30d', 'month', 'all'],
            true
        ) ? $range : 'today';
    }

    public static function get_log_requests(): array
    {
        return self::get_requests();
    }

    public static function get_requests(): array
    {
        global $wpdb;

        $table = SI_Starter_Storage::table_name();

        static $cached_rows = null;

        if ($cached_rows === null) {
            $rows = $wpdb->get_results(
                "SELECT id, accessed_at, country_code,
                        request_method, request_type, request_path, http_status,
                        request_count, last_seen_at
                 FROM {$table}
                 ORDER BY id DESC
                 LIMIT 5000",
                ARRAY_A
            );

            $cached_rows = is_array($rows) ? $rows : [];
        }

        $rows = $cached_rows;

        $range = self::get_range();

        if ($range === 'all') {
            return $rows;
        }

        $timezone = wp_timezone();
        $now = new DateTimeImmutable('now', $timezone);
        $today = $now->setTime(0, 0, 0);

        switch ($range) {
            case 'yesterday':
                $start = $today->modify('-1 day');
                $end = $today;
                break;

            case '7d':
                $start = $today->modify('-6 days');
                $end = $today->modify('+1 day');
                break;

            case '30d':
                $start = $today->modify('-29 days');
                $end = $today->modify('+1 day');
                break;

            case 'month':
                $start = $today->modify('first day of this month');
                $end = $today->modify('+1 day');
                break;

            default:
                $start = $today;
                $end = $today->modify('+1 day');
                break;
        }

        $start_utc = $start
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        $end_utc = $end
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        return array_values(array_filter(
            $rows,
            static function (array $row) use ($start_utc, $end_utc): bool {
                $time = (string) ($row['accessed_at'] ?? '');

                return $time >= $start_utc && $time < $end_utc;
            }
        ));
    }

    public static function get_page_counts(array $requests): array
    {
        $valid_paths = [];

        $pages = get_posts([
            'post_type' => 'page',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'suppress_filters' => false,
        ]);

        foreach ($pages as $page_id) {
            $url = get_permalink($page_id);
            $path = wp_parse_url($url, PHP_URL_PATH);

            if (!is_string($path)) {
                continue;
            }

            $valid_paths['/' . trim($path, '/')] = true;
        }

        $counts = [];

        foreach ($requests as $request) {
            $raw = (string) ($request['request_path'] ?? '');
            $path = wp_parse_url($raw, PHP_URL_PATH);

            if (!is_string($path) || $path === '') {
                continue;
            }

            $path = '/' . trim($path, '/');

            if (!isset($valid_paths[$path])) {
                continue;
            }

            $counts[$path] = ($counts[$path] ?? 0)
                + max(1, (int) ($request['request_count'] ?? 1));
        }

        arsort($counts);

        return $counts;
    }

    public static function get_country_data(): array
    {
        $counts = [];

        foreach (self::get_requests() as $row) {
            $iso = strtoupper((string) ($row['country_code'] ?? ''));

            if (!preg_match('/^[A-Z]{2}$/', $iso) || $iso === 'XX') {
                continue;
            }

            $counts[$iso] = ($counts[$iso] ?? 0)
                + max(1, (int) ($row['request_count'] ?? 1));
        }

        arsort($counts);

        $countries = [];

        foreach ($counts as $iso => $count) {
            $countries[] = [
                'country_iso'  => $iso,
                'country_name' => SI_Starter_ISO_Countries::label_de($iso),
                'requests'     => $count,
            ];
        }

        return $countries;
    }
}
