<?php
/**
 * Plugin Name: SI Geographical Traffic Analysis
 * Description: Geographic Access Transparency for WordPress.
 * Version: 1.23
 * Requires at least: 5.3
 * Requires PHP: 8.0
 * Author: Security Insight Technologies UG (haftungsbeschränkt)
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: security-insight-starter
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SI_STARTER_VERSION', '1.23');
define('SI_STARTER_FILE', __FILE__);
define('SI_STARTER_PATH', plugin_dir_path(__FILE__));
define('SI_STARTER_URL', plugin_dir_url(__FILE__));







function si_starter_language(): string
{
    $user_id = get_current_user_id();

    if ($user_id > 0) {
        $selected = get_user_meta(
            $user_id,
            'si_starter_language',
            true
        );

        if (in_array($selected, ['de', 'en'], true)) {
            return $selected;
        }
    }

    $locale = str_replace('-', '_', get_locale());

    return preg_match('/^de(?:_|$)/i', $locale)
        ? 'de'
        : 'en';
}




function si_starter_text(string $german, string $english): string
{
    return si_starter_language() === 'de'
        ? $german
        : $english;
}

require_once SI_STARTER_PATH . 'core/storage/class-si-starter-storage.php';
require_once SI_STARTER_PATH . 'core/class-si-starter-geo-resolver.php';
require_once SI_STARTER_PATH . 'core/class-si-starter-reference-data.php';
require_once SI_STARTER_PATH . 'core/class-si-starter-type-detector.php';
require_once SI_STARTER_PATH . 'core/class-si-starter-request-collector.php';
require_once SI_STARTER_PATH . 'core/class-si-iso-countries.php';
require_once SI_STARTER_PATH . 'core/class-si-starter-world-map-service.php';
require_once SI_STARTER_PATH . 'core/class-si-starter-dashboard-data.php';



register_activation_hook(
    SI_STARTER_FILE,
    ['SI_Starter_Storage', 'activate']
);

add_action(
    'admin_init',
    ['SI_Starter_Storage', 'maybe_upgrade']
);







add_action('admin_init', 'si_starter_register_privacy_policy');

function si_starter_register_privacy_policy(): void
{
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    $geo_provider = SI_Starter_Geo_Resolver::database_provider();

    $geo_database = [
        'ipinfo' => 'IPinfo Lite',
        'dbip' => 'DB-IP Country Lite',
    ][$geo_provider] ?? '';

    $geo_database_de = [
        'ipinfo' => 'der IPinfo-Lite-Datenbank',
        'dbip' => 'der DB-IP-Country-Lite-Datenbank',
    ][$geo_provider] ?? 'einer lokalen IP-Geolokalisierungsdatenbank';

    $geo_database_en = $geo_database !== ''
        ? 'a ' . $geo_database . ' database'
        : 'a local IP geolocation database';

    $content = si_starter_text(
        '<h3>SI Geographical Traffic Analysis</h3>'
        . '<p>SI Geographical Traffic Analysis verarbeitet IP-Adressen '
        . 'vorübergehend zur lokalen Bestimmung des Herkunftslandes '
        . 'mithilfe ' . esc_html($geo_database_de) . '. IP-Adressen werden '
        . 'nicht im STARTER-Zugriffsprotokoll gespeichert und '
        . 'für die Länderbestimmung nicht an externe Anbieter übertragen.</p>'
        . '<p>Das Plugin speichert lokal Ländercode, Datum und Uhrzeit, '
        . 'aufgerufenen URL-Pfad, HTTP-Methode, HTTP-Status, '
        . 'Zugriffsklassifizierung und Anzahl der Zugriffe. '
        . 'Bei zusammengefassten Einträgen wird zusätzlich '
        . 'der Zeitpunkt des letzten Zugriffs gespeichert.</p>'
        . '<p>Gleichartige Zugriffe werden innerhalb einer Stunde '
        . 'zusammengefasst. Das Protokoll enthält maximal '
        . '5.000 Einträge. Die tatsächliche Speicherdauer '
        . 'hängt vom Zugriffsaufkommen ab.</p>'
        . '<p>Bei der Deinstallation wird die STARTER-eigene '
        . 'Protokolltabelle einschließlich ihrer Daten gelöscht. '
        . 'Die gewählte Sprache kann in den WordPress-'
        . 'Benutzermetadaten gespeichert werden.</p>',

        '<h3>SI Geographical Traffic Analysis</h3>'
        . '<p>SI Geographical Traffic Analysis temporarily processes IP '
        . 'addresses to determine the country of origin locally '
        . 'using ' . esc_html($geo_database_en) . '. IP addresses are not stored '
        . 'in the STARTER request log or transmitted to external providers '
        . 'for geographic lookup.</p>'
        . '<p>The plugin locally stores country code, request '
        . 'date and time, requested URL path, HTTP method, '
        . 'HTTP status, request classification, and request count. '
        . 'For aggregated entries, the last request timestamp '
        . 'is also stored.</p>'
        . '<p>Matching requests are aggregated within hourly '
        . 'intervals. The request log retains up to 5,000 entries. '
        . 'Actual retention time depends on website traffic.</p>'
        . '<p>Uninstalling the plugin removes its request logging '
        . 'database table and associated data. The selected '
        . 'interface language may be stored in WordPress '
        . 'user metadata.</p>'
    );

    wp_add_privacy_policy_content(
        'SI Geographical Traffic Analysis',
        wp_kses_post($content)
    );
}







add_filter('admin_body_class', function ($classes) {
    $screen = get_current_screen();

    if (
        !$screen
        || $screen->id !== 'toplevel_page_security-insight-starter'
    ) {
        return $classes;
    }

    return trim((string) $classes . ' si-starter-application-mode');
}, 99999);

add_action('admin_enqueue_scripts', 'si_starter_enqueue_admin_styles');

add_action('admin_enqueue_scripts', function ($hook): void {
    if ($hook !== 'toplevel_page_security-insight-starter') {
        return;
    }

    wp_add_inline_style(
        'si-starter-shell',
        'html, body, #wpwrap, #wpcontent, #wpbody, #wpbody-content {
            background-color: #102235;
        }'
    );
}, 20);

function si_starter_enqueue_admin_styles($hook): void
{
    if ($hook !== 'toplevel_page_security-insight-starter') {
        return;
    }

    wp_enqueue_style(
        'si-starter-shell',
        SI_STARTER_URL . 'assets/css/starter-shell.css',
        [],
        filemtime(SI_STARTER_PATH . 'assets/css/starter-shell.css')
    );

    wp_enqueue_script(
        'si-starter-map',
        SI_STARTER_URL . 'assets/js/starter-map.js',
        [],
        filemtime(SI_STARTER_PATH . 'assets/js/starter-map.js'),
        true
    );

    wp_add_inline_script(
        'si-starter-map',
        'window.siStarterRefreshConfig = ' . wp_json_encode([
            'ajaxUrl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('si_starter_dashboard_refresh'),
            'interval' => 30000,
            'language' => si_starter_language(),
            'languageNonce' => wp_create_nonce('si_starter_set_language'),
            'texts' => [
                'world' => si_starter_text('Welt', 'World'),
                'pageviews' => si_starter_text(
                    'Davon Seitenaufrufe:',
                    'Page views:'
                ),
            ],
        ]) . ';',
        'before'
    );
}

add_action('admin_menu', 'si_starter_register_admin_menu');

add_action(
    'wp_ajax_si_starter_set_language',
    'si_starter_ajax_set_language'
);

function si_starter_ajax_set_language(): void
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(
            ['message' => 'Permission denied.'],
            403
        );
    }

    check_ajax_referer('si_starter_set_language', 'nonce');

    $language = isset($_POST['language'])
        ? sanitize_key(wp_unslash($_POST['language']))
        : '';

    if (!in_array($language, ['de', 'en'], true)) {
        wp_send_json_error(
            ['message' => 'Invalid language.'],
            400
        );
    }

    update_user_meta(
        get_current_user_id(),
        'si_starter_language',
        $language
    );

    wp_send_json_success([
        'language' => $language,
    ]);
}

add_action(
    'wp_ajax_si_starter_dashboard_refresh',
    'si_starter_ajax_dashboard_refresh'
);

function si_starter_ajax_dashboard_refresh(): void
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(
            ['message' => si_starter_text('Keine Berechtigung.', 'Permission denied.')],
            403
        );
    }

    check_ajax_referer('si_starter_dashboard_refresh', 'nonce');

    $range = isset($_POST['range'])
        ? sanitize_key(wp_unslash($_POST['range']))
        : 'today';

    if (!in_array(
        $range,
        ['today', 'yesterday', '7d', '30d', 'month', 'all'],
        true
    )) {
        wp_send_json_error(
            ['message' => si_starter_text('Ungueltiger Zeitraum.', 'Invalid date range.')],
            400
        );
    }

    $_GET['range'] = $range;

    $countries = SI_Starter_Dashboard_Data::get_country_data();

    ob_start();
    require SI_STARTER_PATH . 'admin/app/components/logging-table.php';
    $logging_html = ob_get_clean();

    ob_start();
    require SI_STARTER_PATH . 'admin/app/components/country-card.php';
    ob_end_clean();

    wp_send_json_success([
        'countries' => $countries,
        'country_data' => $starter_country_data,
        'logging_html' => $logging_html,
        'stand' => wp_date(
            get_option('date_format') . ' ' . get_option('time_format'),
            time()
        ),
    ]);
}

function si_starter_register_admin_menu(): void
{
    add_menu_page(
        'SI Geographical Traffic Analysis',
        'SI Starter',
        'manage_options',
        'security-insight-starter',
        'si_starter_render_dashboard',
        'dashicons-shield',
        58
    );
}

function si_starter_render_dashboard(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $countries = SI_Starter_Dashboard_Data::get_country_data();

    $total_requests = array_sum(
        array_column($countries, 'requests')
    );

    $shield = '<svg width="20" height="20" viewBox="0 0 24 24"
        xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M12 2.25L20.25 6.1V12.2C20.25 17.25 16.85 21.35 12 22.65C7.15 21.35 3.75 17.25 3.75 12.2V6.1L12 2.25Z"
            fill="#5FA8A0"
            stroke="#FFFFFF"
            stroke-width="1.6"
            stroke-linejoin="round"/>
        <circle cx="12" cy="11.5" r="2.2" fill="#FFFFFF"/>
    </svg>';

    echo '<div class="wrap si-starter-dashboard">';
    echo '<div class="app-shell">';

    echo '<header class="suic-header">';

    echo '<div class="suic-header-left">';
    echo '<span class="suic-brandmark">' .
        wp_kses(
            $shield,
            [
                'svg' => [
                    'width'       => true,
                    'height'      => true,
                    'viewbox'     => true,
                    'xmlns'       => true,
                    'aria-hidden' => true,
                ],
                'path' => [
                    'd'               => true,
                    'fill'            => true,
                    'stroke'          => true,
                    'stroke-width'    => true,
                    'stroke-linejoin' => true,
                ],
                'circle' => [
                    'cx'   => true,
                    'cy'   => true,
                    'r'    => true,
                    'fill' => true,
                ],
            ]
        ) .
        '</span>';
    echo '<div class="suic-brandstack">';
    echo '<div class="suic-brandtitle">Security Insight</div>';
    echo '<div class="suic-brandsubtitle">Web Access Intelligence</div>';
    echo '</div>';
    echo '</div>';

    echo '<div class="suic-header-center">';
    echo '<div class="si-section-title">';
    echo esc_html('SI Geographical Traffic Analysis');
    echo '</div>';
    echo '</div>';

    echo '<div class="suic-header-right">';

    echo '<a class="suic-upgrade-btn"
        href="https://security-insight.net/#premium"
        target="_blank"
        rel="noopener noreferrer">UPGRADE</a>';

    echo '<span class="suic-stand">' . esc_html(si_starter_text('Status:', 'Status:')) . ' '
        . esc_html(
            wp_date(
                get_option('date_format') . ' ' . get_option('time_format'),
                time()
            )
        )
        . '</span>';

    echo '<div class="si-starter-header-tools">';

    echo '<div class="si-starter-language-switch"
        role="group"
        aria-label="Dashboard language">';

    foreach (['de' => '🇩🇪', 'en' => '🇬🇧'] as $language => $flag) {
        $active = si_starter_language() === $language;

        echo '<button
            type="button"
            class="si-starter-language-button'
            . ($active ? ' is-active' : '')
            . '"
            data-language="' . esc_attr($language) . '"
            aria-label="' . esc_attr(
                $language === 'de' ? 'Deutsch' : 'English'
            ) . '"
            aria-pressed="' . ($active ? 'true' : 'false') . '">'
            . esc_html($flag)
            . '</button>';
    }

    echo '</div>';

    echo '<span class="si-starter-social-divider"
        aria-hidden="true"></span>';

    echo '<div class="si-starter-social-icons"
        aria-label="Social Media">';

    echo '<span class="si-starter-social-icon"
        title="Instagram" aria-label="Instagram">
        <svg viewBox="0 0 24 24" width="18" height="18"
            fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round"
            aria-hidden="true">
            <rect x="2.5" y="2.5" width="19" height="19" rx="5"/>
            <circle cx="12" cy="12" r="4"/>
            <circle cx="17.6" cy="6.5" r="1" fill="currentColor"
                stroke="none"/>
        </svg></span>';

    echo '<span class="si-starter-social-icon"
        title="LinkedIn" aria-label="LinkedIn">
        <svg viewBox="0 0 24 24" width="18" height="18"
            fill="currentColor" aria-hidden="true">
            <path d="M20.5 2H3.5C2.67 2 2 2.67 2 3.5v17
            c0 .83.67 1.5 1.5 1.5h17c.83 0 1.5-.67 1.5-1.5v-17
            c0-.83-.67-1.5-1.5-1.5zM8 19H5V9h3v10z
            M6.5 7.7a1.7 1.7 0 1 1 0-3.4 1.7 1.7 0 0 1 0 3.4z
            M19 19h-3v-5.2c0-1.3-.03-3-1.85-3
            -1.85 0-2.15 1.45-2.15 2.9V19H9V9h2.9v1.36h.04
            c.4-.76 1.39-1.56 2.86-1.56
            3.06 0 4.2 1.96 4.2 4.5V19z"/>
        </svg></span>';

    echo '</div>';
    echo '</div>';

    echo '</div>';

    echo '</header>';

    echo '<main class="si-starter-workspace">';

    $range = SI_Starter_Dashboard_Data::get_range();

    $ranges = [
        'today'     => si_starter_text('Heute', 'Today'),
        'yesterday' => si_starter_text('Gestern', 'Yesterday'),
        '7d'        => si_starter_text('Letzte 7 Tage', 'Last 7 days'),
        '30d'       => si_starter_text('Letzte 30 Tage', 'Last 30 days'),
        'month'     => si_starter_text('Dieser Monat', 'This month'),
        'all'       => si_starter_text('Alle Zeiträume', 'All time'),
    ];

    echo '<nav class="si-starter-filter-row" aria-label="' . esc_attr(si_starter_text('Zeitraum', 'Date range')) . '">';
    echo '<span class="si-starter-filter-label">';
    echo '<span class="dashicons dashicons-calendar-alt"></span>';
    echo esc_html(si_starter_text('Zeitraum:', 'Date range:')) . '</span>';

    foreach ($ranges as $key => $label) {
        $url = add_query_arg(
            [
                'page'  => 'security-insight-starter',
                'range' => $key,
            ],
            admin_url('admin.php')
        );

        $active = $range === $key ? ' active' : '';

        echo '<a class="si-starter-filter-button'
            . esc_attr($active)
            . '" href="' . esc_url($url) . '">'
            . esc_html($label)
            . '</a>';
    }

    echo '</nav>';

    echo '<div class="si-starter-map-row">';

    echo '<section class="si-starter-panel si-starter-world-panel">';
    echo '<div class="si-starter-panel-header">';
    echo '<strong>' . esc_html(si_starter_text('Weltkarte der Länderzugriffe', 'World map of country accesses')) . '</strong>';
    echo '<span class="si-starter-legend">';
    echo '<span><i class="si-starter-dot si-starter-dot-green"></i>' . esc_html(si_starter_text('Zugriffe', 'Accesses')) . '</span>';
    echo '<span><i class="si-starter-dot si-starter-dot-gray"></i>' . esc_html(si_starter_text('Keine Zugriffe', 'No accesses')) . '</span>';
    echo '</span>';
    echo '</div>';

    echo '<div class="si-starter-map">';
    echo '<div class="si-starter-map-controls">';
    echo '<button type="button" class="si-starter-zoom-in" aria-label="' . esc_attr(si_starter_text('Karte vergrößern', 'Zoom in')) . '">+</button>';
    echo '<button type="button" class="si-starter-zoom-out" aria-label="' . esc_attr(si_starter_text('Karte verkleinern', 'Zoom out')) . '">−</button>';
    echo '</div>';
    echo wp_kses(
        SI_Starter_World_Map_Service::render_world($countries),
        [
            'svg' => [
                'class'   => true,
                'width'   => true,
                'height'  => true,
                'viewbox' => true,
                'version' => true,
            ],
            'g' => [
                'id'             => true,
                'data-continent' => true,
                'data-iso2'      => true,
                'data-iso3'      => true,
                'data-name'      => true,
                'data-region'    => true,
            ],
            'polygon' => [
                'points'       => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
            ],
            'title' => [],
            'desc'  => [],
            'p'     => [],
        ]
    );
    echo '</div>';
    echo '</section>';

    echo '<section class="si-starter-panel si-starter-country-panel">';
    require SI_STARTER_PATH . 'admin/app/components/country-card.php';
    echo '</section>';

    echo '<script type="application/json" id="si-starter-country-data">';
    echo wp_json_encode(
        $starter_country_data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    echo '</script>';

    echo '</div>';

    require SI_STARTER_PATH . 'admin/app/components/logging-table.php';

    echo '</main>';

    echo '<footer class="suic-footer">';

    echo '<div class="suic-footer-col suic-footer-col-left">';
    echo '<span class="suic-footer-product">Security Insight</span>';
    echo '<span class="suic-footer-meta"> v'
        . esc_html(SI_STARTER_VERSION)
        . ' • STARTER Edition</span>';
    echo '</div>';

    echo '<div class="suic-footer-col suic-footer-col-center">';
    echo '<a class="suic-footer-link" href="https://security-insight.net"
        target="_blank" rel="noopener noreferrer">security-insight.net</a>';
    echo '</div>';

    echo '<div class="suic-footer-col suic-footer-col-right">';

    $geo_provider = SI_Starter_Geo_Resolver::database_provider();

    $geo_sources = [
        'ipinfo' => [
            'name' => 'IPinfo',
            'url' => 'https://ipinfo.io/',
        ],
        'dbip' => [
            'name' => 'DB-IP',
            'url' => 'https://db-ip.com/',
        ],
    ];

    if (isset($geo_sources[$geo_provider])) {
        $geo_source = $geo_sources[$geo_provider];

        echo '<span class="suic-footer-maxmind">';
        echo 'IP address data powered by ';
        echo '<a href="' . esc_url($geo_source['url']) . '"
            target="_blank" rel="noopener noreferrer">'
            . esc_html($geo_source['name'])
            . '</a>';
        echo '</span>';
    }

    echo '</div>';

    echo '</footer>';

    echo '</div>';
    echo '</div>';
}
