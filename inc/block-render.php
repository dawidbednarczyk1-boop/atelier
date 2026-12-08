<?php
/**
 * Renderowanie bloków dynamicznych.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nagłówek z ręcznymi łamaniami wiersza (nowa linia = <br>), bez HTML od użytkownika.
 *
 * @param string $text Tekst.
 */
function atelier_lines( $text ) {
	return nl2br( esc_html( (string) $text ), false );
}

/**
 * Imiona pary z elegancką kursywą dla „&” / „i”.
 *
 * @param int $post_id ID.
 */
function atelier_couple_html( $post_id ) {
	$name = atelier_meta( $post_id, 'couple' );
	$name = $name ? $name : get_the_title( $post_id );
	$html = esc_html( $name );
	return preg_replace( '/\s(&amp;|i|\+)\s/u', ' <em class="atelier-amp">$1</em> ', $html, 1 );
}

/**
 * Metryczka: data · miejsce.
 *
 * @param int  $post_id ID.
 * @param bool $venue   Czy dodać nazwę miejsca uroczystości.
 */
function atelier_story_meta_line( $post_id, $venue = false ) {
	$parts = array();
	$date  = atelier_meta( $post_id, 'date' );
	if ( $date ) {
		$parts[] = '<time datetime="' . esc_attr( $date ) . '">' . esc_html( atelier_format_date( $date ) ) . '</time>';
	}
	if ( $venue && atelier_meta( $post_id, 'venue' ) ) {
		$parts[] = esc_html( atelier_meta( $post_id, 'venue' ) );
	}
	if ( atelier_meta( $post_id, 'location' ) ) {
		$parts[] = esc_html( atelier_meta( $post_id, 'location' ) );
	}
	return implode( '<span class="atelier-dot" aria-hidden="true"> · </span>', $parts );
}

/**
 * Zapytanie o realizacje (publiczne, bez galerii prywatnych).
 *
 * @param array $args Argumenty.
 */
