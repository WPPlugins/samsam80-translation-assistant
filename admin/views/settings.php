<?php

if (!defined('ABSPATH')) {
    exit;
}
$samsam80_ta_options = get_option('samsam80_ta_settings', []);

if (!is_array($samsam80_ta_options)) {
    $samsam80_ta_options = [];
}

/*
 * Réglages actuels.
 */
$samsam80_ta_api_key = (string) ($samsam80_ta_options['api_key'] ?? '');

$samsam80_ta_model = sanitize_text_field(
    $samsam80_ta_options['model'] ?? 'gpt-5-mini'
);

$samsam80_ta_source_language = sanitize_key(
    $samsam80_ta_options['source_language'] ?? 'fr'
);

$samsam80_ta_target_language = sanitize_key(
    $samsam80_ta_options['target_language'] ?? 'en'
);

$samsam80_ta_selection_mode = sanitize_key(
    $samsam80_ta_options['selection_mode'] ?? 'automatic'
);

if (!in_array($samsam80_ta_selection_mode, ['automatic', 'ids'], true)) {
    $samsam80_ta_selection_mode = 'automatic';
}

$samsam80_ta_post_ids_value = sanitize_textarea_field(
    $samsam80_ta_options['post_ids'] ?? ''
);

if (!empty($selectedPostIds)) {
    $samsam80_ta_selection_mode = 'ids';
    $samsam80_ta_post_ids_value = implode(', ', $selectedPostIds);
    $samsam80_ta_first_post = get_post(reset($selectedPostIds));
    if ($samsam80_ta_first_post && current_user_can('edit_post', $samsam80_ta_first_post->ID)) {
        $samsam80_ta_selected_language = apply_filters('wpml_element_language_code', null, [ // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
            'element_id' => $samsam80_ta_first_post->ID,
            'element_type' => $samsam80_ta_first_post->post_type,
        ]);
        if (is_string($samsam80_ta_selected_language) && $samsam80_ta_selected_language !== '') {
            $samsam80_ta_source_language = sanitize_key($samsam80_ta_selected_language);
        }
    }
}

$samsam80_ta_limit = max(
    1,
    min(
        100,
        (int) ($samsam80_ta_options['limit'] ?? 1)
    )
);


$samsam80_ta_translation_status = sanitize_key(
    $samsam80_ta_options['translation_status'] ?? 'draft'
);

/*
 * Langues actives dans WPML.
 */
$samsam80_ta_languages = apply_filters(
    'wpml_active_languages', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official WPML hook.
    null,
    [
        'skip_missing' => 0,
        'orderby'      => 'name',
    ]
);

if (!is_array($samsam80_ta_languages)) {
    $samsam80_ta_languages = [];
}

if (!empty($selectedTargetLanguage) && isset($samsam80_ta_languages[$selectedTargetLanguage])) {
    $samsam80_ta_target_language = $selectedTargetLanguage;
}

/*
 * Anciennes notifications éventuelles.
 */
/*
 * Read-only legacy notification parameters. They do not perform an action
 * or modify plugin data, so nonce verification is not applicable.
 */
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$samsam80_ta_legacy_status = isset($_GET['samsam80_ta_status'])
    ? sanitize_key(wp_unslash($_GET['samsam80_ta_status']))
    : '';

$samsam80_ta_legacy_message = isset($_GET['message'])
    ? sanitize_text_field(wp_unslash($_GET['message']))
    : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

?>

