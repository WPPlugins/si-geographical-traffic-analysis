<?php
if (!defined('ABSPATH')) exit;
































class SI_Starter_Type_Detector
{
    public static function detect($uri, $endpoint_group, $method = 'GET')
    {
        $uri            = (string) $uri;
        $endpoint_group = (string) $endpoint_group;
        $method         = strtoupper(trim((string) $method));

        $ua = isset($_SERVER['HTTP_USER_AGENT'])
            && is_string($_SERVER['HTTP_USER_AGENT'])
            ? sanitize_text_field(
                wp_unslash($_SERVER['HTTP_USER_AGENT'])
            )
            : '';

        $ua = strtolower(trim($ua));

        return [

            'request_type' => self::detect_request_type(
                $endpoint_group,
                $ua,
                $uri,
                $method
            ),

            'agent_name' => self::detect_agent_name($ua, $uri),
        ];
    }

    





    private static function detect_request_type(
        $endpoint_group,
        $ua,
        $uri = '',
        $method = 'GET'
    ) {

        $group  = (string)$endpoint_group;
        $ua     = strtolower(trim((string)$ua));
        $uri    = strtolower(trim((string)$uri));
        $method = strtoupper(trim((string)$method));

        





        if (
            (defined('DOING_AJAX') && DOING_AJAX) ||
            (defined('REST_REQUEST') && REST_REQUEST)
        ) {
            return 'ajax';
        }

        





        if (self::is_search_engine($ua)) {
            return 'search_engine';
        }

        





        if (self::is_ai_system($ua)) {
            return 'ai_system';
        }

        





        if (self::is_analysis_crawler($ua)) {
            return 'analysis_crawler';
        }

        











        if (self::detect_system_agent($ua, $uri) !== null) {
            return 'system';
        }

        





        if ($group !== '') {

            if (
                strpos($group, 'system:') === 0
                && $group !== 'system:xmlrpc'
            ) {
                return 'system';
            }

            if (strpos($group, 'api:') === 0) {
                return 'api';
            }

        }

        





        if ($uri !== '') {

            if (
                strpos($uri, 'wp-cron.php') !== false ||
                strpos($uri, 'robots.txt') !== false ||
                strpos($uri, 'favicon.ico') !== false ||
                strpos($uri, 'apple-touch-icon') !== false ||
                strpos($uri, '/feed') !== false
            ) {
                return 'system';
            }

            if (
                strpos($uri, '/wp-json') !== false ||
                strpos($uri, 'rest_route=') !== false ||
                strpos($uri, '/api/') !== false
            ) {
                return 'api';
            }
        }

        











        if (
            $method === 'HEAD'
            && strpos($group, 'page:') === 0
        ) {
            return 'system';
        }

        





        if ($group === 'system:xmlrpc') {
            return 'api';
        }

        





        if (self::is_script_agent($ua)) {
            return 'api';
        }

        if ($ua === '') {
            return 'api';
        }

        











        if (self::is_generic_automation($ua)) {
            return 'automation';
        }

        










        if (self::is_browser_agent($ua)) {
            return 'frontend';
        }

        





        return 'unknown';
    }

    





    private static function detect_agent_name($ua, $uri = '')
    {
        $ua  = strtolower(trim((string)$ua));
        $uri = strtolower(trim((string)$uri));

        







        $system_agent = self::detect_system_agent($ua, $uri);

        if ($system_agent !== null) {
            return $system_agent['label'];
        }

        





        if ($ua === '') {
            return null;
        }

        $agents = SI_Starter_Reference_Data::known_agents();

        foreach ($agents as $needle => $label) {

            if (strpos($ua, $needle) !== false) {
                return $label;
            }
        }

        return null;
    }

    





    private static function detect_system_agent($ua, $uri = '')
    {
        $ua  = strtolower(trim((string)$ua));
        $uri = strtolower(trim((string)$uri));

        $agents = SI_Starter_Reference_Data::system_agents();

        foreach ($agents as $agent) {

            $ua_signals = isset($agent['user_agent']) && is_array($agent['user_agent'])
                ? $agent['user_agent']
                : [];

            foreach ($ua_signals as $needle) {

                $needle = strtolower(trim((string)$needle));

                if ($needle !== '' && strpos($ua, $needle) !== false) {
                    return $agent;
                }
            }

            $uri_signals = isset($agent['uri']) && is_array($agent['uri'])
                ? $agent['uri']
                : [];

            foreach ($uri_signals as $needle) {

                $needle = strtolower(trim((string)$needle));

                if ($needle !== '' && strpos($uri, $needle) !== false) {
                    return $agent;
                }
            }
        }

        return null;
    }

    





    private static function is_search_engine($ua)
    {
        if ($ua === '') {
            return false;
        }

        return self::ua_contains(
            $ua,
            SI_Starter_Reference_Data::search_engine_agents()
        );
    }

    





    private static function is_ai_system($ua)
    {
        if ($ua === '') {
            return false;
        }

        return self::ua_contains(
            $ua,
            SI_Starter_Reference_Data::ai_system_agents()
        );
    }

    





    private static function is_analysis_crawler($ua)
    {
        if ($ua === '') {
            return false;
        }

        return self::ua_contains(
            $ua,
            SI_Starter_Reference_Data::analysis_crawler_agents()
        );
    }

    





    private static function is_script_agent($ua)
    {
        if ($ua === '') {
            return false;
        }

        $needles = [

            'curl',

            'wget',

            'python',

            'java',

            'httpclient',

            'libwww',

            'go-http-client',

            'okhttp',
        ];

        return self::ua_contains(
            $ua,
            $needles
        );
    }

    private static function is_generic_automation($ua)
    {
        if ($ua === '') {
            return false;
        }

        $needles = [
            'bot',
            'crawler',
            'spider',
            'crawl',
            'scanner',
            'scan/',
            'checker',
            'l9scan',
            'facebookexternalhit',
            'facebot',
            'meta-externalagent',
            'twitterbot',
            'bun/',
        ];

        return self::ua_contains(
            $ua,
            $needles
        );
    }


    private static function is_browser_agent($ua)
    {
        if ($ua === '') {
            return false;
        }

        





        $needles = [
            'mozilla/',
            'chrome/',
            'chromium/',
            'firefox/',
            'safari/',
            'edg/',
            'edge/',
            'opr/',
        ];

        return self::ua_contains(
            $ua,
            $needles
        );
    }

    





    private static function ua_contains($ua, array $needles)
    {
        foreach ($needles as $needle) {

            if (strpos($ua, $needle) !== false) {
                return true;
            }
        }

        return false;
    }
}