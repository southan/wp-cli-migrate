<?php

namespace WP_CLI_Migrate;

class URL {

	public string $scheme;
	public string $uri_to;
	public string $uri_from;

	public function __construct(
		public string $to,
		public string $from,
	) {
		list ( $scheme, $uri_to ) = self::parse_url( $this->to );
		list ( $scheme_from, $uri_from ) = self::parse_url( $this->from );

		if ( ! $scheme_from ) {
			$scheme_from = $scheme ?: 'http://';
		}

		if ( ! $scheme ) {
			$scheme = $scheme_from;
		}

		$this->scheme = $scheme;

		$this->uri_to = $uri_to;
		$this->uri_from = \preg_replace( '/^www\./', '', $uri_from ) ?? $uri_from;

		$this->to = "$scheme$uri_to";
		$this->from = "(www.)$this->uri_from";
	}

	/**
	 * @return array<string, string>
	 */
	public function get_replaces() : array {
		$replaces = [
			 "http://$this->uri_from" => $this->to,
			 "http://www.$this->uri_from" => $this->to,
			 "https://$this->uri_from" => $this->to,
			 "https://www.$this->uri_from" => $this->to,
			 "//$this->uri_from" => "//$this->uri_to",
			 "//www.$this->uri_from" => "//$this->uri_to",
		];

		if ( $this->scheme !== '//' ) {
			// Handled by protocol-relative replace
			unset( $replaces[ "{$this->scheme}www.$this->uri_from" ] );
			unset( $replaces[ "{$this->scheme}$this->uri_from" ] );
		}

		$replaces = \array_filter(
			$replaces,
			fn ( $new, $old ) => $new !== $old,
			\ARRAY_FILTER_USE_BOTH
		);

		return $replaces;
	}

	/**
	 * @return array<string>
	 */
	public static function parse_url( string $url ) : array {
		if ( \str_contains( $url , '//' ) ) {
			list ( $scheme, $uri ) = \explode( '//', $url, 2 );
			$scheme .= '//';
		} else {
			$scheme = '';
			$uri = $url;
		}

		return [ $scheme, $uri ];
	}

}
