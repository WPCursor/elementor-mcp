<?php
/**
 * Elementor Element Tool (Consolidated)
 *
 * Unified tool for all Elementor element CRUD operations.
 * Replaces: elementor_add_element, elementor_update_element, elementor_delete_element,
 *           elementor_move_element, elementor_duplicate_element, elementor_replace_element
 *
 * @package ElementorMCP
 * @since 1.1.0
 */

namespace ElementorMCP\Tools\Elementor;

use ElementorMCP\Tools\Base_Tool;
use ElementorMCP\Tools\Traits\Element_Operations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor Element Tool
 *
 * @since 1.1.0
 */
class Elementor_Element extends Base_Tool {

	use Element_Operations;

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'elementor_element';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified element operations: add, update, delete, move, duplicate, replace. Actions: add (requires element), update (requires element_id, settings), delete (requires element_id), move (requires element_id), duplicate (requires element_id), replace (requires element_id, element).';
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
				'action'           => array(
					'type'        => 'string',
					'enum'        => array( 'add', 'update', 'delete', 'move', 'duplicate', 'replace' ),
					'description' => 'Action to perform on element',
				),
				'post_id'          => array(
					'type'        => 'integer',
					'description' => 'The post ID containing the element',
					'minimum'     => 1,
				),
				'element_id'       => array(
					'type'        => 'string',
					'description' => 'Element ID (for update, delete, move, duplicate, replace)',
					'minLength'   => 1,
				),
				'element'          => array(
					'type'        => 'object',
					'description' => 'Element data (for add, replace). Must have elType, optionally widgetType, settings, elements',
					'properties'  => array(
						'id'         => array( 'type' => 'string' ),
						'elType'     => array(
							'type' => 'string',
							'enum' => array( 'section', 'column', 'container', 'widget' ),
						),
						'widgetType' => array( 'type' => 'string' ),
						'settings'   => array( 'type' => 'object' ),
						'elements'   => array( 'type' => 'array' ),
					),
				),
				'parent_id'        => array(
					'type'        => 'string',
					'description' => 'Parent element ID (for add, move). Empty/null for root level.',
				),
				'position'         => array(
					'type'        => 'integer',
					'description' => 'Position index within parent (for add, move). -1 to append.',
					'default'     => -1,
				),
				'settings'         => array(
					'type'        => 'object',
					'description' => 'Settings to update (for update action)',
				),
				'replace_settings' => array(
					'type'        => 'boolean',
					'description' => 'Replace all settings instead of merging (for update)',
					'default'     => false,
				),
				'insert_after'     => array(
					'type'        => 'boolean',
					'description' => 'Insert duplicate after original (for duplicate)',
					'default'     => true,
				),
				'preserve_id'      => array(
					'type'        => 'boolean',
					'description' => 'Keep original element ID on replacement (for replace)',
					'default'     => false,
				),
				'merge_settings'   => array(
					'type'        => 'boolean',
					'description' => 'Merge original settings with new (for replace)',
					'default'     => false,
				),
				'preserve_children' => array(
					'type'        => 'boolean',
					'description' => 'Keep children from original element (for replace)',
					'default'     => false,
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
		// Validate Elementor is active
		if ( ! $this->verify_elementor_active() ) {
			return $this->format_error( 'Elementor is not active', 'elementor_not_active' );
		}

		$post_id = absint( $args['post_id'] );

		// Validate post
		if ( ! $this->is_valid_elementor_post( $post_id ) ) {
			return $this->format_error( 'Invalid post or not built with Elementor', 'invalid_post' );
		}

		// Check permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return $this->format_error( 'You do not have permission to edit this post', 'permission_denied' );
		}

		$action = $args['action'];

