<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Dashboard
{
    public function __construct()
    {
        add_action(
            'wp_ajax_samsam80_ta_dashboard_status',
            [$this, 'ajaxStatus']
        );
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Vous n’avez pas les droits nécessaires.', 'samsam80-translation-assistant')
            );
        }

        $statistics = new SAMSAM80_TA_Statistics();
        $stats = $statistics->getDashboardStats();

        $historyService = new SAMSAM80_TA_History();
        $recentTranslations = $historyService->getRecent(5);

        $cronService = new SAMSAM80_TA_Cron();
        $translationQueue = $cronService->getQueue();

        if (!is_array($translationQueue)) {
            $translationQueue = [];
        }

        $upcomingAutomations = [];

        require SAMSAM80_TA_PLUGIN_PATH
            . 'admin/views/dashboard.php';
    }

    public function ajaxStatus(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(
                ['message' => 'Unauthorized.'],
                403
            );
        }

        check_ajax_referer(
            'samsam80_ta_dashboard_refresh',
            'nonce'
        );

        $statistics = new SAMSAM80_TA_Statistics();
        $stats = $statistics->getDashboardStats();

        $cronService = new SAMSAM80_TA_Cron();
        $queue = $cronService->getQueue();

        if (!is_array($queue)) {
            $queue = [];
        }

        $queueItems = [];

        foreach (array_slice($queue, 0, 10) as $item) {
            $postId = absint($item['post_id'] ?? 0);

            if ($postId <= 0) {
                continue;
            }

            $title = get_the_title($postId);

            $queueItems[] = [
                'post_id' => $postId,
                'title' => $title !== ''
                    ? $title
                    : sprintf(
                        /* translators: %d: dynamic value. */
                        __('Article #%d', 'samsam80-translation-assistant'),
                        $postId
                    ),
                'source_language' => strtoupper(
                    sanitize_key(
                        $item['source_language'] ?? ''
                    )
                ),
                'target_language' => strtoupper(
                    sanitize_key(
                        $item['target_language'] ?? ''
                    )
                ),
                'status' => sanitize_key(
                    $item['status'] ?? 'pending'
                ),
                'edit_url' => get_edit_post_link(
                    $postId,
                    'raw'
                ) ?: '',
            ];
        }

        wp_send_json_success(
            [
                'translated' => (int) (
                    $stats['translated'] ?? 0
                ),
                'queue_count' => count($queue),
                'queue_count_label' => sprintf(
                    /* translators: %d: number of articles. */
                    _n('%d article', '%d articles', count($queue), 'samsam80-translation-assistant'),
                    count($queue)
                ),
                'labels' => [
                    'processing' => __('Processing', 'samsam80-translation-assistant'),
                    'empty' => __('Queue empty', 'samsam80-translation-assistant'),
                    'emptyDescription' => __('No articles are currently waiting for translation.', 'samsam80-translation-assistant'),
                    'pending' => __('Pending', 'samsam80-translation-assistant'),
                    'edit' => __('Edit', 'samsam80-translation-assistant'),
                ],
                'failed' => (int) (
                    $stats['failed'] ?? 0
                ),
                'input_tokens' => (int) (
                    $stats['input_tokens'] ?? 0
                ),
                'output_tokens' => (int) (
                    $stats['output_tokens'] ?? 0
                ),
                'estimated_cost' => (float) (
                    $stats['estimated_cost'] ?? 0
                ),
                'queue' => $queueItems,
            ]
        );
    }
}
