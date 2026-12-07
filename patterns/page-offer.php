<?php
/**
 * Title: Oferta — strona
 * Slug: atelier/page-offer
 * Categories: atelier-pages
 * Description: Usługi, proces współpracy, FAQ i kontakt.
 * Viewport Width: 1400
 * Post Types: page
 */
?>
<!-- wp:group {"className":"atelier-page-header","layout":{"type":"constrained","contentSize":"880px"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}}} -->
<div class="wp-block-group atelier-page-header" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)">
	<!-- wp:paragraph {"align":"center","className":"atelier-eyebrow"} -->
	<p class="has-text-align-center atelier-eyebrow">Oferta</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"textAlign":"center","level":1,"fontSize":"display"} -->
	<h1 class="wp-block-heading has-text-align-center has-display-font-size">Fotografia, która <em>opowiada</em></h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"align":"center","textColor":"contrast-2","className":"atelier-lead"} -->
	<p class="has-text-align-center atelier-lead has-contrast-2-color has-text-color">Reportaże ślubne i sesje w Koszalinie, na Pomorzu i w całej Polsce. Każdą ofertę mogę dopasować do Waszych planów.</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:atelier/services {"layout":"alternating","count":12,"showPrice":true,"showFeatures":true,"align":"wide"} /-->

<!-- wp:group {"align":"full","className":"atelier-approach","backgroundColor":"base-2","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"margin":{"top":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull atelier-approach has-base-2-background-color has-background" style="margin-top:var(--wp--preset--spacing--60);padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:paragraph {"className":"atelier-eyebrow"} -->
		<p class="atelier-eyebrow">Współpraca krok po kroku</p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"fontSize":"xx-large"} -->
		<h2 class="wp-block-heading has-xx-large-font-size">Od pierwszej wiadomości <em>do albumu</em></h2>
		<!-- /wp:heading -->
		<!-- wp:columns {"className":"atelier-steps","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|40"},"margin":{"top":"var:preset|spacing|50"}}}} -->
		<div class="wp-block-columns atelier-steps" style="margin-top:var(--wp--preset--spacing--50)">
			<!-- wp:column {"className":"atelier-reveal"} --><div class="wp-block-column atelier-reveal"><!-- wp:paragraph {"className":"atelier-step__num"} --><p class="atelier-step__num">01</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Zapytanie</h3><!-- /wp:heading --><!-- wp:paragraph {"textColor":"contrast-2"} --><p class="has-contrast-2-color has-text-color">Wypełniacie formularz — odpowiadam z informacją o dostępności terminu.</p><!-- /wp:paragraph --></div><!-- /wp:column -->
			<!-- wp:column {"className":"atelier-reveal"} --><div class="wp-block-column atelier-reveal"><!-- wp:paragraph {"className":"atelier-step__num"} --><p class="atelier-step__num">02</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Rozmowa</h3><!-- /wp:heading --><!-- wp:paragraph {"textColor":"contrast-2"} --><p class="has-contrast-2-color has-text-color">Spotkanie przy kawie lub online. Poznajemy się i omawiamy plan dnia.</p><!-- /wp:paragraph --></div><!-- /wp:column -->
			<!-- wp:column {"className":"atelier-reveal"} --><div class="wp-block-column atelier-reveal"><!-- wp:paragraph {"className":"atelier-step__num"} --><p class="atelier-step__num">03</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Rezerwacja</h3><!-- /wp:heading --><!-- wp:paragraph {"textColor":"contrast-2"} --><p class="has-contrast-2-color has-text-color">Umowa i zadatek — od tej chwili termin należy do Was.</p><!-- /wp:paragraph --></div><!-- /wp:column -->
			<!-- wp:column {"className":"atelier-reveal"} --><div class="wp-block-column atelier-reveal"><!-- wp:paragraph {"className":"atelier-step__num"} --><p class="atelier-step__num">04</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Wasza historia</h3><!-- /wp:heading --><!-- wp:paragraph {"textColor":"contrast-2"} --><p class="has-contrast-2-color has-text-color">Dzień ślubu, a potem prywatna galeria online i — jeśli chcecie — album.</p><!-- /wp:paragraph --></div><!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<?php echo atelier_pattern_content( 'faq' ); // phpcs:ignore ?>

<?php echo atelier_pattern_content( 'cta' ); // phpcs:ignore ?>
