document.addEventListener('DOMContentLoaded', function () {
    const dashboard = document.querySelector('.sta-dashboard');

    if (!dashboard) {
        return;
    }

    /*
     * Keep WordPress / Freemius notices out of dashboard cards.
     */
    const noticeArea = document.getElementById(
        'sta-dashboard-notices'
    );

    const moveNotices = function () {
        if (!noticeArea) {
            return;
        }

        const notices = document.querySelectorAll(
            '.sta-dashboard .fs-notice, ' +
            '.sta-dashboard .notice, ' +
            '.sta-dashboard .updated, ' +
            '.sta-dashboard .error'
        );

        notices.forEach(function (notice) {
            if (noticeArea.contains(notice)) {
                return;
            }

            const misplaced = notice.closest(
                '.sta-stat-card, ' +
                '.sta-panel, ' +
                '.sta-system-status, ' +
                '.sta-statistics-grid, ' +
                '.sta-dashboard-content'
            );

            if (misplaced) {
                noticeArea.appendChild(notice);
            }
        });
    };

    moveNotices();

    const noticeObserver = new MutationObserver(function () {
        moveNotices();
    });

    noticeObserver.observe(
        dashboard,
        {
            childList: true,
            subtree: true
        }
    );

    /*
     * Live dashboard refresh.
     */
    const ajaxUrl = dashboard.dataset.ajaxUrl || '';
    const nonce = dashboard.dataset.dashboardNonce || '';

    if (!ajaxUrl || !nonce) {
        return;
    }

    let refreshRunning = false;

    async function refreshDashboard() {
        if (refreshRunning || document.hidden) {
            return;
        }

        refreshRunning = true;

        const formData = new FormData();

        formData.append(
            'action',
            'samsam80_ta_dashboard_status'
        );

        formData.append(
            'nonce',
            nonce
        );

        try {
            const response = await fetch(
                ajaxUrl,
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                }
            );

            if (!response.ok) {
                return;
            }

            const result = await response.json();

            if (!result.success || !result.data) {
                return;
            }

            updateDashboard(result.data);
        } catch (error) {
            console.warn(
                'Translation Assistant dashboard refresh failed.',
                error
            );
        } finally {
            refreshRunning = false;
        }
    }

    function updateDashboard(data) {
        updateText(
            'sta-translated-count',
            data.translated
        );

        updateText(
            'sta-pending-count',
            data.queue_count
        );

        updateText(
            'sta-failed-count',
            data.failed
        );

        updateText(
            'sta-input-tokens',
            formatNumber(data.input_tokens)
        );

        updateText(
            'sta-output-tokens',
            formatNumber(data.output_tokens)
        );

        updateText(
            'sta-estimated-cost',
            '$' + Number(data.estimated_cost || 0).toFixed(4)
        );

        updateQueueBadges(
            Number(data.queue_count || 0),
            data.queue_count_label,
            data.labels
        );

        updateQueueList(
            Array.isArray(data.queue)
                ? data.queue
                : [],
            data.labels
        );
    }

    function formatNumber(value) {
        return Number(value || 0).toLocaleString();
    }

    function updateText(id, value) {
        const element = document.getElementById(id);

        if (!element) {
            return;
        }

        element.textContent = String(value);
    }

    function updateQueueBadges(count, countLabel, labels) {
        const statusBadge = document.getElementById(
            'sta-queue-status-badge'
        );

        if (statusBadge) {
            statusBadge.textContent =
                count > 0
                    ? labels.processing
                    : labels.empty;

            statusBadge.classList.toggle(
                'sta-stat-badge-warning',
                count > 0
            );

            statusBadge.classList.toggle(
                'sta-stat-badge-success',
                count === 0
            );
        }

        const queueTotal = document.getElementById(
            'sta-queue-total'
        );

        if (queueTotal) {
            queueTotal.textContent = countLabel;

            queueTotal.classList.toggle(
                'sta-stat-badge-warning',
                count > 0
            );

            queueTotal.classList.toggle(
                'sta-stat-badge-success',
                count === 0
            );
        }
    }

    function updateQueueList(queue, labels) {
        const container = document.getElementById(
            'sta-queue-content'
        );

        if (!container) {
            return;
        }

        if (queue.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'sta-empty-state';

            const icon = document.createElement('span');
            icon.className = 'dashicons dashicons-yes-alt';

            const title = document.createElement('h3');
            title.textContent = labels.empty;

            const text = document.createElement('p');
            text.textContent =
                labels.emptyDescription;

            empty.append(icon, title, text);
            container.replaceChildren(empty);

            return;
        }

        const list = document.createElement('div');
        list.className = 'sta-translation-list';

        queue.forEach(function (item) {
            const row = document.createElement('div');
            row.className = 'sta-translation-item';

            const iconBox = document.createElement('div');
            iconBox.className = 'sta-automation-icon';

            const icon = document.createElement('span');
            icon.className = 'dashicons dashicons-clock';

            iconBox.appendChild(icon);

            const content = document.createElement('div');
            content.className = 'sta-translation-content';

            const title = document.createElement('strong');
            title.textContent = item.title || '';

            const meta = document.createElement('div');
            meta.className = 'sta-translation-meta';

            appendTextSpan(
                meta,
                '#' + item.post_id
            );

            appendSeparator(meta);

            appendTextSpan(
                meta,
                item.source_language || '',
                'sta-language-code'
            );

            const arrow = document.createElement('span');
            arrow.className =
                'dashicons dashicons-arrow-right-alt';
            meta.appendChild(arrow);

            appendTextSpan(
                meta,
                item.target_language || '',
                'sta-language-code'
            );

            appendSeparator(meta);

            appendTextSpan(
                meta,
                labels.pending
            );

            content.append(title, meta);
            row.append(iconBox, content);

            if (item.edit_url) {
                const edit = document.createElement('a');

                edit.href = item.edit_url;
                edit.className = 'button button-small';
                edit.textContent = labels.edit;

                row.appendChild(edit);
            }

            list.appendChild(row);
        });

        container.replaceChildren(list);
    }

    function appendTextSpan(parent, text, className) {
        const span = document.createElement('span');

        if (className) {
            span.className = className;
        }

        span.textContent = String(text);
        parent.appendChild(span);
    }

    function appendSeparator(parent) {
        appendTextSpan(
            parent,
            '•',
            'sta-meta-separator'
        );
    }

    /*
     * Refresh shortly after opening, then every 5 seconds while the
     * translation queue is active. When the queue is empty, use a
     * lighter 30-second refresh. This keeps counters and OpenAI usage
     * current without generating unnecessary admin requests.
     */
    let refreshTimer = null;

    function scheduleRefresh(delay) {
        window.clearTimeout(refreshTimer);
        refreshTimer = window.setTimeout(
            async function () {
                await refreshDashboard();

                const pending = Number(
                    document.getElementById('sta-pending-count')?.textContent || 0
                );

                scheduleRefresh(pending > 0 ? 5000 : 30000);
            },
            delay
        );
    }

    scheduleRefresh(1500);

    /*
     * Refresh immediately when returning to the browser tab.
     */
    document.addEventListener(
        'visibilitychange',
        function () {
            if (!document.hidden) {
                refreshDashboard();
            }
        }
    );
});