function atelier_query_stories( $args ) {
	$args = wp_parse_args( $args, array( 'postType' => 'historia', 'source' => 'latest', 'category' => '', 'count' => 6, 'exclude' => array() ) );
	$q    = array(
		'post_type'           => 'all' === $args['postType'] ? atelier_gallery_post_types() : $args['postType'],
		'posts_per_page'      => (int) $args['count'],
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'post__not_in'        => (array) $args['exclude'],
		'meta_query'          => array( atelier_public_meta_query() ), // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( 'featured' === $args['source'] ) {
		$q['meta_query'][] = array( 'key' => '_atelier_featured', 'value' => '1' );
		$q['orderby']      = array( 'menu_order' => 'ASC', 'date' => 'DESC' );
	}
	if ( $args['category'] ) {
		$q['tax_query'] = array( array( 'taxonomy' => 'kategoria_portfolio', 'field' => 'slug', 'terms' => (array) $args['category'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $q );
	// Gdy brak wyróżnionych — pokaż najnowsze, żeby sekcja nie była pusta.
	if ( ! $posts && 'featured' === $args['source'] ) {
		$args['source'] = 'latest';
		return atelier_query_stories( $args );
	}
	return $posts;
}

/**
 * Karta realizacji.
 *
 * @param WP_Post $post    Wpis.
 * @param string  $size    Rozmiar.
 * @param string  $sizes   Atrybut sizes.
 * @param bool    $excerpt Zajawka.
 * @param string  $class   Klasa.
 */
function atelier_story_card( $post, $size, $sizes, $excerpt = true, $class = '' ) {
	$link  = get_permalink( $post );
	$cover = atelier_cover_id( $post->ID );
	$terms = get_the_terms( $post->ID, 'kategoria_portfolio' );
	$label = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
	$html  = '<article class="atelier-story-card atelier-reveal ' . esc_attr( $class ) . '">';
	$html .= '<a class="atelier-story-card__media" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">';
	if ( $cover ) {
		$html .= wp_get_attachment_image( $cover, $size, false, array( 'sizes' => $sizes, 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
	}
	$html .= '</a><div class="atelier-story-card__body">';
	$meta  = atelier_story_meta_line( $post->ID );
	if ( $label || $meta ) {
		$html .= '<p class="atelier-story-card__meta">' . ( $label ? '<span class="atelier-story-card__cat">' . esc_html( $label ) . '</span>' : '' ) . $meta . '</p>';
	}
	$html .= '<h3 class="atelier-story-card__title"><a href="' . esc_url( $link ) . '">' . atelier_couple_html( $post->ID ) . '</a></h3>';
	if ( $excerpt && has_excerpt( $post ) ) {
		$html .= '<p class="atelier-story-card__excerpt">' . esc_html( wp_trim_words( get_the_excerpt( $post ), 26 ) ) . '</p>';
	}
	$html .= '<a class="atelier-link" href="' . esc_url( $link ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s tytuł */ __( 'Zobacz historię: %s', 'atelier' ), get_the_title( $post ) ) ) . '">' . esc_html__( 'Zobacz historię', 'atelier' ) . atelier_icon( 'arrow' ) . '</a>';
	return $html . '</div></article>';
}

/* ------------------------------------------------------------------------- */

/**
 * Ekran powitalny.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_hero( $a ) {
	$ids = array_values( array_filter( array_map( 'absint', (array) $a['images'] ) ) );
	if ( ! $ids ) {
		foreach ( atelier_query_stories( array( 'source' => 'featured', 'postType' => 'all', 'count' => 4 ) ) as $p ) {
			$c = atelier_cover_id( $p->ID );
			if ( $c ) {
				$ids[] = $c;
			}
		}
	}
	$ids      = array_slice( $ids, 0, 6 );
	$interval = max( 3, min( 12, (int) $a['interval'] ) ) * 1000;
	$pick     = static function ( $key, $allowed, $default ) use ( $a ) {
		$v = isset( $a[ $key ] ) ? (string) $a[ $key ] : $default;
		return in_array( $v, $allowed, true ) ? $v : $default;
	};
	$position   = $pick( 'position', array( 'bottom-left', 'center', 'bottom-center' ), 'bottom-left' );
	$transition = $pick( 'transition', array( 'fade', 'slide', 'zoom', 'wipe', 'blur', 'none' ), 'fade' );
	$speed      = (float) $pick( 'speed', array( '0.7', '1.2', '1.8', '2.6' ), '1.8' );
	$kenburns   = $pick( 'kenburns', array( 'zoom-out', 'zoom-in', 'pan', 'none' ), 'zoom-out' );
	$text_anim  = $pick( 'textAnim', array( 'fade-up', 'fade', 'blur', 'none' ), 'fade-up' );
	$height     = $pick( 'height', array( 'full', 'large', 'medium' ), 'full' );
	$overlay_t  = $pick( 'overlayType', array( 'gradient', 'uniform', 'none' ), 'gradient' );
	$controls   = $pick( 'controls', array( 'lines', 'numbers', 'none' ), 'lines' );
	$autoplay   = ! isset( $a['autoplay'] ) || ! empty( $a['autoplay'] );
	$classes    = array(
		'atelier-hero',
		'atelier-hero--' . $position,
		'atelier-hero--t-' . $transition,
		'atelier-hero--kb-' . $kenburns,
		'atelier-hero--text-' . $text_anim,
		'atelier-hero--h-' . $height,
		'atelier-hero--ov-' . $overlay_t,
		'atelier-hero--ctrl-' . $controls,
	);
	$html = sprintf(
		'<section class="%1$s" style="--overlay:%2$s;--speed:%3$ss;--kb:%4$ss" data-interval="%5$d" data-speed="%6$d" data-autoplay="%7$d" data-pause-hover="%8$d">',
		esc_attr( implode( ' ', $classes ) ),
		esc_attr( max( 0, min( 80, (int) $a['overlay'] ) ) / 100 ),
		esc_attr( $speed ),
		esc_attr( $interval / 1000 + $speed + 1 ),
		(int) $interval,
		(int) ( $speed * 1000 ),
		$autoplay ? 1 : 0,
		empty( $a['pauseHover'] ) ? 0 : 1
	);
	$html    .= '<div class="atelier-hero__slides">';
	foreach ( $ids as $i => $id ) {
		$attrs = array( 'sizes' => '100vw', 'alt' => 0 === $i ? atelier_image_alt( $id, '' ) : '', 'decoding' => 0 === $i ? 'sync' : 'async' );
		if ( 0 === $i ) {
			$attrs['loading']       = false;
			$attrs['fetchpriority'] = 'high';
		} else {
			$attrs['loading']       = 'lazy';
			$attrs['fetchpriority'] = 'low';
		}
		$html .= '<figure class="atelier-hero__slide' . ( 0 === $i ? ' is-active' : '' ) . '"' . ( $i ? ' aria-hidden="true"' : '' ) . '>' . wp_get_attachment_image( $id, 'atelier-xl', false, $attrs ) . '</figure>';
	}
	if ( ! $ids ) {
		$html .= '<div class="atelier-hero__placeholder"></div>';
	}
	$html .= '</div><div class="atelier-hero__content">';
	if ( $a['eyebrow'] ) {
		$html .= '<p class="atelier-eyebrow atelier-hero__eyebrow">' . esc_html( $a['eyebrow'] ) . '</p>';
	}
	$html .= '<h1 class="atelier-hero__title">' . atelier_lines( $a['heading'] ) . '</h1>';
	if ( $a['subheading'] ) {
		$html .= '<p class="atelier-hero__sub">' . atelier_lines( $a['subheading'] ) . '</p>';
	}
	if ( $a['buttonText'] || $a['secondaryText'] ) {
		$html .= '<div class="atelier-hero__actions">';
		if ( $a['buttonText'] ) {
			$html .= '<a class="atelier-btn atelier-btn--light" href="' . esc_url( $a['buttonUrl'] ? $a['buttonUrl'] : '#' ) . '"><span>' . esc_html( $a['buttonText'] ) . '</span></a>';
		}
		if ( $a['secondaryText'] && $a['secondaryUrl'] ) {
			$html .= '<a class="atelier-link atelier-link--light" href="' . esc_url( $a['secondaryUrl'] ) . '">' . esc_html( $a['secondaryText'] ) . atelier_icon( 'arrow' ) . '</a>';
		}
		$html .= '</div>';
	}
	$html .= '</div>';
	if ( count( $ids ) > 1 && ! empty( $a['arrows'] ) ) {
		$html .= '<button type="button" class="atelier-hero__arrow atelier-hero__arrow--prev" aria-label="' . esc_attr__( 'Poprzednie zdjęcie', 'atelier' ) . '">' . atelier_icon( 'arrow-left' ) . '</button>';
		$html .= '<button type="button" class="atelier-hero__arrow atelier-hero__arrow--next" aria-label="' . esc_attr__( 'Następne zdjęcie', 'atelier' ) . '">' . atelier_icon( 'arrow' ) . '</button>';
	}
	if ( count( $ids ) > 1 ) {
		$html .= '<div class="atelier-hero__controls">';
		if ( 'numbers' === $controls ) {
			$html .= '<p class="atelier-hero__counter" aria-hidden="true"><span class="atelier-hero__counter-current">01</span> / ' . esc_html( str_pad( (string) count( $ids ), 2, '0', STR_PAD_LEFT ) ) . '</p>';
		}
	}
	if ( count( $ids ) > 1 && $autoplay ) {
		$html .= '<button type="button" class="atelier-hero__pause" aria-pressed="false" aria-label="' . esc_attr__( 'Wstrzymaj pokaz zdjęć', 'atelier' ) . '" data-label-play="' . esc_attr__( 'Wznów pokaz zdjęć', 'atelier' ) . '" data-label-pause="' . esc_attr__( 'Wstrzymaj pokaz zdjęć', 'atelier' ) . '"><span aria-hidden="true"></span></button>';
	}
	if ( count( $ids ) > 1 ) {
		$html .= '<ol class="atelier-hero__dots">';
		foreach ( $ids as $i => $id ) {
			/* translators: %d numer zdjęcia */
			$html .= '<li><button type="button" data-index="' . (int) $i . '" aria-label="' . esc_attr( sprintf( __( 'Zdjęcie %d', 'atelier' ), $i + 1 ) ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '><span></span></button></li>';
		}
		$html .= '</ol></div>';
	}
	if ( ! isset( $a['scrollHint'] ) || ! empty( $a['scrollHint'] ) ) {
		$html .= '<a class="atelier-hero__scroll" href="#tresc"><span>' . esc_html__( 'Przewiń', 'atelier' ) . '</span></a>';
	}
	return $html . '</section><span id="tresc" class="atelier-anchor"></span>';
}

/**
 * Historie / realizacje.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_stories( $a ) {
	$posts = atelier_query_stories( $a );
	if ( ! $posts ) {
		return '';
	}
	$layout = in_array( $a['layout'], array( 'editorial', 'grid', 'row' ), true ) ? $a['layout'] : 'editorial';
	$html   = '<div class="atelier-stories atelier-stories--' . esc_attr( $layout ) . '">';
	foreach ( $posts as $i => $post ) {
		if ( 'editorial' === $layout ) {
			$big   = 0 === $i % 3;
			$html .= atelier_story_card( $post, $big ? 'atelier-l' : 'atelier-portrait', $big ? '(min-width: 900px) 62vw, 94vw' : '(min-width: 900px) 36vw, 94vw', ! empty( $a['showExcerpt'] ), $big ? 'is-large' : 'is-portrait' );
		} else {
			$html .= atelier_story_card( $post, 'atelier-portrait', '(min-width: 1100px) 30vw, (min-width: 640px) 46vw, 94vw', ! empty( $a['showExcerpt'] ) );
		}
	}
	return $html . '</div>';
}

/**
 * Portfolio z filtrami.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_portfolio( $a ) {
	$posts = atelier_query_stories( array( 'postType' => $a['postType'], 'count' => (int) $a['count'] ) );
	if ( ! $posts ) {
		return '';
	}
	$per    = max( 3, (int) $a['perPage'] );
	$active = isset( $_GET['kategoria'] ) ? sanitize_title( wp_unslash( $_GET['kategoria'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$used   = array();
	$tiles  = '';
	foreach ( $posts as $i => $post ) {
		$terms = get_the_terms( $post->ID, 'kategoria_portfolio' );
		$slugs = array();
		$label = '';
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$slugs[]          = $t->slug;
				$used[ $t->slug ] = $t;
			}
			$label = $terms[0]->name;
		}
		$cover = atelier_cover_id( $post->ID );
		if ( ! $cover ) {
			continue;
		}
		$ratio  = atelier_image_ratio( $cover );
		$tiles .= '<article class="atelier-tile' . ( $i >= $per ? ' is-paged' : '' ) . '" data-cats="' . esc_attr( implode( ' ', $slugs ) ) . '" style="--ratio:' . esc_attr( round( $ratio, 4 ) ) . '">';
		$tiles .= '<a class="atelier-tile__link" href="' . esc_url( get_permalink( $post ) ) . '">';
		$tiles .= wp_get_attachment_image( $cover, 'atelier-m', false, array( 'sizes' => '(min-width: 1100px) 31vw, (min-width: 640px) 47vw, 94vw', 'loading' => $i < 3 ? 'eager' : 'lazy', 'decoding' => 'async', 'alt' => '' ) );
		$tiles .= '<span class="atelier-tile__overlay"><span class="atelier-tile__cat">' . esc_html( $label ) . '</span><span class="atelier-tile__title">' . atelier_couple_html( $post->ID ) . '</span>';
		$meta   = atelier_story_meta_line( $post->ID );
		if ( $meta ) {
			$tiles .= '<span class="atelier-tile__meta">' . wp_strip_all_tags( $meta, true ) . '</span>';
		}
		$tiles .= '</span></a></article>';
	}

	$html = '<div class="atelier-portfolio" data-per-page="' . (int) $per . '"' . ( $active ? ' data-active="' . esc_attr( $active ) . '"' : '' ) . '>';
	if ( ! empty( $a['showFilter'] ) && count( $used ) > 1 ) {
		$all_terms = get_terms( array( 'taxonomy' => 'kategoria_portfolio', 'hide_empty' => true, 'orderby' => 'term_order' ) );
		$html     .= '<nav class="atelier-filter" aria-label="' . esc_attr__( 'Filtruj portfolio według kategorii', 'atelier' ) . '"><ul>';
		$html     .= '<li><a href="' . esc_url( remove_query_arg( 'kategoria' ) ) . '" data-filter="*"' . ( $active ? '' : ' aria-current="true"' ) . '>' . esc_html__( 'Wszystkie', 'atelier' ) . '</a></li>';
		foreach ( (array) $all_terms as $t ) {
			if ( ! isset( $used[ $t->slug ] ) ) {
				continue;
			}
			$html .= '<li><a href="' . esc_url( get_term_link( $t ) ) . '" data-filter="' . esc_attr( $t->slug ) . '"' . ( $active === $t->slug ? ' aria-current="true"' : '' ) . '>' . esc_html( $t->name ) . '</a></li>';
		}
		$html .= '</ul></nav>';
	}
	$html .= '<div class="atelier-masonry">' . $tiles . '</div>';
	$html .= '<div class="atelier-portfolio__more"><button type="button" class="atelier-btn" hidden>' . esc_html__( 'Pokaż więcej', 'atelier' ) . '</button></div>';
	$html .= '<p class="screen-reader-text atelier-portfolio__status" aria-live="polite"></p>';
	return $html . '</div>';
}

/**
 * Oferta — usługi.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_services( $a ) {
	$posts = get_posts( array( 'post_type' => 'usluga', 'posts_per_page' => (int) $a['count'], 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ), 'no_found_rows' => true ) );
	if ( ! $posts ) {
		return '';
	}
	$alt  = 'alternating' === $a['layout'];
	$html = '<div class="atelier-services atelier-services--' . ( $alt ? 'alternating' : 'cards' ) . '">';
	foreach ( $posts as $i => $p ) {
		$html .= '<article class="atelier-service atelier-reveal" id="' . esc_attr( $p->post_name ) . '">';
		$thumb = get_post_thumbnail_id( $p );
		$html .= '<a class="atelier-service__media" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">';
		if ( $thumb ) {
			$html .= wp_get_attachment_image( $thumb, $alt ? 'atelier-l' : 'atelier-portrait', false, array( 'sizes' => $alt ? '(min-width: 900px) 50vw, 94vw' : '(min-width: 1100px) 30vw, (min-width: 640px) 46vw, 94vw', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) );
		}
		$html .= '</a><div class="atelier-service__body">';
		$html .= '<p class="atelier-service__num" aria-hidden="true">' . esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ) . '</p>';
		$htag  = $alt ? 'h2' : 'h3'; // Strona Oferta: usługi to główne sekcje (H2); na stronie głównej są pod nagłówkiem sekcji (H3).
		$html .= '<' . $htag . ' class="atelier-service__title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></' . $htag . '>';
		$tag   = atelier_meta( $p->ID, 'tagline' );
		if ( $tag ) {
			$html .= '<p class="atelier-service__tagline">' . esc_html( $tag ) . '</p>';
		}
		if ( has_excerpt( $p ) ) {
			$html .= '<p class="atelier-service__excerpt">' . esc_html( get_the_excerpt( $p ) ) . '</p>';
		}
		if ( ! empty( $a['showFeatures'] ) ) {
			$html .= atelier_service_features( $p->ID );
		}
		$html .= '<div class="atelier-service__footer">';
		if ( ! empty( $a['showPrice'] ) ) {
			$html .= atelier_service_price( $p->ID );
		}
		$html .= atelier_service_cta( $p->ID ) . '</div></div></article>';
	}
	return $html . '</div>';
}

/**
 * Cena usługi.
 *
 * @param int $id ID.
 */
function atelier_service_price( $id ) {
	$price = atelier_meta( $id, 'price' );
	if ( $price && ! atelier_meta( $id, 'individual' ) ) {
		return '<p class="atelier-service__price">' . esc_html( $price ) . '</p>';
	}
	if ( atelier_meta( $id, 'individual' ) || ! $price ) {
		return '<p class="atelier-service__price is-individual">' . esc_html__( 'Oferta indywidualna', 'atelier' ) . '</p>';
	}
	return '';
}

/**
 * Lista „co zawiera”.
 *
 * @param int $id ID.
 */
function atelier_service_features( $id ) {
	$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) atelier_meta( $id, 'features' ) ) ) );
	if ( ! $lines ) {
		return '';
	}
	return '<ul class="atelier-service__features">' . implode( '', array_map( static fn( $l ) => '<li>' . esc_html( $l ) . '</li>', $lines ) ) . '</ul>';
}

