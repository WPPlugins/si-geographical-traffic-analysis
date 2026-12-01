=== SI Geographical Traffic Analysis ===
Contributors: securityinsightnet
Tags: analytics, statistics, geolocation, visitor tracking, traffic
Requires at least: 5.3
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.23
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

See where your website traffic comes from with an interactive world map, country statistics, and request logs. No registration required.

== Description ==

SI Geographical Traffic Analysis is a free WordPress plugin that provides geographic website traffic insights through an interactive world map and synchronized request logging.

Discover which countries access your website, explore country-specific traffic, and examine individual requests — all from a single, easy-to-use dashboard.

= Key Features =

* Interactive World Map: Zoom in, zoom out, and move around the map to explore worldwide traffic.
* Country Traffic Insights: Hover over a country to see its name and request count for the selected time period.
* New Country Highlights: Newly detected countries are highlighted in yellow.
* Interactive Country Selection: Click a country to display its page requests and filter the corresponding request logs.
* Synchronized Dashboard: Selecting a country in the request log also highlights it in the country overview.
* Time-Based Analysis: Explore traffic using the available time filters.
* Sortable Request Logs: Sort recorded requests by supported columns, including date, request count, scenario, country, page/path, and request type.
* Detailed Request Information: Review request dates, times, actions, request counts, countries, paths, HTTP methods, and request classifications.
* Automatic Dashboard Refresh: Traffic statistics, country insights, and request logs refresh automatically every 30 seconds without reloading the page.
* Efficient Logging: Repeated matching requests are aggregated within hourly intervals.
* Local Geographic Detection: Country identification uses a locally stored DB-IP Country Lite database.
* Bilingual Interface: Available in English and German.
* No Registration Required: Install, activate, and start exploring your website traffic.

= Free to Start. More When You Need It. =

SI Geographical Traffic Analysis is a fully functional, free entry-level plugin.

For additional capabilities, Security Insight BASIC is also available free of charge with registration.

Security Insight PREMIUM offers further advanced functionality.

== Installation ==

1. Install SI Geographical Traffic Analysis through the WordPress plugin directory.
2. Activate the plugin in your WordPress administration area.
3. Open SI Geographical Traffic Analysis from the WordPress admin menu.
4. Explore your website traffic using the interactive world map, country statistics, and request log.

No account, registration, license key, or external service connection is required to use SI Geographical Traffic Analysis.

The interface is available in English and German.

== Frequently Asked Questions ==

= Is SI Geographical Traffic Analysis free? =

Yes. SI Geographical Traffic Analysis is free to install and use.

= Do I need to register or create an account? =

No. STARTER does not require registration, an account, or a license key.

= Does SI Geographical Traffic Analysis send visitor data to an external server? =

Visitor request data is processed and stored locally within your WordPress installation. Geographic country identification uses a locally stored DB-IP Country Lite database.

No external Security Insight account is required.

= Which languages are supported? =

The interface supports English and German.

= How does the interactive world map work? =

Hover over a country to see its name and request count. Click a country to view its traffic and filter the corresponding request logs.

= Can I zoom and move the map? =

Yes. The world map supports zooming and panning.

= What do yellow countries mean? =

Newly detected countries are highlighted in yellow.

= Can I sort the request log? =

Yes. Supported columns can be sorted, including date, request count, scenario, country, page/path, and request type.

= Does the dashboard update automatically? =

Yes. Dashboard data is refreshed automatically every 30 seconds without reloading the page.

= What is the difference between STARTER, BASIC, and PREMIUM? =

STARTER is free and requires no registration.

BASIC is also free but requires registration and provides additional capabilities.

PREMIUM provides further advanced functionality.

== Privacy ==

SI Geographical Traffic Analysis processes website request information locally within the WordPress installation.

The request log stores timestamps, country codes, HTTP methods, request types, requested paths, HTTP status codes, and aggregated request counts.

IP addresses are used temporarily for local geographic country detection but are not stored in the STARTER request log.

Country identification uses a locally stored DB-IP Country Lite database.

IP address data powered by DB-IP: https://db-ip.com/
DB-IP Country Lite data is licensed under CC BY 4.0:
https://creativecommons.org/licenses/by/4.0/

The plugin provides privacy policy guidance in the WordPress administration area under Settings > Privacy.

== Screenshots ==

1. SI Geographical Traffic Analysis dashboard with an interactive world map, country traffic statistics, time filters, and detailed request logs with aggregated request counts.

== Changelog ==

= 1.23 =

* Updated geographic country detection to the locally stored DB-IP Country Lite database.
* Updated plugin branding to SI Geographical Traffic Analysis.
* Updated geographic data attribution and third-party licensing information.
* Improved geographic data packaging and release validation.


= 1.22 =

* Switched geographic country detection to the locally stored IPinfo Lite database.
* Removed the obsolete GeoLite2 database.
* Updated the MaxMind DB Reader library to version 1.15.0.
* Fixed country request counts to correctly reflect aggregated requests.
* Improved country flag encoding.
* Improved dashboard performance by caching request data within each PHP request.
* Removed an unnecessary database count query from the request log.
* Improved compatibility with WordPress post query filters.
* Removed internal database lock diagnostic logging.
* Improved uninstall variable naming.
* Updated privacy information, geographic data attribution, and third-party license notices.

= 1.18.1 =

* Added German and English language support.
* Improved dashboard usability and interface translations.
* Fixed horizontal scrolling of the request log table on iPad devices.
* Improved sanitization of incoming HTTP request data.
* Updated stylesheet integration to use the WordPress enqueue API.
* Provided human-readable JavaScript source code.
* Removed the registered trademark symbol from the plugin footer.
* Additional stability and compatibility improvements.

= 1.17 =

* Fixed a country ISO class conflict.
* Updated the GeoLite2 country database.

= 1.15 =

* Initial public release of Security Insight STARTER.
