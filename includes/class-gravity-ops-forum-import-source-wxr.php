<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gravity_Ops_Forum_Import_Source_Wxr
 *
 * Reads bbPress content from a WordPress export (WXR) file.
 *
 * The file is streamed once with XMLReader into a spool: one JSON line per item, plus a sorted
 * fixed-width index per type that maps ( date, ID ) to the line's offset. Later chunks seek into
 * the spool, so a large export is never held in memory. A DOCTYPE is refused and the network is
 * never used, so the file cannot pull in external entities.
 */
class Gravity_Ops_Forum_Import_Source_Wxr implements Gravity_Ops_Forum_Import_Source {

	/**
	 * Folder under uploads that holds uploaded files and spools.
	 */
	const DIR = 'gofrm-import';

	/**
	 * Spool format version. A spool with another version is rebuilt.
	 */
	const SPOOL_VERSION = 1;

	/**
	 * Length of one index record, including its newline: 19 date + 20 ID + 20 offset + 1.
	 */
	const RECORD_LENGTH = 60;

	/**
	 * The export file.
	 *
	 * @var string
	 */
	private $file;

	/**
	 * Base path of the spool files.
	 *
	 * @var string
	 */
	private $spool;

	/**
	 * The source arguments.
	 *
	 * @var array
	 */
	private $args;

	/**
	 * Spool metadata, loaded by prepare().
	 *
	 * @var array|null
	 */
	private $meta;

	/**
	 * Build the source from a file path and spool path.
	 *
	 * @param string $file  The export file.
	 * @param string $spool Base path of the spool files.
	 * @param array  $args  The source arguments.
	 */
	public function __construct( $file, $spool, $args ) {
		$this->file  = $file;
		$this->spool = $spool;
		$this->args  = $args;
	}

	/**
	 * Describe the source for the source list.
	 *
	 * @return array
	 */
	public static function describe() {
		return [
			'label'     => 'WordPress export file (WXR)',
			'available' => class_exists( 'XMLReader' ),
			'counts'    => [],
			'note'      => 'Upload a bbPress export made with Tools > Export, or pass the ID of an .xml file in the Media Library.',
		];
	}

	/**
	 * Build the source from an upload ID or a Media Library attachment ID.
	 *
	 * @param array $args Source arguments: upload_id or attachment_id.
	 * @return Gravity_Ops_Forum_Import_Source_Wxr|WP_Error
	 */
	public static function create( $args ) {
		if ( ! class_exists( 'XMLReader' ) ) {
			return new WP_Error( 'gofrm_import_xmlreader', 'Reading export files needs the PHP XMLReader extension.' );
		}

		$dir = self::get_dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}

		$upload_id     = is_array( $args ) ? sanitize_key( (string) ( $args['upload_id'] ?? '' ) ) : '';
		$attachment_id = is_array( $args ) ? absint( $args['attachment_id'] ?? 0 ) : 0;

		if ( '' !== $upload_id ) {
			if ( ! preg_match( '/^[a-z0-9]{24}$/', $upload_id ) || ! is_readable( $dir . '/' . $upload_id . '.xml' ) ) {
				return new WP_Error( 'gofrm_import_upload', 'The uploaded export file was not found. Upload it again.' );
			}

			$source_args = [
				'type'      => 'wxr',
				'upload_id' => $upload_id,
			];

			return new self( $dir . '/' . $upload_id . '.xml', $dir . '/' . $upload_id, $source_args );
		}

		if ( $attachment_id ) {
			$file = self::get_attachment_file( $attachment_id );
			if ( is_wp_error( $file ) ) {
				return $file;
			}

			$source_args = [
				'type'          => 'wxr',
				'attachment_id' => $attachment_id,
			];

			return new self( $file, $dir . '/media-' . $attachment_id, $source_args );
		}

