<?php

if (!defined('ABSPATH')) {
    exit;
}
$samsam80_ta_status_labels = [
    'success' => __(
        'Passed',
        'samsam80-translation-assistant'
    ),
    'warning' => __(
        'Warning',
        'samsam80-translation-assistant'
    ),
    'failed' => __(
        'Failed',
        'samsam80-translation-assistant'
    ),
    'skipped' => __(
        'Not tested',
        'samsam80-translation-assistant'
    ),
];

$samsam80_ta_status_icons = [
    'success' => 'dashicons-yes-alt',
    'warning' => 'dashicons-warning',
    'failed'  => 'dashicons-dismiss',
    'skipped' => 'dashicons-minus',
];

$samsam80_ta_total_tests = (int) (
    $diagnosticSummary['total'] ?? 0
);

$samsam80_ta_passed_tests = (int) (
    $diagnosticSummary['success'] ?? 0
);

$samsam80_ta_warning_tests = (int) (
    $diagnosticSummary['warning'] ?? 0
);

$samsam80_ta_failed_tests = (int) (
    $diagnosticSummary['failed'] ?? 0
);

$samsam80_ta_skipped_tests = (int) (
    $diagnosticSummary['skipped'] ?? 0
);

$samsam80_ta_global_status = 'success';

if ($samsam80_ta_failed_tests > 0) {
    $samsam80_ta_global_status = 'failed';
} elseif ($samsam80_ta_warning_tests > 0) {
    $samsam80_ta_global_status = 'warning';
}

?>