<div class="wrap sta-translation-page">

    <header class="sta-page-header">

        <div class="sta-page-heading">

            <div class="sta-page-icon">
                <img
                    src="<?php echo esc_url(
                        SAMSAM80_TA_IMAGES_URL . 'favicon.png'
                    ); ?>"
                    alt="<?php echo esc_attr__(
                        'Translation Assistant',
                        'samsam80-translation-assistant'
                    ); ?>"
                >
            </div>

            <div>
                <h1>
                    <?php
                    echo esc_html__(
                        'Translation',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </h1>

                <p>
                    <?php
                    echo esc_html__(
                        'Configure and launch AI-powered translations for your WordPress articles.',
                        'samsam80-translation-assistant'
                    );
                    ?>
                </p>
            </div>

        </div>

        <a
            href="<?php echo esc_url(
                admin_url('admin.php?page=samsam80-ta-history')
            ); ?>"
            class="button sta-header-button"
        >
            <span class="dashicons dashicons-backup"></span>

            <?php
            echo esc_html__(
                'View translation history',
                'samsam80-translation-assistant'
            );
            ?>
        </a>

    </header>

    <?php if ($samsam80_ta_legacy_status === 'success'): ?>

        <div class="notice notice-success is-dismissible">
            <p>
                <?php
                echo esc_html__(
                    'Connection to OpenAI successful.',
                    'samsam80-translation-assistant'
                );
                ?>
            </p>
        </div>

    <?php elseif (
        $samsam80_ta_legacy_status === 'error'
        && $samsam80_ta_legacy_message !== ''
    ): ?>

        <div class="notice notice-error is-dismissible">
            <p><?php echo esc_html($samsam80_ta_legacy_message); ?></p>
        </div>

    <?php endif; ?>

    <form
        method="post"
        action="options.php"
        class="sta-settings-form"
    >

        <?php settings_fields('samsam80_ta_settings'); ?>

        <div class="sta-translation-layout">

            <main class="sta-translation-main">

                <section class="sta-settings-card">

                    <header class="sta-card-header">

                        <div class="sta-card-heading">

                            <span class="sta-card-icon sta-card-icon-blue">
                                <span class="dashicons dashicons-admin-network"></span>
                            </span>

                            <div>
                                <h2>
                                    <?php
                                    echo esc_html__(
                                        'AI configuration',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </h2>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Configure the OpenAI connection used to translate your articles.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                        </div>

                        <span class="sta-required-badge">
                            <?php
                            echo esc_html__(
                                'Required',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </span>

                    </header>

                    <div class="sta-card-body">

                        <div class="sta-form-field">

                            <div class="sta-field-label">
                                <label for="samsam80-ta-api-key">
                                    <?php
                                    echo esc_html__(
                                        'OpenAI API key',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </label>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Your key is used to send article content to OpenAI.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                            <div class="sta-field-control">

                                <div class="sta-password-field">

                                    <input
                                        id="samsam80-ta-api-key"
                                        type="password"
                                        name="samsam80_ta_settings[api_key]"
                                        value="<?php echo esc_attr($samsam80_ta_api_key); ?>"
                                        autocomplete="off"
                                        class="regular-text"
                                        placeholder="<?php
                                        echo esc_attr__(
                                            'sk-proj-…',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>"
                                    >

                                    <button
                                        type="button"
                                        class="button sta-toggle-password"
                                        data-target="samsam80-ta-api-key"
                                        aria-label="<?php
                                        echo esc_attr__(
                                            'Show or hide the API key',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>"
                                    >
                                        <span class="dashicons dashicons-visibility"></span>
                                    </button>

                                </div>

                                <div class="sta-field-actions">

                                    <button
                                        type="button"
                                        id="samsam80-ta-test-connection"
                                        class="button sta-button-outline"
                                    >
                                        <span class="dashicons dashicons-admin-links"></span>

                                        <?php
                                        echo esc_html__(
                                            'Test connection',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </button>

                                    <div id="samsam80-ta-result"></div>

                                </div>

                            </div>

                        </div>

                        <div class="sta-form-field">

                            <div class="sta-field-label">
                                <label for="samsam80-ta-model">
                                    <?php
                                    echo esc_html__(
                                        'OpenAI model',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </label>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Choose the model used to generate translations.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                            <div class="sta-field-control">

                                <select
                                    id="samsam80-ta-model"
                                    name="samsam80_ta_settings[model]"
                                >
                                    <option
                                        value="gpt-5"
                                        <?php selected($samsam80_ta_model, 'gpt-5'); ?>
                                    >
                                        GPT-5
                                    </option>

                                    <option
                                        value="gpt-5-mini"
                                        <?php selected(
                                            $samsam80_ta_model,
                                            'gpt-5-mini'
                                        ); ?>
                                    >
                                        GPT-5 Mini
                                    </option>
                                </select>

                                <p class="description">
                                    <?php
                                    echo esc_html__(
                                        'GPT-5 Mini is generally faster and less expensive.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>

                            </div>

                        </div>

                    </div>

                </section>

                <section class="sta-settings-card">

                    <header class="sta-card-header">

                        <div class="sta-card-heading">

                            <span class="sta-card-icon sta-card-icon-purple">
                                <span class="dashicons dashicons-translation"></span>
                            </span>

                            <div>
                                <h2>
                                    <?php
                                    echo esc_html__(
                                        'Languages and publication',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </h2>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Choose the translation direction and the status of the generated articles.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                        </div>

                    </header>

                    <div class="sta-card-body">

                        <div class="sta-language-grid">

                            <div class="sta-language-field">

                                <label for="samsam80-ta-source-language">
                                    <?php
                                    echo esc_html__(
                                        'Source language',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </label>

                                <select
                                    id="samsam80-ta-source-language"
                                    name="samsam80_ta_settings[source_language]"
                                >

                                    <?php foreach ($samsam80_ta_languages as $samsam80_ta_language): ?>

                                        <?php
                                        $samsam80_ta_language_code = sanitize_key(
                                            $samsam80_ta_language['code'] ?? ''
                                        );

                                        $samsam80_ta_language_name = sanitize_text_field(
                                            $samsam80_ta_language['native_name']
                                            ?? strtoupper($samsam80_ta_language_code)
                                        );
                                        ?>

                                        <option
                                            value="<?php echo esc_attr(
                                                $samsam80_ta_language_code
                                            ); ?>"
                                            <?php selected(
                                                $samsam80_ta_source_language,
                                                $samsam80_ta_language_code
                                            ); ?>
                                        >
                                            <?php echo esc_html(
                                                $samsam80_ta_language_name
                                            ); ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="sta-language-arrow">
                                <span class="dashicons dashicons-arrow-right-alt"></span>
                            </div>

                            <div class="sta-language-field">

                                <label for="samsam80-ta-target-language">
                                    <?php
                                    echo esc_html__(
                                        'Target language',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </label>

                                <select
                                    id="samsam80-ta-target-language"
                                    name="samsam80_ta_settings[target_language]"
                                >

                                    <?php foreach ($samsam80_ta_languages as $samsam80_ta_language): ?>

                                        <?php
                                        $samsam80_ta_language_code = sanitize_key(
                                            $samsam80_ta_language['code'] ?? ''
                                        );

                                        $samsam80_ta_language_name = sanitize_text_field(
                                            $samsam80_ta_language['native_name']
                                            ?? strtoupper($samsam80_ta_language_code)
                                        );
                                        ?>

                                        <option
                                            value="<?php echo esc_attr(
                                                $samsam80_ta_language_code
                                            ); ?>"
                                            <?php selected(
                                                $samsam80_ta_target_language,
                                                $samsam80_ta_language_code
                                            ); ?>
                                        >
                                            <?php echo esc_html(
                                                $samsam80_ta_language_name
                                            ); ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                                <details>
                                    <summary><?php esc_html_e('Additional target languages for this run', 'samsam80-translation-assistant'); ?></summary>
                                    <?php foreach ($samsam80_ta_languages as $samsam80_ta_language) : ?>
                                        <?php $samsam80_ta_code = sanitize_key($samsam80_ta_language['code'] ?? ''); ?>
                                        <label>
                                            <input type="checkbox" class="sta-extra-target" value="<?php echo esc_attr($samsam80_ta_code); ?>">
                                            <?php echo esc_html($samsam80_ta_language['native_name'] ?? $samsam80_ta_code); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </details>

                            </div>

                        </div>

                        <div class="sta-form-field sta-form-field-border">

                            <div class="sta-field-label">
                                <label for="samsam80-ta-translation-status">
                                    <?php
                                    echo esc_html__(
                                        'Translation status',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </label>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Choose whether translated articles are published immediately or saved for review.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                            <div class="sta-field-control">

                                <select
                                    id="samsam80-ta-translation-status"
                                    name="samsam80_ta_settings[translation_status]"
                                >
                                    <option
                                        value="draft"
                                        <?php selected(
                                            $samsam80_ta_translation_status,
                                            'draft'
                                        ); ?>
                                    >
                                        <?php
                                        echo esc_html__(
                                            'Draft',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </option>

                                    <option
                                        value="publish"
                                        <?php selected(
                                            $samsam80_ta_translation_status,
                                            'publish'
                                        ); ?>
                                    >
                                        <?php
                                        echo esc_html__(
                                            'Published',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </option>

                                    <option
                                        value="inherit"
                                        <?php selected(
                                            $samsam80_ta_translation_status,
                                            'inherit'
                                        ); ?>
                                    >
                                        <?php
                                        echo esc_html__(
                                            'Same status as source article',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </option>
                                </select>

                                <div class="sta-inline-tip">
                                    <span class="dashicons dashicons-info-outline"></span>

                                    <span>
                                        <?php
                                        echo esc_html__(
                                            'Draft is recommended for your first translations.',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </span>
                                </div>

                            </div>

                        </div>

                    </div>

                </section>

                <section class="sta-settings-card">

                    <header class="sta-card-header">

                        <div class="sta-card-heading">

                            <span class="sta-card-icon sta-card-icon-green">
                                <span class="dashicons dashicons-filter"></span>
                            </span>

                            <div>
                                <h2>
                                    <?php
                                    echo esc_html__(
                                        'Article selection',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </h2>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Choose how Translation Assistant selects articles to translate.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                        </div>

                    </header>

                    <div class="sta-card-body">

                        <div class="sta-selection-options">

                            <label
                                class="sta-selection-card <?php
                                echo $samsam80_ta_selection_mode === 'automatic'
                                    ? 'is-selected'
                                    : '';
                                ?>"
                            >

                                <input
                                    type="radio"
                                    name="samsam80_ta_settings[selection_mode]"
                                    value="automatic"
                                    <?php checked(
                                        $samsam80_ta_selection_mode,
                                        'automatic'
                                    ); ?>
                                >

                                <span class="sta-selection-radio"></span>

                                <span class="sta-selection-icon">
                                    <span class="dashicons dashicons-update"></span>
                                </span>

                                <span class="sta-selection-content">
                                    <strong>
                                        <?php
                                        echo esc_html__(
                                            'Automatic selection',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </strong>

                                    <span>
                                        <?php
                                        echo esc_html__(
                                            'Select the next untranslated WordPress articles automatically.',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </span>
                                </span>

                            </label>

                            <label
                                class="sta-selection-card <?php
                                echo $samsam80_ta_selection_mode === 'ids'
                                    ? 'is-selected'
                                    : '';
                                ?>"
                            >

                                <input
                                    type="radio"
                                    name="samsam80_ta_settings[selection_mode]"
                                    value="ids"
                                    <?php checked(
                                        $samsam80_ta_selection_mode,
                                        'ids'
                                    ); ?>
                                >

                                <span class="sta-selection-radio"></span>

                                <span class="sta-selection-icon">
                                    <span class="dashicons dashicons-editor-ol"></span>
                                </span>

                                <span class="sta-selection-content">
                                    <strong>
                                        <?php
                                        echo esc_html__(
                                            'Select by post or page IDs',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </strong>

                                    <span>
                                        <?php
                                        echo esc_html__(
                                            'Translate only the posts or pages whose WordPress IDs you provide.',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>
                                    </span>
                                </span>

                            </label>

                        </div>

                        <div
                            id="sta-post-ids-section"
                            class="sta-ids-section <?php
                            echo $samsam80_ta_selection_mode !== 'ids'
                                ? 'is-hidden'
                                : '';
                            ?>"
                        >

                            <label for="samsam80-ta-post-ids">
                                <?php
                                echo esc_html__(
                                    'Post or page IDs',
                                    'samsam80-translation-assistant'
                                );
                                ?>
                            </label>

                            <textarea
                                id="samsam80-ta-post-ids"
                                name="samsam80_ta_settings[post_ids]"
                                rows="5"
                                placeholder="<?php
                                echo esc_attr__('Example: 125, 348, 912', 'samsam80-translation-assistant');
                                ?>"
                            ><?php echo esc_textarea($samsam80_ta_post_ids_value); ?></textarea>

                            <p class="description">
                                <?php
                                echo esc_html__('Separate IDs with commas, spaces, semicolons or line breaks.', 'samsam80-translation-assistant');
                                ?>
                            </p>

                        </div>

                        <div class="sta-form-field sta-form-field-border">

                            <div class="sta-field-label">
                                <label for="samsam80-ta-limit">
                                    <?php
                                    echo esc_html__(
                                        'Articles per batch',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </label>

                                <p>
                                    <?php
                                    echo esc_html__(
                                        'Maximum number of articles added to the translation queue.',
                                        'samsam80-translation-assistant'
                                    );
                                    ?>
                                </p>
                            </div>

                            <div class="sta-field-control">

                                <div class="sta-number-control">

                                    <button
                                        type="button"
                                        class="sta-number-button"
                                        data-action="decrease"
                                        aria-label="<?php
                                        echo esc_attr__(
                                            'Decrease',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>"
                                    >
                                        −
                                    </button>

                                    <input
                                        id="samsam80-ta-limit"
                                        type="number"
                                        name="samsam80_ta_settings[limit]"
                                        value="<?php echo esc_attr(
                                            (string) $samsam80_ta_limit
                                        ); ?>"
                                        min="1"
                                        max="100"
                                    >

                                    <button
                                        type="button"
                                        class="sta-number-button"
                                        data-action="increase"
                                        aria-label="<?php
                                        echo esc_attr__(
                                            'Increase',
                                            'samsam80-translation-assistant'
                                        );
                                        ?>"
                                    >
                                        +
                                    </button>

                                </div>

                            </div>

                        </div>

                    </div>

                </section>

                <div class="sta-save-bar">

                    <div>
                        <strong>
                            <?php
                            echo esc_html__(
                                'Save your configuration',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </strong>

                        <span>
                            <?php
                            echo esc_html__(
                                'These settings will be used for manual translation launches.',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </span>
                    </div>

                    <?php
                    submit_button(
                        __(
                            'Save settings',
                            'samsam80-translation-assistant'
                        ),
                        'primary',
                        'submit',
                        false,
                        [
                            'class' => 'button button-primary sta-save-button',
                        ]
                    );
                    ?>

                </div>

            </main>

            <aside class="sta-translation-sidebar">

                <section class="sta-launch-card">

                    <div class="sta-launch-icon">
                        <span class="dashicons dashicons-controls-play"></span>
                    </div>

                    <h2>
                        <?php
                        echo esc_html__(
                            'Launch translations',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </h2>

                    <p>
                        <?php
                        echo esc_html__(
                            'Articles are added to the WP-Cron queue and translated one by one in the background.',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </p>

                    <div class="sta-launch-summary">

                        <div>
                            <span>
                                <?php
                                echo esc_html__(
                                    'Direction',
                                    'samsam80-translation-assistant'
                                );
                                ?>
                            </span>

                            <strong id="sta-direction-summary">
                                <?php
                                echo esc_html(
                                    strtoupper($samsam80_ta_source_language)
                                    . ' → '
                                    . strtoupper($samsam80_ta_target_language)
                                );
                                ?>
                            </strong>
                        </div>

                        <div>
                            <span>
                                <?php
                                echo esc_html__(
                                    'Maximum',
                                    'samsam80-translation-assistant'
                                );
                                ?>
                            </span>

                            <strong id="sta-limit-summary">
                                <?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %d: number of articles. */
                                        _n(
                                            '%d article',
                                            '%d articles',
                                            $samsam80_ta_limit,
                                            'samsam80-translation-assistant'
                                        ),
                                        $samsam80_ta_limit
                                    )
                                );
                                ?>
                            </strong>
                        </div>

                        <div>
                            <span>
                                <?php
                                echo esc_html__(
                                    'Publication',
                                    'samsam80-translation-assistant'
                                );
                                ?>
                            </span>

                            <strong id="sta-status-summary">
                                <?php
                                echo esc_html(
                                    $samsam80_ta_translation_status === 'publish'
                                        ? __('Published', 'samsam80-translation-assistant')
                                        : (
                                            $samsam80_ta_translation_status === 'inherit'
                                                ? __(
                                                    'Same as source',
                                                    'samsam80-translation-assistant'
                                                )
                                                : __('Draft', 'samsam80-translation-assistant')
                                        )
                                );
                                ?>
                            </strong>
                        </div>

                    </div>

                    <button
                        type="button"
                        id="samsam80-ta-test-translation"
                        class="button button-primary sta-launch-button"
                    >
                        <span class="dashicons dashicons-translation"></span>

                        <?php
                        echo esc_html__(
                            'Start translations',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </button>

                    <div
                        id="samsam80-ta-translation-queue-result"
                        class="sta-translation-feedback"
                        aria-live="polite"
                    ></div>

                    <div
                        id="samsam80-ta-translation-status-result"
                        class="sta-translation-feedback"
                        aria-live="polite"
                    ></div>

                </section>

                <section class="sta-help-card">

                    <h3>
                        <span class="dashicons dashicons-lightbulb"></span>

                        <?php
                        echo esc_html__(
                            'Before you start',
                            'samsam80-translation-assistant'
                        );
                        ?>
                    </h3>

                    <ul>
                        <li>
                            <?php
                            echo esc_html__(
                                'Check that WPML is active and configured.',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </li>

                        <li>
                            <?php
                            echo esc_html__(
                                'Test your OpenAI connection.',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </li>

                        <li>
                            <?php
                            echo esc_html__(
                                'Use Draft status for your first tests.',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </li>

                        <li>
                            <?php
                            echo esc_html__(
                                'Review translated articles before publishing.',
                                'samsam80-translation-assistant'
                            );
                            ?>
                        </li>
                    </ul>

                </section>

            </aside>

        </div>

    </form>

</div>

