<?php
/*
 * It will be customzed for OpenSea
 *  All undefined vars comes from 'render_settings_page' method
 *  */

$personal_token_url = 'https://www.instagram.com/oauth/authorize?app_id=2250628018456167&redirect_uri=https://api.embedpress.com/instagram.php&response_type=code&scope=user_profile,user_media&state=' . admin_url('admin.php');

$business_token_url = 'https://www.facebook.com/dialog/oauth?client_id=928673724899905&redirect_uri=https://api.embedpress.com/facebook.php&response_type=code&scope=pages_show_list,instagram_basic,instagram_manage_comments,instagram_manage_insights,pages_read_engagement&state=' . admin_url('admin.php') . '&user_id=5511';

$personal_data = !empty(get_option('ep_instagram_account_data')) ? get_option('ep_instagram_account_data') : [];

$business_data = !empty(get_option('ep_instagram_account_data')) ? get_option('ep_instagram_account_data') : [];

$feed_data = !empty(get_option('ep_instagram_feed_data')) ? get_option('ep_instagram_feed_data') : [];

$get_data = $personal_data;

// echo '<pre>';
// print_r($feed_data); die;

// $profile_ = $feed_data[]

$is_connected = false;

$ep_is_pro_active = apply_filters('embedpress/is_allow_rander', false);

?>

