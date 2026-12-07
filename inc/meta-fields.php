<?php
/**
 * Pola niestandardowe — bez ACF. Proste panele w edytorze wpisu.
 *
 * Definicje pól są w atelier_field_groups(); jeden mechanizm renderuje i zapisuje wszystkie panele.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Grupy pól: [ id => [ title, post_types, context, fields[] ] ].
 */
function atelier_field_groups() {
	$session_types = array( '' => __( '— wybierz —', 'atelier' ) ) + atelier_session_types();

	return array(
		'atelier_story_details' => array(
			'title'      => __( 'Szczegóły realizacji', 'atelier' ),
			'post_types' => array( 'historia', 'sesja' ),
			'context'    => 'side',
			'fields'     => array(
				'couple'   => array( 'label' => __( 'Imiona (np. Anna & Bartosz)', 'atelier' ), 'type' => 'text', 'help' => __( 'Puste = tytuł historii.', 'atelier' ) ),
				'date'     => array( 'label' => __( 'Data ślubu / sesji', 'atelier' ), 'type' => 'date' ),
				'venue'    => array( 'label' => __( 'Miejsce uroczystości / sesji', 'atelier' ), 'type' => 'text', 'help' => __( 'Np. Pałac w Strzekęcinie', 'atelier' ) ),
				'location' => array( 'label' => __( 'Miejscowość / region', 'atelier' ), 'type' => 'text', 'help' => __( 'Np. Koszalin, Pomorze', 'atelier' ) ),
				'featured' => array( 'label' => __( 'Wyróżnij na stronie głównej', 'atelier' ), 'type' => 'checkbox' ),
				'private'  => array( 'label' => __( 'Galeria prywatna (ukryta w portfolio, noindex)', 'atelier' ), 'type' => 'checkbox', 'help' => __( 'Aby zabezpieczyć hasłem: panel „Wpis” → Widoczność → Zabezpieczone hasłem.', 'atelier' ) ),
			),
		),
		'atelier_gallery_look' => array(
			'title'      => __( 'Wygląd galerii', 'atelier' ),
			'post_types' => array( 'historia', 'sesja' ),
			'context'    => 'side',
			'fields'     => atelier_gallery_look_fields(),
		),
		'atelier_service_details' => array(
			'title'      => __( 'Cena i szczegóły usługi', 'atelier' ),
			'post_types' => array( 'usluga' ),
			'context'    => 'normal',
			'fields'     => array(
				'price'       => array( 'label' => __( 'Cena', 'atelier' ), 'type' => 'text', 'help' => __( 'Np. „od 6 900 zł”. Puste + zaznaczona opcja poniżej = „Oferta indywidualna”.', 'atelier' ) ),
				'individual'  => array( 'label' => __( 'Pokaż „Oferta indywidualna” zamiast ceny', 'atelier' ), 'type' => 'checkbox' ),
				'tagline'     => array( 'label' => __( 'Krótki nadtytuł', 'atelier' ), 'type' => 'text', 'help' => __( 'Np. „Cały dzień, od przygotowań po pierwszy taniec”.', 'atelier' ) ),
				'features'    => array( 'label' => __( 'Co zawiera (każdy punkt w nowej linii)', 'atelier' ), 'type' => 'textarea' ),
				'session'     => array( 'label' => __( 'Rodzaj sesji w formularzu kontaktowym', 'atelier' ), 'type' => 'select', 'options' => $session_types, 'help' => __( 'Po kliknięciu „Zapytaj o termin” formularz wybierze ten rodzaj automatycznie.', 'atelier' ) ),
				'cta'         => array( 'label' => __( 'Tekst przycisku', 'atelier' ), 'type' => 'text', 'help' => __( 'Domyślnie: „Zapytaj o termin”.', 'atelier' ) ),
			),
		),
		'atelier_testimonial_details' => array(
			'title'      => __( 'Szczegóły opinii', 'atelier' ),
			'post_types' => array( 'opinia' ),
			'context'    => 'normal',
			'fields'     => array(
				'occasion'   => array( 'label' => __( 'Podpis pod imieniem', 'atelier' ), 'type' => 'text', 'help' => __( 'Np. „Ślub w Mielnie, 2025”.', 'atelier' ) ),
				'source'     => array(
					'label'   => __( 'Źródło opinii', 'atelier' ),
					'type'    => 'select',
					'options' => array( '' => '—', 'google' => 'Google', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'email' => __( 'Wiadomość e-mail', 'atelier' ), 'other' => __( 'Inne', 'atelier' ) ),
				),
				'source_url' => array( 'label' => __( 'Link do opinii (opcjonalnie)', 'atelier' ), 'type' => 'url' ),
				'story'      => array( 'label' => __( 'Powiązana historia ślubna', 'atelier' ), 'type' => 'post', 'post_type' => array( 'historia', 'sesja' ) ),
				'featured'   => array( 'label' => __( 'Pokaż na stronie głównej', 'atelier' ), 'type' => 'checkbox' ),
			),
		),
		'atelier_faq_details' => array(
			'title'      => __( 'Wyświetlanie', 'atelier' ),
			'post_types' => array( 'pytanie' ),
			'context'    => 'side',
			'fields'     => array(
				'featured' => array( 'label' => __( 'Pokaż na stronie głównej', 'atelier' ), 'type' => 'checkbox' ),
			),
		),
	);
}

