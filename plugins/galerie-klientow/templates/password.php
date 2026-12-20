<?php
/**
 * Ekran hasła.
 *
 * @package GalerieKlientow
 * @var array       $g
 * @var string      $title
 * @var string      $error
 * @var array|null  $cover
 */

defined( 'ABSPATH' ) || exit;
gk_head( $title );
$gk_date = gk_format_date( $g['date'] );
?>
<body class="gk gk--gate">
<main class="gk-gate">
	<div class="gk-gate__media" aria-hidden="true">
		<?php if ( $cover ) : ?>
			<img src="<?php echo esc_url( gk_media_url( $g['id'], $cover['id'], 1600 ) ); ?>" srcset="<?php echo gk_srcset( $g['id'], $cover ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" sizes="(min-width: 900px) 55vw, 100vw" alt="">
		<?php endif; ?>
	</div>
	<div class="gk-gate__panel">
		<form class="gk-gate__form" method="post" action="<?php echo esc_url( get_permalink( $g['id'] ) ); ?>">
			<p class="gk-eyebrow"><?php esc_html_e( 'Prywatna galeria', 'galerie-klientow' ); ?></p>
			<h1 class="gk-gate__title"><?php echo esc_html( $title ); ?></h1>
			<?php if ( $gk_date ) : ?>
				<p class="gk-gate__date"><?php echo esc_html( $gk_date ); ?></p>
			<?php endif; ?>
			<label class="gk-label" for="gk-password"><?php esc_html_e( 'Hasło do galerii', 'galerie-klientow' ); ?></label>
			<div class="gk-gate__row">
				<input class="gk-input" type="password" id="gk-password" name="gk_password" autocomplete="current-password" required autofocus<?php echo $error ? ' aria-invalid="true" aria-describedby="gk-error"' : ''; ?>>
				<button class="gk-btn gk-btn--dark" type="submit"><?php esc_html_e( 'Otwórz galerię', 'galerie-klientow' ); ?></button>
			</div>
			<?php if ( $error ) : ?>
				<p class="gk-error" id="gk-error" role="alert"><?php echo esc_html( $error ); ?></p>
			<?php endif; ?>
			<p class="gk-gate__note"><?php esc_html_e( 'Hasło znajdziesz w wiadomości od fotografa.', 'galerie-klientow' ); ?></p>
		</form>
		<p class="gk-brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	</div>
</main>
</body>
</html>