<?php
$ep_ig_has_accounts = is_array($get_data) && count($get_data) > 0;
$ep_ig_doc_url = 'https://embedpress.com/docs/generate-instagram-access-token/';
$ep_ig_logo = EMBEDPRESS_URL_ASSETS . 'images/sources/icons/instagram.svg';
$ep_ig_glyph = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path fill="none" d="M0 0h24v24H0z" /><path fill="currentColor" d="M12 2c2.717 0 3.056.01 4.122.06 1.065.05 1.79.217 2.428.465.66.254 1.216.598 1.772 1.153a4.908 4.908 0 0 1 1.153 1.772c.247.637.415 1.363.465 2.428.047 1.066.06 1.405.06 4.122 0 2.717-.01 3.056-.06 4.122-.05 1.065-.218 1.79-.465 2.428a4.883 4.883 0 0 1-1.153 1.772 4.915 4.915 0 0 1-1.772 1.153c-.637.247-1.363.415-2.428.465-1.066.047-1.405.06-4.122.06-2.717 0-3.056-.01-4.122-.06-1.065-.05-1.79-.218-2.428-.465a4.89 4.89 0 0 1-1.772-1.153 4.904 4.904 0 0 1-1.153-1.772c-.248-.637-.415-1.363-.465-2.428C2.013 15.056 2 14.717 2 12c0-2.717.01-3.056.06-4.122.05-1.066.217-1.79.465-2.428a4.88 4.88 0 0 1 1.153-1.772A4.897 4.897 0 0 1 5.45 2.525c.638-.248 1.362-.415 2.428-.465C8.944 2.013 9.283 2 12 2zm0 5a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm6.5-.25a1.25 1.25 0 0 0-2.5 0 1.25 1.25 0 0 0 2.5 0zM12 9a3 3 0 1 1 0 6 3 3 0 0 1 0-6z" /></svg>';
?>
<div class="embedpress__settings background__white radius-25 p40 ep-ig">
    <div class="ep-ig__head">
        <img class="ep-ig__logo" src="<?php echo esc_url($ep_ig_logo); ?>" alt="" aria-hidden="true">
        <div class="ep-ig__intro">
            <h3><?php esc_html_e("Instagram Settings", "embedpress"); ?></h3>
            <p><?php esc_html_e('Connect your Instagram accounts to embed their feeds anywhere on your site.', 'embedpress'); ?></p>
        </div>
        <div class="ep-ig__head-actions">
            <a class="ep-ig__doc" href="<?php echo esc_url($ep_ig_doc_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('How to get a token', 'embedpress'); ?></a>
            <?php if ($ep_ig_has_accounts) : ?>
                <button id="open-modal-btn" type="button" class="account-button personal-account ep-ig__btn" title="<?php esc_attr_e('Add Instagram account', 'embedpress'); ?>">
                    <span aria-hidden="true">+</span> <?php esc_html_e('Add account', 'embedpress'); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="embedpress__settings__form">
        <div class="account-section">
            <div class="modal-overlay">
                <div class="modal">
                    <form class="instagram_account__form form__inline modal-content ep-ig__form" action="" method="POST" id="instagram-form">
                        <span class="close-btn" role="button" aria-label="<?php esc_attr_e('Close', 'embedpress'); ?>">✕</span>
                        <h4 class="ep-ig__form-title"><?php esc_html_e('Connect an Instagram account', 'embedpress'); ?></h4>
                        <p class="ep-ig__form-lead"><?php esc_html_e('Choose the account type and paste its access token.', 'embedpress'); ?></p>
                        <label for="account-option"><?php echo esc_html__('Account type', 'embedpress'); ?></label>
                        <div class="form-group">
                            <select name="account-option" id="account-option" class="form__control">
                                <option value="personal"><?php echo esc_html__('Personal', 'embedpress'); ?></option>
                                <option value="business"><?php echo esc_html__('Business', 'embedpress'); ?></option>
                            </select>
                        </div>

                        <label for="instagram-access-token"><?php echo esc_html__('Access token', 'embedpress'); ?></label>
                        <input type="text" name="instagram-access-token" id="instagram-access-token" class="instagram-access-token form__control" placeholder="<?php echo esc_attr__('Enter valid access token.', 'embedpress') ?>" required>

                        <div class="form-footer">
                            <button class="button button__themeColor copy__button" type="submit"><span><?php echo esc_html__('Connect', 'embedpress'); ?></span></button>

                            <div>
                                <a class="for-business hidden" target="_blank" rel="noopener" href="<?php echo esc_url($ep_ig_doc_url); ?>"><?php echo esc_html__('Get access token', 'embedpress'); ?></a>
                                <a class="for-personal" target="_blank" rel="noopener" href="<?php echo esc_url($ep_ig_doc_url); ?>"><?php echo esc_html__('Get access token', 'embedpress'); ?></a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($ep_ig_has_accounts) : ?>
                <div class="account-wrap full-width-layout ep-ig__accounts">
                    <table class="emebedpress ep-ig__table">
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Account', 'embedpress'); ?></th>
                                <th><?php echo esc_html__('Access Token', 'embedpress'); ?></th>
                                <th><?php echo esc_html__('Type', 'embedpress'); ?></th>
                                <th><?php echo esc_html__('Profile Link', 'embedpress'); ?></th>
                                <th><?php echo esc_html__('Sync', 'embedpress'); ?></th>
                                <th><?php echo esc_html__('Action', 'embedpress'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($get_data as $data) : ?>
                                <?php
                                if (!empty($feed_data[$data['user_id']]['feed_userinfo']['profile_picture_url'])) {
                                    $avater_url = $feed_data[$data['user_id']]['feed_userinfo']['profile_picture_url'];
                                } else {
                                    $avater_url = EMBEDPRESS_URL_ASSETS . 'images/default-avatar.svg';
                                }
                                if (!empty($data['user_id'])) {
                                    $is_connected = true;
                                }
                                ?>
                                <tr data-userid="<?php echo esc_attr($data['user_id']); ?>" data-username="<?php echo esc_attr($data['username']); ?>" data-accounttype="<?php echo esc_attr($data['account_type']); ?>">
                                    <td class="instagram-user-account">
                                        <div class="user-image"><img class="user-avatar" src="<?php echo esc_url($avater_url); ?>" alt=""></div>
                                        <div>
                                            <div class="username">@<?php echo esc_html($data['username']) ?></div>
                                            <div class="userid"><?php echo esc_html($data['user_id']) ?></div>
                                        </div>
                                    </td>
                                    <td class="ep-ig__token">
                                        <input type="text" readonly="" value="<?php echo esc_attr($data['access_token']); ?>" maxlength="20" pattern="" aria-label="<?php esc_attr_e('Access token', 'embedpress'); ?>">
                                    </td>
                                    <td><span class="ep-ig__type"><?php echo esc_html($data['account_type']); ?></span></td>
                                    <td><button type="button" class="user-profile-link ep-ig__ghost" title="<?php echo esc_attr('https://instagram.com/' . $data['username']) ?>"><?php esc_html_e('Copy', 'embedpress'); ?></button></td>
                                    <td class="instagram-sync-data" data-userid="<?php echo esc_attr($data['user_id']) ?>" data-acceess-token="<?php echo esc_attr($data['access_token']) ?>" data-account-type="<?php echo esc_attr($data['account_type']) ?>" title="<?php esc_attr_e('Sync feed', 'embedpress'); ?>">
                                        <i class="dashicons dashicons-update-alt emcs-dashicon"></i>
                                    </td>
                                    <td class="instagram-action-btns">
                                        <button type="button" class="button button-secondary ep-ig-sc-trigger" title="<?php esc_attr_e('Generate Shortcode', 'embedpress'); ?>" data-username="<?php echo esc_attr($data['username']); ?>" data-accounttype="<?php echo esc_attr($data['account_type']); ?>"><i class="dashicons dashicons-shortcode"></i></button>
                                        <button type="button" class="button button-secondary account-delete-button" title="<?php esc_attr_e('Remove account', 'embedpress'); ?>"><i class="dashicons dashicons-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <div class="no-account-connected ep-ig__empty">
                    <img class="ep-ig__empty-icon" src="<?php echo esc_url($ep_ig_logo); ?>" alt="" aria-hidden="true">
                    <h4><?php esc_html_e('No Instagram account connected yet', 'embedpress'); ?></h4>
                    <p><?php esc_html_e('Connect a personal or business account with its access token. EmbedPress uses it to load your posts into feeds.', 'embedpress'); ?></p>
                    <button id="open-modal-btn" type="button" class="account-button personal-account ep-ig__btn" title="<?php esc_attr_e('Connect with Instagram', 'embedpress'); ?>">
                        <?php echo $ep_ig_glyph; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG defined above. ?>
                        <?php echo esc_html__('Connect with Instagram', 'embedpress'); ?>
                    </button>
                    <ol class="ep-ig__steps">
                        <li><span>1</span><a href="<?php echo esc_url($ep_ig_doc_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Get an access token', 'embedpress'); ?></a></li>
                        <li><span>2</span><?php esc_html_e('Paste it and connect', 'embedpress'); ?></li>
                        <li><span>3</span><?php esc_html_e('Add the feed with a block or shortcode', 'embedpress'); ?></li>
                    </ol>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (is_array($get_data) && count($get_data) > 0) : ?>
    <div class="ep-ig-sc-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="ep-ig-sc-title">
        <div class="ep-ig-sc-modal">
            <div class="ep-ig-sc-header">
                <h3 id="ep-ig-sc-title"><?php esc_html_e('Instagram Shortcode Generator', 'embedpress'); ?></h3>
                <p class="ep-ig-sc-sub">
                    <?php esc_html_e('Configure your Instagram feed and copy the shortcode into any post, page, or widget.', 'embedpress'); ?>
                </p>
                <button type="button" class="ep-ig-sc-close" aria-label="Close">&times;</button>
            </div>

            <div class="ep-ig-sc-body">

                <details class="ep-ig-sc-section" open>
                    <summary><?php esc_html_e('Source', 'embedpress'); ?></summary>
                    <div class="ep-ig-sc-grid">
                        <div>
                            <label for="ep-ig-sc-account"><?php esc_html_e('Account', 'embedpress'); ?></label>
                            <select id="ep-ig-sc-account" class="form__control">
                                <?php foreach ($get_data as $data) : ?>
                                    <option value="<?php echo esc_attr($data['username']); ?>" data-type="<?php echo esc_attr($data['account_type']); ?>">
                                        @<?php echo esc_html($data['username']); ?> (<?php echo esc_html($data['account_type']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="ep-ig-sc-feedtype"><?php esc_html_e('Feed Type', 'embedpress'); ?></label>
                            <select id="ep-ig-sc-feedtype" class="form__control">
                                <option value="user_account_type"><?php esc_html_e('User Account', 'embedpress'); ?></option>
                                <option value="hashtag_type"><?php esc_html_e('Hashtag', 'embedpress'); ?></option>
                            </select>
                        </div>
                        <div class="ep-ig-sc-hashtag-row" style="display:none;">
                            <label for="ep-ig-sc-hashtag"><?php esc_html_e('Hashtag (no #)', 'embedpress'); ?></label>
                            <input type="text" id="ep-ig-sc-hashtag" class="form__control" placeholder="travel">
                        </div>
                    </div>
                </details>

                <details class="ep-ig-sc-section" open>
                    <summary><?php esc_html_e('Layout', 'embedpress'); ?></summary>
                    <div class="ep-ig-sc-grid">
                        <div>
                            <label for="ep-ig-sc-layout"><?php esc_html_e('Layout', 'embedpress'); ?></label>
                            <select id="ep-ig-sc-layout" class="form__control">
                                <option value="insta-grid"><?php esc_html_e('Grid', 'embedpress'); ?></option>
                                <option value="insta-masonry"><?php esc_html_e('Masonry', 'embedpress'); ?></option>
                                <option value="insta-carousel"><?php esc_html_e('Carousel', 'embedpress'); ?></option>
                                <option value="insta-justify"><?php esc_html_e('Justify', 'embedpress'); ?></option>
                            </select>
                        </div>
                        <div>
                            <label for="ep-ig-sc-cols"><?php esc_html_e('Columns', 'embedpress'); ?></label>
                            <input type="number" id="ep-ig-sc-cols" class="form__control" value="3" min="1" max="6">
                        </div>
                        <div>
                            <label for="ep-ig-sc-gap"><?php esc_html_e('Column Gap (px)', 'embedpress'); ?></label>
                            <input type="number" id="ep-ig-sc-gap" class="form__control" value="10" min="0" max="100">
                        </div>
                        <div>
                            <label for="ep-ig-sc-pcount"><?php esc_html_e('Posts per page', 'embedpress'); ?></label>
                            <input type="number" id="ep-ig-sc-pcount" class="form__control" value="6" min="1" max="50">
                        </div>
                        <div>
                            <label for="ep-ig-sc-width"><?php esc_html_e('Width (px, optional)', 'embedpress'); ?></label>
                            <input type="number" id="ep-ig-sc-width" class="form__control" placeholder="900">
                        </div>
                    </div>
                    <div class="ep-ig-sc-grid ep-ig-sc-carousel-row" style="margin-top:14px; display:none;">
                        <div>
                            <label for="ep-ig-sc-slides-show"><?php esc_html_e('Slides to show', 'embedpress'); ?></label>
                            <input type="number" id="ep-ig-sc-slides-show" class="form__control" value="3" min="1" max="6">
                        </div>
                        <div>
                            <label for="ep-ig-sc-carousel-spacing"><?php esc_html_e('Slide spacing (px)', 'embedpress'); ?></label>
                            <input type="number" id="ep-ig-sc-carousel-spacing" class="form__control" value="10" min="0" max="100">
                        </div>
                    </div>
                    <div class="ep-ig-sc-toggles ep-ig-sc-carousel-row" style="margin-top:10px; display:none;">
                        <label><input type="checkbox" id="ep-ig-sc-carousel-arrows" checked> <?php esc_html_e('Show arrows', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-carousel-autoplay"> <?php esc_html_e('Autoplay', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-carousel-loop"> <?php esc_html_e('Loop', 'embedpress'); ?></label>
                    </div>
                </details>

                <details class="ep-ig-sc-section">
                    <summary><?php esc_html_e('Profile Header', 'embedpress'); ?></summary>
                    <div class="ep-ig-sc-toggles">
                        <label><input type="checkbox" id="ep-ig-sc-profile" checked> <?php esc_html_e('Profile image', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-accname" checked> <?php esc_html_e('Account name', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-followbtn"> <?php esc_html_e('Follow button', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-followers"> <?php esc_html_e('Followers count', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-posts-count"> <?php esc_html_e('Posts count', 'embedpress'); ?></label>
                    </div>
                    <div class="ep-ig-sc-grid" style="margin-top:14px;">
                        <div>
                            <label for="ep-ig-sc-followbtn-label"><?php esc_html_e('Follow button label', 'embedpress'); ?></label>
                            <input type="text" id="ep-ig-sc-followbtn-label" class="form__control" placeholder="Follow">
                        </div>
                        <div>
                            <label for="ep-ig-sc-followers-text"><?php esc_html_e('Followers text (use {count})', 'embedpress'); ?></label>
                            <input type="text" id="ep-ig-sc-followers-text" class="form__control" placeholder="{count} Followers">
                        </div>
                        <div>
                            <label for="ep-ig-sc-posts-text"><?php esc_html_e('Posts text (use {count})', 'embedpress'); ?></label>
                            <input type="text" id="ep-ig-sc-posts-text" class="form__control" placeholder="{count} Posts">
                        </div>
                    </div>
                </details>

                <details class="ep-ig-sc-section">
                    <summary><?php esc_html_e('Load More', 'embedpress'); ?></summary>
                    <div class="ep-ig-sc-toggles">
                        <label><input type="checkbox" id="ep-ig-sc-loadmore"> <?php esc_html_e('Show load-more button', 'embedpress'); ?></label>
                    </div>
                    <div class="ep-ig-sc-grid" style="margin-top:14px;">
                        <div>
                            <label for="ep-ig-sc-loadmore-label"><?php esc_html_e('Load-more label', 'embedpress'); ?></label>
                            <input type="text" id="ep-ig-sc-loadmore-label" class="form__control" placeholder="Load More">
                        </div>
                    </div>
                </details>

                <details class="ep-ig-sc-section">
                    <summary><?php esc_html_e('Engagement', 'embedpress'); ?><?php if (!$ep_is_pro_active) : ?> <span class="pro-badge">PRO</span><?php endif; ?></summary>
                    <div class="ep-ig-sc-toggles">
                        <label><input type="checkbox" id="ep-ig-sc-likes"> <?php esc_html_e('Likes count', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-comments"> <?php esc_html_e('Comments count', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-popup"> <?php esc_html_e('Open in popup', 'embedpress'); ?></label>
                        <label><input type="checkbox" id="ep-ig-sc-popup-followbtn"> <?php esc_html_e('Follow btn in popup', 'embedpress'); ?></label>
                    </div>
                    <div class="ep-ig-sc-grid" style="margin-top:14px;">
                        <div>
                            <label for="ep-ig-sc-popup-followbtn-label"><?php esc_html_e('Popup follow-btn label', 'embedpress'); ?></label>
                            <input type="text" id="ep-ig-sc-popup-followbtn-label" class="form__control" placeholder="Follow">
                        </div>
                    </div>
                </details>

            </div><!-- /.ep-ig-sc-body -->

            <div class="ep-ig-sc-output-wrap">
                <label for="ep-ig-sc-output"><?php esc_html_e('Generated Shortcode', 'embedpress'); ?></label>
                <textarea id="ep-ig-sc-output" class="form__control" readonly rows="3"></textarea>
                <div class="ep-ig-sc-actions">
                    <button type="button" id="ep-ig-sc-copy" class="button button__themeColor"><?php esc_html_e('Copy Shortcode', 'embedpress'); ?></button>
                    <span id="ep-ig-sc-copy-msg"><?php esc_html_e('Copied!', 'embedpress'); ?></span>
                </div>
            </div>
        </div>
    </div>


<?php endif; ?>