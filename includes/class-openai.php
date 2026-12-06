<?php

class SAMSAM80_TA_OpenAI
{

    private $apiKey;

    private const TEXT_PRICES = [
        'gpt-5'      => [1.25, 0.125, 10.00],
        'gpt-5-mini' => [0.25, 0.025, 2.00],
    ];

    private $model;

    public static function estimateCost(string $model, int $input, int $cached, int $output): float
    {
        [$inputRate, $cacheRate, $outputRate] = self::TEXT_PRICES[$model] ?? self::TEXT_PRICES['gpt-5-mini'];
        $cached = min(max(0, $cached), $input);

        return ((($input - $cached) * $inputRate) + ($cached * $cacheRate) + ($output * $outputRate)) / 1000000;
    }

    public function __construct()
    {

        $options = get_option(
            'samsam80_ta_settings',
            []
        );

        $this->apiKey = $options['api_key'] ?? '';

        $model = $options['model'] ?? 'gpt-5-mini';
        $this->model = isset(self::TEXT_PRICES[$model]) ? $model : 'gpt-5-mini';

    }

    public function testConnection()
    {

        $response = wp_remote_post(

            'https://api.openai.com/v1/responses',

            [

                'timeout' => 60,

                'headers' => [

                    'Authorization' => 'Bearer '.$this->apiKey,

                    'Content-Type' => 'application/json'

                ],

                'body' => wp_json_encode([

                    'model' => $this->model,

                    'input' => 'Réponds uniquement par OK.'

                ])

            ]

        );

        if (is_wp_error($response)) {

            return $response;

        }

        $code = wp_remote_retrieve_response_code(
            $response
        );

        if ($code < 200 || $code >= 300) {
            return new WP_Error(
                'openai',
                sprintf(
                    /* translators: %d: HTTP status code. */
                    __('La connexion à OpenAI a échoué (HTTP %d).', 'samsam80-translation-assistant'),
                    (int) $code
                )
            );
        }

        return true;

    }

    public function translate(
        WP_Post $post,
        string $source,
        string $target
    )
    {

    }

