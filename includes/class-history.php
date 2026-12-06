<?php

if (!defined('ABSPATH')) {
    exit;
}

class SAMSAM80_TA_History
{
    /*
     * Direct $wpdb access in this class is intentional: Translation Assistant
     * stores and reads its own history table, for which WordPress has no
     * higher-level CRUD API.
     */
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching

    private const TABLE_SUFFIX = 'samsam80_ta_translation_history';

    /**
     * Retourne le nom complet de la table.
     */
    public static function getTableName(): string
    {
        global $wpdb;

        return $wpdb->prefix . self::TABLE_SUFFIX;
    }

    /**
     * Crée ou met à jour la table lors de l’activation du plugin.
     */
    public static function createTable(): void
    {
        global $wpdb;

        $tableName = self::getTableName();
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "
            CREATE TABLE {$tableName} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                source_post_id BIGINT UNSIGNED NOT NULL,
                translated_post_id BIGINT UNSIGNED DEFAULT NULL,
                source_language VARCHAR(10) NOT NULL,
                target_language VARCHAR(10) NOT NULL,
                translation_status VARCHAR(20) NOT NULL DEFAULT 'draft',
                execution_type VARCHAR(20) NOT NULL DEFAULT 'manual',
                automation_id VARCHAR(100) DEFAULT NULL,
                status VARCHAR(20) NOT NULL,
                error_message TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY source_post_id (source_post_id),
                KEY translated_post_id (translated_post_id),
                KEY status (status),
                KEY created_at (created_at)
            ) {$charsetCollate};
        ";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta($sql);
    }

    /**
     * Enregistre une traduction réussie.
     */
    public function addSuccess(
        int $sourcePostId,
        int $translatedPostId,
        string $sourceLanguage,
        string $targetLanguage,
        string $translationStatus,
        string $executionType = 'manual',
        ?string $automationId = null
    ): void {
        global $wpdb;

        $wpdb->insert(
            self::getTableName(),
            [
                'source_post_id'     => $sourcePostId,
                'translated_post_id' => $translatedPostId,
                'source_language'    => sanitize_key($sourceLanguage),
                'target_language'    => sanitize_key($targetLanguage),
                'translation_status' => sanitize_key($translationStatus),
                'execution_type'     => sanitize_key($executionType),
                'automation_id'      => $automationId
                    ? sanitize_key($automationId)
                    : null,
                'status'             => 'success',
                'error_message'      => null,
                'created_at'         => current_time('mysql'),
            ],
            [
                '%d',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            ]
        );

    }

    /**
     * Enregistre une traduction en échec.
     */
    public function addFailure(
        int $sourcePostId,
        string $sourceLanguage,
        string $targetLanguage,
        string $errorMessage,
        string $executionType = 'manual',
        ?string $automationId = null
    ): void {
        global $wpdb;

        $wpdb->insert(
            self::getTableName(),
            [
                'source_post_id'     => $sourcePostId,
                'translated_post_id' => null,
                'source_language'    => sanitize_key($sourceLanguage),
                'target_language'    => sanitize_key($targetLanguage),
                'translation_status' => '',
                'execution_type'     => sanitize_key($executionType),
                'automation_id'      => $automationId
                    ? sanitize_key($automationId)
                    : null,
                'status'             => 'failed',
                'error_message'      => sanitize_textarea_field(
                    $errorMessage
                ),
                'created_at'         => current_time('mysql'),
            ]
        );

    }

    /**
     * Retourne les dernières opérations.
     */
    public function getRecent(int $limit = 10): array
    {
        global $wpdb;

        $limit = max(1, min(100, $limit));

        $tableName = self::getTableName();

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM %i
                ORDER BY id DESC
                LIMIT %d
                ",
                $tableName,
                $limit
            ),
            ARRAY_A
        );
    }

    public function getFailedSourceIds(string $targetLanguage): array
    {
        global $wpdb;

        $table = self::getTableName();
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT history.source_post_id
            FROM %i AS history
            INNER JOIN (
                SELECT MAX(id) AS latest_id
                FROM %i
                WHERE target_language = %s
                GROUP BY source_post_id
            ) AS latest ON latest.latest_id = history.id
            WHERE history.status = %s",
            $table,
            $table,
            $targetLanguage,
            'failed'
        ));

        return array_map('intval', $ids);
    }

    /**
     * Compte les traductions réussies.
     */
    public function countSuccess(): int
    {
        global $wpdb;

        $tableName = self::getTableName();

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM %i
                WHERE status = 'success'
                ",
                $tableName
            )
        );
    }

    /**
     * Compte les échecs.
     */
    public function countFailures(): int
    {
        global $wpdb;

        $tableName = self::getTableName();

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM %i
                WHERE status = 'failed'
                ",
                $tableName
            )
        );
    }

    /**
     * Retourne les statistiques globales de l'historique.
     *
     * Ces chiffres représentent la totalité de la table d’historique.
     */
    public function getStatistics(): array
    {
        global $wpdb;

        $tableName = self::getTableName();

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS success,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
                    SUM(CASE WHEN execution_type = 'automation' THEN 1 ELSE 0 END) AS automatic,
                    SUM(CASE WHEN execution_type <> 'automation' OR execution_type IS NULL THEN 1 ELSE 0 END) AS manual
                FROM %i
                ",
                $tableName
            ),
            ARRAY_A
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'success' => (int) ($row['success'] ?? 0),
            'failed' => (int) ($row['failed'] ?? 0),
            'automatic' => (int) ($row['automatic'] ?? 0),
            'manual' => (int) ($row['manual'] ?? 0),
        ];
    }

    public function search(array $filters = []): array
    {
        global $wpdb;

        $tableName = self::getTableName();

        $page = max(
            1,
            (int) ($filters['page'] ?? 1)
        );

        $perPage = max(
            1,
            min(
                100,
                (int) ($filters['per_page'] ?? 20)
            )
        );

        $status = sanitize_key(
            $filters['status'] ?? ''
        );

        if (!in_array($status, ['success', 'failed'], true)) {
            $status = '';
        }

        $executionType = sanitize_key(
            $filters['execution_type'] ?? ''
        );

        if (!in_array($executionType, ['manual', 'automation'], true)) {
            $executionType = '';
        }

        $targetLanguage = sanitize_key(
            $filters['target_language'] ?? ''
        );

        $search = sanitize_text_field(
            $filters['search'] ?? ''
        );

        $historyMaxItems = 0;

        if ($historyMaxItems > 0) {
            $historyMaxItems = max(
                1,
                min(1000, $historyMaxItems)
            );
        }

        $recentLimit = $historyMaxItems > 0
            ? $historyMaxItems
            : 1;

        $like = $search !== ''
            ? '%' . $wpdb->esc_like($search) . '%'
            : '';

        $offset = ($page - 1) * $perPage;

        /*
         * Keep the SQL templates literal so WordPress/Plugin Check can
         * statically verify every placeholder passed to $wpdb->prepare().
         */
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $total = (int) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM %i history

                LEFT JOIN %i source_post
                    ON source_post.ID = history.source_post_id

                LEFT JOIN %i translated_post
                    ON translated_post.ID = history.translated_post_id

                LEFT JOIN (
                    SELECT id
                    FROM %i
                    ORDER BY id DESC
                    LIMIT %d
                ) recent_history
                    ON recent_history.id = history.id

                WHERE
                    (%d = 0 OR recent_history.id IS NOT NULL)

                    AND (%s = '' OR history.status = %s)

                    AND (
                        %s = ''
                        OR history.execution_type = %s
                    )

                    AND (
                        %s = ''
                        OR history.target_language = %s
                    )

                    AND (
                        %s = ''
                        OR source_post.post_title LIKE %s
                        OR translated_post.post_title LIKE %s
                        OR CAST(history.source_post_id AS CHAR) LIKE %s
                        OR CAST(history.translated_post_id AS CHAR) LIKE %s
                    )
                ",
                $tableName,
                $wpdb->posts,
                $wpdb->posts,
                $tableName,
                $recentLimit,
                $historyMaxItems,
                $status,
                $status,
                $executionType,
                $executionType,
                $targetLanguage,
                $targetLanguage,
                $search,
                $like,
                $like,
                $like,
                $like
            )
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $items = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT
                    history.*,
                    source_post.post_title AS source_title,
                    translated_post.post_title AS translated_title

                FROM %i history

                LEFT JOIN %i source_post
                    ON source_post.ID = history.source_post_id

                LEFT JOIN %i translated_post
                    ON translated_post.ID = history.translated_post_id

                LEFT JOIN (
                    SELECT id
                    FROM %i
                    ORDER BY id DESC
                    LIMIT %d
                ) recent_history
                    ON recent_history.id = history.id

                WHERE
                    (%d = 0 OR recent_history.id IS NOT NULL)

                    AND (%s = '' OR history.status = %s)

                    AND (
                        %s = ''
                        OR history.execution_type = %s
                    )

                    AND (
                        %s = ''
                        OR history.target_language = %s
                    )

                    AND (
                        %s = ''
                        OR source_post.post_title LIKE %s
                        OR translated_post.post_title LIKE %s
                        OR CAST(history.source_post_id AS CHAR) LIKE %s
                        OR CAST(history.translated_post_id AS CHAR) LIKE %s
                    )

                ORDER BY history.id DESC
                LIMIT %d
                OFFSET %d
                ",
                $tableName,
                $wpdb->posts,
                $wpdb->posts,
                $tableName,
                $recentLimit,
                $historyMaxItems,
                $status,
                $status,
                $executionType,
                $executionType,
                $targetLanguage,
                $targetLanguage,
                $search,
                $like,
                $like,
                $like,
                $like,
                $perPage,
                $offset
            ),
            ARRAY_A
        );

        return [
            'items' => is_array($items) ? $items : [],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(
                1,
                (int) ceil(
                    $total / $perPage
                )
            ),
        ];
    }
}