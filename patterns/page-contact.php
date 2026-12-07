<?php
/**
 * Title: Kontakt — strona
 * Slug: atelier/page-contact
 * Categories: atelier-pages
 * Description: Formularz zapytania o termin i dane kontaktowe.
 * Viewport Width: 1400
 * Post Types: page
 */
?>
<!-- wp:group {"align":"wide","className":"atelier-contact","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide atelier-contact" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
	<div class="wp-block-columns">
		<!-- wp:column {"width":"40%","className":"atelier-sticky"} -->
		<div class="wp-block-column atelier-sticky" style="flex-basis:40%">
			<!-- wp:paragraph {"className":"atelier-eyebrow"} -->
			<p class="atelier-eyebrow">Kontakt</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":1,"fontSize":"xx-large"} -->
			<h1 class="wp-block-heading has-xx-large-font-size">Porozmawiajmy <em>o Was</em></h1>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"fontSize":"large","className":"atelier-lead"} -->
			<p class="atelier-lead has-large-font-size">Napiszcie, kiedy i gdzie planujecie ślub lub sesję. Odpowiadam zwykle w ciągu 24–48 godzin.</p>
			<!-- /wp:paragraph -->
			<!-- wp:atelier/contact-links {"style":"list"} /-->
			<!-- wp:paragraph {"textColor":"contrast-2","fontSize":"small"} -->
			<p class="has-contrast-2-color has-text-color has-small-font-size">Formularz służy do zapytania o dostępność terminu — rezerwacja następuje po rozmowie i podpisaniu umowy.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"60%"} -->
		<div class="wp-block-column" style="flex-basis:60%">
			<!-- wp:atelier/contact-form /-->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
