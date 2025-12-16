<?php
/**
 * Build Sections Tool
 *
 * Batch tool for adding multiple sections to a page in one call.
 * Supports all shorthand notation from elementor_add_section_to_page.
 *
 * @package ElementorMCP\Tools\Elementor
 * @since 1.3.0
 */

namespace ElementorMCP\Tools\Elementor;

use ElementorMCP\Tools\Base_Tool;
use ElementorMCP\Tools\Traits\Element_Operations;
use ElementorMCP\Tools\Utils\Widget_Shorthand;
use ElementorMCP\Tools\Utils\Style_Shorthand;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Build Sections Tool Class
 *
 * Add multiple sections to a page in a single operation.
 * Each section supports the same shorthand as elementor_add_section_to_page.
 *
 * @since 1.3.0
 */
class Build_Sections extends Base_Tool {

    use Element_Operations;

    /**
     * Get tool name.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_name() {
        return 'elementor_build_sections';
    }

    /**
     * Get tool title.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_title() {
        return 'Build Multiple Sections';
    }

    /**
     * Get tool description.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_description() {
        return 'Add multiple sections to a page in one call. Each section supports shorthand: ' .
               'widgets ({"heading": "Title"}, {"button": "Click"}), ' .
               'styles (padding, background, gap), and ' .
               'columns (columns: 3 or [[col1 widgets], [col2 widgets]]). ' .
               'Use this to build entire pages efficiently.';
    }

    /**
     * Get tool category.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_category() {
        return 'elementor';
    }

    /**
     * Get tool keywords.
     *
     * @since 1.3.0
     * @return array
     */
    public function get_keywords() {
        return [ 'build', 'sections', 'batch', 'multiple', 'page', 'bulk' ];
    }

    /**
     * Get input schema.
     *
     * @since 1.3.0
     * @return array
     */
    public function get_input_schema() {
        return [
            'type'       => 'object',
            'properties' => [
                'post_id' => [
                    'type'        => 'integer',
                    'description' => 'The post ID to add sections to',
                    'minimum'     => 1,
                ],
                'sections' => [
                    'type'        => 'array',
                    'description' => 'Array of section definitions. Each section supports: ' .
                                   'direction, justify, align, gap, padding, margin, min_height, background, ' .
                                   'border_radius, shadow, columns, column_settings, widgets, settings. ' .
                                   'Widget shorthand: {"heading": "Title"}, {"button": "Click", "bg": "#000"}',
                    'items'       => [
                        'type'       => 'object',
                        'properties' => [
                            'direction'       => [ 'type' => 'string' ],
                            'justify'         => [ 'type' => 'string' ],
                            'align'           => [ 'type' => 'string' ],
                            'gap'             => [ 'type' => [ 'integer', 'string', 'object' ] ],
                            'padding'         => [ 'type' => [ 'integer', 'array', 'object' ] ],
                            'margin'          => [ 'type' => [ 'integer', 'array', 'object' ] ],
                            'min_height'      => [ 'type' => [ 'integer', 'string', 'object' ] ],
                            'background'      => [ 'type' => [ 'string', 'object' ] ],
                            'border_radius'   => [ 'type' => [ 'integer', 'array' ] ],
                            'shadow'          => [ 'type' => [ 'boolean', 'string', 'object' ] ],
                            'columns'         => [ 'type' => [ 'integer', 'array' ] ],
                            'column_settings' => [ 'type' => 'object' ],
                            'widgets'         => [ 'type' => 'array' ],
                            'settings'        => [ 'type' => 'object' ],
                        ],
                    ],
                ],
                'position' => [
                    'type'        => 'string',
                    'description' => 'Where to add sections: "append" (end), "prepend" (start), or "replace" (clear page first)',
                    'enum'        => [ 'append', 'prepend', 'replace' ],
                    'default'     => 'append',
                ],
                'clear_existing' => [
                    'type'        => 'boolean',
                    'description' => 'Clear existing sections before adding new ones. Same as position: "replace"',
                    'default'     => false,
                ],
            ],
            'required' => [ 'post_id', 'sections' ],
        ];
    }

