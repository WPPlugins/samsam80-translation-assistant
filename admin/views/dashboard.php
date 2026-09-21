<?php

if (!defined('ABSPATH')) {
    exit;
}
$samsam80_ta_translated_count = (int) ($stats['translated'] ?? 0);
$samsam80_ta_queue_count = (int) ($stats['queue'] ?? 0);
$samsam80_ta_active_automations = (int) ($stats['active_automations'] ?? 0);
$samsam80_ta_total_automations = (int) ($stats['automations'] ?? 0);
$samsam80_ta_failed_count = (int) ($stats['failed'] ?? 0);
$samsam80_ta_input_tokens = (int) ($stats['input_tokens'] ?? 0);
$samsam80_ta_output_tokens = (int) ($stats['output_tokens'] ?? 0);
$samsam80_ta_estimated_cost = (float) ($stats['estimated_cost'] ?? 0);

$samsam80_ta_source_language = strtoupper(
    sanitize_key($stats['source_language'] ?? '')
);

$samsam80_ta_target_language = strtoupper(
    sanitize_key($stats['target_language'] ?? '')
);

$samsam80_ta_settings = get_option('samsam80_ta_settings', []);

if (!is_array($samsam80_ta_settings)) {
    $samsam80_ta_settings = [];
}

$samsam80_ta_has_api_key = !empty($samsam80_ta_settings['api_key']);
$samsam80_ta_wpml_active = defined('ICL_SITEPRESS_VERSION');

$samsam80_ta_premium_upgrade_url = 'https://checkout.freemius.com/plugin/36889/plan/61158/';

?>

<div
    class="wrap sta-dashboard"
    data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
    data-dashboard-nonce="<?php echo esc_attr(wp_create_nonce('samsam80_ta_dashboard_refresh')); ?>"
