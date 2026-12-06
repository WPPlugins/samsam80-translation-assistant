jQuery(function ($) {
    let translationStatusTimer = null;

    function samsam80TaEscapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function samsam80TaNotice(message, type) {
        const noticeType = type || 'info';

        return (
            '<div class="notice notice-' +
            noticeType +
            ' inline"><p>' +
            samsam80TaEscapeHtml(message) +
            '</p></div>'
        );
    }

    function samsam80TaGetResponseMessage(response, fallback) {
        if (
            response &&
            response.data &&
            typeof response.data.message === 'string' &&
            response.data.message !== ''
        ) {
            return response.data.message;
        }

        return fallback;
    }

    $('#samsam80-ta-test-connection').on('click', function (event) {
        event.preventDefault();

        const button = $(this);
        const result = $('#samsam80-ta-result');

        button.prop('disabled', true);

        result
            .removeClass()
            .text(samsam80Ta.i18n.testingConnection);

        $.post(samsam80Ta.ajaxurl, {
            action: 'samsam80_ta_test_connection',
            nonce: samsam80Ta.nonce
        })
            .done(function (response) {
                const message = samsam80TaGetResponseMessage(
                    response,
                    samsam80Ta.i18n.ajaxError
                );

                result
                    .removeClass()
                    .addClass(
                        response.success
                            ? 'notice notice-success inline'
                            : 'notice notice-error inline'
                    )
                    .html('<p>' + samsam80TaEscapeHtml(message) + '</p>');
            })
            .fail(function (xhr) {
                console.error(
                    samsam80Ta.i18n.connectionError,
                    xhr.responseText
                );

                result
                    .removeClass()
                    .addClass('notice notice-error inline')
                    .html(
                        '<p>' +
                        samsam80TaEscapeHtml(samsam80Ta.i18n.ajaxError) +
                        '</p>'
                    );
            })
            .always(function () {
                button.prop('disabled', false);
            });
    });

    $('#samsam80-ta-test-translation').on('click', async function (event) {
        event.preventDefault();

        const button = $(this);
        const queueResult = $('#samsam80-ta-translation-queue-result');
        const statusResult = $('#samsam80-ta-translation-status-result');

        /*
         * If these containers are missing, do not silently fail.
         * This makes template/JS mismatches immediately visible.
         */
        if (!queueResult.length) {
            console.error(
                'Translation Assistant: #samsam80-ta-translation-queue-result is missing.'
            );
            return;
        }

        button.prop('disabled', true);

        queueResult.html(
            samsam80TaNotice(
                samsam80Ta.i18n.addingToQueue,
                'info'
            )
        );

        statusResult.empty();

        const selectionMode = $(
            'input[name="samsam80_ta_settings[selection_mode]"]:checked'
        ).val() || 'automatic';

        const postIds = $('#samsam80-ta-post-ids').val() || '';
        const limit = $('#samsam80-ta-limit').val() || '1';
        const sourceLanguage = $('#samsam80-ta-source-language').val() || 'fr';
        const targetLanguage = $('#samsam80-ta-target-language').val() || 'en';
        const translationStatus = $('#samsam80-ta-translation-status').val() || 'draft';

        const extraTargets = $('.sta-extra-target:checked').map(function () {
            return this.value;
        }).get();
        const targets = [...new Set([targetLanguage, ...extraTargets])];
        const request = {
            action: 'samsam80_ta_test_translation',
            nonce: samsam80Ta.nonce,
            selection_mode: selectionMode,
            post_ids: postIds,
            limit: limit,
            source_language: sourceLanguage,
            translation_status: translationStatus
        };

        async function send(target, params) {
            try {
                return await $.post(samsam80Ta.ajaxurl, {
                    ...request,
                    ...params,
                    target_language: target
                });
            } catch (xhr) {
                return xhr.responseJSON || {success: false};
            }
        }

        try {
            const estimates = await Promise.all(targets.map(async function (target) {
                return {target, response: await send(target, {preview: '1'})};
            }));
            const eligible = estimates.filter(item => item.response.success);
            const skipped = estimates.filter(item => !item.response.success).map(function (item) {
                return item.target + ': ' + samsam80TaGetResponseMessage(item.response, samsam80Ta.i18n.previewError);
            });
            if (!eligible.length) {
                queueResult.html(skipped.map(message => samsam80TaNotice(message, 'error')).join(''));
                return;
            }

            const estimateLines = eligible.map(function (item) {
                const data = item.response.data;
                return item.target + ' · ' + data.model + ' · ' + data.post_ids.length + ' · ' +
                    samsam80Ta.i18n.estimateInput + ': ' + data.input_tokens + ' · ' +
                    samsam80Ta.i18n.estimateOutput + ': ' + data.output_tokens + ' · $' +
                    Number(data.estimated_cost).toFixed(6);
            });
            if (!window.confirm([samsam80Ta.i18n.estimateConfirm, ...estimateLines, ...skipped].join('\n'))) {
                queueResult.empty();
                return;
            }

            const notices = skipped.map(message => samsam80TaNotice(message, 'warning'));
            for (const item of eligible) {
                const response = await send(item.target, {
                    selection_mode: 'ids',
                    post_ids: item.response.data.post_ids.join(',')
                });
                notices.push(samsam80TaNotice(
                    item.target + ': ' + samsam80TaGetResponseMessage(response, samsam80Ta.i18n.ajaxError),
                    response.success ? 'success' : 'error'
                ));
            }
            queueResult.html(notices.join(''));
            samsam80TaCheckTranslationStatus();
        } finally {
            button.prop('disabled', false);
        }
    });

    function samsam80TaCheckTranslationStatus() {
        if (translationStatusTimer) {
            window.clearTimeout(translationStatusTimer);
            translationStatusTimer = null;
        }

        const result = $('#samsam80-ta-translation-status-result');

        /*
         * Translation status is only displayed on pages containing
         * the status container.
         */
        if (!result.length) {
            return;
        }

        $.post(samsam80Ta.ajaxurl, {
            action: 'samsam80_ta_translation_status',
            nonce: samsam80Ta.nonce
        })
            .done(function (response) {
                if (!response.success) {
                    return;
                }

                const data = response.data || {};

                if (data.status === 'running') {
                    const remaining = Math.max(
                        0,
                        Number(data.total || 0) -
                        Number(data.completed || 0) -
                        Number(data.failed || 0)
                    );

                    const message = samsam80Ta.i18n.progress
                        .replace(
                            '%1$d',
                            Number(data.completed || 0)
                        )
                        .replace(
                            '%2$d',
                            Number(data.total || 0)
                        )
                        .replace(
                            '%3$d',
                            remaining
                        )
                        .replace(
                            '%4$d',
                            Number(data.failed || 0)
                        );

                    result.html(
                        samsam80TaNotice(
                            message,
                            'info'
                        )
                    );

                    translationStatusTimer = window.setTimeout(
                        samsam80TaCheckTranslationStatus,
                        3000
                    );

                    return;
                }

                if (data.status === 'completed') {
                    const noticeType =
                        Number(data.failed || 0) > 0
                            ? 'warning'
                            : 'success';

                    const message = samsam80Ta.i18n.completed
                        .replace('%1$d', Number(data.completed || 0))
                        .replace('%2$d', Number(data.total || 0))
                        .replace('%3$d', Number(data.failed || 0));

                    result.html(samsam80TaNotice(message, noticeType));

                    return;
                }

                if (data.status === 'idle') {
                    result.empty();
                }
            })
            .fail(function (xhr) {
                console.error(
                    samsam80Ta.i18n.statusError,
                    xhr.responseText
                );
            });
    }

    samsam80TaCheckTranslationStatus();
});

