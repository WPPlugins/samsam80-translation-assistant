<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_Cron
{
    private const CRON_HOOK   = 'samsam80_ta_process_translation_queue';
    private const QUEUE_OPTION = 'samsam80_ta_translation_queue';
    private const LOCK_OPTION  = 'samsam80_ta_translation_queue_lock';
    private const STATUS_OPTION = 'samsam80_ta_translation_status';

    public function __construct()
    {
        add_action(
            self::CRON_HOOK,
            [$this, 'processNextTranslation']
        );

        add_action(
            'init',
            [$this, 'ensureQueueScheduled']
        );
    }

    /**
     * Ajoute des articles à la file de traduction.
     */
    public function enqueue(
        array $postIds,
        string $sourceLanguage,
        string $targetLanguage,
        ?string $translationStatus = null,
        ?string $automationId = null
    ): int {
        $sourceLanguage = sanitize_key($sourceLanguage);
        $targetLanguage = sanitize_key($targetLanguage);

        if ($sourceLanguage === '' || $targetLanguage === '') {
            throw new RuntimeException(
                esc_html__('La langue source ou la langue cible est invalide.', 'samsam80-translation-assistant')
            );
        }

        $queue = get_option(self::QUEUE_OPTION, []);

        if (!is_array($queue)) {
            $queue = [];
        }

        /*
        * Le statut existant permet de savoir si un lot est déjà en cours
        * avant l’ajout des nouveaux articles.
        */
        $currentStatus = get_option(self::STATUS_OPTION, []);

        $batchAlreadyRunning = (
            !empty($queue)
            && is_array($currentStatus)
            && ($currentStatus['status'] ?? '') === 'running'
        );

        $added = 0;
        $addedPostIds = [];
        $allowedStatuses = [
            'draft',
            'publish',
            'inherit',
        ];

        if (!in_array($translationStatus, $allowedStatuses, true)) {
            $translationStatus = 'draft';
        }

        foreach ($postIds as $postId) {
            $postId = absint($postId);

            if ($postId <= 0 || !get_post($postId)) {
                continue;
            }

            /*
            * Éviter de placer deux fois le même article
            * pour la même combinaison de langues.
            */
            $alreadyQueued = false;

            foreach ($queue as $item) {
                if (
                    (int) ($item['post_id'] ?? 0) === $postId
                    && ($item['source_language'] ?? '') === $sourceLanguage
                    && ($item['target_language'] ?? '') === $targetLanguage
                ) {
                    $alreadyQueued = true;
                    break;
                }
            }

            if ($alreadyQueued) {
                continue;
            }

            $queue[] = [
                'post_id'         => $postId,
                'source_language' => $sourceLanguage,
                'target_language' => $targetLanguage,
                'status'          => 'pending',
                'translation_status' => $translationStatus,
                'automation_id'      => $automationId ? sanitize_key($automationId) : null,
                'attempts'        => 0,
                'created_at'      => current_time('mysql'),
                'last_error'      => '',
            ];

            $added++;
            $addedPostIds[] = $postId;
        }

        /*
        * Aucun nouvel article n’a été ajouté :
        * on ne touche ni à la file ni aux compteurs.
        */
        if ($added <= 0) {
            return 0;
        }

        update_option(
            self::QUEUE_OPTION,
            array_values($queue),
            false
        );

        if ($batchAlreadyRunning) {
            /*
            * Un lot est déjà en cours :
            * on ajoute les nouveaux articles au total actuel,
            * sans remettre completed et failed à zéro.
            */
            $currentStatus['status'] = 'running';

            $currentStatus['total'] =
                (int) ($currentStatus['total'] ?? 0) + $added;

            $currentStatus['completed'] =
                (int) ($currentStatus['completed'] ?? 0);

            $currentStatus['failed'] =
                (int) ($currentStatus['failed'] ?? 0);

            $currentStatus['message'] = sprintf(
                '%d article(s) supplémentaire(s) ajouté(s) à la file.',
                $added
            );

            $currentStatus['updated_at'] = current_time('mysql');

            update_option(
                self::STATUS_OPTION,
                $currentStatus,
                false
            );
        } else {
            /*
            * Nouveau lot :
            * on repart bien de 0 sur le nombre réellement ajouté.
            */
            update_option(
                self::STATUS_OPTION,
                [
                    'status'         => 'running',
                    'total'          => $added,
                    'completed'      => 0,
                    'failed'         => 0,
                    'message'        => sprintf(
                        '%d article(s) ajouté(s) à la file de traduction.',
                        $added
                    ),
                    'post_ids'       => $addedPostIds,
                    'started_at'     => current_time('mysql'),
                    'updated_at'     => current_time('mysql'),
                ],
                false
            );
        }

        $this->scheduleNext();

        return $added;
    }

    /**
     * Traite le prochain article de la file.
     */
    public function processNextTranslation(): void
    {
        /*
         * Empêche deux exécutions simultanées.
         */
        if ($this->isLocked()) {
            return;
        }

        $this->lock();

        try {
            $queue = get_option(self::QUEUE_OPTION, []);

            if (empty($queue) || !is_array($queue)) {
                return;
            }

            /*
             * On récupère le premier article,
             * puis on le retire temporairement de la file.
             */
            $item = array_shift($queue);

            update_option(
                self::QUEUE_OPTION,
                array_values($queue),
                false
            );

            $postId = absint($item['post_id'] ?? 0);

            $sourceLanguage = sanitize_key(
                $item['source_language'] ?? ''
            );

            $targetLanguage = sanitize_key(
                $item['target_language'] ?? ''
            );

            $translationStatus = sanitize_key(
                $item['translation_status'] ?? 'draft'
            );

            if ($postId <= 0) {
                throw new RuntimeException(
                    esc_html__('L’identifiant de l’article dans la file est invalide.', 'samsam80-translation-assistant')
                );
            }

            if ($sourceLanguage === '' || $targetLanguage === '') {
                throw new RuntimeException(
                    sprintf(
                        /* translators: %d: dynamic value. */
                        esc_html__('Les langues de l’article #%d sont invalides.', 'samsam80-translation-assistant'),
                        esc_html((string) $postId)
                    )
                );
            }

            $post = get_post($postId);

            if (!$post) {
                throw new RuntimeException(
                    sprintf(
                        /* translators: %d: dynamic value. */
                        esc_html__('L’article #%d est introuvable.', 'samsam80-translation-assistant'),
                        esc_html((string) $postId)
                    )
                );
            }

            $translator = new SAMSAM80_TA_Translator();

            /*
             * Cette méthode traduit et crée complètement l’article :
             * WPML, image, catégories et liens internes.
             */
            $translatedPostId = $translator->translateSinglePost(
                $post,
                $sourceLanguage,
                $targetLanguage,
                $translationStatus
            );

            $history = new SAMSAM80_TA_History();

            $executionType = !empty($item['automation_id'])
                ? 'automation'
                : 'manual';

            $automationId = !empty($item['automation_id'])
                ? sanitize_key($item['automation_id'])
                : null;

            $history->addSuccess(
                $postId,
                $translatedPostId,
                $sourceLanguage,
                $targetLanguage,
                $translationStatus ?? 'draft',
                $executionType,
                $automationId
            );

            $status = get_option(self::STATUS_OPTION, []);

            if (!is_array($status)) {
                $status = [];
            }

            $status['status'] = 'running';
            $status['completed'] = (int) ($status['completed'] ?? 0) + 1;
            $status['last_source_post_id'] = $postId;
            $status['last_translated_post_id'] = $translatedPostId;
            $status['message'] = sprintf(
                /* translators: %d: dynamic value. */
                __('Article #%d traduit avec succès.', 'samsam80-translation-assistant'),
                $postId
            );

            update_option(
                self::STATUS_OPTION,
                $status,
                false
            );

        } catch (Throwable $exception) {
            $this->handleFailure(
                $item ?? [],
                $exception
            );
        } finally {
            $this->unlock();

            /*
             * On vérifie s’il reste des articles.
             */
            $remainingQueue = get_option(
                self::QUEUE_OPTION,
                []
            );

            if (!empty($remainingQueue)) {
                $this->scheduleNext();
            } else {
                $status = get_option(self::STATUS_OPTION, []);

                if (!is_array($status)) {
                    $status = [];
                }

                $completed = (int) ($status['completed'] ?? 0);
                $failed = (int) ($status['failed'] ?? 0);
                $total = (int) ($status['total'] ?? 0);

                $status['status'] = 'completed';
                $status['message'] = sprintf(
                    /* translators: 1: dynamic value, 2: dynamic value, 3: dynamic value. */
                    __('Traductions terminées : %1$d article(s) traduit(s) sur %2$d. %3$d échec(s).', 'samsam80-translation-assistant'),
                    $completed,
                    $total,
                    $failed
                );

                update_option(
                    self::STATUS_OPTION,
                    $status,
                    false
                );
            }
        }
    }

    /**
     * Gère une traduction échouée.
     */
    private function handleFailure(
        array $item,
        Throwable $exception
    ): void {
        $postId = absint($item['post_id'] ?? 0);
        $attempts = absint($item['attempts'] ?? 0) + 1;

        /*
         * Maximum 3 tentatives.
         */
        if ($attempts >= 3) {
            $status = get_option(self::STATUS_OPTION, []);

            if (!is_array($status)) {
                $status = [];
            }

            $status['failed'] = (int) ($status['failed'] ?? 0) + 1;
            $status['message'] = sprintf(
                /* translators: 1: dynamic value, 2: dynamic value. */
                __('Échec définitif de l’article #%1$d : %2$s', 'samsam80-translation-assistant'),
                $postId,
                $exception->getMessage()
            );

            update_option(
                self::STATUS_OPTION,
                $status,
                false
            );

            $history = new SAMSAM80_TA_History();

            $history->addFailure(
                $postId,
                sanitize_key($item['source_language'] ?? ''),
                sanitize_key($item['target_language'] ?? ''),
                $exception->getMessage(),
                !empty($item['automation_id'])
                    ? 'automation'
                    : 'manual',
                !empty($item['automation_id'])
                    ? sanitize_key($item['automation_id'])
                    : null
            );

            return;
        }

        $item['attempts']   = $attempts;
        $item['status']     = 'pending';
        $item['last_error'] = $exception->getMessage();

        $queue = get_option(self::QUEUE_OPTION, []);

        if (!is_array($queue)) {
            $queue = [];
        }

        /*
         * L’article échoué est replacé à la fin.
         */
        $queue[] = $item;

        update_option(
            self::QUEUE_OPTION,
            array_values($queue),
            false
        );
    }

    /**
     * Programme la prochaine exécution.
     */
    private function scheduleNext(): void
    {
        if (wp_next_scheduled(self::CRON_HOOK)) {
            return;
        }

        wp_schedule_single_event(
            time() + 1,
            self::CRON_HOOK
        );
    }

    private function isLocked(): bool
    {
        $lockTime = (int) get_option(
            self::LOCK_OPTION,
            0
        );

        /*
         * Le verrou expire automatiquement après 5 minutes.
         */
        return $lockTime > 0
            && (time() - $lockTime) < 300;
    }

    private function lock(): void
    {
        update_option(
            self::LOCK_OPTION,
            time(),
            false
        );
    }

    private function unlock(): void
    {
        delete_option(self::LOCK_OPTION);
    }

    public function ensureQueueScheduled(): void
    {
        $queue = get_option(self::QUEUE_OPTION, []);

        if (
            !is_array($queue)
            || empty($queue)
            || wp_next_scheduled(self::CRON_HOOK)
        ) {
            return;
        }

        wp_schedule_single_event(
            time() + 1,
            self::CRON_HOOK
        );
    }

    /**
     * Retourne l’état actuel de la file.
     */
    public function getQueue(): array
    {
        $queue = get_option(self::QUEUE_OPTION, []);

        return is_array($queue)
            ? $queue
            : [];
    }

    /**
     * Vide complètement la file.
     */
    public function clearQueue(): void
    {
        delete_option(self::QUEUE_OPTION);
        delete_option(self::LOCK_OPTION);

        $timestamp = wp_next_scheduled(self::CRON_HOOK);

        if ($timestamp) {
            wp_unschedule_event(
                $timestamp,
                self::CRON_HOOK
            );
        }
    }
}
