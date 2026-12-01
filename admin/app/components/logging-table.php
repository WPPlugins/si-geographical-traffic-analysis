<?php

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$requests = SI_Starter_Dashboard_Data::get_log_requests();
$range = SI_Starter_Dashboard_Data::get_range();

$pages = get_posts([
    'post_type' => 'page',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
    'suppress_filters' => false,
]);

$page_options = [];

foreach ($pages as $page) {
    $url = get_permalink($page->ID);
    $path = wp_parse_url($url, PHP_URL_PATH);

    if (!is_string($path)) {
        continue;
    }

    $normalized = '/' . trim($path, '/');
    $page_options[$normalized] = get_the_title($page->ID);
}

$filtered = $requests;

$per_page = 50;
$total = count($filtered);
$total_pages = max(1, (int) ceil($total / $per_page));

$current_page = isset($_GET['log_paged'])
    ? max(1, absint($_GET['log_paged']))
    : 1;

$current_page = min($current_page, $total_pages);

$visible = $filtered;

$base_url = admin_url('admin.php');

$query = [
    'page' => 'security-insight-starter',
    'range' => $range,
];

?>

<section class="si-starter-panel si-starter-logging-panel">

    <div class="si-starter-logging-body">

        <div class="si-starter-log-table-wrap">

            <table class="si-starter-log-table">

                <thead>
                    <tr>
                        <th data-si-sort="date" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Datum', 'Date')); ?></th>
                        <th><?php echo esc_html(si_starter_text('Uhrzeit', 'Time')); ?></th>
                        <th><?php echo esc_html(si_starter_text('Aktion', 'Action')); ?></th>
                        <th data-si-sort="count" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Anzahl', 'Count')); ?></th>
                        <th data-si-sort="text" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Szenario', 'Scenario')); ?></th>
                        <th data-si-sort="text" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Land', 'Country')); ?></th>
                        <th data-si-sort="text" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Seite / Pfad', 'Page / Path')); ?></th>
                        <th data-si-sort="text" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Typ (WER)', 'Type (WHO)')); ?></th>
                        <th data-si-sort="text" tabindex="0" aria-sort="none"><?php echo esc_html(si_starter_text('Methode', 'Method')); ?></th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$visible) : ?>

                    <tr>
                        <td colspan="9" class="si-starter-log-empty">
                            <?php echo esc_html(si_starter_text('Keine Zugriffe für diese Auswahl vorhanden.', 'No requests found for this selection.')); ?>
                        </td>
                    </tr>

                <?php else : ?>

                    <?php foreach ($visible as $request) : ?>

                        <?php
                        $utc = (string) ($request['accessed_at'] ?? '');
                        $timestamp = strtotime($utc . ' UTC');

                        $date = $timestamp
                            ? wp_date('d.m.Y', $timestamp)
                            : '–';

                        $time = $timestamp
                            ? wp_date('H:i:s', $timestamp)
                            : '–';

                        $iso = strtoupper((string) ($request['country_code'] ?? ''));

                        $country = (
                            preg_match('/^[A-Z]{2}$/', $iso)
                            && $iso !== 'XX'
                        )
                            ? SI_Starter_ISO_Countries::label($iso)
                            : si_starter_text('Unbekannt', 'Unknown');

                        $path = (string) ($request['request_path'] ?? '/');
                        $display_path = $path === '/' ? '/home/' : $path;
                        $method = (string) ($request['request_method'] ?? '');
                        $request_count = max(1, (int) ($request['request_count'] ?? 1));

                        $request_type = (string) ($request['request_type'] ?? 'unknown');
                        $request_types = SI_Starter_Reference_Data::request_types();
                        $request_type_label = $request_types[$request_type]
                            ?? $request_types['unknown'];

                        $normalized_path = wp_parse_url($path, PHP_URL_PATH);
                        $normalized_path = is_string($normalized_path)
                            ? '/' . trim($normalized_path, '/')
                            : '/';

                        $scenario = isset($page_options[$normalized_path])
                            ? si_starter_text('Seitenaufruf', 'Page view')
                            : si_starter_text('Systemaufruf', 'System request');

                        $valid_country = preg_match('/^[A-Z]{2}$/', $iso)
                            && $iso !== 'XX';

                        $flag = $valid_country
                            ? SI_STARTER_URL . 'assets/flags/' . strtolower($iso) . '.svg'
                            : '';
                        ?>

                        <tr data-country="<?php echo esc_attr($iso); ?>"
                            data-request-count="<?php echo esc_attr($request_count); ?>">
                            <td><?php echo esc_html($date); ?></td>
                            <td><?php echo esc_html($time); ?></td>
                            <td>
                                <span class="si-starter-log-allowed">
                                    <span aria-hidden="true">✓</span> <?php echo esc_html(si_starter_text('Erlaubt', 'Allowed')); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html(number_format_i18n($request_count)); ?></td>
                            <td><?php echo esc_html($scenario); ?></td>
                            <td>
                                <span class="si-starter-log-country">
                                    <?php if ($flag !== '') : ?>
                                        <img src="<?php echo esc_url($flag); ?>"
                                             alt="" loading="lazy">
                                    <?php endif; ?>
                                    <span title="<?php echo esc_attr($country); ?>">
                                        <?php echo esc_html($country); ?>
                                    </span>
                                </span>
                            </td>
                            <td title="<?php echo esc_attr($display_path); ?>">
                                <?php echo esc_html($display_path); ?>
                            </td>
                            <td>
                                <span class="si-type-badge si-type-<?php echo esc_attr($request_type); ?>">
                                    <?php echo esc_html($request_type_label); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($method); ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <nav class="si-starter-log-pagination"
             aria-label="<?php echo esc_attr(si_starter_text('Protokollseiten', 'Log pages')); ?>">
            <span class="si-starter-log-page-count"></span>
            <button type="button" class="si-starter-log-prev"><?php echo esc_html(si_starter_text('Zurück', 'Previous')); ?></button>
            <span class="si-starter-log-page-label"></span>
            <button type="button" class="si-starter-log-next"><?php echo esc_html(si_starter_text('Weiter', 'Next')); ?></button>
        </nav>

    </div>

</section>