		switch ( $action ) {
			case 'add':
				return $this->handle_add( $args, $post_id );
			case 'update':
				return $this->handle_update( $args, $post_id );
			case 'delete':
				return $this->handle_delete( $args, $post_id );
			case 'move':
				return $this->handle_move( $args, $post_id );
			case 'duplicate':
				return $this->handle_duplicate( $args, $post_id );
			case 'replace':
				return $this->handle_replace( $args, $post_id );
			default:
				return $this->format_error( "Unknown action: {$action}", 'invalid_action' );
		}
	}

	/**
	 * Handle add action
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_add( $args, $post_id ) {
		if ( empty( $args['element'] ) ) {
			return $this->format_error( 'Element is required for add action', 'missing_element' );
		}

		$element   = $args['element'];
		$parent_id = isset( $args['parent_id'] ) ? sanitize_text_field( $args['parent_id'] ) : null;
		$position  = isset( $args['position'] ) ? intval( $args['position'] ) : -1;

		if ( empty( $element['elType'] ) ) {
			return $this->format_error( 'Element must have an elType', 'invalid_element' );
		}

		if ( $element['elType'] === 'widget' && empty( $element['widgetType'] ) ) {
			return $this->format_error( 'Widget elements must have a widgetType', 'invalid_widget' );
		}

		$element = $this->normalize_element( $element );

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) ) {
				$elements = array();
			}

			$parent_element = null;
			if ( ! empty( $parent_id ) ) {
				$parent_element = $this->find_element_recursive( $elements, $parent_id );
				if ( ! $parent_element ) {
					return $this->format_error( sprintf( 'Parent element "%s" not found', $parent_id ), 'parent_not_found' );
				}
			}

			$validation_error = null;
			if ( ! $this->validate_parent_child_relationship( $parent_element, $element, $validation_error ) ) {
				return $this->format_error( $validation_error['message'], $validation_error['code'] );
			}

			$inserted = $this->insert_element_at_parent( $elements, $parent_id, $element, $position );

			if ( ! $inserted ) {
				return $this->format_error( 'Failed to insert element', 'insert_failed' );
			}

			$save_result = $this->save_document_and_invalidate( $document, $elements, $post_id );

			if ( is_wp_error( $save_result ) ) {
				return $this->format_error( 'Failed to save: ' . $save_result->get_error_message(), 'save_failed' );
			}

			$path = $this->get_element_path( $elements, $element['id'] );

			return $this->format_success(
				array(
					'element_id' => $element['id'],
					'parent_id'  => $parent_id,
					'path'       => $path,
					'element'    => $element,
				),
				sprintf( 'Added %s%s', $element['elType'], isset( $element['widgetType'] ) ? ' (' . $element['widgetType'] . ')' : '' )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to add element: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle update action
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_update( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for update action', 'missing_element_id' );
		}

		if ( empty( $args['settings'] ) || ! is_array( $args['settings'] ) ) {
			return $this->format_error( 'settings is required for update action', 'missing_settings' );
		}

		$element_id       = sanitize_text_field( $args['element_id'] );
		$new_settings     = $args['settings'];
		$replace_settings = isset( $args['replace_settings'] ) ? (bool) $args['replace_settings'] : false;

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! $elements ) {
				return $this->format_error( 'No elements found', 'no_elements' );
			}

			$updated = $this->update_element_recursive( $elements, $element_id, $new_settings, $replace_settings );

			if ( ! $updated ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$result = $document->save( array(
				'elements' => $elements,
				'settings' => $document->get_settings(),
			) );

			if ( is_wp_error( $result ) ) {
				return $this->format_error( 'Failed to save: ' . $result->get_error_message(), 'save_failed' );
			}

			$this->invalidate_caches( $post_id, $element_id );
			\Elementor\Plugin::$instance->files_manager->clear_cache();

			$updated_element = $this->find_element_recursive( $elements, $element_id );

			return $this->format_success(
				array(
					'element_id' => $element_id,
					'element'    => $updated_element,
				),
				'Element updated successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to update: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle delete action
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_delete( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for delete action', 'missing_element_id' );
		}

		$element_id = sanitize_text_field( $args['element_id'] );

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_error( 'No elements found', 'no_elements' );
			}

			$path              = array();
			$element_to_delete = $this->find_element_recursive( $elements, $element_id, $path );

			if ( ! $element_to_delete ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$children_count = 0;
			if ( ! empty( $element_to_delete['elements'] ) ) {
				$children_count = $this->count_elements_recursive( $element_to_delete['elements'] );
			}

			$parent_info = $this->find_parent_and_index( $elements, $element_id );
			$parent_id   = $parent_info && $parent_info['parent'] ? $parent_info['parent']['id'] : null;

			$removed = $this->remove_element_recursive( $elements, $element_id );

			if ( ! $removed ) {
				return $this->format_error( 'Failed to remove element', 'delete_failed' );
			}

			$save_result = $this->save_document_and_invalidate( $document, $elements, $post_id );

			if ( is_wp_error( $save_result ) ) {
				return $this->format_error( 'Failed to save: ' . $save_result->get_error_message(), 'save_failed' );
			}

			return $this->format_success(
				array(
					'deleted_element_id' => $element_id,
					'deleted_element'    => array(
						'id'         => $removed['id'],
						'elType'     => $removed['elType'],
						'widgetType' => $removed['widgetType'] ?? null,
					),
					'children_deleted'   => $children_count,
					'parent_id'          => $parent_id,
				),
				sprintf( 'Deleted %s%s', $removed['elType'], $children_count > 0 ? ' and ' . $children_count . ' children' : '' )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to delete: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle move action
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_move( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for move action', 'missing_element_id' );
		}

		$element_id    = sanitize_text_field( $args['element_id'] );
		$new_parent_id = isset( $args['parent_id'] ) ? sanitize_text_field( $args['parent_id'] ) : null;
		$new_position  = isset( $args['position'] ) ? intval( $args['position'] ) : -1;

		if ( $new_parent_id === '' ) {
			$new_parent_id = null;
		}

		if ( $element_id === $new_parent_id ) {
			return $this->format_error( 'Cannot move element to itself', 'circular_reference' );
		}

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_error( 'No elements found', 'no_elements' );
			}

			$element = $this->find_element_recursive( $elements, $element_id );
			if ( ! $element ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			if ( ! empty( $new_parent_id ) && $this->is_descendant_of( $elements, $element_id, $new_parent_id ) ) {
				return $this->format_error( 'Cannot move to own descendant', 'circular_reference' );
			}

			$current_parent_info = $this->find_parent_and_index( $elements, $element_id );
			$current_parent_id   = $current_parent_info['parent'] ? $current_parent_info['parent']['id'] : null;
			$current_index       = $current_parent_info['index'];

			$new_parent_element = null;
			if ( ! empty( $new_parent_id ) ) {
				$new_parent_element = $this->find_element_recursive( $elements, $new_parent_id );
				if ( ! $new_parent_element ) {
					return $this->format_error( sprintf( 'Target parent "%s" not found', $new_parent_id ), 'parent_not_found' );
				}
			}

			$validation_error = null;
			if ( ! $this->validate_parent_child_relationship( $new_parent_element, $element, $validation_error ) ) {
				return $this->format_error( $validation_error['message'], $validation_error['code'] );
			}

			$same_parent = ( $current_parent_id === $new_parent_id ) || ( $current_parent_info['is_root'] && empty( $new_parent_id ) );

			$removed = $this->remove_element_recursive( $elements, $element_id );
			if ( ! $removed ) {
				return $this->format_error( 'Failed to remove from current location', 'remove_failed' );
			}

			if ( $same_parent && $new_position > $current_index && $new_position > 0 ) {
				$new_position--;
			}

			$inserted = $this->insert_element_at_parent( $elements, $new_parent_id, $removed, $new_position );
			if ( ! $inserted ) {
				return $this->format_error( 'Failed to insert at new location', 'insert_failed' );
			}

			$save_result = $this->save_document_and_invalidate( $document, $elements, $post_id );

			if ( is_wp_error( $save_result ) ) {
				return $this->format_error( 'Failed to save: ' . $save_result->get_error_message(), 'save_failed' );
			}

			$new_path = $this->get_element_path( $elements, $element_id );

			return $this->format_success(
				array(
					'element_id'    => $element_id,
					'from_parent'   => $current_parent_id,
					'to_parent'     => $new_parent_id,
					'from_position' => $current_index,
					'path'          => $new_path,
				),
				sprintf( 'Moved %s from %s to %s', $removed['elType'], $current_parent_id ?? 'root', $new_parent_id ?? 'root' )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to move: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle duplicate action
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_duplicate( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for duplicate action', 'missing_element_id' );
		}

		$element_id   = sanitize_text_field( $args['element_id'] );
		$insert_after = isset( $args['insert_after'] ) ? (bool) $args['insert_after'] : true;

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_error( 'No elements found', 'no_elements' );
			}

			$original = $this->find_element_recursive( $elements, $element_id );
			if ( ! $original ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$clone = $this->regenerate_ids_recursive( $original );

			$parent_info     = $this->find_parent_and_index( $elements, $element_id );
			$is_root         = $parent_info['is_root'];
			$original_idx    = $parent_info['index'];
			$original_parent = $parent_info['parent'];

			if ( $insert_after ) {
				$insert_position = $original_idx + 1;

				if ( $is_root ) {
					array_splice( $elements, $insert_position, 0, array( $clone ) );
					$final_parent_id = null;
				} else {
					$parent_id       = $original_parent['id'];
					$this->insert_element_after_index( $elements, $parent_id, $original_idx, $clone );
					$final_parent_id = $parent_id;
				}
			} else {
				if ( $is_root ) {
					$elements[]      = $clone;
					$final_parent_id = null;
				} else {
					$parent_id       = $original_parent['id'];
					$this->insert_element_at_parent( $elements, $parent_id, $clone, -1 );
					$final_parent_id = $parent_id;
				}
			}

			$save_result = $this->save_document_and_invalidate( $document, $elements, $post_id );

			if ( is_wp_error( $save_result ) ) {
				return $this->format_error( 'Failed to save: ' . $save_result->get_error_message(), 'save_failed' );
			}

			$cloned_count = 1;
			if ( ! empty( $clone['elements'] ) ) {
				$cloned_count += $this->count_elements_recursive( $clone['elements'] );
			}

			$new_path = $this->get_element_path( $elements, $clone['id'] );

			return $this->format_success(
				array(
					'original_id'     => $element_id,
					'new_element_id'  => $clone['id'],
					'parent_id'       => $final_parent_id,
					'path'            => $new_path,
					'elements_cloned' => $cloned_count,
				),
				sprintf( 'Duplicated %s (%d elements)', $original['elType'], $cloned_count )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to duplicate: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle replace action
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_replace( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for replace action', 'missing_element_id' );
		}

		if ( empty( $args['element'] ) ) {
			return $this->format_error( 'element is required for replace action', 'missing_element' );
		}

		$element_id        = sanitize_text_field( $args['element_id'] );
		$new_element       = $args['element'];
		$preserve_id       = isset( $args['preserve_id'] ) ? (bool) $args['preserve_id'] : false;
		$merge_settings    = isset( $args['merge_settings'] ) ? (bool) $args['merge_settings'] : false;
		$preserve_children = isset( $args['preserve_children'] ) ? (bool) $args['preserve_children'] : false;

		if ( empty( $new_element['elType'] ) ) {
			return $this->format_error( 'New element must have an elType', 'invalid_element' );
		}

		if ( $new_element['elType'] === 'widget' && empty( $new_element['widgetType'] ) ) {
			return $this->format_error( 'Widget elements must have a widgetType', 'invalid_widget' );
		}

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_error( 'No elements found', 'no_elements' );
			}

			$original = $this->find_element_recursive( $elements, $element_id );
			if ( ! $original ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$parent_info = $this->find_parent_and_index( $elements, $element_id );
			$parent_element = $parent_info['parent'];

			$validation_error = null;
			if ( ! $this->validate_parent_child_relationship( $parent_element, $new_element, $validation_error ) ) {
				return $this->format_error( $validation_error['message'], $validation_error['code'] );
			}

			$replacement = $this->prepare_replacement_element( $original, $new_element, $preserve_id, $merge_settings, $preserve_children );

			$replaced = $this->replace_element_at_position( $elements, $element_id, $replacement );
			if ( ! $replaced ) {
				return $this->format_error( 'Failed to replace element', 'replace_failed' );
			}

			$save_result = $this->save_document_and_invalidate( $document, $elements, $post_id );

			if ( is_wp_error( $save_result ) ) {
				return $this->format_error( 'Failed to save: ' . $save_result->get_error_message(), 'save_failed' );
			}

			$new_path = $this->get_element_path( $elements, $replacement['id'] );

			return $this->format_success(
				array(
					'original_id'   => $element_id,
					'new_id'        => $replacement['id'],
					'id_preserved'  => $preserve_id,
					'original_type' => $original['elType'],
					'new_type'      => $replacement['elType'],
					'path'          => $new_path,
					'element'       => $replacement,
				),
				sprintf( 'Replaced %s with %s', $original['elType'], $replacement['elType'] )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to replace: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Insert element after a specific index within a parent
	 *
	 * @param array  &$elements  Elements array.
	 * @param string $parent_id  Parent element ID.
	 * @param int    $after_idx  Index to insert after.
	 * @param array  $element    Element to insert.
	 * @return bool
	 */
	private function insert_element_after_index( &$elements, $parent_id, $after_idx, $element ) {
		foreach ( $elements as &$el ) {
			if ( isset( $el['id'] ) && $el['id'] === $parent_id ) {
				if ( ! isset( $el['elements'] ) ) {
					$el['elements'] = array();
				}
				array_splice( $el['elements'], $after_idx + 1, 0, array( $element ) );
				return true;
			}

			if ( ! empty( $el['elements'] ) ) {
				if ( $this->insert_element_after_index( $el['elements'], $parent_id, $after_idx, $element ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Prepare replacement element
	 *
	 * @param array $original          Original element.
	 * @param array $new_element       New element data.
	 * @param bool  $preserve_id       Keep original ID.
	 * @param bool  $merge_settings    Merge settings.
	 * @param bool  $preserve_children Keep original children.
	 * @return array
	 */
	private function prepare_replacement_element( $original, $new_element, $preserve_id, $merge_settings, $preserve_children ) {
		$replacement = $new_element;

		if ( $preserve_id ) {
			$replacement['id'] = $original['id'];
		} elseif ( empty( $replacement['id'] ) ) {
			$replacement['id'] = $this->generate_element_id();
		}

		if ( $merge_settings ) {
			$original_settings         = $original['settings'] ?? array();
			$new_settings              = $new_element['settings'] ?? array();
			$replacement['settings']   = array_merge( $original_settings, $new_settings );
		} elseif ( ! isset( $replacement['settings'] ) ) {
			$replacement['settings'] = new \stdClass();
		}

		if ( $preserve_children && empty( $new_element['elements'] ) && ! empty( $original['elements'] ) ) {
			if ( in_array( $replacement['elType'], array( 'section', 'column', 'container' ), true ) ) {
				$replacement['elements'] = $original['elements'];
			}
		}

		if ( ! isset( $replacement['elements'] ) ) {
			$replacement['elements'] = array();
		}

		if ( ! $preserve_id && ! empty( $replacement['elements'] ) ) {
			$replacement['elements'] = array_map( array( $this, 'regenerate_ids_recursive' ), $replacement['elements'] );
		}

		return $replacement;
	}

	/**
	 * Replace element at its position
	 *
	 * @param array  &$elements   Elements array.
	 * @param string $element_id  Element ID to replace.
	 * @param array  $replacement Replacement element.
	 * @return bool
	 */
	private function replace_element_at_position( &$elements, $element_id, $replacement ) {
		foreach ( $elements as $index => &$element ) {
			if ( isset( $element['id'] ) && $element['id'] === $element_id ) {
				$elements[ $index ] = $replacement;
				return true;
			}

			if ( ! empty( $element['elements'] ) ) {
				if ( $this->replace_element_at_position( $element['elements'], $element_id, $replacement ) ) {
					return true;
				}
			}
		}
		return false;
	}
}
