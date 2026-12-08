<?php
/**
 * Bloki dynamiczne motywu (kategoria „Atelier” w edytorze).
 *
 * Bloki są renderowane po stronie serwera (zawsze aktualne dane z kokpitu, zero JS w przeglądarce
 * poza tym, co niezbędne). Ich ustawienia (panel boczny edytora) są generowane z poniższych definicji —
 * nie wymaga to kompilacji (brak kroku build).
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definicje bloków: atrybuty + kontrolki panelu bocznego.
 */
function atelier_block_definitions() {
	$pt_opts  = array(
		'historia' => __( 'Historie ślubne', 'atelier' ),
		'sesja'    => __( 'Portfolio (sesje)', 'atelier' ),
		'all'      => __( 'Wszystkie realizacje', 'atelier' ),
	);
	$cat_opts = array( '' => __( '— dowolna —', 'atelier' ) );
	$terms    = get_terms( array( 'taxonomy' => 'kategoria_portfolio', 'hide_empty' => false ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$cat_opts[ $term->slug ] = $term->name;
		}
	}

	return array(
		'hero'            => array(
			'title'       => __( 'Ekran powitalny (pokaz zdjęć)', 'atelier' ),
			'description' => __( 'Pełnoekranowe zdjęcie lub pokaz 3–5 fotografii z nagłówkiem i przyciskiem.', 'atelier' ),
			'icon'        => 'cover-image',
			'controls'    => array(
				'images'        => array( 'type' => 'images', 'panel' => 'Zdjęcia', 'label' => __( 'Zdjęcia (1–6). Puste = okładki wyróżnionych historii', 'atelier' ), 'default' => array() ),
				'eyebrow'       => array( 'type' => 'text', 'panel' => 'Treść', 'label' => __( 'Nadtytuł', 'atelier' ), 'default' => 'Fotograf ślubny · Koszalin · Pomorze' ),
				'heading'       => array( 'type' => 'textarea', 'panel' => 'Treść', 'label' => __( 'Nagłówek', 'atelier' ), 'default' => 'Historie, które zostają na zawsze.' ),
				'subheading'    => array( 'type' => 'textarea', 'panel' => 'Treść', 'label' => __( 'Podtytuł', 'atelier' ), 'default' => 'Naturalna fotografia ślubna. Prawdziwe emocje. Ponadczasowe wspomnienia.' ),
				'buttonText'    => array( 'type' => 'text', 'panel' => 'Treść', 'label' => __( 'Tekst przycisku', 'atelier' ), 'default' => 'Odkryj moje historie' ),
				'buttonUrl'     => array( 'type' => 'url', 'panel' => 'Treść', 'label' => __( 'Link przycisku', 'atelier' ), 'default' => '/historie-slubne/' ),
				'secondaryText' => array( 'type' => 'text', 'panel' => 'Treść', 'label' => __( 'Drugi link (opcjonalnie)', 'atelier' ), 'default' => '' ),
				'secondaryUrl'  => array( 'type' => 'url', 'panel' => 'Treść', 'label' => __( 'Adres drugiego linku', 'atelier' ), 'default' => '' ),

				'transition'    => array( 'type' => 'select', 'panel' => 'Animacja pokazu', 'label' => __( 'Przejście między zdjęciami', 'atelier' ), 'options' => array( 'fade' => __( 'Przenikanie', 'atelier' ), 'slide' => __( 'Przesunięcie w bok', 'atelier' ), 'zoom' => __( 'Przenikanie z przybliżeniem', 'atelier' ), 'wipe' => __( 'Kurtyna (odsłanianie)', 'atelier' ), 'blur' => __( 'Rozmycie → ostrość', 'atelier' ), 'none' => __( 'Bez animacji (cięcie)', 'atelier' ) ), 'default' => 'fade' ),
				'speed'         => array( 'type' => 'select', 'panel' => 'Animacja pokazu', 'label' => __( 'Szybkość przejścia', 'atelier' ), 'options' => array( '0.7' => __( 'Szybko', 'atelier' ), '1.2' => __( 'Normalnie', 'atelier' ), '1.8' => __( 'Spokojnie', 'atelier' ), '2.6' => __( 'Bardzo wolno', 'atelier' ) ), 'default' => '1.8' ),
				'kenburns'      => array( 'type' => 'select', 'panel' => 'Animacja pokazu', 'label' => __( 'Ruch zdjęcia (efekt Ken Burns)', 'atelier' ), 'options' => array( 'zoom-out' => __( 'Powolne oddalanie', 'atelier' ), 'zoom-in' => __( 'Powolne przybliżanie', 'atelier' ), 'pan' => __( 'Przesuwanie w bok', 'atelier' ), 'none' => __( 'Brak (zdjęcie nieruchome)', 'atelier' ) ), 'default' => 'zoom-out' ),
				'autoplay'      => array( 'type' => 'toggle', 'panel' => 'Animacja pokazu', 'label' => __( 'Automatyczne przełączanie zdjęć', 'atelier' ), 'default' => true ),
				'interval'      => array( 'type' => 'range', 'panel' => 'Animacja pokazu', 'label' => __( 'Czas wyświetlania zdjęcia (s)', 'atelier' ), 'min' => 3, 'max' => 12, 'default' => 6 ),
				'pauseHover'    => array( 'type' => 'toggle', 'panel' => 'Animacja pokazu', 'label' => __( 'Zatrzymuj pokaz po najechaniu myszą', 'atelier' ), 'default' => false ),
				'textAnim'      => array( 'type' => 'select', 'panel' => 'Animacja pokazu', 'label' => __( 'Pojawianie się tekstu', 'atelier' ), 'options' => array( 'fade-up' => __( 'Wjazd od dołu', 'atelier' ), 'fade' => __( 'Przenikanie', 'atelier' ), 'blur' => __( 'Z rozmycia', 'atelier' ), 'none' => __( 'Bez animacji', 'atelier' ) ), 'default' => 'fade-up' ),

				'height'        => array( 'type' => 'select', 'panel' => 'Wygląd', 'label' => __( 'Wysokość', 'atelier' ), 'options' => array( 'full' => __( 'Pełny ekran', 'atelier' ), 'large' => __( 'Duża (85% ekranu)', 'atelier' ), 'medium' => __( 'Średnia (70% ekranu)', 'atelier' ) ), 'default' => 'full' ),
				'position'      => array( 'type' => 'select', 'panel' => 'Wygląd', 'label' => __( 'Położenie tekstu', 'atelier' ), 'options' => array( 'bottom-left' => __( 'Na dole, z lewej', 'atelier' ), 'center' => __( 'Na środku', 'atelier' ), 'bottom-center' => __( 'Na dole, wyśrodkowany', 'atelier' ) ), 'default' => 'bottom-left' ),
				'overlayType'   => array( 'type' => 'select', 'panel' => 'Wygląd', 'label' => __( 'Rodzaj przyciemnienia', 'atelier' ), 'options' => array( 'gradient' => __( 'Gradient od dołu (pod tekstem)', 'atelier' ), 'uniform' => __( 'Równomierne', 'atelier' ), 'none' => __( 'Brak', 'atelier' ) ), 'default' => 'gradient' ),
				'overlay'       => array( 'type' => 'range', 'panel' => 'Wygląd', 'label' => __( 'Siła przyciemnienia (%)', 'atelier' ), 'min' => 0, 'max' => 80, 'default' => 35 ),
				'controls'      => array( 'type' => 'select', 'panel' => 'Wygląd', 'label' => __( 'Wskaźnik zdjęć', 'atelier' ), 'options' => array( 'lines' => __( 'Kreski z paskiem postępu', 'atelier' ), 'numbers' => __( 'Numery (01 / 05)', 'atelier' ), 'none' => __( 'Ukryty', 'atelier' ) ), 'default' => 'lines' ),
				'arrows'        => array( 'type' => 'toggle', 'panel' => 'Wygląd', 'label' => __( 'Strzałki poprzednie / następne', 'atelier' ), 'default' => false ),
				'scrollHint'    => array( 'type' => 'toggle', 'panel' => 'Wygląd', 'label' => __( 'Napis „Przewiń” na dole', 'atelier' ), 'default' => true ),
			),
		),
		'stories'         => array(
			'title'       => __( 'Historie / realizacje', 'atelier' ),
			'description' => __( 'Wyróżnione lub najnowsze historie ślubne i sesje w układzie edytorskim.', 'atelier' ),
			'icon'        => 'heart',
			'controls'    => array(
				'source'      => array( 'type' => 'select', 'label' => __( 'Które realizacje', 'atelier' ), 'options' => array( 'featured' => __( 'Wyróżnione (★)', 'atelier' ), 'latest' => __( 'Najnowsze', 'atelier' ) ), 'default' => 'featured' ),
				'postType'    => array( 'type' => 'select', 'label' => __( 'Typ', 'atelier' ), 'options' => $pt_opts, 'default' => 'historia' ),
				'category'    => array( 'type' => 'select', 'label' => __( 'Kategoria portfolio', 'atelier' ), 'options' => $cat_opts, 'default' => '' ),
				'count'       => array( 'type' => 'range', 'label' => __( 'Liczba', 'atelier' ), 'min' => 1, 'max' => 12, 'default' => 4 ),
				'layout'      => array( 'type' => 'select', 'label' => __( 'Układ', 'atelier' ), 'options' => array( 'editorial' => __( 'Edytorski (asymetryczny)', 'atelier' ), 'grid' => __( 'Siatka', 'atelier' ), 'row' => __( 'Rząd (3 w linii)', 'atelier' ) ), 'default' => 'editorial' ),
				'showExcerpt' => array( 'type' => 'toggle', 'label' => __( 'Pokaż zajawkę', 'atelier' ), 'default' => true ),
			),
		),
		'portfolio'       => array(
			'title'       => __( 'Portfolio z filtrami', 'atelier' ),
			'description' => __( 'Masonry wszystkich realizacji z filtrowaniem według kategorii.', 'atelier' ),
			'icon'        => 'grid-view',
			'controls'    => array(
				'postType'   => array( 'type' => 'select', 'label' => __( 'Typ', 'atelier' ), 'options' => $pt_opts, 'default' => 'all' ),
				'showFilter' => array( 'type' => 'toggle', 'label' => __( 'Pokaż filtry kategorii', 'atelier' ), 'default' => true ),
				'count'      => array( 'type' => 'range', 'label' => __( 'Maks. liczba realizacji', 'atelier' ), 'min' => 6, 'max' => 120, 'default' => 60 ),
				'perPage'    => array( 'type' => 'range', 'label' => __( 'Widoczne przed „Pokaż więcej”', 'atelier' ), 'min' => 3, 'max' => 60, 'default' => 12 ),
			),
		),
		'services'        => array(
			'title'       => __( 'Oferta — usługi', 'atelier' ),
			'description' => __( 'Usługi z działu „Oferta”: zdjęcie, opis, cena i przycisk zapytania o termin.', 'atelier' ),
			'icon'        => 'tag',
			'controls'    => array(
				'layout'       => array( 'type' => 'select', 'label' => __( 'Układ', 'atelier' ), 'options' => array( 'cards' => __( 'Karty (strona główna)', 'atelier' ), 'alternating' => __( 'Naprzemienny, szczegółowy (strona Oferta)', 'atelier' ) ), 'default' => 'cards' ),
				'count'        => array( 'type' => 'range', 'label' => __( 'Liczba', 'atelier' ), 'min' => 1, 'max' => 20, 'default' => 6 ),
				'showPrice'    => array( 'type' => 'toggle', 'label' => __( 'Pokaż cenę', 'atelier' ), 'default' => true ),
				'showFeatures' => array( 'type' => 'toggle', 'label' => __( 'Pokaż listę „co zawiera”', 'atelier' ), 'default' => false ),
			),
		),
		'testimonials'    => array(
			'title'       => __( 'Opinie klientów', 'atelier' ),
			'description' => __( 'Opinie z działu „Opinie”.', 'atelier' ),
			'icon'        => 'format-quote',
			'controls'    => array(
				'featuredOnly' => array( 'type' => 'toggle', 'label' => __( 'Tylko oznaczone „na stronę główną”', 'atelier' ), 'default' => true ),
				'count'        => array( 'type' => 'range', 'label' => __( 'Liczba', 'atelier' ), 'min' => 1, 'max' => 30, 'default' => 6 ),
				'layout'       => array( 'type' => 'select', 'label' => __( 'Układ', 'atelier' ), 'options' => array( 'slider' => __( 'Karuzela', 'atelier' ), 'grid' => __( 'Lista / siatka', 'atelier' ) ), 'default' => 'slider' ),
			),
		),
		'faq'             => array(
			'title'       => __( 'FAQ — pytania i odpowiedzi', 'atelier' ),
			'description' => __( 'Pytania z działu „FAQ” (rozwijane, z danymi strukturalnymi).', 'atelier' ),
			'icon'        => 'editor-help',
			'controls'    => array(
				'featuredOnly' => array( 'type' => 'toggle', 'label' => __( 'Tylko oznaczone „na stronę główną”', 'atelier' ), 'default' => false ),
				'count'        => array( 'type' => 'range', 'label' => __( 'Liczba', 'atelier' ), 'min' => 1, 'max' => 50, 'default' => 8 ),
				'schema'       => array( 'type' => 'toggle', 'label' => __( 'Dane strukturalne FAQPage', 'atelier' ), 'default' => true ),
			),
		),
		'contact-form'    => array(
			'title'       => __( 'Formularz zapytania o termin', 'atelier' ),
			'description' => __( 'Formularz kontaktowy z ochroną antyspamową. Ustawienia: Wygląd → Ustawienia strony.', 'atelier' ),
			'icon'        => 'email',
			'controls'    => array(
				'buttonText' => array( 'type' => 'text', 'label' => __( 'Tekst przycisku', 'atelier' ), 'default' => 'Wyślij zapytanie' ),
				'intro'      => array( 'type' => 'textarea', 'label' => __( 'Tekst nad przyciskiem (opcjonalnie)', 'atelier' ), 'default' => '' ),
			),
		),
		'featured-photos' => array(
			'title'       => __( 'Wyróżnione kadry', 'atelier' ),
			'description' => __( 'Zdjęcia oznaczone gwiazdką ★ w galeriach historii i sesji.', 'atelier' ),
			'icon'        => 'star-filled',
			'controls'    => array(
				'count'  => array( 'type' => 'range', 'label' => __( 'Liczba zdjęć', 'atelier' ), 'min' => 3, 'max' => 30, 'default' => 9 ),
				'layout' => array( 'type' => 'select', 'label' => __( 'Układ', 'atelier' ), 'options' => array( 'masonry' => 'Masonry', 'strip' => __( 'Przewijany pas', 'atelier' ) ), 'default' => 'masonry' ),
			),
		),
		'day-chapters'    => array(
			'title'       => __( 'Dzień ślubu w rozdziałach', 'atelier' ),
			'description' => __( 'Pełnoekranowe zdjęcia, z których każde kolejne odsłania się od dołu: poranek, ceremonia, wesele… Zdjęcia: wyróżnione kadry (★) z galerii.', 'atelier' ),
			'icon'        => 'images-alt2',
			'controls'    => array(
				'chapters' => array( 'type' => 'textarea', 'label' => __( 'Rozdziały (jeden w wierszu: Tytuł | krótki opis)', 'atelier' ), 'default' => "Poranek | Przygotowania, nerwy i śmiech — zanim zacznie się dzień.\nCeremonia | Ślubowanie, łzy wzruszenia i pierwsze spojrzenia.\nWesele | Taniec, toasty i emocje, których nie da się zaplanować.\nWieczór | Ostatnie światło dnia i spokojne kadry we dwoje." ),
			),
		),
		'contact-links'   => array(
			'title'       => __( 'Przyciski kontaktu i social media', 'atelier' ),
			'description' => __( 'Instagram, Facebook, e-mail i telefon z Ustawień strony.', 'atelier' ),
			'icon'        => 'share',
			'controls'    => array(
				'style' => array( 'type' => 'select', 'label' => __( 'Styl', 'atelier' ), 'options' => array( 'list' => __( 'Lista z opisami', 'atelier' ), 'icons' => __( 'Same ikony', 'atelier' ) ), 'default' => 'list' ),
			),
		),
		'instagram'       => array(
			'title'       => __( 'Instagram', 'atelier' ),
			'description' => __( 'Elegancki odnośnik do profilu; opcjonalnie aktualne publikacje (kod z wtyczki w Ustawieniach strony).', 'atelier' ),
			'icon'        => 'instagram',
			'controls'    => array(
				'text' => array( 'type' => 'text', 'label' => __( 'Tekst', 'atelier' ), 'default' => 'Więcej kadrów i kulisy pracy na Instagramie' ),
			),
		),
		'partner-badges'  => array(
			'title'       => __( 'Odznaki i rekomendacje', 'atelier' ),
			'description' => __( 'Odznaki partnerów i portali (np. Wesele z Klasą) z Ustawień strony → Partnerzy i odznaki.', 'atelier' ),
			'icon'        => 'awards',
			'controls'    => array(),
		),
		'story-header'    => array(
			'title'       => __( 'Nagłówek historii', 'atelier' ),
			'description' => __( 'Zdjęcie otwierające, imiona, data i miejsce — dla szablonu historii.', 'atelier' ),
			'icon'        => 'format-image',
			'context'     => true,
			'controls'    => array(),
		),
		'story-gallery'   => array(
			'title'       => __( 'Galeria historii', 'atelier' ),
			'description' => __( 'Pełna galeria reportażowa bieżącej historii / sesji.', 'atelier' ),
			'icon'        => 'format-gallery',
			'context'     => true,
			'controls'    => array(),
		),
		'story-nav'       => array(
			'title'       => __( 'Poprzednia / następna historia', 'atelier' ),
			'description' => __( 'Nawigacja pomiędzy historiami.', 'atelier' ),
			'icon'        => 'leftright',
			'context'     => true,
			'controls'    => array(),
		),
		'related'         => array(
			'title'       => __( 'Powiązane historie', 'atelier' ),
			'description' => __( 'Inne realizacje z tej samej kategorii.', 'atelier' ),
			'icon'        => 'admin-links',
			'context'     => true,
			'controls'    => array(
				'count' => array( 'type' => 'range', 'label' => __( 'Liczba', 'atelier' ), 'min' => 2, 'max' => 6, 'default' => 3 ),
			),
		),
		'service-details' => array(
			'title'       => __( 'Szczegóły usługi', 'atelier' ),
			'description' => __( 'Cena, lista „co zawiera” i przycisk — dla szablonu usługi.', 'atelier' ),
			'icon'        => 'money-alt',
			'context'     => true,
			'controls'    => array(),
		),
		'story-meta'      => array(
			'title'       => __( 'Metryczka realizacji', 'atelier' ),
			'description' => __( 'Data, miejsce i kategoria — do kart w pętli zapytań.', 'atelier' ),
			'icon'        => 'calendar-alt',
			'context'     => true,
			'controls'    => array(),
		),
	);
}