/**
 * Pola „Wygląd galerii” — każda opcja z wartością „Domyślnie (z ustawień)”.
 */
function atelier_gallery_look_fields() {
	$fields   = array();
	$defaults = atelier_gallery_option_defaults();
	foreach ( atelier_gallery_option_defs() as $key => $def ) {
		$global = atelier_option( $key, $defaults[ $key ] );
		$label  = $def[1][ $global ] ?? '';
		$fields[ $key ] = array(
			'label'   => $def[0],
			'type'    => 'select',
			/* translators: %s: wartość domyślna */
			'options' => array( '' => sprintf( __( 'Domyślnie (%s)', 'atelier' ), wp_strip_all_tags( preg_replace( '/\s—.*$/u', '', $label ) ) ) ) + $def[1],
		);
	}
	$fields['g_columns']['help'] = __( 'Domyślne wartości zmienisz w Ustawienia strony → Galerie.', 'atelier' );
	return $fields;
}

add_action( 'init', 'atelier_register_meta', 20 );
/**
 * Rejestracja meta (REST, sanitizacja) — umożliwia też użycie pól w blokach i API.
 */
function atelier_register_meta() {
	foreach ( atelier_field_groups() as $group ) {
		foreach ( $group['post_types'] as $pt ) {
			foreach ( $group['fields'] as $key => $field ) {
				$is_bool = 'checkbox' === $field['type'];
				register_post_meta(
					$pt,
					'_atelier_' . $key,
					array(
						'type'              => $is_bool ? 'boolean' : ( 'post' === $field['type'] ? 'integer' : 'string' ),
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => static fn( $v ) => atelier_sanitize_field( $v, $field ),
						'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
					)
				);
			}
		}
	}
}

/**
 * Sanitizacja pola wg typu.
 *
 * @param mixed $value Wartość.
 * @param array $field Definicja.
 */
function atelier_sanitize_field( $value, $field ) {
	switch ( $field['type'] ) {
		case 'checkbox':
			return $value ? 1 : 0;
		case 'date':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? $value : '';
		case 'url':
			return esc_url_raw( (string) $value );
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		case 'post':
			return absint( $value );
		case 'select':
			return array_key_exists( (string) $value, $field['options'] ) ? (string) $value : '';
		default:
			return sanitize_text_field( (string) $value );
	}
}

add_action( 'add_meta_boxes', 'atelier_add_field_boxes' );
/**
 * Dodanie paneli.
 */
function atelier_add_field_boxes() {
	foreach ( atelier_field_groups() as $id => $group ) {
		add_meta_box( $id, $group['title'], 'atelier_render_field_box', $group['post_types'], $group['context'], 'high', array( 'group' => $id ) );
	}
}

