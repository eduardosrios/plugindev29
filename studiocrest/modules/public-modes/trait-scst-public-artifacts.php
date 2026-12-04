<?php
/**
 * Guarded publication of three fixed, installation-owned recovery artifacts.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Publishes complete inactive snapshots while preserving the accepted loader.
 *
 * @since 1.0.0
 */
trait SCST_Public_Artifacts {
	/**
	 * Obtains a local WordPress filesystem without credentials or remote access.
	 *
	 * @since 1.0.0
	 * @return WP_Filesystem_Direct Local filesystem adapter.
	 */
	private function scst_filesystem() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		return new WP_Filesystem_Direct( null );
	}

	/**
	 * Returns only the three paths shared with lifecycle cleanup.
	 *
	 * @since 1.0.0
	 * @return array Fixed loader and snapshot paths.
	 */
	private function scst_artifact_paths() {
		$root = trailingslashit( wp_normalize_path( WP_CONTENT_DIR ) );
		return array(
			'loader' => $root . 'db-error.php',
			'a'      => $root . 'scst-db-error-a.html',
			'b'      => $root . 'scst-db-error-b.html',
		);
	}

	/**
	 * Tests installation identity before accepting ownership metadata.
	 *
	 * @since 1.0.0
	 * @param mixed $identity Saved activation UUID.
	 * @return bool Whether the identity has its canonical activation shape.
	 */
	private function scst_valid_installation( $identity ) {
		return is_string( $identity ) && 1 === preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $identity );
	}

	/**
	 * Reads only recorded, unchanged files; foreign or modified bytes fail closed.
	 *
	 * @since 1.0.0
	 * @param array $state Current private installation state.
	 * @return array|WP_Error Fixed path bytes and their matching records.
	 */
	private function scst_owned_view( $state ) {
		$identity = $state['installation_id'] ?? '';
		if ( ! $this->scst_valid_installation( $identity ) ) {
			return new WP_Error( 'scst_public_identity', __( 'The installation identity is unavailable. Reactivate StudioCrest before publishing the database-error fallback.', 'studiocrest' ) );
		}
		$view       = array();
		$filesystem = $this->scst_filesystem();
		foreach ( $this->scst_artifact_paths() as $key => $path ) {
			$record = null;
			foreach ( $state['owned_files'] ?? array() as $candidate ) {
				if ( is_array( $candidate ) && ( $candidate['path'] ?? '' ) === $path ) {
					if ( null !== $record ) {
						return new WP_Error( 'scst_public_records', __( 'Duplicate recovery-file ownership records prevent safe publication.', 'studiocrest' ) );
					}
					$record = $candidate;
				}
			}
			if ( is_link( $path ) || ( $filesystem->exists( $path ) && ! $filesystem->is_file( $path ) ) ) {
				return new WP_Error( 'scst_public_foreign', __( 'An existing recovery path is not an owned regular file. Its contents were preserved.', 'studiocrest' ) );
			}
			$bytes = $filesystem->exists( $path ) ? $filesystem->get_contents( $path ) : false;
			if ( $filesystem->exists( $path ) ) {
				$kind    = 'loader' === $key ? 'db_error' : 'db_error_snapshot';
				$headers = is_string( $bytes ) ? substr( $bytes, 0, 8192 ) : '';
				if ( ! is_array( $record ) || ! is_string( $bytes ) || ( $record['kind'] ?? '' ) !== $kind || ( $record['format'] ?? 0 ) !== 1 || ( $record['installation_id'] ?? '' ) !== $identity || ( $record['marker'] ?? '' ) !== 'SCST_DB_ERROR_V1' || ! is_string( $record['sha256'] ?? null ) || ! hash_equals( $record['sha256'], hash( 'sha256', $bytes ) ) || ! preg_match( '/^[ \t*]*StudioCrest Installation: ' . preg_quote( $identity, '/' ) . '[ \t]*$/m', $headers ) || ! preg_match( '/^[ \t*]*StudioCrest Marker: SCST_DB_ERROR_V1[ \t]*$/m', $headers ) ) {
					return new WP_Error( 'scst_public_foreign', __( 'An existing database-error file is foreign or has changed. Its bytes were preserved; publication requires resolving that file first.', 'studiocrest' ) );
				}
			}
			$view[ $key ] = array(
				'path'   => $path,
				'bytes'  => $bytes,
				'record' => $record,
			);
		}
		return $view;
	}

	/**
	 * Derives publication status from current bytes and successful state.
	 *
	 * @since 1.0.0
	 * @return array Public status key and safe manager-facing message.
	 */
	public function scst_artifact_status() {
		$config  = $this->scst_repository->scst_get_config();
		$state   = $this->scst_repository->scst_get_install_state();
		$desired = true === ( $config['modules']['public_modes'] ?? false ) && true === ( $config['global']['db_error']['enabled'] ?? false ) && ! $this->scst_authorization->scst_is_recovery();
		$view    = $this->scst_owned_view( $state );
		if ( is_wp_error( $view ) ) {
			return array(
				'status'  => 'conflict',
				'message' => $view->get_error_message(),
			);
		}
		$present = false;
		foreach ( $view as $file ) {
			$present = $present || false !== $file['bytes'];
		}
		if ( ! $desired && ! $present ) {
			return array(
				'status'  => 'disabled',
				'message' => __( 'The database-error fallback is disabled. No owned recovery artifacts are installed.', 'studiocrest' ),
			);
		}
		$selected    = SCST_Public_Snapshot::scst_select(
			array(
				'a' => $view['a']['bytes'],
				'b' => $view['b']['bytes'],
			),
			$state['installation_id']
		);
		$fingerprint = hash( 'sha256', wp_json_encode( $config['global']['db_error'] ?? array() ) );
		if ( $desired && false !== $view['loader']['bytes'] && false !== $selected && ( $state['public_modes']['config_sha256'] ?? '' ) === $fingerprint ) {
			return array(
				'status'  => 'installed',
				'message' => __( 'The self-contained database-error fallback is installed and matches the saved design. It serves HTTP 500 even when the database is unavailable.', 'studiocrest' ),
			);
		}
		if ( null !== SCST_Repository::scst_get_publication_guard() ) {
			return array(
				'status'  => 'guarded',
				'message' => __( 'Recovery-file publication is guarded. Automatic takeover is disabled. A site operator must inspect an interrupted operation before releasing its guard.', 'studiocrest' ),
			);
		}
		return array(
			'status'  => 'pending',
			'message' => __( 'Saved settings and recovery files do not match. Save Public Pages as an agency manager to retry publication or cleanup; existing foreign or changed files are preserved.', 'studiocrest' ),
		);
	}

	/**
	 * Runs file effects only following an authorized successful relevant save.
	 *
	 * @since 1.0.0
	 * @param int   $revision Accepted shared configuration revision.
	 * @param array $sections Changed root sections.
	 */
	public function scst_sync_after_save( $revision, $sections ) {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) || ! is_array( $sections ) || ! array_intersect( array( 'global', 'modules' ), $sections ) ) {
			return;
		}
		$this->scst_publish( $revision );
	}

	/**
	 * Holds one bounded native guard across file and private-state effects.
	 *
	 * @since 1.0.0
	 * @param int $revision Expected accepted configuration revision.
	 * @return bool|WP_Error Successful publication/cleanup or precise failure.
	 */
	public function scst_publish( $revision ) {
		if ( ! $this->scst_authorization->scst_can_manage( 'protected' ) ) {
			return new WP_Error( 'scst_public_forbidden', __( 'Only an agency manager can publish recovery files.', 'studiocrest' ) );
		}
		$expected = $this->scst_repository->scst_get_install_state();
		$token    = wp_generate_uuid4();
		if ( ! add_option( 'scst_public_modes_file_guard', $token, '', false ) ) {
			return new WP_Error( 'scst_public_busy', __( 'Recovery-file publication is already guarded. No automatic lock takeover was attempted.', 'studiocrest' ) );
		}
		try {
			if ( ! $this->scst_repository->scst_is_plugin_active() ) {
				return new WP_Error( 'scst_public_inactive', __( 'StudioCrest is no longer active. No recovery files were published.', 'studiocrest' ) );
			}
			if ( $expected !== $this->scst_repository->scst_get_install_state() ) {
				return new WP_Error( 'scst_public_state_changed', __( 'Installation ownership changed before publication. Save again to retry.', 'studiocrest' ) );
			}
			$config = $this->scst_repository->scst_get_config();
			if ( ( $config['revision'] ?? null ) !== $revision ) {
				return new WP_Error( 'scst_public_revision', __( 'Configuration changed before recovery-file publication. Save again to retry.', 'studiocrest' ) );
			}
			$view = $this->scst_owned_view( $expected );
			if ( is_wp_error( $view ) ) {
				return $view;
			}
			$desired = true === ( $config['modules']['public_modes'] ?? false ) && true === ( $config['global']['db_error']['enabled'] ?? false ) && ! $this->scst_authorization->scst_is_recovery();
			return $desired ? $this->scst_publish_enabled( $config['global']['db_error'], $expected, $view ) : $this->scst_remove_owned( $expected, $view );
		} finally {
			if ( SCST_Repository::scst_get_publication_guard() === $token ) {
				delete_option( 'scst_public_modes_file_guard' );
			}
		}
	}

	/**
	 * Generates a database-independent loader from the reviewed local template.
	 *
	 * @since 1.0.0
	 * @param string $identity Canonical installation UUID.
	 * @return string|WP_Error Complete PHP bytes or missing source error.
	 */
	private function scst_loader_bytes( $identity ) {
		$filesystem = $this->scst_filesystem();
		$template   = $filesystem->get_contents( __DIR__ . '/db-error-loader.php' );
		$parser     = $filesystem->get_contents( __DIR__ . '/class-scst-public-snapshot.php' );
		if ( ! is_string( $template ) || ! is_string( $parser ) || 0 !== strpos( $parser, '<?php' ) ) {
			return new WP_Error( 'scst_public_source', __( 'The standalone recovery loader sources are unavailable.', 'studiocrest' ) );
		}
		$generic = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html__( 'Site temporarily unavailable', 'studiocrest' ) . '</title></head><body><main><h1>' . esc_html__( 'Site temporarily unavailable', 'studiocrest' ) . '</h1><p>' . esc_html__( 'Please try again later.', 'studiocrest' ) . '</p></main></body></html>';
		return strtr(
			$template,
			array(
				'SCST_INSTALLATION_UUID'    => $identity,
				'/* SCST_SNAPSHOT_CLASS */' => "if ( ! class_exists( 'SCST_Public_Snapshot', false ) ) {\n" . substr( $parser, 5 ) . "\n}",
				"'SCST_PLUGIN_FILE'"        => $this->scst_php_literal( dirname( __DIR__, 2 ) . '/studiocrest.php' ),
				"'SCST_GENERIC_HTML'"       => $this->scst_php_literal( $generic ),
			)
		);
	}

	/**
	 * Encodes fixed generated text as one inert PHP single-quoted literal.
	 *
	 * @since 1.0.0
	 * @param string $value Generated HTML or fixed plugin path.
	 * @return string Exact literal with backslashes and quotes escaped.
	 */
	private function scst_php_literal( $value ) {
		$slash = chr( 92 );
		return "'" . str_replace( array( $slash, "'" ), array( $slash . $slash, $slash . "'" ), $value ) . "'";
	}

	/**
	 * Makes an exact lifecycle record for bytes accepted under the guard.
	 *
	 * @since 1.0.0
	 * @param string $path Fixed allowlisted destination.
	 * @param string $bytes Verified complete bytes.
	 * @param string $identity Activation UUID.
	 * @param string $kind Loader or snapshot lifecycle kind.
	 * @return array Installation-specific immutable-byte ownership proof.
	 */
	private function scst_file_record( $path, $bytes, $identity, $kind ) {
		return array(
			'path'            => $path,
			'sha256'          => hash( 'sha256', $bytes ),
			'kind'            => $kind,
			'installation_id' => $identity,
			'marker'          => 'SCST_DB_ERROR_V1',
			'format'          => 1,
		);
	}

	/**
	 * Replaces only this module's rows, preserving all unrelated operational data.
	 *
	 * @since 1.0.0
	 * @param array $state Original private state.
	 * @param array $records Accepted module records.
	 * @return array State with fixed-path rows replaced.
	 */
	private function scst_replace_records( $state, $records ) {
		$paths = array_values( $this->scst_artifact_paths() );
		$other = array();
		foreach ( $state['owned_files'] ?? array() as $record ) {
			if ( ! is_array( $record ) || ! in_array( $record['path'] ?? '', $paths, true ) ) {
				$other[] = $record;
			}
		}
		$state['owned_files'] = array_merge( $other, $records );
		return $state;
	}

	/**
	 * Tests unchanged destination bytes immediately before each file effect.
	 *
	 * @since 1.0.0
	 * @param array $file Fixed path and previously observed bytes.
	 * @return bool Whether no external replacement has appeared.
	 */
	private function scst_file_unchanged( $file ) {
		$filesystem = $this->scst_filesystem();
		if ( is_link( $file['path'] ) ) {
			return false;
		}
		return false === $file['bytes'] ? ! $filesystem->exists( $file['path'] ) : $filesystem->is_file( $file['path'] ) && $filesystem->get_contents( $file['path'] ) === $file['bytes'];
	}

	/**
	 * Stages verified bytes locally and publishes to a rechecked fixed destination.
	 *
	 * @since 1.0.0
	 * @param array  $file Previously observed fixed destination.
	 * @param string $bytes Complete generated bytes.
	 * @param bool   $overwrite Whether this is the inactive snapshot only.
	 * @return bool|WP_Error Verified success or failure preserving active bytes.
	 */
	private function scst_write_staged( $file, $bytes, $overwrite ) {
		$filesystem = $this->scst_filesystem();
		$stage      = $file['path'] . '.scst-' . wp_generate_uuid4() . '.tmp';
		if ( is_link( $stage ) || $filesystem->exists( $stage ) ) {
			return new WP_Error( 'scst_public_stage', __( 'A recovery staging path already exists. No existing file was replaced.', 'studiocrest' ) );
		}
		try {
			if ( ! $filesystem->put_contents( $stage, $bytes, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 ) || $filesystem->get_contents( $stage ) !== $bytes || ! $this->scst_file_unchanged( $file ) ) {
				return new WP_Error( 'scst_public_stage', __( 'Recovery-file staging or destination verification failed. Any accepted active snapshot was preserved.', 'studiocrest' ) );
			}
			$moved = $filesystem->move( $stage, $file['path'], $overwrite );
			if ( ! $moved || is_link( $file['path'] ) || $filesystem->get_contents( $file['path'] ) !== $bytes ) {
				return new WP_Error( 'scst_public_write', __( 'Recovery-file publication did not produce verified complete bytes. Any accepted active snapshot was preserved.', 'studiocrest' ) );
			}
			return true;
		} finally {
			if ( ! is_link( $stage ) && $filesystem->is_file( $stage ) && $filesystem->get_contents( $stage ) === $bytes ) {
				$filesystem->delete( $stage );
			}
		}
	}

	/**
	 * Rolls back only exact bytes written by this still-guarded transaction.
	 *
	 * @since 1.0.0
	 * @param array $changes Map of fixed destination, old and new bytes.
	 * @return bool Whether every still-owned changed file was restored/removed.
	 */
	private function scst_rollback_files( $changes ) {
		$filesystem = $this->scst_filesystem();
		$restored   = true;
		foreach ( array_reverse( $changes ) as $change ) {
			$path = $change['path'];
			if ( is_link( $path ) || ! $filesystem->is_file( $path ) || $filesystem->get_contents( $path ) !== $change['new'] ) {
				$restored = false;
				continue;
			}
			if ( false === $change['old'] ) {
				$restored = $filesystem->delete( $path ) && ! $filesystem->exists( $path ) && $restored;
			} else {
				$restored = $filesystem->put_contents( $path, $change['old'], defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 ) && $filesystem->get_contents( $path ) === $change['old'] && $restored;
			}
		}
		return $restored;
	}

	/**
	 * Updates one inactive slot, creates the loader once and commits exact records.
	 *
	 * @since 1.0.0
	 * @param array $settings Accepted typed database-error design.
	 * @param array $state Expected private state under the transaction guard.
	 * @param array $view Previously verified fixed path bytes.
	 * @return bool|WP_Error Verified publication result.
	 */
	private function scst_publish_enabled( $settings, $state, $view ) {
		$html = $this->scst_snapshot_html( $settings );
		if ( is_wp_error( $html ) ) {
			return $html;
		}
		$identity    = $state['installation_id'];
		$selected    = SCST_Public_Snapshot::scst_select(
			array(
				'a' => $view['a']['bytes'],
				'b' => $view['b']['bytes'],
			),
			$identity
		);
		$fingerprint = $state['public_modes']['config_sha256'] ?? '';
		if ( false !== $view['loader']['bytes'] && false !== $selected && hash( 'sha256', $html ) === $selected['payload_sha256'] && hash( 'sha256', wp_json_encode( $settings ) ) === $fingerprint ) {
			return true;
		}
		$target     = false !== $selected && 'a' === $selected['slot'] ? 'b' : 'a';
		$generation = false !== $selected ? $selected['generation'] + 1 : 1;
		$bytes      = SCST_Public_Snapshot::scst_encode( $html, $identity, $generation );
		if ( false === $bytes ) {
			return new WP_Error( 'scst_public_snapshot', __( 'The recovery snapshot exceeded its safe size or generation limit.', 'studiocrest' ) );
		}
		$loader = false === $view['loader']['bytes'] ? $this->scst_loader_bytes( $identity ) : $view['loader']['bytes'];
		if ( is_wp_error( $loader ) ) {
			return $loader;
		}
		$changes = array();
		$result  = $this->scst_write_staged( $view[ $target ], $bytes, false !== $view[ $target ]['bytes'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$changes[] = array(
			'path' => $view[ $target ]['path'],
			'old'  => $view[ $target ]['bytes'],
			'new'  => $bytes,
		);
		if ( false === $view['loader']['bytes'] ) {
			$result = $this->scst_write_staged( $view['loader'], $loader, false );
			if ( is_wp_error( $result ) ) {
				$this->scst_rollback_files( $changes );
				return $result;
			}
			$changes[] = array(
				'path' => $view['loader']['path'],
				'old'  => false,
				'new'  => $loader,
			);
		}
		$records = array( $this->scst_file_record( $view['loader']['path'], $loader, $identity, 'db_error' ) );
		foreach ( array( 'a', 'b' ) as $slot ) {
			$content = $slot === $target ? $bytes : $view[ $slot ]['bytes'];
			if ( false !== $content ) {
				$records[] = $this->scst_file_record( $view[ $slot ]['path'], $content, $identity, 'db_error_snapshot' );
			}
		}
		$next                 = $this->scst_replace_records( $state, $records );
		$next['public_modes'] = array(
			'config_sha256' => hash( 'sha256', wp_json_encode( $settings ) ),
			'generation'    => $generation,
		);
		if ( $state !== $this->scst_repository->scst_get_install_state() || true !== $this->scst_repository->scst_save_install_state( $next ) ) {
			$restored = $this->scst_rollback_files( $changes );
			return new WP_Error( 'scst_public_state', $restored ? __( 'Recovery ownership could not be saved. New file effects were rolled back; save again to retry.', 'studiocrest' ) : __( 'Recovery ownership could not be saved and rollback was incomplete. Any prior active snapshot was preserved; changed files require review.', 'studiocrest' ) );
		}
		return true;
	}

	/**
	 * Removes only currently verified owned artifacts when publication is disabled.
	 *
	 * @since 1.0.0
	 * @param array $state Expected private state under the guard.
	 * @param array $view Exact verified owned file bytes.
	 * @return bool|WP_Error Verified cleanup result, never foreign deletion.
	 */
	private function scst_remove_owned( $state, $view ) {
		$filesystem = $this->scst_filesystem();
		$remaining  = array();
		$failed     = false;
		foreach ( $view as $file ) {
			if ( false !== $file['bytes'] && ( ! $this->scst_file_unchanged( $file ) || ! $filesystem->delete( $file['path'] ) || $filesystem->exists( $file['path'] ) ) ) {
				$failed      = true;
				$remaining[] = $file['record'];
			}
		}
		$next = $this->scst_replace_records( $state, $remaining );
		unset( $next['public_modes'] );
		if ( $state !== $this->scst_repository->scst_get_install_state() || true !== $this->scst_repository->scst_save_install_state( $next ) ) {
			return new WP_Error( 'scst_public_state', __( 'Recovery-file cleanup could not save its ownership result. Inspect the current file status before retrying.', 'studiocrest' ) );
		}
		return $failed ? new WP_Error( 'scst_public_cleanup', __( 'Some recovery files changed or could not be removed. Those bytes and their ownership records were preserved.', 'studiocrest' ) ) : true;
	}
}
