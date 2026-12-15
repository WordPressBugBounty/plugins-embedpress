<?php
/*
 * Elements page: turn blocks, widgets and classic editor previews on or off.
 * Rest option name: embedpress_elements_updated
 */
$elements = (array) get_option( EMBEDPRESS_PLG_NAME.":elements", []);
$g_blocks = isset( $elements['gutenberg']) ? (array) $elements['gutenberg'] : [];
$e_blocks = isset( $elements['elementor']) ? (array) $elements['elementor'] : [];
$settings = get_option( EMBEDPRESS_PLG_NAME, []);
$enablePluginInAdmin = isset( $settings['enablePluginInAdmin'] ) ? $settings['enablePluginInAdmin'] : 1;
$enablePluginInFront = isset( $settings['enablePluginInFront'] ) ? $settings['enablePluginInFront'] : 1;

$ep_icons = EMBEDPRESS_URL_ASSETS . 'images/sources/icons/';
$ep_logo  = EMBEDPRESS_URL_ASSETS . 'images/sources/icons/embedpress.svg';

// Inline icons for elements that have no brand logo.
$ep_svg = [
	'document' => '<svg viewBox="0 0 24 24" fill="none" stroke="#5b4e96" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>',
	'gallery'  => '<svg viewBox="0 0 24 24" fill="none" stroke="#e2574c" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
	'reviews'  => '<svg viewBox="0 0 24 24" fill="#fbbc04"><path d="m12 2.8 2.8 5.7 6.3.9-4.6 4.4 1.1 6.2L12 17.1 6.4 20l1.1-6.2L2.9 9.4l6.3-.9z"/></svg>',
	'frontend' => '<svg viewBox="0 0 24 24" fill="none" stroke="#5b4e96" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
	'editor'   => '<svg viewBox="0 0 24 24" fill="none" stroke="#5b4e96" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
];

