<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Admin
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'registerSettings']);

        add_action(
            'admin_post_samsam80_ta_test_connection',
            [$this, 'testConnection']
        );
        add_action('wp_ajax_samsam80_ta_test_connection', [$this, 'ajaxTestConnection']);
        add_action('wp_ajax_samsam80_ta_test_translation', [$this, 'ajaxTestTranslation']);

        add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);

        add_action('wp_ajax_samsam80_ta_translation_status', [$this, 'ajaxTranslationStatus']);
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
                    'addingToQueue'     => __('Ajout des articles à la file de traduction…', 'samsam80-translation-assistant'),
                    'queueError'        => __('Erreur lors de l’ajout à la file :', 'samsam80-translation-assistant'),
                    'statusError'       => __('Impossible de récupérer l’état des traductions.', 'samsam80-translation-assistant'),
                    /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value, 4: dynamic value. */
                    'progress'          => __('Traduction en cours : %1$d article(s) traduit(s) sur %2$d. Article(s) restant(s) : %3$d. Échec(s) : %4$d.', 'samsam80-translation-assistant'),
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
                    * L’ID doit correspondre à un article WordPress.
                    */
                    if (
                        !$post
                        || $post->post_type !== 'post'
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
                        'wpml_element_language_code',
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