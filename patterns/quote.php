<?php
/**
 * Title: Zdjęcie z cytatem
 * Slug: atelier/quote
 * Categories: atelier-sections,featured
 * Description: Duża artystyczna sekcja: pełnoekranowe zdjęcie i cytat.
 * Viewport Width: 1400
 */
?>
<!-- wp:cover {"url":"<?php echo atelier_demo_img( 9 ); ?>","dimRatio":50,"overlayColor":"base","minHeight":92,"minHeightUnit":"vh","contentPosition":"center center","align":"full","className":"atelier-quote-cover","layout":{"type":"constrained","contentSize":"980px"}} -->
<div class="wp-block-cover alignfull atelier-quote-cover" style="min-height:92vh"><img class="wp-block-cover__image-background" alt="" src="<?php echo atelier_demo_img( 9 ); ?>" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-base-background-color has-background-dim"></span><div class="wp-block-cover__inner-container">
	<!-- wp:pullquote {"className":"atelier-reveal"} -->
	<figure class="wp-block-pullquote atelier-reveal"><blockquote><p>Najpiękniejsze kadry dzieją się wtedy, gdy nikt nie pozuje — a ja po prostu jestem obok.</p><cite>Filozofia pracy</cite></blockquote></figure>
	<!-- /wp:pullquote -->
</div></div>
<!-- /wp:cover -->
