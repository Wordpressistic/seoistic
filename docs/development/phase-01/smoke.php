<?php
declare(strict_types=1);

use SEOistic\Development\PhaseOne\MockKeywordPlatform;

require_once __DIR__ . '/MockKeywordPlatform.php';
$fixtures = json_decode( file_get_contents( __DIR__ . '/fixtures/keyword-metrics.synthetic.json' ), true, 512, JSON_THROW_ON_ERROR );
$mock = new MockKeywordPlatform( $fixtures );
function expect( bool $condition, string $label ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: " . $label . PHP_EOL );
		exit( 1 );
	}
	echo "PASS: " . $label . PHP_EOL;
}
$managed = $mock->metrics( 'managed', true, [ 'studio booking', 'unknown keyword' ], 2840, 'en' );
expect( $managed->ok && ! $managed->cacheHit && $managed->data === [
	[ 'keyword' => 'studio booking', 'volume' => 120 ],
	[ 'keyword' => 'unknown keyword', 'volume' => null ],
], 'normalize fixture without raw fields; missing volume is null' );
expect( $mock->metrics( 'managed', true, [ 'studio booking', 'unknown keyword' ], 2840, 'EN' )->cacheHit, 'same query uses in-memory cache' );
expect( ! $mock->metrics( 'managed', true, [ 'studio booking', 'unknown keyword' ], 2826, 'en' )->cacheHit, 'location isolates cache entries' );
$byo = $mock->metrics( 'byo', true, [ 'studio booking', 'unknown keyword' ], 2840, 'en' );
expect( $byo->ok && ! $byo->cacheHit && 95 === $byo->data[0]['volume'], 'BYO fixture and cache are isolated' );
expect( 'seoistic_data_not_configured' === $mock->metrics( 'managed', false, [ 'studio booking', 'unknown keyword' ], 2840, 'en' )->error, 'mock entitlement precedes cache access' );
expect( 'seoistic_data_unsupported' === $mock->metrics( 'gsc_only', true, [ 'studio booking' ], 2840, 'en' )->error, 'GSC never substitutes search volume' );
expect( 'seoistic_data_invalid_request' === $mock->metrics( 'byo', true, [ '' ], 2840, 'en' )->error, 'invalid request rejected' );
expect( 'seoistic_data_not_configured' === ( new MockKeywordPlatform( [] ) )->metrics( 'managed', true, [ 'studio booking' ], 2840, 'en' )->error, 'missing fixture does not fall back' );
$bad = [ 'managed' => [ '_synthetic' => true, 'items' => [ [ 'keyword' => 'studio booking', 'volume' => -1 ] ] ] ];
expect( 'seoistic_data_vendor_error' === ( new MockKeywordPlatform( $bad ) )->metrics( 'managed', true, [ 'studio booking' ], 2840, 'en' )->error, 'malformed fixture rejected without raw payload' );
