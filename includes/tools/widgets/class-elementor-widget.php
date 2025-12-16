<?php
/**
 * Elementor Widget Tool (Consolidated)
 *
 * Unified tool for Elementor widget information operations.
 * Replaces: list_widgets, get_widget_schema, get_widget_controls
 *
 * @package ElementorMCP\Tools\Widgets
 * @since 1.1.0
 */

namespace ElementorMCP\Tools\Widgets;

use ElementorMCP\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor Widget Tool
 *
 * Provides unified access to widget metadata, schemas, and controls.
 *
 * @since 1.1.0
 */
class Elementor_Widget extends Base_Tool {

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'elementor_widget';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified Elementor widget operations: list available widgets with filtering, get complete widget schema, or get detailed control information.';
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
				'action'                  => array(
					'type'        => 'string',
					'enum'        => array( 'list', 'schema', 'controls' ),
					'description' => 'Action to perform: list (list all widgets), schema (get widget schema), controls (get widget controls)',
				),
				'widget_name'             => array(
					'type'        => 'string',
					'description' => 'Widget name for schema/controls actions (e.g., "button", "heading", "image")',
				),
				'category'                => array(
					'type'        => 'string',
					'description' => 'Filter widgets by category for list action (e.g., "basic", "general", "pro-elements")',
				),
				'search'                  => array(
					'type'        => 'string',
					'description' => 'Search widgets by name, title, or keywords for list action',
				),
				'control_name'            => array(
					'type'        => 'string',
					'description' => 'Get specific control by name for controls action',
				),
				'include_common_controls' => array(
					'type'        => 'boolean',
					'description' => 'Include common/advanced tab controls for schema/controls actions. Default: true',
					'default'     => true,
				),
				'tab'                     => array(
					'type'        => 'string',
					'description' => 'Filter controls by tab for controls action (content, style, advanced)',
					'enum'        => array( 'content', 'style', 'advanced' ),
				),
			),
			'required'   => array( 'action' ),
		);
	}

	/**
	 * Execute the tool
	 *
	 * @since 1.1.0
	 * @param array $args Tool arguments.
	 * @return array
	 */
	public function execute( $args ) {
		// Verify Elementor is active
		if ( ! $this->verify_elementor_active() ) {
			return $this->format_error(
				'Elementor is not active',
				'elementor_inactive'
			);
		}

		$action = $args['action'];

		switch ( $action ) {
			case 'list':
				return $this->handle_list( $args );

			case 'schema':
				return $this->handle_schema( $args );

			case 'controls':
				return $this->handle_controls( $args );

			default:
				return $this->format_error(
					'Invalid action: ' . $action,
					'invalid_action'
				);
		}
	}

	/**
	 * Handle list action - list all widgets
	 *
	 * @since 1.1.0
	 * @param array $args Tool arguments.
	 * @return array
	 */
	private function handle_list( $args ) {
		try {
			$widgets_manager = \Elementor\Plugin::$instance->widgets_manager;
			$widget_types    = $widgets_manager->get_widget_types();

			if ( empty( $widget_types ) ) {
				return $this->format_success(
					array(),
					'No widgets found'
				);
			}

			$widgets_data    = array();
			$category_filter = isset( $args['category'] ) ? $args['category'] : '';
			$search_filter   = isset( $args['search'] ) ? $args['search'] : '';

			foreach ( $widget_types as $widget_name => $widget ) {
				// Get widget metadata
				$widget_info = array(
					'name'       => $widget->get_name(),
					'title'      => $widget->get_title(),
					'icon'       => $widget->get_icon(),
					'categories' => $widget->get_categories(),
					'keywords'   => $widget->get_keywords(),
					'type'       => $widget->get_type(),
				);

				// Add optional properties
				if ( method_exists( $widget, 'show_in_panel' ) ) {
					$widget_info['show_in_panel'] = $widget->show_in_panel();
				}

				if ( method_exists( $widget, 'hide_on_search' ) ) {
					$widget_info['hide_on_search'] = $widget->hide_on_search();
				}

				// Filter by category
				if ( ! empty( $category_filter ) ) {
					if ( ! in_array( $category_filter, $widget_info['categories'], true ) ) {
						continue;
					}
				}

				// Filter by search term
				if ( ! empty( $search_filter ) ) {
					$search_term = strtolower( $search_filter );
					$searchable  = strtolower(
						$widget_info['name'] . ' ' .
						$widget_info['title'] . ' ' .
						implode( ' ', $widget_info['keywords'] )
					);

					if ( false === strpos( $searchable, $search_term ) ) {
						continue;
					}
				}

				$widgets_data[ $widget_name ] = $widget_info;
			}

			return $this->format_success(
				$widgets_data,
				sprintf( 'Found %d widgets', count( $widgets_data ) )
			);

		} catch ( \Exception $e ) {
			return $this->format_error(
				'Failed to list widgets: ' . $e->getMessage(),
				'list_error'
			);
		}
	}

	/**
	 * Handle schema action - get complete widget schema
	 *
	 * @since 1.1.0
	 * @param array $args Tool arguments.
	 * @return array
	 */
	private function handle_schema( $args ) {
		if ( empty( $args['widget_name'] ) ) {
			return $this->format_error(
				'widget_name is required for schema action',
				'missing_parameter'
			);
		}

		$widget_name    = sanitize_text_field( $args['widget_name'] );
		$include_common = isset( $args['include_common_controls'] ) ? (bool) $args['include_common_controls'] : true;

		try {
			// Get widget instance
			$widget = $this->get_widget_instance( $widget_name );
			if ( is_wp_error( $widget ) ) {
				return $this->format_error(
					$widget->get_error_message(),
					$widget->get_error_code()
				);
			}

			// Get widget stack (controls structure)
			$stack = $widget->get_stack( $include_common );

			// Build schema
			$schema = array(
				'name'       => $widget->get_name(),
				'title'      => $widget->get_title(),
				'icon'       => $widget->get_icon(),
				'categories' => $widget->get_categories(),
				'keywords'   => $widget->get_keywords(),
				'type'       => $widget->get_type(),
			);

			// Extract controls with full details
			$controls = array();
			if ( isset( $stack['controls'] ) && is_array( $stack['controls'] ) ) {
				foreach ( $stack['controls'] as $control_name => $control ) {
					$controls[ $control_name ] = $this->extract_control_data( $control );
				}
			}
			$schema['controls'] = $controls;

			// Extract tabs structure
			$schema['tabs'] = isset( $stack['tabs'] ) && is_array( $stack['tabs'] ) ? $stack['tabs'] : array();

			// Get default data
			$schema['defaults'] = $this->extract_default_values( $controls );

			// Get sections structure
			$schema['sections'] = $this->extract_sections( $controls );

			// Additional widget info
			if ( method_exists( $widget, 'get_custom_help_url' ) ) {
				$help_url = $widget->get_custom_help_url();
				if ( ! empty( $help_url ) ) {
					$schema['help_url'] = $help_url;
				}
			}

			if ( method_exists( $widget, 'has_widget_inner_wrapper' ) ) {
				$schema['has_inner_wrapper'] = $widget->has_widget_inner_wrapper();
			}

			return $this->format_success(
				$schema,
				sprintf( 'Retrieved schema for widget: %s', $widget_name )
			);

		} catch ( \Exception $e ) {
			return $this->format_error(
				'Failed to get widget schema: ' . $e->getMessage(),
				'schema_error'
			);
		}
	}

	/**
	 * Handle controls action - get detailed widget controls
	 *
	 * @since 1.1.0
	 * @param array $args Tool arguments.
	 * @return array
	 */
	private function handle_controls( $args ) {
		if ( empty( $args['widget_name'] ) ) {
			return $this->format_error(
				'widget_name is required for controls action',
				'missing_parameter'
			);
		}

		$widget_name    = sanitize_text_field( $args['widget_name'] );
		$control_name   = isset( $args['control_name'] ) ? sanitize_text_field( $args['control_name'] ) : '';
		$include_common = isset( $args['include_common_controls'] ) ? (bool) $args['include_common_controls'] : true;
		$tab_filter     = isset( $args['tab'] ) ? sanitize_text_field( $args['tab'] ) : '';

		try {
			// Get widget instance
			$widget = $this->get_widget_instance( $widget_name );
			if ( is_wp_error( $widget ) ) {
				return $this->format_error(
					$widget->get_error_message(),
					$widget->get_error_code()
				);
			}

			// Get widget stack
			$stack    = $widget->get_stack( $include_common );
			$controls = isset( $stack['controls'] ) ? $stack['controls'] : array();

			if ( empty( $controls ) ) {
				return $this->format_success(
					array(),
					'No controls found for this widget'
				);
			}

			// If specific control requested
			if ( ! empty( $control_name ) ) {
				if ( ! isset( $controls[ $control_name ] ) ) {
					return $this->format_error(
						sprintf( 'Control "%s" not found in widget "%s"', $control_name, $widget_name ),
						'control_not_found'
					);
				}

				$control_data = $this->get_detailed_control_info( $controls[ $control_name ], $control_name );

				return $this->format_success(
					$control_data,
					sprintf( 'Retrieved control: %s', $control_name )
				);
			}

			// Return all controls (with optional tab filter)
			$controls_data = array();

			foreach ( $controls as $key => $control ) {
				// Apply tab filter if specified
				if ( ! empty( $tab_filter ) ) {
					$control_tab = isset( $control['tab'] ) ? $control['tab'] : '';
					if ( $control_tab !== $tab_filter ) {
						continue;
					}
				}

				$controls_data[ $key ] = $this->get_detailed_control_info( $control, $key );
			}

			// Organize by sections
			$organized = $this->organize_controls_by_section( $controls_data );

			return $this->format_success(
				array(
					'controls'           => $controls_data,
					'organized_sections' => $organized,
					'total_controls'     => count( $controls_data ),
				),
				sprintf( 'Retrieved %d controls for widget "%s"', count( $controls_data ), $widget_name )
			);

		} catch ( \Exception $e ) {
			return $this->format_error(
				'Failed to get widget controls: ' . $e->getMessage(),
				'controls_error'
			);
		}
	}

	/**
	 * Get widget instance by name
	 *
	 * @since 1.1.0
	 * @param string $widget_name Widget name.
	 * @return \Elementor\Widget_Base|\WP_Error Widget instance or error.
	 */
	private function get_widget_instance( $widget_name ) {
		$widgets_manager = \Elementor\Plugin::$instance->widgets_manager;
		$widget          = $widgets_manager->get_widget_types( $widget_name );

		if ( ! $widget ) {
			return new \WP_Error(
				'widget_not_found',
				sprintf( 'Widget "%s" not found', $widget_name )
			);
		}

		return $widget;
	}

	/**
	 * Extract control data for schema
	 *
	 * @since 1.1.0
	 * @param array $control Control array.
	 * @return array Extracted control data.
	 */
	private function extract_control_data( $control ) {
		$data = array(
			'type'  => isset( $control['type'] ) ? $control['type'] : '',
			'label' => isset( $control['label'] ) ? $control['label'] : '',
		);

		// Include important properties
		$properties = array(
			'default',
			'placeholder',
			'description',
			'options',
			'selectors',
			'condition',
			'tab',
			'section',
		);

		foreach ( $properties as $prop ) {
			if ( isset( $control[ $prop ] ) ) {
				$data[ $prop ] = $control[ $prop ];
			}
		}

		return $data;
	}

	/**
	 * Get detailed control information
	 *
	 * @since 1.1.0
	 * @param array  $control     Control array.
	 * @param string $control_key Control key.
	 * @return array Detailed control info.
	 */
	private function get_detailed_control_info( $control, $control_key ) {
		$info = array(
			'name'  => $control_key,
			'type'  => isset( $control['type'] ) ? $control['type'] : '',
			'label' => isset( $control['label'] ) ? $control['label'] : '',
		);

		// Add all relevant properties
		$properties = array(
			'default',
			'placeholder',
			'description',
			'separator',
			'show_label',
			'label_block',
			'dynamic',
			'ai',
			'responsive',
			'selectors',
			'condition',
			'conditions',
			'tab',
			'section',
			'options',
			'min',
			'max',
			'step',
			'rows',
			'show_external',
			'size_units',
			'default_unit',
			'range',
			'toggle',
			'return_value',
			'frontend_available',
			'render_type',
			'prefix_class',
			'title',
			'object_type',
			'query',
			'multiple',
			'label_on',
			'label_off',
		);

		foreach ( $properties as $property ) {
			if ( isset( $control[ $property ] ) ) {
				$info[ $property ] = $control[ $property ];
			}
		}

		// Add control type metadata
		$info['metadata'] = $this->get_control_type_metadata( $info['type'] );

		return $info;
	}

	/**
	 * Get metadata about control type
	 *
	 * @since 1.1.0
	 * @param string $control_type Control type.
	 * @return array Control type metadata.
	 */
	private function get_control_type_metadata( $control_type ) {
		$metadata = array(
			'type'       => $control_type,
			'is_input'   => false,
			'is_group'   => false,
			'is_section' => false,
			'value_type' => 'string',
		);

		// Define control categories
		$input_controls     = array( 'text', 'textarea', 'number', 'wysiwyg', 'code', 'hidden', 'date_time' );
		$choice_controls    = array( 'select', 'select2', 'choose', 'switcher' );
		$media_controls     = array( 'media', 'gallery', 'icon', 'icons' );
		$dimension_controls = array( 'slider', 'dimensions', 'color' );
		$group_controls     = array( 'typography', 'text_shadow', 'box_shadow', 'border', 'background', 'image_size' );
		$section_controls   = array( 'section', 'tab', 'divider', 'heading', 'raw_html' );

		if ( in_array( $control_type, $input_controls, true ) ) {
			$metadata['is_input']   = true;
			$metadata['value_type'] = in_array( $control_type, array( 'text', 'textarea' ), true ) ? 'string' : 'mixed';
		} elseif ( in_array( $control_type, $choice_controls, true ) ) {
			$metadata['is_input']   = true;
			$metadata['value_type'] = 'string';
		} elseif ( in_array( $control_type, $media_controls, true ) ) {
			$metadata['is_input']   = true;
			$metadata['value_type'] = 'object';
		} elseif ( in_array( $control_type, $dimension_controls, true ) ) {
			$metadata['is_input']   = true;
			$metadata['value_type'] = 'slider' === $control_type ? 'object' : 'string';
		} elseif ( in_array( $control_type, $group_controls, true ) ) {
			$metadata['is_group']   = true;
			$metadata['value_type'] = 'object';
		} elseif ( in_array( $control_type, $section_controls, true ) ) {
			$metadata['is_section'] = true;
			$metadata['value_type'] = 'none';
		}

		// Special cases
		if ( 'url' === $control_type ) {
			$metadata['is_input']   = true;
			$metadata['value_type'] = 'object';
		} elseif ( 'repeater' === $control_type ) {
			$metadata['is_input']   = true;
			$metadata['value_type'] = 'array';
		}

		return $metadata;
	}

	/**
	 * Extract default values from controls
	 *
	 * @since 1.1.0
	 * @param array $controls Widget controls.
	 * @return array Default values.
	 */
	private function extract_default_values( $controls ) {
		$defaults = array();

		foreach ( $controls as $control_name => $control ) {
			if ( isset( $control['default'] ) ) {
				$defaults[ $control_name ] = $control['default'];
			}
		}

		return $defaults;
	}

	/**
	 * Extract sections structure from controls
	 *
	 * @since 1.1.0
	 * @param array $controls Widget controls.
	 * @return array Sections structure.
	 */
	private function extract_sections( $controls ) {
		$sections        = array();
		$current_section = null;

		foreach ( $controls as $control_name => $control ) {
			$control_type = isset( $control['type'] ) ? $control['type'] : '';

			if ( 'section' === $control_type ) {
				$current_section              = $control_name;
				$sections[ $current_section ] = array(
					'label'    => isset( $control['label'] ) ? $control['label'] : '',
					'tab'      => isset( $control['tab'] ) ? $control['tab'] : 'content',
					'controls' => array(),
				);
			} elseif ( $current_section && ! empty( $control_type ) ) {
				if ( ! in_array( $control_type, array( 'section', 'tab' ), true ) ) {
					$sections[ $current_section ]['controls'][] = $control_name;
				}
			}
		}

		return $sections;
	}

	/**
	 * Organize controls by section
	 *
	 * @since 1.1.0
	 * @param array $controls Controls array.
	 * @return array Organized by sections.
	 */
	private function organize_controls_by_section( $controls ) {
		$sections        = array();
		$current_section = 'default';
		$current_tab     = 'content';

		foreach ( $controls as $control_name => $control ) {
			$control_type = isset( $control['type'] ) ? $control['type'] : '';

			if ( 'section' === $control_type ) {
				$current_section              = $control_name;
				$current_tab                  = isset( $control['tab'] ) ? $control['tab'] : 'content';
				$sections[ $current_section ] = array(
					'label'    => isset( $control['label'] ) ? $control['label'] : '',
					'tab'      => $current_tab,
					'controls' => array(),
				);
			} elseif ( isset( $sections[ $current_section ] ) && ! in_array( $control_type, array( 'tab', 'section' ), true ) ) {
				$sections[ $current_section ]['controls'][ $control_name ] = $control;
			}
		}

		return $sections;
	}
}
