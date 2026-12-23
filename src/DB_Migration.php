<?php

namespace WP_CLI_Migrate;

use WP_CLI;
use WP_CLI\Exception;
use WP_CLI\Remote;
use WP_CLI\Utils;

class DB_Migration {

	public array $args = [
		'new-url' => null,
		'old-url' => null,
		'skip-url' => null,
		'skip-prefix' => null,
		'tables' => null,
		'skip-tables' => null,
		'network' => null,
		'all-tables' => null,
		'merge' => null,
		'yes' => null,
	];

	public array $export_args = [
		'add-drop-table' => null,
		'include-tablespaces' => null,
	];

	public array $import_args = [
		'skip-optimization' => null,
	];

	public function __construct( array $assoc_args ) {
		$this->args = \array_merge( $this->args, \array_intersect_key( $assoc_args, $this->args ) );
		$this->export_args = \array_intersect_key( $assoc_args, $this->export_args );
		$this->import_args = \array_intersect_key( $assoc_args, $this->import_args );

		$other_args = \array_diff_key( $assoc_args, $this->args, $this->export_args, $this->import_args );

		foreach ( $other_args as $key => $value ) {
			if ( \str_starts_with( $key, 'export-' ) ) {
				$this->export_args[ substr( $key, 7 ) ] = $value;
			} elseif ( \str_starts_with( $key, 'import-' ) ) {
				$this->import_args[ \substr( $key, 7 ) ] = $value;
			} else {
				$this->export_args[ $key ] ??= $value;
				$this->import_args[ $key ] ??= $value;
			}
		}
	}

	public function get_tables_args() : array {
		$args = Utils\parse_list( $this->args['tables'] ) + [
			'network' => $this->args['network'],
			'all-tables' => $this->args['all-tables'],
			'skip-tables' => $this->args['skip-tables'],
		];

		if ( ! $args['all-tables'] && ! $args['network'] ) {
			$args['all-tables-with-prefix'] = true;
		}

		return $args;
	}

	public function migrate( Remote $src, Remote $dest ) : void {
		$src_prefix = $src->wp( 'config get table_prefix --type=variable' )->get();

		$dest_prefix = $dest->wp( 'config get table_prefix --type=variable' )->get();

		$db_args = \array_intersect_key( $this->import_args, [
			'dbuser' => null,
			'dbpass' => null,
		]);

		$reset_db = ! $this->args['merge'];

		$export_args = $this->export_args;

		if ( ! $dest->wp( 'db check' )->success() ) {
			$dest->wp( 'db create', $db_args )->stream();

			$reset_db = false;

		} elseif ( $this->args['merge'] ) {
			$export_args['add-drop-table'] = true;
		}

		$tables_args = $this->get_tables_args();

		if ( ! $tables_args['all-tables'] ) {
			$tables = $src->wp( 'db tables', \array_diff_key( $tables_args, [ 'skip-tables' => null ] ) )->parse_list();

			$skip_tables = Utils\parse_list( $tables_args['skip-tables'] );

			foreach ( $skip_tables as $skip ) {
				$tables = \array_filter( $tables, fn ( $table ) => ! \fnmatch( $skip, $table ) );
			}

			if ( ! $tables ) {
				throw new Exception( 'No tables to migrate.' );
			}

			$export_args['tables'] = \implode( ',', $tables );
		}

		$time = \date( 'YmdHis' );
		$file = \uniqid( "wp-db-migrate-$time-" ) . '.sql';

		WP_CLI::log( 'Generating export...' );

		$src->wp( 'db export', $file, $export_args )->stream();

		$dest_file = $src->move( $file, $dest );

		\register_shutdown_function( static function () use ( $dest_file ) {
			$dest_file->delete();
		});

		$new_url = $this->args['new-url'];
		$old_url = $this->args['old-url'];

		if ( ! $this->args['skip-url'] && ! $new_url ) {
			$new_url = $dest->wp( 'option get home' )->get( false );
		}

		if ( $reset_db ) {
			WP_CLI::log( 'Resetting database...' );

			$dest->wp( 'db reset', $db_args, [ 'yes' => true ] )->stream();
		}

		WP_CLI::log( 'Importing database...' );

		$dest->wp( 'db import', $dest_file->path, $this->import_args )->stream();

		if ( $src_prefix !== $dest_prefix ) {
			if ( ! $this->args['skip-prefix'] ) {
				$dest->wp( 'config set table_prefix', $src_prefix, [ 'type' => 'variable' ] )->stream();
			} else {
				WP_CLI::warning( "Table prefix is currently '$dest_prefix' but new prefix is '$src_prefix'." );
			}
		}

		if ( $new_url && ! $old_url ) {
			$old_url = $src->wp( 'option get home' )->get();
		}

		if ( $new_url && $old_url ) {
			$url = new URL( $new_url, $old_url );

			WP_CLI::log( "Migrating '$url->from' to '$url->to'..." );

			$replace_args = $tables_args;
			$replace_args['report'] = false;

			foreach ( $url->get_replaces() as $from => $to ) {
				$dest->wp( 'search-replace', $from, $to, $replace_args )->run();
			}
		}

		$dest->wp( 'cache flush' )->stream();
	}
}
