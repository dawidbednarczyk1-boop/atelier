<?php
/**
 * Title: Wezwanie do kontaktu
 * Slug: atelier/cta
 * Categories: atelier-sections,call-to-action
 * Description: Duże zaproszenie do kontaktu ze zdjęciem.
 * Viewport Width: 1400
 */
?>
<!-- wp:cover {"url":"<?php echo atelier_demo_img( 8 ); ?>","dimRatio":60,"overlayColor":"base","minHeight":80,"minHeightUnit":"vh","align":"full","className":"atelier-cta","layout":{"type":"constrained","contentSize":"860px"}} -->
<div class="wp-block-cover alignfull atelier-cta" style="min-height:80vh"><img class="wp-block-cover__image-background" alt="" src="<?php echo atelier_demo_img( 8 ); ?>" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-base-background-color has-background-dim-60 has-background-dim"></span><div class="wp-block-cover__inner-container">
	<!-- wp:paragraph {"align":"center","className":"atelier-eyebrow"} -->
	<p class="has-text-align-center atelier-eyebrow">Rezerwacje terminów</p>
	<!-- /wp:paragraph -->
	<!-- wp:heading {"textAlign":"center","fontSize":"display","className":"atelier-reveal"} -->
	<h2 class="wp-block-heading has-text-align-center atelier-reveal has-display-font-size">Opowiedzcie mi<br><em>swoją historię</em></h2>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"align":"center","fontSize":"large"} -->
	<p class="has-text-align-center has-large-font-size">Napiszcie kilka słów o sobie i dacie ślubu — odpowiem z informacją o dostępności.</p>
	<!-- /wp:paragraph -->
	<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
	<div class="wp-block-buttons">
		<!-- wp:button {"className":"is-style-atelier-solid"} -->
		<div class="wp-block-button is-style-atelier-solid"><a class="wp-block-button__link wp-element-button" href="/kontakt/#formularz">Zapytaj o termin</a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
	<!-- wp:atelier/contact-links {"style":"icons","className":"is-centered"} /-->
</div></div>
<!-- /wp:cover -->