/**
 * Przycisk „Zapytaj o termin” z automatycznym wyborem rodzaju sesji w formularzu.
 *
 * @param int $id ID usługi.
 */
function atelier_service_cta( $id ) {
	$types   = atelier_session_types();
	$session = atelier_meta( $id, 'session' );
	$label   = $session && isset( $types[ $session ] ) ? $session : sanitize_title( get_the_title( $id ) );
	$text    = atelier_meta( $id, 'cta' ) ? atelier_meta( $id, 'cta' ) : atelier_option( 'cta_label', __( 'Zapytaj o termin', 'atelier' ) );
	return '<a class="atelier-btn" href="' . esc_url( atelier_contact_url( $label ) ) . '"><span>' . esc_html( $text ) . '</span></a>';
}

/**
 * Opinie.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_testimonials( $a ) {
	$q = array( 'post_type' => 'opinia', 'posts_per_page' => (int) $a['count'], 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ), 'no_found_rows' => true );
	if ( ! empty( $a['featuredOnly'] ) ) {
		$q['meta_query'] = array( array( 'key' => '_atelier_featured', 'value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $q );
	if ( ! $posts ) {
		return '';
	}
	$sources = array( 'google' => 'Google', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'email' => __( 'e-mail', 'atelier' ), 'other' => '' );
	$slider  = 'slider' === $a['layout'];
	$html    = '<div class="atelier-testimonials atelier-testimonials--' . ( $slider ? 'slider' : 'grid' ) . '"' . ( $slider ? ' data-slider' : '' ) . '>';
	$html   .= '<div class="atelier-testimonials__track"' . ( $slider ? ' tabindex="0" role="region" aria-label="' . esc_attr__( 'Opinie klientów — przewiń w bok', 'atelier' ) . '"' : '' ) . '>';
	foreach ( $posts as $p ) {
		$html .= '<figure class="atelier-testimonial">';
		$html .= '<blockquote class="atelier-testimonial__quote">' . wp_kses_post( wpautop( $p->post_content ) ) . '</blockquote>';
		$html .= '<figcaption class="atelier-testimonial__by">';
		if ( has_post_thumbnail( $p ) ) {
			$html .= get_the_post_thumbnail( $p, 'thumbnail', array( 'class' => 'atelier-testimonial__photo', 'loading' => 'lazy', 'alt' => '' ) );
		}
		$html .= '<span><cite>' . esc_html( get_the_title( $p ) ) . '</cite>';
		$occ   = atelier_meta( $p->ID, 'occasion' );
		$story = (int) atelier_meta( $p->ID, 'story' );
		if ( $occ ) {
			$html .= '<span class="atelier-testimonial__occasion">' . ( $story && 'publish' === get_post_status( $story ) && ! post_password_required( $story ) ? '<a href="' . esc_url( get_permalink( $story ) ) . '">' . esc_html( $occ ) . '</a>' : esc_html( $occ ) ) . '</span>';
		}
		$src = atelier_meta( $p->ID, 'source' );
		if ( $src && ! empty( $sources[ $src ] ) ) {
			/* translators: %s: źródło, np. Google */
			$label = sprintf( __( 'Opinia z: %s', 'atelier' ), $sources[ $src ] );
			$url   = atelier_meta( $p->ID, 'source_url' );
			$html .= '<span class="atelier-testimonial__source">' . ( $url ? '<a href="' . esc_url( $url ) . '" rel="noopener nofollow" target="_blank">' . esc_html( $label ) . '</a>' : esc_html( $label ) ) . '</span>';
		}
		$html .= '</span></figcaption></figure>';
	}
	$html .= '</div>';
	if ( $slider && count( $posts ) > 1 ) {
		$html .= '<div class="atelier-slider-nav"><button type="button" class="atelier-slider-nav__prev" aria-label="' . esc_attr__( 'Poprzednia opinia', 'atelier' ) . '">' . atelier_icon( 'arrow-left' ) . '</button><button type="button" class="atelier-slider-nav__next" aria-label="' . esc_attr__( 'Następna opinia', 'atelier' ) . '">' . atelier_icon( 'arrow' ) . '</button></div>';
	}
	return $html . '</div>';
}

