<?php
/**
 * Galeria dla klienta.
 *
 * @package GalerieKlientow
 * @var array       $g
 * @var string      $title
 * @var bool        $admin
 * @var bool        $expired
 * @var string      $error
 * @var array|null  $data
 * @var array|null  $cover
 * @var array       $state
 * @var array       $sel
 */

defined( 'ABSPATH' ) || exit;
gk_head( $title );

$gk_id       = $g['id'];
$gk_date     = gk_format_date( $g['date'] );
$gk_sections = $data ? $data['sections'] : array();
$gk_files    = $data ? $data['files'] : array();
$gk_count    = count( $gk_files );
$gk_can_dl   = $g['dl_single'] || $admin;
$gk_can_zip  = ( $g['dl_zip'] || $admin ) && $gk_count;
$gk_select   = (bool) $g['select'];
$gk_selset   = array_flip( $sel );
$gk_heart    = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.3 4.9 13.4a4.6 4.6 0 0 1 6.5-6.5l.6.6.6-.6a4.6 4.6 0 0 1 6.5 6.5Z"/></svg>';
$gk_dl_icon  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m0 0 4.5-4.5M12 15l-4.5-4.5M5 19.5h14"/></svg>';

$gk_js = array(
	'ajax'     => admin_url( 'admin-ajax.php' ),
	'nonce'    => wp_create_nonce( 'gk_gallery_' . $gk_id ),
	'gallery'  => $gk_id,
	'media'    => home_url( '/gk-media/' . $gk_id . '/' ),
	'sizes'    => GK_SIZES,
	'select'   => $gk_select,
	'limit'    => $g['limit'],
	'locked'   => $state['locked'],
	'download' => $gk_can_dl,
	'selection' => $sel,
	'files'    => array_values(
		array_map(
			static fn( $f ) => array( $f['id'], $f['name'], $f['w'], $f['h'] ),
			$gk_files
		)
	),
	'i18n'     => array(
		'selected' => __( 'Wybrano', 'galerie-klientow' ),
		'of'       => __( 'z', 'galerie-klientow' ),
		'error'    => __( 'Nie udało się zapisać. Sprawdź połączenie z internetem.', 'galerie-klientow' ),
		'close'    => __( 'Zamknij', 'galerie-klientow' ),
		'prev'     => __( 'Poprzednie zdjęcie', 'galerie-klientow' ),
		'next'     => __( 'Następne zdjęcie', 'galerie-klientow' ),
		'like'     => __( 'Wybierz zdjęcie', 'galerie-klientow' ),
		'unlike'   => __( 'Usuń z wybranych', 'galerie-klientow' ),
		'download' => __( 'Pobierz zdjęcie', 'galerie-klientow' ),
		'empty'    => __( 'Nie wybrano jeszcze żadnego zdjęcia. Zaznacz ulubione serduszkiem.', 'galerie-klientow' ),
		'locked'   => __( 'Wybór został wysłany do fotografa i jest zablokowany.', 'galerie-klientow' ),
	),
);
?>
<body class="gk gk--gallery<?php echo $gk_select ? ' gk--selectable' : ''; ?><?php echo $state['locked'] ? ' gk--locked' : ''; ?>">
<?php if ( $admin ) : ?>
	<div class="gk-adminbar">
		<?php esc_html_e( 'Podgląd administratora — klient zobaczy galerię po podaniu hasła.', 'galerie-klientow' ); ?>
		<?php if ( $expired ) : ?><strong><?php esc_html_e( 'Galeria wygasła — klient jej nie widzi.', 'galerie-klientow' ); ?></strong><?php endif; ?>
		<a href="<?php echo esc_url( get_edit_post_link( $gk_id ) ); ?>"><?php esc_html_e( 'Edytuj galerię', 'galerie-klientow' ); ?></a>
	</div>
<?php endif; ?>

