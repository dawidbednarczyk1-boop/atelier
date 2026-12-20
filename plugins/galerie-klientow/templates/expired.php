<?php
/**
 * Komunikat „Galeria wygasła”.
 *
 * @package GalerieKlientow
 * @var array  $g
 * @var string $title
 */

defined( 'ABSPATH' ) || exit;
gk_head( $title );
?>
<body class="gk gk--message">
<main class="gk-message">
	<p class="gk-eyebrow"><?php echo esc_html( $title ); ?></p>
	<h1 class="gk-message__title"><?php esc_html_e( 'Galeria wygasła', 'galerie-klientow' ); ?></h1>
	<p class="gk-message__text"><?php esc_html_e( 'Ta galeria nie jest już dostępna. Jeśli potrzebujesz zdjęć, napisz do fotografa — chętnie ją przywrócę.', 'galerie-klientow' ); ?></p>
	<a class="gk-btn gk-btn--dark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
</main>
</body>
</html>
