<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Statistics
{
    /**
     * Nombre de traductions d’articles existantes dans WPML
     * pour la combinaison de langues choisie.
     */
    public function getTranslatedPostsCount(
        string $sourceLanguage,
        string $targetLanguage
    ): int {
        global $wpdb;

        $sourceLanguage = sanitize_key($sourceLanguage);
        $targetLanguage = sanitize_key($targetLanguage);

        if (
            $sourceLanguage === ''
            || $targetLanguage === ''
            || $sourceLanguage === $targetLanguage
        ) {
            return 0;
        }

        $translationsTable = $wpdb->prefix . 'icl_translations';

        // Direct WPML table access is required for aggregate statistics.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(DISTINCT target.element_id)
                FROM %i source

                INNER JOIN %i target
                    ON target.trid = source.trid
                    AND target.element_type = source.element_type

                INNER JOIN %i translated_post
                    ON translated_post.ID = target.element_id

                WHERE source.element_type = %s
                    AND source.language_code = %s
                    AND target.language_code = %s
                    AND translated_post.post_type = %s
                    AND translated_post.post_status NOT IN (
                        'trash',
                        'auto-draft'
                    )
                ",
                $translationsTable,
                $translationsTable,
                $wpdb->posts,
                'post_post',
                $sourceLanguage,
                $targetLanguage,
                'post'
            )
        );
    }

    /**
     * Nombre d’articles en attente dans la file.
     */
    public function getQueueCount(): int
    {
        $queue = get_option(
            'samsam80_ta_translation_queue',
            []
        );

        return is_array($queue)
            ? count($queue)
            : 0;
    }

    /**
     * Nombre total d’automatisations.
     */
    public function getAutomationCount(): int
    {
        return 0;
    }

    /**
     * Nombre d’automatisations actives.
     */
    public function getActiveAutomationCount(): int
    {
        return 0;
    }

    /**
     * Nombre d’échecs du dernier lot.
     */
    public function getFailedCount(): int
    {
        $status = get_option(
            'samsam80_ta_translation_status',
            []
        );

        if (!is_array($status)) {
            return 0;
        }

        return (int) ($status['failed'] ?? 0);
    }

    /**
     * Dernière activité connue du moteur.
     */
    public function getLastActivity(): string
    {
        $status = get_option(
            'samsam80_ta_translation_status',
            []
        );

        if (
            !is_array($status)
            || empty($status['message'])
        ) {
            return __('Aucune traduction enregistrée.', 'samsam80-translation-assistant');
        }

        return sanitize_text_field(
            $status['message']
        );
    }

    /**
     * Statistiques complètes du dashboard.
     */
    public function getDashboardStats(): array
    {
        $options = get_option(
            'samsam80_ta_settings',
            []
        );

        if (!is_array($options)) {
            $options = [];
        }

        $sourceLanguage = sanitize_key(
            $options['source_language'] ?? 'fr'
        );

        $targetLanguage = sanitize_key(
            $options['target_language'] ?? 'en'
        );

        $usageTotals = get_option('samsam80_ta_usage_totals', []);
        if (!is_array($usageTotals)) {
            $usageTotals = [];
        }

        return [
            'translated'         => $this->getTranslatedPostsCount(
                $sourceLanguage,
                $targetLanguage
            ),
            'queue'              => $this->getQueueCount(),
            'automations'        => $this->getAutomationCount(),
            'active_automations' => $this->getActiveAutomationCount(),
            'failed'             => $this->getFailedCount(),
            'last_activity'      => $this->getLastActivity(),
            'source_language'    => $sourceLanguage,
            'target_language'    => $targetLanguage,
            'input_tokens'       => (int) ($usageTotals['input_tokens'] ?? 0),
            'output_tokens'      => (int) ($usageTotals['output_tokens'] ?? 0),
            'estimated_cost'     => (float) ($usageTotals['estimated_cost'] ?? 0),
        ];
    }
}