<header class="gk-cover">
	<?php if ( $cover ) : ?>
		<img class="gk-cover__img" src="<?php echo esc_url( gk_media_url( $gk_id, $cover['id'], 2048 ) ); ?>" srcset="<?php echo gk_srcset( $gk_id, $cover ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" sizes="100vw" alt="" fetchpriority="high">
	<?php endif; ?>
	<div class="gk-cover__content">
		<h1 class="gk-cover__title"><?php echo esc_html( $title ); ?></h1>
		<?php if ( $gk_date ) : ?>
			<p class="gk-cover__date"><?php echo esc_html( $gk_date ); ?></p>
		<?php endif; ?>
		<?php if ( $gk_count ) : ?>
			<a class="gk-btn gk-btn--light" href="#zdjecia"><?php esc_html_e( 'Zobacz zdjęcia', 'galerie-klientow' ); ?></a>
		<?php endif; ?>
	</div>
</header>

<div class="gk-bar" id="zdjecia">
	<div class="gk-bar__inner">
		<p class="gk-bar__brand"><?php echo esc_html( $title ); ?></p>
		<?php if ( count( $gk_sections ) > 1 ) : ?>
			<nav class="gk-tabs" aria-label="<?php esc_attr_e( 'Sekcje galerii', 'galerie-klientow' ); ?>">
				<button type="button" class="gk-tab" data-section="*" aria-pressed="true"><?php esc_html_e( 'Wszystkie', 'galerie-klientow' ); ?></button>
				<?php foreach ( $gk_sections as $gk_sec ) : ?>
					<button type="button" class="gk-tab" data-section="<?php echo esc_attr( $gk_sec['id'] ); ?>" aria-pressed="false"><?php echo esc_html( '' !== $gk_sec['name'] ? $gk_sec['name'] : __( 'Główne', 'galerie-klientow' ) ); ?></button>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<div class="gk-bar__actions">
			<?php if ( $gk_select ) : ?>
				<button type="button" class="gk-chip" data-filter-selected aria-pressed="false"><?php echo $gk_heart; // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Pokaż tylko wybrane', 'galerie-klientow' ); ?></span></button>
			<?php endif; ?>
			<?php if ( $gk_can_zip ) : ?>
				<details class="gk-menu">
					<summary class="gk-chip"><?php echo $gk_dl_icon; // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Pobierz', 'galerie-klientow' ); ?></span></summary>
					<div class="gk-menu__list">
						<a href="<?php echo esc_url( gk_zip_url( $gk_id, 'all' ) ); ?>"><?php esc_html_e( 'Wszystkie zdjęcia (ZIP)', 'galerie-klientow' ); ?></a>
						<?php if ( count( $gk_sections ) > 1 ) : ?>
							<?php foreach ( $gk_sections as $gk_sec ) : ?>
								<a href="<?php echo esc_url( gk_zip_url( $gk_id, 'section:' . $gk_sec['id'] ) ); ?>">
									<?php
									/* translators: %s sekcja */
									echo esc_html( sprintf( __( 'Sekcja: %s (ZIP)', 'galerie-klientow' ), '' !== $gk_sec['name'] ? $gk_sec['name'] : __( 'Główne', 'galerie-klientow' ) ) );
									?>
								</a>
							<?php endforeach; ?>
						<?php endif; ?>
						<?php if ( $gk_select ) : ?>
							<a href="<?php echo esc_url( gk_zip_url( $gk_id, 'selected' ) ); ?>" data-zip-selected><?php esc_html_e( 'Tylko wybrane (ZIP)', 'galerie-klientow' ); ?></a>
						<?php endif; ?>
					</div>
				</details>
			<?php endif; ?>
		</div>
	</div>
</div>