$ep_element_groups = [
	[
		'title' => __( 'Gutenberg', 'embedpress' ),
		'intro' => __( 'Blocks in the block editor.', 'embedpress' ),
		'items' => [
			[ 'name' => 'embedpress', 'type' => 'gutenberg', 'label' => 'EmbedPress', 'img' => $ep_logo, 'docs' => 'https://embedpress.com/documentation/', 'note' => __( 'Embed from 250+ sources', 'embedpress' ) ],
			[ 'name' => 'document', 'type' => 'gutenberg', 'label' => __( 'Document', 'embedpress' ), 'svg' => 'document', 'docs' => 'https://embedpress.com/docs/embed-document/' ],
			[ 'name' => 'embedpress-pdf', 'type' => 'gutenberg', 'label' => 'EmbedPress PDF', 'img' => $ep_icons . 'pdf.svg', 'docs' => 'https://embedpress.com/docs/embed-document/' ],
			[ 'name' => 'embedpress-calendar', 'type' => 'gutenberg', 'label' => 'EmbedPress Calendar', 'img' => $ep_icons . 'google-calendar.svg', 'docs' => 'https://embedpress.com/docs/embed-google-calendar-in-wordpress/' ],
			[ 'name' => 'youtube-block', 'type' => 'gutenberg', 'label' => 'YouTube', 'img' => $ep_icons . 'youtube.svg', 'docs' => 'https://embedpress.com/docs/embed-youtube-videos-in-gutenberg/' ],
			[ 'name' => 'google-docs-block', 'type' => 'gutenberg', 'label' => 'Google Docs', 'img' => $ep_icons . 'google-docs.svg', 'docs' => 'https://embedpress.com/docs/embed-google-docs-wordpress/' ],
			[ 'name' => 'google-slides-block', 'type' => 'gutenberg', 'label' => 'Google Slides', 'img' => $ep_icons . 'google-slides.svg', 'docs' => 'https://embedpress.com/docs/embed-google-slides-wordpress/' ],
			[ 'name' => 'google-sheets-block', 'type' => 'gutenberg', 'label' => 'Google Sheets', 'img' => $ep_icons . 'google-sheets.svg', 'docs' => 'https://embedpress.com/docs/how-to-embed-google-sheets-in-wordpress/' ],
			[ 'name' => 'google-forms-block', 'type' => 'gutenberg', 'label' => 'Google Forms', 'img' => $ep_icons . 'google-forms.svg', 'docs' => 'https://embedpress.com/docs/embed-google-forms-wordpress/' ],
			[ 'name' => 'google-drawings-block', 'type' => 'gutenberg', 'label' => 'Google Drawings', 'img' => $ep_icons . 'google-drawings.svg', 'docs' => 'https://embedpress.com/docs/embed-google-drawings-wordpress/' ],
			[ 'name' => 'google-maps-block', 'type' => 'gutenberg', 'label' => 'Google Maps', 'img' => $ep_icons . 'google-maps.svg', 'docs' => 'https://embedpress.com/docs/embed-google-maps-wordpress/' ],
			[ 'name' => 'twitch-block', 'type' => 'gutenberg', 'label' => 'Twitch', 'img' => $ep_icons . 'twitch.svg', 'docs' => 'https://embedpress.com/docs/embed-twitch-live-chat/' ],
			[ 'name' => 'wistia-block', 'type' => 'gutenberg', 'label' => 'Wistia', 'img' => $ep_icons . 'wistia.svg', 'docs' => 'https://embedpress.com/docs/embed-wistia-videos-wordpress/' ],
			[ 'name' => 'vimeo-block', 'type' => 'gutenberg', 'label' => 'Vimeo', 'img' => $ep_icons . 'vimeo.svg', 'docs' => 'https://embedpress.com/docs/embed-vimeo-videos-wordpress/' ],
			[ 'name' => 'pdf-gallery', 'type' => 'gutenberg', 'label' => __( 'PDF Gallery', 'embedpress' ), 'svg' => 'gallery' ],
			[ 'name' => 'google-reviews', 'type' => 'gutenberg', 'label' => __( 'Google Reviews', 'embedpress' ), 'svg' => 'reviews', 'docs' => 'https://embedpress.com/docs/embed-google-reviews-in-wordpress/' ],
		],
	],
	[
		'title' => __( 'Elementor', 'embedpress' ),
		'intro' => __( 'Widgets in the Elementor editor.', 'embedpress' ),
		'items' => [
			[ 'name' => 'embedpress', 'type' => 'elementor', 'label' => 'EmbedPress', 'img' => $ep_logo, 'docs' => 'https://embedpress.com/docs/embedpress-with-elementor/', 'note' => __( 'Embed from 250+ sources', 'embedpress' ) ],
			[ 'name' => 'embedpress-document', 'type' => 'elementor', 'label' => 'EmbedPress Document', 'svg' => 'document', 'docs' => 'https://embedpress.com/docs/embed-document/' ],
			[ 'name' => 'embedpress-pdf', 'type' => 'elementor', 'label' => 'EmbedPress PDF', 'img' => $ep_icons . 'pdf.svg', 'docs' => 'https://embedpress.com/docs/embed-document/' ],
			[ 'name' => 'embedpress-calendar', 'type' => 'elementor', 'label' => 'EmbedPress Calendar', 'img' => $ep_icons . 'google-calendar.svg', 'docs' => 'https://embedpress.com/docs/embed-google-calendar-in-wordpress/' ],
			[ 'name' => 'embedpress-google-reviews', 'type' => 'elementor', 'label' => __( 'EmbedPress Google Reviews', 'embedpress' ), 'svg' => 'reviews', 'docs' => 'https://embedpress.com/docs/embed-google-reviews-in-wordpress/' ],
		],
	],
	[
		'title' => __( 'Classic Editor', 'embedpress' ),
		'intro' => __( 'Show embed previews when you paste a link in the classic editor.', 'embedpress' ),
		'items' => [
			[ 'name' => 'enablePluginInFront', 'type' => 'classic', 'label' => __( 'Preview In Frontend', 'embedpress' ), 'svg' => 'frontend', 'value' => '1', 'checked' => (bool) $enablePluginInFront ],
			[ 'name' => 'enablePluginInAdmin', 'type' => 'classic', 'label' => __( 'Preview In Editor', 'embedpress' ), 'svg' => 'editor', 'value' => '1', 'checked' => (bool) $enablePluginInAdmin ],
		],
	],
];

$ep_svg_kses = [
	'svg'    => [ 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true ],
	'path'   => [ 'd' => true, 'fill' => true ],
	'rect'   => [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ],
	'circle' => [ 'cx' => true, 'cy' => true, 'r' => true ],
];