<div class="wrap sta-diagnostics-page">

    <header class="sta-page-header">

        <div class="sta-page-heading">

            <div class="sta-page-icon">
                <img
                    src="<?php echo esc_url(
                        (defined('SAMSAM80_TA_IMAGES_URL') ? SAMSAM80_TA_IMAGES_URL : SAMSAM80_TA_PLUGIN_URL . 'assets/images/') . 'favicon.png'
                    ); ?>"
                    alt="<?php echo esc_attr__(
                        'Translation Assistant',
                        'samsam80-translation-assistant'
                    ); ?>"
                >
            </div>

            <div>
                <h1>
                    <?php
                    echo esc_html__(
                        'Diagnostics',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h1>

                <p>
                    <?php
                    echo esc_html__(
                        'Check the technical configuration and the main components of the plugin.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

        </div>

        <a
            href="<?php echo esc_url(
                admin_url(
                    'admin.php?page=samsam80-ta-dashboard'
                )
            ); ?>"
            class="button sta-header-button"
        >
            <span class="dashicons dashicons-dashboard"></span>

            <?php
            echo esc_html__(
                'Back to dashboard',
                'samsam80-translation-assistant'
            );
            ?>
        </a>

    </header>

    <section
        class="sta-global-status
        sta-global-<?php echo esc_attr($samsam80_ta_global_status); ?>"
    >

        <div class="sta-global-status-icon">

            <span
                class="dashicons <?php
                echo esc_attr(
                    $samsam80_ta_status_icons[$samsam80_ta_global_status]
                    ?? 'dashicons-info-outline'
                );
                ?>"
            ></span>

        </div>

        <div class="sta-global-status-content">

            <strong>
                <?php
                if ($samsam80_ta_global_status === 'failed') {
                    echo esc_html__(
                        'Some checks require your attention',
                        'samsam80-translation-assistant'
                    );
                } elseif ($samsam80_ta_global_status === 'warning') {
                    echo esc_html__(
                        'The plugin is working with warnings',
                        'samsam80-translation-assistant'
                    );
                } else {
                    echo esc_html__(
                        'The plugin configuration looks healthy',
                        'samsam80-translation-assistant'
                    );
                }
                ?>
            </strong>

            <span>
                <?php
                if ($samsam80_ta_global_status === 'failed') {
                    echo esc_html(
                        sprintf(
                            /* translators: %d: number of failed diagnostic checks. */
                            _n(
                                '%d diagnostic check failed.',
                                '%d diagnostic checks failed.',
                                $samsam80_ta_failed_tests,
                                'samsam80-translation-assistant'
                            ),
                            $samsam80_ta_failed_tests
                        )
                    );
                } elseif ($samsam80_ta_global_status === 'warning') {
                    echo esc_html(
                        sprintf(
                            /* translators: %d: number of diagnostic warnings. */
                            _n(
                                '%d warning was detected.',
                                '%d warnings were detected.',
                                $samsam80_ta_warning_tests,
                                'samsam80-translation-assistant'
                            ),
                            $samsam80_ta_warning_tests
                        )
                    );
                } else {
                    echo esc_html__(
                        'No blocking issue was detected during the latest diagnostics.',
                        'samsam80-translation-assistant'
                    );
                }
                ?>
            </span>

        </div>

        <div class="sta-global-status-score">

            <strong>
                <?php
                echo esc_html(
                    $samsam80_ta_passed_tests . '/' . $samsam80_ta_total_tests
                );
                ?>
            </strong>

            <span>
                <?php
                echo esc_html__(
                    'checks passed',
                    'samsam80-translation-assistant'
                );
                ?>
            </span>

        </div>

    </section>

    <section class="sta-diagnostic-summary">

        <article class="sta-summary-card">

            <span class="sta-summary-icon sta-icon-purple">
                <span class="dashicons dashicons-list-view"></span>
            </span>

            <div>
                <strong>
                    <?php echo esc_html(
                        (string) $samsam80_ta_total_tests
                    ); ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Total tests',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

        <article class="sta-summary-card">

            <span class="sta-summary-icon sta-icon-green">
                <span class="dashicons dashicons-yes-alt"></span>
            </span>

            <div>
                <strong>
                    <?php echo esc_html(
                        (string) $samsam80_ta_passed_tests
                    ); ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Passed',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

        <article class="sta-summary-card">

            <span class="sta-summary-icon sta-icon-orange">
                <span class="dashicons dashicons-warning"></span>
            </span>

            <div>
                <strong>
                    <?php echo esc_html(
                        (string) $samsam80_ta_warning_tests
                    ); ?>
                </strong>

                <span>
                    <?php
                    echo esc_html__(
                        'Warnings',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </span>
            </div>

        </article>

        <article class="sta-summary-card">

            <span class="sta-summary-icon sta-icon-red">
                <span class="dashicons dashicons-dismiss"></span>
            </span>

            <div>
                <strong>
                    <?php echo esc_html(
                        (string) $samsam80_ta_failed_tests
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

    </section>

    <section class="sta-diagnostic-runner">

        <div class="sta-runner-content">

            <span class="sta-runner-icon">
                <span class="dashicons dashicons-admin-tools"></span>
            </span>

            <div>
                <h2>
                    <?php
                    echo esc_html__(
                        'Run diagnostics',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h2>

                <p>
                    <?php
                    echo esc_html__(
                        'Run all non-destructive technical checks again. The OpenAI connection test is optional.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

        </div>

        <form method="post" class="sta-runner-form">

            <?php
            wp_nonce_field(
                'samsam80_ta_run_diagnostics',
                'samsam80_ta_diagnostics_nonce'
            );
            ?>

            <label class="sta-openai-option">

                <input
                    type="checkbox"
                    name="samsam80_ta_test_openai"
                    value="1"
                    <?php checked($testOpenAI); ?>
                >

                <span class="sta-checkbox"></span>

                <span class="sta-openai-label">

                    <strong>
                        <?php
                        echo esc_html__(
                            'Test the OpenAI connection',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </strong>

                    <small>
                        <?php
                        echo esc_html__(
                            'This sends a small external request to OpenAI.',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </small>

                </span>

            </label>

            <button
                type="submit"
                class="button button-primary sta-run-button"
            >
                <span class="dashicons dashicons-update"></span>

                <?php
                echo esc_html__(
                    'Run diagnostics',
                    'samsam80-translation-assistant'
                );
                ?>
            </button>

        </form>

    </section>

    <section class="sta-results-card">

        <header class="sta-results-header">

            <div>
                <h2>
                    <?php
                    echo esc_html__(
                        'Diagnostic results',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h2>

                <p>
                    <?php
                    echo esc_html__(
                        'Detailed status of each requirement and plugin component.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

            <?php if ($samsam80_ta_skipped_tests > 0): ?>

                <span class="sta-skipped-badge">
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: %d: number of diagnostic tests not run. */
                            _n(
                                '%d test not run',
                                '%d tests not run',
                                $samsam80_ta_skipped_tests,
                                'samsam80-translation-assistant'
                            ),
                            $samsam80_ta_skipped_tests
                        )
                    );
                    ?>
                </span>

            <?php endif; ?>

        </header>

        <?php if (empty($diagnosticResults)): ?>

            <div class="sta-empty-state">

                <span class="dashicons dashicons-admin-tools"></span>

                <h3>
                    <?php
                    echo esc_html__(
                        'No diagnostic result',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h3>

                <p>
                    <?php
                    echo esc_html__(
                        'Run the diagnostics to check the plugin configuration.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>

            </div>

        <?php else: ?>

            <div class="sta-diagnostic-list">

                <?php foreach ($diagnosticResults as $samsam80_ta_result): ?>

                    <?php
                    $samsam80_ta_status = sanitize_key(
                        $samsam80_ta_result['status'] ?? 'failed'
                    );

                    if (!isset($samsam80_ta_status_labels[$samsam80_ta_status])) {
                        $samsam80_ta_status = 'failed';
                    }

                    $samsam80_ta_result_name = sanitize_text_field(
                        $samsam80_ta_result['name'] ?? ''
                    );

                    $samsam80_ta_result_message = sanitize_text_field(
                        $samsam80_ta_result['message'] ?? ''
                    );
                    ?>

                    <article
                        class="sta-diagnostic-item
                        sta-result-<?php echo esc_attr($samsam80_ta_status); ?>"
                    >

                        <span
                            class="sta-result-icon
                            sta-result-icon-<?php
                            echo esc_attr($samsam80_ta_status);
                            ?>"
                        >
                            <span
                                class="dashicons <?php
                                echo esc_attr(
                                    $samsam80_ta_status_icons[$samsam80_ta_status]
                                    ?? 'dashicons-info-outline'
                                );
                                ?>"
                            ></span>
                        </span>

                        <div class="sta-result-content">

                            <div class="sta-result-heading">

                                <strong>
                                    <?php echo esc_html(
                                        $samsam80_ta_result_name
                                    ); ?>
                                </strong>

                                <span
                                    class="sta-status-badge
                                    sta-status-<?php
                                    echo esc_attr($samsam80_ta_status);
                                    ?>"
                                >
                                    <?php
                                    echo esc_html(
                                        $samsam80_ta_status_labels[$samsam80_ta_status]
                                    );
                                    ?>
                                </span>

                            </div>

                            <p>
                                <?php echo esc_html(
                                    $samsam80_ta_result_message
                                ); ?>
                            </p>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section class="sta-diagnostic-help">

        <div class="sta-help-icon">
            <span class="dashicons dashicons-lightbulb"></span>
        </div>

        <div>
            <h3>
                <?php
                echo esc_html__(
                    'Understanding the results',
                    'samsam80-translation-assistant'
                );
                ?>
            </h3>

            <p>
                <?php
                echo esc_html__(
                    'A failed result may prevent a plugin feature from working. A warning indicates a configuration point to review, while a skipped test has not been executed.',
                    'samsam80-translation-assistant'
                );
                ?>
            </p>
        </div>

        <a
            href="<?php echo esc_url(
                admin_url(
                    'admin.php?page=samsam80-ta-translator'
                )
            ); ?>"
        >
            <?php
            echo esc_html__(
                'Review translation settings',
                'samsam80-translation-assistant'
            );
            ?>

            <span class="dashicons dashicons-arrow-right-alt2"></span>
        </a>

    </section>

</div>

