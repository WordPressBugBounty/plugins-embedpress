<div class="pro__alert__wrap" role="dialog" aria-modal="true">
	<div class="pro__alert__card ep-pro-alert">
		<a href="#" class="button pro__alert__x" aria-label="<?php esc_attr_e( 'Close', 'embedpress' ); ?>">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg>
		</a>
		<span class="ep-pro-alert__icon" aria-hidden="true">
			<img src="<?php echo esc_url( EMBEDPRESS_URL_ASSETS . 'images/icons/crown.png' ); ?>" alt="" width="28" height="28">
		</span>
		<span class="ep-pro-alert__badge"><?php esc_html_e( 'Pro feature', 'embedpress' ); ?></span>
		<h2><?php esc_html_e( 'Unlock this with EmbedPress Pro', 'embedpress' ); ?></h2>
		<p><?php esc_html_e( 'You need to upgrade to the Premium Version to use this feature. Pro also adds custom branding, content protection, ads and analytics for every embed.', 'embedpress' ); ?></p>
		<div class="ep-pro-alert__actions">
			<a href="<?php echo esc_url( 'https://wpdeveloper.com/in/upgrade-embedpress' ); ?>" target="_blank" rel="noopener noreferrer" class="ep-pro-alert__upgrade">
				<img src="<?php echo esc_url( EMBEDPRESS_URL_ASSETS . 'images/icons/crown.png' ); ?>" alt="" width="16" height="16">
				<?php esc_html_e( 'Upgrade to Pro', 'embedpress' ); ?>
			</a>
			<a href="#" class="button ep-pro-alert__later"><?php esc_html_e( 'Maybe later', 'embedpress' ); ?></a>
		</div>
	</div>
</div>