add_action( 'init', 'atelier_register_blocks', 30 );
/**
 * Rejestracja bloków.
 */
function atelier_register_blocks() {
	wp_register_script(
		'atelier-blocks-editor',
		ATELIER_URI . '/assets/editor/blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n', 'wp-data' ),
		ATELIER_VERSION,
		true
	);

	$defs = atelier_block_definitions();
	$js   = array();
	foreach ( $defs as $slug => $def ) {
		$attributes = array();
		foreach ( $def['controls'] as $key => $control ) {
			$type = array(
				'images' => 'array',
				'toggle' => 'boolean',
				'range'  => 'number',
			)[ $control['type'] ] ?? 'string';
			$attributes[ $key ] = array( 'type' => $type, 'default' => $control['default'] );
		}
		$attributes['className'] = array( 'type' => 'string', 'default' => '' );
		$attributes['align']     = array( 'type' => 'string', 'default' => '' );

		$fn = 'atelier_render_' . str_replace( '-', '_', $slug );
		register_block_type(
			'atelier/' . $slug,
			array(
				'api_version'     => 3,
				'title'           => $def['title'],
				'description'     => $def['description'],
				'category'        => 'atelier',
				'attributes'      => $attributes,
				'uses_context'    => ! empty( $def['context'] ) ? array( 'postId', 'postType' ) : array(),
				'supports'        => array( 'align' => array( 'wide', 'full' ), 'html' => false, 'anchor' => true ),
				'editor_script'   => 'atelier-blocks-editor',
				'render_callback' => static function ( $attrs, $content, $block ) use ( $fn, $slug ) {
					if ( ! function_exists( $fn ) ) {
						return '';
					}
					$html = call_user_func( $fn, $attrs, $block );
					if ( '' === $html ) {
						return atelier_is_editor_preview() ? '<p class="atelier-empty-note">' . esc_html__( 'Brak treści do wyświetlenia — dodaj ją w kokpicie lub zmień ustawienia bloku.', 'atelier' ) . '</p>' : '';
					}
					$classes = trim( 'atelier-block atelier-block--' . $slug . ' ' . ( $attrs['className'] ?? '' ) . ( ! empty( $attrs['align'] ) ? ' align' . $attrs['align'] : '' ) );
					return '<div class="' . esc_attr( $classes ) . '">' . $html . '</div>';
				},
			)
		);
		$js[ 'atelier/' . $slug ] = array(
			'title'       => $def['title'],
			'description' => $def['description'],
			'icon'        => $def['icon'],
			'controls'    => $def['controls'],
		);
	}
	wp_localize_script( 'atelier-blocks-editor', 'atelierBlocks', $js );
}

