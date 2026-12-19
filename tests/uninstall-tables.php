<?php
/**
 * Exercises the WordPress uninstall entry point with an in-memory query recorder.
 *
 * Run with php tests/uninstall-tables.php --delete and --preserve.
 * No database, network connection, or WordPress installation is used.
 */

declare(strict_types=1);

$seoistic_mode = $argv[1] ?? '';
if ( ! in_array( $seoistic_mode, array( '--delete', '--preserve' ), true ) ) {
	fwrite( STDERR, "Usage: php tests/uninstall-tables.php --delete|--preserve\n" );
	exit( 2 );
}

define( 'WP_UNINSTALL_PLUGIN', 'seoistic/seoistic.php' );
define( 'ABSPATH', __DIR__ . '/' );

function get_option( string $name, mixed $default = false ): mixed {
	return 'seoistic_delete_data' === $name ? '--delete' === $GLOBALS['seoistic_mode'] : $default;
}

function wp_clear_scheduled_hook( string $hook ): void {}
function delete_option( string $name ): void {}
function delete_transient( string $name ): void {}
function is_multisite(): bool {
	return false;
}

$wpdb = new class() {
	public string $prefix = 'seoistic_test_site_';
	public string $options = 'seoistic_test_site_options';
	public string $postmeta = 'seoistic_test_site_postmeta';
	public array $queries = array();

	public function query( string $sql ): void {
		$this->queries[] = $sql;
	}

	public function get_col( string $sql ): array {
		return array();
	}

	public function esc_like( string $value ): string {
		return addcslashes( $value, '_%\\' );
	}

	public function prepare( string $sql, string $value ): string {
		if ( ! str_contains( $sql, '%s' ) ) {
			throw new RuntimeException( 'Unexpected SQL in prepare fixture.' );
		}
		return str_replace( '%s', "'" . $value . "'", $sql );
	}
};

$seoistic_root = dirname( __DIR__ );
$seoistic_tables = file_get_contents( $seoistic_root . '/src/Install/Tables.php' );
if ( ! is_string( $seoistic_tables ) || ! preg_match_all( '~\bCREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?\{\$prefix\}([a-z0-9_]+)\b~i', $seoistic_tables, $seoistic_created ) ) {
	throw new RuntimeException( 'No installer tables found; update the fixture if the install DDL changed.' );
}

require $seoistic_root . '/uninstall.php';

$seoistic_drops = array();
$seoistic_postmeta_deletions = 0;
foreach ( $wpdb->queries as $seoistic_query ) {
	if ( str_starts_with( $seoistic_query, "DELETE FROM {$wpdb->postmeta} WHERE " ) ) {
		++$seoistic_postmeta_deletions;
	}
	if ( ! preg_match( '~^\s*DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?`?([a-z0-9_]+)`?\s*;?\s*$~i', $seoistic_query, $seoistic_match ) ) {
		if ( preg_match( '~^\s*DROP\b~i', $seoistic_query ) ) {
			throw new RuntimeException( 'Unexpected DROP statement in uninstall.' );
		}
		continue;
	}
	$seoistic_drops[] = $seoistic_match[1];
}

$seoistic_expected = '--delete' === $seoistic_mode
	? array_map( static fn( string $name ): string => $wpdb->prefix . 'seoistic_' . $name, $seoistic_created[1] )
	: array();
sort( $seoistic_expected );
sort( $seoistic_drops );
if ( $seoistic_expected !== $seoistic_drops ) {
	fwrite(
		STDERR,
		"Uninstall table mismatch ({$seoistic_mode}). Expected: "
			. implode( ', ', $seoistic_expected ) . '; got: ' . implode( ', ', $seoistic_drops ) . "\n"
	);
	exit( 1 );
}
if ( ( '--delete' === $seoistic_mode ? 1 : 0 ) !== $seoistic_postmeta_deletions ) {
	throw new RuntimeException( 'Post meta must be removed only on explicit deletion.' );
}

echo "PASS uninstall table parity ({$seoistic_mode}): " . count( $seoistic_drops ) . " expected drops.\n";
