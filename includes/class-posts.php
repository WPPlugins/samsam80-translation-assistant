<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Posts
{
    /*
     * Some WPML state checks require direct reads of WPML's translation
     * tables. These reads must reflect the current translation/job state,
     * so object caching is intentionally not used here.
     */
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching

    /**
     * Retourne les articles de la langue source
     * qui ne possèdent pas encore de traduction
     * dans la langue cible.
     */
    public function getUntranslatedPosts(
        string $postType = 'post',
        string $sourceLanguage = 'fr',
        string $targetLanguage = 'en',
        int $limit = 20
    ): array {
        global $wpdb;

        $sourceLanguage = sanitize_key($sourceLanguage);
        $targetLanguage = sanitize_key($targetLanguage);
        $postType = sanitize_key($postType);
        $limit = max(1, min(100, $limit));

        if (
            $postType === ''
            || $sourceLanguage === ''
            || $targetLanguage === ''
            || $sourceLanguage === $targetLanguage
        ) {
            return [];
        }

        $elementType = 'post_' . $postType;
        $translationsTable = $wpdb->prefix . 'icl_translations';

        /*
         * LEFT JOIN plutôt que NOT EXISTS :
         * on recherche les articles réellement enregistrés dans la langue
         * source et on garde uniquement ceux qui n'ont aucune ligne WPML
         * correspondante dans la langue cible pour le même type d'élément.
         *
         * Le test sur t2.element_type est important : il évite qu'une autre
         * entrée WPML appartenant à un autre type soit considérée à tort
         * comme la traduction de l'article.
         */
        $posts = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT DISTINCT p.*
                FROM %i p
                INNER JOIN %i t
                    ON t.element_id = p.ID
                    AND t.element_type = %s
                    AND t.language_code = %s
                LEFT JOIN %i t2
                    ON t2.trid = t.trid
                    AND t2.element_type = t.element_type
                    AND t2.language_code = %s
                WHERE
                    p.post_type = %s
                    AND p.post_status = 'publish'
                    AND t2.element_id IS NULL
                ORDER BY p.post_date DESC
                LIMIT %d
                ",
                $wpdb->posts,
                $translationsTable,
                $elementType,
                $sourceLanguage,
                $translationsTable,
                $targetLanguage,
                $postType,
                $limit
            )
        );

        return is_array($posts) ? $posts : [];
    }

    /**
     * Vérifie si une traduction existe
     */
    public function hasTranslation(
        int $postId,
        string $targetLanguage
    ): bool {
        global $wpdb;

        $postId = absint($postId);
        $targetLanguage = sanitize_key($targetLanguage);

        if ($postId <= 0 || $targetLanguage === '') {
            return false;
        }

        $postType = get_post_type($postId);

        if (!$postType) {
            return false;
        }

        $elementType = 'post_' . $postType;
        $translationsTable = $wpdb->prefix . 'icl_translations';

        /*
         * On interroge directement les données WPML.
         * Cela évite de dépendre du format retourné par
         * wpml_get_element_translations, qui peut varier selon le contexte
         * d'exécution ou la version de WPML.
         */
        $trid = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT trid
                FROM %i
                WHERE element_id = %d
                  AND element_type = %s
                LIMIT 1
                ",
                $translationsTable,
                $postId,
                $elementType
            )
        );

        if (!$trid) {
            return false;
        }

        $translatedPostId = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT element_id
                FROM %i
                WHERE trid = %d
                  AND element_type = %s
                  AND language_code = %s
                  AND element_id <> %d
                LIMIT 1
                ",
                $translationsTable,
                (int) $trid,
                $elementType,
                $targetLanguage,
                $postId
            )
        );

        if (!$translatedPostId) {
            return false;
        }

        /*
         * Une vieille ligne orpheline dans icl_translations ne doit pas
         * empêcher une nouvelle traduction.
         */
        return get_post((int) $translatedPostId) instanceof WP_Post;
    }

    /**
     * Indique si WPML Translation Management possède déjà un travail
     * "En cours" pour cet article dans la langue cible.
     *
     * WPML ne fournit pas actuellement de hook public documenté pour cette
     * information. L'accès à sa table interne est donc volontairement isolé
     * dans cette seule méthode et reste strictement en lecture seule.
     */
    public function hasWpmlTranslationInProgress(
        int $postId,
        string $targetLanguage
    ): bool {
        global $wpdb;

        $postId = absint($postId);
        $targetLanguage = sanitize_key($targetLanguage);

        if ($postId <= 0 || $targetLanguage === '') {
            return false;
        }

        $postType = get_post_type($postId);

        if (!$postType) {
            return false;
        }

        $translationsTable = $wpdb->prefix . 'icl_translations';
        $statusTable = $wpdb->prefix . 'icl_translation_status';

        /*
         * Translation Management n'est pas forcément installé/actif.
         * Dans ce cas Translation Assistant continue normalement.
         */
        $statusTableExists = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $statusTable
            )
        );

        if ($statusTableExists !== $statusTable) {
            return false;
        }

        $elementType = 'post_' . $postType;

        /*
         * WPML associe icl_translation_status.translation_id à
         * icl_translations.translation_id.
         *
         * Le statut 2 correspond à ICL_TM_IN_PROGRESS.
         * On ne modifie aucune donnée WPML : ce contrôle est en lecture seule.
         */
        $inProgress = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT 1
                FROM %i source_t
                INNER JOIN %i target_t
                    ON target_t.trid = source_t.trid
                    AND target_t.element_type = source_t.element_type
                    AND target_t.language_code = %s
                INNER JOIN %i translation_status
                    ON translation_status.translation_id = target_t.translation_id
                WHERE source_t.element_id = %d
                  AND source_t.element_type = %s
                  AND translation_status.status = 2
                LIMIT 1
                ",
                $translationsTable,
                $translationsTable,
                $targetLanguage,
                $statusTable,
                $postId,
                $elementType
            )
        );

        return (bool) $inProgress;
    }

    /**
     * Retourne le nom lisible d'une langue WPML.
     */
    public function getLanguageName(string $languageCode): string
    {
        $languageCode = sanitize_key($languageCode);

        foreach ($this->getActiveLanguages() as $language) {
            if (
                isset($language['code'])
                && sanitize_key((string) $language['code']) === $languageCode
            ) {
                $name = $language['translated_name']
                    ?? $language['native_name']
                    ?? $language['english_name']
                    ?? '';

                if (is_string($name) && $name !== '') {
                    return $name;
                }
            }
        }

        return strtoupper($languageCode);
    }

    /**
     * Retourne le TRID WPML
     */
    public function getTrid(int $postId): int
    {
        global $wpdb;

        $postType = get_post_type($postId);

        if (!$postType) {
            throw new RuntimeException(
                /* translators: %d: dynamic value. */
                sprintf(esc_html__('L’article #%d est introuvable.', 'samsam80-translation-assistant'), esc_html((string) $postId))
            );
        }

        $elementType = 'post_' . $postType;

        $trid = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT trid
                FROM {$wpdb->prefix}icl_translations
                WHERE element_id = %d
                AND element_type = %s
                LIMIT 1
                ",
                $postId,
                $elementType
            )
        );

        if ($trid === null || $trid === false || $trid === '') {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('Impossible de récupérer le groupe de traduction WPML de l’article #%d.', 'samsam80-translation-assistant'),
                    esc_html((string) $postId)
                )
            );
        }

        return (int) $trid;
    }

    /**
     * Retourne les informations de langue
     */
    public function getLanguageInformation(int $postId)
    {
        return apply_filters(
            'wpml_element_language_details', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
            null,
            [
                'element_id'   => $postId,
                'element_type' => 'post_' . get_post_type($postId)
            ]
        );
    }

    /**
     * Crée un article traduit et copie les données utiles de l'article source.
     *
     * @param int    $sourcePostId  ID de l'article source.
     * @param array  $translation   Traduction retournée par OpenAI.
     * @param string $targetLanguage Code WPML de la langue cible, par exemple "en".
     *
     * @return int ID de l'article traduit.
     *
     * @throws RuntimeException
     */
    public function createTranslatedPost(
        int $sourcePostId,
        array $translation,
        string $sourceLanguage,
        string $targetLanguage,
        ?string $translationStatus = null
    ): int {
        $sourcePost = get_post($sourcePostId);

        if (!$sourcePost instanceof WP_Post) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('L’article source #%d est introuvable.', 'samsam80-translation-assistant'),
                    esc_html((string) $sourcePostId)
                )
            );
        }

        $translatedTitle = isset($translation['title'])
            ? sanitize_text_field($translation['title'])
            : '';

        $translatedContent = isset($translation['content'])
            ? wp_kses_post($translation['content'])
            : '';

        $translatedExcerpt = isset($translation['excerpt'])
            ? wp_kses_post($translation['excerpt'])
            : '';

        if ($translatedTitle === '') {
            throw new RuntimeException(
                esc_html__('Le titre traduit est vide.', 'samsam80-translation-assistant')
            );
        }
        
        $translatedContent = $this->replaceInternalLinks(
            $translatedContent,
            $targetLanguage
        );
        /*
        * Création de l'article traduit.
        *
        * En reprenant le statut de l'article source, un article source publié
        * donnera directement une traduction publiée avec une jolie URL.
        *
        * Pour toujours créer les traductions en brouillon, remplace :
        * 'post_status' => $sourcePost->post_status
        * par :
        * 'post_status' => 'draft'
        */

        /*
         * Le statut transmis avec le lot est prioritaire.
         * Important : ne pas l'écraser avec le réglage enregistré, sinon
         * un choix ponctuel "Publié" dans l'écran Translation peut finir
         * en brouillon si le réglage général est encore sur "draft".
         */
        if ($translationStatus === null || $translationStatus === '') {
            $options = get_option('samsam80_ta_settings', []);

            if (!is_array($options)) {
                $options = [];
            }

            $translationStatus = sanitize_key(
                $options['translation_status'] ?? 'draft'
            );
        } else {
            $translationStatus = sanitize_key($translationStatus);
        }

        /*
        * Sécurisation de la valeur reçue depuis une automatisation.
        */
        $allowedStatuses = [
            'draft',
            'publish',
            'inherit',
        ];

        if (!in_array($translationStatus, $allowedStatuses, true)) {
            $translationStatus = 'draft';
        }

        switch ($translationStatus) {
            case 'publish':
                $postStatus = 'publish';
                break;

            case 'inherit':
                $postStatus = $sourcePost->post_status;
                break;

            case 'draft':
            default:
                $postStatus = 'draft';
                break;
        }
        $translatedParentId = (int) $sourcePost->post_parent;
        if ($sourcePost->post_type === 'page' && $translatedParentId > 0) {
            $translatedParentId = (int) apply_filters(
                'wpml_object_id', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
                $translatedParentId,
                'page',
                false,
                $targetLanguage
            );
        }

        $translatedPostId = wp_insert_post(
            [
                'post_type'      => $sourcePost->post_type,
                'post_status'    => $postStatus,
                'post_title'     => $translatedTitle,
                'post_name'      => sanitize_title($translatedTitle),
                'post_content'   => $translatedContent,
                'post_excerpt'   => $translatedExcerpt,
                'post_author'    => (int) $sourcePost->post_author,
                'post_parent'    => $translatedParentId,
                'menu_order'     => (int) $sourcePost->menu_order,
                'comment_status' => $sourcePost->comment_status,
                'ping_status'    => $sourcePost->ping_status,
            ],
            true
        );

        if (is_wp_error($translatedPostId)) {
            throw new RuntimeException(
                esc_html__('Impossible de créer l’article traduit : ', 'samsam80-translation-assistant') .
                esc_html($translatedPostId->get_error_message())
            );
        }

        try {
            /*
            * Le rattachement WPML doit avoir lieu avant la copie des catégories,
            * afin que WPML sache que le nouvel article est en anglais.
            */
            $this->attachTranslationToWpml(
                $sourcePostId,
                $translatedPostId,
                $sourceLanguage,
                $targetLanguage
            );

            if (isset($translation['elementor_data'])) {
                $data = wp_json_encode($translation['elementor_data']);
                if ($data === false) {
                    throw new RuntimeException(__('Impossible d’encoder les données Elementor traduites.', 'samsam80-translation-assistant'));
                }
                update_post_meta($translatedPostId, '_elementor_edit_mode', 'builder');
                update_post_meta($translatedPostId, '_elementor_data', wp_slash($data));
                if (get_post_meta($translatedPostId, '_elementor_data', true) !== $data) {
                    throw new RuntimeException(__('Impossible d’enregistrer les données Elementor traduites.', 'samsam80-translation-assistant'));
                }
                delete_post_meta($translatedPostId, '_elementor_css');
            }

            // Copier l'image mise en avant.
            $this->copyFeaturedImage(
                $sourcePostId,
                $translatedPostId,
                $targetLanguage
            );

            // Copier les catégories, étiquettes et taxonomies personnalisées.
            $this->copyTranslatedTaxonomies(
                $sourcePostId,
                $translatedPostId,
                $targetLanguage
            );

            clean_post_cache($translatedPostId);

            /*
         * Vérification finale du statut demandé après les hooks WPML.
         * Certains hooks tiers peuvent modifier le post pendant son
         * rattachement. On garantit donc le choix fait par l'utilisateur.
         */
        if (
            in_array($translationStatus, ['publish', 'draft'], true)
            && get_post_status($translatedPostId) !== $translationStatus
        ) {
            $statusUpdate = wp_update_post(
                [
                    'ID'          => (int) $translatedPostId,
                    'post_status' => $translationStatus,
                ],
                true
            );

            if (is_wp_error($statusUpdate)) {
                throw new RuntimeException(
                    esc_html__('La traduction a été créée, mais son statut de publication n’a pas pu être appliqué : ', 'samsam80-translation-assistant')
                    . esc_html($statusUpdate->get_error_message())
                );
            }
        }

        return (int) $translatedPostId;
        } catch (Throwable $exception) {
            /*
            * Si une étape échoue après wp_insert_post(), on supprime l'article
            * incomplet pour éviter de laisser une traduction orpheline.
            */
            wp_delete_post($translatedPostId, true);

            throw $exception;
        }
    }

    /**
     * Copie l'image mise en avant de l'article source.
     */
    private function copyFeaturedImage(
        int $sourcePostId,
        int $translatedPostId,
        string $targetLanguage
    ): void {
        $thumbnailId = (int) get_post_thumbnail_id($sourcePostId);

        if ($thumbnailId <= 0) {
            return;
        }

        $attachment = get_post($thumbnailId);

        /*
        * On vérifie que l'image existe réellement dans la médiathèque.
        */
        if (
            !$attachment instanceof WP_Post ||
            $attachment->post_type !== 'attachment'
        ) {
            return;
        }

        $localizedId = (int) apply_filters('wpml_object_id', $thumbnailId, 'attachment', false, $targetLanguage); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
        if ($localizedId > 0 && get_post_type($localizedId) === 'attachment' && get_post_status($localizedId) !== 'trash') {
            $thumbnailId = $localizedId;
        }

        $result = set_post_thumbnail(
            $translatedPostId,
            $thumbnailId
        );

        if ($result === false) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('Impossible de copier l’image mise en avant #%d.', 'samsam80-translation-assistant'),
                    esc_html((string) $thumbnailId)
                )
            );
        }
    }

    /**
     * Copie les taxonomies de l'article source.
     *
     * Cela comprend notamment :
     * - les catégories ;
     * - les étiquettes ;
     * - les taxonomies personnalisées.
     */
    private function copyTranslatedTaxonomies(
        int $sourcePostId,
        int $translatedPostId,
        string $targetLanguage
    ): void {
        $postType = get_post_type($sourcePostId);

        if (!$postType) {
            return;
        }

        $taxonomies = get_object_taxonomies(
            $postType,
            'objects'
        );

        if (empty($taxonomies)) {
            return;
        }

        foreach ($taxonomies as $taxonomyName => $taxonomyObject) {
            if (!$taxonomyObject instanceof WP_Taxonomy) {
                continue;
            }

            /*
            * On ignore les taxonomies qui ne sont pas prévues
            * pour être affectées manuellement aux articles.
            */
            if (!$taxonomyObject->public && !$taxonomyObject->show_ui) {
                continue;
            }

            $sourceTermIds = wp_get_object_terms(
                $sourcePostId,
                $taxonomyName,
                [
                    'fields' => 'ids',
                ]
            );

            if (is_wp_error($sourceTermIds)) {
                throw new RuntimeException(
                    sprintf(
                        /* translators: 1: dynamic value, 2: dynamic value. */
                        esc_html__('Impossible de récupérer la taxonomie "%1$s" : %2$s', 'samsam80-translation-assistant'),
                        esc_html($taxonomyName),
                        esc_html($sourceTermIds->get_error_message())
                    )
                );
            }

            if (empty($sourceTermIds)) {
                continue;
            }

            $translatedTermIds = [];

            foreach ($sourceTermIds as $sourceTermId) {
                $sourceTermId = (int) $sourceTermId;

                /*
                * WPML retourne l'ID du terme traduit.
                *
                * Le dernier paramètre à false signifie :
                * ne pas retourner automatiquement le terme source
                * lorsqu'aucune traduction n'existe.
                */
                $translatedTermId = apply_filters(
                    'wpml_object_id', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
                    $sourceTermId,
                    $taxonomyName,
                    false,
                    $targetLanguage
                );

                if ($translatedTermId) {
                    $translatedTermIds[] = (int) $translatedTermId;
                } else {
                    /*
                    * Aucune traduction de catégorie n'existe.
                    * On conserve la catégorie source plutôt que de perdre
                    * complètement l'affectation.
                    */
                    $translatedTermIds[] = $sourceTermId;
                }
            }

            $translatedTermIds = array_values(
                array_unique(
                    array_filter($translatedTermIds)
                )
            );

            if (empty($translatedTermIds)) {
                continue;
            }

            // The IDs are already resolved in the target language.
            $keepResolvedTerms = static function (): bool {
                return true;
            };
            add_filter('wpml_disable_term_adjust_id', $keepResolvedTerms);
            try {
                $result = wp_set_object_terms($translatedPostId, $translatedTermIds, $taxonomyName, false);
            } finally {
                remove_filter('wpml_disable_term_adjust_id', $keepResolvedTerms);
            }

            if (is_wp_error($result)) {
                throw new RuntimeException(
                    sprintf(
                        /* translators: 1: dynamic value, 2: dynamic value. */
                        esc_html__('Impossible de copier la taxonomie "%1$s" : %2$s', 'samsam80-translation-assistant'),
                        esc_html($taxonomyName),
                        esc_html($result->get_error_message())
                    )
                );
            }
        }
    }


    public function updateTranslationContent(int $targetId, string $targetLanguage, array $translation): void
    {
        $title = sanitize_text_field($translation['title'] ?? '');
        if ($title === '') {
            throw new RuntimeException(esc_html__('Le titre traduit est vide.', 'samsam80-translation-assistant'));
        }

        $content = $this->replaceInternalLinks(wp_kses_post($translation['content'] ?? ''), $targetLanguage);
        $elementorData = isset($translation['elementor_data']) ? wp_json_encode($translation['elementor_data']) : null;
        if ($elementorData === false) {
            throw new RuntimeException(esc_html__('Impossible d’encoder les données Elementor traduites.', 'samsam80-translation-assistant'));
        }

        $previousElementorData = null;
        if ($elementorData !== null) {
            $previousElementorData = get_post_meta($targetId, '_elementor_data', true);
            if ($previousElementorData !== $elementorData) {
                update_post_meta($targetId, '_elementor_data', wp_slash($elementorData), $previousElementorData);
                if (get_post_meta($targetId, '_elementor_data', true) !== $elementorData) {
                    throw new RuntimeException(esc_html__('Impossible d’enregistrer les données Elementor traduites.', 'samsam80-translation-assistant'));
                }
            }
        }

        $updated = wp_update_post(wp_slash([
            'ID' => $targetId,
            'post_title' => $title,
            'post_content' => $content,
            'post_excerpt' => wp_kses_post($translation['excerpt'] ?? ''),
        ]), true);

        if (is_wp_error($updated) || !$updated) {
            if ($elementorData !== null && $previousElementorData !== $elementorData) {
                update_post_meta($targetId, '_elementor_data', wp_slash($previousElementorData), $elementorData);
                if (get_post_meta($targetId, '_elementor_data', true) !== $previousElementorData) {
                    throw new RuntimeException(esc_html__('The Elementor update failed and the previous layout could not be restored. Review the translation before retrying.', 'samsam80-translation-assistant'));
                }
            }
            throw new RuntimeException(esc_html__('The translated content could not be updated.', 'samsam80-translation-assistant'));
        }

        if ($elementorData !== null) {
            delete_post_meta($targetId, '_elementor_css');
        }
    }

    /**
     * Rattache un article traduit à son article source dans WPML.
     *
     * @throws RuntimeException
     */
    public function attachTranslationToWpml(
    int $sourcePostId,
    int $translatedPostId,
    string $sourceLanguage,
    string $targetLanguage
    ): void {
        global $wpdb;

        if (!has_action('wpml_set_element_language_details')) {
            throw new RuntimeException(
                esc_html__(
                    'WPML n’est pas complètement initialisé : l’action wpml_set_element_language_details est indisponible.',
                    'samsam80-translation-assistant'
                )
            );
        }

        $sourcePostType = get_post_type($sourcePostId);
        $translatedPostType = get_post_type($translatedPostId);

        if (!$sourcePostType) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('Le type de l’article source #%d est introuvable.', 'samsam80-translation-assistant'),
                    esc_html((string) $sourcePostId)
                )
            );
        }

        if (!$translatedPostType) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('Le type de l’article traduit #%d est introuvable.', 'samsam80-translation-assistant'),
                    esc_html((string) $translatedPostId)
                )
            );
        }

        if ($sourcePostType !== $translatedPostType) {
            throw new RuntimeException(
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value. */
                    esc_html__('Les types des articles sont différents : source "%1$s", traduction "%2$s".', 'samsam80-translation-assistant'),
                    esc_html($sourcePostType),
                    esc_html($translatedPostType)
                )
            );
        }

        $elementType = 'post_' . $sourcePostType;
        $trid = $this->getTrid($sourcePostId);

        /*
        * Vérifie la langue réellement enregistrée pour la source.
        */
        $sourceRow = $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT trid, language_code
                FROM {$wpdb->prefix}icl_translations
                WHERE element_id = %d
                AND element_type = %s
                LIMIT 1
                ",
                $sourcePostId,
                $elementType
            )
        );

        if (!$sourceRow) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('Les informations WPML de l’article source #%d sont introuvables.', 'samsam80-translation-assistant'),
                    esc_html((string) $sourcePostId)
                )
            );
        }

        $sourceLanguage = (string) $sourceRow->language_code;

        /*
        * Rattachement WPML.
        */
        do_action(
            'wpml_set_element_language_details', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
            [
                'element_id'           => $translatedPostId,
                'element_type'         => $elementType,
                'trid'                 => $trid,
                'language_code'        => sanitize_key($targetLanguage),
                'source_language_code' => $sourceLanguage,
                'check_duplicates'     => false,
            ]
        );

        /*
        * Vérification complète après l’action.
        */
        $attachedRow = $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT trid,
                    language_code,
                    source_language_code,
                    element_type
                FROM {$wpdb->prefix}icl_translations
                WHERE element_id = %d
                AND element_type = %s
                LIMIT 1
                ",
                $translatedPostId,
                $elementType
            )
        );

        if (!$attachedRow) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('WPML n’a créé aucune information linguistique pour l’article traduit #%d.', 'samsam80-translation-assistant'),
                    esc_html((string) $translatedPostId)
                )
            );
        }

        if ((int) $attachedRow->trid !== (int) $trid) {
            throw new RuntimeException(
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value. */
                    esc_html__('WPML a placé l’article traduit #%1$d dans le groupe #%2$d au lieu du groupe #%3$d.', 'samsam80-translation-assistant'),
                    esc_html((string) $translatedPostId),
                    esc_html((string) $attachedRow->trid),
                    esc_html((string) $trid)
                )
            );
        }

        if ($attachedRow->language_code !== $targetLanguage) {
            throw new RuntimeException(
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value. */
                    esc_html__('WPML a enregistré la langue "%1$s" pour l’article #%2$d au lieu de "%3$s".', 'samsam80-translation-assistant'),
                    esc_html((string) $attachedRow->language_code),
                    esc_html((string) $translatedPostId),
                    esc_html($targetLanguage)
                )
            );
        }
    }


    private function replaceInternalLinks(
        string $content,
        string $targetLanguage
    ): string {
        return preg_replace_callback(
            '/href=(["\'])(.*?)\1/i',
            function (array $matches) use ($targetLanguage): string {
                $url = $matches[2];

                // Ignorer les ancres, emails et téléphones.
                if (
                    str_starts_with($url, '#') ||
                    str_starts_with($url, 'mailto:') ||
                    str_starts_with($url, 'tel:')
                ) {
                    return $matches[0];
                }

                // Ignorer les liens externes.
                $siteHost = wp_parse_url(home_url(), PHP_URL_HOST);
                $linkHost = wp_parse_url($url, PHP_URL_HOST);

                if ($linkHost && $linkHost !== $siteHost) {
                    return $matches[0];
                }

                $sourcePostId = url_to_postid($url);

                if (!$sourcePostId) {
                    return $matches[0];
                }

                $translatedPostId = apply_filters(
                    'wpml_object_id', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
                    $sourcePostId,
                    get_post_type($sourcePostId),
                    false,
                    $targetLanguage
                );

                if (
                    !$translatedPostId ||
                    (int) $translatedPostId === (int) esc_html((string) $sourcePostId)
                ) {
                    return $matches[0];
                }

                $translatedUrl = get_permalink($translatedPostId);

                if (!$translatedUrl) {
                    return $matches[0];
                }

                return 'href=' . $matches[1] . $translatedUrl . $matches[1];
            },
            $content
        ) ?? $content;
    }

    /**
     * Retourne les langues actives configurées dans WPML.
     */
    public function getActiveLanguages(): array
    {
        $languages = apply_filters(
            'wpml_active_languages', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
            null,
            [
                'skip_missing' => 0,
                'orderby'      => 'name',
            ]
        );

        if (!is_array($languages)) {
            return [];
        }

        return $languages;
    }

}