<?php

use WP_CLI\Remote;
use WP_CLI\Utils;
use WP_CLI_Migrate\DB_Migration;
use WP_CLI_Migrate\URL;

/**
 * Database migration tools.
 */
class WP_CLI_Migrate_DB extends WP_CLI_Migrate {

	/**
	 * Pull database from another WordPress install.
	 *
	 * By default all tables with the WordPress table prefix are migrated.
	 *
	 * ## OPTIONS
	 *
	 * <target>
	 * : WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).
	 *
	 * [--new-url=<url>]
	 * : Defaults to current url.
	 *
	 * [--old-url=<url>]
	 * : Defaults to target url.
	 *
	 * [--skip-url]
	 * : Skip migrating URLs.
	 *
	 * [--skip-prefix]
	 * : Skip updating the table prefix in config (if different).
	 *
	 * [--tables=<tables>]
	 * : Comma-separated list of table names or patterns to migrate.
	 *
	 * [--skip-tables=<tables>]
	 * : Comma-separated list of table names or patterns to ignore.
	 *
	 * [--network]
	 * : All tables of a multisite install.
	 *
	 * [--all-tables]
	 * : All tables in database. Overrides --network.
	 *
	 * [--merge]
	 * : Do not reset the database before importing.
	 *
	 * [--yes]
	 * : Do not prompt for confirmation.
	 *
	 * [--<field>=<value>]
	 * : Any additional options for wp db export & import (use export- or import- prefix if ambiguous).
	 *
	 * @when after_wp_config_load
	 */
	public function from( array $args, array $assoc_args ) : void {
		$target = array_shift( $args );

		$remote = Remote::create( $target, $this->commander );

		$migration = new DB_Migration( $assoc_args );

		WP_CLI::confirm( "Continue to pull database from $remote?", $assoc_args );

		$migration->migrate( $remote, Remote::create( null, $this->commander ) );

		WP_CLI::success( "Migrated database from $remote." );
	}

	/**
	 * Push database to another WordPress install.
	 *
	 * By default all tables with the WordPress table prefix are migrated.
	 *
	 * ## OPTIONS
	 *
	 * <target>
	 * : WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).
	 *
	 * [--new-url=<url>]
	 * : Defaults to target url.
	 *
	 * [--old-url=<url>]
	 * : Defaults to current url.
	 *
	 * [--skip-url]
	 * : Skip migrating URLs.
	 *
	 * [--skip-prefix]
	 * : Skip updating the table prefix in wp-config.php (if different).
	 *
	 * [--tables=<tables>]
	 * : Comma-separated list of table names or patterns to migrate.
	 *
	 * [--skip-tables=<tables>]
	 * : Comma-separated list of table names or patterns to ignore.
	 *
	 * [--network]
	 * : All tables of a multisite install.
	 *
	 * [--all-tables]
	 * : All tables in database. Overrides --network.
	 *
	 * [--merge]
	 * : Do not reset the database before importing.
	 *
	 * [--yes]
	 * : Do not prompt for confirmation.
	 *
	 * [--<field>=<value>]
	 * : Any additional options for wp db export & import (use export- or import- prefix if ambiguous).
	 *
	 * @when after_wp_load
	 */
	public function to( array $args, array $assoc_args ) : void {
		$target = array_shift( $args );

		$remote = Remote::create( $target, $this->commander );

		$migration = new DB_Migration( $assoc_args );

		WP_CLI::confirm( "Continue to push database to $remote?", $assoc_args );

		$migration->migrate( Remote::create( null, $this->commander ), $remote );

		WP_CLI::success( "Migrated database to $remote." );
	}

	/**
	 * Update WordPress URL in database.
	 *
	 * By default all tables with the WordPress table prefix are migrated.
	 *
	 * ## OPTIONS
	 *
	 * <url>
	 * : New URL.
	 *
	 * [--from=<url>]
	 * : URL to replace. Defaults to home URL.
	 *
	 * [--tables=<tables>]
	 * : Comma-separated list of table names or patterns to replace.
	 *
	 * [--skip-tables=<tables>]
	 * : Comma-separated list of table names or patterns to ignore.
	 *
	 * [--network]
	 * : All tables of a multisite install.
	 *
	 * [--all-tables]
	 * : All tables in database. Overrides --network.
	 *
	 * [--yes]
	 * : Do not prompt for confirmation.
	 *
	 * @when after_wp_load
	 */
	public function url( array $args, array $assoc_args ) : void {
		$to = array_shift( $args );

		$from = $assoc_args['from'] ?? false;

		if ( ! $from ) {
			$from = get_option( 'home' );
		}

		$url = new URL( $to, $from );

		WP_CLI::confirm( "Are you sure you want to migrate '$url->from' to '$url->to'?", $assoc_args );

		$migration = new DB_Migration( $assoc_args );

		$replace_args = $migration->get_tables_args();

		$replace_args['report'] = false;

		foreach ( $url->get_replaces() as $old => $new ) {
			$this->commander->wp( 'search-replace', $old, $new, $replace_args )->run()->check();
		}

		wp_cache_flush();

		WP_CLI::success( "Migrated to '$url->to'." );
	}

