<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Translator
{
    /**
     * @var SAMSAM80_TA_Posts
     */
    private $posts;

    /**
     * @var SAMSAM80_TA_OpenAI
     */
    private $openai;

    /**
     * @var SAMSAM80_TA_Logger|null
     */
    private $logger;

    public function __construct()
    {
        $this->posts   = new SAMSAM80_TA_Posts();
        $this->openai  = new SAMSAM80_TA_OpenAI();

        if (class_exists('SAMSAM80_TA_Logger')) {
            $this->logger = new SAMSAM80_TA_Logger();
        }
    }

    /**
     * Traduit tous les articles manquants
     */
    public function translateMissingPosts(
        string $sourceLanguage = 'fr',
        string $targetLanguage = 'en',
        int $limit = 1
    ): array {
        $posts = $this->posts->getUntranslatedPosts(
            'post',
            $sourceLanguage,
            $targetLanguage,
            $limit
        );

        if (empty($posts)) {
            throw new RuntimeException(
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value. */
                    esc_html__('Aucun article en "%1$s" sans traduction "%2$s" n’a été trouvé.', 'samsam80-translation-assistant'),
                    esc_html($sourceLanguage),
                    esc_html($targetLanguage)
                )
            );
        }

        $results = [];

        foreach ($posts as $post) {
            $sourcePostId = (int) $post->ID;

            try {
                /*
                * 1. Traduction réelle avec OpenAI.
                */
                $translation = $this->translatePost(
                    $post,
                    $sourceLanguage,
                    $targetLanguage
                );

                if (!is_array($translation)) {
                    throw new RuntimeException(
                        sprintf(
                            /* translators: %d: dynamic value. */
                            esc_html__('OpenAI n’a pas renvoyé une traduction valide pour l’article #%d.', 'samsam80-translation-assistant'),
                            esc_html((string) $sourcePostId)
                        )
                    );
                }

                /*
                * 2. Compléter les informations que createTranslatedPost()
                * attend obligatoirement.
                */
                $translation['source_post_id']  = $sourcePostId;
                $translation['post_type']       = $post->post_type;
                $translation['source_language'] = $sourceLanguage;
                $translation['target_language'] = $targetLanguage;

                if (empty($translation['title'])) {
                    throw new RuntimeException(
                        sprintf(
                            /* translators: %d: dynamic value. */
                            esc_html__('Le titre traduit de l’article #%d est vide.', 'samsam80-translation-assistant'),
                            esc_html((string) $sourcePostId)
                        )
                    );
                }

                $translation['excerpt'] = $translation['excerpt'] ?? '';
                $translation['content'] = $translation['content'] ?? '';

                if (empty($translation['slug'])) {
                    $translation['slug'] = sanitize_title(
                        $translation['title']
                    );
                }

                if (empty($translation['date'])) {
                    $translation['date'] = $post->post_date;
                }

                /*
                * 3. Création complète de l’article.
                *
                * createTranslatedPost() doit déjà :
                * - créer le post ;
                * - le rattacher à WPML ;
                * - copier l’image mise en avant ;
                * - copier les taxonomies ;
                * - remplacer les liens internes.
                */
                $translatedPostId = $this->posts->createTranslatedPost(
                    $sourcePostId,
                    $translation,
                    $sourceLanguage,
                    $targetLanguage
                );

                $this->finalizeTranslationMetadata(
                    $sourcePostId,
                    $translatedPostId,
                    $translation
                );

                echo esc_html__('Article source : ', 'samsam80-translation-assistant') . esc_html((string) $sourcePostId) . PHP_EOL;
                
                if ($translatedPostId <= 0) {
                    throw new RuntimeException(
                        sprintf(
                            /* translators: %d: dynamic value. */
                            esc_html__('WordPress n’a pas créé la traduction de l’article #%d.', 'samsam80-translation-assistant'),
                            esc_html((string) $sourcePostId)
                        )
                    );
                }

                $results[] = [
                    'success'            => true,
                    'source_post_id'     => $sourcePostId,
                    'translated_post_id' => $translatedPostId,
                    'title'              => get_the_title($translatedPostId),
                    'edit_url'           => get_edit_post_link(
                        $translatedPostId,
                        'raw'
                    ),
                    'permalink'          => get_permalink(
                        $translatedPostId
                    ),
                ];

            } catch (Throwable $exception) {

                /*
                * Pour le bouton de test, on arrête immédiatement afin que
                * l’interface affiche la véritable erreur.
                */
                throw new RuntimeException(
                    sprintf(
                        /* translators: 1: dynamic value, 2: dynamic value. */
                        esc_html__('Échec de la traduction de l’article #%1$d : %2$s', 'samsam80-translation-assistant'),
                        esc_html((string) $sourcePostId),
                        esc_html($exception->getMessage())
                    ),
                    0,
                    null
                );
            }
        }

        return $results;
    }

    /**
     * Traduit un article
     */
    public function translatePost(
        $post,
        string $sourceLanguage = 'fr',
        string $targetLanguage = 'en'
    ): array {

        $sourceFingerprint = self::sourceFingerprint($post);
        $payload = $this->preparePayload(
            $post,
            $sourceLanguage,
            $targetLanguage
        );

        $elementorData = null;
        if ($post->post_type === 'page' && get_post_meta($post->ID, '_elementor_edit_mode', true) === 'builder') {
            $elementorData = $this->getElementorData($post->ID);

            $fields = [];
            $this->visitElementorText($elementorData, static function (string &$text) use (&$fields): void {
                $fields['field_' . count($fields)] = $text;
            });
            if (!$fields) {
                throw new RuntimeException(esc_html__('Aucun texte Elementor compatible à traduire.', 'samsam80-translation-assistant'));
            }

            $payload['elementor_text'] = $fields;
        }

        $translation = $this->openai->translatePost($payload);
        $translation['source_fingerprint'] = $sourceFingerprint;

        if ($elementorData !== null) {
            $index = 0;
            $this->visitElementorText($elementorData, static function (string &$text, bool $isHtml) use (&$index, $translation): void {
                $value = $translation['elementor_text']['field_' . $index++];
                $text = $isHtml ? wp_kses_post($value) : sanitize_text_field($value);
                if (trim($text) === '') {
                    throw new RuntimeException(esc_html__('OpenAI a retourné un champ Elementor vide.', 'samsam80-translation-assistant'));
                }
            });
            $translation['elementor_data'] = $elementorData;
        }

        return $translation;
    }

    /**
     * Visit only text fields from the supported native Elementor widgets.
     */
    private function visitElementorText(array &$elements, callable $visit): void
    {
        $supportedFields = [
            'heading' => ['title' => false],
            'text-editor' => ['editor' => true],
            'button' => ['text' => false],
            'image-box' => ['title_text' => false, 'description_text' => true],
            'icon-box' => ['title_text' => false, 'description_text' => true],
            'testimonial' => ['testimonial_content' => true, 'testimonial_job' => false],
            'image-carousel' => ['carousel_name' => false],
            'form' => [
                'button_text' => false,
                'step_next_label' => false,
                'step_previous_label' => false,
                'success_message' => false,
                'error_message' => false,
                'required_field_message' => false,
                'invalid_message' => false,
            ],
        ];
        $classicTabs = ['tabs', ['tab_title' => false, 'tab_content' => true]];
        $repeaters = [
            'accordion' => $classicTabs,
            'tabs' => $classicTabs,
            'toggle' => $classicTabs,
            'nested-accordion' => ['items', ['item_title' => false]],
            'nested-tabs' => ['tabs', ['tab_title' => false]],
            'slides' => ['slides', ['heading' => false, 'description' => true, 'button_text' => false]],
            'form' => ['form_fields', ['field_label' => false, 'placeholder' => false]],
        ];
        foreach ($elements as &$element) {
            if (!is_array($element)) {
                throw new RuntimeException(esc_html__('Élément Elementor invalide.', 'samsam80-translation-assistant'));
            }

            if (($element['elType'] ?? '') === 'widget') {
                $widgetType = $element['widgetType'] ?? '';
                $widgetId = $element['id'] ?? '';
                if (isset($supportedFields[$widgetType])) {
                    $this->visitElementorSettings($element['settings'], $supportedFields[$widgetType], $widgetId, $widgetType, $visit);
                }
                if (isset($repeaters[$widgetType])) {
                    [$list, $fields] = $repeaters[$widgetType];
                    if (!is_array($element['settings'][$list] ?? null) || !empty($element['settings']['__dynamic__'][$list])) {
                        throw new RuntimeException(esc_html__('Élément Elementor invalide.', 'samsam80-translation-assistant'));
                    }
                    $itemIds = [];
                    foreach ($element['settings'][$list] as &$item) {
                        $itemId = $item['_id'] ?? '';
                        if (!is_string($itemId) || $itemId === '' || isset($itemIds[$itemId])) {
                            throw new RuntimeException(esc_html__('The Elementor text fields cannot be matched safely.', 'samsam80-translation-assistant'));
                        }
                        $itemIds[$itemId] = true;
                        $this->visitElementorSettings($item, $fields, $widgetId, $widgetType . ':' . $itemId, $visit);
                    }
                    unset($item);
                } elseif (!isset($supportedFields[$widgetType])) {
                    throw new RuntimeException(esc_html__('Cette page contient un widget Elementor non pris en charge ou un texte dynamique.', 'samsam80-translation-assistant'));
                }
            }

            if (is_array($element['elements'] ?? null)) {
                $this->visitElementorText($element['elements'], $visit);
            }
        }
        unset($element);
    }

    private function visitElementorSettings(&$settings, array $fields, string $widgetId, string $key, callable $visit): void
    {
        if (!is_array($settings)) {
            return;
        }

        foreach ($fields as $field => $isHtml) {
            if (!empty($settings['__dynamic__'][$field])) {
                throw new RuntimeException(esc_html__('Cette page contient un widget Elementor non pris en charge ou un texte dynamique.', 'samsam80-translation-assistant'));
            }
            if (is_string($settings[$field] ?? null) && trim($settings[$field]) !== '') {
                $visit($settings[$field], $isHtml, $widgetId, $key . ':' . $field);
            }
        }
    }

    private function getElementorData(int $postId): array
    {
        $data = json_decode((string) get_post_meta($postId, '_elementor_data', true), true);
        if (!is_array($data) || !$data) {
            throw new RuntimeException(esc_html__('Structure Elementor absente ou invalide.', 'samsam80-translation-assistant'));
        }

        return $data;
    }

    private function mergeElementorText(array $sourceData, array $targetData): array
    {
        $fields = [];
        $this->visitElementorText($sourceData, static function (string &$text, bool $isHtml, string $id, string $fieldKey) use (&$fields): void {
            $key = $id . ':' . $fieldKey;
            if ($id === '' || isset($fields[$key])) {
                throw new RuntimeException(esc_html__('The Elementor text fields cannot be matched safely.', 'samsam80-translation-assistant'));
            }
            $fields[$key] = $text;
        });

        if (!$fields) {
            throw new RuntimeException(esc_html__('Aucun texte Elementor compatible à traduire.', 'samsam80-translation-assistant'));
        }

        $this->visitElementorText($targetData, static function (string &$text, bool $isHtml, string $id, string $fieldKey) use (&$fields): void {
            $key = $id . ':' . $fieldKey;
            if (!isset($fields[$key])) {
                throw new RuntimeException(esc_html__('The Elementor text fields cannot be matched safely.', 'samsam80-translation-assistant'));
            }
            $text = $fields[$key];
            unset($fields[$key]);
        });

        if ($fields) {
            throw new RuntimeException(esc_html__('The Elementor text fields cannot be matched safely.', 'samsam80-translation-assistant'));
        }

        return $targetData;
    }

    /**
     * Prépare les données envoyées à OpenAI
     */
    private function preparePayload(
        $post,
        string $sourceLanguage,
        string $targetLanguage
    ): array {
        return [

            'post_id' => $post->ID,

            'post_type' => $post->post_type,

            'source_language' => $sourceLanguage,

            'target_language' => $targetLanguage,

            'title' => html_entity_decode(
                $post->post_title,
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ),

            'excerpt' => html_entity_decode(
                $post->post_excerpt,
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ),

            'content' => $post->post_content,

            'slug' => $post->post_name,

            'date' => $post->post_date,

            // SEO metadata supported by Yoast SEO and Rank Math.
            'seo_title' => $this->getSeoMetaValue((int) $post->ID, [
                '_yoast_wpseo_title',
                'rank_math_title',
            ]),

            'seo_description' => $this->getSeoMetaValue((int) $post->ID, [
                '_yoast_wpseo_metadesc',
                'rank_math_description',
            ]),

        ];
    }

    /**
     * Returns the first non-empty SEO meta value from the supported keys.
     */
    private function getSeoMetaValue(int $postId, array $keys): string
    {
        foreach ($keys as $key) {
            $value = get_post_meta($postId, $key, true);
            if (is_string($value) && trim($value) !== '') {
                return html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return '';
    }

    /**
     * Copies translated SEO metadata to the translated post and records
     * OpenAI usage without changing existing plugin settings.
     */
    public static function sourceFingerprint(WP_Post $post): string
    {
        $fields = [$post->post_title, $post->post_content, $post->post_excerpt, $post->post_name];
        foreach (['_elementor_data', '_yoast_wpseo_title', '_yoast_wpseo_metadesc', 'rank_math_title', 'rank_math_description'] as $key) {
            $fields[] = get_post_meta($post->ID, $key, true);
        }

        return hash('sha256', serialize($fields));
    }

    private function finalizeTranslationMetadata(int $sourcePostId, int $translatedPostId, array $translation): void
    {
        if (isset($translation['source_fingerprint'])) {
            update_post_meta($translatedPostId, '_samsam80_ta_source_fingerprint', $translation['source_fingerprint']);
        }


        $seoMap = [
            '_yoast_wpseo_title'    => 'seo_title',
            '_yoast_wpseo_metadesc' => 'seo_description',
            'rank_math_title'       => 'seo_title',
            'rank_math_description' => 'seo_description',
        ];

        foreach ($seoMap as $metaKey => $translationKey) {
            $sourceValue = get_post_meta($sourcePostId, $metaKey, true);
            if (!is_string($sourceValue) || trim($sourceValue) === '') {
                continue;
            }

            $translatedValue = $translation[$translationKey] ?? '';
            if (is_string($translatedValue) && trim($translatedValue) !== '') {
                update_post_meta($translatedPostId, $metaKey, wp_strip_all_tags($translatedValue));
            }
        }

        $usage = isset($translation['usage']) && is_array($translation['usage'])
            ? $translation['usage']
            : [];

        $inputTokens  = (int) ($usage['input_tokens'] ?? 0);
        $outputTokens = (int) ($usage['output_tokens'] ?? 0);
        $cachedTokens = (int) ($usage['input_tokens_details']['cached_tokens'] ?? 0);
        $model = $translation['model'] ?? 'gpt-5-mini';
        $estimatedCost = SAMSAM80_TA_OpenAI::estimateCost($model, $inputTokens, $cachedTokens, $outputTokens);

        update_post_meta($translatedPostId, '_samsam80_ta_openai_usage', [
            'input_tokens'   => $inputTokens,
            'cached_tokens'  => $cachedTokens,
            'output_tokens'  => $outputTokens,
            'estimated_cost' => $estimatedCost,
            'model'          => $model,
        ]);

        $totals = get_option('samsam80_ta_usage_totals', []);
        if (!is_array($totals)) {
            $totals = [];
        }
        $totals['input_tokens'] = (int) ($totals['input_tokens'] ?? 0) + $inputTokens;
        $totals['cached_tokens'] = (int) ($totals['cached_tokens'] ?? 0) + $cachedTokens;
        $totals['output_tokens'] = (int) ($totals['output_tokens'] ?? 0) + $outputTokens;
        $totals['estimated_cost'] = (float) ($totals['estimated_cost'] ?? 0) + $estimatedCost;
        update_option('samsam80_ta_usage_totals', $totals, false);
    }

    public function getRefreshContext(int $sourceId, int $targetId): array
    {
        $source = get_post($sourceId);
        $target = get_post($targetId);
        $sourceLanguage = $this->posts->getLanguageInformation($sourceId)->language_code ?? '';
        $targetLanguage = $this->posts->getLanguageInformation($targetId)->language_code ?? '';

        if (!$source || !$target || $sourceId === $targetId || $source->post_type !== $target->post_type
            || !$sourceLanguage || !$targetLanguage || $sourceLanguage === $targetLanguage
            || !$this->posts->getTrid($sourceId) || $this->posts->getTrid($sourceId) !== $this->posts->getTrid($targetId)
            || in_array($source->post_status, ['trash', 'auto-draft'], true)
            || in_array($target->post_status, ['trash', 'auto-draft'], true)
            || !current_user_can('edit_post', $sourceId) || !current_user_can('edit_post', $targetId)
            || $this->posts->hasWpmlTranslationInProgress($sourceId, $targetLanguage)) {
            throw new RuntimeException(esc_html__('This translation cannot be updated here.', 'samsam80-translation-assistant'));
        }

        $fingerprint = get_post_meta($targetId, '_samsam80_ta_source_fingerprint', true);
        if (!$fingerprint || $fingerprint === self::sourceFingerprint($source)) {
            throw new RuntimeException(esc_html__('This translation is not out of date.', 'samsam80-translation-assistant'));
        }

        $sourceIsElementor = get_post_meta($sourceId, '_elementor_edit_mode', true) === 'builder';
        $targetIsElementor = get_post_meta($targetId, '_elementor_edit_mode', true) === 'builder';
        if ($sourceIsElementor !== $targetIsElementor || ($sourceIsElementor && $source->post_type !== 'page')) {
            throw new RuntimeException(esc_html__('This translation cannot be updated here.', 'samsam80-translation-assistant'));
        }
        if ($sourceIsElementor) {
            $this->mergeElementorText($this->getElementorData($sourceId), $this->getElementorData($targetId));
        }

        $snapshot = hash('sha256', (string) wp_json_encode([
            self::sourceFingerprint($source), self::sourceFingerprint($target),
            $fingerprint, $target->post_status, $sourceLanguage, $targetLanguage, $sourceIsElementor,
        ]));

        return [$source, $sourceLanguage, $targetLanguage, $snapshot];
    }

    public function refreshTranslation(int $sourceId, int $targetId, string $snapshot): void
    {
        [$source, $sourceLanguage, $targetLanguage, $current] = $this->getRefreshContext($sourceId, $targetId);
        if (!hash_equals($current, $snapshot)) {
            throw new RuntimeException(esc_html__('The original or translation changed. Review it again before updating.', 'samsam80-translation-assistant'));
        }

        $translation = $this->translatePost($source, $sourceLanguage, $targetLanguage);
        [, , , $current] = $this->getRefreshContext($sourceId, $targetId);
        if (!hash_equals($current, $snapshot)) {
            throw new RuntimeException(esc_html__('The original or translation changed. Review it again before updating.', 'samsam80-translation-assistant'));
        }

        if (isset($translation['elementor_data'])) {
            $translation['elementor_data'] = $this->mergeElementorText($translation['elementor_data'], $this->getElementorData($targetId));
        }
        $this->posts->updateTranslationContent($targetId, $targetLanguage, $translation);
        $this->finalizeTranslationMetadata($sourceId, $targetId, $translation);
        (new SAMSAM80_TA_History())->addSuccess($sourceId, $targetId, $sourceLanguage, $targetLanguage, get_post_status($targetId));
    }

    public function translateSinglePost(
        $post,
        string $sourceLanguage,
        string $targetLanguage,
        ?string $translationStatus = null
    ): int {
        if (
            !is_object($post)
            || empty($post->ID)
        ) {
            throw new RuntimeException(
                esc_html__('L’article source transmis est invalide.', 'samsam80-translation-assistant')
            );
        }

        /*
        * Éviter les doublons.
        */
        if (
            $this->posts->hasTranslation(
                (int) $post->ID,
                $targetLanguage
            )
        ) {
            throw new RuntimeException(
                sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value. */
                    esc_html__('Une traduction en "%1$s" existe déjà pour l’article #%2$d.', 'samsam80-translation-assistant'),
                    esc_html($targetLanguage),
                    (int) $post->ID
                )
            );
        }

        /*
        * Appel OpenAI.
        */
        $translation = $this->translatePost(
            $post,
            $sourceLanguage,
            $targetLanguage
        );

        if (!is_array($translation)) {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('OpenAI n’a pas renvoyé une traduction valide pour l’article #%d.', 'samsam80-translation-assistant'),
                    (int) $post->ID
                )
            );
        }

        $translation['source_post_id'] = (int) $post->ID;
        $translation['post_type'] = $post->post_type;
        $translation['source_language'] = $sourceLanguage;
        $translation['target_language'] = $targetLanguage;

        $translation['title'] = $translation['title'] ?? '';
        $translation['excerpt'] = $translation['excerpt'] ?? '';
        $translation['content'] = $translation['content'] ?? '';

        if ($translation['title'] === '') {
            throw new RuntimeException(
                sprintf(
                    /* translators: %d: dynamic value. */
                    esc_html__('Le titre traduit de l’article #%d est vide.', 'samsam80-translation-assistant'),
                    (int) $post->ID
                )
            );
        }

        if (empty($translation['slug'])) {
            $translation['slug'] = sanitize_title(
                $translation['title']
            );
        }

        if (empty($translation['date'])) {
            $translation['date'] = $post->post_date;
        }

        /*
        * Cette méthode crée l’article et copie :
        * WPML, image, catégories et liens internes.
        */
        $translatedPostId = $this->posts->createTranslatedPost(
            (int) $post->ID,
            $translation,
            $sourceLanguage,
            $targetLanguage,
            $translationStatus
        );

        $this->finalizeTranslationMetadata(
            (int) $post->ID,
            $translatedPostId,
            $translation
        );

        return $translatedPostId;
    }


}