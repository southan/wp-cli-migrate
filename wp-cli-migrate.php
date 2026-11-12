<?php

use WP_CLI\Commander;
use WP_CLI\Remote;
use WP_CLI_Migrate\Migration;

/**
 * WordPress migration tools.
 */
class WP_CLI_Migrate {

	public Commander $commander;

	public function __construct() {
		$this->commander = new Commander(
			debug: 'migrate'
		);
	}

	/**
	 * Pull from another WordPress install.
	 *
	 * ## OPTIONS
	 *
	 * <from>
	 * : WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).
	 *
	 * [<to>]
	 * : Defaults to current WordPress install if exists, else current working directory.
	 *
	 * [--content]
	 * : Copy only content (directory and database). Default true if destination is already a WordPress install.
	 *
	 * [--database]
	 * : Copy only database.
	 *
	 * [--config]
	 * : Copy only wp-config.php.
	 *
	 * [--uploads]
	 * : Copy only uploads.
	 *
	 * [--plugins[=<plugins>]]
	 * : Copy only plugins.
	 *
	 * [--themes[=<themes>]]
	 * : Copy only themes.
	 *
	 * [--exclude=<patterns>]
	 * : Comma separated list of file patterns to exclude.
	 *
	 * [--yes]
	 * : Do not prompt for confirmation.
	 *
	 * [--<field>=<value>]
	 * : Additional arguments for database migration (see wp db pull).
	 *
	 * ## EXAMPLES
	 *
	 *     # Copy everything (including WordPress core)
	 *     $ wp pull @live
	 *
	 *     # Copy wp-content & database, skip uploads
	 *     $ wp pull @live --content --no-uploads
	 *
	 *     # Copy wp-content, skip database
	 *     $ wp pull @live --content --no-database
	 *
	 *     # Copy themes & plugins
	 *     $ wp pull @live --themes --plugins
	 *
	 * @when before_wp_load
	 */
	public function from( array $args, array $assoc_args ) : void {
		/** @var ?string */
		$target = array_shift( $args );

		/** @var ?string */
		$dest = array_shift( $args );

		$src = Remote::create( $target, $this->commander );

		if ( $dest ) {
			$exists = file_exists( $dest );

			if ( $exists && ! is_dir( $dest ) ) {
				WP_CLI::error( "Destination '$dest' already exists." );

			} elseif ( ! $exists && ! mkdir( $dest, recursive: true ) ) {
				WP_CLI::error( "Failed to create destination '$dest'." );
			}

			$dest = realpath( $dest ) ?: $dest;
		}

		$dest = Remote::create( $dest, $this->commander );

		WP_CLI::confirm( "Continue to pull $src to $dest?", $assoc_args );

		$migration = new Migration( $assoc_args );

		$migration->migrate( $src, $dest );

		WP_CLI::success( "Migrated from $src." );
	}

	/**
	 * Push this WordPress install.
	 *
	 * ## OPTIONS
	 *
	 * <to>
	 * : WP-CLI alias, WordPress path, or remote WordPress connection string (see global parameter --ssh).
	 *
	 * [--content]
	 * : Copy only content (directory and database). Default true if destination is already a WordPress install.
	 *
	 * [--database]
	 * : Copy only database.
	 *
	 * [--config]
	 * : Copy only wp-config.php.
	 *
	 * [--uploads]
	 * : Copy only uploads directory.
	 *
	 * [--plugins[=<plugins>]]
	 * : Copy only plugins.
	 *
	 * [--themes[=<themes>]]
	 * : Copy only themes.
	 *
	 * [--exclude=<patterns>]
	 * : Comma separated list of file patterns to exclude.
	 *
	 * [--yes]
	 * : Do not prompt for confirmation.
	 *
	 * [--<field>=<value>]
	 * : Additional arguments for database migration (see wp db push).
	 *
	 * ## EXAMPLES
	 *
	 *     # Copy wp-content & database, skip uploads
	 *     $ wp push @live --content --no-uploads
	 *
	 *     # Copy wp-content, skip database
	 *     $ wp push @live --content --no-database
	 *
	 *     # Copy themes & plugins
	 *     $ wp push @live --themes --plugins
	 *
	 * @when after_wp_load
	 */
	public function to( array $args, array $assoc_args ) : void {
		$target = array_shift( $args );

		$remote = Remote::create( $target, $this->commander );

		WP_CLI::confirm( "Continue push to $remote?", $assoc_args );

		$migration = new Migration( $assoc_args );

		$migration->migrate( Remote::create( null, $this->commander ), $remote );

		WP_CLI::success( "Migrated to $remote." );
	}
}

if ( class_exists( WP_CLI::class ) ) {
	WP_CLI::add_command( 'migrate', WP_CLI_Migrate::class );
	WP_CLI::add_command( 'pull', [ WP_CLI_Migrate::class, 'from' ] );
	WP_CLI::add_command( 'push', [ WP_CLI_Migrate::class, 'to' ] );
}
