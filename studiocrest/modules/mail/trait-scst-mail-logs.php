<?php
/**
 * Private metadata-only mail attempt storage and filtering.
 *
 * @package StudioCrest
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shares one bounded attempt collection across mail workflows.
 *
 * @since 1.0.0
 */
trait SCST_Mail_Logs {
	/**
	 * Registers a collection with no public endpoint or core editing screen.
	 *
	 * @since 1.0.0
	 */
	public function scst_register_log_type() {
		register_post_type(
			'scst_mail_log',
			array(
				'label'              => __( 'Email attempts', 'studiocrest' ),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => false,
				'show_in_rest'       => false,
				'rewrite'            => false,
				'query_var'          => false,
				'supports'           => array(),
				'can_export'         => false,
			)
		);
	}

	/**
	 * Extracts valid recipients from WordPress's accepted representations.
	 *
	 * @since 1.0.0
	 * @param string|array $recipients Actual recipient data.
	 * @return array Unique validated addresses.
	 */
	private function scst_recipient_addresses( $recipients ) {
		$addresses = array();
		foreach ( (array) $recipients as $line ) {
			foreach ( str_getcsv( $line, ',', '"', '\\' ) as $mailbox ) {
				if ( preg_match( '/<([^>]+)>/', $mailbox, $matches ) ) {
					$mailbox = $matches[1];
				}
				$mailbox = trim( $mailbox );
				if ( is_email( $mailbox ) ) {
					$addresses[] = $mailbox;
				}
			}
		}
		return array_values( array_unique( $addresses ) );
	}

