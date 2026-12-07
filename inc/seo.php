<?php
/**
 * SEO: meta title/description, robots, canonical, Open Graph, Twitter Card, Schema.org, sitemap XML.
 *
 * Moduł wyłącza się automatycznie, gdy aktywna jest wtyczka SEO (Yoast, Rank Math, SEOPress, AIOSEO, TSF)
 * albo w Ustawieniach strony — aby nie dublować znaczników.
 * Sitemapa: wbudowana w WordPress (/wp-sitemap.xml) — motyw usuwa z niej galerie prywatne i profile autorów.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Typy treści z panelem SEO.
 */
function atelier_seo_post_types() {
	return array( 'post', 'page', 'historia', 'sesja', 'usluga' );
}

add_action(
	'init',
	static function () {
		foreach ( atelier_seo_post_types() as $pt ) {
			foreach ( array( 'seo_title', 'seo_desc' ) as $k ) {
				register_post_meta( $pt, '_atelier_' . $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => static fn( $a, $k2, $id ) => current_user_can( 'edit_post', $id ) ) );
			}
			register_post_meta( $pt, '_atelier_seo_noindex', array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'auth_callback' => static fn( $a, $k2, $id ) => current_user_can( 'edit_post', $id ) ) );
		}
	},
	20
);

add_action(
	'add_meta_boxes',
	static function () {
		if ( atelier_seo_plugin_active() ) {
			return;
		}
		add_meta_box( 'atelier_seo', __( 'SEO — wygląd w Google', 'atelier' ), 'atelier_seo_metabox', atelier_seo_post_types(), 'normal', 'low' );
	}
);

/**
 * Panel SEO.
 *
 * @param WP_Post $post Wpis.
 */
function atelier_seo_metabox( $post ) {
	wp_nonce_field( 'atelier_seo', 'atelier_seo_nonce' );
	$title = get_post_meta( $post->ID, '_atelier_seo_title', true );
	$desc  = get_post_meta( $post->ID, '_atelier_seo_desc', true );
	$noidx = get_post_meta( $post->ID, '_atelier_seo_noindex', true );
	?>
	<div class="atelier-seo">
		<p>
			<label for="atelier-seo-title"><strong><?php esc_html_e( 'Tytuł w wynikach wyszukiwania (meta title)', 'atelier' ); ?></strong></label>
			<input type="text" id="atelier-seo-title" name="atelier_seo_title" class="widefat" maxlength="120" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( atelier_auto_title( $post->ID ) ); ?>">
			<span class="description"><?php esc_html_e( 'Puste = tytuł generowany automatycznie (podpowiedź w polu). Zalecane do 60 znaków.', 'atelier' ); ?> <span class="atelier-seo__count" data-for="atelier-seo-title" data-max="60"></span></span>
		</p>
		<p>
			<label for="atelier-seo-desc"><strong><?php esc_html_e( 'Opis (meta description)', 'atelier' ); ?></strong></label>
			<textarea id="atelier-seo-desc" name="atelier_seo_desc" class="widefat" rows="3" maxlength="320" placeholder="<?php echo esc_attr( atelier_auto_description( $post->ID ) ); ?>"><?php echo esc_textarea( $desc ); ?></textarea>
			<span class="description"><?php esc_html_e( 'Puste = zajawka lub początek treści. Zalecane 120–160 znaków. Pisz naturalnie, dla ludzi.', 'atelier' ); ?> <span class="atelier-seo__count" data-for="atelier-seo-desc" data-max="160"></span></span>
		</p>
		<p><label><input type="checkbox" name="atelier_seo_noindex" value="1" <?php checked( (bool) $noidx ); ?>> <?php esc_html_e( 'Ukryj tę stronę przed wyszukiwarkami (noindex)', 'atelier' ); ?></label></p>
		<p class="description"><?php esc_html_e( 'Obraz udostępniania (Facebook, Messenger, WhatsApp) = zdjęcie wyróżniające / okładka.', 'atelier' ); ?></p>
	</div>
	<script>
	document.querySelectorAll( '.atelier-seo__count' ).forEach( function ( el ) {
		var input = document.getElementById( el.dataset.for );
		var max = parseInt( el.dataset.max, 10 );
		function upd() { var n = input.value.length; el.textContent = n + ' / ' + max; el.style.color = n > max ? '#b32d2e' : ''; }
		input.addEventListener( 'input', upd ); upd();
	} );
	</script>
	<?php
}

