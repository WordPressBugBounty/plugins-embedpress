<?php
$icon_src = EMBEDPRESS_URL_ASSETS . "images/sources/icons";

$sources = [
	["name" => "YouTube", "icon" => $icon_src . "/youtube.png", "type" => "video", "settings" => true],
	["name" => "Youtube Live", "icon" => $icon_src . "/youtubelive.png", "type" => "stream", "settings" => true],
	["name" => "Vimeo", "icon" => $icon_src . "/vimeo.png", "type" => "video", "settings" => true],
	["name" => "Wistia", "icon" => $icon_src . "/wistia.png", "type" => "video", "settings" => true],
	["name" => "Twitch", "icon" => $icon_src . "/twitch.png", "type" => "video", "settings" => true],
	["name" => "Dailymotion", "icon" => $icon_src . "/dailymotion.png", "type" => "video", "settings" => true],
	["name" => "SoundCloud", "icon" => $icon_src . "/soundcloud.png", "type" => "audio", "settings" => true],
	["name" => "Spotify", "icon" => $icon_src . "/spotify.png", "type" => "audio", "settings" => true],
	["name" => "Google Calendar", "icon" => $icon_src . "/google-calendar.png", "type" => "google", "settings" => true],
	["name" => "OpenSea", "icon" => $icon_src . "/opensea.png", "type" => "google", "settings" => true],
	["name" => "Calendly", "icon" => $icon_src . "/calendly.png", "type" => "calendar", "settings" => true],
];


?>
<?php
$pro_features = [
	__( 'Social Share', 'embedpress' ),
	__( 'Lazy Loading', 'embedpress' ),
	__( 'SEO Optimized', 'embedpress' ),
	__( 'Custom Branding', 'embedpress' ),
	__( 'Content Protection', 'embedpress' ),
	__( 'Custom Audio & Video Player', 'embedpress' ),
	__( 'PDF & Documents Embedding', 'embedpress' ),
	__( 'Embed From 250+ Sources', 'embedpress' ),
	__( 'Wrapper Support', 'embedpress' ),
];
?>
<div class="background__white radius-16 p-24 ep-upgrade">

	<div class="ep-upgrade__hero">
		<span class="ep-upgrade__badge">
			<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 7l4.5 4L12 4l4.5 7L21 7l-2 12H5L3 7z"/></svg>
			PRO
		</span>
		<h1 class="page-heading ep-upgrade__title">
			<?php esc_html_e( 'Why upgrade to Premium Version?', 'embedpress' ); ?>
		</h1>
		<p class="ep-upgrade__text">
			<?php esc_html_e( "The premium version helps us to continue development of the product incorporating even more features and enhancements. You will also get world class support from our dedicated team, 24/7.", "embedpress" ); ?>
		</p>
		<div class="ep-upgrade__actions">
			<a href="https://wpdeveloper.com/in/upgrade-embedpress" target="_blank" rel="noopener noreferrer" class="button button-pro-upgrade ep-upgrade__cta">
				<?php esc_html_e( 'Upgrade To Pro', 'embedpress' ); ?>
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
			</a>
			<a href="https://embedpress.com/embedpress-free-vs-pro/" target="_blank" rel="noopener noreferrer" class="ep-upgrade__link">
				<?php esc_html_e( 'Compare Free vs Premium', 'embedpress' ); ?>
			</a>
		</div>
	</div>

	<div class="upgrage__card__tab__style ep-upgrade__features">
		<h3><?php esc_html_e( 'Exclusive PRO Features', 'embedpress' ); ?></h3>
		<ul class="upgrage__card__tab__list ep-upgrade__grid">
			<?php foreach ( $pro_features as $pro_feature ) : ?>
				<li class="upgrage__card__tab__list__item ep-upgrade__item">
					<span class="ep-upgrade__check" aria-hidden="true">
						<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
					</span>
					<?php echo esc_html( $pro_feature ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