/**
 * FAQ.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_faq( $a ) {
	$q = array( 'post_type' => 'pytanie', 'posts_per_page' => (int) $a['count'], 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ), 'no_found_rows' => true );
	if ( ! empty( $a['featuredOnly'] ) ) {
		$q['meta_query'] = array( array( 'key' => '_atelier_featured', 'value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$posts = get_posts( $q );
	if ( ! $posts ) {
		return '';
	}
	$html   = '<div class="atelier-faq">';
	$schema = array();
	foreach ( $posts as $p ) {
		$answer = apply_filters( 'the_content', $p->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		$html  .= '<details class="atelier-faq__item atelier-reveal"><summary><span>' . esc_html( get_the_title( $p ) ) . '</span><span class="atelier-faq__icon" aria-hidden="true"></span></summary><div class="atelier-faq__answer">' . $answer . '</div></details>';
		$schema[] = array(
			'@type'          => 'Question',
			'name'           => wp_strip_all_tags( get_the_title( $p ) ),
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $answer ) ),
		);
	}
	$html .= '</div>';
	if ( ! empty( $a['schema'] ) && ! atelier_seo_plugin_active() && ! atelier_is_editor_preview() ) {
		$html .= '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $schema ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>';
	}
	return $html;
}

/**
 * Wyróżnione kadry.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_featured_photos( $a ) {
	$photos = atelier_featured_photos( (int) $a['count'] );
	if ( ! $photos ) {
		return '';
	}
	wp_enqueue_script( 'atelier-lightbox' );
	$strip = 'strip' === $a['layout'];
	$html  = '<div class="atelier-featured-photos atelier-featured-photos--' . ( $strip ? 'strip' : 'masonry' ) . '" data-gallery="featured">';
	foreach ( $photos as $ph ) {
		$caption = get_the_title( $ph['post'] );
		$html   .= atelier_gallery_figure( $ph['id'], $strip ? '(min-width: 900px) 30vw, 70vw' : '(min-width: 1100px) 33vw, (min-width: 640px) 50vw, 100vw', array( 'alt' => $caption, 'group' => 'featured', 'class' => 'atelier-reveal', 'size' => 'atelier-l' ) );
	}
	return $html . '</div>';
}

/**
 * Dzień ślubu w rozdziałach: pełnoekranowe zdjęcia odsłaniane kolejno przy przewijaniu.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_day_chapters( $a ) {
	$rows = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $a['chapters'] ) ) ) );
	$rows = array_slice( $rows, 0, 5 );
	$ids  = array();
	foreach ( atelier_featured_photos( 20 ) as $ph ) {
		$ids[ $ph['id'] ] = $ph['id'];
	}
	if ( count( $ids ) < 3 ) {
		foreach ( atelier_query_stories( array( 'source' => 'latest', 'postType' => 'all', 'count' => 6 ) ) as $p ) {
			$c = atelier_cover_id( $p->ID );
			if ( $c ) {
				$ids[ $c ] = $c;
			}
		}
	}
	$ids = array_values( $ids );
	$n   = min( count( $rows ), count( $ids ) );
	if ( $n < 3 ) {
		return '';
	}
	$html = '<section class="atelier-chapters" aria-label="' . esc_attr__( 'Dzień ślubu w rozdziałach', 'atelier' ) . '" style="--n:' . (int) $n . '"><div class="atelier-chapters__stage">';
	for ( $i = 0; $i < $n; $i++ ) {
		$parts = array_map( 'trim', explode( '|', $rows[ $i ], 2 ) );
		$html .= '<figure class="atelier-chapter' . ( 0 === $i ? ' is-first' : '' ) . '" style="--i:' . (int) $i . '">';
		$html .= wp_get_attachment_image( $ids[ $i ], 'atelier-xl', false, array( 'sizes' => '100vw', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => atelier_image_alt( $ids[ $i ], '' ) ) );
		$html .= '<div class="atelier-chapter__panel"><p class="atelier-chapter__no" aria-hidden="true">' . esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ) . '</p><h3 class="atelier-chapter__title">' . esc_html( $parts[0] ) . '</h3>';
		if ( ! empty( $parts[1] ) ) {
			$html .= '<p class="atelier-chapter__text">' . esc_html( $parts[1] ) . '</p>';
		}
		$html .= '</div></figure>';
	}
	return $html . '</div></section>';
}

/**
 * Przyciski kontaktowe.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_contact_links( $a ) {
	$items = array();
	foreach ( atelier_social_profiles() as $key => $p ) {
		if ( in_array( $key, array( 'instagram', 'facebook' ), true ) ) {
			$handle  = 'instagram' === $key && atelier_option( 'instagram_handle' ) ? '@' . ltrim( atelier_option( 'instagram_handle' ), '@' ) : $p['label'];
			$items[] = array( $key, $p['url'], $p['label'], $handle, true );
		}
	}
	$email = atelier_option( 'public_email' );
	if ( $email && is_email( $email ) ) {
		$items[] = array( 'mail', 'mailto:' . antispambot( $email ), __( 'E-mail', 'atelier' ), antispambot( $email ), false );
	}
	$phone = atelier_option( 'phone' );
	if ( $phone ) {
		$items[] = array( 'phone', 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ), __( 'Telefon', 'atelier' ), $phone, false );
	}
	if ( ! $items ) {
		return '';
	}
	$icons = 'icons' === $a['style'];
	$html  = '<ul class="atelier-contact-links atelier-contact-links--' . ( $icons ? 'icons' : 'list' ) . '">';
	foreach ( $items as $it ) {
		list( $icon, $url, $label, $value, $external ) = $it;
		$html .= '<li><a href="' . esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . ( $icons ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . atelier_icon( $icon );
		if ( ! $icons ) {
			$html .= '<span class="atelier-contact-links__label">' . esc_html( $label ) . '</span><span class="atelier-contact-links__value">' . esc_html( $value ) . '</span>';
		}
		$html .= '</a></li>';
	}
	return $html . '</ul>';
}

/**
 * Instagram.
 *
 * @param array $a Atrybuty.
 */
