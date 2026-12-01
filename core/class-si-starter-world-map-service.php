<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SI_Starter_World_Map_Service
{
    public static function render_world(array $countries = []): string
    {
        $file = SI_STARTER_PATH . 'assets/maps/world-map.svg';

        if (!is_readable($file)) {
            return '<p>Weltkarte nicht verfügbar.</p>';
        }

        $svg = file_get_contents($file);

        if ($svg === false) {
            return '<p>Weltkarte konnte nicht geladen werden.</p>';
        }

        $svg = preg_replace(
            '/<svg\b/',
            '<svg class="sid-world-map si-starter-world-map"',
            $svg,
            1
        );

        $country_data = [];

        foreach ($countries as $country) {
            $iso = strtoupper((string) ($country['country_iso'] ?? ''));

            if (!preg_match('/^[A-Z]{2}$/', $iso)) {
                continue;
            }

            $country_data[$iso] = [
                'name' => (string) ($country['country_name'] ?? $iso),
                'count' => max(0, (int) ($country['requests'] ?? 0)),
            ];
        }

        $svg = preg_replace_callback(
            '#<g\b([^>]*\bdata-iso2="([A-Z]{2})"[^>]*)>(.*?)</g>#s',
            static function (array $matches) use ($country_data): string {
                $attributes = $matches[1];
                $iso = $matches[2];
                $content = $matches[3];

                $name = $iso;

                if (preg_match('/\bdata-name="([^"]*)"/', $attributes, $match)) {
                    $name = html_entity_decode(
                        $match[1],
                        ENT_QUOTES | ENT_XML1,
                        'UTF-8'
                    );
                }

                $count = $country_data[$iso]['count'] ?? 0;
                $name = $country_data[$iso]['name'] ?? $name;

                $color = $count > 0 ? '#28a745' : '#d8dde3';

                $content = preg_replace(
                    '/\bfill="[^"]*"/',
                    'fill="' . $color . '"',
                    $content
                );

                $content = preg_replace(
                    '#<title>.*?</title>#s',
                    '',
                    $content
                );

                $title = htmlspecialchars(
                    $name . ' – ' . $count . ' Requests',
                    ENT_XML1 | ENT_QUOTES,
                    'UTF-8'
                );

                return '<g' . $attributes . '><title>' .
                    $title . '</title>' . $content . '</g>';
            },
            $svg
        );

        return $svg;
    }
}
