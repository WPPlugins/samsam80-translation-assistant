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

        $payload = $this->preparePayload(
            $post,
            $sourceLanguage,
            $targetLanguage
        );

        return $this->openai->translatePost($payload);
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
    private function finalizeTranslationMetadata(int $sourcePostId, int $translatedPostId, array $translation): void
    {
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
        $billableInput = max(0, $inputTokens - $cachedTokens);

        // GPT-5 mini standard text pricing as of the 1.3.0 release.
        $estimatedCost = (($billableInput * 0.25) + ($cachedTokens * 0.025) + ($outputTokens * 2.00)) / 1000000;

        update_post_meta($translatedPostId, '_samsam80_ta_openai_usage', [
            'input_tokens'   => $inputTokens,
            'cached_tokens'  => $cachedTokens,
            'output_tokens'  => $outputTokens,
            'estimated_cost' => $estimatedCost,
            'model'          => 'gpt-5-mini',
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