add_action(
	'save_post',
	static function ( $post_id ) {
		if ( ! isset( $_POST['atelier_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['atelier_seo_nonce'] ) ), 'atelier_seo' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$map = array(
			'_atelier_seo_title'   => sanitize_text_field( wp_unslash( $_POST['atelier_seo_title'] ?? '' ) ),
			'_atelier_seo_desc'    => sanitize_textarea_field( wp_unslash( $_POST['atelier_seo_desc'] ?? '' ) ),
			'_atelier_seo_noindex' => empty( $_POST['atelier_seo_noindex'] ) ? '' : 1,
		);
		foreach ( $map as $k => $v ) {
			if ( '' === $v ) {
				delete_post_meta( $post_id, $k );
			} else {
				update_post_meta( $post_id, $k, $v );
			}
		}
	}
);

/**
 * Automatyczny tytuł (bez nazwy strony).
 *
 * @param int $post_id ID.
 */
function atelier_auto_title( $post_id ) {
	$title = wp_strip_all_tags( get_the_title( $post_id ) );
	switch ( get_post_type( $post_id ) ) {
		case 'historia':
			$place = atelier_meta( $post_id, 'venue' ) ? atelier_meta( $post_id, 'venue' ) : atelier_meta( $post_id, 'location' );
			return $title . ' — ' . __( 'reportaż ślubny', 'atelier' ) . ( $place ? ', ' . $place : '' );
		case 'sesja':
			$terms = get_the_terms( $post_id, 'kategoria_portfolio' );
			return $title . ( $terms && ! is_wp_error( $terms ) ? ' — ' . mb_strtolower( $terms[0]->name ) : '' );
		case 'usluga':
			$city = atelier_option( 'city' );
			return $title . ( $city ? ' — ' . $city : '' );
	}
	return $title;
}

/**
 * Automatyczny opis.
 *
 * @param int $post_id ID.
 */
function atelier_auto_description( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$text = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	$text = trim( preg_replace( '/\s+/', ' ', $text ) );
	if ( ! $text && in_array( $post->post_type, atelier_gallery_post_types(), true ) ) {
		$text = wp_strip_all_tags( atelier_story_meta_line( $post_id, true ) );
	}
	return mb_strlen( $text ) > 160 ? rtrim( mb_substr( $text, 0, 157 ), " ,.;:-—" ) . '…' : $text;
}

/**
 * ID strony ustawionej jako „Strona wpisów” (Blog), gdy jest wyświetlana — inaczej 0.
 */
function atelier_posts_page_id() {
	return ( is_home() && ! is_front_page() ) ? (int) get_option( 'page_for_posts' ) : 0;
}

/**
 * Opis bieżącej strony.
 */
function atelier_current_description() {
	$blog = atelier_posts_page_id();
	if ( $blog && ! is_paged() ) {
		$desc = get_post_meta( $blog, '_atelier_seo_desc', true );
		if ( $desc ) {
			return $desc;
		}
	}
	if ( is_singular() ) {
		$id   = get_queried_object_id();
		$desc = get_post_meta( $id, '_atelier_seo_desc', true );
		return $desc ? $desc : atelier_auto_description( $id );
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$d = wp_strip_all_tags( term_description() );
		if ( $d ) {
			return mb_substr( trim( $d ), 0, 160 );
		}
		/* translators: %s nazwa kategorii */
		return sprintf( __( '%s — wybrane realizacje i historie.', 'atelier' ), single_term_title( '', false ) );
	}
	if ( is_post_type_archive( 'historia' ) ) {
		$city = atelier_option( 'city' );
		/* translators: %s miasto */
		return sprintf( __( 'Pełne reportaże ślubne — prawdziwe historie par, naturalne emocje i ponadczasowe kadry. Fotograf ślubny %s i okolice.', 'atelier' ), $city );
	}
	return get_bloginfo( 'description' );
}

add_action( 'wp', 'atelier_seo_boot' );
/**
 * Podpięcie wyjścia SEO tylko gdy brak wtyczki SEO.
 */
function atelier_seo_boot() {
	if ( atelier_seo_plugin_active() ) {
		return;
	}
	add_filter( 'pre_get_document_title', 'atelier_document_title', 20 );
	add_filter( 'document_title_separator', static fn() => '|' );
	add_action( 'wp_head', 'atelier_seo_head', 2 );
	add_filter( 'wp_robots', 'atelier_robots' );
}

/**
 * Tytuł dokumentu.
 *
 * @param string $title Tytuł.
 */
function atelier_document_title( $title ) {
	$blog = atelier_posts_page_id();
	if ( $blog ) {
		$custom = get_post_meta( $blog, '_atelier_seo_title', true );
		if ( $custom ) {
			return is_paged() ? $custom . ' — ' . sprintf( /* translators: %d numer strony */ __( 'strona %d', 'atelier' ), (int) get_query_var( 'paged' ) ) : $custom;
		}
		return $title;
	}
	if ( is_singular() ) {
		$id     = get_queried_object_id();
		$custom = get_post_meta( $id, '_atelier_seo_title', true );
		if ( $custom ) {
			return $custom;
		}
		if ( is_front_page() ) {
			return $title;
		}
		return atelier_auto_title( $id ) . ' | ' . get_bloginfo( 'name' );
	}
	if ( is_tax( 'kategoria_portfolio' ) ) {
		return single_term_title( '', false ) . ' — ' . __( 'portfolio', 'atelier' ) . ' | ' . get_bloginfo( 'name' );
	}
	if ( is_post_type_archive( 'historia' ) ) {
		$city = atelier_option( 'city' );
		return __( 'Historie ślubne', 'atelier' ) . ( $city ? ' — ' . sprintf( /* translators: %s miasto */ __( 'fotograf ślubny %s', 'atelier' ), $city ) : '' ) . ' | ' . get_bloginfo( 'name' );
	}
	return $title;
}

/**
 * Robots: noindex dla galerii prywatnych, wyszukiwarki, stron oznaczonych.
 *
 * @param array $robots Dyrektywy.
 */
function atelier_robots( $robots ) {
	if ( is_singular() ) {
		$id = get_queried_object_id();
		if ( get_post_meta( $id, '_atelier_seo_noindex', true ) || atelier_meta( $id, 'private' ) || post_password_required( $id ) || ! empty( get_post( $id )->post_password ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['max-image-preview'] );
		}
	}
	if ( is_search() || is_404() ) {
		$robots['noindex'] = true;
	}
	if ( atelier_posts_page_id() && get_post_meta( atelier_posts_page_id(), '_atelier_seo_noindex', true ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

/**
 * Kanoniczny adres bieżącej strony.
 */
function atelier_canonical_url() {
	if ( is_singular() ) {
		return wp_get_canonical_url();
	}
	$url = '';
	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_home() ) {
		$url = get_permalink( (int) get_option( 'page_for_posts' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_post_type_archive() ) {
		$url = get_post_type_archive_link( get_query_var( 'post_type' ) );
	}
	if ( $url && ! is_wp_error( $url ) && get_query_var( 'paged' ) > 1 ) {
		$url = get_pagenum_link( (int) get_query_var( 'paged' ) );
	}
	return is_wp_error( $url ) ? '' : $url;
}

/**
 * Obraz udostępniania.
 */
function atelier_og_image() {
	$id = 0;
	if ( atelier_posts_page_id() ) {
		$id = (int) get_post_thumbnail_id( atelier_posts_page_id() );
	}
	if ( is_singular() ) {
		$pid = get_queried_object_id();
		$id  = in_array( get_post_type( $pid ), atelier_gallery_post_types(), true ) ? atelier_cover_id( $pid ) : (int) get_post_thumbnail_id( $pid );
		if ( post_password_required( $pid ) ) {
			$id = 0;
		}
	}
	if ( ! $id ) {
		$id = (int) atelier_option( 'default_og_image' );
	}
	if ( ! $id ) {
		return null;
	}
	$src = wp_get_attachment_image_src( $id, 'atelier-l' );
	return $src ? array( 'url' => $src[0], 'w' => $src[1], 'h' => $src[2], 'alt' => atelier_image_alt( $id ), 'id' => $id ) : null;
}

/**
 * Wyjście w <head>.
 */
function atelier_seo_head() {
	$desc  = atelier_current_description();
	$title = wp_get_document_title();
	$url   = atelier_canonical_url();
	$img   = atelier_og_image();

	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( atelier_option( 'gsc_verification' ) ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( atelier_option( 'gsc_verification' ) ) . '">' . "\n";
	}
	if ( $url && ! is_singular() ) {
		// Dla wpisów i stron kanoniczny adres wypisuje WordPress (rel_canonical).
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}

	$og = array(
		'og:locale'      => 'pl_PL',
		'og:type'        => is_singular( array( 'post' ) ) ? 'article' : 'website',
		'og:title'       => is_singular() && ! is_front_page() ? ( get_post_meta( get_queried_object_id(), '_atelier_seo_title', true ) ? get_post_meta( get_queried_object_id(), '_atelier_seo_title', true ) : atelier_auto_title( get_queried_object_id() ) ) : $title,
		'og:description' => $desc,
		'og:url'         => $url ? $url : home_url( add_query_arg( array() ) ),
		'og:site_name'   => get_bloginfo( 'name' ),
	);
	if ( $img ) {
		$og['og:image']        = $img['url'];
		$og['og:image:width']  = $img['w'];
		$og['og:image:height'] = $img['h'];
		$og['og:image:alt']    = $img['alt'];
	}
	if ( is_singular( 'post' ) ) {
		$og['article:published_time'] = get_the_date( 'c' );
		$og['article:modified_time']  = get_the_modified_date( 'c' );
	}
	foreach ( $og as $prop => $content ) {
		if ( '' !== (string) $content ) {
			echo '<meta property="' . esc_attr( $prop ) . '" content="' . esc_attr( $content ) . '">' . "\n";
		}
	}
	echo '<meta name="twitter:card" content="' . ( $img ? 'summary_large_image' : 'summary' ) . '">' . "\n";

	$graph = atelier_schema_graph( $url, $desc, $img );
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
}

/**
 * Graf Schema.org.
 *
 * @param string     $url  Adres.
 * @param string     $desc Opis.
 * @param array|null $img  Obraz.
 */
function atelier_schema_graph( $url, $desc, $img ) {
	$home    = home_url( '/' );
	$biz_id  = $home . '#business';
	$site_id = $home . '#website';
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$same    = array_values( wp_list_pluck( atelier_social_profiles(), 'url' ) );
	$areas   = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) atelier_option( 'area_served' ) ) ) ) );

	$business = array(
		'@type'       => array( 'LocalBusiness', 'ProfessionalService' ),
		'@id'         => $biz_id,
		'name'        => atelier_option( 'brand_name', get_bloginfo( 'name' ) ),
		'url'         => $home,
		'description' => get_bloginfo( 'description' ),
		'address'     => array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => atelier_option( 'street' ),
				'postalCode'      => atelier_option( 'postal_code' ),
				'addressLocality' => atelier_option( 'city' ),
				'addressRegion'   => atelier_option( 'region' ),
				'addressCountry'  => 'PL',
			)
		),
		'areaServed'  => array_map( static fn( $a ) => array( '@type' => 'Place', 'name' => $a ), $areas ),
		'knowsAbout'  => array( 'fotografia ślubna', 'reportaż ślubny', 'sesja narzeczeńska', 'sesja plenerowa', 'fotografia rodzinna', 'fotografia portretowa' ),
	);
	if ( atelier_option( 'phone' ) ) {
		$business['telephone'] = atelier_option( 'phone' );
	}
	if ( atelier_option( 'public_email' ) ) {
		$business['email'] = atelier_option( 'public_email' );
	}
	if ( atelier_option( 'price_range' ) ) {
		$business['priceRange'] = atelier_option( 'price_range' );
	}
	if ( $same ) {
		$business['sameAs'] = $same;
	}
	if ( $logo_id ) {
		$business['logo'] = wp_get_attachment_image_url( $logo_id, 'full' );
	}
	$default_img = (int) atelier_option( 'default_og_image' );
	if ( $default_img ) {
		$business['image'] = wp_get_attachment_image_url( $default_img, 'atelier-l' );
	} elseif ( $img ) {
		$business['image'] = $img['url'];
	}
	if ( atelier_option( 'person_name' ) ) {
		$business['founder'] = array( '@type' => 'Person', '@id' => $home . '#photographer', 'name' => atelier_option( 'person_name' ), 'jobTitle' => __( 'Fotograf ślubny', 'atelier' ) );
	}

	$graph = array(
		array( '@type' => 'WebSite', '@id' => $site_id, 'url' => $home, 'name' => get_bloginfo( 'name' ), 'inLanguage' => 'pl-PL', 'publisher' => array( '@id' => $biz_id ) ),
		$business,
	);

	$page = array(
		'@type'      => 'WebPage',
		'@id'        => ( $url ? $url : $home ) . '#webpage',
		'url'        => $url ? $url : $home,
		'name'       => wp_get_document_title(),
		'isPartOf'   => array( '@id' => $site_id ),
		'inLanguage' => 'pl-PL',
	);
	if ( $desc ) {
		$page['description'] = $desc;
	}
	if ( $img ) {
		$page['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $img['url'], 'width' => $img['w'], 'height' => $img['h'] );
	}
	if ( is_front_page() ) {
		$page['about'] = array( '@id' => $biz_id );
	}

	if ( is_singular() && ! is_front_page() ) {
		$id   = get_queried_object_id();
		$type = get_post_type( $id );
		$crumbs = array( array( get_bloginfo( 'name' ), $home ) );

		if ( in_array( $type, atelier_gallery_post_types(), true ) && ! post_password_required( $id ) ) {
			$page['@type'] = array( 'WebPage', 'ImageGallery' );
			$images        = array();
			foreach ( array_slice( array_filter( atelier_get_gallery( $id ), static fn( $i ) => 'image' === $i['type'] ), 0, 12 ) as $item ) {
				$src = wp_get_attachment_image_src( $item['id'], 'atelier-l' );
				if ( $src ) {
					$images[] = array( '@type' => 'ImageObject', 'contentUrl' => $src[0], 'width' => $src[1], 'height' => $src[2], 'creator' => array( '@id' => $biz_id ), 'copyrightHolder' => array( '@id' => $biz_id ) );
				}
			}
			if ( $images ) {
				$page['image'] = $images;
			}
			$page['datePublished'] = get_the_date( 'c', $id );
			if ( atelier_meta( $id, 'venue' ) || atelier_meta( $id, 'location' ) ) {
				$page['contentLocation'] = array( '@type' => 'Place', 'name' => trim( atelier_meta( $id, 'venue' ) . ', ' . atelier_meta( $id, 'location' ), ', ' ) );
			}
			$archive  = 'historia' === $type ? get_post_type_archive_link( 'historia' ) : atelier_portfolio_page_url();
			$crumbs[] = array( 'historia' === $type ? __( 'Historie ślubne', 'atelier' ) : __( 'Portfolio', 'atelier' ), $archive );
		} elseif ( 'post' === $type ) {
			$graph[] = array(
				'@type'            => 'BlogPosting',
				'@id'              => get_permalink( $id ) . '#article',
				'headline'         => wp_strip_all_tags( get_the_title( $id ) ),
				'datePublished'    => get_the_date( 'c', $id ),
				'dateModified'     => get_the_modified_date( 'c', $id ),
				'author'           => atelier_option( 'person_name' ) ? array( '@id' => $home . '#photographer' ) : array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) ) ),
				'publisher'        => array( '@id' => $biz_id ),
				'mainEntityOfPage' => array( '@id' => $page['@id'] ),
				'image'            => $img ? $img['url'] : null,
				'inLanguage'       => 'pl-PL',
			);
			$blog = (int) get_option( 'page_for_posts' );
			if ( $blog ) {
				$crumbs[] = array( get_the_title( $blog ), get_permalink( $blog ) );
			}
		} elseif ( 'usluga' === $type ) {
			$graph[] = array_filter(
				array(
					'@type'       => 'Service',
					'@id'         => get_permalink( $id ) . '#service',
					'name'        => wp_strip_all_tags( get_the_title( $id ) ),
					'description' => $desc,
					'provider'    => array( '@id' => $biz_id ),
					'areaServed'  => $business['areaServed'],
					'serviceType' => wp_strip_all_tags( get_the_title( $id ) ),
					'image'       => $img ? $img['url'] : null,
				)
			);
			$offer = get_page_by_path( 'oferta' );
			if ( $offer ) {
				$crumbs[] = array( get_the_title( $offer ), get_permalink( $offer ) );
			}
		} elseif ( 'page' === $type ) {
			foreach ( array_reverse( get_post_ancestors( $id ) ) as $anc ) {
				$crumbs[] = array( get_the_title( $anc ), get_permalink( $anc ) );
			}
		}
		$crumbs[] = array( wp_strip_all_tags( get_the_title( $id ) ), get_permalink( $id ) );
		$graph[]  = atelier_breadcrumbs_schema( $crumbs );
		$page['breadcrumb'] = array( '@id' => $page['@id'] . '-breadcrumb' );
	}

	$graph[] = $page;
	return array_values( array_filter( $graph ) );
}