document.addEventListener('DOMContentLoaded', function () {
    const noticeArea = document.getElementById(
        'sta-dashboard-notices'
    );

    if (!noticeArea) {
        return;
    }

    const moveNotices = function () {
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

    const observer = new MutationObserver(function () {
        moveNotices();
    });

    observer.observe(
        document.querySelector('.sta-dashboard'),
        {
            childList: true,
            subtree: true
        }
    );
});

/* Translation settings interactions (enqueued via admin_enqueue_scripts). */
document.addEventListener('DOMContentLoaded', function () {
    const selectionInputs = document.querySelectorAll(
        'input[name="samsam80_ta_settings[selection_mode]"]'
    );

    const selectionCards = document.querySelectorAll(
        '.sta-selection-card'
    );

    const postIdsSection = document.getElementById(
        'sta-post-ids-section'
    );

    selectionInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            selectionCards.forEach(function (card) {
                card.classList.remove('is-selected');
            });

            const selectedCard = input.closest(
                '.sta-selection-card'
            );

            if (selectedCard) {
                selectedCard.classList.add('is-selected');
            }

            if (postIdsSection) {
                postIdsSection.classList.toggle(
                    'is-hidden',
                    input.value !== 'ids'
                );
            }
        });
    });

    document.querySelectorAll(
        '.sta-toggle-password'
    ).forEach(function (button) {
        button.addEventListener('click', function () {
            const targetId = button.dataset.target;
            const input = document.getElementById(targetId);

            if (!input) {
                return;
            }

            const icon = button.querySelector('.dashicons');

            if (input.type === 'password') {
                input.type = 'text';

                if (icon) {
                    icon.classList.remove(
                        'dashicons-visibility'
                    );

                    icon.classList.add(
                        'dashicons-hidden'
                    );
                }
            } else {
                input.type = 'password';

                if (icon) {
                    icon.classList.remove(
                        'dashicons-hidden'
                    );

                    icon.classList.add(
                        'dashicons-visibility'
                    );
                }
            }
        });
    });

    const limitInput = document.getElementById('samsam80-ta-limit');

    document.querySelectorAll(
        '.sta-number-button'
    ).forEach(function (button) {
        button.addEventListener('click', function () {
            if (!limitInput) {
                return;
            }

            const currentValue = parseInt(
                limitInput.value || '1',
                10
            );

            const action = button.dataset.action;

            let newValue = currentValue;

            if (action === 'increase') {
                newValue = Math.min(100, currentValue + 1);
            }

            if (action === 'decrease') {
                newValue = Math.max(1, currentValue - 1);
            }

            limitInput.value = newValue;
            limitInput.dispatchEvent(new Event('change'));
        });
    });

    const sourceSelect = document.getElementById(
        'samsam80-ta-source-language'
    );

    const targetSelect = document.getElementById(
        'samsam80-ta-target-language'
    );

    const statusSelect = document.getElementById(
        'samsam80-ta-translation-status'
    );

    const directionSummary = document.getElementById(
        'sta-direction-summary'
    );

    const limitSummary = document.getElementById(
        'sta-limit-summary'
    );

    const statusSummary = document.getElementById(
        'sta-status-summary'
    );

    function updateTranslationSummary() {
        if (
            sourceSelect
            && targetSelect
            && directionSummary
        ) {
            directionSummary.textContent =
                sourceSelect.value.toUpperCase()
                + ' → '
                + targetSelect.value.toUpperCase();
        }

        if (limitInput && limitSummary) {
            const count = parseInt(
                limitInput.value || '1',
                10
            );

            limitSummary.textContent =
                count + (count > 1 ? ' articles' : ' article');
        }

        if (statusSelect && statusSummary) {
            const selectedOption =
                statusSelect.options[statusSelect.selectedIndex];

            statusSummary.textContent =
                selectedOption
                    ? selectedOption.textContent.trim()
                    : '';
        }
    }

    [
        sourceSelect,
        targetSelect,
        statusSelect,
        limitInput
    ].forEach(function (element) {
        if (element) {
            element.addEventListener(
                'change',
                updateTranslationSummary
            );
        }
    });

    updateTranslationSummary();
});
