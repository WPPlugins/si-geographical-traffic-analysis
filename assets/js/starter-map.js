(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const container = document.querySelector('.si-starter-map');
        if (!container) return;

        const svg = container.querySelector('.sid-world-map');
        if (!svg) return;

        const starterConfig = window.siStarterRefreshConfig || {};


        document.querySelectorAll(
            '.si-starter-language-button'
        ).forEach(function (button) {

            button.addEventListener('click', async function () {

                const language = button.dataset.language;

                if (
                    !['de', 'en'].includes(language) ||
                    language === starterConfig.language ||
                    !starterConfig.ajaxUrl ||
                    !starterConfig.languageNonce
                ) {
                    return;
                }

                const buttons = document.querySelectorAll(
                    '.si-starter-language-button'
                );

                buttons.forEach(function (item) {
                    item.disabled = true;
                });

                try {
                    const params = new URLSearchParams();

                    params.set('action', 'si_starter_set_language');
                    params.set('nonce', starterConfig.languageNonce);
                    params.set('language', language);

                    const response = await fetch(
                        starterConfig.ajaxUrl,
                        {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type':
                                    'application/x-www-form-urlencoded'
                            },
                            body: params.toString()
                        }
                    );

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error('Language change failed');
                    }

                    window.location.reload();

                } catch (error) {

                    console.error(error);

                    buttons.forEach(function (item) {
                        item.disabled = false;
                    });

                    alert(
                        starterConfig.language === 'de'
                            ? 'Die Sprache konnte nicht gewechselt werden.'
                            : 'The language could not be changed.'
                    );
                }
            });
        });


        const starterLanguage = starterConfig.language === 'de' ? 'de' : 'en';
        const starterTexts = starterConfig.texts || {};
        const starterWorldLabel = starterTexts.world ||
            (starterLanguage === 'de' ? 'Welt' : 'World');
        const starterPageviewsLabel = starterTexts.pageviews ||
            (starterLanguage === 'de'
                ? 'Davon Seitenaufrufe:'
                : 'Page views:');

        const countryDataElement = document.getElementById('si-starter-country-data');
        const countryData = countryDataElement
            ? JSON.parse(countryDataElement.textContent)
            : {};

        const countryTitle = document.getElementById('si-starter-country-title');
        const countryFlag = document.getElementById('si-starter-country-flag');
        const countryVisits = document.getElementById('si-starter-country-visits');
        const countryPageviews = document.getElementById('si-starter-country-pageviews');
        const countryPagesList = document.getElementById('si-starter-country-pages-list');

        const flagBase = new URL('assets/flags/', countryFlag.src.split('assets/flags/')[0]).href;

        function siStarterSelectCountry(iso, name) {
            const data = countryData[iso] || {
                name: name || iso,
                requests: 0,
                pageviews: 0,
                pages: {}
            };

            const label = iso === 'WORLD'
                ? starterWorldLabel
                : (typeof Intl.DisplayNames === 'function'
                    ? new Intl.DisplayNames([starterLanguage], { type: 'region' }).of(iso)
                    : (name || data.name || iso));

            countryTitle.textContent = label;
            countryVisits.textContent =
                Number(data.requests || 0).toLocaleString(starterLanguage === 'de' ? 'de-DE' : 'en-US');

            countryPageviews.textContent =
                starterPageviewsLabel + ' ' +
                Number(data.pageviews || 0).toLocaleString(
                    starterLanguage === 'de' ? 'de-DE' : 'en-US'
                );

            countryFlag.src = flagBase +
                (iso === 'WORLD' ? 'world' : iso.toLowerCase()) +
                '.svg';
            countryFlag.alt = label;

            countryPagesList.replaceChildren();

            const entries = Object.entries(data.pages || {}).slice(0, 20);
            const total = Number(data.pageviews || 0);

            entries.forEach(function (entry, index) {
                const path = entry[0];
                const count = Number(entry[1]);

                const row = document.createElement('div');
                row.className = 'sid-country-page-row';

                const rank = document.createElement('span');
                rank.className = 'sid-country-page-rank';
                rank.textContent = String(index + 1);

                const page = document.createElement('span');
                page.className = 'sid-country-page-name';
                page.textContent = path === '/'
                    ? '/home/'
                    : path.replace(/\/+$/, '') + '/';

                const chart = document.createElement('div');
                chart.className = 'sid-country-page-chart';

                const bar = document.createElement('div');
                bar.className = 'sid-country-page-bar';
                bar.style.width = total > 0
                    ? (count / total * 100) + '%'
                    : '0%';
                chart.appendChild(bar);

                const value = document.createElement('span');
                value.className = 'sid-country-page-value';
                value.textContent = count.toLocaleString(starterLanguage === 'de' ? 'de-DE' : 'en-US');

                row.append(rank, page, chart, value);
                countryPagesList.appendChild(row);
            });
        }


        const logTable = document.querySelector('.si-starter-log-table');

        if (logTable) {
            const logRows = Array.from(
                logTable.querySelectorAll('tbody tr[data-country]')
            );

            const pageSize = 50;
            const logScroll = logTable.closest('.si-starter-log-table-wrap');
            let logCountry = 'WORLD';
            let logPage = 1;
            let logSortColumn = -1;
            let logSortDirection = 1;

            const logBody = logTable.querySelector('tbody');
            const logHeaders = Array.from(
                logTable.querySelectorAll('thead th[data-si-sort]')
            );
            const logCollator = new Intl.Collator('de', {
                numeric: true,
                sensitivity: 'base'
            });

            function logSortValue(row, column) {
                const cell = row.cells[column];
                const value = cell ? cell.textContent.trim() : '';

                if (column === 3) {
                    return Number(row.dataset.requestCount || 1);
                }

                if (column === 0) {
                    const parts = value.match(/^(\d{2})\.(\d{2})\.(\d{4})$/);
                    return parts
                        ? parts[3] + parts[2] + parts[1]
                        : '';
                }

                return value;
            }

            function sortLogRows() {
                if (logSortColumn < 0) return;

                logRows.sort(function (a, b) {
                    const left = logSortValue(a, logSortColumn);
                    const right = logSortValue(b, logSortColumn);

                    const comparison = logSortColumn === 2
                        ? left - right
                        : logCollator.compare(String(left), String(right));

                    return comparison * logSortDirection;
                });

                logBody.append(...logRows);
            }

            logHeaders.forEach(function (header) {
                const column = header.cellIndex;

                function activateSort() {
                    if (logSortColumn === column) {
                        logSortDirection *= -1;
                    } else {
                        logSortColumn = column;
                        logSortDirection = 1;
                    }

                    logHeaders.forEach(function (item) {
                        item.setAttribute('aria-sort', 'none');
                    });

                    header.setAttribute(
                        'aria-sort',
                        logSortDirection === 1 ? 'ascending' : 'descending'
                    );

                    sortLogRows();
                    logPage = 1;
                    renderLog();
                }

                header.addEventListener('click', activateSort);
                header.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        activateSort();
                    }
                });
            });

            const pager = document.querySelector('.si-starter-log-pagination');
            const count = pager.querySelector('.si-starter-log-page-count');
            const label = pager.querySelector('.si-starter-log-page-label');
            const prev = pager.querySelector('.si-starter-log-prev');
            const next = pager.querySelector('.si-starter-log-next');

            function renderLog() {
                const matches = logRows.filter(function (row) {
                    return logCountry === 'WORLD'
                        || row.dataset.country === logCountry;
                });

                const pages = Math.max(
                    1, Math.ceil(matches.length / pageSize)
                );

                logPage = Math.min(logPage, pages);

                logRows.forEach(function (row) {
                    row.hidden = true;
                });

                matches.slice(
                    (logPage - 1) * pageSize,
                    logPage * pageSize
                ).forEach(function (row) {
                    row.hidden = false;
                });

                count.textContent =
                    matches.length.toLocaleString(starterLanguage === 'de' ? 'de-DE' : 'en-US') + (starterLanguage === 'de' ? ' Zugriffe' : ' requests');

                label.textContent =
                    (starterLanguage === 'de' ? 'Seite ' + logPage + ' von ' + pages : 'Page ' + logPage + ' of ' + pages);

                prev.disabled = logPage <= 1;
                next.disabled = logPage >= pages;

                pager.hidden = matches.length === 0;

                if (logScroll) {
                    logScroll.scrollTop = 0;
                }
            }

            document.addEventListener(
                'si-starter-country-change',
                function (event) {
                    logCountry = String(
                        event.detail.iso || 'WORLD'
                    ).toUpperCase();

                    logPage = 1;
                    renderLog();
                }
            );

            prev.addEventListener('click', function () {
                if (logPage > 1) {
                    logPage--;
                    renderLog();
                }
            });

            next.addEventListener('click', function () {
                logPage++;
                renderLog();
            });

            renderLog();

            document.addEventListener(
                'si-starter-logging-refresh',
                function (event) {
                    const html = event.detail && event.detail.html;

                    if (typeof html !== 'string') return;

                    const parsed = new DOMParser().parseFromString(
                        html,
                        'text/html'
                    );

                    const freshBody = parsed.querySelector(
                        '.si-starter-log-table tbody'
                    );

                    if (!freshBody) return;

                    const freshRows = Array.from(
                        freshBody.querySelectorAll('tr[data-country]')
                    );

                    logBody.replaceChildren(...freshRows);
                    logRows.splice(0, logRows.length, ...freshRows);

                    sortLogRows();
                    renderLog();
                }
            );
        }

        const countries = svg.querySelectorAll('#countries > g[data-iso2]');
        let selected = null;

        function selectCountry(iso) {
            iso = String(iso).trim().toUpperCase();
            const country = svg.querySelector('#countries > g[data-iso2="' + iso + '"]');
            if (!country) return;

            if (selected) selected.classList.remove('selected');
            selected = country;
            selected.classList.add('selected');

            siStarterSelectCountry(iso, country.dataset.name || iso);
            document.dispatchEvent(new CustomEvent(
                'si-starter-country-change',
                { detail: { iso: iso } }
            ));
        }

        if (logTable) {
            logTable.addEventListener('click', function (event) {
                const target = event.target;

                if (!(target instanceof Element)) return;

                const countryCell = target.closest(
                    '.si-starter-log-country'
                );

                if (!countryCell || !logTable.contains(countryCell)) {
                    return;
                }

                const row = countryCell.closest('tr[data-country]');
                if (!row) return;

                const iso = String(row.dataset.country || '')
                    .trim()
                    .toUpperCase();

                if (!/^[A-Z]{2}$/.test(iso) || iso === 'XX') {
                    return;
                }

                selectCountry(iso);
            });
        }

        function resetWorld() {
            if (selected) selected.classList.remove('selected');
            selected = null;
            siStarterSelectCountry('WORLD', 'Welt');
            document.dispatchEvent(new CustomEvent(
                'si-starter-country-change',
                { detail: { iso: 'WORLD' } }
            ));
        }

        const originalViewBox = {
            x: svg.viewBox.baseVal.x,
            y: svg.viewBox.baseVal.y,
            width: svg.viewBox.baseVal.width,
            height: svg.viewBox.baseVal.height
        };

        let zoomLevel = 1;
        const minZoom = 1;
        const maxZoom = 6;

        function zoomMapFromCenter(factor) {
            const nextZoom = Math.min(maxZoom, Math.max(minZoom, zoomLevel * factor));
            if (nextZoom === zoomLevel) return;

            const current = svg.viewBox.baseVal;
            const centerX = current.x + current.width / 2;
            const centerY = current.y + current.height / 2;

            zoomLevel = nextZoom;
            const width = originalViewBox.width / zoomLevel;
            const height = originalViewBox.height / zoomLevel;

            svg.setAttribute('viewBox', [
                centerX - width / 2,
                centerY - height / 2,
                width,
                height
            ].join(' '));
        }

        container.querySelector('.si-starter-zoom-in')
            .addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                zoomMapFromCenter(1.2);
            });

        container.querySelector('.si-starter-zoom-out')
            .addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                zoomMapFromCenter(1 / 1.2);
            });

        function moveMap(deltaX, deltaY) {
            const current = svg.viewBox.baseVal;
            svg.setAttribute('viewBox', [
                current.x + deltaX,
                current.y + deltaY,
                current.width,
                current.height
            ].join(' '));
        }

        svg.addEventListener('wheel', function (event) {
            event.preventDefault();

            const current = svg.viewBox.baseVal;
            const rect = svg.getBoundingClientRect();

            if (!event.ctrlKey && Math.abs(event.deltaX) > 0.1) {
                moveMap(
                    event.deltaX * current.width / rect.width,
                    event.deltaY * current.height / rect.height
                );
                return;
            }

            const mouseX = (event.clientX - rect.left) / rect.width;
            const mouseY = (event.clientY - rect.top) / rect.height;
            const worldX = current.x + mouseX * current.width;
            const worldY = current.y + mouseY * current.height;

            const factor = event.deltaY < 0 ? 1.2 : 1 / 1.2;
            const nextZoom = Math.min(maxZoom, Math.max(minZoom, zoomLevel * factor));
            if (nextZoom === zoomLevel) return;

            zoomLevel = nextZoom;
            const width = originalViewBox.width / zoomLevel;
            const height = originalViewBox.height / zoomLevel;

            svg.setAttribute('viewBox', [
                worldX - mouseX * width,
                worldY - mouseY * height,
                width,
                height
            ].join(' '));
        }, { passive: false });

        let mouseDragging = false;
        let mouseMoved = false;
        let mouseStartX = 0;
        let mouseStartY = 0;
        let mouseStartViewBox = null;

        svg.addEventListener('pointerdown', function (event) {
            if (event.pointerType !== 'mouse' || event.button !== 0) return;

            mouseDragging = true;
            mouseMoved = false;
            mouseStartX = event.clientX;
            mouseStartY = event.clientY;

            const current = svg.viewBox.baseVal;
            mouseStartViewBox = {
                x: current.x,
                y: current.y,
                width: current.width,
                height: current.height
            };
        });

        svg.addEventListener('pointermove', function (event) {
            if (!mouseDragging || !mouseStartViewBox) return;

            const pixelX = event.clientX - mouseStartX;
            const pixelY = event.clientY - mouseStartY;

            if (Math.abs(pixelX) > 3 || Math.abs(pixelY) > 3) {
                mouseMoved = true;
                svg.style.cursor = 'grabbing';
            }

            const rect = svg.getBoundingClientRect();
            const deltaX = pixelX * mouseStartViewBox.width / rect.width;
            const deltaY = pixelY * mouseStartViewBox.height / rect.height;

            svg.setAttribute('viewBox', [
                mouseStartViewBox.x - deltaX,
                mouseStartViewBox.y - deltaY,
                mouseStartViewBox.width,
                mouseStartViewBox.height
            ].join(' '));
        });

        function stopMouseDrag() {
            mouseDragging = false;
            mouseStartViewBox = null;
            svg.style.cursor = '';
        }

        svg.addEventListener('pointerup', stopMouseDrag);
        svg.addEventListener('pointercancel', stopMouseDrag);
        svg.addEventListener('pointerleave', stopMouseDrag);

        countries.forEach(function (country) {
            country.addEventListener('click', function (event) {
                event.stopPropagation();

                if (mouseMoved) {
                    mouseMoved = false;
                    return;
                }

                selectCountry(country.dataset.iso2);
            });
        });

        svg.addEventListener('click', function () {
            if (mouseMoved) {
                mouseMoved = false;
                return;
            }

            resetWorld();
        });

        const refreshConfig = window.siStarterRefreshConfig;

        if (refreshConfig && refreshConfig.ajaxUrl && refreshConfig.nonce) {
            let refreshRunning = false;

            async function refreshDashboard() {
                if (refreshRunning || document.visibilityState !== 'visible') {
                    return;
                }

                refreshRunning = true;

                try {
                    const params = new URLSearchParams({
                        action: 'si_starter_dashboard_refresh',
                        nonce: refreshConfig.nonce,
                        range: new URLSearchParams(window.location.search)
                            .get('range') || 'today'
                    });

                    const response = await fetch(refreshConfig.ajaxUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: params
                    });

                    if (!response.ok) return;

                    const result = await response.json();

                    if (!result.success || !result.data) return;

                    if (typeof result.data.stand === 'string') {
                        const status = document.querySelector(
                            '.si-starter-dashboard .suic-stand'
                        );

                        if (status) {
                            status.textContent =
                                'Status: ' + result.data.stand;
                        }
                    }

                    if (typeof result.data.logging_html === 'string') {
                        document.dispatchEvent(new CustomEvent(
                            'si-starter-logging-refresh',
                            {
                                detail: {
                                    html: result.data.logging_html
                                }
                            }
                        ));
                    }

                    if (Array.isArray(result.data.countries)) {
                        const countryCounts = new Map();

                        result.data.countries.forEach(function (country) {
                            const iso = String(
                                country.country_iso || ''
                            ).toUpperCase();

                            countryCounts.set(
                                iso,
                                Number(country.requests || 0)
                            );
                        });

                        countries.forEach(function (country) {
                            const iso = country.dataset.iso2;
                            const requests = countryCounts.get(iso) || 0;

                            country.setAttribute(
                                'fill',
                                requests > 0 ? '#28a745' : '#d8dde3'
                            );

                            country.querySelectorAll('path').forEach(
                                function (path) {
                                    path.setAttribute(
                                        'fill',
                                        requests > 0 ? '#28a745' : '#d8dde3'
                                    );
                                }
                            );
                        });
                    }

                    if (
                        result.data.country_data &&
                        typeof result.data.country_data === 'object' &&
                        !Array.isArray(result.data.country_data)
                    ) {
                        Object.keys(countryData).forEach(function (iso) {
                            delete countryData[iso];
                        });

                        Object.assign(
                            countryData,
                            result.data.country_data
                        );

                        const currentIso = selected
                            ? selected.dataset.iso2
                            : 'WORLD';

                        siStarterSelectCountry(
                            currentIso,
                            selected ? selected.dataset.name : starterWorldLabel
                        );
                    }
                } catch (error) {
                    console.error('STARTER Dashboard-Refresh:', error);
                } finally {
                    refreshRunning = false;
                }
            }

            window.setInterval(
                refreshDashboard,
                Math.max(30000, Number(refreshConfig.interval) || 30000)
            );
        }

        countryTitle.addEventListener('click', resetWorld);
        countryTitle.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                resetWorld();
            }
        });
    });
})();
