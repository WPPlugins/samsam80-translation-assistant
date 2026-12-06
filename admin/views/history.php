<?php

if (!defined('ABSPATH')) {
    exit;
}
$samsam80_ta_status_filter = sanitize_key(
    $filters['status'] ?? ''
);

$samsam80_ta_execution_filter = sanitize_key(
    $filters['execution_type'] ?? ''
);

$samsam80_ta_target_language_filter = sanitize_key(
    $filters['target_language'] ?? ''
);

$samsam80_ta_search_value = sanitize_text_field(
    $filters['search'] ?? ''
);

$samsam80_ta_base_url = admin_url(
    'admin.php?page=samsam80-ta-history'
);

$samsam80_ta_success_count = (int) (
    $historyStats['success'] ?? 0
);

$samsam80_ta_failed_count = (int) (
    $historyStats['failed'] ?? 0
);

$samsam80_ta_manual_count = (int) (
    $historyStats['manual'] ?? 0
);

$samsam80_ta_automatic_count = (int) (
    $historyStats['automatic'] ?? 0
);

$samsam80_ta_all_history_count = (int) (
    $historyStats['total'] ?? 0
);

$samsam80_ta_automations_option = get_option(
    'samsam80_ta_automations',
    []
);

if (!is_array($samsam80_ta_automations_option)) {
    $samsam80_ta_automations_option = [];
}

?>