		return new WP_Error( 'gofrm_import_upload', 'Upload an export file, or give the ID of an .xml file in the Media Library.' );
	}

	/**
	 * Validate a Media Library attachment as an export file.
	 *
	 * @param int $attachment_id The attachment ID.
	 * @return string|WP_Error The file path.
	 */
	public static function get_attachment_file( $attachment_id ) {
		$attachment = get_post( $attachment_id );
		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return new WP_Error( 'gofrm_import_attachment', 'No Media Library file has that ID.' );
		}

		if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
			return new WP_Error( 'gofrm_import_attachment', 'You cannot use that Media Library file.' );
		}

		$file = get_attached_file( $attachment_id );
		$ext  = strtolower( pathinfo( (string) $file, PATHINFO_EXTENSION ) );
		if ( ! $file || 'xml' !== $ext || ! in_array( $attachment->post_mime_type, [ 'text/xml', 'application/xml' ], true ) ) {
			return new WP_Error( 'gofrm_import_attachment', 'The Media Library file must be an .xml export file.' );
		}

		if ( ! is_readable( $file ) ) {
			return new WP_Error( 'gofrm_import_attachment', 'The Media Library file could not be read.' );
		}

		return $file;
	}

	/**
	 * Store an uploaded export file in the import folder under a random name.
	 *
	 * @param array $file One entry of $_FILES.
	 * @return string|WP_Error The upload ID.
	 */
	public static function store_upload( $file ) {
		if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || empty( $file['name'] ) ) {
			return new WP_Error( 'gofrm_import_upload', 'Choose an export file to upload.' );
		}

		if ( 'xml' !== strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) ) {
			return new WP_Error( 'gofrm_import_upload', 'Choose an .xml export file.' );
		}

		if ( function_exists( 'finfo_open' ) && is_readable( (string) $file['tmp_name'] ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			$mime  = $finfo ? finfo_file( $finfo, (string) $file['tmp_name'] ) : '';
			if ( $mime && ! in_array( $mime, [ 'text/xml', 'application/xml', 'text/plain' ], true ) ) {
				return new WP_Error( 'gofrm_import_upload', 'The file is not an XML export file.' );
			}
		}

		$dir = self::get_dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		$upload_id  = strtolower( wp_generate_password( 24, false ) );
		$upload_dir = static function ( $uploads ) use ( $dir ) {
			if ( is_array( $uploads ) ) {
				$uploads['path']   = $dir;
				$uploads['subdir'] = '';
			}
			return $uploads;
		};

		add_filter( 'upload_dir', $upload_dir );
		$result = wp_handle_upload(
			$file,
			[
				'test_form'                => false,
				// The type is checked above; WordPress does not list .xml as an upload type.
				'test_type'                => false,
				'unique_filename_callback' => static fn() => $upload_id . '.xml',
			]
		);
		remove_filter( 'upload_dir', $upload_dir );

		if ( ! is_array( $result ) || ! empty( $result['error'] ) || empty( $result['file'] ) ) {
			return new WP_Error( 'gofrm_import_upload', is_array( $result ) && ! empty( $result['error'] ) ? (string) $result['error'] : 'The file could not be uploaded.' );
		}

		if ( wp_normalize_path( (string) $result['file'] ) !== wp_normalize_path( $dir . '/' . $upload_id . '.xml' ) ) {
			wp_delete_file( (string) $result['file'] );
			return new WP_Error( 'gofrm_import_upload', 'The file could not be stored in the import folder.' );
		}

		return $upload_id;
	}

	/**
	 * The protected import folder, created on first use.
	 *
	 * @return string|WP_Error
	 */
	public static function get_dir() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return new WP_Error( 'gofrm_import_dir', 'The uploads folder is not available.' );
		}

		$dir = untrailingslashit( $uploads['basedir'] ) . '/' . self::DIR;
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'gofrm_import_dir', 'The import folder could not be created.' );
		}

		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		return $dir;
	}

	/**
	 * Delete the import folder and everything in it.
	 *
	 * @return void
	 */
	public static function delete_dir() {
		$uploads = wp_upload_dir( null, false );
		if ( empty( $uploads['basedir'] ) ) {
			return;
		}

		$dir = untrailingslashit( $uploads['basedir'] ) . '/' . self::DIR;
		if ( ! is_dir( $dir ) ) {
			return;
		}

		foreach ( (array) glob( $dir . '/{,.}*', GLOB_BRACE ) as $path ) {
			if ( is_file( $path ) ) {
				wp_delete_file( $path );
			}
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}

	/**
	 * The source type.
	 *
	 * @return string
	 */
	public function type() {
		return 'wxr';
	}

	/**
	 * The source fingerprint: the exporting site's address.
	 *
	 * @return string
	 */
	public function key() {
		return 'wxr:' . ( $this->meta['fingerprint'] ?? '' );
	}

	/**
	 * The source label.
	 *
	 * @return string
	 */
	public function label() {
		$site = (string) ( $this->meta['base_site_url'] ?? '' );

		return '' !== $site ? 'Export file from ' . $site : 'Export file';
	}

	/**
	 * The arguments that rebuild this source.
	 *
	 * @return array
	 */
	public function args() {
		return $this->args;
	}

	/**
	 * User IDs in an export file belong to the exporting site.
	 *
	 * @return bool
	 */
	public function trusts_user_ids() {
		return false;
	}

	/**
	 * Parse the export into the spool, unless a current spool exists.
	 *
	 * @return true|WP_Error
	 */
	public function prepare() {
		$meta_file = $this->spool . '.meta.json';
		$mtime     = (int) filemtime( $this->file );

		if ( is_readable( $meta_file ) ) {
			$meta = json_decode( (string) file_get_contents( $meta_file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( is_array( $meta ) && self::SPOOL_VERSION === ( $meta['version'] ?? 0 ) && ( $meta['source_mtime'] ?? 0 ) === $mtime ) {
				$this->meta = $meta;
				return true;
			}
		}

		$meta = $this->spool_file( $this->file, $this->spool );
		if ( is_wp_error( $meta ) ) {
			$this->cleanup( false );
			return $meta;
		}

		$meta['version']      = self::SPOOL_VERSION;
		$meta['source_mtime'] = $mtime;
		file_put_contents( $meta_file, wp_json_encode( $meta ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$this->meta = $meta;

		return true;
	}

	/**
	 * Stream an export file into a spool.
	 *
	 * @param string $file  The export file.
	 * @param string $spool Base path of the spool files.
	 * @return array|WP_Error The spool metadata.
	 */
	public function spool_file( $file, $spool ) {
		$reader = new XMLReader();
		$errors = libxml_use_internal_errors( true );

		// No LIBXML_NOENT or LIBXML_DTDLOAD: entities are never expanded and nothing is fetched.
		if ( ! $reader->open( $file, null, LIBXML_NONET | LIBXML_COMPACT ) ) {
			libxml_use_internal_errors( $errors );
			return new WP_Error( 'gofrm_import_wxr', 'The export file could not be opened.' );
		}

		$lines = fopen( $spool . '.ndjson', 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $lines ) {
			$reader->close();
			libxml_use_internal_errors( $errors );
			return new WP_Error( 'gofrm_import_wxr', 'The import folder is not writable.' );
		}

		$meta         = [
			'base_site_url' => '',
			'forums'        => [],
			'sticky'        => [],
			'counts'        => [],
		];
		$authors      = [];
		$index        = [
			'topic' => [],
			'reply' => [],
		];
		$topic_forums = [];
		$reply_forums = [];
		$is_rss       = false;
		$failure      = null;
		$document     = new DOMDocument();

		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XMLReader's own property names.
		$more = $reader->read();
		while ( $more ) {
			if ( XMLReader::DOC_TYPE === $reader->nodeType ) {
				$failure = new WP_Error( 'gofrm_import_wxr', 'The export file declares a DOCTYPE, which is not allowed.' );
				break;
			}

			if ( XMLReader::ELEMENT !== $reader->nodeType ) {
				$more = $reader->read();
				continue;
			}

			if ( 'rss' === $reader->localName && 0 === $reader->depth ) {
				$is_rss = true;
			} elseif ( 'base_site_url' === $reader->localName ) {
				$meta['base_site_url'] = esc_url_raw( trim( $reader->readString() ) );
			} elseif ( 'author' === $reader->localName && 2 === $reader->depth ) {
				$author = $this->expand( $reader, $document );
				// A SimpleXML element whose children are all namespaced is falsy, so compare with null.
				if ( null !== $author ) {
					$wp_ns                                     = (string) $reader->lookupNamespace( 'wp' );
					$fields                                    = $author->children( $wp_ns );
					$authors[ (string) $fields->author_login ] = [
						'email' => (string) $fields->author_email,
						'name'  => (string) $fields->author_display_name,
					];
				}
				$more = $reader->next();
				continue;
			} elseif ( 'item' === $reader->localName ) {
				$item = $this->expand( $reader, $document );
				if ( null !== $item ) {
					$this->spool_item( $item, $reader, $authors, $lines, $meta, $index, $topic_forums, $reply_forums );
				}
				$more = $reader->next();
				continue;
			}

			$more = $reader->read();
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		foreach ( libxml_get_errors() as $error ) {
			if ( LIBXML_ERR_FATAL === $error->level && ! $failure ) {
				$failure = new WP_Error( 'gofrm_import_wxr', 'The export file is not valid XML: ' . trim( $error->message ) . ' (line ' . $error->line . ').' );
			}
		}
		libxml_clear_errors();
		libxml_use_internal_errors( $errors );
		$reader->close();
		fclose( $lines ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( ! $failure && ! $is_rss ) {
			$failure = new WP_Error( 'gofrm_import_wxr', 'The file is not a WordPress export (WXR) file.' );
		}
		if ( $failure ) {
			return $failure;
		}

		foreach ( $index as $type => $records ) {
			sort( $records, SORT_STRING );
			file_put_contents( $spool . '.' . $type . '.idx', $records ? implode( "\n", $records ) . "\n" : '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		// Per-forum counts for the preview. Replies without forum meta take their topic's forum.
		foreach ( $topic_forums as $forum_id ) {
			if ( isset( $meta['forums'][ $forum_id ] ) ) {
				++$meta['forums'][ $forum_id ]['topics'];
			}
		}
		foreach ( $reply_forums as $forum_id => $count ) {
			if ( isset( $meta['forums'][ $forum_id ] ) ) {
				$meta['forums'][ $forum_id ]['replies'] += $count;
			}
		}

		$summary             = Gravity_Ops_Forum_Importer::summarize_statuses( $meta['counts'] );
		$meta['summary']     = $summary;
		$meta['fingerprint'] = md5( '' !== $meta['base_site_url'] ? untrailingslashit( $meta['base_site_url'] ) : (string) ( $this->args['upload_id'] ?? $this->args['attachment_id'] ?? $file ) );
		$meta['sticky']      = array_values( array_unique( $meta['sticky'] ) );

		return $meta;
	}

	/**
	 * Normalize one export item and append it to the spool.
	 *
	 * @param SimpleXMLElement $item         The item.
	 * @param XMLReader        $reader       The reader, for namespace lookups.
	 * @param array            $authors      Authors by login.
	 * @param resource         $lines        The spool file.
	 * @param array            $meta         Spool metadata, updated.
	 * @param array            $index        Index records by type, updated.
	 * @param array            $topic_forums Topic ID => forum ID, updated.
	 * @param array            $reply_forums Forum ID => reply count, updated.
	 * @return void
	 */
	private function spool_item( $item, $reader, $authors, $lines, &$meta, &$index, &$topic_forums, &$reply_forums ) {
		$wp_ns = (string) $reader->lookupNamespace( 'wp' );
		$wp    = $item->children( $wp_ns );
		$type  = (string) $wp->post_type;
		if ( ! in_array( $type, [ 'forum', 'topic', 'reply' ], true ) ) {
			return;
		}

		$status                             = (string) $wp->status;
		$meta['counts'][ $type ][ $status ] = ( $meta['counts'][ $type ][ $status ] ?? 0 ) + 1;
		if ( ! in_array( $status, Gravity_Ops_Forum_Importer::IMPORTED_STATUSES[ $type ], true ) ) {
			return;
		}

		$post_meta = [];
		foreach ( $wp->postmeta as $row ) {
			$post_meta[ (string) $row->meta_key ] = (string) $row->meta_value;
		}

		$id      = (int) $wp->post_id;
		$login   = (string) $item->children( (string) $reader->lookupNamespace( 'dc' ) )->creator;
		$content = (string) $item->children( (string) $reader->lookupNamespace( 'content' ) )->encoded;
		$date    = $this->gmt_date( (string) $wp->post_date_gmt, (string) $wp->post_date );

		if ( 'forum' === $type ) {
			$meta['forums'][ $id ] = [
				'id'          => $id,
				'title'       => (string) $item->title,
				'slug'        => (string) $wp->post_name,
				'content'     => $content,
				'status'      => $status,
				'parent'      => (int) $wp->post_parent,
				'is_category' => 'category' === ( $post_meta['_bbp_forum_type'] ?? '' ),
				'topics'      => 0,
				'replies'     => 0,
			];
			if ( ! empty( $post_meta['_bbp_sticky_topics'] ) ) {
				$meta['sticky'] = array_merge( $meta['sticky'], Gravity_Ops_Forum_Importer::unserialize_ids( $post_meta['_bbp_sticky_topics'] ) );
			}
			return;
		}

		$author   = [
			'id'    => 0,
			'login' => $login,
			'email' => '' !== (string) ( $post_meta['_bbp_anonymous_email'] ?? '' ) ? $post_meta['_bbp_anonymous_email'] : (string) ( $authors[ $login ]['email'] ?? '' ),
			'name'  => '' !== (string) ( $post_meta['_bbp_anonymous_name'] ?? '' ) ? $post_meta['_bbp_anonymous_name'] : (string) ( $authors[ $login ]['name'] ?? '' ),
		];
		$modified = $this->gmt_date( (string) $wp->post_modified_gmt, (string) $wp->post_modified );

		if ( 'topic' === $type ) {
			$tags = [];
			foreach ( $item->category as $category ) {
				if ( 'topic-tag' === (string) $category['domain'] ) {
					$tags[] = (string) $category;
				}
			}
			$forum_id            = (int) ( $post_meta['_bbp_forum_id'] ?? 0 ) ?: (int) $wp->post_parent;
			$topic_forums[ $id ] = $forum_id;
			$record              = [
				'id'           => $id,
				'forum_src'    => $forum_id,
				'title'        => (string) $item->title,
				'content'      => $content,
				'status'       => $status,
				'author'       => $author,
				'date_gmt'     => $date,
				'modified_gmt' => '' !== $modified ? $modified : $date,
				'closed'       => 'closed' === $status,
				'sticky'       => false,
				'super_sticky' => false,
				'tags'         => $tags,
				'ip'           => (string) ( $post_meta['_bbp_author_ip'] ?? '' ),
			];
		} else {
			$topic_id = (int) ( $post_meta['_bbp_topic_id'] ?? 0 ) ?: (int) $wp->post_parent;
			$forum_id = (int) ( $post_meta['_bbp_forum_id'] ?? 0 ) ?: (int) ( $topic_forums[ $topic_id ] ?? 0 );
			if ( $forum_id ) {
				$reply_forums[ $forum_id ] = ( $reply_forums[ $forum_id ] ?? 0 ) + 1;
			}
			$record = [
				'id'           => $id,
				'topic_src'    => $topic_id,
				'content'      => $content,
				'author'       => $author,
				'date_gmt'     => $date,
				'modified_gmt' => '' !== $modified ? $modified : $date,
				'threaded'     => ! empty( $post_meta['_bbp_reply_to'] ),
				'ip'           => (string) ( $post_meta['_bbp_author_ip'] ?? '' ),
			];
		}

		$offset           = (int) ftell( $lines );
		$index[ $type ][] = sprintf( '%-19.19s%020d%020d', '' !== $date ? $date : '0000-00-00 00:00:00', $id, $offset );
		fwrite( $lines, wp_json_encode( $record ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	}

	/**
	 * Expand the reader's current element into a SimpleXML element.
	 *
	 * @param XMLReader   $reader   The reader.
	 * @param DOMDocument $document A document to own the node.
	 * @return SimpleXMLElement|null
	 */
	private function expand( $reader, $document ) {
		$node = $reader->expand();
		if ( ! $node ) {
			return null;
		}

		try {
			return simplexml_import_dom( $document->importNode( $node, true ) );
		} catch ( DOMException $e ) {
			return null;
		}
	}

	/**
	 * Spool metadata summary.
	 *
	 * @return array
	 */
	public function summary() {
		return $this->meta['summary'] ?? Gravity_Ops_Forum_Importer::summarize_statuses( [] );
	}

	/**
	 * Importable forums keyed by source ID.
	 *
	 * @return array
	 */
	public function forums() {
		$forums = [];
		foreach ( (array) ( $this->meta['forums'] ?? [] ) as $forum ) {
			$forums[ (int) $forum['id'] ] = $forum;
		}

		return $forums;
	}

	/**
	 * Importable topics after a cursor, oldest first.
	 *
	 * @param mixed $cursor Index position of the next item, or null.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function topics( $cursor, $limit ) {
		$sticky = array_fill_keys( (array) ( $this->meta['sticky'] ?? [] ), true );
		$items  = $this->read_items( 'topic', $cursor, $limit );
		foreach ( $items as &$item ) {
			$item['sticky'] = isset( $sticky[ (int) $item['id'] ] );
		}
		unset( $item );

		return $items;
	}

	/**
	 * Importable replies after a cursor, oldest first.
	 *
	 * @param mixed $cursor Index position of the next item, or null.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function replies( $cursor, $limit ) {
		return $this->read_items( 'reply', $cursor, $limit );
	}

	/**
	 * Read items through the sorted index.
	 *
	 * @param string $type   topic or reply.
	 * @param mixed  $cursor Index position of the next item.
	 * @param int    $limit  The most items to return.
	 * @return array
	 */
	private function read_items( $type, $cursor, $limit ) {
		$position = max( 0, (int) $cursor );
		$index    = fopen( $this->spool . '.' . $type . '.idx', 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$lines    = fopen( $this->spool . '.ndjson', 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$items    = [];

		if ( $index && $lines && 0 === fseek( $index, $position * self::RECORD_LENGTH ) ) {
			while ( count( $items ) < $limit ) {
				$record = fgets( $index );
				if ( false === $record || strlen( rtrim( $record, "\n" ) ) !== self::RECORD_LENGTH - 1 ) {
					break;
				}
				++$position;
				fseek( $lines, (int) substr( $record, 39, 20 ) );
				$item = json_decode( (string) fgets( $lines ), true );
				if ( is_array( $item ) ) {
					$item['cursor'] = $position;
					$items[]        = $item;
				}
			}
		}

		if ( $index ) {
			fclose( $index ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		if ( $lines ) {
			fclose( $lines ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}

		return $items;
	}

	/**
	 * Remove the spool, and the uploaded file when asked. A Media Library file is never deleted.
	 *
	 * @param bool $delete_upload Whether to delete an uploaded export file.
	 * @return void
	 */
	public function cleanup( $delete_upload ) {
		foreach ( [ '.ndjson', '.topic.idx', '.reply.idx', '.meta.json' ] as $suffix ) {
			if ( file_exists( $this->spool . $suffix ) ) {
				wp_delete_file( $this->spool . $suffix );
			}
		}

		if ( $delete_upload && ! empty( $this->args['upload_id'] ) && file_exists( $this->file ) ) {
			wp_delete_file( $this->file );
		}
	}

	/**
	 * The GMT date of an item, derived from its local date when the GMT date is empty.
	 *
	 * @param string $gmt   The GMT date.
	 * @param string $local The local date.
	 * @return string
	 */
	private function gmt_date( $gmt, $local ) {
		if ( '' !== $gmt && ! str_starts_with( $gmt, '0000-00-00' ) ) {
			return $gmt;
		}

		return '' !== $local && ! str_starts_with( $local, '0000-00-00' ) ? get_gmt_from_date( $local ) : '';
	}
}
