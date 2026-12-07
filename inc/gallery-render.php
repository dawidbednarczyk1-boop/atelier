<?php
/**
 * Renderowanie galerii na stronie.
 *
 * Jeden uniwersalny szablon galerii z trzema stylami:
 *  - editorial: automatyczna, magazynowa kompozycja (pary pionów, szerokie poziomy, pełny ekran, mozaiki),
 *               z możliwością nadpisania układu pojedynczych zdjęć;
 *  - masonry:   kolumny z zachowaniem proporcji;
 *  - grid:      równa siatka.
 *
 * Wszystkie obrazy mają width/height (brak przesunięć układu), srcset/sizes, lazy loading
 * i decoding="async". Lightbox ładuje wersję dopasowaną do ekranu.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Proporcje zdjęcia (szer./wys.).
 *
 * @param int $id ID załącznika.
 */
function atelier_image_ratio( $id ) {
	$meta = wp_get_attachment_metadata( $id );
	$w    = (int) ( $meta['width'] ?? 0 );
	$h    = (int) ( $meta['height'] ?? 0 );
	return ( $w && $h ) ? $w / $h : 1.5;
}

/**
 * Tekst alternatywny z rozsądnym zapasowym opisem.
 *
 * @param int    $id       ID.
 * @param string $fallback Zapasowy tekst.
 */
function atelier_image_alt( $id, $fallback = '' ) {
	$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	return '' !== $alt ? $alt : $fallback;
}

/**
 * Pojedyncze zdjęcie galerii jako link do lightboxa.
 *
 * @param int    $id    ID załącznika.
 * @param string $sizes Atrybut sizes.
 * @param array  $args  alt, caption, class, group, eager.
 */
function atelier_gallery_figure( $id, $sizes, $args = array() ) {
	$args  = wp_parse_args( $args, array( 'alt' => '', 'caption' => '', 'class' => '', 'group' => 'g', 'eager' => false, 'size' => 'atelier-xl', 'lightbox' => true, 'show_caption' => true ) );
	$full  = wp_get_attachment_image_src( $id, 'atelier-xl' );
	$full  = $full ? $full : wp_get_attachment_image_src( $id, 'full' );
	$attrs = array(
		'sizes'    => $sizes,
		'alt'      => atelier_image_alt( $id, $args['alt'] ),
		'loading'  => $args['eager'] ? 'eager' : 'lazy',
		'decoding' => 'async',
		'class'    => 'atelier-img',
	);
	if ( $args['eager'] ) {
		$attrs['fetchpriority'] = 'high';
	}
	$img = wp_get_attachment_image( $id, $args['size'], false, $attrs );
	if ( ! $img || ! $full ) {
		return '';
	}
	$srcset  = wp_get_attachment_image_srcset( $id, 'atelier-xl' );
	$caption = $args['caption'] ? $args['caption'] : '';

	$thumb = wp_get_attachment_image_src( $id, 'medium' );

	$html  = '<figure class="atelier-fig ' . esc_attr( $args['class'] ) . '" style="--ratio:' . esc_attr( round( atelier_image_ratio( $id ), 4 ) ) . '">';
	if ( $args['lightbox'] ) {
		$html .= sprintf(
			'<a class="atelier-fig__link" href="%1$s" data-lightbox="%2$s" data-w="%3$d" data-h="%4$d"%5$s%6$s%7$s>',
			esc_url( $full[0] ),
			esc_attr( $args['group'] ),
			(int) $full[1],
			(int) $full[2],
			$srcset ? ' data-srcset="' . esc_attr( $srcset ) . '"' : '',
			$caption ? ' data-caption="' . esc_attr( $caption ) . '"' : '',
			$thumb ? ' data-thumb="' . esc_url( $thumb[0] ) . '"' : ''
		);
		$html .= $img;
		$html .= '<span class="screen-reader-text">' . esc_html__( 'Powiększ zdjęcie', 'atelier' ) . '</span></a>';
	} else {
		$html .= '<div class="atelier-fig__link is-static">' . $img . '</div>';
	}
	if ( $caption && $args['show_caption'] ) {
		$html .= '<figcaption class="atelier-fig__caption">' . esc_html( $caption ) . '</figcaption>';
	}
	$html .= '</figure>';
	return $html;
}

/**
 * Buduje sekwencję „wierszy” galerii edytorskiej.
 *
 * @param array $items Elementy galerii.
 * @return array Lista wierszy: [ 'type' => text|full|wide|single|pair|mosaic, 'items' => [...] ].
 */
