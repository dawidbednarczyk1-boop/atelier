<?php
/**
 * Plugin Name:       Galerie Klientów
 * Description:       Prywatne galerie zdjęć dla klientów (hasło, wybór zdjęć, pobieranie ZIP). Zdjęcia zostają na Google Drive — wtyczka tylko je wyświetla.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Dawid Bednarczyk
 * License:           GPL-2.0-or-later
 * Text Domain:       galerie-klientow
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

define( 'GK_VERSION', '1.0.0' );
define( 'GK_FILE', __FILE__ );
define( 'GK_DIR', __DIR__ );
define( 'GK_URL', plugin_dir_url( __FILE__ ) );
define( 'GK_CPT', 'galeria_klienta' );

require_once GK_DIR . '/includes/helpers.php';
require_once GK_DIR . '/includes/class-gk-drive.php';
require_once GK_DIR . '/includes/class-gk-zip.php';
require_once GK_DIR . '/includes/post-type.php';
require_once GK_DIR . '/includes/access.php';
require_once GK_DIR . '/includes/media.php';
require_once GK_DIR . '/includes/selection.php';
require_once GK_DIR . '/includes/frontend.php';
require_once GK_DIR . '/includes/admin.php';
require_once GK_DIR . '/includes/settings.php';

register_activation_hook(
	__FILE__,
	static function () {
		gk_register_post_type();
		gk_register_rewrites();
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