function atelier_render_instagram( $a ) {
	$url = atelier_option( 'instagram' );
	if ( ! $url ) {
		return '';
	}
	$handle = atelier_option( 'instagram_handle' );
	$handle = $handle ? '@' . ltrim( $handle, '@' ) : 'Instagram';
	$html   = '<div class="atelier-instagram">';
	$html  .= '<p class="atelier-eyebrow">' . esc_html( $a['text'] ) . '</p>';
	$html  .= '<a class="atelier-instagram__handle" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . atelier_icon( 'instagram' ) . '<span>' . esc_html( $handle ) . '</span></a>';
	$embed  = trim( (string) atelier_option( 'instagram_embed' ) );
	if ( $embed && ! atelier_is_editor_preview() ) {
		// Kod skrótu z darmowej wtyczki (np. Smash Balloon Instagram Feed) — ładowany po zgodzie „marketing”.
		$html .= '<div class="atelier-instagram__feed" data-consent="marketing"><template>' . do_shortcode( wp_kses_post( $embed ) ) . '</template><p class="atelier-consent-note">' . esc_html__( 'Aktualne publikacje z Instagrama wyświetlimy po wyrażeniu zgody na pliki cookies zewnętrznych serwisów.', 'atelier' ) . ' <button type="button" class="atelier-link" data-consent-open>' . esc_html__( 'Ustawienia cookies', 'atelier' ) . '</button></p></div>';
	}
	return $html . '</div>';
}