<main class="gk-main">
	<?php if ( $error ) : ?>
		<p class="gk-notice"><?php echo esc_html( $error ); ?></p>
	<?php elseif ( ! $gk_count ) : ?>
		<p class="gk-notice"><?php esc_html_e( 'Zdjęcia pojawią się tu wkrótce.', 'galerie-klientow' ); ?></p>
	<?php endif; ?>
	<p class="gk-notice gk-notice--empty" hidden></p>

	<div class="gk-grid">
		<?php
		$gk_index = 0;
		foreach ( $gk_sections as $gk_sec ) :
			foreach ( $gk_sec['files'] as $gk_fid ) :
				$gk_f  = $gk_files[ $gk_fid ];
				$gk_on = isset( $gk_selset[ $gk_fid ] );
				?>
				<figure class="gk-item" data-id="<?php echo esc_attr( $gk_fid ); ?>" data-section="<?php echo esc_attr( $gk_sec['id'] ); ?>" data-index="<?php echo (int) $gk_index; ?>" style="--r:<?php echo esc_attr( $gk_f['w'] . '/' . $gk_f['h'] ); ?>">
					<a class="gk-item__link" href="<?php echo esc_url( gk_media_url( $gk_id, $gk_fid, 2048 ) ); ?>" aria-label="<?php echo esc_attr( $gk_f['name'] ); ?>">
						<img src="<?php echo esc_url( gk_media_url( $gk_id, $gk_fid, 800 ) ); ?>" srcset="<?php echo gk_srcset( $gk_id, $gk_f, 1600 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" sizes="(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw" width="<?php echo (int) $gk_f['w']; ?>" height="<?php echo (int) $gk_f['h']; ?>" loading="lazy" decoding="async" alt="">
					</a>
					<?php if ( $gk_select ) : ?>
						<button type="button" class="gk-heart" data-heart aria-pressed="<?php echo $gk_on ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( ( $gk_on ? __( 'Usuń z wybranych', 'galerie-klientow' ) : __( 'Wybierz zdjęcie', 'galerie-klientow' ) ) . ': ' . $gk_f['name'] ); ?>"><?php echo $gk_heart; // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<?php endif; ?>
				</figure>
				<?php
				++$gk_index;
			endforeach;
		endforeach;
		?>
	</div>
</main>

<?php if ( $gk_select && $gk_count ) : ?>
	<div class="gk-selbar" role="region" aria-label="<?php esc_attr_e( 'Wybór zdjęć', 'galerie-klientow' ); ?>">
		<p class="gk-selbar__count" aria-live="polite"><?php echo $gk_heart; // phpcs:ignore WordPress.Security.EscapeOutput ?><span data-count></span></p>
		<?php if ( $state['locked'] ) : ?>
			<p class="gk-selbar__locked">
				<?php
				/* translators: %s data */
				echo esc_html( sprintf( __( 'Wybór wysłany %s', 'galerie-klientow' ), $state['sent'] ? mysql2date( 'j F Y, H:i', $state['sent'] ) : '' ) );
				?>
			</p>
		<?php else : ?>
			<button type="button" class="gk-btn gk-btn--dark" data-open-submit><?php esc_html_e( 'Wyślij wybór do fotografa', 'galerie-klientow' ); ?></button>
		<?php endif; ?>
	</div>

	<dialog class="gk-dialog" id="gk-submit">
		<form method="dialog" class="gk-dialog__form">
			<h2 class="gk-dialog__title"><?php esc_html_e( 'Wyślij wybór do fotografa', 'galerie-klientow' ); ?></h2>
			<p class="gk-dialog__text"><span data-count-text></span> <?php esc_html_e( 'Po wysłaniu wybór zostanie zablokowany — jeśli zechcesz coś zmienić, napisz do fotografa.', 'galerie-klientow' ); ?></p>
			<label class="gk-label" for="gk-message"><?php esc_html_e( 'Wiadomość (opcjonalnie)', 'galerie-klientow' ); ?></label>
			<textarea class="gk-input" id="gk-message" rows="4" maxlength="5000"></textarea>
			<p class="gk-error" data-submit-error hidden></p>
			<div class="gk-dialog__actions">
				<button class="gk-btn gk-btn--ghost" value="cancel" formnovalidate><?php esc_html_e( 'Anuluj', 'galerie-klientow' ); ?></button>
				<button class="gk-btn gk-btn--dark" type="button" data-submit><?php esc_html_e( 'Wyślij wybór', 'galerie-klientow' ); ?></button>
			</div>
		</form>
	</dialog>
<?php endif; ?>

<footer class="gk-footer">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
</footer>

<div class="gk-toast" role="status" aria-live="polite" hidden></div>
<script id="gk-data" type="application/json"><?php echo wp_json_encode( $gk_js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
<script src="<?php echo esc_url( GK_URL . 'assets/gallery.js?ver=' . GK_VERSION ); ?>" defer></script>
</body>
</html>
