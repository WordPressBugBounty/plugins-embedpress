<?php
/*
 * Dashboard "Getting started" card: a video guide, the three steps to a first
 * embed for each editor, and a short Pro upsell.
 */

if (!defined('ABSPATH')) {
    exit;
}

$ep_start_shortcode_url = admin_url('admin.php?page=embedpress&page_type=shortcode');

$ep_start_editors = [
    'gutenberg' => [
        'label' => __('Gutenberg', 'embedpress'),
        'doc'   => 'https://embedpress.com/blog/embed-any-type-of-content-in-gutenberg/',
        'steps' => [
            ['title' => __('Add the block', 'embedpress'), 'text' => __('Type "/" and pick EmbedPress.', 'embedpress')],
            ['title' => __('Paste your link', 'embedpress'), 'text' => __('Or upload a file in the block.', 'embedpress')],
            ['title' => __('Publish', 'embedpress'), 'text' => __('Your embed is live.', 'embedpress')],
        ],
    ],
    'elementor' => [
        'label' => __('Elementor', 'embedpress'),
        'doc'   => 'https://embedpress.com/docs/embedpress-with-elementor/',
        'steps' => [
            ['title' => __('Add the widget', 'embedpress'), 'text' => __('Find EmbedPress, drag it in.', 'embedpress')],
            ['title' => __('Paste your link', 'embedpress'), 'text' => __('Or upload a file in the panel.', 'embedpress')],
            ['title' => __('Publish', 'embedpress'), 'text' => __('Your embed is live.', 'embedpress')],
        ],
    ],
    'shortcode' => [
        'label' => __('Shortcode', 'embedpress'),
        'doc'   => 'https://embedpress.com/docs/how-to-use-embedpress-shortcodes-for-page-builders',
        'steps' => [
            ['title' => __('Open Shortcode', 'embedpress'), 'text' => __('Go to the Shortcode page.', 'embedpress'), 'url' => $ep_start_shortcode_url],
            ['title' => __('Generate it', 'embedpress'), 'text' => __('Paste a link, copy the code.', 'embedpress')],
            ['title' => __('Place it', 'embedpress'), 'text' => __('Use it in any page builder.', 'embedpress')],
        ],
    ],
];

$ep_start_features = [
    __('Custom logo', 'embedpress'),
    __('Custom ads', 'embedpress'),
    __('Content lock', 'embedpress'),
    __('Lazy loading', 'embedpress'),
    __('PDF controls', 'embedpress'),
    __('Playback controls', 'embedpress'),
];
?>
<section class="ep-start" aria-labelledby="ep-start-title">
    <button type="button" class="ep-start__video" data-video-url="https://www.youtube.com/embed/a0PjF7_vuGg?autoplay=1">
        <span class="ep-start__video-thumb">
            <img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/hub-intro-video-wide.svg'); ?>" alt="">
            <span class="ep-start__video-play" aria-hidden="true">
                <svg width="12" height="14" viewBox="0 0 14 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.6 6.27c1.33.77 1.33 2.69 0 3.46L3 15.27C1.67 16.04 0 15.08 0 13.54V2.46C0 .92 1.67-.04 3 .73l9.6 5.54Z" fill="currentColor"/></svg>
            </span>
        </span>
        <span class="ep-start__video-title"><?php esc_html_e('Watch the walkthrough', 'embedpress'); ?></span>
        <span class="ep-start__video-sub"><?php esc_html_e('See all 3 steps in action', 'embedpress'); ?></span>
    </button>

    <div class="ep-start__main">
        <div class="ep-start__head">
            <h2 class="ep-start__title" id="ep-start-title"><?php esc_html_e('Ready to publish your first embed?', 'embedpress'); ?></h2>
            <div class="ep-start__tabs" role="tablist" aria-label="<?php esc_attr_e('Choose your editor', 'embedpress'); ?>">
                <?php $ep_first = true; foreach ($ep_start_editors as $ep_key => $ep_editor) : ?>
                    <button type="button" class="ep-start__tab<?php echo $ep_first ? ' is-active' : ''; ?>" role="tab" id="ep-start-tab-<?php echo esc_attr($ep_key); ?>" aria-controls="ep-start-panel-<?php echo esc_attr($ep_key); ?>" aria-selected="<?php echo $ep_first ? 'true' : 'false'; ?>" tabindex="<?php echo $ep_first ? '0' : '-1'; ?>"><?php echo esc_html($ep_editor['label']); ?></button>
                <?php $ep_first = false; endforeach; ?>
            </div>
        </div>

        <?php $ep_first = true; foreach ($ep_start_editors as $ep_key => $ep_editor) : ?>
            <div class="ep-start__panel" role="tabpanel" id="ep-start-panel-<?php echo esc_attr($ep_key); ?>" aria-labelledby="ep-start-tab-<?php echo esc_attr($ep_key); ?>"<?php echo $ep_first ? '' : ' hidden'; ?>>
                <ol class="ep-start__steps">
                    <?php foreach ($ep_editor['steps'] as $ep_i => $ep_step) : ?>
                        <li class="ep-start__step">
                            <span class="ep-start__step-num" aria-hidden="true"><?php echo esc_html($ep_i + 1); ?></span>
                            <span class="ep-start__step-body">
                                <span class="ep-start__step-title">
                                    <?php if (!empty($ep_step['url'])) : ?>
                                        <a href="<?php echo esc_url($ep_step['url']); ?>"><?php echo esc_html($ep_step['title']); ?></a>
                                    <?php else : ?>
                                        <?php echo esc_html($ep_step['title']); ?>
                                    <?php endif; ?>
                                </span>
                                <span class="ep-start__step-text"><?php echo esc_html($ep_step['text']); ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <a class="ep-start__doc" href="<?php echo esc_url($ep_editor['doc']); ?>" target="_blank" rel="noopener"><?php
                    /* translators: %s: editor name, e.g. Gutenberg */
                    echo esc_html(sprintf(__('Read the %s guide', 'embedpress'), $ep_editor['label']));
                ?></a>
            </div>
        <?php $ep_first = false; endforeach; ?>
    </div>

    <aside class="ep-start__pro">
        <span class="ep-start__pro-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 7 4.5 4L12 4l5.5 7L22 7l-2 12H4L2 7Z"/></svg>
            <?php esc_html_e('Unlock more with Pro', 'embedpress'); ?>
        </span>
        <ul class="ep-start__pro-list">
            <?php foreach ($ep_start_features as $ep_feature) : ?>
                <li><?php echo esc_html($ep_feature); ?></li>
            <?php endforeach; ?>
        </ul>
        <a class="ep-start__pro-btn" href="<?php echo esc_url('https://embedpress.com/embedpress-free-vs-pro/'); ?>" target="_blank" rel="noopener"><?php esc_html_e('Compare Free vs Premium', 'embedpress'); ?></a>
    </aside>
</section>
