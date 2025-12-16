<?php
/**
 * Pexels Media Tool (Consolidated)
 *
 * Unified tool for all Pexels media operations.
 * Replaces: pexels_search_photos, pexels_search_videos, pexels_get_curated_photos,
 *           pexels_get_popular_videos, pexels_get_photo, pexels_import_photo
 *
 * @package ElementorMCP
 * @since 1.1.0
 */

namespace ElementorMCP\Tools\Pexels;

use ElementorMCP\Tools\Base_Tool;
use ElementorMCP\Integrations\Pexels_Client;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pexels Media Tool
 *
 * @since 1.1.0
 */
class Pexels_Media extends Base_Tool {

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'pexels_media';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified Pexels media operations: search photos/videos, get curated/popular content, retrieve photo details, and import to WordPress media library.';
	}

	/**
	 * Get input schema
	 *
	 * @since 1.1.0
	 * @return array
	 */
	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'action'      => array(
					'type'        => 'string',
					'enum'        => array( 'search_photos', 'search_videos', 'curated_photos', 'popular_videos', 'get_photo', 'import' ),
					'description' => 'Action to perform: search_photos (requires query), search_videos (requires query), curated_photos, popular_videos, get_photo (requires photo_id), import (requires photo_id)',
				),
				'query'       => array(
					'type'        => 'string',
					'description' => 'Search query for search_photos/search_videos actions',
					'minLength'   => 1,
				),
				'photo_id'    => array(
					'type'        => 'integer',
					'description' => 'Pexels photo ID for get_photo/import actions',
					'minimum'     => 1,
				),
				'per_page'    => array(
					'type'        => 'integer',
					'description' => 'Number of results per page (1-80)',
					'minimum'     => 1,
					'maximum'     => 80,
					'default'     => 15,
				),
				'page'        => array(
					'type'        => 'integer',
					'description' => 'Page number for pagination',
					'minimum'     => 1,
					'default'     => 1,
				),
				'orientation' => array(
					'type'        => 'string',
					'description' => 'Filter by orientation (for search actions)',
					'enum'        => array( 'landscape', 'portrait', 'square' ),
				),
				'size'        => array(
					'type'        => 'string',
					'description' => 'Filter by size (for search) or download size (for import)',
					'enum'        => array( 'large', 'medium', 'small', 'original', 'large2x', 'portrait', 'landscape', 'tiny' ),
				),
				'color'       => array(
					'type'        => 'string',
					'description' => 'Filter photos by color (red, orange, yellow, green, turquoise, blue, violet, pink, brown, black, gray, white)',
				),
				'locale'      => array(
					'type'        => 'string',
					'description' => 'Locale for the search (e.g., "en-US", "pt-BR")',
					'default'     => 'en-US',
				),
				'min_width'   => array(
					'type'        => 'integer',
					'description' => 'Minimum video width in pixels (for popular_videos)',
					'minimum'     => 1,
				),
				'min_height'  => array(
					'type'        => 'integer',
					'description' => 'Minimum video height in pixels (for popular_videos)',
					'minimum'     => 1,
				),
				'min_duration' => array(
					'type'        => 'integer',
					'description' => 'Minimum video duration in seconds (for popular_videos)',
					'minimum'     => 1,
				),
				'max_duration' => array(
					'type'        => 'integer',
					'description' => 'Maximum video duration in seconds (for popular_videos)',
					'minimum'     => 1,
				),
				'post_id'     => array(
					'type'        => 'integer',
					'description' => 'WordPress post ID to attach imported image to (for import action)',
					'minimum'     => 1,
				),
			),
			'required'   => array( 'action' ),
		);
	}

	/**
	 * Execute tool
	 *
	 * @since 1.1.0
	 * @param array $args Tool arguments.
	 * @return array
	 */
	public function execute( $args ) {
		$action = $args['action'];

		switch ( $action ) {
			case 'search_photos':
				return $this->handle_search_photos( $args );
			case 'search_videos':
				return $this->handle_search_videos( $args );
			case 'curated_photos':
				return $this->handle_curated_photos( $args );
			case 'popular_videos':
				return $this->handle_popular_videos( $args );
			case 'get_photo':
				return $this->handle_get_photo( $args );
			case 'import':
				return $this->handle_import( $args );
			default:
				return $this->format_error( "Unknown action: {$action}", 'invalid_action' );
		}
	}

	/**
	 * Handle search_photos action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_search_photos( $args ) {
		if ( empty( $args['query'] ) ) {
			return $this->format_error( 'Query is required for search_photos action', 'missing_query' );
		}

		$client = new Pexels_Client();
		$query = $args['query'];

		$params = $this->extract_params( $args, array( 'per_page', 'page', 'orientation', 'size', 'color', 'locale' ) );

		$result = $client->search_photos( $query, $params );

		if ( is_wp_error( $result ) ) {
			return $this->format_error(
				$result->get_error_message(),
				$result->get_error_code(),
				$result->get_error_data()
			);
		}

		$formatted_photos = $this->format_photos( $result );

		return $this->format_success(
			array(
				'total_results' => isset( $result['total_results'] ) ? $result['total_results'] : 0,
				'page'          => isset( $result['page'] ) ? $result['page'] : 1,
				'per_page'      => isset( $result['per_page'] ) ? $result['per_page'] : 15,
				'photos'        => $formatted_photos,
			),
			sprintf( 'Found %d photos for query: %s', count( $formatted_photos ), $query )
		);
	}

	/**
	 * Handle search_videos action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_search_videos( $args ) {
		if ( empty( $args['query'] ) ) {
			return $this->format_error( 'Query is required for search_videos action', 'missing_query' );
		}

		$client = new Pexels_Client();
		$query = $args['query'];

		$params = $this->extract_params( $args, array( 'per_page', 'page', 'orientation', 'size' ) );

		$result = $client->search_videos( $query, $params );

		if ( is_wp_error( $result ) ) {
			return $this->format_error(
				$result->get_error_message(),
				$result->get_error_code(),
				$result->get_error_data()
			);
		}

		$formatted_videos = $this->format_videos( $result );

		return $this->format_success(
			array(
				'total_results' => isset( $result['total_results'] ) ? $result['total_results'] : 0,
				'page'          => isset( $result['page'] ) ? $result['page'] : 1,
				'per_page'      => isset( $result['per_page'] ) ? $result['per_page'] : 15,
				'videos'        => $formatted_videos,
			),
			sprintf( 'Found %d videos for query: %s', count( $formatted_videos ), $query )
		);
	}

	/**
	 * Handle curated_photos action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_curated_photos( $args ) {
		$client = new Pexels_Client();

		$params = $this->extract_params( $args, array( 'per_page', 'page' ) );

		$result = $client->get_curated_photos( $params );

		if ( is_wp_error( $result ) ) {
			return $this->format_error(
				$result->get_error_message(),
				$result->get_error_code(),
				$result->get_error_data()
			);
		}

		$formatted_photos = $this->format_photos( $result );

		return $this->format_success(
			array(
				'page'     => isset( $result['page'] ) ? $result['page'] : 1,
				'per_page' => isset( $result['per_page'] ) ? $result['per_page'] : 15,
				'photos'   => $formatted_photos,
			),
			sprintf( 'Retrieved %d curated photos', count( $formatted_photos ) )
		);
	}

	/**
	 * Handle popular_videos action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_popular_videos( $args ) {
		$client = new Pexels_Client();

		$params = $this->extract_params( $args, array( 'per_page', 'page', 'min_width', 'min_height', 'min_duration', 'max_duration' ) );

		$result = $client->get_popular_videos( $params );

		if ( is_wp_error( $result ) ) {
			return $this->format_error(
				$result->get_error_message(),
				$result->get_error_code(),
				$result->get_error_data()
			);
		}

		$formatted_videos = $this->format_videos( $result );

		return $this->format_success(
			array(
				'page'     => isset( $result['page'] ) ? $result['page'] : 1,
				'per_page' => isset( $result['per_page'] ) ? $result['per_page'] : 15,
				'videos'   => $formatted_videos,
			),
			sprintf( 'Retrieved %d popular videos', count( $formatted_videos ) )
		);
	}

	/**
	 * Handle get_photo action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_get_photo( $args ) {
		if ( empty( $args['photo_id'] ) ) {
			return $this->format_error( 'photo_id is required for get_photo action', 'missing_photo_id' );
		}

		$client = new Pexels_Client();

		$result = $client->get_photo( $args['photo_id'] );

		if ( is_wp_error( $result ) ) {
			return $this->format_error(
				$result->get_error_message(),
				$result->get_error_code(),
				$result->get_error_data()
			);
		}

		$formatted_photo = array(
			'id'               => $result['id'],
			'width'            => $result['width'],
			'height'           => $result['height'],
			'photographer'     => $result['photographer'],
			'photographer_url' => isset( $result['photographer_url'] ) ? $result['photographer_url'] : '',
			'photographer_id'  => isset( $result['photographer_id'] ) ? $result['photographer_id'] : null,
			'alt'              => isset( $result['alt'] ) ? $result['alt'] : '',
			'url'              => $result['url'],
			'sizes'            => array(
				'original'  => $result['src']['original'],
				'large2x'   => $result['src']['large2x'],
				'large'     => $result['src']['large'],
				'medium'    => $result['src']['medium'],
				'small'     => $result['src']['small'],
				'portrait'  => $result['src']['portrait'],
				'landscape' => $result['src']['landscape'],
				'tiny'      => $result['src']['tiny'],
			),
			'avg_color'        => isset( $result['avg_color'] ) ? $result['avg_color'] : '',
			'liked'            => isset( $result['liked'] ) ? $result['liked'] : false,
		);

		return $this->format_success(
			$formatted_photo,
			sprintf( 'Retrieved photo #%d by %s', $result['id'], $result['photographer'] )
		);
	}

	/**
	 * Handle import action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_import( $args ) {
		if ( empty( $args['photo_id'] ) ) {
			return $this->format_error( 'photo_id is required for import action', 'missing_photo_id' );
		}

		// Check permissions
		if ( ! $this->check_permissions( 'upload_files' ) ) {
			return $this->format_error( 'Permission denied. User must have upload_files capability.', 'permission_denied' );
		}

		// Load required WordPress functions
		if ( ! function_exists( 'media_handle_sideload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$client = new Pexels_Client();
		$photo_id = $args['photo_id'];
		$size = isset( $args['size'] ) ? $args['size'] : 'large';
		$post_id = isset( $args['post_id'] ) ? $args['post_id'] : 0;

		// First, get the photo details
		$photo = $client->get_photo( $photo_id );

		if ( is_wp_error( $photo ) ) {
			return $this->format_error(
				$photo->get_error_message(),
				$photo->get_error_code(),
				$photo->get_error_data()
			);
		}

		// Import to media library
		$attachment_id = $client->import_photo_to_media_library( $photo, $post_id, $size );

		if ( is_wp_error( $attachment_id ) ) {
			return $this->format_error(
				$attachment_id->get_error_message(),
				$attachment_id->get_error_code(),
				$attachment_id->get_error_data()
			);
		}

		// Get attachment details
		$attachment = get_post( $attachment_id );
		$attachment_url = wp_get_attachment_url( $attachment_id );
		$metadata = wp_get_attachment_metadata( $attachment_id );

		return $this->format_success(
			array(
				'attachment_id' => $attachment_id,
				'url'           => $attachment_url,
				'title'         => $attachment->post_title,
				'alt'           => get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
				'width'         => isset( $metadata['width'] ) ? $metadata['width'] : null,
				'height'        => isset( $metadata['height'] ) ? $metadata['height'] : null,
				'file'          => isset( $metadata['file'] ) ? $metadata['file'] : '',
				'pexels_id'     => get_post_meta( $attachment_id, '_pexels_photo_id', true ),
				'photographer'  => get_post_meta( $attachment_id, '_pexels_photographer', true ),
				'pexels_url'    => get_post_meta( $attachment_id, '_pexels_url', true ),
			),
			sprintf( 'Successfully imported photo #%d to media library (attachment ID: %d)', $photo_id, $attachment_id )
		);
	}

	/**
	 * Extract parameters from args
	 *
	 * @param array $args   All arguments.
	 * @param array $keys   Keys to extract.
	 * @return array
	 */
	private function extract_params( $args, $keys ) {
		$params = array();
		foreach ( $keys as $key ) {
			if ( isset( $args[ $key ] ) ) {
				$params[ $key ] = $args[ $key ];
			}
		}
		return $params;
	}

	/**
	 * Format photos array
	 *
	 * @param array $result API result.
	 * @return array
	 */
	private function format_photos( $result ) {
		$formatted_photos = array();
		if ( isset( $result['photos'] ) && is_array( $result['photos'] ) ) {
			foreach ( $result['photos'] as $photo ) {
				$formatted_photos[] = array(
					'id'           => $photo['id'],
					'width'        => $photo['width'],
					'height'       => $photo['height'],
					'photographer' => $photo['photographer'],
					'alt'          => isset( $photo['alt'] ) ? $photo['alt'] : '',
					'url'          => $photo['url'],
					'sizes'        => array(
						'original'  => $photo['src']['original'],
						'large2x'   => $photo['src']['large2x'],
						'large'     => $photo['src']['large'],
						'medium'    => $photo['src']['medium'],
						'small'     => $photo['src']['small'],
						'portrait'  => $photo['src']['portrait'],
						'landscape' => $photo['src']['landscape'],
						'tiny'      => $photo['src']['tiny'],
					),
					'avg_color'    => isset( $photo['avg_color'] ) ? $photo['avg_color'] : '',
				);
			}
		}
		return $formatted_photos;
	}

	/**
	 * Format videos array
	 *
	 * @param array $result API result.
	 * @return array
	 */
	private function format_videos( $result ) {
		$formatted_videos = array();
		if ( isset( $result['videos'] ) && is_array( $result['videos'] ) ) {
			foreach ( $result['videos'] as $video ) {
				$video_files = array();
				if ( isset( $video['video_files'] ) && is_array( $video['video_files'] ) ) {
					foreach ( $video['video_files'] as $file ) {
						$video_files[] = array(
							'id'        => $file['id'],
							'quality'   => $file['quality'],
							'file_type' => $file['file_type'],
							'width'     => isset( $file['width'] ) ? $file['width'] : null,
							'height'    => isset( $file['height'] ) ? $file['height'] : null,
							'link'      => $file['link'],
						);
					}
				}

				$formatted_videos[] = array(
					'id'             => $video['id'],
					'width'          => $video['width'],
					'height'         => $video['height'],
					'duration'       => $video['duration'],
					'user'           => array(
						'name' => $video['user']['name'],
						'url'  => $video['user']['url'],
					),
					'url'            => $video['url'],
					'image'          => $video['image'],
					'video_files'    => $video_files,
					'video_pictures' => isset( $video['video_pictures'] ) ? $video['video_pictures'] : array(),
				);
			}
		}
		return $formatted_videos;
	}
}
