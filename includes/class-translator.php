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
                    $targetLanguage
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

            'date' => $post->post_date

        ];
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
        return $this->posts->createTranslatedPost(
            (int) $post->ID,
            $translation,
            $sourceLanguage,
            $targetLanguage,
            $translationStatus
        );
    }


}