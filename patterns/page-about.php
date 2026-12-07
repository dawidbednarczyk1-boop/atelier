<?php
/**
 * Title: O mnie — strona
 * Slug: atelier/page-about
 * Categories: atelier-pages
 * Description: Duża fotografia autora, opis, filozofia, kulisy i kontakt.
 * Viewport Width: 1400
 * Post Types: page
 */
?>
<!-- wp:group {"align":"wide","className":"atelier-about-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide atelier-about-hero" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:columns {"verticalAlignment":"bottom","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
	<div class="wp-block-columns are-vertically-aligned-bottom">
		<!-- wp:column {"verticalAlignment":"bottom","width":"48%"} -->
		<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:48%">
			<!-- wp:image {"aspectRatio":"4/5","scale":"cover","sizeSlug":"full","className":"atelier-about-hero__photo"} -->
			<figure class="wp-block-image size-full atelier-about-hero__photo"><img src="<?php echo atelier_demo_img( 11 ); ?>" alt="Portret fotografa (zdjęcie demonstracyjne — zamień na własne)" style="aspect-ratio:4/5;object-fit:cover"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"verticalAlignment":"bottom","width":"52%"} -->
		<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:52%">
			<!-- wp:paragraph {"className":"atelier-eyebrow"} -->
			<p class="atelier-eyebrow">O mnie</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":1,"fontSize":"display"} -->
			<h1 class="wp-block-heading has-display-font-size">Człowiek <em>za aparatem</em></h1>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"fontSize":"large","className":"atelier-lead"} -->
			<p class="atelier-lead has-large-font-size">Mam na imię… (wpisz swoje imię). Od lat fotografuję śluby i ludzi, którzy są dla siebie ważni. Najbardziej lubię chwile pomiędzy — te, których nikt nie planował.</p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"textColor":"contrast-2"} -->
			<p class="has-contrast-2-color has-text-color">Tekst przykładowy: opowiedz, skąd jesteś, jak zaczęła się Twoja przygoda z fotografią, co inspiruje Cię poza pracą. Pary wybierają fotografa także dlatego, że czują, że „to ktoś nasz”.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","backgroundColor":"base-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"820px"}} -->
<div class="wp-block-group alignfull has-base-2-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:paragraph {"className":"atelier-eyebrow"} -->
	<p class="atelier-eyebrow">Filozofia</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"fontSize":"xx-large"} -->
	<h2 class="wp-block-heading has-xx-large-font-size">Emocje, światło i <em>naturalne kadry</em></h2>
	<!-- /wp:heading -->
	<!-- wp:heading {"level":3} -->
	<h3 class="wp-block-heading">Emocje</h3>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p>Szukam prawdy, nie perfekcji. Drżące dłonie przy przysiędze i śmiech, który wymknął się podczas toastu, są dla mnie najważniejsze.</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"level":3} -->
	<h3 class="wp-block-heading">Światło</h3>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p>Pracuję z tym, co daje dzień: miękkim światłem okna, złotą godziną, półmrokiem sali. Dzięki temu zdjęcia są spokojne i ponadczasowe.</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"level":3} -->
	<h3 class="wp-block-heading">Naturalne kadry</h3>
	<!-- /wp:heading -->
	<!-- wp:paragraph -->
	<p>Nie musicie umieć pozować. Moim zadaniem jest sprawić, byście zapomnieli o aparacie — wtedy powstają najlepsze zdjęcia.</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)">
	<!-- wp:paragraph {"className":"atelier-eyebrow"} -->
	<p class="atelier-eyebrow">Za kulisami</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"fontSize":"xx-large"} -->
	<h2 class="wp-block-heading has-xx-large-font-size">Kilka kadrów <em>z drugiej strony</em></h2>
	<!-- /wp:heading -->
	<!-- wp:gallery {"columns":3,"linkTo":"none","sizeSlug":"large","className":"atelier-bts"} -->
	<figure class="wp-block-gallery has-nested-images columns-3 is-cropped atelier-bts">
		<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="<?php echo atelier_demo_img( 4 ); ?>" alt="Za kulisami (zdjęcie demonstracyjne)"/></figure><!-- /wp:image -->
		<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="<?php echo atelier_demo_img( 6 ); ?>" alt="Za kulisami (zdjęcie demonstracyjne)"/></figure><!-- /wp:image -->
		<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="<?php echo atelier_demo_img( 12 ); ?>" alt="Za kulisami (zdjęcie demonstracyjne)"/></figure><!-- /wp:image -->
	</figure>
	<!-- /wp:gallery -->
</div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"constrained","contentSize":"820px"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|60"}}}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:pullquote -->
	<figure class="wp-block-pullquote"><blockquote><p>Za dwadzieścia lat nie będzie ważne, jakie były kwiaty. Ważne będzie, kto był obok.</p></blockquote></figure>
	<!-- /wp:pullquote -->
	<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
	<div class="wp-block-buttons">
		<!-- wp:button {"className":"is-style-atelier-solid"} -->
		<div class="wp-block-button is-style-atelier-solid"><a class="wp-block-button__link wp-element-button" href="/kontakt/#formularz">Napiszcie do mnie</a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
