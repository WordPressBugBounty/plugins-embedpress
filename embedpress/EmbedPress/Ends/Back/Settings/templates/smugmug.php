<?php
/*
 * SmugMug Settings page
 *  All undefined vars comes from 'render_settings_page' method
 *  */

$smugmug_settings = (array) get_option( EMBEDPRESS_PLG_NAME . ':smugmug', [] );
$sm_api_key  = isset( $smugmug_settings['api_key'] ) ? $smugmug_settings['api_key'] : '';
$sm_pagesize = ! empty( $smugmug_settings['pagesize'] ) ? intval( $smugmug_settings['pagesize'] ) : 24;
?>

<div class="embedpress__settings background__white radius-25 p40">
    <h3><?php esc_html_e( "SmugMug Settings", "embedpress" ); ?></h3>
    <div class="embedpress__settings__form">
        <form action="" method="post" class="embedpress-settings-form" >
	        <?php
	        do_action( 'embedpress_before_smugmug_settings_fields' );
            echo $nonce_field; ?>
            <div class="form__group">
                <p class="form__label" ><?php esc_html_e( "SmugMug API Key", "embedpress" ); ?> </p>
                <div class="form__control__wrap">
                    <input type="text" name="api_key" id="api_key" class="form__control" data-default="<?php echo esc_attr( $sm_api_key ); ?>" value="<?php echo esc_attr( $sm_api_key ); ?>" placeholder="<?php esc_attr_e( "Enter API key", "embedpress" ); ?>" >
                    <p><?php /* translators: %s: SmugMug API key application URL. */ echo wp_kses_post( sprintf( __( "Insert your SmugMug API key to show gallery links as a photo grid. Sign in to SmugMug and apply for a key on the <a class='ep-link' href='%s' target='_blank'>SmugMug API page</a>. Only public galleries can be shown.", "embedpress" ), 'https://api.smugmug.com/api/developer/apply' ) ); ?></p>
                </div>
            </div>
            <div class="form__group">
                <p class="form__label" ><?php esc_html_e( "Photos Per Page", "embedpress" ); ?> </p>
                <div class="form__control__wrap">
                    <input type="number" min="1" max="100" name="pagesize" id="pagesize" class="form__control" data-default="<?php echo esc_attr( $sm_pagesize ); ?>" value="<?php echo esc_attr( $sm_pagesize ); ?>">
                    <p><?php esc_html_e( "Number of photos shown at first, and added each time a visitor clicks Load more.", "embedpress" ); ?></p>
                    <p class="ep-note"><?php esc_html_e( "Note: Without an API key, SmugMug galleries show as a link card.", "embedpress" ); ?></p>
                </div>
            </div>

	        <?php do_action( 'embedpress_after_smugmug_settings_fields' ); ?>
            <button class="button button__themeColor radius-10 embedpress-submit-btn" name="submit" value="smugmug"><?php esc_html_e( 'Save Changes', 'embedpress' ); ?></button>
        </form>
    </div>
</div>
