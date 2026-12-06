<?php

if (!defined('ABSPATH')) {
    exit;
}
$samsam80_ta_faq_sections = [
    [
        'title' => __('Getting started', 'samsam80-translation-assistant'),
        'icon'  => 'dashicons-admin-settings',
        'items' => [
            [
                'question' => __('What does Translation Assistant require?', 'samsam80-translation-assistant'),
                'answer'   => __('Translation Assistant requires WordPress, WPML Multilingual CMS and your own OpenAI API key. The Premium add-on also requires an active Translation Assistant Premium license.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Do I need a ChatGPT Plus subscription?', 'samsam80-translation-assistant'),
                'answer'   => __('No. ChatGPT Plus is not required. Translation Assistant uses the OpenAI API, which is a separate service and requires an API key.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Is OpenAI usage included with Translation Assistant Premium?', 'samsam80-translation-assistant'),
                'answer'   => __('No. OpenAI API usage is billed separately by OpenAI. You use your own API key and remain in control of your OpenAI account and usage.', 'samsam80-translation-assistant'),
            ],
        ],
    ],
    [
        'title' => __('Translations', 'samsam80-translation-assistant'),
        'icon'  => 'dashicons-translation',
        'items' => [
            [
                'question' => __('Can I review translations before publishing them?', 'samsam80-translation-assistant'),
                'answer'   => __('Yes. Choose Draft as the translation status. This lets you review and edit the translated article before publishing it.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Can I translate a specific article by its WordPress ID?', 'samsam80-translation-assistant'),
                'answer'   => __('Yes. Choose Select by post or page IDs and enter one or more WordPress IDs of the source posts or pages.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Does Translation Assistant overwrite an existing WPML translation?', 'samsam80-translation-assistant'),
                'answer'   => __('No. Articles that already have a translation in the selected target language are skipped.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Why does Translation Assistant say that no article was found?', 'samsam80-translation-assistant'),
                'answer'   => __('Check that the source and target languages are different, that the article belongs to the selected source language, and that it does not already have a WPML translation in the target language.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Do translations continue if I close my browser?', 'samsam80-translation-assistant'),
                'answer'   => __('Yes. Once added to the queue, translations continue in the background even if you close your browser, as long as WordPress can run its scheduled tasks normally.', 'samsam80-translation-assistant'),
            ],
        ],
    ],
    [
        'title' => __('Free and Premium', 'samsam80-translation-assistant'),
        'icon'  => 'dashicons-star-filled',
        'items' => [
            [
                'question' => __('What does the separate Premium add-on provide?', 'samsam80-translation-assistant'),
                'answer'   => __('The WordPress.org edition supports manual and bulk queue translation. The separate Premium add-on provides scheduled automations and additional premium services.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('What does Translation Assistant Premium add?', 'samsam80-translation-assistant'),
                'answer'   => __('Premium adds scheduled automations and additional premium services. Bulk translation and full translation history are available in the WordPress.org edition.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Can I schedule automatic translations?', 'samsam80-translation-assistant'),
                'answer'   => __('Yes, with Translation Assistant Premium. Automations can periodically find untranslated content and add it to the translation queue.', 'samsam80-translation-assistant'),
            ],
        ],
    ],
    [
        'title' => __('Troubleshooting', 'samsam80-translation-assistant'),
        'icon'  => 'dashicons-sos',
        'items' => [
            [
                'question' => __('What should I check when a translation fails?', 'samsam80-translation-assistant'),
                'answer'   => __('Open Diagnostics and check WPML, the OpenAI connection and the plugin files. Diagnostics also checks whether WordPress can run the background tasks used for translations. The History page can show the error recorded for a failed translation.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Why can a translation remain pending?', 'samsam80-translation-assistant'),
                'answer'   => __('Pending articles are waiting for WordPress to process the translation queue in the background. If they stay pending for an unusually long time, run Diagnostics and check the background task status.', 'samsam80-translation-assistant'),
            ],
            [
                'question' => __('Which languages can I use?', 'samsam80-translation-assistant'),
                'answer'   => __('Translation Assistant uses the active languages configured in WPML. Translation quality can vary depending on the language pair, subject and source content.', 'samsam80-translation-assistant'),
            ],
        ],
    ],
];
?>

<div class="wrap sta-faq-page">
    <header class="sta-page-header">
        <div class="sta-page-heading">
            <div class="sta-page-icon">
                <img
                    src="<?php echo esc_url((defined('SAMSAM80_TA_IMAGES_URL') ? SAMSAM80_TA_IMAGES_URL : SAMSAM80_TA_PLUGIN_URL . 'assets/images/') . 'favicon.png'); ?>"
                    alt="<?php echo esc_attr__('Translation Assistant', 'samsam80-translation-assistant'); ?>"
                >
            </div>
            <div>
                <h1><?php echo esc_html__('Frequently asked questions', 'samsam80-translation-assistant'); ?></h1>
                <p><?php echo esc_html__('Find quick answers about installation, translations, Premium features and troubleshooting.', 'samsam80-translation-assistant'); ?></p>
            </div>
        </div>
        <a
            href="<?php echo esc_url(admin_url('admin.php?page=samsam80-ta-diagnostics')); ?>"
            class="button sta-header-button"
        >
            <span class="dashicons dashicons-admin-tools"></span>
            <?php echo esc_html__('Open diagnostics', 'samsam80-translation-assistant'); ?>
        </a>
    </header>

    <section class="sta-faq-intro">
        <div class="sta-faq-intro-icon">
            <span class="dashicons dashicons-lightbulb"></span>
        </div>
        <div>
            <h2><?php echo esc_html__('Before you start', 'samsam80-translation-assistant'); ?></h2>
            <p><?php echo esc_html__('For the best first test, configure WPML and your OpenAI API key, then create translations as drafts so you can review them before publication.', 'samsam80-translation-assistant'); ?></p>
        </div>
    </section>

    <div class="sta-faq-grid">
        <?php foreach ($samsam80_ta_faq_sections as $samsam80_ta_section): ?>
            <section class="sta-faq-section">
                <header class="sta-faq-section-header">
                    <span class="sta-faq-section-icon">
                        <span class="dashicons <?php echo esc_attr($samsam80_ta_section['icon']); ?>"></span>
                    </span>
                    <h2><?php echo esc_html($samsam80_ta_section['title']); ?></h2>
                </header>

                <div class="sta-faq-list">
                    <?php foreach ($samsam80_ta_section['items'] as $samsam80_ta_index => $samsam80_ta_item): ?>
                        <details class="sta-faq-item" <?php echo $samsam80_ta_index === 0 ? 'open' : ''; ?>>
                            <summary>
                                <span><?php echo esc_html($samsam80_ta_item['question']); ?></span>
                                <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
                            </summary>
                            <div class="sta-faq-answer">
                                <p><?php echo esc_html($samsam80_ta_item['answer']); ?></p>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <section class="sta-faq-help">
        <div>
            <span class="sta-faq-help-eyebrow"><?php echo esc_html__('Still need help?', 'samsam80-translation-assistant'); ?></span>
            <h2><?php echo esc_html__('Run Diagnostics before contacting support', 'samsam80-translation-assistant'); ?></h2>
            <p><?php echo esc_html__('Diagnostics checks the main requirements and gives you useful technical information when something is not working as expected.', 'samsam80-translation-assistant'); ?></p>
        </div>
        <a
            href="<?php echo esc_url(admin_url('admin.php?page=samsam80-ta-diagnostics')); ?>"
            class="button button-primary sta-button-primary"
        >
            <span class="dashicons dashicons-admin-tools"></span>
            <?php echo esc_html__('Run diagnostics', 'samsam80-translation-assistant'); ?>
        </a>
    </section>
</div>
