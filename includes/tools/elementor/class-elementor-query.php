<?php
/**
 * Elementor Query Tool (Consolidated)
 *
 * Unified tool for all Elementor element query operations.
 * Replaces: elementor_get_element, elementor_find_elements,
 *           elementor_get_element_path, elementor_get_element_siblings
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
 * Elementor Query Tool
 *
 * @since 1.1.0
 */
class Elementor_Query extends Base_Tool {

	use Element_Operations;

	/**
	 * Default result limit for find action.
	 *
	 * @var int
	 */
	const DEFAULT_LIMIT = 100;

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'elementor_query';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified element query operations: get (single element by ID), find (search by criteria), path (ancestry), siblings. Actions: get (requires element_id), find (requires criteria object), path (requires element_id), siblings (requires element_id).';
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
					'enum'        => array( 'get', 'find', 'path', 'siblings' ),
					'description' => 'Query action to perform',
				),
				'post_id'          => array(
					'type'        => 'integer',
					'description' => 'The post ID to query',
					'minimum'     => 1,
				),
				'element_id'       => array(
					'type'        => 'string',
					'description' => 'Element ID (for get, path, siblings)',
					'minLength'   => 1,
				),
				'criteria'         => array(
					'type'        => 'object',
					'description' => 'Search criteria for find action. Supports: elType, widgetType, widgetTypes (array), has_setting, has_settings (array), setting_equals (object), setting_contains (object), has_children (bool), min_children, max_children, is_empty (bool)',
				),
				'include_children' => array(
					'type'        => 'boolean',
					'description' => 'Include child elements in results',
					'default'     => true,
				),
				'include_settings' => array(
					'type'        => 'boolean',
					'description' => 'Include settings in results',
					'default'     => false,
				),
				'include_path'     => array(
					'type'        => 'boolean',
					'description' => 'Include element path/ancestry in results',
					'default'     => true,
				),
				'include_self'     => array(
					'type'        => 'boolean',
					'description' => 'Include target element in siblings list',
					'default'     => true,
				),
				'limit'            => array(
					'type'        => 'integer',
					'description' => 'Maximum results for find action',
					'default'     => self::DEFAULT_LIMIT,
					'minimum'     => 1,
					'maximum'     => 500,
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

		$action = $args['action'];

		switch ( $action ) {
			case 'get':
				return $this->handle_get( $args, $post_id );
			case 'find':
				return $this->handle_find( $args, $post_id );
			case 'path':
				return $this->handle_path( $args, $post_id );
			case 'siblings':
				return $this->handle_siblings( $args, $post_id );
			default:
				return $this->format_error( "Unknown action: {$action}", 'invalid_action' );
		}
	}

	/**
	 * Handle get action - retrieve single element by ID
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_get( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for get action', 'missing_element_id' );
		}

		$element_id       = sanitize_text_field( $args['element_id'] );
		$include_children = isset( $args['include_children'] ) ? (bool) $args['include_children'] : true;

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! $elements ) {
				return $this->format_error( 'No elements found', 'no_elements' );
			}

			$element = $this->find_element_recursive( $elements, $element_id );

			if ( ! $element ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$result = $element;
			if ( ! $include_children && isset( $result['elements'] ) ) {
				unset( $result['elements'] );
			}

			return $this->format_success(
				array(
					'element'      => $result,
					'post_id'      => $post_id,
					'widget_type'  => $element['widgetType'] ?? null,
					'element_type' => $element['elType'] ?? null,
				),
				sprintf( 'Retrieved %s element', $element['elType'] )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to get element: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle find action - search elements by criteria
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_find( $args, $post_id ) {
		if ( empty( $args['criteria'] ) ) {
			return $this->format_error( 'criteria is required for find action', 'missing_criteria' );
		}

		$criteria         = $args['criteria'];
		$include_path     = isset( $args['include_path'] ) ? (bool) $args['include_path'] : true;
		$include_settings = isset( $args['include_settings'] ) ? (bool) $args['include_settings'] : false;
		$include_children = isset( $args['include_children'] ) ? (bool) $args['include_children'] : false;
		$limit            = isset( $args['limit'] ) ? absint( $args['limit'] ) : self::DEFAULT_LIMIT;

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_success(
					array(
						'count'    => 0,
						'elements' => array(),
						'criteria' => $criteria,
					),
					'Document has no elements'
				);
			}

			$matches = array();
			$this->search_elements_recursive( $elements, $criteria, $matches, array(), $limit );

			$results = array();
			foreach ( $matches as $match ) {
				$result = array(
					'id'         => $match['element']['id'],
					'elType'     => $match['element']['elType'],
					'widgetType' => $match['element']['widgetType'] ?? null,
				);

				if ( $include_path ) {
					$result['path']  = $match['path'];
					$result['depth'] = count( $match['path'] );
				}

				if ( $include_settings ) {
					$result['settings'] = $match['element']['settings'] ?? array();
				}

				if ( $include_children ) {
					$result['elements']       = $match['element']['elements'] ?? array();
					$result['children_count'] = count( $result['elements'] );
				} else {
					$result['children_count'] = count( $match['element']['elements'] ?? array() );
				}

				$results[] = $result;
			}

			return $this->format_success(
				array(
					'count'         => count( $results ),
					'limit'         => $limit,
					'limit_reached' => count( $results ) >= $limit,
					'criteria'      => $criteria,
					'elements'      => $results,
				),
				sprintf( 'Found %d matching element(s)', count( $results ) )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to search elements: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle path action - get element ancestry
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_path( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for path action', 'missing_element_id' );
		}

		$element_id       = sanitize_text_field( $args['element_id'] );
		$include_settings = isset( $args['include_settings'] ) ? (bool) $args['include_settings'] : false;

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_error( 'Document has no elements', 'no_elements' );
			}

			$path    = array();
			$element = $this->find_with_detailed_path( $elements, $element_id, $path, $include_settings );

			if ( ! $element ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$breadcrumb = $this->build_breadcrumb( $path );

			$parent_id   = null;
			$parent_type = null;
			if ( count( $path ) > 1 ) {
				$parent      = $path[ count( $path ) - 2 ];
				$parent_id   = $parent['id'];
				$parent_type = $parent['type'];
			}

			return $this->format_success(
				array(
					'element_id'  => $element_id,
					'element'     => array(
						'id'         => $element['id'],
						'elType'     => $element['elType'],
						'widgetType' => $element['widgetType'] ?? null,
					),
					'depth'       => count( $path ) - 1,
					'is_root'     => count( $path ) === 1,
					'parent_id'   => $parent_id,
					'parent_type' => $parent_type,
					'path'        => $path,
					'breadcrumb'  => $breadcrumb,
					'path_ids'    => array_column( $path, 'id' ),
				),
				sprintf( 'Found element at depth %d: %s', count( $path ) - 1, $breadcrumb )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to get element path: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Handle siblings action - get sibling elements
	 *
	 * @param array $args    Arguments.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function handle_siblings( $args, $post_id ) {
		if ( empty( $args['element_id'] ) ) {
			return $this->format_error( 'element_id is required for siblings action', 'missing_element_id' );
		}

		$element_id       = sanitize_text_field( $args['element_id'] );
		$include_self     = isset( $args['include_self'] ) ? (bool) $args['include_self'] : true;
		$include_settings = isset( $args['include_settings'] ) ? (bool) $args['include_settings'] : false;
		$include_children = isset( $args['include_children'] ) ? (bool) $args['include_children'] : false;

		try {
			$document = $this->get_document( $post_id );
			if ( ! $document ) {
				return $this->format_error( 'Document not found', 'document_not_found' );
			}

			$elements = $document->get_elements_data();
			if ( ! is_array( $elements ) || empty( $elements ) ) {
				return $this->format_error( 'Document has no elements', 'no_elements' );
			}

			$result = $this->find_siblings_data( $elements, $element_id );

			if ( ! $result ) {
				return $this->format_error( sprintf( 'Element "%s" not found', $element_id ), 'element_not_found' );
			}

			$siblings_array = $result['siblings'];
			$target_index   = $result['target_index'];
			$parent_id      = $result['parent_id'];
			$is_root        = $result['is_root'];

			$formatted_siblings = array();
			foreach ( $siblings_array as $index => $sibling ) {
				if ( ! $include_self && $sibling['id'] === $element_id ) {
					continue;
				}

				$sibling_info = array(
					'id'             => $sibling['id'],
					'elType'         => $sibling['elType'],
					'widgetType'     => $sibling['widgetType'] ?? null,
					'index'          => $index,
					'is_target'      => $sibling['id'] === $element_id,
					'is_first'       => $index === 0,
					'is_last'        => $index === count( $siblings_array ) - 1,
					'children_count' => count( $sibling['elements'] ?? array() ),
				);

				if ( $include_settings ) {
					$sibling_info['settings'] = $sibling['settings'] ?? array();
				}

				if ( $include_children ) {
					$sibling_info['elements'] = $sibling['elements'] ?? array();
				}

				$formatted_siblings[] = $sibling_info;
			}

			$previous = null;
			$next     = null;

			if ( $target_index > 0 ) {
				$prev_sibling = $siblings_array[ $target_index - 1 ];
				$previous     = array(
					'id'         => $prev_sibling['id'],
					'elType'     => $prev_sibling['elType'],
					'widgetType' => $prev_sibling['widgetType'] ?? null,
					'index'      => $target_index - 1,
				);
			}

			if ( $target_index < count( $siblings_array ) - 1 ) {
				$next_sibling = $siblings_array[ $target_index + 1 ];
				$next         = array(
					'id'         => $next_sibling['id'],
					'elType'     => $next_sibling['elType'],
					'widgetType' => $next_sibling['widgetType'] ?? null,
					'index'      => $target_index + 1,
				);
			}

			$sibling_count = $include_self ? count( $siblings_array ) : count( $siblings_array ) - 1;

			return $this->format_success(
				array(
					'element_id'     => $element_id,
					'parent_id'      => $parent_id,
					'is_root_level'  => $is_root,
					'position'       => $target_index,
					'total_siblings' => count( $siblings_array ),
					'sibling_count'  => $sibling_count,
					'is_first'       => $target_index === 0,
					'is_last'        => $target_index === count( $siblings_array ) - 1,
					'is_only_child'  => count( $siblings_array ) === 1,
					'previous'       => $previous,
					'next'           => $next,
					'siblings'       => $formatted_siblings,
				),
				sprintf( 'Found %d sibling(s) at %s', $sibling_count, $is_root ? 'root level' : 'parent ' . $parent_id )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to get siblings: ' . $e->getMessage(), 'operation_failed' );
		}
	}

	/**
	 * Search elements recursively
	 *
	 * @param array $elements Elements to search.
	 * @param array $criteria Search criteria.
	 * @param array &$matches Matches array (by reference).
	 * @param array $path     Current path.
	 * @param int   $limit    Maximum results.
	 */
	private function search_elements_recursive( $elements, $criteria, &$matches, $path, $limit ) {
		foreach ( $elements as $index => $element ) {
			if ( count( $matches ) >= $limit ) {
				return;
			}

			$element_id   = $element['id'] ?? 'unknown';
			$current_path = array_merge( $path, array( $element_id ) );

			if ( $this->element_matches_criteria( $element, $criteria ) ) {
				$matches[] = array(
					'element' => $element,
					'path'    => $current_path,
					'index'   => $index,
				);
			}

			if ( ! empty( $element['elements'] ) ) {
				$this->search_elements_recursive( $element['elements'], $criteria, $matches, $current_path, $limit );
			}
		}
	}

	/**
	 * Check if element matches criteria
	 *
	 * @param array $element  Element to check.
	 * @param array $criteria Search criteria.
	 * @return bool
	 */
	private function element_matches_criteria( $element, $criteria ) {
		if ( isset( $criteria['elType'] ) && ( $element['elType'] ?? '' ) !== $criteria['elType'] ) {
			return false;
		}

		if ( isset( $criteria['widgetType'] ) && ( $element['widgetType'] ?? '' ) !== $criteria['widgetType'] ) {
			return false;
		}

		if ( isset( $criteria['widgetTypes'] ) && is_array( $criteria['widgetTypes'] ) ) {
			if ( ! in_array( $element['widgetType'] ?? '', $criteria['widgetTypes'], true ) ) {
				return false;
			}
		}

		if ( isset( $criteria['has_setting'] ) ) {
			$settings = $element['settings'] ?? array();
			if ( ! $this->has_non_empty_setting( $settings, $criteria['has_setting'] ) ) {
				return false;
			}
		}

		if ( isset( $criteria['has_settings'] ) && is_array( $criteria['has_settings'] ) ) {
			$settings = $element['settings'] ?? array();
			foreach ( $criteria['has_settings'] as $setting_key ) {
				if ( ! $this->has_non_empty_setting( $settings, $setting_key ) ) {
					return false;
				}
			}
		}

		if ( isset( $criteria['setting_equals'] ) && is_array( $criteria['setting_equals'] ) ) {
			$settings = $element['settings'] ?? array();
			foreach ( $criteria['setting_equals'] as $key => $value ) {
				if ( $this->get_nested_value( $settings, $key ) !== $value ) {
					return false;
				}
			}
		}

		if ( isset( $criteria['setting_contains'] ) && is_array( $criteria['setting_contains'] ) ) {
			$settings = $element['settings'] ?? array();
			foreach ( $criteria['setting_contains'] as $key => $substring ) {
				$actual = $this->get_nested_value( $settings, $key );
				if ( ! is_string( $actual ) || strpos( $actual, $substring ) === false ) {
					return false;
				}
			}
		}

		if ( isset( $criteria['has_children'] ) ) {
			$has_children = ! empty( $element['elements'] );
			if ( $criteria['has_children'] !== $has_children ) {
				return false;
			}
		}

		if ( isset( $criteria['min_children'] ) ) {
			if ( count( $element['elements'] ?? array() ) < $criteria['min_children'] ) {
				return false;
			}
		}

		if ( isset( $criteria['max_children'] ) ) {
			if ( count( $element['elements'] ?? array() ) > $criteria['max_children'] ) {
				return false;
			}
		}

		if ( isset( $criteria['is_empty'] ) && $criteria['is_empty'] ) {
			$el_type = $element['elType'] ?? '';
			if ( in_array( $el_type, array( 'section', 'column', 'container' ), true ) && ! empty( $element['elements'] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check if setting exists and is non-empty
	 *
	 * @param array  $settings    Settings array.
	 * @param string $setting_key Setting key.
	 * @return bool
	 */
	private function has_non_empty_setting( $settings, $setting_key ) {
		$value = $this->get_nested_value( $settings, $setting_key );

		if ( $value === null ) {
			return false;
		}

		if ( is_string( $value ) && trim( $value ) === '' ) {
			return false;
		}

		if ( is_array( $value ) && empty( $value ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Get nested value using dot notation
	 *
	 * @param array  $array Array to search.
	 * @param string $key   Dot-notation key.
	 * @return mixed|null
	 */
	private function get_nested_value( $array, $key ) {
		$keys = explode( '.', $key );

		foreach ( $keys as $k ) {
			if ( ! is_array( $array ) || ! isset( $array[ $k ] ) ) {
				return null;
			}
			$array = $array[ $k ];
		}

		return $array;
	}

	/**
	 * Find element with detailed path
	 *
	 * @param array  $elements         Elements to search.
	 * @param string $element_id       Element ID.
	 * @param array  &$path            Path array (by reference).
	 * @param bool   $include_settings Include settings.
	 * @return array|null
	 */
	private function find_with_detailed_path( $elements, $element_id, &$path, $include_settings ) {
		foreach ( $elements as $idx => $element ) {
			$el_id = $element['id'] ?? null;

			$path_entry = array(
				'id'             => $el_id,
				'type'           => $element['elType'] ?? 'unknown',
				'index'          => $idx,
				'widgetType'     => $element['widgetType'] ?? null,
				'has_children'   => ! empty( $element['elements'] ),
				'children_count' => count( $element['elements'] ?? array() ),
			);

			if ( $include_settings && isset( $element['settings'] ) ) {
				$path_entry['settings'] = $element['settings'];
			}

			if ( $el_id === $element_id ) {
				$path[] = $path_entry;
				return $element;
			}

			if ( ! empty( $element['elements'] ) ) {
				$path[] = $path_entry;
				$found  = $this->find_with_detailed_path( $element['elements'], $element_id, $path, $include_settings );

				if ( $found ) {
					return $found;
				}

				array_pop( $path );
			}
		}

		return null;
	}

	/**
	 * Build breadcrumb string
	 *
	 * @param array $path Path array.
	 * @return string
	 */
	private function build_breadcrumb( $path ) {
		$parts = array();

		foreach ( $path as $node ) {
			$type = $node['type'];

			if ( $type === 'widget' && isset( $node['widgetType'] ) ) {
				$parts[] = sprintf( '%s[%d]', $node['widgetType'], $node['index'] );
			} else {
				$parts[] = sprintf( '%s[%d]', $type, $node['index'] );
			}
		}

		return implode( ' > ', $parts );
	}

	/**
	 * Find siblings data
	 *
	 * @param array  $elements   Elements to search.
	 * @param string $element_id Element ID.
	 * @param array  $parent     Current parent.
	 * @return array|null
	 */
	private function find_siblings_data( $elements, $element_id, $parent = null ) {
		foreach ( $elements as $index => $element ) {
			if ( isset( $element['id'] ) && $element['id'] === $element_id ) {
				return array(
					'siblings'     => $elements,
					'target_index' => $index,
					'parent_id'    => $parent ? $parent['id'] : null,
					'is_root'      => $parent === null,
				);
			}
		}

		foreach ( $elements as $element ) {
			if ( ! empty( $element['elements'] ) ) {
				$result = $this->find_siblings_data( $element['elements'], $element_id, $element );
				if ( $result ) {
					return $result;
				}
			}
		}

		return null;
	}
}