/**
 * BreadcrumbList.
 *
 * @param array $crumbs Lista [nazwa, url].
 */
function atelier_breadcrumbs_schema( $crumbs ) {
	$items = array();
	foreach ( array_values( $crumbs ) as $i => $c ) {
		$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] );
	}
	$url = end( $crumbs )[1];
	return array( '@type' => 'BreadcrumbList', '@id' => ( $url ? $url : home_url( '/' ) ) . '#webpage-breadcrumb', 'itemListElement' => $items );
}

/**
 * Adres strony Portfolio.
 */
function atelier_portfolio_page_url() {
	$page = get_page_by_path( 'portfolio' );
	return $page ? get_permalink( $page ) : home_url( '/portfolio/' );
}

/* ---- Sitemap XML (wbudowana w WordPress) ---- */

add_filter(
	'wp_sitemaps_add_provider',
	static function ( $provider, $name ) {
		return 'users' === $name ? false : $provider; // Profile autorów nie są potrzebne w indeksie.
	},
	10,
	2
);

add_filter(
	'wp_sitemaps_post_types',
	static function ( $types ) {
		unset( $types['attachment'] );
		return $types;
	}
);

add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $post_type ) {
		if ( in_array( $post_type, atelier_gallery_post_types(), true ) || in_array( $post_type, atelier_seo_post_types(), true ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array(
					'relation' => 'OR',
					array( 'key' => '_atelier_seo_noindex', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_atelier_seo_noindex', 'value' => '1', 'compare' => '!=' ),
				),
				atelier_public_meta_query(),
			);
		}
		return $args;
	},
	10,
	2
);

/* Załączniki: przekierowanie stron załączników do pliku (WordPress 6.4+ ma to domyślnie). */
add_filter( 'pre_option_wp_attachment_pages_enabled', static fn() => '0' );