	/**
	 * Migrate database table prefix.
	 *
	 * ## OPTIONS
	 *
	 * <prefix>
	 * : New prefix.
	 *
	 * [--from=<prefix>]
	 * : Prefix to migrate from. Defaults to current prefix.
	 *
	 * [--skip-config]
	 * : Do not update $table_prefix in config.
	 *
	 * [--yes]
	 * : Do not prompt for confirmation.
	 *
	 * @when after_wp_load
	 */
	public function prefix( array $args, array $assoc_args ) : void {
		/** @var wpdb */
		global $wpdb;

		$prefix = array_shift( $args );

		$old_prefix = $assoc_args['from'] ?? $wpdb->base_prefix;

		if ( $prefix === $old_prefix ) {
			WP_CLI::warning( "No change for table prefix '$prefix'." );
			return;
		}

		WP_CLI::confirm(
			"Are you sure you want to change the table prefix from '$old_prefix' to '$prefix'?",
			$assoc_args
		);

		try {
			$result = $wpdb->set_prefix( $prefix );

			if ( is_wp_error( $result ) ) {
				throw new Exception( $result->get_error_message() );
			}

			$wpdb->suppress_errors();

			$wpdb->hide_errors();

			$old_prefix_like = $wpdb->esc_like( $old_prefix ) . '%';

			/** @var string[] */
			$old_tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_prefix_like ) );

			foreach ( $old_tables as $old_table ) {
				$new_table = $prefix . substr( $old_table, \strlen( $old_prefix ) );

				$result = $wpdb->query(
					\sprintf(
						'RENAME TABLE %s TO %s',
						/** @phpstan-ignore argument.type */
						Utils\esc_sql_ident( $old_table ),
						/** @phpstan-ignore argument.type */
						Utils\esc_sql_ident( $new_table )
					)
				);

				if ( $result === false ) {
					throw new Exception( $wpdb->last_error );
				}

				WP_CLI::log( "Renamed table '$old_table' to '$new_table'" );
			}

			$user_roles_result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE $wpdb->options SET option_name = %s WHERE option_name = %s",
					"{$prefix}user_roles",
					"{$old_prefix}user_roles"
				)
			);

			if ( $user_roles_result === false ) {
				throw new Exception( $wpdb->last_error );
			}

			if ( $user_roles_result ) {
				WP_CLI::log( "Renamed option '{$old_prefix}user_roles' to '{$prefix}user_roles'" );
			}

			$user_meta_result = $wpdb->query(
				$wpdb->prepare(
					<<<SQL
					UPDATE $wpdb->usermeta
					SET meta_key = CONCAT(%s, SUBSTRING(meta_key, %d))
					WHERE meta_key LIKE %s
					SQL,
					$prefix,
					\strlen( $old_prefix ) + 1,
					$old_prefix_like
				)
			);

			if ( $user_meta_result === false ) {
				throw new Exception( $wpdb->last_error );
			}

			if ( is_numeric( $user_meta_result ) ) {
				WP_CLI::log( \sprintf( 'Renamed %s usermeta keys', number_format( $user_meta_result ) ) );
			}

			wp_cache_flush();

			WP_CLI::success( "Migrated prefix from '$old_prefix' to '$prefix'." );

			if ( empty( $assoc_args['skip-config'] ) ) {
				$this->commander->wp( 'config set table_prefix', $prefix )->stream();
			}

		} catch ( Exception $error ) {
			WP_CLI::error( $error->getMessage() );
		}
	}
}

if ( class_exists( WP_CLI::class ) ) {
	WP_CLI::add_command( 'db migrate', WP_CLI_Migrate_DB::class );
	WP_CLI::add_command( 'db push', [ WP_CLI_Migrate_DB::class, 'to' ] );
	WP_CLI::add_command( 'db pull', [ WP_CLI_Migrate_DB::class, 'from' ] );
}
