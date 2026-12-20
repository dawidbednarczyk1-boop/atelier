<?php
/**
 * Strumieniowy ZIP64 bez kompresji (store), z deskryptorem danych i nazwami w UTF-8.
 * Nic nie jest zapisywane na dysku — bajty od razu trafiają do przeglądarki.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zapis ZIP w locie.
 */
final class GK_Zip {

	const FLAGS = 0x0808; // bit 3: deskryptor danych, bit 11: nazwy w UTF-8.

	/** @var int Liczba wysłanych bajtów. */
	private $offset = 0;
	/** @var array Wpisy katalogu centralnego. */
	private $entries = array();
	/** @var array|null Bieżący plik. */
	private $cur = null;
	/** @var array Użyte nazwy (bez rozróżniania wielkości liter). */
	private $names = array();
	/** @var callable Wyjście. */
	private $out;

	/**
	 * @param callable|null $out Funkcja odbierająca bajty (domyślnie echo + flush).
	 */
	public function __construct( $out = null ) {
		$this->out = $out ? $out : static function ( $bytes ) {
			echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput
			flush();
		};
	}

	/**
	 * Wysłanie bajtów.
	 *
	 * @param string $b Bajty.
	 */
	private function emit( $b ) {
		$this->offset += strlen( $b );
		( $this->out )( $b );
	}

	/**
	 * Unikalna ścieżka w archiwum: duplikaty dostają -2, -3…
	 *
	 * @param string $path Ścieżka.
	 */
	public function unique_name( $path ) {
		$path = ltrim( str_replace( array( '\\', "\0" ), '/', $path ), '/' );
		$path = preg_replace( '~(^|/)\.\.?(?=/|$)~', '$1_', $path );
		$try  = $path;
		$n    = 2;
		while ( isset( $this->names[ mb_strtolower( $try ) ] ) ) {
			$try = preg_match( '/^(.*?)(\.[^.\/]+)$/', $path, $m ) ? $m[1] . '-' . $n . $m[2] : $path . '-' . $n;
			++$n;
		}
		$this->names[ mb_strtolower( $try ) ] = true;
		return $try;
	}

	/**
	 * Czas w formacie DOS.
	 *
	 * @param int $t Znacznik czasu.
	 */
	private static function dos_time( $t ) {
		$d = getdate( max( $t, 315532800 ) ); // Nie wcześniej niż 1980.
		return array(
			( $d['hours'] << 11 ) | ( $d['minutes'] << 5 ) | intdiv( $d['seconds'], 2 ),
			( ( $d['year'] - 1980 ) << 9 ) | ( $d['mon'] << 5 ) | $d['mday'],
		);
	}

	/**
	 * Początek pliku w archiwum.
	 *
	 * @param string $name  Ścieżka (już unikalna).
	 * @param int    $mtime Data modyfikacji.
	 */
	public function begin_file( $name, $mtime ) {
		list( $time, $date ) = self::dos_time( $mtime );
		$this->cur           = array(
			'name'   => $name,
			'time'   => $time,
			'date'   => $date,
			'offset' => $this->offset,
			'size'   => 0,
			'hash'   => hash_init( 'crc32b' ),
		);
		$extra = pack( 'vvPP', 0x0001, 16, 0, 0 );
		$this->emit(
			pack( 'VvvvvvVVVvv', 0x04034b50, 45, self::FLAGS, 0, $time, $date, 0, 0xFFFFFFFF, 0xFFFFFFFF, strlen( $name ), strlen( $extra ) )
			. $name . $extra
		);
	}

	/**
	 * Dane bieżącego pliku.
	 *
	 * @param string $data Kawałek.
	 */
	public function write( $data ) {
		$this->cur['size'] += strlen( $data );
		hash_update( $this->cur['hash'], $data );
		$this->emit( $data );
	}

	/**
	 * Koniec pliku: deskryptor danych (ZIP64: rozmiary 8-bajtowe).
	 */
	public function end_file() {
		$c        = $this->cur;
		$c['crc'] = (int) hexdec( hash_final( $c['hash'] ) );
		unset( $c['hash'] );
		$this->emit( pack( 'VVPP', 0x08074b50, $c['crc'], $c['size'], $c['size'] ) );
		$this->entries[] = $c;
		$this->cur       = null;
	}

	/**
	 * Katalog centralny i zakończenie ZIP64.
	 */
	public function finish() {
		$start = $this->offset;
		foreach ( $this->entries as $e ) {
			$extra = pack( 'vvPPP', 0x0001, 24, $e['size'], $e['size'], $e['offset'] );
			$this->emit(
				pack(
					'VvvvvvvVVVvvvvvVV',
					0x02014b50,
					( 3 << 8 ) | 45, // Unix, wersja 4.5.
					45,
					self::FLAGS,
					0,
					$e['time'],
					$e['date'],
					$e['crc'],
					0xFFFFFFFF,
					0xFFFFFFFF,
					strlen( $e['name'] ),
					strlen( $extra ),
					0,
					0,
					0,
					0100644 << 16,
					0xFFFFFFFF
				) . $e['name'] . $extra
			);
		}
		$cd_size = $this->offset - $start;
		$z64     = $this->offset;
		$count   = count( $this->entries );
		$this->emit( pack( 'VPvvVVPPPP', 0x06064b50, 44, 45, 45, 0, 0, $count, $count, $cd_size, $start ) );
		$this->emit( pack( 'VVPV', 0x07064b50, 0, $z64, 1 ) );
		$this->emit( pack( 'VvvvvVVv', 0x06054b50, 0, 0, 0xFFFF, 0xFFFF, 0xFFFFFFFF, 0xFFFFFFFF, 0 ) );
	}
}
