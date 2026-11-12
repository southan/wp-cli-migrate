<?php

namespace WP_CLI_Migrate;

use WP_CLI;
use WP_CLI\Exception;
use WP_CLI\Remote;
use WP_CLI\Utils;

class Migration {

	public array $args = [
		'content'  => null,
		'database' => null,
		'config'   => null,
		'plugins'  => null,
		'themes'   => null,
		'uploads'  => null,
		'exclude'  => null,
	];

	public array $db_args;

	public function __construct( array $assoc_args ) {
		$this->args = \array_merge( $this->args, \array_intersect_key( $assoc_args, $this->args ) );

		if ( isset( $this->args['exclude'] ) ) {
			$this->args['exclude'] = Utils\parse_list( $this->args['exclude'] );
		} else {
			$this->args['exclude'] = [
				'.git*',
				'node_modules',
				'.DS_Store',
				'Thumbs.db',
				'desktop.ini',
				'*.tmp',
				'*.bak',
				'*.swp',
				'*.swo',
				'*.orig',
				'*.log',
			];
		}

		$this->db_args = \array_diff_key( $assoc_args, $this->args );
	}

	public function migrate( Remote $src, Remote $dest ) : void {
		$content  = $this->args['content'];
		$database = $this->args['database'];
		$config   = $this->args['config'];
		$plugins  = $this->args['plugins'];
		$themes   = $this->args['themes'];
		$uploads  = $this->args['uploads'];

		$is_partial = $content || $database || $config || $plugins || $themes || $uploads;

		if ( ! $is_partial && $dest->exists() ) {
			$content = $is_partial = true;
		}

		if ( $content || $database || $plugins || $themes || $uploads ) {
			if ( ! $dest->wp( 'core is-installed' )->success() ) {
				throw new Exception( "WordPress not installed at $dest - try a full migration first." );
			}
		}

		if ( $content || ! $is_partial ) {
			$database ??= true;

			$exclude = [];

			$content_dir = $src->get_content_dir();

			if ( $content === false ) {
				$exclude[] = $content_dir;
			} else {
				$exclude = array_merge( $exclude, [
					"$content_dir/advanced-cache.php",
					"$content_dir/db.php",
					"$content_dir/object-cache.php",
				]);
			}

			if ( $plugins === false ) {
				$exclude[] = $src->get_mu_plugins_dir();
				$exclude[] = $src->get_plugins_dir();
			}

			if ( $themes === false ) {
				$exclude[] = $src->get_themes_dir();
			}

			if ( $uploads === false ) {
				$exclude[] = $src->get_uploads_dir();
			}

			if ( $content ) {
				$src_path = $content_dir;
				$dest_path = $dest->get_content_dir();
			} else {
				$src_path = $src->get_path();
				$dest_path = $dest->get_path();

				if ( $config === false ) {
					$exclude[] = Utils\path_join( $dest_path, 'wp-config.php' );
				}
			}

			$src->copy( $src_path, $dest->locate( $dest_path ), [
				'exclude' => \array_merge( $exclude, $this->args['exclude'] ),
			]);
		}

		$copy_paths = [];

		if ( $plugins === true ) {
			$copy_paths[ $src->get_plugins_dir() ] = $dest->get_plugins_dir();
			$copy_paths[ $src->get_mu_plugins_dir() ] = $dest->get_mu_plugins_dir();

		} elseif ( $plugins ) {
			$plugins = Utils\parse_list( $plugins );

			foreach ( $plugins as $plugin ) {
				$src_path = $src->wp( 'plugin path', $plugin, [ 'dir' => true ] )->get( false );

				if ( $src_path ) {
					$dest_path = $dest->wp( 'plugin path', $plugin, [ 'dir' => true ] )->get( false );

					if ( ! $dest_path ) {
						$dest_path = Utils\path_join( $dest->get_plugins_dir(), \basename( $src_path ) );
					}

					$copy_paths[ $src_path ] = $dest_path;

				} elseif ( \preg_match( '/^[^\/\\\]+\.php$/', $plugin ) ) {
					$mu_plugin = $src->locate( $src->get_mu_plugins_dir() . "/$plugin" );

					if ( $mu_plugin->is_file() ) {
						$copy_paths[ $mu_plugin->path ] = $dest->get_mu_plugins_dir() . "/$plugin";
					}
				
				} else {
					WP_CLI::warning( "Plugin '$plugin' not found." );
				}
			}
		}

		if ( $themes === true ) {
			$copy_paths[ $src->get_themes_dir() ] = $dest->get_themes_dir();

		} elseif ( $themes ) {
			$themes = Utils\parse_list( $themes );

			foreach ( $themes as $theme ) {
				$src_path = $src->wp( 'theme path', $theme, [ 'dir' => true ] )->get( false );

				if ( $src_path ) {
					$dest_path = $dest->wp( 'theme path', $theme, [ 'dir' => true ] )->get( false );

					if ( ! $dest_path ) {
						$dest_path = Utils\path_join( $dest->get_themes_dir(), \basename( $src_path ) );
					}

					$copy_paths[ $src_path ] = $dest_path;
				}
			}
		}

		if ( $uploads ) {
			$copy_paths[ $src->get_uploads_dir() ] = $dest->get_uploads_dir();
		}

		if ( ! $is_partial || $config ) {
			$src_config = $src->wp( 'config path' )->get();

			$dest_config = $dest->wp( 'config path' )->get( false );

			if ( ! $dest_config ) {
				$dest_config = Utils\path_join( $dest->get_path(), 'wp-config.php' );
			}

			$copy_paths[ $src_config ] = $dest_config;
		}

		foreach ( $copy_paths as $src_path => $dest_path ) {
			$src->copy( $src_path, $dest->locate( $dest_path ), [
				'exclude' => $this->args['exclude'],
			]);
		}

		$db = new DB_Migration( $this->db_args );

		if ( ! $is_partial || $config ) {
			$config_args = [
				'DB_NAME' => 'dbname',
				'DB_USER' => 'dbuser',
				'DB_PASSWORD' => 'dbpass',
				'DB_HOST' => 'dbhost',
				'DB_CHARSET' => 'dbcharset',
				'DB_COLLATE' => 'dbcollate',
				'table_prefix' => 'dbprefix',
			];

			$has_config = $dest->wp( 'config path' )->success();

			foreach ( $config_args as $name => $config_arg ) {
				$default = $db->import_args[ $config_arg ] ?? null;

				if ( $has_config ) {
					$default ??= $dest->wp( 'config get', $name )->get( false );
				} else {
					$default ??= $src->wp( 'config get', $name )->get( false );
				}

				$value = \cli\prompt( "Set $name", $default );

				if ( $value === "''" || $value === '""' ) {
					$value = '';
				}

				if ( $has_config && $value !== $default ) {
					$dest->wp( 'config set', $name, $value )->stream();
				}

				$config_args[ $config_arg ] = $value;

				unset( $config_args[ $name ] );
			}

			if ( ! $has_config ) {
				$dest->wp( 'config create', $config_args )->stream();
			}
		}

		if ( $database ) {
			$db->migrate( $src, $dest );
		}
	}
}