$ep_tab_keys = [ 'gutenberg', 'elementor', 'classic' ];
?>
<div class="background__white p-24 radius-16 ep-elements-tabs">
	<div class="ep-elements-tabs__nav" role="tablist" aria-label="<?php esc_attr_e( 'Editor', 'embedpress' ); ?>">
		<?php foreach ( $ep_element_groups as $ep_index => $ep_group ) : $ep_key = $ep_tab_keys[ $ep_index ]; ?>
			<button type="button" class="ep-elements-tabs__tab<?php echo 0 === $ep_index ? ' is-active' : ''; ?>" role="tab" id="ep-elements-tab-<?php echo esc_attr( $ep_key ); ?>" aria-controls="ep-elements-panel-<?php echo esc_attr( $ep_key ); ?>" aria-selected="<?php echo 0 === $ep_index ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $ep_index ? '0' : '-1'; ?>" data-tab="<?php echo esc_attr( $ep_key ); ?>">
				<?php echo esc_html( $ep_group['title'] ); ?>
				<span class="ep-elements-tabs__count"><?php echo esc_html( count( $ep_group['items'] ) ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>

	<?php foreach ( $ep_element_groups as $ep_index => $ep_group ) : $ep_key = $ep_tab_keys[ $ep_index ]; ?>
	<div class="embedpress--elements__wrap ep-elements-tabs__panel" role="tabpanel" id="ep-elements-panel-<?php echo esc_attr( $ep_key ); ?>" aria-labelledby="ep-elements-tab-<?php echo esc_attr( $ep_key ); ?>"<?php echo 0 === $ep_index ? '' : ' hidden'; ?>>
		<div class="ep-elements__head">
			<h3><?php echo esc_html( $ep_group['title'] ); ?></h3>
			<p><?php echo esc_html( $ep_group['intro'] ); ?></p>
		</div>
		<div class="embedpress__row grid__3">
			<?php foreach ( $ep_group['items'] as $ep_item ) :
				if ( 'classic' === $ep_item['type'] ) {
					$ep_checked = ! empty( $ep_item['checked'] );
				} else {
					$ep_checked = 'gutenberg' === $ep_item['type'] ? isset( $g_blocks[ $ep_item['name'] ] ) : isset( $e_blocks[ $ep_item['name'] ] );
				}
				?>
				<div class="element__item">
					<span class="element__icon" aria-hidden="true">
						<?php if ( ! empty( $ep_item['img'] ) ) : ?>
							<img src="<?php echo esc_url( $ep_item['img'] ); ?>" alt="" width="20" height="20">
						<?php else : ?>
							<?php echo wp_kses( $ep_svg[ $ep_item['svg'] ], $ep_svg_kses ); ?>
						<?php endif; ?>
					</span>
					<div class="element__text">
						<h5><?php echo esc_html( $ep_item['label'] ); ?></h5>
						<?php if ( ! empty( $ep_item['note'] ) ) : ?>
							<span class="element__note"><?php echo esc_html( $ep_item['note'] ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( ! empty( $ep_item['docs'] ) ) : ?>
						<a href="<?php echo esc_url( $ep_item['docs'] ); ?>" class="element__docs" target="_blank" rel="noopener noreferrer">
							<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false"><path d="M9.333 2v2.667a.667.667 0 0 0 .667.666h2.666" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M11.333 14H4.666a1.334 1.334 0 0 1-1.333-1.333V3.333A1.333 1.333 0 0 1 4.666 2h4.667l3.333 3.333v7.334A1.333 1.333 0 0 1 11.333 14ZM6 11.333h4M6 8.667h4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<span class="element__tooltip" role="tooltip">
								<?php
								/* translators: %s: element name */
								printf( esc_html__( '%s docs', 'embedpress' ), esc_html( $ep_item['label'] ) );
								?>
							</span>
						</a>
					<?php endif; ?>
					<label class="input__switch element_switch">
						<input class="element-check" type="checkbox" value="<?php echo esc_attr( isset( $ep_item['value'] ) ? $ep_item['value'] : 'yes' ); ?>" data-name="<?php echo esc_attr( $ep_item['name'] ); ?>" data-type="<?php echo esc_attr( $ep_item['type'] ); ?>" aria-label="<?php echo esc_attr( $ep_item['label'] ); ?>" <?php checked( $ep_checked ); ?>>
						<span></span>
					</label>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>