/**
 * Nagłówek historii.
 *
 * @param array    $a     Atrybuty.
 * @param WP_Block $block Blok.
 */
function atelier_render_story_header( $a, $block ) {
	$id = atelier_context_post_id( $block );
	if ( ! $id ) {
		return '';
	}
	$locked = post_password_required( $id );
	$cover  = $locked ? 0 : atelier_cover_id( $id );
	$terms  = get_the_terms( $id, 'kategoria_portfolio' );
	$html   = '<header class="atelier-story-hero' . ( $cover ? '' : ' is-plain' ) . '">';
	if ( $cover ) {
		$html .= '<figure class="atelier-story-hero__media">' . wp_get_attachment_image( $cover, 'atelier-xl', false, array( 'sizes' => '100vw', 'loading' => false, 'fetchpriority' => 'high', 'alt' => atelier_image_alt( $cover, get_the_title( $id ) ) ) ) . '</figure>';
	}
	$html .= '<div class="atelier-story-hero__content">';
	if ( $terms && ! is_wp_error( $terms ) ) {
		$html .= '<p class="atelier-eyebrow"><a href="' . esc_url( get_term_link( $terms[0] ) ) . '">' . esc_html( $terms[0]->name ) . '</a></p>';
	}
	$html .= '<h1 class="atelier-story-hero__title">' . ( $locked ? atelier_icon( 'lock' ) . ' ' : '' ) . atelier_couple_html( $id ) . '</h1>';
	$items = array();
	$date  = atelier_meta( $id, 'date' );
	if ( $date ) {
		$items[] = '<li>' . atelier_icon( 'calendar' ) . '<time datetime="' . esc_attr( $date ) . '">' . esc_html( atelier_format_date( $date ) ) . '</time></li>';
	}
	foreach ( array( 'venue', 'location' ) as $k ) {
		if ( atelier_meta( $id, $k ) ) {
			$items[] = '<li>' . ( 'venue' === $k ? atelier_icon( 'pin' ) : '' ) . '<span>' . esc_html( atelier_meta( $id, $k ) ) . '</span></li>';
		}
	}
	if ( $items ) {
		$html .= '<ul class="atelier-story-hero__meta">' . implode( '', $items ) . '</ul>';
	}
	$html .= '</div>';
	if ( $cover ) {
		$html .= '<a class="atelier-hero__scroll" href="#historia"><span>' . esc_html__( 'Przewiń', 'atelier' ) . '</span></a>';
	}
	return $html . '</header><span id="historia" class="atelier-anchor"></span>';
}