    /**
     * Execute the tool.
     *
     * @since 1.3.0
     * @param array $args Tool arguments.
     * @return array Result with success status and data.
     */
    public function execute( $args ) {
        // Load utility classes
        $this->load_utilities();

        $post_id        = absint( $args['post_id'] );
        $sections       = $args['sections'] ?? [];
        $position       = $args['position'] ?? 'append';
        $clear_existing = $args['clear_existing'] ?? false;

        // Handle replace position
        if ( $position === 'replace' ) {
            $clear_existing = true;
        }

        // Validate Elementor is active
        if ( ! $this->verify_elementor_active() ) {
            return $this->format_error( 'Elementor is not active', 'elementor_not_active' );
        }

        // Validate post
        if ( ! $this->is_valid_elementor_post( $post_id ) ) {
            return $this->format_error(
                'Invalid post or not built with Elementor',
                'invalid_post'
            );
        }

        // Check permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return $this->format_error(
                'You do not have permission to edit this post',
                'permission_denied'
            );
        }

        if ( empty( $sections ) ) {
            return $this->format_error(
                'No sections provided',
                'no_sections'
            );
        }

        try {
            // Get document
            $document = $this->get_document( $post_id );
            if ( ! $document ) {
                return $this->format_error( 'Document not found', 'document_not_found' );
            }

            // Get current elements
            $existing_elements = $document->get_elements_data();
            if ( ! is_array( $existing_elements ) ) {
                $existing_elements = [];
            }

            // Build all section elements
            $new_elements = [];
            $total_widgets = 0;
            $total_columns = 0;

            foreach ( $sections as $section_def ) {
                $section_element = $this->build_section_from_shorthand( $section_def );
                $new_elements[] = $section_element;

                $total_widgets += $this->count_widgets_recursive( $section_element );
                $total_columns += $this->count_columns( $section_element );
            }

            // Combine elements based on position
            if ( $clear_existing ) {
                $final_elements = $new_elements;
            } elseif ( $position === 'prepend' ) {
                $final_elements = array_merge( $new_elements, $existing_elements );
            } else {
                // append
                $final_elements = array_merge( $existing_elements, $new_elements );
            }

            // Save document
            $save_result = $this->save_document_and_invalidate( $document, $final_elements, $post_id );

            if ( is_wp_error( $save_result ) ) {
                return $this->format_error(
                    'Failed to save document: ' . $save_result->get_error_message(),
                    'save_failed'
                );
            }

            // Get section IDs
            $section_ids = array_map( function( $el ) {
                return $el['id'];
            }, $new_elements );

            return $this->format_success(
                [
                    'sections_added'  => count( $new_elements ),
                    'section_ids'     => $section_ids,
                    'total_columns'   => $total_columns,
                    'total_widgets'   => $total_widgets,
                    'total_sections'  => count( $final_elements ),
                    'position'        => $position,
                    'cleared'         => $clear_existing,
                ],
                sprintf(
                    'Added %d section(s) with %d column(s) and %d widget(s)',
                    count( $new_elements ),
                    $total_columns,
                    $total_widgets
                )
            );

        } catch ( \Exception $e ) {
            return $this->format_error(
                'Failed to build sections: ' . $e->getMessage(),
                'operation_failed'
            );
        }
    }

    /**
     * Load utility classes.
     *
     * @since 1.3.0
     */
    private function load_utilities() {
        $utils_dir = dirname( dirname( __FILE__ ) ) . '/utils/';

        if ( ! class_exists( 'ElementorMCP\\Tools\\Utils\\Widget_Shorthand' ) ) {
            require_once $utils_dir . 'class-widget-shorthand.php';
        }

        if ( ! class_exists( 'ElementorMCP\\Tools\\Utils\\Style_Shorthand' ) ) {
            require_once $utils_dir . 'class-style-shorthand.php';
        }
    }

    /**
     * Build section from shorthand parameters.
     *
     * @since 1.3.0
     * @param array $args Shorthand arguments.
     * @return array Section element.
     */
    private function build_section_from_shorthand( $args ) {
        // Build container settings from shorthand
        $settings = Style_Shorthand::build_container_settings( $args );

        // Merge with any raw settings
        if ( isset( $args['settings'] ) && is_array( $args['settings'] ) ) {
            $settings = array_merge( $settings, $args['settings'] );
        }

        // Handle columns
        $columns = $args['columns'] ?? null;
        $widgets = $args['widgets'] ?? [];
        $column_settings = $args['column_settings'] ?? [];

        // Determine if we have multi-column layout
        $is_multi_column = false;
        $column_widths = [];

        if ( $columns !== null ) {
            if ( is_numeric( $columns ) && $columns > 1 ) {
                $is_multi_column = true;
                $width = round( 100 / (int) $columns, 2 );
                $column_widths = array_fill( 0, (int) $columns, $width );
            } elseif ( is_array( $columns ) && count( $columns ) > 1 ) {
                $is_multi_column = true;
                $column_widths = $columns;
            }
        } elseif ( is_array( $widgets ) && ! empty( $widgets ) && isset( $widgets[0] ) && is_array( $widgets[0] ) ) {
            $first = $widgets[0];
            if ( ! $this->is_widget_definition( $first ) ) {
                $is_multi_column = true;
                $num_cols = count( $widgets );
                $width = round( 100 / $num_cols, 2 );
                $column_widths = array_fill( 0, $num_cols, $width );
            }
        }

        // Build elements
        $elements = [];

        if ( $is_multi_column ) {
            if ( ! isset( $settings['flex_direction'] ) ) {
                $settings['flex_direction'] = 'row';
            }
            // Use nowrap by default - columns should stay in a row
            if ( ! isset( $settings['flex_wrap'] ) ) {
                $settings['flex_wrap'] = 'nowrap';
            }
            if ( ! isset( $settings['flex_justify_content'] ) ) {
                $settings['flex_justify_content'] = 'center';
            }
            if ( ! isset( $settings['flex_align_items'] ) ) {
                $settings['flex_align_items'] = 'stretch';
            }
            if ( ! isset( $settings['content_width'] ) ) {
                $settings['content_width'] = 'boxed';
            }

            $num_columns = count( $column_widths );

            // Calculate gap for width adjustment
            $gap_size = 0;
            if ( isset( $args['gap'] ) ) {
                if ( is_numeric( $args['gap'] ) ) {
                    $gap_size = (float) $args['gap'];
                } elseif ( is_array( $args['gap'] ) && isset( $args['gap']['size'] ) ) {
                    $gap_size = (float) $args['gap']['size'];
                }
            }

            for ( $i = 0; $i < $num_columns; $i++ ) {
                $col_width = $column_widths[ $i ];
                $col_widgets = [];

                if ( is_array( $widgets ) && isset( $widgets[ $i ] ) && is_array( $widgets[ $i ] ) ) {
                    if ( $this->is_widget_definition( $widgets[ $i ] ) ) {
                        $col_widgets = [ $widgets[ $i ] ];
                    } else {
                        $col_widgets = $widgets[ $i ];
                    }
                }

                $elements[] = $this->build_column_container( $col_width, $col_widgets, $column_settings, $num_columns, $gap_size );
            }
        } else {
            if ( ! empty( $widgets ) ) {
                foreach ( $widgets as $widget_def ) {
                    $elements[] = $this->expand_and_build_widget( $widget_def );
                }
            }

            if ( ! isset( $settings['flex_direction'] ) ) {
                $settings['flex_direction'] = 'column';
            }
        }

        return [
            'id'       => $this->generate_element_id(),
            'elType'   => 'container',
            'isInner'  => false,
            'settings' => ! empty( $settings ) ? $settings : new \stdClass(),
            'elements' => $elements,
        ];
    }

    /**
     * Build a column container.
     *
     * @since 1.3.0
     * @param float $width            Column width percentage.
     * @param array $widgets          Widgets for this column.
     * @param array $default_settings Default column settings.
     * @param int   $num_columns      Total number of columns.
     * @param float $gap_size         Gap size in pixels.
     * @return array Column container element.
     */
    private function build_column_container( $width, $widgets, $default_settings = [], $num_columns = 1, $gap_size = 0 ) {
        $settings = [];

        if ( ! empty( $default_settings ) ) {
            $settings = Style_Shorthand::build_container_settings( $default_settings );
        }

        // Use flex-grow for equal columns, adjusted width for custom splits
        $is_equal_columns = true;
        if ( $num_columns > 1 ) {
            $equal_width = round( 100 / $num_columns, 2 );
            $is_equal_columns = ( abs( $width - $equal_width ) < 1 );
        }

        if ( $is_equal_columns && $num_columns > 1 ) {
            // Use flex-grow for equal columns - handles gaps automatically
            $settings['flex_grow'] = '1';
            $settings['flex_basis'] = '0';
            $settings['flex_shrink'] = '1';
        } else {
            // Custom width split - adjust for gaps
            $settings['flex_size'] = 'none';

            if ( $gap_size > 0 && $num_columns > 1 ) {
                $adjusted_width = $width - ( ( $num_columns - 1 ) * 1.5 );
                $adjusted_width = max( $adjusted_width, 10 );

                $settings['width'] = [
                    'size' => (float) $adjusted_width,
                    'unit' => '%',
                ];
            } else {
                $settings['width'] = [
                    'size' => (float) $width,
                    'unit' => '%',
                ];
            }
        }

        if ( ! isset( $settings['flex_direction'] ) ) {
            $settings['flex_direction'] = 'column';
        }

        $elements = [];
        foreach ( $widgets as $widget_def ) {
            $elements[] = $this->expand_and_build_widget( $widget_def );
        }

        return [
            'id'       => $this->generate_element_id(),
            'elType'   => 'container',
            'isInner'  => true,  // Nested containers must have isInner: true
            'settings' => ! empty( $settings ) ? $settings : new \stdClass(),
            'elements' => $elements,
        ];
    }

    /**
     * Expand widget shorthand and build widget element.
     *
     * @since 1.3.0
     * @param array $widget_def Widget definition.
     * @return array Widget element.
     */
    private function expand_and_build_widget( $widget_def ) {
        $expanded = Widget_Shorthand::expand( $widget_def );

        if ( empty( $expanded['id'] ) ) {
            $expanded['id'] = $this->generate_element_id();
        }

        if ( ! isset( $expanded['elements'] ) ) {
            $expanded['elements'] = [];
        }

        return $expanded;
    }

    /**
     * Check if array is a widget definition.
     *
     * @since 1.3.0
     * @param mixed $arr Array to check.
     * @return bool True if widget definition.
     */
    private function is_widget_definition( $arr ) {
        if ( ! is_array( $arr ) ) {
            return false;
        }

        if ( isset( $arr['widget_type'] ) || isset( $arr['widgetType'] ) ) {
            return true;
        }

        $shorthand_keys = [
            'heading', 'title', 'h1', 'h2', 'h3',
            'text', 'paragraph', 'content', 'editor',
            'button', 'btn', 'cta',
            'image', 'img', 'icon',
            'spacer', 'divider',
            'video', 'html', 'shortcode',
            'icon_box', 'icon_list', 'list',
            'counter', 'progress', 'rating',
            'social', 'alert', 'map',
        ];

        foreach ( $shorthand_keys as $key ) {
            if ( isset( $arr[ $key ] ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Count widgets in element tree.
     *
     * @since 1.3.0
     * @param array $element Element to count widgets in.
     * @return int Widget count.
     */
    private function count_widgets_recursive( $element ) {
        $count = 0;

        if ( ( $element['elType'] ?? '' ) === 'widget' ) {
            $count = 1;
        }

        if ( ! empty( $element['elements'] ) ) {
            foreach ( $element['elements'] as $child ) {
                $count += $this->count_widgets_recursive( $child );
            }
        }

        return $count;
    }

    /**
     * Count columns in section/container.
     *
     * @since 1.3.0
     * @param array $element Section or container element.
     * @return int Column count.
     */
    private function count_columns( $element ) {
        $count = 0;

        if ( empty( $element['elements'] ) ) {
            return 0;
        }

        foreach ( $element['elements'] as $child ) {
            $child_type = $child['elType'] ?? '';
            if ( $child_type === 'column' || $child_type === 'container' ) {
                $count++;
            }
        }

        return $count > 0 ? $count : 1;
    }
}
