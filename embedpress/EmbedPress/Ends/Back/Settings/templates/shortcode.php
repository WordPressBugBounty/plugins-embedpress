<?php
/*
 * Shortcode Settings page
 *  All undefined vars comes from 'render_settings_page' method
 */
?>
<div class="embedpress__settings ep-shortcode-page background__white radius-16 p-24">
	<div class="ep-shortcode__head">
		<h3><?php esc_html_e( "Shortcode", "embedpress" ); ?></h3>
		<p><?php
			printf(
				/* translators: 1: opening docs link tag, 2: closing link tag */
				esc_html__( 'Embed in any page builder or theme that has no EmbedPress block or widget. Paste a link, generate the shortcode and paste it where the embed should show. %1$sRead the docs%2$s', 'embedpress' ),
				'<a class="ep-link" href="https://embedpress.com/docs/how-to-use-embedpress-shortcodes-for-page-builders/" target="_blank" rel="noopener">',
				' <span aria-hidden="true">↗</span></a>'
			);
		?></p>
	</div>
	<div class="shortcode-settings-wrapper">
		<div class="embedpress__shortcode">
			<div class="ep-shortcode__step">
				<label class="ep-shortcode__label" for="ep-link"><?php esc_html_e( 'Paste a link and generate the shortcode', 'embedpress' ); ?></label>
				<div class="shortcode__form form__inline">
					<div class="form__group">
						<input type="text" id="ep-link" class="form__control" placeholder="<?php esc_attr_e( "https://www.youtube.com/watch?v=…", "embedpress" ); ?>" autocomplete="off" spellcheck="false">
					</div>
					<button type="button" class="button button__redColor" id="ep-shortcode-btn"
						data-label-generate="<?php esc_attr_e( 'Generate', 'embedpress' ); ?>"
						data-label-copy="<?php esc_attr_e( 'Click to copy', 'embedpress' ); ?>"
						data-label-copied="<?php esc_attr_e( 'Copied', 'embedpress' ); ?>"
						data-hint-ready="<?php esc_attr_e( 'Shortcode ready. Copy it and paste it where the embed should show.', 'embedpress' ); ?>"><span><?php esc_html_e( 'Generate', 'embedpress' ); ?></span></button>
				</div>
				<p class="ep-shortcode__hint" aria-live="polite"></p>
			</div>
			<?php
			// Common attributes per shortcode. Defaults come from each
			// shortcode's handler in EmbedPress\Shortcode; keep them in sync.
			$ep_pro_badge = '<span class="ep-shortcode__pro">' . esc_html__( 'Pro', 'embedpress' ) . '</span>';
			$ep_shortcode_refs = [
				[
					'tag'     => 'embedpress',
					'title'   => __( 'Any link', 'embedpress' ),
					'example' => '[embedpress width="800" height="450" class="my-embed"]https://www.youtube.com/watch?v=…[/embedpress]',
					'attrs'   => [
						[ 'width', __( 'Settings value', 'embedpress' ), __( 'Embed width in pixels.', 'embedpress' ), false ],
						[ 'height', __( 'Settings value', 'embedpress' ), __( 'Embed height in pixels.', 'embedpress' ), false ],
						[ 'class', '—', __( 'Extra CSS classes for the embed wrapper.', 'embedpress' ), false ],
					],
				],
				[
					'tag'     => 'embedpress_pdf',
					'title'   => __( 'PDF', 'embedpress' ),
					'example' => '[embedpress_pdf viewer_style="flip-book" height="600px" page_number="2"]https://example.com/file.pdf[/embedpress_pdf]',
					'attrs'   => [
						[ 'width / height', __( 'Settings value', 'embedpress' ), __( 'Viewer size, e.g. 100% or 600px.', 'embedpress' ), false ],
						[ 'viewer_style', 'modern', __( 'modern or flip-book.', 'embedpress' ), false ],
						[ 'display_mode', 'inline', __( 'inline, lightbox, button, link or text.', 'embedpress' ), false ],
						[ 'trigger_text', __( 'View PDF', 'embedpress' ), __( 'Label of the button or link that opens the PDF.', 'embedpress' ), false ],
						[ 'theme_mode', 'default', __( 'default, dark, light or custom.', 'embedpress' ), false ],
						[ 'custom_color', '#333333', __( 'Toolbar color when theme_mode is custom.', 'embedpress' ), false ],
						[ 'page_number', '1', __( 'Page to open first.', 'embedpress' ), false ],
						[ 'presentation / zoom_in / zoom_out', 'true', __( 'Show or hide toolbar buttons.', 'embedpress' ), false ],
						[ 'toolbar / download / copy_text / draw', 'true', __( 'Hide the toolbar or stop downloads and copying.', 'embedpress' ), true ],
						[ 'watermark_text', '—', __( 'Text shown over every page.', 'embedpress' ), true ],
					],
				],
				[
					'tag'     => 'embedpress_doc',
					'title'   => __( 'Documents', 'embedpress' ),
					'example' => '[embedpress_doc viewer="google" height="600px"]https://example.com/file.docx[/embedpress_doc]',
					'attrs'   => [
						[ 'width', '100%', __( 'Viewer width.', 'embedpress' ), false ],
						[ 'height', '500px', __( 'Viewer height.', 'embedpress' ), false ],
						[ 'viewer', 'custom', __( 'custom or google.', 'embedpress' ), false ],
						[ 'powered_by', 'no', __( 'yes shows the "Powered by EmbedPress" line.', 'embedpress' ), false ],
					],
				],
				[
					'tag'     => 'embedpress_pdf_gallery',
					'title'   => __( 'PDF gallery', 'embedpress' ),
					'example' => '[embedpress_pdf_gallery urls="https://example.com/a.pdf,https://example.com/b.pdf" columns="3"]',
					'attrs'   => [
						[ 'urls', '—', __( 'Comma-separated PDF links. Required.', 'embedpress' ), false ],
						[ 'layout', 'grid', __( 'grid or masonry. carousel and bookshelf need Pro.', 'embedpress' ), false ],
						[ 'columns', '3', __( 'Columns on desktop. Also columns_tablet (2) and columns_mobile (1).', 'embedpress' ), false ],
						[ 'gap', '20', __( 'Space between items in pixels.', 'embedpress' ), false ],
						[ 'aspect_ratio', '4:3', __( 'Thumbnail shape.', 'embedpress' ), false ],
						[ 'viewer_style', 'modern', __( 'modern or flip-book for the opened PDF.', 'embedpress' ), false ],
						[ 'carousel_autoplay', 'false', __( 'Auto-slide the carousel layout.', 'embedpress' ), true ],
					],
				],
				[
					'tag'     => 'embedpress_google_reviews',
					'title'   => __( 'Google Reviews', 'embedpress' ),
					'example' => '[embedpress_google_reviews place_id="ChIJ…" layout="carousel" limit="6"]',
					'attrs'   => [
						[ 'place_id', '—', __( 'Google Place ID of the business. Required.', 'embedpress' ), false ],
						[ 'layout', 'list', __( 'list, grid, card or carousel. masonry, badge and more need Pro.', 'embedpress' ), false ],
						[ 'limit', '10', __( 'Number of reviews.', 'embedpress' ), false ],
						[ 'min_rating', '0', __( 'Hide reviews below this star rating.', 'embedpress' ), false ],
						[ 'columns', '3', __( 'Columns for grid and carousel layouts.', 'embedpress' ), false ],
						[ 'show_photo / show_date / show_stars', 'true', __( 'Show or hide parts of each review.', 'embedpress' ), false ],
						[ 'sort', 'newest', __( 'Order of reviews.', 'embedpress' ), true ],
						[ 'theme', 'light', __( 'light or dark.', 'embedpress' ), true ],
					],
				],
				[
					// Read by EmbedPress\Includes\Classes\Embed_Schedule for every shortcode above.
					'tag'     => 'embedpress schedule="yes"',
					'title'   => __( 'Schedule (works with every shortcode above)', 'embedpress' ),
					'example' => '[embedpress schedule="yes" schedule_start="2026-12-01 10:00" schedule_end="2026-12-01 12:00" schedule_after_message="The webinar is over."]https://www.youtube.com/watch?v=…[/embedpress]',
					'attrs'   => [
						[ 'schedule', '—', __( 'yes shows the embed only between the start and the end.', 'embedpress' ), false ],
						[ 'schedule_start', '—', __( 'Show the embed from this date and time, e.g. 2026-12-01 10:00, in the site timezone. Leave out to show it right away.', 'embedpress' ), false ],
						[ 'schedule_end', '—', __( 'Hide the embed from this date and time. Leave out to keep it visible.', 'embedpress' ), false ],
						[ 'schedule_before_message', __( 'Available date', 'embedpress' ), __( 'Text shown before the start.', 'embedpress' ), false ],
						[ 'schedule_after_message', __( 'No longer available', 'embedpress' ), __( 'Text shown after the end.', 'embedpress' ), false ],
						[ 'schedule_countdown', 'no', __( 'yes shows a countdown before the start.', 'embedpress' ), true ],
						[ 'schedule_after_url', '—', __( 'Another link to show after the end, e.g. the replay.', 'embedpress' ), true ],
					],
				],
			];
			?>
			<div class="ep-shortcode__attrs">
				<h4><?php esc_html_e( 'Attributes', 'embedpress' ); ?></h4>
				<p class="ep-shortcode__attrs-intro"><?php esc_html_e( 'Add attributes inside the opening tag to change one embed without touching the global settings.', 'embedpress' ); ?></p>
				<?php foreach ( $ep_shortcode_refs as $ref ) : ?>
					<details class="ep-shortcode__ref">
						<summary>
							<code>[<?php echo esc_html( $ref['tag'] ); ?>]</code>
							<span><?php echo esc_html( $ref['title'] ); ?></span>
						</summary>
						<table class="ep-shortcode__table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Attribute', 'embedpress' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Default', 'embedpress' ); ?></th>
									<th scope="col"><?php esc_html_e( 'What it does', 'embedpress' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $ref['attrs'] as $attr ) : ?>
									<tr>
										<td><code><?php echo esc_html( $attr[0] ); ?></code><?php echo $attr[3] ? wp_kses_post( $ep_pro_badge ) : ''; ?></td>
										<td><?php echo esc_html( $attr[1] ); ?></td>
										<td><?php echo esc_html( $attr[2] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<div class="ep-shortcode__ref-example"><code><?php echo esc_html( $ref['example'] ); ?></code></div>
					</details>
				<?php endforeach; ?>
				<a class="ep-shortcode__attrs-more" href="<?php echo esc_url( 'https://embedpress.com/docs/how-to-use-embedpress-shortcodes-for-page-builders/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See all attributes in the docs', 'embedpress' ); ?></a>
			</div>
		</div>
		<?php if (empty($pro_active) || !$pro_active) : ?>
			<div class="embedpress-upgrade-pro-sidebar">
				<div class="gradient-color">
					<img class="embedpress-banner" src="<?php echo esc_url('https://embedpress.com/wp-content/uploads/2023/10/Mega-Page.gif'); ?>" alt="">
					
					<ul class="feature-list">
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Social Share', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Lazy Loading', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('SEO Optimized', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Custom Branding', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Content Protection', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Custom Audio & Video Player', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('PDF & Documents Embedding', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Embed From 250+ Sources', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('Wrapper Support', 'embedpress'); ?></li>
						<li><img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/check2.svg'); ?>" alt=""><?php echo esc_html__('& Many more...', 'embedpress'); ?></li>
					</ul>

					<a class="pro-upgrade-button" target="_blank" href="<?php echo esc_url('https://wpdeveloper.com/in/upgrade-embedpress'); ?>"><?php echo esc_html__('Upgrade to Pro', 'embedpress'); ?> <img src="<?php echo esc_url(EMBEDPRESS_URL_ASSETS . 'images/external-white.svg'); ?>" alt=""></a>

				</div>

			</div>
		<?php endif; ?>
	</div>
	
</div>	