function atelier_gallery_rows( $items ) {
	$rows   = array();
	$count  = count( $items );
	$lcount = 0; // Licznik poziomych kadrów (rytm kompozycji).
	$pcount = 0; // Licznik pionowych grup.

	$is_img  = static fn( $i ) => isset( $i['type'] ) && 'image' === $i['type'];
	$is_auto = static fn( $i ) => $is_img( $i ) && 'auto' === $i['layout'];
	$is_port = static fn( $i ) => atelier_image_ratio( $i['id'] ) < 0.95;

	for ( $i = 0; $i < $count; $i++ ) {
		$item = $items[ $i ];
		if ( 'text' === $item['type'] ) {
			$rows[] = array( 'type' => 'text', 'items' => array( $item ) );
			continue;
		}
		$next  = $items[ $i + 1 ] ?? null;
		$next2 = $items[ $i + 2 ] ?? null;

		switch ( $item['layout'] ) {
			case 'full':
			case 'wide':
			case 'single':
				$rows[] = array( 'type' => $item['layout'], 'items' => array( $item ) );
				continue 2;
			case 'pair':
				if ( $next && $is_img( $next ) ) {
					$rows[] = array( 'type' => 'pair', 'items' => array( $item, $next ) );
					++$i;
				} else {
					$rows[] = array( 'type' => 'single', 'items' => array( $item ) );
				}
				continue 2;
			case 'mosaic':
				if ( $next && $next2 && $is_img( $next ) && $is_img( $next2 ) ) {
					$rows[] = array( 'type' => 'mosaic', 'items' => array( $item, $next, $next2 ), 'flip' => (bool) ( count( $rows ) % 2 ) );
					$i     += 2;
				} elseif ( $next && $is_img( $next ) ) {
					$rows[] = array( 'type' => 'pair', 'items' => array( $item, $next ) );
					++$i;
				} else {
					$rows[] = array( 'type' => 'wide', 'items' => array( $item ) );
				}
				continue 2;
		}

		// Układ automatyczny.
		if ( $is_port( $item ) ) {
			++$pcount;
			if ( $next && $is_auto( $next ) && $is_port( $next ) ) {
				$rows[] = array( 'type' => 'pair', 'items' => array( $item, $next ) );
				++$i;
			} elseif ( 0 === $pcount % 2 && $next && $next2 && $is_auto( $next ) && $is_auto( $next2 ) && ! $is_port( $next ) && ! $is_port( $next2 ) ) {
				$rows[] = array( 'type' => 'mosaic', 'items' => array( $item, $next, $next2 ), 'flip' => (bool) ( $pcount % 4 ) );
				$i     += 2;
			} else {
				$rows[] = array( 'type' => 'single', 'items' => array( $item ) );
			}
			continue;
		}

		++$lcount;
		if ( 3 === $lcount % 7 ) {
			$rows[] = array( 'type' => 'full', 'items' => array( $item ) );
		} elseif ( 0 === $lcount % 3 && $next && $is_auto( $next ) && ! $is_port( $next ) ) {
			$rows[] = array( 'type' => 'pair', 'items' => array( $item, $next ) );
			++$i;
		} else {
			$rows[] = array( 'type' => 'wide', 'items' => array( $item ) );
		}
	}
	return $rows;
}

/**
 * Render galerii realizacji.
 *
 * @param int    $post_id ID realizacji.
 * @param string $style   editorial|masonry|grid (puste = ustawienie realizacji).
 */