/**
 * Render panelu z polami.
 *
 * @param WP_Post $post Wpis.
 * @param array   $box  Dane panelu.
 */
function atelier_render_field_box( $post, $box ) {
	$groups = atelier_field_groups();
	$group  = $groups[ $box['args']['group'] ];
	wp_nonce_field( 'atelier_fields_' . $box['args']['group'], 'atelier_fields_nonce_' . $box['args']['group'] );
	echo '<div class="atelier-fields">';
	foreach ( $group['fields'] as $key => $field ) {
		$name  = 'atelier_field[' . $key . ']';
		$id    = 'atelier-field-' . $key;
		$value = get_post_meta( $post->ID, '_atelier_' . $key, true );
		echo '<div class="atelier-field atelier-field--' . esc_attr( $field['type'] ) . '">';
		switch ( $field['type'] ) {
			case 'checkbox':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					esc_html( $field['label'] )
				);
				break;
			case 'select':
				printf( '<label for="%s">%s</label><select id="%1$s" name="%3$s" class="widefat">', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $name ) );
				foreach ( $field['options'] as $opt => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( (string) $value, (string) $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'textarea':
				printf( '<label for="%s">%s</label><textarea id="%1$s" name="%3$s" rows="6" class="widefat">%4$s</textarea>', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'post':
				$posts = get_posts( array( 'post_type' => $field['post_type'], 'numberposts' => 200, 'post_status' => array( 'publish', 'private', 'draft' ), 'orderby' => 'title', 'order' => 'ASC' ) );
				printf( '<label for="%s">%s</label><select id="%1$s" name="%3$s" class="widefat"><option value="0">—</option>', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $name ) );
				foreach ( $posts as $p ) {
					printf( '<option value="%d" %s>%s</option>', (int) $p->ID, selected( (int) $value, $p->ID, false ), esc_html( get_the_title( $p ) ) );
				}
				echo '</select>';
				break;
			default:
				printf(
					'<label for="%1$s">%2$s</label><input type="%3$s" id="%1$s" name="%4$s" value="%5$s" class="widefat">',
					esc_attr( $id ),
					esc_html( $field['label'] ),
					esc_attr( in_array( $field['type'], array( 'date', 'url' ), true ) ? $field['type'] : 'text' ),
					esc_attr( $name ),
					esc_attr( $value )
				);
		}
		if ( ! empty( $field['help'] ) ) {
			echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
		}
		echo '</div>';
	}
	echo '</div>';
}

add_action( 'save_post', 'atelier_save_field_boxes', 10, 2 );
/**
 * Zapis pól (z weryfikacją nonce i uprawnień).
 *
 * @param int     $post_id ID.
 * @param WP_Post $post    Wpis.
 */
function atelier_save_field_boxes( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( atelier_field_groups() as $id => $group ) {
		if ( ! in_array( $post->post_type, $group['post_types'], true ) ) {
			continue;
		}
		$nonce = $_POST[ 'atelier_fields_nonce_' . $id ] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $nonce || ! wp_verify_nonce( sanitize_key( wp_unslash( $nonce ) ), 'atelier_fields_' . $id ) ) {
			continue;
		}
		$input = isset( $_POST['atelier_field'] ) ? (array) wp_unslash( $_POST['atelier_field'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $group['fields'] as $key => $field ) {
			$value = atelier_sanitize_field( $input[ $key ] ?? '', $field );
			if ( '' === $value || 0 === $value ) {
				delete_post_meta( $post_id, '_atelier_' . $key );
			} else {
				update_post_meta( $post_id, '_atelier_' . $key, $value );
			}
		}
	}
}

add_action( 'admin_enqueue_scripts', 'atelier_admin_styles' );
/**
 * Style paneli w kokpicie.
 */
function atelier_admin_styles() {
	wp_enqueue_style( 'atelier-admin', ATELIER_URI . '/assets/admin/admin.css', array(), ATELIER_VERSION );
}
