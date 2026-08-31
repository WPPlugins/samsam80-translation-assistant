<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_History_Admin
{
    public function __construct()
    {
    }

    public function registerMenu(): void
    {
        add_submenu_page(
            'samsam80-ta-dashboard',
            __('Historique des traductions', 'samsam80-translation-assistant'),
            __('Historique', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-history',
            [$this, 'renderPage']
        );
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Vous n’avez pas les droits nécessaires.', 'samsam80-translation-assistant')
            );
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        // Read-only list-table filters. No state is changed by these GET parameters.
        $filters = [
            'status' => isset($_GET['status'])
                ? sanitize_key(
                    wp_unslash($_GET['status'])
                )
                : '',

            'execution_type' => isset($_GET['execution_type'])
                ? sanitize_key(
                    wp_unslash($_GET['execution_type'])
                )
                : '',

            'target_language' => isset($_GET['target_language'])
                ? sanitize_key(
                    wp_unslash($_GET['target_language'])
                )
                : '',

            'search' => isset($_GET['s'])
                ? sanitize_text_field(
                    wp_unslash($_GET['s'])
                )
                : '',

            'page' => isset($_GET['paged'])
                ? max(
                    1,
                    absint(wp_unslash($_GET['paged']))
                )
                : 1,

            'per_page' => 20,
        ];
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $historyService = new SAMSAM80_TA_History();

        /*
         * Global statistics are deliberately fetched separately from
         * the paginated/Free-limited list so the cards always display
         * the real totals.
         */
        $historyStats = $historyService->getStatistics();

        $historyResult = $historyService->search(
            $filters
        );

        $historyItems = $historyResult['items'];
        $totalItems = $historyResult['total'];
        $currentPage = $historyResult['page'];
        $totalPages = $historyResult['pages'];

        $postsService = new SAMSAM80_TA_Posts();
        $languages = $postsService->getActiveLanguages();

        require SAMSAM80_TA_PLUGIN_PATH
            . 'admin/views/history.php';
    }
    
}