function atelier_render_gallery( $post_id, $style = '' ) {
	if ( post_password_required( $post_id ) ) {
		return '';
	}
	$items = atelier_get_gallery( $post_id );
	if ( ! $items ) {
		return '';
	}
	wp_enqueue_script( 'atelier-lightbox' );

	$opt   = atelier_gallery_options( $post_id );
	$style = $style ? $style : $opt['gallery_style'];
	$alt   = get_the_title( $post_id );
	$group = 'story-' . $post_id;
	$n     = 0;
	$lb    = 'on' === $opt['g_lightbox'];
	$capt  = 'show' === $opt['g_captions'];
	$cols  = max( 2, min( 4, (int) $opt['g_columns'] ) );

	$fig = static function ( $item, $sizes, $class = '' ) use ( $alt, $group, &$n, $lb, $capt ) {
		++$n;
		$caption = $item['caption'] ? $item['caption'] : wp_get_attachment_caption( $item['id'] );
		/* translators: 1: tytuł historii, 2: numer zdjęcia */
		return atelier_gallery_figure( $item['id'], $sizes, array( 'alt' => sprintf( __( '%1$s — zdjęcie %2$d', 'atelier' ), $alt, $n ), 'caption' => $caption, 'class' => $class, 'group' => $group, 'lightbox' => $lb, 'show_caption' => $capt ) );
	};

	$text = static function ( $item ) {
		$html = '<div class="atelier-gallery__text atelier-reveal">';
		if ( $item['title'] ) {
			$html .= '<h2 class="atelier-gallery__chapter">' . esc_html( $item['title'] ) . '</h2>';
		}
		if ( trim( $item['text'] ) ) {
			$html .= wpautop( wp_kses( $item['text'], array( 'em' => array(), 'strong' => array(), 'br' => array(), 'a' => array( 'href' => array() ) ) ) );
		}
		return $html . '</div>';
	};

	$classes = array(
		'atelier-gallery',
		'atelier-gallery--' . $style,
		'cols-' . $cols,
		'gap-' . $opt['g_gap'],
		'ratio-' . $opt['g_ratio'],
		'hover-' . $opt['g_hover'],
		$lb ? 'has-lightbox' : 'no-lightbox',
	);
	$out = sprintf(
		'<div class="%1$s" data-gallery="%2$s" data-lb-theme="%3$s" data-lb-thumbs="%4$d" data-lb-autoplay="%5$d">',
		esc_attr( implode( ' ', $classes ) ),
		esc_attr( $group ),
		esc_attr( 'light' === $opt['lb_theme'] ? 'light' : 'dark' ),
		(int) $opt['lb_thumbs'],
		(int) $opt['lb_autoplay']
	);

	if ( 'editorial' !== $style ) {
		$col_vw = round( 100 / $cols );
		$sizes  = array(
			'masonry'   => "(min-width: 1100px) {$col_vw}vw, (min-width: 640px) 50vw, 100vw",
			'grid'      => "(min-width: 1100px) {$col_vw}vw, (min-width: 640px) 50vw, 100vw",
			'mosaic'    => "(min-width: 1100px) {$col_vw}vw, (min-width: 640px) 50vw, 100vw",
			'justified' => '(min-width: 1100px) 45vw, (min-width: 640px) 60vw, 100vw',
			'column'    => '(min-width: 1200px) 1100px, 100vw',
			'filmstrip' => '(min-width: 700px) 60vw, 90vw',
			'slider'    => '(min-width: 1300px) 1240px, 100vw',
		)[ $style ] ?? '100vw';
		$wrap   = in_array( $style, array( 'filmstrip', 'slider' ), true );
		$open   = false;
		$index  = 0;
		$thumbs = '';
		$close  = static function () use ( $style, $wrap, &$thumbs ) {
			if ( ! $wrap ) {
				return '</div>';
			}
			$html = '</div>';
			if ( 'slider' === $style ) {
				$html .= '<button type="button" class="atelier-scroller__btn atelier-scroller__prev" aria-label="' . esc_attr__( 'Poprzednie zdjęcie', 'atelier' ) . '">' . atelier_icon( 'arrow-left' ) . '</button>';
				$html .= '<button type="button" class="atelier-scroller__btn atelier-scroller__next" aria-label="' . esc_attr__( 'Następne zdjęcie', 'atelier' ) . '">' . atelier_icon( 'arrow' ) . '</button>';
				$html .= '<p class="atelier-gslider__count" aria-live="polite"></p></div><div class="atelier-gslider__thumbs">' . $thumbs . '</div>';
				$thumbs = '';
			} elseif ( 'filmstrip' === $style ) {
				$html .= '<button type="button" class="atelier-scroller__btn atelier-scroller__prev" aria-label="' . esc_attr__( 'Przewiń w lewo', 'atelier' ) . '">' . atelier_icon( 'arrow-left' ) . '</button>';
				$html .= '<button type="button" class="atelier-scroller__btn atelier-scroller__next" aria-label="' . esc_attr__( 'Przewiń w prawo', 'atelier' ) . '">' . atelier_icon( 'arrow' ) . '</button></div>';
			}
			return $html . '</div>';
		};
		foreach ( $items as $item ) {
			if ( 'text' === $item['type'] ) {
				if ( $open ) {
					$out .= $close();
					$open = false;
				}
				$out .= $text( $item );
				continue;
			}
			if ( ! $open ) {
				$out  .= '<div class="atelier-gallery__' . esc_attr( $style ) . ( $wrap ? ' atelier-scroller' : '' ) . '"' . ( $wrap ? ' data-scroller' : '' ) . '>';
				$out  .= $wrap ? '<div class="atelier-scroller__viewport"><div class="atelier-scroller__track" tabindex="0">' : '';
				$open  = true;
				$index = 0;
			}
			$class = 'atelier-reveal';
			if ( 'mosaic' === $style ) {
				$portrait = atelier_image_ratio( $item['id'] ) < 0.95;
				$class    = $portrait ? 'is-tall' : ( 0 === $index % 5 ? 'is-big' : '' );
			} elseif ( $wrap ) {
				$class = '';
			}
			if ( 'slider' === $style ) {
				$t       = wp_get_attachment_image_src( $item['id'], 'thumbnail' );
				$thumbs .= '<button type="button" class="atelier-gslider__thumb" data-index="' . (int) $index . '" aria-label="' . esc_attr( sprintf( /* translators: %d numer */ __( 'Zdjęcie %d', 'atelier' ), $index + 1 ) ) . '">' . ( $t ? '<img src="' . esc_url( $t[0] ) . '" alt="" loading="lazy" width="' . (int) $t[1] . '" height="' . (int) $t[2] . '">' : '' ) . '</button>';
			}
			$out .= $fig( $item, $sizes, $class );
			++$index;
		}
		if ( $open ) {
			$out .= $close();
		}
		return $out . '</div>';
	}

	foreach ( atelier_gallery_rows( $items ) as $row ) {
		switch ( $row['type'] ) {
			case 'text':
				$out .= $text( $row['items'][0] );
				break;
			case 'full':
				$out .= '<div class="atelier-row atelier-row--full atelier-reveal">' . $fig( $row['items'][0], '100vw' ) . '</div>';
				break;
			case 'wide':
				$out .= '<div class="atelier-row atelier-row--wide atelier-reveal">' . $fig( $row['items'][0], '(min-width: 1440px) 1360px, 94vw' ) . '</div>';
				break;
			case 'single':
				$portrait = atelier_image_ratio( $row['items'][0]['id'] ) < 0.95;
				$out     .= '<div class="atelier-row atelier-row--single' . ( $portrait ? ' is-portrait' : '' ) . ' atelier-reveal">' . $fig( $row['items'][0], $portrait ? '(min-width: 900px) 620px, 92vw' : '(min-width: 1100px) 1000px, 92vw' ) . '</div>';
				break;
			case 'pair':
				$out .= '<div class="atelier-row atelier-row--pair atelier-reveal">';
				foreach ( $row['items'] as $it ) {
					$out .= $fig( $it, '(min-width: 1440px) 680px, (min-width: 700px) 47vw, 94vw' );
				}
				$out .= '</div>';
				break;
			case 'mosaic':
				$out .= '<div class="atelier-row atelier-row--mosaic' . ( ! empty( $row['flip'] ) ? ' is-flipped' : '' ) . ' atelier-reveal">';
				$out .= $fig( $row['items'][0], '(min-width: 1440px) 820px, (min-width: 700px) 58vw, 94vw', 'atelier-mosaic__main' );
				$out .= $fig( $row['items'][1], '(min-width: 1440px) 540px, (min-width: 700px) 38vw, 94vw', 'atelier-mosaic__side' );
				$out .= $fig( $row['items'][2], '(min-width: 1440px) 540px, (min-width: 700px) 38vw, 94vw', 'atelier-mosaic__side' );
				$out .= '</div>';
				break;
		}
	}
	return $out . '</div>';
}

