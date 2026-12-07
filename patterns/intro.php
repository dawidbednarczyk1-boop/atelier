<?php
/**
 * Title: Przedstawienie fotografa
 * Slug: atelier/intro
 * Categories: atelier-sections,about
 * Description: Zdjęcie i krótkie, osobiste powitanie.
 * Viewport Width: 1400
 */
?>
<!-- wp:group {"align":"wide","className":"atelier-intro","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide atelier-intro" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
	<div class="wp-block-columns are-vertically-aligned-center">
		<!-- wp:column {"verticalAlignment":"center","width":"42%"} -->
		<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%">
			<!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"large","className":"atelier-intro__photo atelier-reveal"} -->
			<figure class="wp-block-image size-large atelier-intro__photo atelier-reveal"><img src="<?php echo atelier_demo_img( 2 ); ?>" alt="Fotograf przy pracy (zdjęcie demonstracyjne — zamień na własne)" style="aspect-ratio:4/5;object-fit:cover"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"verticalAlignment":"center","width":"58%"} -->
		<div class="wp-block-column is-vertically-aligned-center atelier-reveal" style="flex-basis:58%">
			<!-- wp:paragraph {"className":"atelier-eyebrow"} -->
			<p class="atelier-eyebrow">Cześć, miło Was poznać</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"fontSize":"xx-large"} -->
			<h2 class="wp-block-heading has-xx-large-font-size">Fotografuję ludzi, <em>nie pozy</em>.</h2>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"fontSize":"large","className":"atelier-lead"} -->
			<p class="atelier-lead has-large-font-size">Jestem fotografem ślubnym z Koszalina. Opowiadam historie par, które chcą pamiętać swój dzień takim, jaki był naprawdę — z czułością, śmiechem i wzruszeniem.</p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"textColor":"contrast-2"} -->
			<p class="has-contrast-2-color has-text-color">Pracuję dyskretnie, w naturalnym świetle, z dbałością o detale, które łatwo przeoczyć. Fotografuję na Pomorzu, w całym województwie zachodniopomorskim i wszędzie tam, dokąd zaprowadzi Was historia. (Tekst przykładowy — opowiedz o sobie własnymi słowami.)</p>
			<!-- /wp:paragraph -->
			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/o-mnie/">Poznajmy się</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
