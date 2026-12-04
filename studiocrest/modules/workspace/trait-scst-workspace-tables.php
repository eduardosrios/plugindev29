<?php
/**
 * Concrete native list columns and client upload ceilings.
 *
 * @package StudioCrest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds selected useful core columns without a generic field editor.
 *
 * @since 1.0.0
 */
trait SCST_Workspace_Tables {
	/**
	 * Lists only supported native and owned columns for the selected table.
	 *
	 * @since 1.0.0
	 * @param string $table Supported table key.
	 * @return array Stable column-to-label choices.
	 */
	private function scst_column_choices( $table ) {
		$labels = array(
			'cb'              => __( 'Selection', 'studiocrest' ),
			'title'           => __( 'Title', 'studiocrest' ),
			'author'          => __( 'Author', 'studiocrest' ),
			'categories'      => __( 'Categories', 'studiocrest' ),
			'tags'            => __( 'Tags', 'studiocrest' ),
			'comments'        => __( 'Comments', 'studiocrest' ),
			'date'            => __( 'Date', 'studiocrest' ),
			'comment'         => __( 'Comment', 'studiocrest' ),
			'response'        => __( 'In response to', 'studiocrest' ),
			'username'        => __( 'Username', 'studiocrest' ),
			'name'            => __( 'Name', 'studiocrest' ),
			'email'           => __( 'Email', 'studiocrest' ),
			'role'            => __( 'Role', 'studiocrest' ),
			'posts'           => __( 'Posts', 'studiocrest' ),
			'description'     => __( 'Description', 'studiocrest' ),
			'slug'            => __( 'Slug', 'studiocrest' ),
			'scst_thumbnail'  => __( 'Thumbnail', 'studiocrest' ),
			'scst_id'         => __( 'ID', 'studiocrest' ),
			'scst_parent_id'  => __( 'Parent ID', 'studiocrest' ),
			'scst_url_path'   => __( 'URL path', 'studiocrest' ),
			'scst_last_login' => __( 'Last login', 'studiocrest' ),
		);
		$keys   = array(
			'posts'      => array( 'cb', 'title', 'author', 'categories', 'tags', 'comments', 'date', 'scst_thumbnail', 'scst_id', 'scst_url_path' ),
			'pages'      => array( 'cb', 'title', 'author', 'comments', 'date', 'scst_thumbnail', 'scst_id', 'scst_parent_id', 'scst_url_path' ),
			'comments'   => array( 'cb', 'author', 'comment', 'response', 'date', 'scst_id', 'scst_parent_id' ),
			'users'      => array( 'cb', 'username', 'name', 'email', 'role', 'posts', 'scst_last_login' ),
			'taxonomies' => array( 'cb', 'name', 'description', 'slug', 'posts', 'scst_id' ),
		);
		return array_intersect_key( $labels, array_flip( $keys[ $table ] ?? array() ) );
	}

	/**
	 * Applies enabled additions, safe optional hiding and deliberate order.
	 *
	 * @since 1.0.0
	 * @param array  $columns Original native columns.
	 * @param string $table Supported table key.
	 * @return array Effective columns preserving unrelated registered fields.
	 */
	private function scst_apply_columns( array $columns, $table ) {
		if ( ! $this->scst_active() ) {
			return $columns; }
		$settings = $this->scst_settings()['columns'][ $table ] ?? array();
		if ( true !== ( $settings['enabled'] ?? false ) ) {
			return $columns; }
		$labels = $this->scst_column_choices( $table );
		foreach ( array( 'thumbnail', 'id', 'parent_id', 'url_path', 'last_login' ) as $key ) {
			if ( true === ( $settings[ $key ] ?? false ) && isset( $labels[ 'scst_' . $key ] ) ) {
				$columns[ 'scst_' . $key ] = $labels[ 'scst_' . $key ]; }
		}
		foreach ( $settings['hide'] ?? array() as $key ) {
			if ( isset( $labels[ $key ] ) && ! in_array( $key, array( 'cb', 'title', 'username', 'name', 'comment' ), true ) ) {
				unset( $columns[ $key ] ); }
		}
		$ordered = array();
		foreach ( $settings['order'] ?? array() as $key ) {
			if ( isset( $columns[ $key ] ) ) {
				$ordered[ $key ] = $columns[ $key ]; }
		}
		return $ordered + $columns;
	}

	/**
	 * Changes only the actual core Post table.
	 *
	 * @since 1.0.0
	 * @param array  $columns Original columns.
	 * @param string $post_type Actual post type.
	 * @return array Effective columns.
	 */
	public function scst_post_columns( $columns, $post_type ) {
		return 'post' === $post_type ? $this->scst_apply_columns( $columns, 'posts' ) : $columns; }

	/**
	 * Changes only the actual core Page table.
	 *
	 * @since 1.0.0
	 * @param array $columns Original columns.
	 * @return array Effective columns.
	 */
	public function scst_page_columns( $columns ) {
		return $this->scst_apply_columns( $columns, 'pages' ); }

	/**
	 * Changes the actual Comments table.
	 *
	 * @since 1.0.0
	 * @param array $columns Original columns.
	 * @return array Effective columns.
	 */
	public function scst_comment_columns( $columns ) {
		return $this->scst_apply_columns( $columns, 'comments' ); }

	/**
	 * Changes the actual Users table.
	 *
	 * @since 1.0.0
	 * @param array $columns Original columns.
	 * @return array Effective columns.
	 */
	public function scst_user_columns( $columns ) {
		return $this->scst_apply_columns( $columns, 'users' ); }