/**
 * Galeria historii.
 *
 * @param array    $a     Atrybuty.
 * @param WP_Block $block Blok.
 */
function atelier_render_story_gallery( $a, $block ) {
	$id = atelier_context_post_id( $block );
	return $id ? atelier_render_gallery( $id ) : '';
}

/**
 * Sąsiednia publiczna realizacja (z zawijaniem).
 *
 * @param int  $id    ID.
 * @param bool $older Starsza (true) czy nowsza.
 */
function atelier_adjacent_story( $id, $older ) {
	$base = array(
		'post_type'      => get_post_type( $id ),
		'posts_per_page' => 1,
		'has_password'   => false,
		'post__not_in'   => array( $id ),
		'no_found_rows'  => true,
		'meta_query'     => array( atelier_public_meta_query() ), // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	$date  = get_post_field( 'post_date', $id );
	$posts = get_posts( $base + array( 'date_query' => array( array( $older ? 'before' : 'after' => $date ) ), 'orderby' => 'date', 'order' => $older ? 'DESC' : 'ASC' ) );
	if ( ! $posts ) {
		// Zawijanie: po najstarszej pokaż najnowszą (i odwrotnie), aby nawigacja nigdy się nie kończyła.
		$posts = get_posts( $base + array( 'orderby' => 'date', 'order' => $older ? 'DESC' : 'ASC' ) );
	}
	return $posts ? $posts[0] : null;
}

/**
 * Nawigacja poprzednia/następna.
 *
 * @param array    $a     Atrybuty.
 * @param WP_Block $block Blok.
 */
function atelier_render_story_nav( $a, $block ) {
	$id = atelier_context_post_id( $block );
	if ( ! $id ) {
		return '';
	}
	$prev = atelier_adjacent_story( $id, false );
	$next = atelier_adjacent_story( $id, true );
	if ( ! $prev && ! $next ) {
		return '';
	}
	$is_wedding = 'historia' === get_post_type( $id );
	$html       = '<nav class="atelier-story-nav" aria-label="' . esc_attr__( 'Inne historie', 'atelier' ) . '">';
	foreach ( array( 'prev' => $prev, 'next' => $next ) as $dir => $p ) {
		if ( ! $p ) {
			$html .= '<span></span>';
			continue;
		}
		$label = 'prev' === $dir ? ( $is_wedding ? __( 'Poprzednia historia', 'atelier' ) : __( 'Poprzednia realizacja', 'atelier' ) ) : ( $is_wedding ? __( 'Następna historia', 'atelier' ) : __( 'Następna realizacja', 'atelier' ) );
		$cover = atelier_cover_id( $p->ID );
		$html .= '<a class="atelier-story-nav__item atelier-story-nav__item--' . $dir . '" href="' . esc_url( get_permalink( $p ) ) . '" rel="' . $dir . '">';
		if ( $cover ) {
			$html .= wp_get_attachment_image( $cover, 'atelier-l', false, array( 'sizes' => '(min-width: 700px) 50vw, 100vw', 'loading' => 'lazy', 'alt' => '' ) );
		}
		$html .= '<span class="atelier-story-nav__text"><span class="atelier-eyebrow">' . ( 'prev' === $dir ? atelier_icon( 'arrow-left' ) : '' ) . esc_html( $label ) . ( 'next' === $dir ? atelier_icon( 'arrow' ) : '' ) . '</span><span class="atelier-story-nav__title">' . atelier_couple_html( $p->ID ) . '</span></span></a>';
	}
	return $html . '</nav>';
}

/**
 * Powiązane realizacje.
 *
 * @param array    $a     Atrybuty.
 * @param WP_Block $block Blok.
 */
function atelier_render_related( $a, $block ) {
	$id = atelier_context_post_id( $block );
	if ( ! $id ) {
		return '';
	}
	$terms = wp_get_post_terms( $id, 'kategoria_portfolio', array( 'fields' => 'slugs' ) );
	$posts = atelier_query_stories( array( 'postType' => 'all', 'category' => is_wp_error( $terms ) ? '' : $terms, 'count' => (int) $a['count'], 'exclude' => array( $id ) ) );
	if ( ! $posts ) {
		return '';
	}
	$html = '<div class="atelier-stories atelier-stories--row">';
	foreach ( $posts as $p ) {
		$html .= atelier_story_card( $p, 'atelier-portrait', '(min-width: 1100px) 30vw, (min-width: 640px) 46vw, 94vw', false );
	}
	return $html . '</div>';
}

/**
 * Szczegóły usługi (szablon pojedynczej usługi).
 *
 * @param array    $a     Atrybuty.
 * @param WP_Block $block Blok.
 */
function atelier_render_service_details( $a, $block ) {
	$id = atelier_context_post_id( $block, array( 'usluga' ) );
	if ( ! $id ) {
		return '';
	}
	$html  = '<aside class="atelier-service-box">';
	$html .= '<p class="atelier-eyebrow">' . esc_html__( 'Inwestycja', 'atelier' ) . '</p>' . atelier_service_price( $id );
	$html .= atelier_service_features( $id );
	$html .= atelier_service_cta( $id );
	return $html . '</aside>';
}

/**
 * Metryczka realizacji (do pętli zapytań).
 *
 * @param array    $a     Atrybuty.
 * @param WP_Block $block Blok.
 */
function atelier_render_story_meta( $a, $block ) {
	$id = atelier_context_post_id( $block );
	if ( ! $id ) {
		return '';
	}
	$line = atelier_story_meta_line( $id, true );
	return $line ? '<p class="atelier-story-meta">' . $line . '</p>' : '';
}
