<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SI_Starter_Request_Collector
{
    public static function init()
    {
        add_action(
            'shutdown',
            [__CLASS__, 'collect'],
            999
        );
    }

    public static function collect()
    {
        if (
            is_admin()
            || wp_doing_ajax()
            || wp_doing_cron()
            || (defined('REST_REQUEST') && REST_REQUEST)
        ) {
            return;
        }

        $method = isset($_SERVER['REQUEST_METHOD'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
            : 'GET';

        $status = http_response_code();

        if (!is_int($status) || $status < 100) {
            $status = 200;
        }

        







        $request_uri = isset($_SERVER['REQUEST_URI'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']))
            : '/';

        $request_path = wp_parse_url($request_uri, PHP_URL_PATH);

        if (!is_string($request_path) || $request_path === '') {
            $request_path = '/';
        }

        $normalized_path = strtolower($request_path);

        if (
            preg_match(
                '#(?:^|/)(?:favicon\\.ico|apple-touch-icon(?:-precomposed)?(?:-\\d+x\\d+)?\\.png)$#',
                $normalized_path
            )
            || preg_match(
                '#\\.(?:css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf|eot)$#',
                $normalized_path
            )
        ) {
            return;
        }

        $geo = SI_Starter_Geo_Resolver::resolve_geo();

        $country = $geo['country_iso'];

        $endpoint_group = $normalized_path === '/xmlrpc.php'
            ? 'system:xmlrpc'
            : '';

        $type = SI_Starter_Type_Detector::detect(
            $request_uri,
            $endpoint_group,
            $method
        );

        $request_type = $type['request_type'] ?? 'unknown';

        SI_Starter_Storage::insert_request(
            $country,
            $method,
            $status,
            $request_path,
            $request_type
        );
    }
}

SI_Starter_Request_Collector::init();
