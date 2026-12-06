<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Diagnostics
{
    private const TEXT_DOMAIN = 'samsam80-translation-assistant';

    /**
     * Exécute tous les diagnostics.
     */
    public function runAll(bool $testOpenAI = false): array
    {
        $results = [
            $this->checkWordPress(),
            $this->checkPhp(),
            $this->checkWpml(),
            $this->checkWpmlLanguages(),
            $this->checkSettings(),
            $this->checkHistoryTable(),
            $this->checkQueue(),
            $this->checkQueueCron(),
            $this->checkAutomations(),
            $this->checkAutomationCron(),
            $this->checkTranslationStatus(),
            $this->checkPluginFiles(),
        ];

        /*
         * Le test OpenAI effectue une vraie requête externe.
         * Il est donc lancé uniquement lorsque la développeuse le demande.
         */
        if ($testOpenAI) {
            $results[] = $this->checkOpenAI();
        } else {
            $results[] = $this->result(
                'openai',
                __('OpenAI connection', 'samsam80-translation-assistant'),
                'skipped',
                __(
                    'The OpenAI test was not run. Enable the external connection test to check it.',
                    'samsam80-translation-assistant'
                )
            );
        }

        return $results;
    }

    /**
     * Résumé global.
     */
    public function getSummary(array $results): array
    {
        $summary = [
            'total'   => count($results),
            'success' => 0,
            'warning' => 0,
            'failed'  => 0,
            'skipped' => 0,
        ];

        foreach ($results as $result) {
            $status = $result['status'] ?? 'failed';

            if (isset($summary[$status])) {
                $summary[$status]++;
            }
        }

        return $summary;
    }

    private function checkWordPress(): array
    {
        global $wp_version;

        $minimumVersion = '6.0';

        if (version_compare($wp_version, $minimumVersion, '<')) {
            return $this->result(
                'wordpress',
                __('WordPress version', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value. */
                    __(
                        'WordPress %1$s is installed. Version %2$s or later is recommended.',
                        'samsam80-translation-assistant'
                    ),
                    $wp_version,
                    $minimumVersion
                )
            );
        }

        return $this->result(
            'wordpress',
            __('WordPress version', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: %s: dynamic value. */
                __('WordPress %s is installed.', 'samsam80-translation-assistant'),
                $wp_version
            )
        );
    }

    private function checkPhp(): array
    {
        $minimumVersion = '8.0';

        if (version_compare(PHP_VERSION, $minimumVersion, '<')) {
            return $this->result(
                'php',
                __('PHP version', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value. */
                    __(
                        'PHP %1$s is installed. PHP %2$s or later is required.',
                        'samsam80-translation-assistant'
                    ),
                    PHP_VERSION,
                    $minimumVersion
                )
            );
        }

        return $this->result(
            'php',
            __('PHP version', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: %s: dynamic value. */
                __('PHP %s is installed.', 'samsam80-translation-assistant'),
                PHP_VERSION
            )
        );
    }

    private function checkWpml(): array
    {
        if (!defined('ICL_SITEPRESS_VERSION')) {
            return $this->result(
                'wpml',
                __('WPML', 'samsam80-translation-assistant'),
                'failed',
                __('WPML is not active.', 'samsam80-translation-assistant')
            );
        }

        if (!has_filter('wpml_active_languages')) {
            return $this->result(
                'wpml',
                __('WPML', 'samsam80-translation-assistant'),
                'failed',
                __(
                    'WPML is active, but its language API is unavailable.',
                    'samsam80-translation-assistant'
                )
            );
        }

        return $this->result(
            'wpml',
            __('WPML', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: %s: dynamic value. */
                __('WPML %s is active.', 'samsam80-translation-assistant'),
                ICL_SITEPRESS_VERSION
            )
        );
    }

    private function checkWpmlLanguages(): array
    {
        $languages = apply_filters(
            'wpml_active_languages', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
            null,
            [
                'skip_missing' => 0,
                'orderby'      => 'name',
            ]
        );

        if (!is_array($languages) || count($languages) < 2) {
            return $this->result(
                'wpml_languages',
                __('WPML languages', 'samsam80-translation-assistant'),
                'failed',
                __(
                    'At least two active WPML languages are required.',
                    'samsam80-translation-assistant'
                )
            );
        }

        $codes = array_map(
            static function (array $language): string {
                return strtoupper(
                    sanitize_key($language['code'] ?? '')
                );
            },
            $languages
        );

        return $this->result(
            'wpml_languages',
            __('WPML languages', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: 1: dynamic value, 2: dynamic value. */
                __(
                    '%1$d active languages: %2$s.',
                    'samsam80-translation-assistant'
                ),
                count($languages),
                implode(', ', array_filter($codes))
            )
        );
    }

    private function checkSettings(): array
    {
        $settings = get_option('samsam80_ta_settings', []);

        if (!is_array($settings)) {
            return $this->result(
                'settings',
                __('Plugin settings', 'samsam80-translation-assistant'),
                'failed',
                __('The plugin settings are invalid.', 'samsam80-translation-assistant')
            );
        }

        $missing = [];

        if (empty($settings['api_key'])) {
            $missing[] = __('OpenAI API key', 'samsam80-translation-assistant');
        }

        if (empty($settings['model'])) {
            $missing[] = __('OpenAI model', 'samsam80-translation-assistant');
        }

        if (empty($settings['source_language'])) {
            $missing[] = __('source language', 'samsam80-translation-assistant');
        }

        if (empty($settings['target_language'])) {
            $missing[] = __('target language', 'samsam80-translation-assistant');
        }

        if (!empty($missing)) {
            return $this->result(
                'settings',
                __('Plugin settings', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: %s: dynamic value. */
                    __(
                        'Missing settings: %s.',
                        'samsam80-translation-assistant'
                    ),
                    implode(', ', $missing)
                )
            );
        }

        if (
            $settings['source_language']
            === $settings['target_language']
        ) {
            return $this->result(
                'settings',
                __('Plugin settings', 'samsam80-translation-assistant'),
                'failed',
                __(
                    'The source and target languages are identical.',
                    'samsam80-translation-assistant'
                )
            );
        }

        return $this->result(
            'settings',
            __('Plugin settings', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value. */
                __(
                    'Configuration is valid: %1$s → %2$s, model %3$s.',
                    'samsam80-translation-assistant'
                ),
                strtoupper(
                    sanitize_key($settings['source_language'])
                ),
                strtoupper(
                    sanitize_key($settings['target_language'])
                ),
                sanitize_text_field($settings['model'])
            )
        );
    }

    private function checkHistoryTable(): array
    {
        global $wpdb;

        if (!class_exists('SAMSAM80_TA_History')) {
            return $this->result(
                'history_table',
                __('History table', 'samsam80-translation-assistant'),
                'failed',
                __('The history service is unavailable.', 'samsam80-translation-assistant')
            );
        }

        $tableName = SAMSAM80_TA_History::getTableName();

        // Direct database read is required to verify that the plugin's own table exists.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $foundTable = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $tableName
            )
        );

        if ($foundTable !== $tableName) {
            return $this->result(
                'history_table',
                __('History table', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: %s: dynamic value. */
                    __(
                        'The database table %s does not exist.',
                        'samsam80-translation-assistant'
                    ),
                    $tableName
                )
            );
        }

        // Direct database read is required for the diagnostics result and must be current.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM %i',
                $tableName
            )
        );

        return $this->result(
            'history_table',
            __('History table', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: %d: number of history entries. */
                _n(
                    'The history table contains %d entry.',
                    'The history table contains %d entries.',
                    $count,
                    'samsam80-translation-assistant'
                ),
                $count
            )
        );
    }

    private function checkQueue(): array
    {
        $queue = get_option('samsam80_ta_translation_queue', []);

        if (!is_array($queue)) {
            return $this->result(
                'queue',
                __('Translation queue', 'samsam80-translation-assistant'),
                'failed',
                __('The translation queue is invalid.', 'samsam80-translation-assistant')
            );
        }

        $invalidItems = 0;

        foreach ($queue as $item) {
            if (
                !is_array($item)
                || empty($item['post_id'])
                || empty($item['source_language'])
                || empty($item['target_language'])
            ) {
                $invalidItems++;
            }
        }

        if ($invalidItems > 0) {
            return $this->result(
                'queue',
                __('Translation queue', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: %d: number of invalid translation queue items. */
                    _n(
                        '%d invalid queue item was found.',
                        '%d invalid queue items were found.',
                        $invalidItems,
                        'samsam80-translation-assistant'
                    ),
                    $invalidItems
                )
            );
        }

        return $this->result(
            'queue',
            __('Translation queue', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: %d: number of articles currently in the translation queue. */
                _n(
                    '%d article is currently in the queue.',
                    '%d articles are currently in the queue.',
                    count($queue),
                    'samsam80-translation-assistant'
                ),
                count($queue)
            )
        );
    }

    private function checkQueueCron(): array
    {
        if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
            return $this->result(
                'queue_cron',
                __('Queue WP-Cron', 'samsam80-translation-assistant'),
                'warning',
                __(
                    'WordPress WP-Cron is disabled. A server cron must call wp-cron.php.',
                    'samsam80-translation-assistant'
                )
            );
        }

        $queue = get_option('samsam80_ta_translation_queue', []);

        $nextRun = wp_next_scheduled(
            'samsam80_ta_process_translation_queue'
        );

        if (is_array($queue) && !empty($queue) && !$nextRun) {
            return $this->result(
                'queue_cron',
                __('Queue WP-Cron', 'samsam80-translation-assistant'),
                'failed',
                __(
                    'The queue contains articles, but no processing event is scheduled.',
                    'samsam80-translation-assistant'
                )
            );
        }

        if ($nextRun) {
            return $this->result(
                'queue_cron',
                __('Queue WP-Cron', 'samsam80-translation-assistant'),
                'success',
                sprintf(
                    /* translators: %s: dynamic value. */
                    __(
                        'The next queue execution is scheduled for %s.',
                        'samsam80-translation-assistant'
                    ),
                    wp_date(
                        __('d/m/Y \\a\\t H:i:s', 'samsam80-translation-assistant'),
                        $nextRun
                    )
                )
            );
        }

        return $this->result(
            'queue_cron',
            __('Queue WP-Cron', 'samsam80-translation-assistant'),
            'success',
            __(
                'The translation queue is empty. No processing event is required.',
                'samsam80-translation-assistant'
            )
        );
    }

    private function checkAutomations(): array
    {
        $automations = get_option('samsam80_ta_automations', []);

        if (!is_array($automations)) {
            return $this->result(
                'automations',
                __('Automations', 'samsam80-translation-assistant'),
                'failed',
                __('The automations option is invalid.', 'samsam80-translation-assistant')
            );
        }

        $active = 0;
        $invalid = 0;

        foreach ($automations as $automation) {
            if (!is_array($automation)) {
                $invalid++;
                continue;
            }

            if (!empty($automation['enabled'])) {
                $active++;
            }

            if (
                empty($automation['id'])
                || empty($automation['source_language'])
                || empty($automation['target_language'])
                || empty($automation['frequency'])
            ) {
                $invalid++;
            }
        }

        if ($invalid > 0) {
            return $this->result(
                'automations',
                __('Automations', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: %d: number of invalid automations. */
                    _n(
                        '%d invalid automation was found.',
                        '%d invalid automations were found.',
                        $invalid,
                        'samsam80-translation-assistant'
                    ),
                    $invalid
                )
            );
        }

        return $this->result(
            'automations',
            __('Automations', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: 1: dynamic value, 2: dynamic value. */
                __(
                    '%1$d automation(s), including %2$d active.',
                    'samsam80-translation-assistant'
                ),
                count($automations),
                $active
            )
        );
    }

    private function checkAutomationCron(): array
    {
        $automations = get_option('samsam80_ta_automations', []);

        if (!is_array($automations)) {
            $automations = [];
        }

        $missingSchedules = [];

        foreach ($automations as $automation) {
            if (empty($automation['enabled'])) {
                continue;
            }

            $automationId = sanitize_key(
                $automation['id'] ?? ''
            );

            if ($automationId === '') {
                continue;
            }

            if (
                !wp_next_scheduled(
                    'samsam80_ta_run_automation',
                    [$automationId]
                )
            ) {
                $missingSchedules[] = $automationId;
            }
        }

        if (!empty($missingSchedules)) {
            return $this->result(
                'automation_cron',
                __('Automation WP-Cron', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: %s: dynamic value. */
                    __(
                        'No WP-Cron event was found for: %s.',
                        'samsam80-translation-assistant'
                    ),
                    implode(', ', $missingSchedules)
                )
            );
        }

        return $this->result(
            'automation_cron',
            __('Automation WP-Cron', 'samsam80-translation-assistant'),
            'success',
            __(
                'All active automations have a scheduled WP-Cron event.',
                'samsam80-translation-assistant'
            )
        );
    }

    private function checkTranslationStatus(): array
    {
        $status = get_option('samsam80_ta_translation_status', []);

        if (!is_array($status)) {
            return $this->result(
                'translation_status',
                __('Translation status', 'samsam80-translation-assistant'),
                'failed',
                __('The translation status is invalid.', 'samsam80-translation-assistant')
            );
        }

        $statusName = sanitize_key(
            $status['status'] ?? 'idle'
        );

        $allowedStatuses = [
            'idle',
            'running',
            'completed',
        ];

        if (!in_array($statusName, $allowedStatuses, true)) {
            return $this->result(
                'translation_status',
                __('Translation status', 'samsam80-translation-assistant'),
                'warning',
                sprintf(
                    /* translators: %s: dynamic value. */
                    __(
                        'Unknown translation status: %s.',
                        'samsam80-translation-assistant'
                    ),
                    $statusName
                )
            );
        }

        return $this->result(
            'translation_status',
            __('Translation status', 'samsam80-translation-assistant'),
            'success',
            sprintf(
                /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value. */
                __(
                    'Current status: %1$s. Completed: %2$d. Failed: %3$d.',
                    'samsam80-translation-assistant'
                ),
                $statusName,
                (int) ($status['completed'] ?? 0),
                (int) ($status['failed'] ?? 0)
            )
        );
    }

    private function checkPluginFiles(): array
    {
        $requiredFiles = [
            'includes/class-openai.php',
            'includes/class-posts.php',
            'includes/class-translator.php',
            'includes/class-cron.php',
            'includes/class-history.php',
            'admin/class-admin.php',
            'admin/class-dashboard.php',
            'admin/class-history.php',
            'assets/admin.js',
        ];

        $missingFiles = [];

        foreach ($requiredFiles as $relativePath) {
            if (!file_exists(SAMSAM80_TA_PLUGIN_PATH . $relativePath)) {
                $missingFiles[] = $relativePath;
            }
        }

        if (!empty($missingFiles)) {
            return $this->result(
                'plugin_files',
                __('Plugin files', 'samsam80-translation-assistant'),
                'failed',
                sprintf(
                    /* translators: %s: dynamic value. */
                    __(
                        'Missing files: %s.',
                        'samsam80-translation-assistant'
                    ),
                    implode(', ', $missingFiles)
                )
            );
        }

        return $this->result(
            'plugin_files',
            __('Plugin files', 'samsam80-translation-assistant'),
            'success',
            __(
                'All required plugin files are present.',
                'samsam80-translation-assistant'
            )
        );
    }

    private function checkOpenAI(): array
    {
        if (!class_exists('SAMSAM80_TA_OpenAI')) {
            return $this->result(
                'openai',
                __('OpenAI connection', 'samsam80-translation-assistant'),
                'failed',
                __('The OpenAI service is unavailable.', 'samsam80-translation-assistant')
            );
        }

        try {
            $openAI = new SAMSAM80_TA_OpenAI();
            $response = $openAI->testConnection();

            if (is_wp_error($response)) {
                return $this->result(
                    'openai',
                    __('OpenAI connection', 'samsam80-translation-assistant'),
                    'failed',
                    $response->get_error_message()
                );
            }

            return $this->result(
                'openai',
                __('OpenAI connection', 'samsam80-translation-assistant'),
                'success',
                __('The OpenAI connection is working.', 'samsam80-translation-assistant')
            );

        } catch (Throwable $exception) {
            return $this->result(
                'openai',
                __('OpenAI connection', 'samsam80-translation-assistant'),
                'failed',
                $exception->getMessage()
            );
        }
    }

    private function result(
        string $id,
        string $name,
        string $status,
        string $message
    ): array {
        return [
            'id'      => sanitize_key($id),
            'name'    => $name,
            'status'  => sanitize_key($status),
            'message' => $message,
        ];
    }
}
