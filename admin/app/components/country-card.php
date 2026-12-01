<?php
if (!defined('ABSPATH')) {
    exit;
}

$requests = SI_Starter_Dashboard_Data::get_requests();

$country_count = count($countries);
$request_count = array_sum(
    array_map(
        static fn($request) => max(1, (int) ($request['request_count'] ?? 1)),
        $requests
    )
);

$page_counts = SI_Starter_Dashboard_Data::get_page_counts($requests);

$page_total = array_sum($page_counts);
$rank = 0;

$starter_country_data = [
    'WORLD' => [
        'name' => si_starter_text('Welt', 'World'),
        'requests' => $request_count,
        'pages' => $page_counts,
        'pageviews' => $page_total,
    ],
];

$starter_groups = [];

foreach ($requests as $request) {
    $iso = strtoupper((string) ($request['country_code'] ?? ''));

    if (!preg_match('/^[A-Z]{2}$/', $iso)) {
        continue;
    }

    $starter_groups[$iso][] = $request;
}

foreach ($starter_groups as $iso => $country_requests) {
    $country_pages = SI_Starter_Dashboard_Data::get_page_counts(
        $country_requests
    );

    $starter_country_data[$iso] = [
        'name' => $iso,
        'requests' => array_sum(
            array_map(
                static fn($request) => max(1, (int) ($request['request_count'] ?? 1)),
                $country_requests
            )
        ),
        'pages' => $country_pages,
        'pageviews' => array_sum($country_pages),
    ];
}
?>

<div class="sid-country-card">

    <div class="sid-country-card-header">
        <div class="sid-country-identity">
            <div class="sid-country-detail-flag">
                <img
                    class="sid-country-flag-image" id="si-starter-country-flag"
                    src="<?php echo esc_url(SI_STARTER_URL . 'assets/flags/world.svg'); ?>"
                    alt="<?php echo esc_attr(si_starter_text('Welt', 'World')); ?>">
            </div>
            <h2 class="sid-country-card-title" id="si-starter-country-title" role="button" tabindex="0" title="<?php echo esc_attr(si_starter_text('Weltansicht anzeigen', 'Show world view')); ?>"><?php echo esc_html(si_starter_text('Welt', 'World')); ?></h2>
        </div>
    </div>

    <div class="sid-country-card-body">

        <div class="sid-country-primary-value">
            <span class="sid-country-visits-value" id="si-starter-country-visits">
                <?php echo esc_html(number_format_i18n($request_count)); ?>
            </span>
            <span class="sid-country-visits-label"><?php echo esc_html(si_starter_text('Erfasste Zugriffe', 'Recorded accesses')); ?></span>
        </div>

        <div class="sid-country-pages">
            <div class="sid-country-pages-header">
                <div class="sid-country-pages-heading">
                    <div class="sid-country-pages-title" id="si-starter-country-pageviews">
                        <?php echo esc_html(si_starter_text('Davon Seitenaufrufe:', 'Page views:')); ?>
                        <?php echo esc_html(number_format_i18n($page_total)); ?>
                    </div>
                </div>
            </div>

            <div class="sid-country-pages-list" id="si-starter-country-pages-list">
                <?php foreach (array_slice($page_counts, 0, 20, true) as $path => $count) : ?>
                    <?php
                    $rank++;

                    $percent = $page_total > 0
                        ? ($count / $page_total) * 100
                        : 0;
                    ?>
                    <div class="sid-country-page-row">
                        <span class="sid-country-page-rank">
                            <?php echo esc_html(number_format_i18n($rank)); ?>
                        </span>

                        <span class="sid-country-page-name">
                            <?php echo esc_html($path === '/' ? '/home/' : rtrim($path, '/') . '/'); ?>
                        </span>

                        <div class="sid-country-page-chart">
                            <div
                                class="sid-country-page-bar"
                                style="width:<?php echo esc_attr($percent); ?>%">
                            </div>
                        </div>

                        <span class="sid-country-page-value">
                            <?php echo esc_html(number_format_i18n($count)); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</div>