<div class="wrap sta-history-page">

    <header class="sta-page-header">

        <div class="sta-page-heading">

            <div class="sta-page-icon">
                <img
                    src="<?php echo esc_url(
                        SAMSAM80_TA_IMAGES_URL . 'favicon.png'
                    ); ?>"
                    alt="Translation Assistant"
                >
            </div>

            <div>
                <h1>
                    <?php
                    echo esc_html__(
                        'Translation history',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h1>

                <p>
                    <?php
                    echo esc_html__(
                        'Review completed translations, filter results and quickly find an article.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

        </div>

        <a
            href="<?php echo esc_url(
                admin_url(
                    'admin.php?page=samsam80-ta-translator'
                )
            ); ?>"
            class="button button-primary sta-header-action"
        >
            <span class="dashicons dashicons-translation"></span>

            <?php
            echo esc_html__(
                'Start translations',
                'samsam80-translation-assistant'
            );
            ?>
        </a>

    </header>

    <section class="sta-history-stats">

        <article class="sta-mini-stat">

            <span class="sta-mini-icon sta-icon-purple">
                <span class="dashicons dashicons-list-view"></span>
            </span>

            <div>
                <strong>
                    <?php
                    echo esc_html(
                        (string) $samsam80_ta_all_history_count
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Total operations',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

        <article class="sta-mini-stat">

            <span class="sta-mini-icon sta-icon-green">
                <span class="dashicons dashicons-yes-alt"></span>
            </span>

            <div>
                <strong>
                    <?php echo esc_html(
                        (string) $samsam80_ta_success_count
                    ); ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Successful',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

        <article class="sta-mini-stat">

            <span class="sta-mini-icon sta-icon-red">
                <span class="dashicons dashicons-warning"></span>
            </span>

            <div>
                <strong>
                    <?php echo esc_html(
                        (string) $samsam80_ta_failed_count
                    ); ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Failed',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

        <article class="sta-mini-stat">

            <span class="sta-mini-icon sta-icon-blue">
                <span class="dashicons dashicons-clock"></span>
            </span>

            <div>
                <strong>
                    <?php
                    echo esc_html(
                        $samsam80_ta_automatic_count
                        . ' / '
                        . $samsam80_ta_manual_count
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Automatic / Manual',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

    </section>

    <section class="sta-filter-card">

        <header class="sta-filter-header">

            <div>
                <h2>
                    <?php
                    echo esc_html__(
                        'Filter history',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h2>

                <p>
                    <?php
                    echo esc_html__(
                        'Narrow the results by status, execution type, language or article.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

            <?php if (
                $samsam80_ta_status_filter !== ''
                || $samsam80_ta_execution_filter !== ''
                || $samsam80_ta_target_language_filter !== ''
                || $samsam80_ta_search_value !== ''
            ): ?>

                <span class="sta-filter-active">
                    <?php
                    echo esc_html__(
                        'Filters active',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>

            <?php endif; ?>

        </header>

        <form
            method="get"
            action="<?php echo esc_url(
                admin_url('admin.php')
            ); ?>"
            class="sta-history-filters"
        >

            <input
                type="hidden"
                name="page"
                value="samsam80-ta-history"
            >

            <div class="sta-filter-field">

                <label for="sta-history-status">
                    <?php
                    echo esc_html__(
                        'Status',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </label>

                <select
                    id="sta-history-status"
                    name="status"
                >
                    <option value="">
                        <?php
                        echo esc_html__(
                            'All statuses',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>

                    <option
                        value="success"
                        <?php selected(
                            $samsam80_ta_status_filter,
                            'success'
                        ); ?>
                    >
                        <?php
                        echo esc_html__(
                            'Successful',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>

                    <option
                        value="failed"
                        <?php selected(
                            $samsam80_ta_status_filter,
                            'failed'
                        ); ?>
                    >
                        <?php
                        echo esc_html__(
                            'Failed',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>
                </select>

            </div>

            <div class="sta-filter-field">

                <label for="sta-history-execution">
                    <?php
                    echo esc_html__(
                        'Execution',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </label>

                <select
                    id="sta-history-execution"
                    name="execution_type"
                >
                    <option value="">
                        <?php
                        echo esc_html__(
                            'All executions',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>

                    <option
                        value="manual"
                        <?php selected(
                            $samsam80_ta_execution_filter,
                            'manual'
                        ); ?>
                    >
                        <?php
                        echo esc_html__(
                            'Manual',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>

                    <option
                        value="automation"
                        <?php selected(
                            $samsam80_ta_execution_filter,
                            'automation'
                        ); ?>
                    >
                        <?php
                        echo esc_html__(
                            'Automatic',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>
                </select>

            </div>

            <div class="sta-filter-field">

                <label for="sta-history-language">
                    <?php
                    echo esc_html__(
                        'Target language',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </label>

                <select
                    id="sta-history-language"
                    name="target_language"
                >
                    <option value="">
                        <?php
                        echo esc_html__(
                            'All languages',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </option>

                    <?php foreach ($languages as $samsam80_ta_language): ?>

                        <?php
                        $samsam80_ta_language_code = sanitize_key(
                            $samsam80_ta_language['code'] ?? ''
                        );

                        $samsam80_ta_language_name = sanitize_text_field(
                            $samsam80_ta_language['native_name']
                            ?? strtoupper($samsam80_ta_language_code)
                        );
                        ?>

                        <option
                            value="<?php echo esc_attr(
                                $samsam80_ta_language_code
                            ); ?>"
                            <?php selected(
                                $samsam80_ta_target_language_filter,
                                $samsam80_ta_language_code
                            ); ?>
                        >
                            <?php
                            echo esc_html($samsam80_ta_language_name);
                            ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="sta-filter-search">

                <label for="sta-history-search">
                    <?php
                    echo esc_html__(
                        'Article',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </label>

                <div class="sta-search-control">

                    <span class="dashicons dashicons-search"></span>

                    <input
                        id="sta-history-search"
                        type="search"
                        name="s"
                        value="<?php echo esc_attr(
                            $samsam80_ta_search_value
                        ); ?>"
                        placeholder="<?php
                        echo esc_attr__(
                            'Search by title or article ID',
                            'samsam80-translation-assistant'
                        );
                        ?>"
                    >

                </div>

            </div>

            <div class="sta-filter-actions">

                <button
                    type="submit"
                    class="button button-primary sta-filter-button"
                >
                    <span class="dashicons dashicons-filter"></span>

                    <?php
                    echo esc_html__(
                        'Apply filters',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </button>

                <a
                    href="<?php echo esc_url($samsam80_ta_base_url); ?>"
                    class="button sta-reset-button"
                >
                    <?php
                    echo esc_html__(
                        'Reset',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </a>

            </div>

        </form>

    </section>

    <section class="sta-history-results">

        <header class="sta-results-header">

            <div>
                <h2>
                    <?php
                    echo esc_html__(
                        'Translation operations',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h2>

                <p>
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: %d: number of history results. */
                            _n(
                                '%d result found.',
                                '%d results found.',
                                (int) $totalItems,
                                'samsam80-translation-assistant'
                            ),
                            (int) $totalItems
                        )
                    );
                    ?>
                </p>
            </div>

            <span class="sta-page-indicator">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: 1: dynamic value, 2: dynamic value. */
                        __(
                            'Page %1$d of %2$d',
                            'samsam80-translation-assistant'
                        ),
                        (int) $currentPage,
                        (int) $totalPages
                    )
                );
                ?>
            </span>

        </header>

        <?php if (empty($historyItems)): ?>

            <div class="sta-empty-state">

                <span class="dashicons dashicons-search"></span>

                <h3>
                    <?php
                    echo esc_html__(
                        'No results found',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h3>

                <p>
                    <?php
                    echo esc_html__(
                        'No translation operation matches the selected filters.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>

                <a
                    href="<?php echo esc_url($samsam80_ta_base_url); ?>"
                    class="button"
                >
                    <?php
                    echo esc_html__(
                        'Clear filters',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </a>

            </div>

        <?php else: ?>

            <div class="sta-history-list">

                <?php foreach ($historyItems as $samsam80_ta_item): ?>

                    <?php
                    $samsam80_ta_source_post_id = (int) (
                        $samsam80_ta_item['source_post_id'] ?? 0
                    );

                    $samsam80_ta_translated_post_id = (int) (
                        $samsam80_ta_item['translated_post_id'] ?? 0
                    );

                    $samsam80_ta_status = sanitize_key(
                        $samsam80_ta_item['status'] ?? ''
                    );

                    $samsam80_ta_execution_type = sanitize_key(
                        $samsam80_ta_item['execution_type'] ?? 'manual'
                    );

                    $samsam80_ta_source_title = sanitize_text_field(
                        $samsam80_ta_item['source_title'] ?? ''
                    );

                    $samsam80_ta_translated_title = sanitize_text_field(
                        $samsam80_ta_item['translated_title'] ?? ''
                    );

                    $samsam80_ta_source_edit_url = $samsam80_ta_source_post_id > 0
                        ? get_edit_post_link(
                            $samsam80_ta_source_post_id,
                            'raw'
                        )
                        : '';

                    $samsam80_ta_translated_edit_url = $samsam80_ta_translated_post_id > 0
                        ? get_edit_post_link(
                            $samsam80_ta_translated_post_id,
                            'raw'
                        )
                        : '';

                    $samsam80_ta_translated_view_url = $samsam80_ta_translated_post_id > 0
                        ? get_permalink($samsam80_ta_translated_post_id)
                        : '';

                    $samsam80_ta_automation_id = sanitize_key(
                        $samsam80_ta_item['automation_id'] ?? ''
                    );

                    $samsam80_ta_automation_name = '';

                    if (
                        $samsam80_ta_automation_id !== ''
                        && !empty(
                            $samsam80_ta_automations_option[
                                $samsam80_ta_automation_id
                            ]['name']
                        )
                    ) {
                        $samsam80_ta_automation_name =
                            sanitize_text_field(
                                $samsam80_ta_automations_option[
                                    $samsam80_ta_automation_id
                                ]['name']
                            );
                    }

                    $samsam80_ta_created_date = '';

                    if (!empty($samsam80_ta_item['created_at'])) {
                        $samsam80_ta_created_date = mysql2date(
                            'd/m/Y H:i',
                            $samsam80_ta_item['created_at']
                        );
                    }
                    ?>

                    <article
                        class="sta-history-item <?php
                        echo $samsam80_ta_status === 'success'
                            ? 'is-success'
                            : 'is-failed';
                        ?>"
                    >

                        <div class="sta-history-status-column">

                            <span
                                class="sta-history-status-icon <?php
                                echo $samsam80_ta_status === 'success'
                                    ? 'is-success'
                                    : 'is-failed';
                                ?>"
                            >
                                <span
                                    class="dashicons <?php
                                    echo $samsam80_ta_status === 'success'
                                        ? 'dashicons-yes-alt'
                                        : 'dashicons-dismiss';
                                    ?>"
                                ></span>
                            </span>

                            <span class="sta-history-date">
                                <?php
                                echo $samsam80_ta_created_date !== ''
                                    ? esc_html($samsam80_ta_created_date)
                                    : '—';
                                ?>
                            </span>

                        </div>

                        <div class="sta-history-main">

                            <div class="sta-history-posts">

                                <div class="sta-history-post">

                                    <span class="sta-history-label">
                                        <?php
                                        echo esc_html__(
                                            'Source article',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </span>

                                    <?php if ($samsam80_ta_source_edit_url): ?>

                                        <a
                                            href="<?php echo esc_url(
                                                $samsam80_ta_source_edit_url
                                            ); ?>"
                                            class="sta-post-title"
                                        >
                                            <?php
                                            echo esc_html(
                                                $samsam80_ta_source_title !== ''
                                                    ? $samsam80_ta_source_title
                                                    : sprintf(
                                                        /* translators: %d: dynamic value. */
                                                        __(
                                                            'Article #%d',
                                                            'samsam80-translation-assistant'
                                                        ),
                                                        $samsam80_ta_source_post_id
                                                    )
                                            );
                                            ?>
                                        </a>

                                        <span class="sta-post-id">
                                            ID #<?php
                                            echo esc_html(
                                                (string) $samsam80_ta_source_post_id
                                            );
                                            ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="sta-deleted-post">
                                            <?php
                                            echo esc_html__(
                                                'Source article deleted',
                                                'samsam80-translation-assistant'
                                            );
                                            ?>
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <div class="sta-translation-arrow">

                                    <span class="sta-language-pill">
                                        <?php
                                        echo esc_html(
                                            strtoupper(
                                                $samsam80_ta_item[
                                                    'source_language'
                                                ] ?? ''
                                            )
                                        );
                                        ?>
                                    </span>

                                    <span class="dashicons dashicons-arrow-right-alt"></span>

                                    <span class="sta-language-pill">
                                        <?php
                                        echo esc_html(
                                            strtoupper(
                                                $samsam80_ta_item[
                                                    'target_language'
                                                ] ?? ''
                                            )
                                        );
                                        ?>
                                    </span>

                                </div>

                                <div class="sta-history-post">

                                    <span class="sta-history-label">
                                        <?php
                                        echo esc_html__(
                                            'Translated article',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </span>

                                    <?php if ($samsam80_ta_translated_edit_url): ?>

                                        <a
                                            href="<?php echo esc_url(
                                                $samsam80_ta_translated_edit_url
                                            ); ?>"
                                            class="sta-post-title"
                                        >
                                            <?php
                                            echo esc_html(
                                                $samsam80_ta_translated_title !== ''
                                                    ? $samsam80_ta_translated_title
                                                    : sprintf(
                                                        /* translators: %d: dynamic value. */
                                                        __(
                                                            'Article #%d',
                                                            'samsam80-translation-assistant'
                                                        ),
                                                        $samsam80_ta_translated_post_id
                                                    )
                                            );
                                            ?>
                                        </a>

                                        <span class="sta-post-id">
                                            ID #<?php
                                            echo esc_html(
                                                (string) $samsam80_ta_translated_post_id
                                            );
                                            ?>
                                        </span>

                                        <div class="sta-post-actions">

                                            <a
                                                href="<?php
                                                echo esc_url(
                                                    $samsam80_ta_translated_edit_url
                                                );
                                                ?>"
                                            >
                                                <?php
                                                echo esc_html__(
                                                    'Edit',
                                                    'samsam80-translation-assistant'
                                                );
                                                ?>
                                            </a>

                                            <?php if ($samsam80_ta_translated_view_url): ?>

                                                <a
                                                    href="<?php
                                                    echo esc_url(
                                                        $samsam80_ta_translated_view_url
                                                    );
                                                    ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <?php
                                                    echo esc_html__(
                                                        'View',
                                                        'samsam80-translation-assistant'
                                                    );
                                                    ?>
                                                </a>

                                            <?php endif; ?>

                                        </div>

                                    <?php elseif ($samsam80_ta_status === 'failed' && $samsam80_ta_source_edit_url): ?>

                                        <a class="button button-small" href="<?php echo esc_url(add_query_arg([
                                            'page' => 'samsam80-ta-translator',
                                            'sta_post_ids' => $samsam80_ta_source_post_id,
                                            'sta_target' => sanitize_key($samsam80_ta_item['target_language'] ?? ''),
                                        ], admin_url('admin.php'))); ?>">
                                            <?php esc_html_e('Retry this translation', 'samsam80-translation-assistant'); ?>
                                        </a>

                                    <?php elseif ($samsam80_ta_status === 'failed'): ?>

                                        <span class="sta-deleted-post">—</span>

                                    <?php else: ?>

                                        <span class="sta-deleted-post">
                                            <?php
                                            echo esc_html__(
                                                'Translated article deleted',
                                                'samsam80-translation-assistant'
                                            );
                                            ?>
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <div class="sta-history-meta">

                                <span
                                    class="sta-execution-badge <?php
                                    echo $samsam80_ta_execution_type === 'automation'
                                        ? 'is-automatic'
                                        : 'is-manual';
                                    ?>"
                                >
                                    <span
                                        class="dashicons <?php
                                        echo $samsam80_ta_execution_type === 'automation'
                                            ? 'dashicons-clock'
                                            : 'dashicons-admin-users';
                                        ?>"
                                    ></span>

                                    <?php
                                    echo esc_html(
                                        $samsam80_ta_execution_type === 'automation'
                                            ? __(
                                                'Automatic',
                                                'samsam80-translation-assistant'
                                            )
                                            : __(
                                                'Manual',
                                                'samsam80-translation-assistant'
                                            )
                                    );
                                    ?>
                                </span>

                                <span
                                    class="sta-result-badge <?php
                                    echo $samsam80_ta_status === 'success'
                                        ? 'is-success'
                                        : 'is-failed';
                                    ?>"
                                >
                                    <?php
                                    echo esc_html(
                                        $samsam80_ta_status === 'success'
                                            ? __(
                                                'Successful',
                                                'samsam80-translation-assistant'
                                            )
                                            : __(
                                                'Failed',
                                                'samsam80-translation-assistant'
                                            )
                                    );
                                    ?>
                                </span>

                                <?php if ($samsam80_ta_automation_id !== ''): ?>

                                    <span class="sta-automation-reference">
                                        <span class="dashicons dashicons-update"></span>

                                        <?php
                                        echo esc_html(
                                            $samsam80_ta_automation_name !== ''
                                                ? $samsam80_ta_automation_name
                                                : __(
                                                    'Automation',
                                                    'samsam80-translation-assistant'
                                                )
                                        );
                                        ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                            <?php if (!empty(
                                $samsam80_ta_item['error_message']
                            )): ?>

                                <details class="sta-history-error">

                                    <summary>
                                        <span class="dashicons dashicons-warning"></span>

                                        <?php
                                        echo esc_html__(
                                            'View error details',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </summary>

                                    <p>
                                        <?php
                                        echo esc_html(
                                            $samsam80_ta_item['error_message']
                                        );
                                        ?>
                                    </p>

                                </details>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <?php if ($totalPages > 1): ?>

                <?php
                $samsam80_ta_pagination_base = add_query_arg(
                    [
                        'page' => 'samsam80-ta-history',
                        'status' => $samsam80_ta_status_filter,
                        'execution_type' =>
                            $samsam80_ta_execution_filter,
                        'target_language' =>
                            $samsam80_ta_target_language_filter,
                        's' => $samsam80_ta_search_value,
                        'paged' => '%#%',
                    ],
                    admin_url('admin.php')
                );

                $samsam80_ta_pagination_links = paginate_links(
                    [
                        'base' => $samsam80_ta_pagination_base,
                        'format' => '',
                        'current' => $currentPage,
                        'total' => $totalPages,
                        'prev_text' => '‹',
                        'next_text' => '›',
                        'type' => 'array',
                    ]
                );
                ?>

                <?php if (!empty($samsam80_ta_pagination_links)): ?>

                    <nav
                        class="sta-pagination"
                        aria-label="<?php
                        echo esc_attr__(
                            'Translation history pagination',
                            'samsam80-translation-assistant'
                        );
                        ?>"
                    >

                        <span>
                            <?php
                            echo esc_html(
                                sprintf(
                                    /* translators: %d: number of history items. */
                                    _n(
                                        '%d item',
                                        '%d items',
                                        (int) $totalItems,
                                        'samsam80-translation-assistant'
                                    ),
                                    (int) $totalItems
                                )
                            );
                            ?>
                        </span>

                        <div class="sta-pagination-links">

                            <?php
                            foreach (
                                $samsam80_ta_pagination_links as
                                $samsam80_ta_pagination_link
                            ) {
                                echo wp_kses_post(
                                    $samsam80_ta_pagination_link
                                );
                            }
                            ?>

                        </div>

                    </nav>

                <?php endif; ?>

            <?php endif; ?>

        <?php endif; ?>

    </section>

</div>

