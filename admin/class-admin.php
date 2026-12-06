<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Admin
{
    private $failedTranslationIds = [];

    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_filter('post_row_actions', [$this, 'addTranslationRowAction'], 10, 2);
        add_filter('page_row_actions', [$this, 'addTranslationRowAction'], 10, 2);
        add_filter('manage_posts_columns', [$this, 'addTranslationStatusColumn']);
        add_filter('manage_pages_columns', [$this, 'addTranslationStatusColumn']);
        add_action('restrict_manage_posts', [$this, 'renderStatusLanguageFilter'], 10, 2);
        add_action('pre_get_posts', [$this, 'filterTranslationStatus'], 99);
        add_action('manage_posts_custom_column', [$this, 'renderTranslationStatusColumn'], 10, 2);
        add_action('manage_pages_custom_column', [$this, 'renderTranslationStatusColumn'], 10, 2);

        add_action('current_screen', [$this, 'registerTranslationBulkActions']);

        add_action(
            'admin_post_samsam80_ta_test_connection',
            [$this, 'testConnection']
        );
        add_action('wp_ajax_samsam80_ta_test_connection', [$this, 'ajaxTestConnection']);
        add_action('wp_ajax_samsam80_ta_test_translation', [$this, 'ajaxTestTranslation']);

        add_action('admin_post_samsam80_ta_refresh_translation', [$this, 'refreshTranslation']);

        add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);

        add_action('wp_ajax_samsam80_ta_translation_status', [$this, 'ajaxTranslationStatus']);
    }

    public function registerTranslationBulkActions(WP_Screen $screen): void
    {
        if ($screen->base !== 'edit' || !$screen->post_type) {
            return;
        }

        add_filter('bulk_actions-' . $screen->id, [$this, 'addTranslationBulkAction']);
        add_filter('handle_bulk_actions-' . $screen->id, [$this, 'handleTranslationBulkAction'], 10, 3);
    }

    public function addTranslationStatusColumn(array $columns): array
    {
        $screen = get_current_screen();
        if (current_user_can('manage_options') && $screen && $this->isTranslatedPostType($screen->post_type)) {
            $columns['samsam80_ta_status'] = __('SmartTranslate status', 'samsam80-translation-assistant');
        }

        return $columns;
    }

    public function renderStatusLanguageFilter(string $postType, string $position): void
    {
        if ($position !== 'top' || !$this->isTranslatedPostType($postType) || !current_user_can('manage_options')) {
            return;
        }

        $languages = apply_filters('wpml_active_languages', [], ['skip_missing' => 0]); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
        if (!is_array($languages) || !$languages) {
            return;
        }

        echo '<label class="screen-reader-text" for="sta-status-language">' . esc_html__('SmartTranslate status language', 'samsam80-translation-assistant') . '</label>';
        echo '<select name="sta_status_language" id="sta-status-language">';
        $selectedLanguage = $this->statusLanguage();
        foreach ($languages as $language) {
            $code = sanitize_key($language['code'] ?? '');
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr($code),
                selected($selectedLanguage, $code, false),
                esc_html($language['native_name'] ?? $code)
            );
        }
        echo '</select>';
        echo '<label class="screen-reader-text" for="sta-status">' . esc_html__('SmartTranslate status', 'samsam80-translation-assistant') . '</label>';
        echo '<select name="sta_status_filter" id="sta-status">';
        echo '<option value="">' . esc_html__('All translation statuses', 'samsam80-translation-assistant') . '</option>';
        foreach ($this->translationStatusLabels() as $status => $label) {
            printf('<option value="%s" %s>%s</option>', esc_attr($status), selected($this->requestedTranslationStatus(), $status, false), esc_html($label));
        }
        echo '</select>';
    }

    private function requestedTranslationStatus(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
        return isset($_GET['sta_status_filter']) && is_string($_GET['sta_status_filter']) ? sanitize_key(wp_unslash($_GET['sta_status_filter'])) : '';
    }

    private function translationStatusLabels(): array
    {
        return [
            'missing' => __('Untranslated', 'samsam80-translation-assistant'),
            'stale' => __('Translation needs updating', 'samsam80-translation-assistant'),
            'translated' => __('Translated', 'samsam80-translation-assistant'),
            'failed' => __('Translation error', 'samsam80-translation-assistant'),
        ];
    }

    public function filterTranslationStatus(WP_Query $query): void
    {
        if (!is_admin() || !$query->is_main_query() || !current_user_can('manage_options')) {
            return;
        }

        $screen = get_current_screen();
        $requested = $this->requestedTranslationStatus();
        if (!$screen || $screen->base !== 'edit' || !$this->isTranslatedPostType($screen->post_type)
            || !isset($this->translationStatusLabels()[$requested])) {
            return;
        }

        $target = $this->statusLanguage();
        $candidateArgs = array_replace($query->query_vars, [
            'fields' => 'ids',
            'posts_per_page' => 200,
            'posts_per_archive_page' => 200,
            'showposts' => 0,
            'ignore_sticky_posts' => true,
            'nopaging' => false,
            'no_found_rows' => true,
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);
        unset($candidateArgs['offset']);
        $matches = [];
        for ($page = 1; ; $page++) {
            $candidateArgs['paged'] = $page;
            $candidateIds = (new WP_Query($candidateArgs))->posts;
            foreach ($candidateIds as $postId) {
                $post = get_post($postId);
                if ($post && current_user_can('edit_post', $postId) && $this->translationStatus($post, $target) === $requested) {
                    $matches[] = (int) $postId;
                }
            }

            if (count($candidateIds) < $candidateArgs['posts_per_page']) {
                break;
            }
        }

        $query->set('post__in', $matches ?: [0]);
    }

    private function statusLanguage(): string
    {
        $options = get_option('samsam80_ta_settings', []);
        // Read-only list display parameter.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['sta_status_language']) && is_string($_GET['sta_status_language'])) {
            $requested = sanitize_key(wp_unslash($_GET['sta_status_language']));
            $languages = apply_filters('wpml_active_languages', [], ['skip_missing' => 0]); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
            if (is_array($languages) && isset($languages[$requested])) {
                return $requested;
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        return sanitize_key($options['target_language'] ?? 'en');
    }

    public function renderTranslationStatusColumn(string $column, int $postId): void
    {
        if ($column !== 'samsam80_ta_status' || !current_user_can('manage_options')) {
            return;
        }

        $post = get_post($postId);
        $target = $this->statusLanguage();
        if (!$post || !current_user_can('edit_post', $postId)) {
            return;
        }

        $status = $this->translationStatus($post, $target);
        if ($status !== '') {
            echo esc_html($this->translationStatusLabels()[$status] . ' · ' . strtoupper($target));
            if ($status === 'stale') {
                $targetId = (int) apply_filters('wpml_object_id', $postId, $post->post_type, false, $target); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
                if (current_user_can('edit_post', $targetId)) {
                    $url = add_query_arg(['page' => 'samsam80-ta-translator', 'sta_refresh_source' => $postId, 'sta_refresh_target' => $targetId], admin_url('admin.php'));
                    printf('<br><a href="%s">%s</a>', esc_url($url), esc_html__('Review translation update', 'samsam80-translation-assistant'));
                }
            }
        }
    }

    private function translationStatus(WP_Post $post, string $target): string
    {
        $targetId = (int) apply_filters('wpml_object_id', $post->ID, $post->post_type, false, $target); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
        if ($targetId === $post->ID) {
            return '';
        }

        $translated = $targetId ? get_post($targetId) : null;
        if (!$translated || $translated->post_status === 'trash') {
            if (!isset($this->failedTranslationIds[$target])) {
                $history = new SAMSAM80_TA_History();
                $this->failedTranslationIds[$target] = array_fill_keys($history->getFailedSourceIds($target), true);
            }

            return isset($this->failedTranslationIds[$target][$post->ID]) ? 'failed' : 'missing';
        }

        $fingerprint = get_post_meta($targetId, '_samsam80_ta_source_fingerprint', true);
        return $fingerprint && $fingerprint !== SAMSAM80_TA_Translator::sourceFingerprint($post) ? 'stale' : 'translated';
    }

    public function addTranslationRowAction(array $actions, WP_Post $post): array
    {
        if (
            current_user_can('manage_options')
            && current_user_can('edit_post', $post->ID)
            && !in_array($post->post_status, ['trash', 'auto-draft'], true)
            && $this->isTranslatedPostType($post->post_type)
        ) {
            $actions['samsam80_ta_translate'] = sprintf(
                '<a href="%s">%s</a>',
                esc_url($this->translationSelectionUrl([$post->ID])),
                esc_html__('Translate with SmartTranslate AI', 'samsam80-translation-assistant')
            );
        }

        return $actions;
    }

    public function addTranslationBulkAction(array $actions): array
    {
        $screen = get_current_screen();
        if (
            current_user_can('manage_options')
            && $screen
            && $this->isTranslatedPostType($screen->post_type)
        ) {
            $actions['samsam80_ta_translate'] = __('Translate with SmartTranslate AI', 'samsam80-translation-assistant');
        }

        return $actions;
    }

    public function handleTranslationBulkAction(string $redirect, string $action, array $postIds): string
    {
        if ($action !== 'samsam80_ta_translate' || !current_user_can('manage_options')) {
            return $redirect;
        }

        $editable = array_filter(array_map('absint', $postIds), static function (int $postId): bool {
            return current_user_can('edit_post', $postId);
        });

        return $editable ? $this->translationSelectionUrl($editable) : $redirect;
    }

    private function isTranslatedPostType(string $postType): bool
    {
        return $postType !== '' && (bool) apply_filters('wpml_is_translated_post_type', false, $postType); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
    }

    private function translationSelectionUrl(array $postIds): string
    {
        return add_query_arg(
            ['page' => 'samsam80-ta-translator', 'sta_post_ids' => implode(',', $postIds)],
            admin_url('admin.php')
        );
    }

    public function enqueueScripts(string $hookSuffix = ''): void
    {
        /*
         * Read-only WordPress admin routing parameter. No state is changed,
         * therefore a nonce is not applicable here.
         */
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page'])
            ? sanitize_key(wp_unslash($_GET['page']))
            : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $cssDirectory = SAMSAM80_TA_PLUGIN_PATH . 'admin/assets/css/';
        $cssUrl = SAMSAM80_TA_PLUGIN_URL . 'admin/assets/css/';

        /*
         * The WordPress sidebar menu exists on every admin page.
         * Load common.css globally so the custom Translation Assistant menu
         * icon is always constrained to 20x20, including Posts, Media,
         * Pages, etc.
         */
        $commonStylePath = $cssDirectory . 'common.css';

        wp_enqueue_style(
            'samsam80-ta-common',
            $cssUrl . 'common.css',
            [],
            file_exists($commonStylePath)
                ? (string) filemtime($commonStylePath)
                : SAMSAM80_TA_VERSION
        );

        $pluginPages = [
            'samsam80-ta-dashboard',
            'samsam80-ta-translator',
            'samsam80-ta-history',
            'samsam80-ta-diagnostics',
            'samsam80-ta-faq',
        ];

        if (!in_array($page, $pluginPages, true)) {
            return;
        }

        $pageStyles = [
            'samsam80-ta-dashboard'   => 'dashboard.css',
            'samsam80-ta-translator'  => 'translation.css',
                'samsam80-ta-history'     => 'history.css',
            'samsam80-ta-diagnostics' => 'diagnostics.css',
            'samsam80-ta-faq'         => 'faq.css',
        ];

        $componentStyles = [
            'page-header' => 'components/page-header.css',
            'buttons'     => 'components/buttons.css',
            'cards'       => 'components/cards.css',
            'forms'       => 'components/forms.css',
            'badges'      => 'components/badges.css',
            'stats'       => 'components/stats.css',
            'tables'      => 'components/tables.css',
            'animations'  => 'components/animations.css',
        ];

        $styleDependencies = ['samsam80-ta-common'];

        foreach ($componentStyles as $componentKey => $componentFile) {
            $componentPath = $cssDirectory . $componentFile;
            $componentHandle = 'samsam80-ta-' . $componentKey;

            wp_enqueue_style(
                $componentHandle,
                $cssUrl . $componentFile,
                $styleDependencies,
                file_exists($componentPath)
                    ? (string) filemtime($componentPath)
                    : SAMSAM80_TA_VERSION
            );

            $styleDependencies = [$componentHandle];
        }

        $pageStyle = $pageStyles[$page] ?? '';

        if ($pageStyle !== '') {
            $pageStylePath = $cssDirectory . $pageStyle;

            wp_enqueue_style(
                'samsam80-ta-' . sanitize_key($page),
                $cssUrl . $pageStyle,
                $styleDependencies,
                file_exists($pageStylePath)
                    ? (string) filemtime($pageStylePath)
                    : SAMSAM80_TA_VERSION
            );
        }

        $scriptPath = SAMSAM80_TA_PLUGIN_PATH . 'assets/admin.js';

        wp_enqueue_script(
            'samsam80-ta-admin',
            SAMSAM80_TA_PLUGIN_URL . 'assets/admin.js',
            ['jquery'],
            file_exists($scriptPath)
                ? (string) filemtime($scriptPath)
                : SAMSAM80_TA_VERSION,
            true
        );

        wp_localize_script(
            'samsam80-ta-admin',
            'samsam80Ta',
            [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('samsam80_ta_ajax'),
                'i18n'    => [
                    'testingConnection' => __('Test en cours…', 'samsam80-translation-assistant'),
                    'connectionError'   => __('Erreur lors du test de connexion :', 'samsam80-translation-assistant'),
                    'ajaxError'         => __('Une erreur AJAX est survenue.', 'samsam80-translation-assistant'),
                    'previewError' => __('No eligible content to translate.', 'samsam80-translation-assistant'),
                    'estimateConfirm' => __('Estimated OpenAI usage and cost in USD. Actual usage may differ. Start these translations?', 'samsam80-translation-assistant'),
                    'estimateInput' => __('Input tokens', 'samsam80-translation-assistant'),
                    'estimateOutput' => __('Output tokens', 'samsam80-translation-assistant'),
                    'addingToQueue'     => __('Ajout des articles à la file de traduction…', 'samsam80-translation-assistant'),
                    'queueError'        => __('Erreur lors de l’ajout à la file :', 'samsam80-translation-assistant'),
                    'statusError'       => __('Impossible de récupérer l’état des traductions.', 'samsam80-translation-assistant'),
                    /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value, 4: dynamic value. */
                    'progress'          => __('Translation in progress: %1$d of %2$d posts translated. Remaining: %3$d. Failed: %4$d.', 'samsam80-translation-assistant'),
                    /* translators: 1: number translated, 2: total posts, 3: number failed. */
                    'completed'         => __('Translation complete: %1$d of %2$d posts translated. Failed: %3$d.', 'samsam80-translation-assistant'),
                ],
            ]
        );

        /*
         * Dashboard live refresh.
         * Loaded only on Translation Assistant Dashboard.
         */
        if ($page === 'samsam80-ta-dashboard') {
            $dashboardScriptPath = SAMSAM80_TA_PLUGIN_PATH
                . 'admin/assets/js/dashboard.js';

            wp_enqueue_script(
                'samsam80-ta-dashboard',
                SAMSAM80_TA_PLUGIN_URL
                    . 'admin/assets/js/dashboard.js',
                [],
                file_exists($dashboardScriptPath)
                    ? (string) filemtime($dashboardScriptPath)
                    : SAMSAM80_TA_VERSION,
                true
            );
        }
    }

    public function ajaxTestConnection()
    {

        check_ajax_referer('samsam80_ta_ajax', 'nonce');

        $openai = new SAMSAM80_TA_OpenAI();

        $result = $openai->testConnection();

        if (is_wp_error($result)) {

            wp_send_json_error([
                'message' => $result->get_error_message()
            ]);

        }

        wp_send_json_success([
            'message' => __('Connexion réussie.', 'samsam80-translation-assistant')
        ]);
    }

    /**
     * Enregistrement des réglages
     */
    public function registerSettings(): void
    {
        register_setting(
            'samsam80_ta_settings',
            'samsam80_ta_settings',
            [
                'sanitize_callback' => [
                    $this,
                    'sanitizeSettings',
                ],
            ]
        );
    }

    /**
     * Menu d'administration
     */
    public function menu(): void
    {
        $dashboard = new SAMSAM80_TA_Dashboard();
        $history = new SAMSAM80_TA_History_Admin();
        $diagnostics = new SAMSAM80_TA_Diagnostics_Admin();

        add_menu_page(
            __('Translation Assistant', 'samsam80-translation-assistant'),
            __('Translation Assistant', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-dashboard',
            [$dashboard, 'render'],
            defined('SAMSAM80_TA_IMAGES_URL')
                ? SAMSAM80_TA_IMAGES_URL . 'favicon.png'
                : 'dashicons-translation',
            60
        );

        add_submenu_page(
            'samsam80-ta-dashboard',
            __('Dashboard', 'samsam80-translation-assistant'),
            __('Dashboard', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-dashboard',
            [$dashboard, 'render']
        );

        add_submenu_page(
            'samsam80-ta-dashboard',
            __('Translation', 'samsam80-translation-assistant'),
            __('Translation', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-translator',
            [$this, 'settingsPage']
        );

        add_submenu_page(
            'samsam80-ta-dashboard',
            __('Translation history', 'samsam80-translation-assistant'),
            __('History', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-history',
            [$history, 'renderPage']
        );

        add_submenu_page(
            'samsam80-ta-dashboard',
            __('Plugin diagnostics', 'samsam80-translation-assistant'),
            __('Diagnostics', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-diagnostics',
            [$diagnostics, 'renderPage']
        );

        add_submenu_page(
            'samsam80-ta-dashboard',
            __('Frequently asked questions', 'samsam80-translation-assistant'),
            __('FAQ', 'samsam80-translation-assistant'),
            'manage_options',
            'samsam80-ta-faq',
            [$this, 'faqPage']
        );
    }

    /**
     * Affiche la page des réglages
     */
    public function faqPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You do not have permission to access this page.', 'samsam80-translation-assistant')
            );
        }

        require SAMSAM80_TA_PLUGIN_PATH . 'admin/views/faq.php';
    }

    public function settingsPage()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only review of the proposed update.
        if (isset($_GET['sta_refresh_source'], $_GET['sta_refresh_target'])) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            $this->renderRefreshReview(absint(wp_unslash($_GET['sta_refresh_source'])), absint(wp_unslash($_GET['sta_refresh_target'])));
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            return;
        }

        $selectedPostIds = [];
        $selectedTargetLanguage = '';
        // Read-only prefill. The existing AJAX request requires its own nonce.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['sta_post_ids']) && is_string($_GET['sta_post_ids'])) {
            $selectedPostIds = array_filter(array_map(
                'absint',
                explode(',', sanitize_text_field(wp_unslash($_GET['sta_post_ids'])))
            ));
        }
        if ($selectedPostIds && isset($_GET['sta_target']) && is_string($_GET['sta_target'])) {
            $selectedTargetLanguage = sanitize_key(wp_unslash($_GET['sta_target']));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        require SAMSAM80_TA_PLUGIN_PATH . 'admin/views/settings.php';
    }

    /**
     * Test de connexion à OpenAI
     */
    public function testConnection()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Accès refusé', 'samsam80-translation-assistant'));
        }

        check_admin_referer('samsam80_ta_test_connection');

        $openai = new SAMSAM80_TA_OpenAI();

        $result = $openai->testConnection();

        if (is_wp_error($result)) {

            $redirect = add_query_arg(
                [
                    'page'       => 'samsam80-ta-translator',
                    'samsam80_ta_status' => 'error',
                    'message'    => urlencode($result->get_error_message())
                ],
                admin_url('admin.php')
            );

        } else {

            $redirect = add_query_arg(
                [
                    'page'       => 'samsam80-ta-translator',
                    'samsam80_ta_status' => 'success'
                ],
                admin_url('admin.php')
            );
        }

        wp_safe_redirect($redirect);
        exit;
    }

    public function debugPosts()
    {
        $posts = new SAMSAM80_TA_Posts();

        $list = $posts->getUntranslatedPosts(
            'post',
            'fr',
            'en',
            20
        );

        echo "<pre>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static HTML.

        foreach ($list as $post) {

            echo esc_html((string) $post->ID) . " - " . esc_html($post->post_title) . PHP_EOL;

        }

        echo "</pre>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static HTML.

        exit;
    }

    private function renderRefreshReview(int $sourceId, int $targetId): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'samsam80-translation-assistant'));
        }

        try {
            [$source, $sourceLanguage, $targetLanguage, $snapshot] = (new SAMSAM80_TA_Translator())->getRefreshContext($sourceId, $targetId);
        } catch (RuntimeException $error) {
            wp_die(esc_html($error->getMessage()), '', ['back_link' => true]);
        }

        $settings = get_option('samsam80_ta_settings', []);
        $model = $settings['model'] ?? 'gpt-5-mini';
        $builderData = (string) get_post_meta($sourceId, '_elementor_data', true);
        $tokens = (int) ceil(strlen($source->post_title . $source->post_excerpt . $source->post_content . $builderData) / 3);
        $inputTokens = $tokens + 600;
        $outputTokens = $tokens + 300;
        $cost = SAMSAM80_TA_OpenAI::estimateCost($model, $inputTokens, 0, $outputTokens);

        require SAMSAM80_TA_PLUGIN_PATH . 'admin/views/refresh-translation.php';
    }

    public function refreshTranslation(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'samsam80-translation-assistant'));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- These values scope the nonce checked immediately below.
        $sourceId = isset($_POST['source_id']) ? absint(wp_unslash($_POST['source_id'])) : 0;
        $targetId = isset($_POST['target_id']) ? absint(wp_unslash($_POST['target_id'])) : 0;
        $snapshot = isset($_POST['snapshot']) && is_string($_POST['snapshot']) ? sanitize_text_field(wp_unslash($_POST['snapshot'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        check_admin_referer('samsam80_ta_refresh_' . $sourceId . '_' . $targetId . '_' . $snapshot);

        try {
            (new SAMSAM80_TA_Translator())->refreshTranslation($sourceId, $targetId, $snapshot);
        } catch (RuntimeException $error) {
            wp_die(esc_html($error->getMessage()), '', ['back_link' => true]);
        }

        wp_safe_redirect(get_edit_post_link($targetId, 'raw') ?: admin_url('edit.php'));
        exit;
    }

    public function ajaxTestTranslation(): void
    {
        try {
            check_ajax_referer('samsam80_ta_ajax', 'nonce');

            if (!current_user_can('manage_options')) {
                wp_send_json_error(
                    [
                        'message' => esc_html__('Vous n’avez pas les droits nécessaires.', 'samsam80-translation-assistant'),
                    ],
                    403
                );
            }

            /*
            * Récupération des réglages généraux.
            */
            $options = get_option('samsam80_ta_settings', []);

            if (!is_array($options)) {
                $options = [];
            }

            $sourceLanguage = isset($_POST['source_language'])
                ? sanitize_key(wp_unslash($_POST['source_language']))
                : sanitize_key(
                    $options['source_language'] ?? 'fr'
                );

            $targetLanguage = isset($_POST['target_language'])
                ? sanitize_key(wp_unslash($_POST['target_language']))
                : sanitize_key(
                    $options['target_language'] ?? 'en'
                );

            $translationStatus = isset($_POST['translation_status'])
                ? sanitize_key(wp_unslash($_POST['translation_status']))
                : sanitize_key(
                    $options['translation_status'] ?? 'draft'
                );

            /*
             * Le mode de sélection et les IDs sont des paramètres
             * d'exécution. S'ils sont envoyés par le bouton
             * "Start translations", on utilise immédiatement les
             * valeurs actuellement affichées dans le formulaire,
             * sans obliger l'utilisateur à enregistrer les réglages.
             *
             * En l'absence de valeurs AJAX, on conserve le comportement
             * historique et on utilise les réglages enregistrés.
             */
            $selectionMode = isset($_POST['selection_mode'])
                ? sanitize_key(wp_unslash($_POST['selection_mode']))
                : sanitize_key(
                    $options['selection_mode'] ?? 'automatic'
                );

            $limit = isset($_POST['limit'])
                ? absint(wp_unslash($_POST['limit']))
                : (int) ($options['limit'] ?? 1);

            $limit = max(
                1,
                min(
                    100,
                    $limit
                )
            );

            /*
            * Validation des langues.
            */
            if (
                $sourceLanguage === ''
                || $targetLanguage === ''
            ) {
                wp_send_json_error([
                    'message' => __('La langue source ou la langue cible est invalide.', 'samsam80-translation-assistant'),
                ]);
            }

            if ($sourceLanguage === $targetLanguage) {
                wp_send_json_error([
                    'message' => __('La langue source et la langue cible doivent être différentes.', 'samsam80-translation-assistant'),
                ]);
            }

            /*
            * Validation du statut de publication.
            */
            $allowedTranslationStatuses = [
                'draft',
                'publish',
                'inherit',
            ];

            if (
                !in_array(
                    $translationStatus,
                    $allowedTranslationStatuses,
                    true
                )
            ) {
                $translationStatus = 'draft';
            }

            /*
            * Validation du mode de sélection.
            */
            if (
                !in_array(
                    $selectionMode,
                    ['automatic', 'ids'],
                    true
                )
            ) {
                $selectionMode = 'automatic';
            }

            $postsService = new SAMSAM80_TA_Posts();
            $postIds = [];
            $ignoredPostIds = [];
            $invalidPostIds = [];
            $wrongLanguagePostIds = [];
            $alreadyTranslatedPostIds = [];

            /*
            * Mode 1 : sélection manuelle par liste d’IDs.
            */
            if ($selectionMode === 'ids') {
                $rawPostIds = isset($_POST['post_ids'])
                    ? sanitize_textarea_field(
                        wp_unslash($_POST['post_ids'])
                    )
                    : (string) (
                        $options['post_ids'] ?? ''
                    );

                /*
                * Accepte notamment :
                *
                * 125, 348, 912
                * 125 348 912
                * 125;348;912
                * un ID par ligne
                */
                $parts = preg_split(
                    '/[\s,;]+/',
                    $rawPostIds,
                    -1,
                    PREG_SPLIT_NO_EMPTY
                );

                if (!is_array($parts)) {
                    $parts = [];
                }

                $requestedPostIds = array_values(
                    array_unique(
                        array_filter(
                            array_map(
                                'absint',
                                $parts
                            )
                        )
                    )
                );

                if (empty($requestedPostIds)) {
                    wp_send_json_error([
                        'message' => __('Aucun ID d’article valide n’a été saisi.', 'samsam80-translation-assistant'),
                    ]);
                }

                foreach ($requestedPostIds as $postId) {
                    $post = get_post($postId);

                    /*
                    * L’ID doit correspondre à un contenu traduisible dans WPML.
                    */
                    if (
                        !$post
                        || !current_user_can('edit_post', $postId)
                        || !apply_filters(
                            'wpml_is_translated_post_type', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
                            in_array($post->post_type, ['post', 'page'], true),
                            $post->post_type
                        )
                        || in_array(
                            $post->post_status,
                            ['trash', 'auto-draft'],
                            true
                        )
                    ) {
                        $ignoredPostIds[] = $postId;
                        $invalidPostIds[] = $postId;
                        continue;
                    }

                    /*
                    * Vérifier que l’article appartient bien
                    * à la langue source choisie.
                    */
                    $postLanguage = apply_filters(
                        'wpml_element_language_code', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
                        null,
                        [
                            'element_id'   => $postId,
                            'element_type' => (string) get_post_type($postId),
                        ]
                    );

                    if (
                        is_string($postLanguage)
                        && $postLanguage !== ''
                        && $postLanguage !== $sourceLanguage
                    ) {
                        $ignoredPostIds[] = $postId;
                        $wrongLanguagePostIds[] = $postId;
                        continue;
                    }

                    /*
                    * Si WPML Translation Management travaille déjà sur cette
                    * même traduction, on bloque AVANT tout appel à OpenAI.
                    *
                    * Ce contrôle doit passer avant hasTranslation() : WPML
                    * peut déjà avoir créé l'entrée de langue cible pendant
                    * qu'un job est encore "En cours".
                    */
                    if (
                        $postsService->hasWpmlTranslationInProgress(
                            $postId,
                            $targetLanguage
                        )
                    ) {
                        $languageName = $postsService->getLanguageName(
                            $targetLanguage
                        );

                        wp_send_json_error([
                            'message' => sprintf(
                                /* translators: %s: dynamic value. */
                                __(
                                    'Une traduction vers %s est déjà en cours dans WPML pour cet article. Annulez cette traduction dans WPML avant de la lancer avec Translation Assistant.',
                                    'samsam80-translation-assistant'
                                ),
                                $languageName
                            ),
                            'wpml_translation_in_progress' => true,
                            'post_id' => $postId,
                        ]);
                    }

                    /*
                    * Ne pas créer une nouvelle traduction
                    * si elle existe déjà dans la langue cible.
                    */
                    if (
                        $postsService->hasTranslation(
                            $postId,
                            $targetLanguage
                        )
                    ) {
                        $ignoredPostIds[] = $postId;
                        $alreadyTranslatedPostIds[] = $postId;
                        continue;
                    }

                    $postIds[] = $postId;
                }

                if (empty($postIds)) {
                    $languageName = $postsService->getLanguageName(
                        $targetLanguage
                    );

                    if (
                        !empty($alreadyTranslatedPostIds)
                        && empty($invalidPostIds)
                        && empty($wrongLanguagePostIds)
                    ) {
                        $message = sprintf(
                            /* translators: %s: dynamic value. */
                            __(
                                'Cet article possède déjà une traduction en %s dans WPML. Supprimez-la dans WPML si vous souhaitez la recréer avec Translation Assistant.',
                                'samsam80-translation-assistant'
                            ),
                            $languageName
                        );
                    } elseif (
                        !empty($wrongLanguagePostIds)
                        && empty($invalidPostIds)
                        && empty($alreadyTranslatedPostIds)
                    ) {
                        $sourceLanguageName = $postsService->getLanguageName(
                            $sourceLanguage
                        );

                        $message = sprintf(
                            /* translators: %s: dynamic value. */
                            __(
                                'Cet article n’appartient pas à la langue source %s.',
                                'samsam80-translation-assistant'
                            ),
                            $sourceLanguageName
                        );
                    } elseif (
                        !empty($invalidPostIds)
                        && empty($wrongLanguagePostIds)
                        && empty($alreadyTranslatedPostIds)
                    ) {
                        $message = __(
                            'L’article indiqué est introuvable ou son identifiant est invalide.',
                            'samsam80-translation-assistant'
                        );
                    } else {
                        $message = __(
                            'Aucun des articles saisis ne peut être traduit. Vérifiez les identifiants, la langue source et les traductions déjà existantes dans WPML.',
                            'samsam80-translation-assistant'
                        );
                    }

                    wp_send_json_error([
                        'message' => $message,
                        'ignored_post_ids' => $ignoredPostIds,
                    ]);
                }
            } else {
                /*
                * Mode 2 : recherche automatique des prochains
                * articles sans traduction.
                */
                $posts = $postsService->getUntranslatedPosts(
                    'post',
                    $sourceLanguage,
                    $targetLanguage,
                    $limit
                );

                if (empty($posts)) {
                    wp_send_json_error([
                        'message' => __('Aucun article à traduire n’a été trouvé.', 'samsam80-translation-assistant'),
                    ]);
                }

                $postIds = array_map(
                    static function ($post): int {
                        return (int) $post->ID;
                    },
                    $posts
                );
            }

            /*
            * Sécurité supplémentaire :
            * suppression des doublons et limitation.
            */
            $postIds = array_filter($postIds, static function (int $postId): bool {
                return current_user_can('edit_post', $postId);
            });

            $postIds = array_values(
                array_unique(
                    array_filter(
                        array_map(
                            'absint',
                            $postIds
                        )
                    )
                )
            );

            if ($selectionMode === 'automatic') {
                $postIds = array_slice(
                    $postIds,
                    0,
                    $limit
                );
            } else {
                $postIds = array_slice(
                    $postIds,
                    0,
                    100
                );
            }

            if (empty($postIds)) {
                wp_send_json_error([
                    'message' => __('Aucun article valide n’a été sélectionné.', 'samsam80-translation-assistant'),
                ]);
            }

            if (isset($_POST['preview']) && '1' === $_POST['preview']) {
                $inputTokens = 0;
                $outputTokens = 0;
                foreach ($postIds as $postId) {
                    $post = get_post($postId);
                    if (!$post || !current_user_can('edit_post', $postId)) {
                        continue;
                    }
                    $builderData = get_post_meta($postId, '_elementor_data', true);
                    $bytes = strlen($post->post_title . $post->post_excerpt . $post->post_content);
                    if (is_string($builderData)) {
                        $bytes += strlen($builderData);
                    }
                    $contentTokens = (int) ceil($bytes / 3);
                    $inputTokens += $contentTokens + 600;
                    $outputTokens += $contentTokens + 300;
                }

                $model = $options['model'] ?? 'gpt-5-mini';
                wp_send_json_success([
                    'post_ids' => $postIds,
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                    'estimated_cost' => SAMSAM80_TA_OpenAI::estimateCost($model, $inputTokens, 0, $outputTokens),
                    'model' => $model,
                ]);
            }

            /*
            * Ajout des articles à la file.
            *
            * Aucun automation_id n’est transmis :
            * cette exécution est donc considérée comme manuelle.
            */
            $cron = new SAMSAM80_TA_Cron();

            $added = $cron->enqueue(
                $postIds,
                $sourceLanguage,
                $targetLanguage,
                $translationStatus
            );

            if ($added <= 0) {
                wp_send_json_error([
                    'message' =>
                        __('Aucun article n’a été ajouté. ', 'samsam80-translation-assistant')
                        . __('Ils sont peut-être déjà présents dans la file.', 'samsam80-translation-assistant'),
                    'post_ids' => $postIds,
                ]);
            }

            /*
            * Les IDs réellement concernés sont limités
            * au nombre ajouté à la file.
            */
            $queuedPostIds = array_slice(
                $postIds,
                0,
                $added
            );

            $message = sprintf(
                /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value. */
                __('%1$d article(s) ajouté(s) à la file (%2$s). IDs : #%3$s', 'samsam80-translation-assistant'),
                $added,
                $selectionMode === 'ids'
                    ? __('sélection manuelle', 'samsam80-translation-assistant')
                    : __('sélection automatique', 'samsam80-translation-assistant'),
                implode(', #', $queuedPostIds)
            );

            if (!empty($ignoredPostIds)) {
                $message .= sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value. */
                    __(' %1$d ID(s) ignoré(s) : #%2$s.', 'samsam80-translation-assistant'),
                    count($ignoredPostIds),
                    implode(', #', $ignoredPostIds)
                );
            }

            wp_send_json_success([
                'message'          => $message,
                'post_ids'         => $queuedPostIds,
                'ignored_post_ids' => $ignoredPostIds,
                'selection_mode'   => $selectionMode,
                'source_language'  => $sourceLanguage,
                'target_language'  => $targetLanguage,
            ]);

        } catch (Throwable $exception) {

            wp_send_json_error(
                [
                    'message' => $exception->getMessage(),
                ],
                500
            );
        }
    }

    public function ajaxTranslationStatus(): void
    {
        check_ajax_referer('samsam80_ta_ajax', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(
                [
                    'message' => esc_html__('Vous n’avez pas les droits nécessaires.', 'samsam80-translation-assistant'),
                ],
                403
            );
        }

        $status = get_option(
            'samsam80_ta_translation_status',
            [
                'status'    => 'idle',
                'total'     => 0,
                'completed' => 0,
                'failed'    => 0,
                'message'   => '',
            ]
        );

        wp_send_json_success([
            'status'    => sanitize_key($status['status'] ?? 'idle'),
            'total'     => (int) ($status['total'] ?? 0),
            'completed' => (int) ($status['completed'] ?? 0),
            'failed'    => (int) ($status['failed'] ?? 0),
            'message'   => sanitize_text_field(
                $status['message'] ?? ''
            ),
        ]);
    }

    public function sanitizeSettings(array $settings): array
    {
        $sourceLanguage = sanitize_key(
            $settings['source_language'] ?? 'fr'
        );

        $targetLanguage = sanitize_key(
            $settings['target_language'] ?? 'en'
        );

        if ($sourceLanguage === $targetLanguage) {
            add_settings_error(
                'samsam80_ta_settings',
                'samsam80_ta_same_language',
                __('La langue source et la langue cible doivent être différentes.', 'samsam80-translation-assistant'),
                'error'
            );

            $targetLanguage = 'en';
        }

        $translationStatus = sanitize_key(
            $settings['translation_status'] ?? 'draft'
        );

        $allowedTranslationStatuses = [
            'draft',
            'publish',
            'inherit',
        ];

        if (
            !in_array(
                $translationStatus,
                $allowedTranslationStatuses,
                true
            )
        ) {
            $translationStatus = 'draft';
        }

        $selectionMode = sanitize_key(
            $settings['selection_mode'] ?? 'automatic'
        );

        if (!in_array($selectionMode, ['automatic', 'ids'], true)) {
            $selectionMode = 'automatic';
        }

        $postIdsRaw = sanitize_textarea_field(
            $settings['post_ids'] ?? ''
        );

        $limit = max(
            1,
            min(
                100,
                (int) ($settings['limit'] ?? 1)
            )
        );

        return [
            'api_key' => sanitize_text_field(
                $settings['api_key'] ?? ''
            ),

            'model' => sanitize_key(
                $settings['model'] ?? 'gpt-5-mini'
            ),

            'source_language' => $sourceLanguage,

            'target_language' => $targetLanguage,

            'translation_status' => $translationStatus,

            'selection_mode' => $selectionMode,

            'post_ids'       => $postIdsRaw,

            'limit' => $limit,
        ];
    }
}