	/**
	 * Prints escaped values for owned Post/Page columns without row-class changes.
	 *
	 * @since 1.0.0
	 * @param string $column Current column ID.
	 * @param int    $post_id Actual native post.
	 */
	public function scst_post_column( $column, $post_id ) {
		if ( ! $this->scst_active() || ! in_array( get_post_type( $post_id ), array( 'post', 'page' ), true ) ) {
			return; }
		if ( 'scst_id' === $column ) {
			echo absint( $post_id ); } elseif ( 'scst_parent_id' === $column ) {
			echo absint( wp_get_post_parent_id( $post_id ) ); } elseif ( 'scst_url_path' === $column ) {
				echo esc_html( ( wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH ) ? wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH ) : '/' ) ); } elseif ( 'scst_thumbnail' === $column ) {
				$thumbnail = get_the_post_thumbnail( $post_id, array( 60, 60 ) );
				echo $thumbnail ? wp_kses_post( $thumbnail ) : '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'No thumbnail', 'studiocrest' ) . '</span>'; }
	}

	/**
	 * Prints concrete native comment identifiers only.
	 *
	 * @since 1.0.0
	 * @param string $column Owned column ID.
	 * @param int    $comment_id Native comment ID.
	 */
	public function scst_comment_column( $column, $comment_id ) {
		if ( ! $this->scst_active() ) {
			return; }
		if ( 'scst_id' === $column ) {
			echo absint( $comment_id ); } elseif ( 'scst_parent_id' === $column ) {
			$comment = get_comment( $comment_id );
			echo absint( $comment ? $comment->comment_parent : 0 ); }
	}

	/**
	 * Returns an escaped site-timezone last successful login value.
	 *
	 * @since 1.0.0
	 * @param string $output Existing third-party output.
	 * @param string $column Current column ID.
	 * @param int    $user_id Actual account.
	 * @return string Original or owned output.
	 */
	public function scst_user_column( $output, $column, $user_id ) {
		if ( ! $this->scst_active() || 'scst_last_login' !== $column ) {
			return $output; }
		$timestamp = get_user_meta( $user_id, 'scst_last_login', true );
		return is_numeric( $timestamp ) && 0 < $timestamp ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $timestamp ) ) : esc_html__( 'Not recorded', 'studiocrest' );
	}

	/**
	 * Adds exact hooks for the two supported core taxonomy tables.
	 *
	 * @since 1.0.0
	 */
	public function scst_taxonomy_hooks() {
		foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
			add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'scst_taxonomy_columns' ) );
			add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'scst_taxonomy_column' ), 10, 3 ); }
	}

	/**
	 * Changes only the registered core taxonomy table columns.
	 *
	 * @since 1.0.0
	 * @param array $columns Native columns.
	 * @return array Effective columns.
	 */
	public function scst_taxonomy_columns( $columns ) {
		return $this->scst_apply_columns( $columns, 'taxonomies' ); }

	/**
	 * Returns a real term ID for its owned table column.
	 *
	 * @since 1.0.0
	 * @param string $output Previous output.
	 * @param string $column Current column ID.
	 * @param int    $term_id Actual term ID.
	 * @return string Original or escaped ID.
	 */
	public function scst_taxonomy_column( $output, $column, $term_id ) {
		return $this->scst_active() && 'scst_id' === $column ? (string) absint( $term_id ) : $output; }

	/**
	 * Records one timestamp only after a successful relevant account login.
	 *
	 * @since 1.0.0
	 * @param string  $login Native login name.
	 * @param WP_User $user Authenticated account.
	 */
	public function scst_record_login( $login, $user ) {
		if ( ! $this->scst_active() ) {
			return; }
		$settings = $this->scst_resolver->scst_resolve( (int) $user->ID, 'admin' )['settings'];
		if ( true === ( $settings['columns']['users']['enabled'] ?? false ) && true === ( $settings['columns']['users']['last_login'] ?? false ) ) {
			update_user_meta( $user->ID, 'scst_last_login', time() ); }
	}

	/**
	 * Reads the finite PHP upload ceiling without recursive upload filtering.
	 *
	 * @since 1.0.0
	 * @return int Effective PHP maximum, or PHP_INT_MAX for unlimited settings.
	 */
	private function scst_server_upload_limit() {
		$limits = array_filter(
			array( wp_convert_hr_to_bytes( ini_get( 'upload_max_filesize' ) ), wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) ) ),
			static function ( $limit ) {
				return 0 < $limit;
			}
		);
		return $limits ? min( $limits ) : PHP_INT_MAX;
	}

	/**
	 * Lowers the incoming native ceiling and never raises a core/server limit.
	 *
	 * @since 1.0.0
	 * @param int $bytes Incoming WordPress maximum.
	 * @return int Effective client maximum.
	 */
	public function scst_upload_limit( $bytes ) {
		if ( ! $this->scst_active() ) {
			return $bytes; }
		$uploads = $this->scst_settings()['uploads'] ?? array();
		return true === ( $uploads['enabled'] ?? false ) && is_int( $uploads['maximum_bytes'] ?? null ) && 0 < $uploads['maximum_bytes'] ? min( $bytes, $uploads['maximum_bytes'] ) : $bytes;
	}

	/**
	 * Rejects an actual oversized upload with a useful native error.
	 *
	 * @since 1.0.0
	 * @param array $file Native upload information.
	 * @return array Unchanged upload or client-limit error.
	 */
	public function scst_upload_file( $file ) {
		if ( $this->scst_active() && isset( $file['size'] ) && $file['size'] > wp_max_upload_size() ) {
			/* translators: %s: formatted allowed upload size. */
			$file['error'] = sprintf( __( 'This file exceeds your upload limit of %s.', 'studiocrest' ), size_format( wp_max_upload_size() ) );
		}
		return $file;
	}
}
