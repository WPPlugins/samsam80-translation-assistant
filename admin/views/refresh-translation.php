<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1><?php esc_html_e('Review translation update', 'samsam80-translation-assistant'); ?></h1>
    <p>
        <a href="<?php echo esc_url(get_edit_post_link($sourceId)); ?>"><?php echo esc_html(get_the_title($sourceId)); ?></a>
        (<?php echo esc_html(strtoupper($sourceLanguage)); ?>)
        →
        <a href="<?php echo esc_url(get_edit_post_link($targetId)); ?>"><?php echo esc_html(get_the_title($targetId)); ?></a>
        (<?php echo esc_html(strtoupper($targetLanguage)); ?>)
    </p>
    <p><?php esc_html_e('Updating replaces the translated title, content, excerpt and supported SEO fields. The translation keeps its URL and publication status.', 'samsam80-translation-assistant'); ?></p>
    <p><?php
        printf(
            /* translators: 1: model, 2: input tokens, 3: output tokens, 4: estimated USD cost. */
            esc_html__('Estimate for %1$s: %2$s input tokens, %3$s output tokens, $%4$s USD.', 'samsam80-translation-assistant'),
            esc_html($model),
            esc_html(number_format_i18n($inputTokens)),
            esc_html(number_format_i18n($outputTokens)),
            esc_html(number_format_i18n($cost, 6))
        );
    ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('samsam80_ta_refresh_' . $sourceId . '_' . $targetId . '_' . $snapshot); ?>
        <input type="hidden" name="action" value="samsam80_ta_refresh_translation">
        <input type="hidden" name="source_id" value="<?php echo esc_attr($sourceId); ?>">
        <input type="hidden" name="target_id" value="<?php echo esc_attr($targetId); ?>">
        <input type="hidden" name="snapshot" value="<?php echo esc_attr($snapshot); ?>">
        <?php submit_button(__('Confirm and update translation', 'samsam80-translation-assistant'), 'primary', 'submit', false); ?>
        <a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=' . $source->post_type)); ?>"><?php esc_html_e('Cancel', 'samsam80-translation-assistant'); ?></a>
    </form>
</div>
