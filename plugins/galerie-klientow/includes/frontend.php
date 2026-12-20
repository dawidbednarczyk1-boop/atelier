<?php
/**
 * Strona galerii dla klienta: własny szablon niezależny od motywu.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

// Nawet zanim zostanie wybrany szablon: strony /galeria/ nigdy w cache.
add_action(
	'template_redirect',
	static function () {
		if ( is_singular( GK_CPT ) ) {
			gk_no_page_cache();
		}
	},
	0
);

add_filter(
	'template_include',
	static function ( $template ) {
		if ( ! is_singular( GK_CPT ) ) {
			return $template;
		}
		gk_render_gallery_page( get_queried_object_id() );
		exit;
	},
	99
);

/**
 * Okładka: plik o podanej nazwie albo pierwsze zdjęcie.
 *
 * @param array $data Lista.
 * @param array $g    Galeria.
 */
function gk_cover_file( $data, $g ) {
	if ( ! is_array( $data ) || empty( $data['files'] ) ) {
		return null;
	}
	$want = mb_strtolower( trim( $g['cover'] ) );
	if ( '' !== $want ) {
		foreach ( $data['files'] as $f ) {
			$n = mb_strtolower( $f['name'] );
			if ( $n === $want || gk_basename_noext( $n ) === gk_basename_noext( $want ) ) {
				return $f;
			}
		}
	}
	$first = $data['sections'][0]['files'][0] ?? '';
	return $first ? $data['files'][ $first ] : null;
}

/**
 * srcset z dozwolonych rozmiarów.
 *
 * @param int    $id  Galeria.
 * @param array  $f   Plik.
 * @param int    $max Największy rozmiar.
 */
function gk_srcset( $id, $f, $max = 2560 ) {
	$long = max( $f['w'], $f['h'] );
	$out  = array();
	foreach ( GK_SIZES as $s ) {
		if ( $s > $max ) {
			break;
		}
		// Szerokość obrazka przy dłuższym boku = $s.
		$w     = $f['w'] >= $f['h'] ? $s : (int) round( $s * $f['w'] / max( 1, $f['h'] ) );
		$out[] = esc_url( gk_media_url( $id, $f['id'], $s ) ) . ' ' . $w . 'w';
		if ( $long && $s >= $long ) {
			break;
		}
	}
	return implode( ', ', $out );
}

/**
 * Wyświetlenie strony galerii (hasło / wygasła / galeria).
 *
 * @param int $id ID galerii.
 */
function gk_render_gallery_page( $id ) {
	gk_no_page_cache();
	$g       = gk_gallery( $id );
	$admin   = gk_is_admin_preview( $id );
	$expired = gk_is_expired( $g );
	$view    = array(
		'g'       => $g,
		'title'   => get_the_title( $id ),
		'admin'   => $admin,
		'expired' => $expired,
		'error'   => '',
		'data'    => null,
		'cover'   => null,
	);
	header( 'Content-Type: text/html; charset=utf-8' );

	if ( $expired && ! $admin ) {
		status_header( 410 );
		gk_template( 'expired', $view );
		return;
	}
	if ( ! gk_has_access( $g ) ) {
		$view['error'] = gk_handle_password( $g );
		// Okładka na ekranie hasła tylko z już zapisanej listy (bez pytania Drive przy każdej wizycie).
		$list          = get_post_meta( $id, '_gk_list', true );
		$view['cover'] = gk_cover_file( $list, $g );
		gk_template( 'password', $view );
		return;
	}
	$data = GK_Drive::gallery_data( $id );
	if ( is_wp_error( $data ) ) {
		$view['error'] = $admin ? $data->get_error_message() : __( 'Galeria jest chwilowo niedostępna. Spróbuj ponownie za kilka minut.', 'galerie-klientow' );
		$data          = null;
	}
	$view['data']  = $data;
	$view['cover'] = gk_cover_file( $data, $g );
	$view['state'] = gk_selection_state( $id );
	$view['sel']   = gk_get_selection( $id );
	gk_template( 'gallery', $view );
}

/**
 * Wczytanie szablonu wtyczki.
 *
 * @param string $name Nazwa.
 * @param array  $view Dane.
 */
function gk_template( $name, $view ) {
	extract( $view, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
	include GK_DIR . '/templates/' . $name . '.php';
}

/**
 * Wspólna część <head> szablonów.
 *
 * @param string $title Tytuł.
 */
function gk_head( $title ) {
	$icon = get_site_icon_url( 64 );
	?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="referrer" content="same-origin">
<meta name="theme-color" content="#ffffff">
<title><?php echo esc_html( $title . ' — ' . get_bloginfo( 'name' ) ); ?></title>
	<?php if ( $icon ) : ?>
<link rel="icon" href="<?php echo esc_url( $icon ); ?>">
	<?php endif; ?>
<link rel="stylesheet" href="<?php echo esc_url( GK_URL . 'assets/gallery.css?ver=' . GK_VERSION ); ?>">
</head>
	<?php
}

/**
 * Data sesji po polsku.
 *
 * @param string $date Y-m-d.
 */
function gk_format_date( $date ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $m ) ) {
		return '';
	}
	$months = array( 1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia' );
	return (int) $m[3] . ' ' . ( $months[ (int) $m[2] ] ?? '' ) . ' ' . $m[1];
}