/**
 * ID okładki realizacji: zdjęcie wyróżniające lub pierwsze zdjęcie galerii.
 *
 * @param int $post_id ID.
 */
function atelier_cover_id( $post_id ) {
	$thumb = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		return $thumb;
	}
	foreach ( atelier_get_gallery( $post_id ) as $item ) {
		if ( 'image' === $item['type'] ) {
			return (int) $item['id'];
		}
	}
	return 0;
}

/**
 * Wyróżnione zdjęcia ze wszystkich publicznych galerii (cache 12h, czyszczony przy zapisie).
 *
 * @param int $limit Limit.
 */
function atelier_featured_photos( $limit = 12 ) {
	$cached = get_transient( 'atelier_featured_photos' );
	if ( false === $cached ) {
		$cached = array();
		$posts  = get_posts(
			array(
				'post_type'      => atelier_gallery_post_types(),
				'posts_per_page' => 60,
				'has_password'   => false,
				'meta_query'     => array( atelier_public_meta_query() ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
			)
		);
		foreach ( $posts as $pid ) {
			foreach ( atelier_get_gallery( $pid ) as $item ) {
				if ( 'image' === $item['type'] && $item['featured'] ) {
					$cached[] = array( 'id' => $item['id'], 'post' => $pid );
				}
			}
		}
		set_transient( 'atelier_featured_photos', $cached, 12 * HOUR_IN_SECONDS );
	}
	return array_slice( $cached, 0, $limit );
}

add_action( 'save_post', static fn() => delete_transient( 'atelier_featured_photos' ) );
add_action( 'deleted_post', static fn() => delete_transient( 'atelier_featured_photos' ) );