>
    <div
        id="sta-dashboard-notices"
        class="sta-dashboard-notices"
        aria-live="polite"
    ></div>

    <header class="sta-dashboard-header">

        <div class="sta-dashboard-heading">

            <div class="sta-dashboard-brand">
                <img
                    src="<?php echo esc_url(
                        (defined('SAMSAM80_TA_IMAGES_URL') ? SAMSAM80_TA_IMAGES_URL : SAMSAM80_TA_PLUGIN_URL . 'assets/images/') . 'logo-horizontal.png'
                    ); ?>"
                    alt="<?php echo esc_attr__(
                        'Translation Assistant',
                        'samsam80-translation-assistant'
                    ); ?>"
                    class="sta-horizontal-logo"
                >

                <p>
                    <?php
                    echo esc_html__(
                        'Manage your AI-powered article translations and automations.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

        </div>

        <div class="sta-dashboard-actions">

            <a
                href="<?php echo esc_url(
                    admin_url(
                        'admin.php?page=samsam80-ta-translator'
                    )
                ); ?>"
                class="button button-primary sta-button-primary"
            >
                <span class="dashicons dashicons-translation"></span>

                <?php
                echo esc_html__(
                    'Start translations',
                    'samsam80-translation-assistant'
                );
                ?>
            </a>



                <a
                    href="<?php echo esc_url($samsam80_ta_premium_upgrade_url); ?>"
                    class="button sta-button-secondary sta-premium-outline-button"
                    title="<?php echo esc_attr__(
                        'Upgrade to Translation Assistant Premium',
                        'samsam80-translation-assistant'
                    ); ?>"
                >
                    <span class="dashicons dashicons-lock"></span>

                    <?php
                    echo esc_html__(
                        'New automation — Premium',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </a>



        </div>

    </header>

    <section class="sta-system-status">

        <div class="sta-system-status-item">

            <span
                class="sta-status-dot <?php
                echo $samsam80_ta_has_api_key
                    ? 'sta-status-success'
                    : 'sta-status-error';
                ?>"
            ></span>

            <div>
                <strong>
                    <?php
                    echo esc_html__(
                        'OpenAI',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    echo esc_html(
                        $samsam80_ta_has_api_key
                            ? __(
                                'API key configured',
                                'samsam80-translation-assistant'
                            )
                            : __(
                                'API key missing',
                                'samsam80-translation-assistant'
                            )
                    );
                    ?>
                </span>
            </div>

        </div>

        <div class="sta-system-status-item">

            <span
                class="sta-status-dot <?php
                echo $samsam80_ta_wpml_active
                    ? 'sta-status-success'
                    : 'sta-status-error';
                ?>"
            ></span>

            <div>
                <strong>WPML</strong>

                <span>
                    <?php
                    echo esc_html(
                        $samsam80_ta_wpml_active
                            ? __(
                                'Detected and active',
                                'samsam80-translation-assistant'
                            )
                            : __(
                                'Required plugin missing',
                                'samsam80-translation-assistant'
                            )
                    );
                    ?>
                </span>
            </div>

        </div>

        <div class="sta-system-status-item">

            <span
                class="sta-status-dot <?php
                echo $samsam80_ta_failed_count === 0
                    ? 'sta-status-success'
                    : 'sta-status-warning';
                ?>"
            ></span>

            <div>
                <strong>
                    <?php
                    echo esc_html__(
                        'System status',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    echo esc_html(
                        $samsam80_ta_failed_count === 0
                            ? __(
                                'No recent failures',
                                'samsam80-translation-assistant'
                            )
                            : sprintf(
                                /* translators: %d: number of recent translation failures. */
                                _n(
                                    '%d recent failure',
                                    '%d recent failures',
                                    $samsam80_ta_failed_count,
                                    'samsam80-translation-assistant'
                                ),
                                $samsam80_ta_failed_count
                            )
                    );
                    ?>
                </span>
            </div>

        </div>

        <div class="sta-system-status-action">

            <a
                href="<?php echo esc_url(
                    admin_url(
                        'admin.php?page=samsam80-ta-diagnostics'
                    )
                ); ?>"
            >
                <?php
                echo esc_html__(
                    'Open diagnostics',
                    'samsam80-translation-assistant'
                );
                ?>

                <span class="dashicons dashicons-arrow-right-alt2"></span>
            </a>

        </div>

    </section>

    <section class="sta-usage-summary" style="margin:16px 0;padding:16px 20px;background:#fff;border:1px solid #dcdcde;border-radius:8px;">
        <strong><?php echo esc_html__('OpenAI usage', 'samsam80-translation-assistant'); ?></strong>
        <span style="margin-left:16px;"><span id="sta-input-tokens"><?php echo esc_html(number_format_i18n($samsam80_ta_input_tokens)); ?></span> <?php echo esc_html__('input tokens', 'samsam80-translation-assistant'); ?></span>
        <span style="margin-left:16px;"><span id="sta-output-tokens"><?php echo esc_html(number_format_i18n($samsam80_ta_output_tokens)); ?></span> <?php echo esc_html__('output tokens', 'samsam80-translation-assistant'); ?></span>
        <span style="margin-left:16px;"><span id="sta-estimated-cost"><?php echo esc_html(sprintf('$%.4f', $samsam80_ta_estimated_cost)); ?></span> <?php echo esc_html__('estimated API cost', 'samsam80-translation-assistant'); ?></span>
    </section>

    <section class="sta-statistics-grid">

        <article class="sta-stat-card">

            <div class="sta-stat-card-top">

                <span class="sta-stat-icon sta-stat-icon-blue">
                    <span class="dashicons dashicons-translation"></span>
                </span>

                <span class="sta-stat-trend">
                    <?php
                    echo esc_html(
                        $samsam80_ta_source_language !== ''
                        && $samsam80_ta_target_language !== ''
                            ? $samsam80_ta_source_language . ' → ' . $samsam80_ta_target_language
                            : '—'
                    );
                    ?>
                </span>

            </div>

            <strong id="sta-translated-count" class="sta-stat-value">
                <?php echo esc_html((string) $samsam80_ta_translated_count); ?>
            </strong>

            <h2>
                <?php
                echo esc_html__(
                    'Translated articles',
                    'samsam80-translation-assistant'
                );
                ?>
            </h2>

            <p>
                <?php
                echo esc_html__(
                    'Translations successfully created by the plugin.',
                    'samsam80-translation-assistant'
                );
                ?>
            </p>

        </article>

        <article class="sta-stat-card">

            <div class="sta-stat-card-top">

                <span class="sta-stat-icon sta-stat-icon-purple">
                    <span class="dashicons dashicons-list-view"></span>
                </span>

                <?php if ($samsam80_ta_queue_count > 0): ?>

                    <span id="sta-queue-status-badge" class="sta-stat-badge sta-stat-badge-warning">
                        <?php
                        echo esc_html__(
                            'Processing',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </span>

                <?php else: ?>

                    <span id="sta-queue-status-badge" class="sta-stat-badge sta-stat-badge-success">
                        <?php
                        echo esc_html__(
                            'Queue empty',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </span>

                <?php endif; ?>

            </div>

            <strong id="sta-pending-count" class="sta-stat-value">
                <?php echo esc_html((string) $samsam80_ta_queue_count); ?>
            </strong>

            <h2>
                <?php
                echo esc_html__(
                    'Pending',
                    'samsam80-translation-assistant'
                );
                ?>
            </h2>

            <p>
                <?php
                echo esc_html__(
                    'Articles currently waiting in the translation queue.',
                    'samsam80-translation-assistant'
                );
                ?>
            </p>

        </article>

        <article class="sta-stat-card">

            <div class="sta-stat-card-top">

                <span class="sta-stat-icon sta-stat-icon-green">
                    <span class="dashicons dashicons-clock"></span>
                </span>

                <span class="sta-stat-trend">
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: %d: dynamic value. */
                            __(
                                '%d total',
                                'samsam80-translation-assistant'
                            ),
                            $samsam80_ta_total_automations
                        )
                    );
                    ?>
                </span>

            </div>

            <strong class="sta-stat-value">
                <?php echo esc_html((string) $samsam80_ta_active_automations); ?>
            </strong>

            <h2>
                <?php
                echo esc_html__(
                    'Active automations',
                    'samsam80-translation-assistant'
                );
                ?>
            </h2>

            <p>
                <?php
                echo esc_html__(
                    'Scheduled translation rules currently enabled.',
                    'samsam80-translation-assistant'
                );
                ?>
            </p>

        </article>

        <article class="sta-stat-card">

            <div class="sta-stat-card-top">

                <span class="sta-stat-icon sta-stat-icon-red">
                    <span class="dashicons dashicons-warning"></span>
                </span>

                <span class="sta-stat-trend">
                    <?php
                    echo esc_html__(
                        'Last batch',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>

            </div>

            <strong id="sta-failed-count" class="sta-stat-value">
                <?php echo esc_html((string) $samsam80_ta_failed_count); ?>
            </strong>

            <h2>
                <?php
                echo esc_html__(
                    'Failures',
                    'samsam80-translation-assistant'
                );
                ?>
            </h2>

            <p>
                <?php
                echo esc_html__(
                    'Permanent failures detected during the latest processing.',
                    'samsam80-translation-assistant'
                );
                ?>
            </p>

        </article>

    </section>

    <section id="sta-translation-queue" class="sta-panel sta-queue-panel">

        <header class="sta-panel-header">

            <div>
                <h2>
                    <?php
                    echo esc_html__(
                        'Translation queue',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h2>

                <p>
                    <?php
                    echo esc_html__(
                        'Articles currently waiting to be translated.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

            <span id="sta-queue-total" class="sta-stat-badge sta-stat-badge-warning">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %d: number of articles. */
                        _n(
                            '%d article',
                            '%d articles',
                            count($translationQueue),
                            'samsam80-translation-assistant'
                        ),
                        count($translationQueue)
                    )
                );
                ?>
            </span>

        </header>
        <div id="sta-queue-content">
            <?php if (empty($translationQueue)): ?>

                <div class="sta-empty-state">

                    <span class="dashicons dashicons-yes-alt"></span>

                    <h3>
                        <?php
                        echo esc_html__(
                            'Queue empty',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </h3>

                    <p>
                        <?php
                        echo esc_html__(
                            'No articles are currently waiting for translation.',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </p>

                </div>

            <?php else: ?>

                <div class="sta-translation-list">

                    <?php foreach ($translationQueue as $samsam80_ta_queue_item): ?>

                        <?php
                        $samsam80_ta_queue_post_id = absint(
                            $samsam80_ta_queue_item['post_id'] ?? 0
                        );

                        $samsam80_ta_queue_title = $samsam80_ta_queue_post_id > 0
                            ? get_the_title($samsam80_ta_queue_post_id)
                            : '';

                        $samsam80_ta_queue_edit_url = $samsam80_ta_queue_post_id > 0
                            ? get_edit_post_link(
                                $samsam80_ta_queue_post_id,
                                'raw'
                            )
                            : '';

                        $samsam80_ta_queue_source = strtoupper(
                            sanitize_key(
                                $samsam80_ta_queue_item['source_language'] ?? ''
                            )
                        );

                        $samsam80_ta_queue_target = strtoupper(
                            sanitize_key(
                                $samsam80_ta_queue_item['target_language'] ?? ''
                            )
                        );
                        ?>

                        <div class="sta-translation-item">

                            <div class="sta-automation-icon">
                                <span class="dashicons dashicons-clock"></span>
                            </div>

                            <div class="sta-translation-content">

                                <strong>
                                    <?php
                                    echo esc_html(
                                        $samsam80_ta_queue_title !== ''
                                            ? $samsam80_ta_queue_title
                                            : sprintf(
                                                /* translators: %d: dynamic value. */
                                                __(
                                                    'Article #%d',
                                                    'samsam80-translation-assistant'
                                                ),
                                                $samsam80_ta_queue_post_id
                                            )
                                    );
                                    ?>
                                </strong>

                                <div class="sta-translation-meta">

                                    <span>
                                        #<?php echo esc_html(
                                            (string) $samsam80_ta_queue_post_id
                                        ); ?>
                                    </span>

                                    <span class="sta-meta-separator">•</span>

                                    <span class="sta-language-code">
                                        <?php echo esc_html($samsam80_ta_queue_source); ?>
                                    </span>

                                    <span class="dashicons dashicons-arrow-right-alt"></span>

                                    <span class="sta-language-code">
                                        <?php echo esc_html($samsam80_ta_queue_target); ?>
                                    </span>

                                    <span class="sta-meta-separator">•</span>

                                    <span>
                                        <?php
                                        echo esc_html__(
                                            'Pending',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </span>

                                </div>

                            </div>

                            <?php if ($samsam80_ta_queue_edit_url): ?>

                                <a
                                    href="<?php echo esc_url($samsam80_ta_queue_edit_url); ?>"
                                    class="button button-small"
                                >
                                    <?php
                                    echo esc_html__(
                                        'Edit',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </a>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>
        </div>
    </section>

    <section class="sta-dashboard-content">

        <article class="sta-panel sta-latest-translations">

            <header class="sta-panel-header">

                <div>
                    <h2>
                        <?php
                        echo esc_html__(
                            'Latest translations',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </h2>

                    <p>
                        <?php
                        echo esc_html__(
                            'Recently translated WordPress articles.',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </p>
                </div>

                <a
                    href="<?php echo esc_url(
                        admin_url(
                            'admin.php?page=samsam80-ta-history'
                        )
                    ); ?>"
                    class="sta-panel-link"
                >
                    <?php
                    echo esc_html__(
                        'View all',
                        'samsam80-translation-assistant'
                    );
                    ?>

                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </a>

            </header>

            <?php if (empty($recentTranslations)): ?>

                <div class="sta-empty-state">

                    <span class="dashicons dashicons-translation"></span>

                    <h3>
                        <?php
                        echo esc_html__(
                            'No translations yet',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </h3>

                    <p>
                        <?php
                        echo esc_html__(
                            'Your latest translated articles will appear here.',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </p>

                </div>

            <?php else: ?>

                <div class="sta-translation-list">

                    <?php foreach ($recentTranslations as $samsam80_ta_item): ?>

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

                        $samsam80_ta_source_title = $samsam80_ta_source_post_id > 0
                            ? get_the_title($samsam80_ta_source_post_id)
                            : '';

                        $samsam80_ta_translated_edit_url = $samsam80_ta_translated_post_id > 0
                            ? get_edit_post_link(
                                $samsam80_ta_translated_post_id,
                                'raw'
                            )
                            : '';

                        $samsam80_ta_execution_type = sanitize_key(
                            $samsam80_ta_item['execution_type'] ?? 'manual'
                        );
                        ?>

                        <div class="sta-translation-item">

                            <div
                                class="sta-translation-status <?php
                                echo $samsam80_ta_status === 'success'
                                    ? 'sta-translation-success'
                                    : 'sta-translation-failed';
                                ?>"
                            >
                                <span
                                    class="dashicons <?php
                                    echo $samsam80_ta_status === 'success'
                                        ? 'dashicons-yes-alt'
                                        : 'dashicons-dismiss';
                                    ?>"
                                ></span>
                            </div>

                            <div class="sta-translation-content">

                                <strong>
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
                                </strong>

                                <div class="sta-translation-meta">

                                    <span class="sta-language-code">
                                        <?php
                                        echo esc_html(
                                            strtoupper(
                                                $samsam80_ta_item['source_language'] ?? ''
                                            )
                                        );
                                        ?>
                                    </span>

                                    <span class="dashicons dashicons-arrow-right-alt"></span>

                                    <span class="sta-language-code">
                                        <?php
                                        echo esc_html(
                                            strtoupper(
                                                $samsam80_ta_item['target_language'] ?? ''
                                            )
                                        );
                                        ?>
                                    </span>

                                    <span class="sta-meta-separator">•</span>

                                    <span>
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

                                    <?php if (!empty($samsam80_ta_item['created_at'])): ?>

                                        <span class="sta-meta-separator">•</span>

                                        <span>
                                            <?php
                                            echo esc_html(
                                                mysql2date(
                                                    'd/m/Y H:i',
                                                    $samsam80_ta_item['created_at']
                                                )
                                            );
                                            ?>
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>

                            <?php if (
                                $samsam80_ta_status === 'success'
                                && $samsam80_ta_translated_edit_url
                            ): ?>

                                <a
                                    href="<?php echo esc_url(
                                        $samsam80_ta_translated_edit_url
                                    ); ?>"
                                    class="button button-small"
                                >
                                    <?php
                                    echo esc_html__(
                                        'Edit',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </a>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </article>

        <article class="sta-panel sta-upcoming-automations">

            <header class="sta-panel-header">

                <div>
                    <h2><?php echo esc_html__('Scheduled automations', 'samsam80-translation-assistant'); ?></h2>
                    <p><?php echo esc_html__('Automatically translate new articles on a schedule.', 'samsam80-translation-assistant'); ?></p>
                </div>

                <span class="sta-stat-badge sta-stat-badge-warning">
                    <?php echo esc_html__('Premium', 'samsam80-translation-assistant'); ?>
                </span>

            </header>

            <div class="sta-empty-state">
                <span class="dashicons dashicons-lock" style="color:#7c3aed;"></span>
                <h3><?php echo esc_html__('Premium feature', 'samsam80-translation-assistant'); ?></h3>
                <p><?php echo esc_html__('Scheduled automations are available with the separate Translation Assistant Premium add-on.', 'samsam80-translation-assistant'); ?></p>
                <a href="<?php echo esc_url($samsam80_ta_premium_upgrade_url); ?>" class="button button-primary sta-button-primary sta-premium-discover-button">
                    <span class="dashicons dashicons-awards"></span>
                    <?php echo esc_html__('Discover Premium', 'samsam80-translation-assistant'); ?>
                </a>
            </div>

        </article>

        <aside class="sta-premium-banner">
                <div class="sta-premium-banner-icon"><span class="dashicons dashicons-awards"></span></div>
                <div class="sta-premium-banner-copy">
                    <strong><?php echo esc_html__('Translation Assistant Premium', 'samsam80-translation-assistant'); ?></strong>
                    <span><?php echo esc_html__('Scheduled automations, priority support and additional premium features.', 'samsam80-translation-assistant'); ?></span>
                </div>
                <div class="sta-premium-banner-actions">
                    <a href="<?php echo esc_url("https://checkout.freemius.com/plugin/36889/plan/61158/"); ?>" class="button sta-button-secondary">
                        <?php echo esc_html__('Learn more', 'samsam80-translation-assistant'); ?>
                    </a>
                    <a href="<?php echo esc_url($samsam80_ta_premium_upgrade_url); ?>" class="button button-primary sta-button-primary">
                        <span class="dashicons dashicons-awards"></span>
                        <?php echo esc_html__('Get Premium now', 'samsam80-translation-assistant'); ?>
                        <span class="dashicons dashicons-arrow-right-alt"></span>
                    </a>
                </div>
        </aside>

    </section>

</div>