/**
 * Czy jesteśmy w podglądzie edytora (ServerSideRender).
 */
function atelier_is_editor_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST && is_user_logged_in();
}

/**
 * ID bieżącej realizacji: z kontekstu bloku albo (w edytorze szablonów) najnowsza historia.
 *
 * @param WP_Block|null $block Blok.
 * @param array         $types Dozwolone typy.
 */
function atelier_context_post_id( $block, $types = null ) {
	$types = $types ?? atelier_gallery_post_types();
	$id    = 0;
	if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
		$id = (int) $block->context['postId'];
	} elseif ( is_singular() ) {
		$id = (int) get_queried_object_id();
	} elseif ( get_the_ID() ) {
		$id = (int) get_the_ID(); // Podgląd w edytorze (block-renderer z parametrem post_id).
	}
	if ( $id && in_array( get_post_type( $id ), $types, true ) ) {
		return $id;
	}
	if ( atelier_is_editor_preview() ) {
		$latest = get_posts( array( 'post_type' => $types, 'numberposts' => 1, 'fields' => 'ids' ) );
		return $latest ? (int) $latest[0] : 0;
	}
	return 0;
}

add_filter(
	'block_categories_all',
	static function ( $cats ) {
		array_unshift( $cats, array( 'slug' => 'atelier', 'title' => __( 'Atelier — fotografia', 'atelier' ), 'icon' => 'camera' ) );
		return $cats;
	}
);

add_action(
	'init',
	static function () {
		register_block_style( 'core/button', array( 'name' => 'atelier-solid', 'label' => __( 'Wypełniony (szampan)', 'atelier' ) ) );
		register_block_style( 'core/button', array( 'name' => 'atelier-cta', 'label' => __( 'Przycisk w nagłówku', 'atelier' ) ) );
		register_block_style( 'core/button', array( 'name' => 'atelier-text', 'label' => __( 'Link ze strzałką', 'atelier' ) ) );
		register_block_style( 'core/image', array( 'name' => 'atelier-frame', 'label' => __( 'Z przesuniętą ramką', 'atelier' ) ) );
		register_block_style( 'core/group', array( 'name' => 'atelier-reveal', 'label' => __( 'Pojawianie się przy przewijaniu', 'atelier' ) ) );
		register_block_style( 'core/heading', array( 'name' => 'atelier-eyebrow', 'label' => __( 'Nadtytuł (małe litery)', 'atelier' ) ) );
	}
);