	/**
	 * Records metadata at the beginning of an observed attempt.
	 *
	 * @since 1.0.0
	 * @param array  $arguments Core message arguments; body is never stored.
	 * @param string $attempt_id Request-local correlation identifier.
	 * @return int Owned record ID, or zero when disabled/unavailable.
	 */
	private function scst_create_log( $arguments, $attempt_id ) {
		$settings = $this->scst_settings();
		if ( ! $settings['logs']['enabled'] ) {
			return 0;
		}
		if ( ! post_type_exists( 'scst_mail_log' ) ) {
			$this->scst_register_log_type();
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'scst_mail_log',
				'post_status'  => 'private',
				'post_title'   => sanitize_text_field( $arguments['subject'] ?? '' ),
				'post_content' => '',
				'post_author'  => 0,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		$identity = $settings['identity'];
		$sender   = $identity['from_email_enabled'] ? $identity['from_email'] : '';
		foreach ( $this->scst_header_lines( $arguments['headers'] ?? '' ) as $header ) {
			if ( '' === $sender && 0 === stripos( $header, 'from:' ) ) {
				$found  = $this->scst_recipient_addresses( substr( $header, 5 ) );
				$sender = $found ? $found[0] : '';
			}
		}
		$metadata = array(
			'scst_attempt_id' => $attempt_id,
			'scst_status'     => 'started',
			'scst_context'    => $this->scst_context,
			'scst_sender'     => $sender,
			'scst_transport'  => $settings['transport']['enabled'] ? $settings['transport']['provider'] : 'wordpress',
			'scst_error'      => '',
		);
		foreach ( $metadata as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		$recipient_input = (array) ( $arguments['to'] ?? array() );
		foreach ( $this->scst_header_lines( $arguments['headers'] ?? '' ) as $header ) {
			if ( preg_match( '/^(?:cc|bcc):\s*(.*)$/i', $header, $parts ) ) {
				$recipient_input[] = $parts[1];
			}
		}
		$recipients = $this->scst_recipient_addresses( $recipient_input );
		foreach ( $recipients as $recipient ) {
			add_post_meta( $id, 'scst_recipient', $recipient );
		}
		update_post_meta( $id, 'scst_recipient_sort', $recipients ? $recipients[0] : '' );
		$this->scst_prune_logs( $settings['logs']['retention_count'] );
		return $id;
	}

	/**
	 * Enforces the selected count without touching another post type.
	 *
	 * @since 1.0.0
	 * @param int $limit Maximum retained rows; zero means Unlimited.
	 */
	private function scst_prune_logs( $limit ) {
		if ( 0 === $limit ) {
			return;
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'scst_mail_log',
				'post_status'    => 'private',
				'fields'         => 'ids',
				'posts_per_page' => 100,
				'offset'         => $limit,
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		while ( $query->posts ) {
			$deleted = false;
			foreach ( $query->posts as $id ) {
				$deleted = (bool) wp_delete_post( $id, true ) || $deleted;
			}
			if ( ! $deleted ) {
				break;
			}
			$query = new WP_Query( $query->query );
		}
	}

	/**
	 * Reads a bounded scalar query value, never a submitted array.
	 *
	 * @since 1.0.0
	 * @param string $key Query parameter name.
	 * @return string Sanitized scalar or empty.
	 */
	private function scst_query_value( $key ) {
		if ( is_array( $this->scst_export_filters ) ) {
			return $this->scst_export_filters[ $key ] ?? '';
		}
		$value = filter_input( INPUT_GET, $key, FILTER_UNSAFE_RAW );
		return is_string( $value ) ? sanitize_text_field( $value ) : '';
	}

	/**
	 * Selects filtered metadata without joins on the shared postmeta table.
	 *
	 * Native ID selection supplies a request-local snapshot. Metadata is
	 * primed in batches of 100; the selected retention cap bounds normal
	 * history size. Unlimited histories require a complete matching scan.
	 *
	 * @since 1.0.0
	 * @return array Matching post/row pairs in the selected stable order.
	 */
	private function scst_log_records() {
		$args = array(
			'post_type'      => 'scst_mail_log',
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			's'              => $this->scst_query_value( 'scst_keyword' ),
			'search_columns' => array( 'post_title' ),
		);
		foreach ( array(
			'from' => 'after',
			'to'   => 'before',
		) as $parameter => $boundary ) {
			$date = $this->scst_query_value( 'scst_' . $parameter );
			if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts )
				&& checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
				$args['date_query'][0][ $boundary ] = $date . ( 'before' === $boundary ? ' 23:59:59' : ' 00:00:00' );
				$args['date_query'][0]['column']    = 'post_date_gmt';
				$args['date_query'][0]['inclusive'] = true;
			}
		}
		$ids       = new WP_Query( $args );
		$sender    = $this->scst_query_value( 'scst_sender' );
		$recipient = $this->scst_query_value( 'scst_recipient' );
		$records   = array();
		foreach ( array_chunk( $ids->posts, 100 ) as $batch ) {
			$posts = new WP_Query(
				array(
					'post_type'      => 'scst_mail_log',
					'post_status'    => 'private',
					'post__in'       => $batch,
					'posts_per_page' => 100,
					'no_found_rows'  => true,
				)
			);
			foreach ( $posts->posts as $post ) {
				if ( '' !== $sender && get_post_meta( $post->ID, 'scst_sender', true ) !== $sender ) {
					continue;
				}
				if ( '' !== $recipient && ! in_array( $recipient, get_post_meta( $post->ID, 'scst_recipient', false ), true ) ) {
					continue;
				}
				$records[] = array(
					'post' => $post,
					'row'  => $this->scst_log_row( $post ),
				);
			}
		}
		$columns                       = array(
			'date'      => 0,
			'sender'    => 1,
			'recipient' => 2,
			'subject'   => 3,
			'status'    => 4,
		);
		$sort                          = $this->scst_query_value( 'scst_sort' );
		$this->scst_log_sort_column    = $columns[ $sort ] ?? 0;
		$this->scst_log_sort_direction = 'asc' === $this->scst_query_value( 'scst_order' ) ? 1 : -1;
		usort( $records, array( $this, 'scst_compare_log_records' ) );
		return $records;
	}

	/**
	 * Compares a selected visible column and uses record ID for ties.
	 *
	 * @since 1.0.0
	 * @param array $left First post/row pair.
	 * @param array $right Second post/row pair.
	 * @return int Stable comparison in the selected direction.
	 */
	private function scst_compare_log_records( $left, $right ) {
		$comparison = strnatcasecmp( $left['row'][ $this->scst_log_sort_column ], $right['row'][ $this->scst_log_sort_column ] );
		if ( 0 === $comparison ) {
			$comparison = $left['post']->ID <=> $right['post']->ID;
		}
		return $comparison * $this->scst_log_sort_direction;
	}

	/**
	 * Returns translated honest attempt labels.
	 *
	 * @since 1.0.0
	 * @return array Status-to-label map.
	 */
	private function scst_status_labels() {
		return array(
			'started'                => __( 'Result not observed', 'studiocrest' ),
			'accepted'               => __( 'Accepted for sending', 'studiocrest' ),
			'failed'                 => __( 'Send failed', 'studiocrest' ),
			'configuration_required' => __( 'Configuration required', 'studiocrest' ),
			'externally_handled'     => __( 'Handled by another transport', 'studiocrest' ),
		);
	}

	/**
	 * Flattens only public-to-managers metadata for a list/export row.
	 *
	 * @since 1.0.0
	 * @param WP_Post $post Owned log record.
	 * @return array UTC date, sender, recipients, subject and status.
	 */
	private function scst_log_row( $post ) {
		$status       = get_post_meta( $post->ID, 'scst_status', true );
		$labels       = $this->scst_status_labels();
		$status_label = $labels[ $status ] ?? __( 'Result not observed', 'studiocrest' );
		if ( 'skipped_mime' === get_post_meta( $post->ID, 'scst_wrapper_status', true ) ) {
			$status_label .= ' · ' . __( 'Wrapper skipped for this content type', 'studiocrest' );
		} elseif ( 'skipped_charset' === get_post_meta( $post->ID, 'scst_wrapper_status', true ) ) {
			$status_label .= ' · ' . __( 'Wrapper skipped because this character encoding could not be preserved', 'studiocrest' );
		}
		return array(
			$post->post_date_gmt,
			get_post_meta( $post->ID, 'scst_sender', true ),
			implode( ', ', get_post_meta( $post->ID, 'scst_recipient', false ) ),
			$post->post_title,
			$status_label,
		);
	}

	/**
	 * Neutralizes spreadsheet expressions only at the CSV output boundary.
	 *
	 * @since 1.0.0
	 * @param string $value Stored metadata.
	 * @return string Formula-safe CSV value.
	 */
	private function scst_csv_value( $value ) {
		return preg_match( '/^[\x00-\x20]*[=+@-]/', $value ) ? "'" . $value : $value;
	}
}
