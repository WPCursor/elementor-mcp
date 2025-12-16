<?php
/**
 * Elementor Document Tool (Consolidated)
 *
 * Unified tool for all Elementor document operations.
 * Replaces: get_document, get_elementor_data, save_document, update_elementor_data
 *
 * @package ElementorMCP
 * @since 1.1.0
 */

namespace ElementorMCP\Tools\Documents;

use ElementorMCP\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor Document Tool
 *
 * @since 1.1.0
 */
class Elementor_Document extends Base_Tool {

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'elementor_document';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified document operations: get (full document), get_raw (raw _elementor_data), save (elements + settings), update_raw (direct meta update). Actions: get (requires post_id), get_raw (requires post_id), save (requires post_id, elements), update_raw (requires post_id, data).';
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
				'action'   => array(
					'type'        => 'string',
					'enum'        => array( 'get', 'get_raw', 'save', 'update_raw' ),
					'description' => 'Document operation to perform',
				),
				'post_id'  => array(
					'type'        => 'integer',
					'description' => 'WordPress post ID',
					'minimum'     => 1,
				),
				'elements' => array(
					'type'        => 'array',
					'description' => 'Elements array for save action',
					'items'       => array( 'type' => 'object' ),
				),
				'settings' => array(
					'type'        => 'object',
					'description' => 'Document settings for save action',
				),
				'data'     => array(
					'type'        => 'array',
					'description' => 'Raw elements data for update_raw action',
					'items'       => array( 'type' => 'object' ),
				),
			),
			'required'   => array( 'action', 'post_id' ),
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
		$post_id = absint( $args['post_id'] );
		$action  = $args['action'];

		// Check if post exists
		$post = get_post( $post_id );
		if ( ! $post ) {
			return $this->format_error( sprintf( 'Post with ID %d does not exist', $post_id ), 'post_not_found' );
		}

		// Check user permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return $this->format_error( 'You do not have permission to access this document', 'permission_denied' );
		}

		switch ( $action ) {
			case 'get':
				return $this->handle_get( $args, $post_id, $post );
			case 'get_raw':
				return $this->handle_get_raw( $args, $post_id, $post );
			case 'save':
				return $this->handle_save( $args, $post_id, $post );
			case 'update_raw':
				return $this->handle_update_raw( $args, $post_id, $post );
			default:
				return $this->format_error( "Unknown action: {$action}", 'invalid_action' );
		}
	}

	/**
	 * Handle get action - retrieve full document
	 *
	 * @param array    $args    Arguments.
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return array
	 */
	private function handle_get( $args, $post_id, $post ) {
		if ( ! $this->verify_elementor_active() ) {
			return $this->format_error( 'Elementor is not active', 'elementor_not_active' );
		}

		try {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );

			if ( ! $document ) {
				return $this->format_error( sprintf( 'Could not retrieve document for post ID %d', $post_id ), 'document_not_found' );
			}

			$elements_data = $document->get_elements_data();
			$settings      = $document->get_settings();

			$post_data = array(
				'ID'            => $post->ID,
				'post_title'    => $post->post_title,
				'post_status'   => $post->post_status,
				'post_type'     => $post->post_type,
				'post_modified' => $post->post_modified,
				'post_author'   => $post->post_author,
			);

			$metadata = array(
				'template_type'           => $document->get_template_type(),
				'edit_mode'               => get_post_meta( $post_id, '_elementor_edit_mode', true ),
				'version'                 => get_post_meta( $post_id, '_elementor_version', true ),
				'css_status'              => get_post_meta( $post_id, '_elementor_css', true ),
				'is_built_with_elementor' => $document->is_built_with_elementor(),
			);

			$autosave      = $document->get_autosave();
			$autosave_info = null;
			if ( $autosave ) {
				$autosave_post = $autosave->get_post();
				$autosave_info = array(
					'id'            => $autosave_post->ID,
					'post_modified' => $autosave_post->post_modified,
					'post_author'   => $autosave_post->post_author,
				);
			}

			return $this->format_success(
				array(
					'post_id'       => $post_id,
					'post'          => $post_data,
					'elements'      => $elements_data,
					'settings'      => $settings,
					'metadata'      => $metadata,
					'document_type' => $document->get_name(),
					'autosave'      => $autosave_info,
					'edit_url'      => $document->get_edit_url(),
					'preview_url'   => $document->get_preview_url(),
				),
				'Document retrieved successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Error retrieving document: ' . $e->getMessage(), 'retrieval_error' );
		}
	}

	/**
	 * Handle get_raw action - retrieve raw _elementor_data
	 *
	 * @param array    $args    Arguments.
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return array
	 */
	private function handle_get_raw( $args, $post_id, $post ) {
		$elementor_data           = get_post_meta( $post_id, '_elementor_data', true );
		$has_elementor_data       = ! empty( $elementor_data );
		$is_built_with_elementor  = get_post_meta( $post_id, '_elementor_edit_mode', true ) === 'builder';

		$decoded_data = null;
		if ( $has_elementor_data && is_string( $elementor_data ) ) {
			$decoded_data = json_decode( $elementor_data, true );
			if ( json_last_error() !== JSON_ERROR_NONE ) {
				return $this->format_error( sprintf( 'Invalid JSON data: %s', json_last_error_msg() ), 'invalid_json' );
			}
		}

		return $this->format_success(
			array(
				'post_id'                 => $post_id,
				'has_elementor_data'      => $has_elementor_data,
				'is_built_with_elementor' => $is_built_with_elementor,
				'raw_data'                => $elementor_data,
				'decoded_data'            => $decoded_data,
				'elements_count'          => is_array( $decoded_data ) ? count( $decoded_data ) : 0,
			),
			'Elementor data retrieved successfully'
		);
	}

	/**
	 * Handle save action - save document with elements and settings
	 *
	 * @param array    $args    Arguments.
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return array
	 */
	private function handle_save( $args, $post_id, $post ) {
		if ( ! $this->verify_elementor_active() ) {
			return $this->format_error( 'Elementor is not active', 'elementor_not_active' );
		}

		if ( empty( $args['elements'] ) ) {
			return $this->format_error( 'elements is required for save action', 'missing_elements' );
		}

		$elements = $args['elements'];
		$settings = isset( $args['settings'] ) ? $args['settings'] : array();

		$validation = $this->validate_elements_structure( $elements );
		if ( is_wp_error( $validation ) ) {
			return $this->format_error( $validation->get_error_message(), 'invalid_elements', $validation->get_error_data() );
		}

		try {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );

			if ( ! $document ) {
				return $this->format_error( sprintf( 'Could not retrieve document for post ID %d', $post_id ), 'document_not_found' );
			}

			if ( ! $document->is_editable_by_current_user() ) {
				return $this->format_error( 'You do not have permission to edit this document', 'permission_denied' );
			}

			$data = array( 'elements' => $elements );

			if ( ! empty( $settings ) ) {
				$data['settings'] = $settings;
			}

			$saved = $document->save( $data );

			if ( ! $saved ) {
				return $this->format_error( 'Failed to save document', 'save_failed' );
			}

			$autosave      = $document->get_autosave();
			$autosave_info = null;
			if ( $autosave ) {
				$autosave_post = $autosave->get_post();
				$autosave_info = array(
					'id'            => $autosave_post->ID,
					'post_modified' => $autosave_post->post_modified,
				);
			}

			$post = get_post( $post_id );

			return $this->format_success(
				array(
					'post_id'        => $post_id,
					'status'         => $post->post_status,
					'post_modified'  => $post->post_modified,
					'autosave'       => $autosave_info,
					'elements_count' => count( $elements ),
				),
				'Document saved successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Error saving document: ' . $e->getMessage(), 'save_error' );
		}
	}

	/**
	 * Handle update_raw action - direct meta update
	 *
	 * @param array    $args    Arguments.
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return array
	 */
	private function handle_update_raw( $args, $post_id, $post ) {
		if ( empty( $args['data'] ) ) {
			return $this->format_error( 'data is required for update_raw action', 'missing_data' );
		}

		$data = $args['data'];

		$edit_mode = get_post_meta( $post_id, '_elementor_edit_mode', true );
		if ( 'builder' !== $edit_mode ) {
			return $this->format_error(
				'This post does not have Elementor enabled',
				'elementor_not_enabled',
				array( 'hint' => 'Use create_elementor_page tool first' )
			);
		}

		$validation = $this->validate_elements_structure( $data );
		if ( is_wp_error( $validation ) ) {
			return $this->format_error( $validation->get_error_message(), 'invalid_data', $validation->get_error_data() );
		}

		$json_data = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( false === $json_data ) {
			return $this->format_error( 'Failed to encode data as JSON', 'json_encode_failed' );
		}

		$updated = update_post_meta( $post_id, '_elementor_data', wp_slash( $json_data ) );

		if ( false === $updated ) {
			return $this->format_error( 'Failed to update _elementor_data meta', 'update_failed' );
		}

		// Clear caches
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$post_css = \Elementor\Core\Files\CSS\Post::create( $post_id );
			$post_css->delete();

			if ( did_action( 'elementor/loaded' ) ) {
				$document = \Elementor\Plugin::$instance->documents->get( $post_id );
				if ( $document ) {
					$document->delete_meta( '_elementor_element_cache' );
				}
			}
		}

		return $this->format_success(
			array(
				'post_id'        => $post_id,
				'updated'        => true,
				'data_length'    => strlen( $json_data ),
				'elements_count' => count( $data ),
			),
			'Elementor data updated successfully'
		);
	}

	/**
	 * Validate elements structure
	 *
	 * @param array  $elements Elements to validate.
	 * @param string $path     Path for error reporting.
	 * @return true|\WP_Error
	 */
	private function validate_elements_structure( $elements, $path = '' ) {
		if ( ! is_array( $elements ) ) {
			return new \WP_Error( 'invalid_elements', 'Elements must be an array' );
		}

		foreach ( $elements as $index => $element ) {
			$current_path = $path ? "{$path}[{$index}]" : "index {$index}";

			if ( ! is_array( $element ) ) {
				return new \WP_Error( 'invalid_element', sprintf( 'Element at %s is not an array', $current_path ) );
			}

			if ( ! isset( $element['elType'] ) ) {
				return new \WP_Error( 'missing_eltype', sprintf( 'Element at %s is missing elType property', $current_path ) );
			}

			if ( 'widget' === $element['elType'] && ! isset( $element['widgetType'] ) ) {
				return new \WP_Error( 'missing_widget_type', sprintf( 'Widget element at %s is missing widgetType property', $current_path ) );
			}

			if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$nested_validation = $this->validate_elements_structure( $element['elements'], $current_path );
				if ( is_wp_error( $nested_validation ) ) {
					return $nested_validation;
				}
			}
		}

		return true;
	}
}
