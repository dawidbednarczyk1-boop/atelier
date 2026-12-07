<?php
/**
 * Treści demonstracyjne — WYRAŹNIE OZNACZONE i usuwalne jednym kliknięciem.
 *
 * Nie są to prawdziwe realizacje ani prawdziwe opinie. Służą wyłącznie do podglądu wyglądu
 * strony przed dodaniem własnych materiałów. Wszystkie elementy demo mają meta `_atelier_demo`.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Panel w Ustawieniach strony.
 */
function atelier_demo_panel() {
	$count = count( atelier_demo_ids() );
	$msg   = isset( $_GET['atelier_demo'] ) ? sanitize_key( $_GET['atelier_demo'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'imported' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Zaimportowano treści demonstracyjne.', 'atelier' ) . ' <a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Zobacz stronę', 'atelier' ) . '</a></p></div>';
	} elseif ( 'removed' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Usunięto wszystkie treści demonstracyjne.', 'atelier' ) . '</p></div>';
	}
	?>
	<div class="atelier-demo-panel">
		<h2><?php esc_html_e( 'Treści demonstracyjne', 'atelier' ); ?></h2>
		<p><?php esc_html_e( 'Import dodaje przykładowe historie ślubne, sesje, usługi, opinie, FAQ i wpisy blogowe z abstrakcyjnymi zdjęciami oznaczonymi „DEMO”. Pozwala to zobaczyć, jak strona wygląda z treścią, zanim dodasz własne realizacje.', 'atelier' ); ?></p>
		<p><strong><?php esc_html_e( 'Ważne:', 'atelier' ); ?></strong> <?php esc_html_e( 'opinie demonstracyjne nie są prawdziwymi opiniami klientów, a galerie demo nie są prawdziwymi realizacjami. Usuń je przed publikacją strony.', 'atelier' ); ?></p>
		<p><?php printf( esc_html__( 'Elementy demo w bazie: %d', 'atelier' ), (int) $count ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px">
			<?php wp_nonce_field( 'atelier_demo' ); ?>
			<input type="hidden" name="action" value="atelier_demo_import">
			<?php submit_button( __( 'Importuj treści demonstracyjne', 'atelier' ), 'primary', 'submit', false, $count ? array( 'disabled' => 'disabled' ) : array() ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block" onsubmit="return confirm('<?php echo esc_js( __( 'Usunąć wszystkie treści demonstracyjne (wraz ze zdjęciami demo)?', 'atelier' ) ); ?>')">
			<?php wp_nonce_field( 'atelier_demo' ); ?>
			<input type="hidden" name="action" value="atelier_demo_remove">
			<?php submit_button( __( 'Usuń treści demonstracyjne', 'atelier' ), 'delete', 'submit', false, $count ? array() : array( 'disabled' => 'disabled' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * ID wszystkich elementów demo.
 */
function atelier_demo_ids() {
	return get_posts(
		array(
			'post_type'      => 'any',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_atelier_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

add_action(
	'admin_post_atelier_demo_import',
	static function () {
		check_admin_referer( 'atelier_demo' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'atelier' ) );
		}
		atelier_demo_import();
		wp_safe_redirect( admin_url( 'admin.php?page=atelier-settings&tab=demo&atelier_demo=imported' ) );
		exit;
	}
);

add_action(
	'admin_post_atelier_demo_remove',
	static function () {
		check_admin_referer( 'atelier_demo' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'atelier' ) );
		}
		atelier_demo_remove();
		wp_safe_redirect( admin_url( 'admin.php?page=atelier-settings&tab=demo&atelier_demo=removed' ) );
		exit;
	}
);

/**
 * Usunięcie demo (z załącznikami — pliki usuwane z dysku).
 */
function atelier_demo_remove() {
	$ids = get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_atelier_demo' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$att = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_atelier_demo' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( array_unique( array_merge( $ids, $att ) ) as $id ) {
		if ( 'attachment' === get_post_type( $id ) ) {
			wp_delete_attachment( $id, true );
		} else {
			wp_delete_post( $id, true );
		}
	}
	delete_transient( 'atelier_featured_photos' );
}

/**
 * Import demo.
 */
function atelier_demo_import() {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	// 1. Zdjęcia demonstracyjne.
	$images = array();
	for ( $i = 1; $i <= 16; $i++ ) {
		$src = ATELIER_DIR . '/assets/demo/demo-' . str_pad( (string) $i, 2, '0', STR_PAD_LEFT ) . '.jpg';
		$tmp = wp_tempnam( 'atelier-demo' );
		copy( $src, $tmp );
		$id = media_handle_sideload(
			array( 'name' => 'atelier-demo-' . $i . '.jpg', 'tmp_name' => $tmp ),
			0,
			sprintf( 'DEMO — zdjęcie przykładowe %d', $i )
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			continue;
		}
		update_post_meta( $id, '_atelier_demo', 1 );
		update_post_meta( $id, '_wp_attachment_image_alt', 'Zdjęcie demonstracyjne — abstrakcyjny pejzaż' );
		$images[] = $id;
	}
	if ( ! $images ) {
		return;
	}
	$pick = static function ( $offset, $n ) use ( $images ) {
		$out = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$out[] = $images[ ( $offset + $i * 5 ) % count( $images ) ];
		}
		return $out;
	};
	$gallery = static function ( $ids, $chapters = array() ) {
		$items = array();
		foreach ( $ids as $i => $id ) {
			if ( isset( $chapters[ $i ] ) ) {
				$items[] = array( 'type' => 'text', 'title' => $chapters[ $i ][0], 'text' => $chapters[ $i ][1] );
			}
			$items[] = array( 'type' => 'image', 'id' => $id, 'layout' => 'auto', 'caption' => '', 'featured' => ( 0 === $i % 9 ) ? 1 : 0 );
		}
		return wp_slash( wp_json_encode( $items ) );
	};

	$note = '<!-- wp:paragraph {"className":"atelier-demo-note"} --><p class="atelier-demo-note">Treść demonstracyjna — ta realizacja nie jest prawdziwa. Zastąp ją własną historią.</p><!-- /wp:paragraph -->';

	// 2. Historie ślubne (DEMO).
	$stories = array(
		array( 'Anna i Bartosz', 'Anna & Bartosz', '2025-06-14', 'Dwór nad jeziorem (przykład)', 'Pomorze Zachodnie', 'Ciepły czerwcowy dzień, przygotowania przy otwartych oknach i ceremonia, podczas której nikt nie powstrzymał łez. Przykładowa historia pokazująca układ reportażu.' ),
		array( 'Maja i Krzysztof', 'Maja & Krzysztof', '2025-09-06', 'Kościół i przyjęcie w stodole (przykład)', 'okolice Koszalina', 'Wrześniowe światło, wiatr w welonie i wieczór pełen tańca. Przykładowa historia demonstracyjna.' ),
		array( 'Ola i Michał', 'Ola & Michał', '2025-08-23', 'Ślub plenerowy nad morzem (przykład)', 'Mielno', 'Kameralna uroczystość na plaży o zachodzie słońca. Przykładowa historia demonstracyjna.' ),
		array( 'Julia i Tomasz', 'Julia & Tomasz', '2024-10-12', 'Pałac (przykład)', 'zachodniopomorskie', 'Jesienny ślub w odcieniach złota i burgundu. Przykładowa historia demonstracyjna.' ),
	);
	$chapters = array(
		0  => array( 'Przygotowania', 'Spokojny poranek, ostatnie poprawki i pierwsze wzruszenia. <em>(tekst przykładowy)</em>' ),
		6  => array( 'Ceremonia', 'Chwila, w której wszystko inne przestaje mieć znaczenie. <em>(tekst przykładowy)</em>' ),
		11 => array( 'Przyjęcie', 'Toasty, rozmowy, taniec do białego rana. <em>(tekst przykładowy)</em>' ),
	);
	foreach ( $stories as $i => $s ) {
		$ids = $pick( $i * 3, 16 );
		$pid = wp_insert_post(
			array(
				'post_type'    => 'historia',
				'post_status'  => 'publish',
				'post_title'   => '[DEMO] ' . $s[0],
				'post_name'    => sanitize_title( $s[0] ) . '-demo',
				'post_excerpt' => $s[5],
				'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( $i + 1 ) * DAY_IN_SECONDS * 9 ),
				'post_content' => $note . '<!-- wp:paragraph --><p>' . esc_html( $s[5] ) . '</p><!-- /wp:paragraph -->',
				'meta_input'   => array(
					'_atelier_demo'     => 1,
					'_atelier_couple'   => $s[1],
					'_atelier_date'     => $s[2],
					'_atelier_venue'    => $s[3],
					'_atelier_location' => $s[4],
					'_atelier_featured' => 1,
					'_atelier_gallery'  => $gallery( $ids, $chapters ),
				),
			)
		);
		if ( $pid && ! is_wp_error( $pid ) ) {
			set_post_thumbnail( $pid, $ids[0] );
			atelier_assign_wedding_term( $pid );
		}
	}

	// 3. Sesje (DEMO).
	$sessions = array(
		array( 'Sesja narzeczeńska nad morzem', 'sesje-narzeczenskie', 'Bałtyk, zachód słońca' ),
		array( 'Sesja plenerowa w lesie', 'sesje-plenerowe', 'Las bukowy' ),
		array( 'Rodzinny poranek', 'fotografia-rodzinna', 'Dom rodzinny' ),
		array( 'Portret w świetle okna', 'sesje-portretowe', 'Studio dzienne' ),
		array( 'Sesja poślubna w górach', 'sesje-plenerowe', 'Góry Stołowe' ),
	);
	foreach ( $sessions as $i => $s ) {
		$ids = $pick( 2 + $i * 2, 9 );
		$pid = wp_insert_post(
			array(
				'post_type'    => 'sesja',
				'post_status'  => 'publish',
				'post_title'   => '[DEMO] ' . $s[0],
				'post_excerpt' => 'Przykładowa realizacja demonstracyjna.',
				'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( $i + 1 ) * DAY_IN_SECONDS * 6 ),
				'post_content' => $note,
				'meta_input'   => array(
					'_atelier_demo'          => 1,
					'_atelier_location'      => $s[2],
					'_atelier_gallery_style' => 0 === $i % 2 ? 'masonry' : 'editorial',
					'_atelier_gallery'       => $gallery( $ids ),
				),
			)
		);
		if ( $pid && ! is_wp_error( $pid ) ) {
			set_post_thumbnail( $pid, $ids[0] );
			wp_set_object_terms( $pid, $s[1], 'kategoria_portfolio' );
		}
	}

	// 4. Usługi (opisy można zachować i dostosować; ceny są przykładowe).
	$services = array(
		array( 'Reportaż ślubny', 'reportaz-slubny', 'Cały dzień — od przygotowań po pierwszy taniec', 'Dyskretna obecność przez cały dzień. Naturalne kadry, prawdziwe emocje i kompletna opowieść o Waszym ślubie.', "Przygotowania, ceremonia i przyjęcie\nSpotkanie przed ślubem i pomoc w planowaniu dnia\nok. 600–900 starannie wybranych i obrobionych zdjęć\nPrywatna galeria online do pobrania i udostępniania\nPodgląd 30 kadrów w ciągu tygodnia", 'od X XXX zł (cena przykładowa)', 0 ),
		array( 'Sesja narzeczeńska', 'sesja-narzeczenska', 'Poznajmy się przed ślubem', 'Swobodny spacer w ulubionym miejscu. Najlepszy sposób, by oswoić się z aparatem przed najważniejszym dniem.', "1–2 godziny w wybranym plenerze\nPomoc w wyborze miejsca i stylizacji\nok. 60 obrobionych zdjęć", 'od X XXX zł (cena przykładowa)', 0 ),
		array( 'Sesja poślubna', 'sesja-poslubna', 'Bez pośpiechu, w pięknym świetle', 'Plener po ślubie — nad morzem, w lesie lub w miejscu, które jest dla Was ważne.', "Plener w dowolnym miejscu w Polsce\nZłota godzina i spokojne tempo\nok. 80 obrobionych zdjęć", 'od X XXX zł (cena przykładowa)', 0 ),
		array( 'Sesja rodzinna', 'sesja-rodzinna', 'Codzienność, do której będziecie wracać', 'Naturalne zdjęcia rodzinne w domu lub w plenerze — z zabawą, przytulaniem i prawdziwym śmiechem.', "Do 2 godzin\nW domu lub w plenerze\nok. 50 obrobionych zdjęć", '', 1 ),
		array( 'Sesja portretowa', 'sesja-portretowa', 'Portret, w którym się rozpoznasz', 'Portret osobisty lub wizerunkowy w miękkim, naturalnym świetle.', "Ok. 1 godziny\nPomoc w doborze stylizacji\nok. 20 obrobionych zdjęć", '', 1 ),
		array( 'Inne sesje indywidualne', 'inna-sesja', 'Masz pomysł? Porozmawiajmy', 'Rocznice, chrzciny, sesje kobiece, małe uroczystości — każdą wycenę przygotowuję indywidualnie.', '', '', 1 ),
	);
	$types = atelier_session_types();
	foreach ( $services as $i => $s ) {
		$session = sanitize_title( array_values( $types )[ min( $i, count( $types ) - 1 ) ] ?? '' );
		$pid     = wp_insert_post(
			array(
				'post_type'    => 'usluga',
				'post_status'  => 'publish',
				'post_title'   => $s[0],
				'post_name'    => $s[1],
				'post_excerpt' => $s[3],
				'menu_order'   => $i,
				'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $s[3] ) . '</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"atelier-demo-note"} --><p class="atelier-demo-note">Opis i cena przykładowe — uzupełnij w kokpicie: Oferta → ' . esc_html( $s[0] ) . '.</p><!-- /wp:paragraph -->',
				'meta_input'   => array(
					'_atelier_demo'       => 1,
					'_atelier_tagline'    => $s[2],
					'_atelier_features'   => $s[4],
					'_atelier_price'      => $s[5],
					'_atelier_individual' => $s[6],
					'_atelier_session'    => $session,
				),
			)
		);
		if ( $pid && ! is_wp_error( $pid ) ) {
			set_post_thumbnail( $pid, $images[ ( $i * 3 + 1 ) % count( $images ) ] );
		}
	}

	// 5. Opinie — WYRAŹNIE oznaczone jako przykładowe.
	for ( $i = 1; $i <= 3; $i++ ) {
		wp_insert_post(
			array(
				'post_type'    => 'opinia',
				'post_status'  => 'publish',
				'post_title'   => 'Przykładowa para ' . $i,
				'menu_order'   => $i,
				'post_content' => 'To miejsce na prawdziwą opinię Twoich klientów. Wklej tutaj ich słowa (za ich zgodą) i podaj źródło, np. Google lub Facebook. Ta opinia jest demonstracyjna i nie pochodzi od prawdziwego klienta.',
				'meta_input'   => array(
					'_atelier_demo'     => 1,
					'_atelier_occasion' => 'Opinia demonstracyjna',
					'_atelier_featured' => 1,
				),
			)
		);
	}

	// 6. FAQ (przykładowe odpowiedzi — do dostosowania).
	$faq = array(
		array( 'Jak wcześnie rezerwować termin?', 'Najpopularniejsze terminy (czerwiec–wrzesień, soboty) rezerwowane są zwykle z wyprzedzeniem 12–18 miesięcy. Najlepiej napisać od razu po ustaleniu daty ślubu.' ),
		array( 'Ile czeka się na zdjęcia?', 'Pierwszy podgląd kilkudziesięciu kadrów otrzymacie zwykle w ciągu tygodnia, a kompletny reportaż w terminie zapisanym w umowie. (Odpowiedź przykładowa — dostosuj.)' ),
		array( 'Czy fotografujesz poza Koszalinem?', 'Tak — pracuję w całym województwie zachodniopomorskim, na Pomorzu i w całej Polsce. Koszty dojazdu ustalamy indywidualnie.' ),
		array( 'Czy musimy umieć pozować?', 'Nie. Większość zdjęć powstaje bez pozowania — podpowiadam delikatnie tylko wtedy, gdy to potrzebne. Sesja narzeczeńska to świetny sposób, by się przekonać, że to naprawdę łatwe.' ),
		array( 'W jakiej formie otrzymamy zdjęcia?', 'W prywatnej galerii online, z możliwością pobrania plików w pełnej rozdzielczości oraz wersji do internetu. Dodatkowo można zamówić album.' ),
		array( 'Jak zarezerwować termin?', 'Wystarczy wypełnić formularz kontaktowy. Odpowiem z informacją o dostępności, a po rozmowie i podpisaniu umowy termin jest zarezerwowany.' ),
	);
	foreach ( $faq as $i => $f ) {
		wp_insert_post(
			array(
				'post_type'    => 'pytanie',
				'post_status'  => 'publish',
				'post_title'   => $f[0],
				'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $f[1] ) . '</p><!-- /wp:paragraph -->',
				'menu_order'   => $i,
				'meta_input'   => array( '_atelier_demo' => 1, '_atelier_featured' => $i < 4 ? 1 : 0 ),
			)
		);
	}

	// 7. Blog — szkice tematów (oznaczone jako demo).
	$posts = array(
		array( 'Jak przygotować się do sesji narzeczeńskiej?', 'Poradnik pary młodej' ),
		array( 'Najpiękniejsze miejsca na sesję ślubną na Pomorzu', 'Miejsca na sesję' ),
		array( 'Jak wygląda reportaż ślubny — dzień krok po kroku', 'Poradnik pary młodej' ),
		array( 'Poradnik dla przyszłej pary młodej: harmonogram dnia a światło', 'Poradnik pary młodej' ),
		array( 'Sesja ślubna nad morzem — kiedy i gdzie?', 'Miejsca na sesję' ),
	);
	foreach ( $posts as $i => $p ) {
		$cat = get_term_by( 'name', $p[1], 'category' );
		$pid = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $p[0],
				'post_excerpt'  => 'Wpis demonstracyjny — miejsce na Twój poradnik. Zastąp tę treść własnym tekstem.',
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( $i + 1 ) * DAY_IN_SECONDS * 4 ),
				'post_category' => $cat ? array( (int) $cat->term_id ) : array(),
				'post_content'  => '<!-- wp:paragraph {"className":"atelier-demo-note"} --><p class="atelier-demo-note">Wpis demonstracyjny — temat do rozwinięcia. Zastąp tę treść własnym tekstem.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Wstęp</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Tutaj opisz temat z własnej perspektywy i doświadczenia. Linkuj do powiązanych historii ślubnych i oferty — to pomaga czytelnikom i wyszukiwarkom.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Najważniejsze wskazówki</h2><!-- /wp:heading --><!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>Wskazówka pierwsza</li><!-- /wp:list-item --><!-- wp:list-item --><li>Wskazówka druga</li><!-- /wp:list-item --><!-- wp:list-item --><li>Wskazówka trzecia</li><!-- /wp:list-item --></ul><!-- /wp:list -->',
				'meta_input'    => array( '_atelier_demo' => 1 ),
			)
		);
		if ( $pid && ! is_wp_error( $pid ) ) {
			set_post_thumbnail( $pid, $images[ ( $i * 5 + 2 ) % count( $images ) ] );
		}
	}

	// 8. Przykładowe dane kontaktowe tylko, jeśli puste.
	$settings = (array) get_option( 'atelier_settings', array() );
	if ( empty( $settings['instagram'] ) ) {
		$settings['instagram']        = 'https://www.instagram.com/';
		$settings['instagram_handle'] = 'twoj.profil';
	}
	update_option( 'atelier_settings', $settings );
	delete_transient( 'atelier_featured_photos' );
}
