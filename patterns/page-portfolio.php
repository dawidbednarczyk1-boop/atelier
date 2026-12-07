<?php
/**
 * Title: Portfolio — strona
 * Slug: atelier/page-portfolio
 * Categories: atelier-pages
 * Description: Nagłówek i filtrowane portfolio.
 * Viewport Width: 1400
 * Post Types: page
 */
?>
<!-- wp:group {"className":"atelier-page-header","layout":{"type":"constrained","contentSize":"880px"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|40"}}}} -->
<div class="wp-block-group atelier-page-header" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--40)">
	<!-- wp:paragraph {"align":"center","className":"atelier-eyebrow"} -->
	<p class="has-text-align-center atelier-eyebrow">Śluby · Narzeczeni · Rodziny · Portrety</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"textAlign":"center","level":1,"fontSize":"display"} -->
	<h1 class="wp-block-heading has-text-align-center has-display-font-size">Portfolio</h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"align":"center","textColor":"contrast-2","className":"atelier-lead"} -->
	<p class="has-text-align-center atelier-lead has-contrast-2-color has-text-color">Wybrane historie i sesje. Każda z nich to osobna opowieść — kliknijcie, aby zobaczyć całość.</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:atelier/portfolio {"align":"wide"} /-->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50)"></div>
<!-- /wp:group -->
<?php echo atelier_pattern_content( "cta" ); // phpcs:ignore ?>
