<?php
declare(strict_types=1);

namespace SEOistic\Development\PhaseOne;

/** Development-only normalized result. No production cost, entitlement, or quota measurement. */
final class Result {
	public function __construct(
		public readonly bool $ok,
		public readonly array $data,
		public readonly string $source,
		public readonly ?string $error = null,
		public readonly bool $cacheHit = false,
	) {}
}

final class MockKeywordPlatform {
	private array $cache = [];

	/** Local fixture envelope only; this class cannot perform any I/O. */
	public function __construct( private readonly array $fixtures ) {}

	public function metrics( string $mode, bool $mockEntitled, array $keywords, int $location, string $language ): Result {
		if ( ! in_array( $mode, [ 'managed', 'byo', 'gsc_only' ], true ) ) {
			return new Result( false, [], 'mock', 'seoistic_data_invalid_request' );
		}
		// GSC data is not search volume; never silently switch between paid modes.
		if ( 'gsc_only' === $mode ) {
			return new Result( false, [], 'mock:gsc', 'seoistic_data_unsupported' );
		}
		$source = 'mock:' . $mode;
		if ( ! $mockEntitled ) {
			return new Result( false, [], $source, 'seoistic_data_not_configured' );
		}
		if ( $location < 1 || ! preg_match( '/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/iD', $language )
			|| count( $keywords ) < 1 || count( $keywords ) > 10 ) {
			return new Result( false, [], $source, 'seoistic_data_invalid_request' );
		}
		$words = [];
		foreach ( $keywords as $keyword ) {
			if ( ! is_string( $keyword ) || '' === trim( $keyword ) || strlen( $keyword ) > 160 ) {
				return new Result( false, [], $source, 'seoistic_data_invalid_request' );
			}
			$words[] = trim( $keyword );
		}
		$words = array_values( array_unique( $words ) );
		// Order is intentional to preserve row order; mode and locale isolate entries.
		$key = json_encode( [ $mode, $words, $location, strtolower( $language ) ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE );
		if ( isset( $this->cache[ $key ] ) ) {
			return new Result( true, $this->cache[ $key ], $source, null, true );
		}
		$fixture = $this->fixtures[ $mode ] ?? null;
		if ( ! is_array( $fixture ) || ( $fixture['_synthetic'] ?? false ) !== true ) {
			return new Result( false, [], $source, 'seoistic_data_not_configured' );
		}
		if ( ! is_array( $fixture['items'] ?? null ) ) {
			return new Result( false, [], $source, 'seoistic_data_vendor_error' );
		}
		$byWord = [];
		foreach ( $fixture['items'] as $item ) {
			if ( ! is_array( $item ) || ! is_string( $item['keyword'] ?? null )
				|| ! is_int( $item['volume'] ?? null ) || $item['volume'] < 0 ) {
				return new Result( false, [], $source, 'seoistic_data_vendor_error' );
			}
			$byWord[ $item['keyword'] ] = $item['volume'];
		}
		$rows = array_map(
			static fn( string $word ): array => [ 'keyword' => $word, 'volume' => $byWord[ $word ] ?? null ],
			$words
		);
		$this->cache[ $key ] = $rows;
		return new Result( true, $rows, $source );
	}
}
