<?php

// Run with php tests/db-migration-args.php. No database or WP-CLI installation needed.
use WP_CLI_Migrate\DB_Migration;

require_once __DIR__ . '/../src/DB_Migration.php';

foreach ( [ false, true ] as $prefixed_first ) {
	$shared = [ 'default-character-set' => 'utf8', 'port' => '3306' ];
	$scoped = [
		'export-default-character-set' => 'utf8mb4',
		'export-single-transaction' => true,
		'import-port' => '3307',
		'import-local-infile' => '0',
	];
	$args = $prefixed_first ? $scoped + $shared : $shared + $scoped;
	$migration = new DB_Migration( $args + [ 'skip-url' => true ] );

	$export = [
		'default-character-set' => 'utf8mb4',
		'port' => '3306',
		'single-transaction' => true,
	];
	$import = [
		'default-character-set' => 'utf8',
		'port' => '3307',
		'local-infile' => '0',
	];

	ksort( $migration->export_args );
	ksort( $migration->import_args );
	ksort( $export );
	ksort( $import );
	if ( $migration->export_args !== $export || $migration->import_args !== $import ) {
		throw new RuntimeException( 'Database options were not routed to the expected commands.' );
	}
}
