<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SI_Starter_Geo_Resolver
{
    private static function load_reader()
    {
        if (class_exists('\MaxMind\Db\Reader')) {
            return true;
        }

        $base = SI_STARTER_PATH
            . 'lib/MaxMind-db-reader/src/';

        spl_autoload_register(
            static function ($class) use ($base) {
                $prefix = 'MaxMind\\Db\\';

                if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                    return;
                }

                $relative = substr($class, strlen($prefix));

                $file = $base
                    . 'MaxMind/Db/'
                    . str_replace('\\', '/', $relative)
                    . '.php';

                if (is_file($file)) {
                    require_once $file;
                }
            }
        );

        return class_exists('\MaxMind\Db\Reader');
    }

    private static function database_path()
    {
        $base = SI_STARTER_PATH . 'data/geo/';

        $files = [
            'geo.mmdb',
        ];

        foreach ($files as $filename) {
            $path = $base . $filename;

            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    public static function database_provider()
    {
        $database = self::database_path();

        if ($database === null || !self::load_reader()) {
            return '';
        }

        $reader = null;

        try {
            $reader = new \MaxMind\Db\Reader($database);
            $metadata = $reader->metadata();
            $type = strtolower((string) ($metadata->databaseType ?? ''));

            if (strpos($type, 'dbip') !== false) {
                return 'dbip';
            }

            if (strpos($type, 'ipinfo') !== false) {
                return 'ipinfo';
            }

            return '';

        } catch (\Throwable $exception) {
            return '';

        } finally {
            if ($reader !== null) {
                try {
                    $reader->close();
                } catch (\Throwable $exception) {
                }
            }
        }
    }

    public static function resolve_country()
    {
        $geo = self::resolve_geo();

        return $geo['country_iso'];
    }

    public static function resolve_geo()
    {
        $result = [
            'country_iso' => 'XX',
        ];

        $ip = isset($_SERVER['REMOTE_ADDR'])
            ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
            : '';

        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return $result;
        }

        $database = self::database_path();

        if ($database === null || !self::load_reader()) {
            return $result;
        }

        $reader = null;

        try {
            $reader = new \MaxMind\Db\Reader($database);
            $record = $reader->get($ip);

            if (!is_array($record)) {
                return $result;
            }

            $country = $record['country_code']
                ?? ($record['country']['iso_code'] ?? 'XX');

            $country = strtoupper((string) $country);

            if (preg_match('/^[A-Z]{2}$/', $country)) {
                $result['country_iso'] = $country;
            }

            return $result;

        } catch (\Throwable $exception) {
            return $result;

        } finally {
            if ($reader !== null) {
                try {
                    $reader->close();
                } catch (\Throwable $exception) {
                }
            }
        }
    }


}