    /**
     * Traduit les données d'un article avec OpenAI.
     *
     * @param array $payload Données préparées par SAMSAM80_TA_Translator::preparePayload().
     *
     * @return array
     *
     * @throws RuntimeException En cas d'erreur API ou de réponse invalide.
     */
    public function translatePost(array $payload): array
    {
        $apiKey = get_option('samsam80_ta_settings', [])['api_key'] ?? '';
        if (empty($apiKey)) {
            throw new RuntimeException(
                esc_html__('La clé API OpenAI n’est pas configurée.', 'samsam80-translation-assistant')
            );
        }

        $requiredFields = [
            'post_id',
            'post_type',
            'source_language',
            'target_language',
            'title',
            'excerpt',
            'content',
            'slug',
            'date',
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $payload)) {
                throw new InvalidArgumentException(
                    sprintf(
                        /* translators: %s: dynamic value. */
                        esc_html__('Le champ "%s" est absent du payload.', 'samsam80-translation-assistant'),
                        esc_html($field)
                    )
                );
            }
        }

        /*
        * On transforme le payload en JSON afin de le transmettre
        * proprement au modèle.
        */
        $articleJson = wp_json_encode(
            [
                'title'   => $payload['title'],
                'excerpt' => $payload['excerpt'],
                'content' => $payload['content'],
                'slug'    => $payload['slug'],
                'seo_title' => (string) ($payload['seo_title'] ?? ''),
                'seo_description' => (string) ($payload['seo_description'] ?? ''),
            ] + (isset($payload['elementor_text']) ? ['elementor_text' => $payload['elementor_text']] : []),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($articleJson === false) {
            throw new RuntimeException(
                esc_html__('Impossible de convertir l’article en JSON.', 'samsam80-translation-assistant')
            );
        }

        $instructions = sprintf(
            'Tu es un traducteur professionnel spécialisé dans les articles WordPress.

    Traduis l’article de la langue "%s" vers la langue "%s".

    Règles obligatoires :
    - Traduis fidèlement le titre, l’extrait et le contenu.
    - Ne résume pas le texte.
    - Ne supprime aucune information.
    - Conserve exactement la structure HTML.
    - Conserve les commentaires et balises Gutenberg comme :
    <!-- wp:paragraph -->
    <!-- /wp:paragraph -->
    - Conserve les balises HTML telles que <p>, <strong>, <em>, <a>, <ul> et <li>.
    - Ne traduis pas les URL.
    - Ne transforme pas le contenu en Markdown.
    - Corrige uniquement les petites erreurs typographiques évidentes.
    - Génère un slug naturel dans la langue cible.
    - Si seo_title ou seo_description ne sont pas vides, traduis-les naturellement pour le référencement.
    - Si un champ SEO est vide, retourne une chaîne vide pour ce champ.
    - Le slug doit être en minuscules.
    - Le slug ne doit contenir ni accent, ni espace, ni caractère spécial.
    - Réponds uniquement avec les données demandées.',
            $payload['source_language'],
            $payload['target_language']
        );

        $requestBody = [
            /*
            * Tu peux remplacer ce modèle par celui enregistré
            * dans les réglages de ton plugin.
            */
            'model' => $this->model,

            'instructions' => $instructions,

            'input' => [
                [
                    'role'    => 'user',
                    'content' => [
                        [
                            'type' => 'input_text',
                            'text' => $articleJson,
                        ],
                    ],
                ],
            ],

            /*
            * Le format structuré impose la présence exacte
            * des quatre champs traduits.
            */
            'text' => [
                'format' => [
                    'type'   => 'json_schema',
                    'name'   => 'translated_wordpress_post',
                    'strict' => true,

                    'schema' => [
                        'type' => 'object',

                        'properties' => [
                            'title' => [
                                'type'        => 'string',
                                'description' => 'Titre traduit de l’article.',
                            ],

                            'excerpt' => [
                                'type'        => 'string',
                                'description' => 'Extrait traduit de l’article.',
                            ],

                            'content' => [
                                'type'        => 'string',
                                'description' => 'Contenu traduit avec la structure Gutenberg et HTML conservée.',
                            ],

                            'slug' => [
                                'type'        => 'string',
                                'description' => 'Slug traduit en minuscules, sans accents ni espaces.',
                            ],
                            'seo_title' => [
                                'type'        => 'string',
                                'description' => 'Titre SEO traduit, ou chaîne vide si absent.',
                            ],
                            'seo_description' => [
                                'type'        => 'string',
                                'description' => 'Meta description SEO traduite, ou chaîne vide si absente.',
                            ],
                        ],

                        'required' => [
                            'title',
                            'excerpt',
                            'content',
                            'slug',
                            'seo_title',
                            'seo_description',
                        ],

                        'additionalProperties' => false,
                    ],
                ],
            ],

            /*
            * Évite que les données soient conservées
            * comme réponse réutilisable côté API.
            */
            'store' => false,
        ];

        if (isset($payload['elementor_text'])) {
            $requestBody['instructions'] .= '\nTraduis aussi chaque champ Elementor en conservant ses clés et son HTML.';
            $schema = &$requestBody['text']['format']['schema'];
            $keys = array_keys($payload['elementor_text']);
            $schema['properties']['elementor_text'] = [
                'type' => 'object',
                'properties' => array_fill_keys($keys, ['type' => 'string']),
                'required' => $keys,
                'additionalProperties' => false,
            ];
            $schema['required'][] = 'elementor_text';
            unset($schema);
        }

        $response = wp_remote_post(
            'https://api.openai.com/v1/responses',
            [
                'timeout' => 180,

                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ],

                'body' => wp_json_encode(
                    $requestBody,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
            ]
        );


        if (is_wp_error($response)) {
            throw new RuntimeException(
                esc_html__('Impossible de joindre OpenAI. Réessayez dans quelques instants.', 'samsam80-translation-assistant')
            );
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $responseBody = wp_remote_retrieve_body($response);

        $decodedResponse = json_decode($responseBody, true);

        /*
        * Erreur HTTP renvoyée par OpenAI.
        */
        if ($statusCode < 200 || $statusCode >= 300) {

            switch ($statusCode) {

                case 400:
                    throw new RuntimeException(
                        esc_html__('La requête envoyée à OpenAI est invalide.', 'samsam80-translation-assistant')
                    );

                case 401:
                    throw new RuntimeException(
                        esc_html__('La clé API OpenAI est invalide ou a expiré.', 'samsam80-translation-assistant')
                    );

                case 403:
                    throw new RuntimeException(
                        esc_html__('Votre compte OpenAI n\'est pas autorisé à utiliser cette fonctionnalité.', 'samsam80-translation-assistant')
                    );

                case 404:
                    throw new RuntimeException(
                        esc_html__('Le modèle OpenAI demandé est introuvable.', 'samsam80-translation-assistant')
                    );

                case 429:
                    throw new RuntimeException(
                        esc_html__('Votre quota OpenAI est épuisé ou la limite de requêtes a été atteinte. Vérifiez votre facturation OpenAI.', 'samsam80-translation-assistant')
                    );

                case 500:
                case 502:
                case 503:
                    throw new RuntimeException(
                        esc_html__('Les serveurs OpenAI sont momentanément indisponibles. Veuillez réessayer dans quelques minutes.', 'samsam80-translation-assistant')
                    );

                default:
                    throw new RuntimeException(
                        sprintf(
                            /* translators: %d: HTTP status code. */
                            esc_html__('Erreur OpenAI (HTTP %d).', 'samsam80-translation-assistant'),
                            (int) $statusCode
                        )
                    );
            }
        }

        if (!is_array($decodedResponse)) {
            throw new RuntimeException(
                esc_html__('La réponse renvoyée par OpenAI n\'est pas un JSON valide.', 'samsam80-translation-assistant')
            );
        }

        /*
        * Recherche du bloc output_text.
        *
        * Une réponse de l’API Responses contient normalement :
        *
        * output
        *   └── message
        *       └── content
        *           └── output_text
        */
        $translatedJson = null;

        foreach ($decodedResponse['output'] ?? [] as $outputItem) {
            if (($outputItem['type'] ?? '') !== 'message') {
                continue;
            }

            foreach ($outputItem['content'] ?? [] as $contentItem) {
                if (($contentItem['type'] ?? '') === 'refusal') {
                    throw new RuntimeException(
                        esc_html__('OpenAI a refusé la traduction.', 'samsam80-translation-assistant')
                    );
                }

                if (
                    ($contentItem['type'] ?? '') === 'output_text'
                    && isset($contentItem['text'])
                ) {
                    $translatedJson = $contentItem['text'];
                    break 2;
                }
            }
        }

        if (empty($translatedJson)) {
            throw new RuntimeException(
                esc_html__('OpenAI n’a retourné aucun texte traduit.', 'samsam80-translation-assistant')
            );
        }

        $translation = json_decode($translatedJson, true);

        if (!is_array($translation)) {
            throw new RuntimeException(
                esc_html__('La traduction retournée par OpenAI n’est pas un JSON valide.', 'samsam80-translation-assistant')
            );
        }

        $translatedFields = [
            'title',
            'excerpt',
            'content',
            'slug',
            'seo_title',
            'seo_description',
        ];

        foreach ($translatedFields as $field) {
            if (
                !isset($translation[$field])
                || !is_string($translation[$field])
            ) {
                throw new RuntimeException(
                    sprintf(
                        'Le champ traduit "%s" est absent ou invalide.',
                        esc_html($field)
                    )
                );
            }
        }

        /*
        * On nettoie seulement le slug.
        * Il ne faut pas appliquer sanitize_text_field() au contenu,
        * sinon WordPress supprimerait une partie du HTML.
        */
        foreach (array_keys($payload['elementor_text'] ?? []) as $key) {
            if (!is_string($translation['elementor_text'][$key] ?? null)) {
                throw new RuntimeException(esc_html__('Réponse Elementor incomplète.', 'samsam80-translation-assistant'));
            }
        }

        $translation['slug'] = sanitize_title(
            $translation['slug']
        );

        /*
        * On conserve les informations nécessaires à la création
        * de la traduction WordPress et à son rattachement WPML.
        */
        return [
            'source_post_id' => (int) $payload['post_id'],

            'post_type' => $payload['post_type'],

            'source_language' => $payload['source_language'],

            'target_language' => $payload['target_language'],

            'title' => $translation['title'],

            'excerpt' => $translation['excerpt'],

            'content' => $translation['content'],

            'slug' => $translation['slug'],

            'seo_title' => $translation['seo_title'],

            'seo_description' => $translation['seo_description'],

            'date' => $payload['date'],

            /*
            * Informations utiles pour les logs et le calcul du coût.
            */
            'openai_response_id' => $decodedResponse['id'] ?? null,

            'usage' => $decodedResponse['usage'] ?? [],
            'elementor_text' => $translation['elementor_text'] ?? [],
            'model' => $this->model,
        ];
    }

}