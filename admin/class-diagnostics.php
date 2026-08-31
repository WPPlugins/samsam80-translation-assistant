<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Diagnostics_Admin
{
    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__(
                    'You do not have the required permissions.',
                    'samsam80-translation-assistant'
                )
            );
        }

        $testOpenAI = (
            isset($_POST['samsam80_ta_test_openai'])
            && $_POST['samsam80_ta_test_openai'] === '1'
        );

        $requestMethod = isset($_SERVER['REQUEST_METHOD'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
            : '';

        if ($requestMethod === 'POST') {
            check_admin_referer(
                'samsam80_ta_run_diagnostics',
                'samsam80_ta_diagnostics_nonce'
            );
        }

        $diagnostics = new SAMSAM80_TA_Diagnostics();

        $diagnosticResults = $diagnostics->runAll(
            $testOpenAI
        );

        $diagnosticSummary = $diagnostics->getSummary(
            $diagnosticResults
        );

        require SAMSAM80_TA_PLUGIN_PATH
            . 'admin/views/diagnostics.php';
    }
}