<?php
/**
 * Add Section to Page Tool (Enhanced)
 *
 * Simplified tool for adding complete section structures to a page.
 * Supports shorthand notation for widgets, styles, and column layouts.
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
 * Add Section to Page Tool Class
 *
 * A powerful tool for quickly adding sections or containers
 * to Elementor pages with shorthand notation support.
 *
 * Features:
 * - Widget shorthand: {"heading": "Title", "color": "#fff"}
 * - Style shorthand: padding: [60, 30], background: "#000"
 * - Column shortcuts: columns: 3 or columns: [33, 33, 34]
 * - Multi-column widgets: widgets: [[col1], [col2], [col3]]
 *
 * @since 1.3.0
 */
class Add_Section_To_Page extends Base_Tool {

    use Element_Operations;

    /**
     * Get tool name.
     *
     * @since 1.2.0
     * @return string
     */
    public function get_name() {
        return 'elementor_add_section_to_page';
    }

    /**
     * Get tool title.
     *
     * @since 1.2.0
     * @return string
     */
    public function get_title() {
        return 'Add Section to Page';
    }

    /**
     * Get tool description.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_description() {
        return 'Add sections/containers to a page with shorthand support. ' .
               'Widget shorthand: {"heading": "Title", "size": 48, "color": "#fff"} or {"button": "Click", "bg": "#000"}. ' .
               'Style shorthand: padding: [60, 30], gap: 20, background: "#fff" or {"gradient": ["#000", "#333"]}. ' .
               'Column shortcuts: columns: 3 creates 3 equal columns, columns: [60, 40] creates 60/40 split. ' .
               'Multi-column widgets: widgets: [[heading1, text1], [heading2, text2]] distributes to columns.';
    }

    /**
     * Get tool category.
     *
     * @since 1.2.0
     * @return string
     */
    public function get_category() {
        return 'elementor';
    }

    /**
     * Get tool keywords.
     *
     * @since 1.2.0
     * @return array
     */
    public function get_keywords() {
        return [ 'add', 'section', 'container', 'page', 'root', 'insert', 'shorthand', 'quick' ];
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
                    'description' => 'The post ID to add the section to',
                    'minimum'     => 1,
                ],
                'section' => [
                    'type'        => 'object',
                    'description' => 'Complete section structure (use this OR other shorthand params). Passthrough to Elementor.',
                ],
                'position' => [
                    'type'        => 'integer',
                    'description' => 'Position in page (0 = top, -1 = bottom). Default: -1',
                    'default'     => -1,
                ],

                // Shorthand parameters
                'direction' => [
                    'type'        => 'string',
                    'description' => 'Flex direction: row | column. Default: column',
                    'enum'        => [ 'row', 'column' ],
                    'default'     => 'column',
                ],
                'justify' => [
                    'type'        => 'string',
                    'description' => 'Justify content: start | center | end | between | around | evenly',
                    'default'     => 'flex-start',
                ],
                'align' => [
                    'type'        => 'string',
                    'description' => 'Align items: start | center | end | stretch',
                    'default'     => 'stretch',
                ],
                'gap' => [
                    'type'        => [ 'integer', 'string', 'object' ],
                    'description' => 'Gap between items. Number (px), string "20px", or {size, unit}',
                ],
                'padding' => [
                    'type'        => [ 'integer', 'array', 'object' ],
                    'description' => 'Padding: 20 (all), [20, 30] (v,h), [t,r,b,l], or {top,right,bottom,left,unit}',
                ],
                'margin' => [
                    'type'        => [ 'integer', 'array', 'object' ],
                    'description' => 'Margin: same format as padding',
                ],
                'min_height' => [
                    'type'        => [ 'integer', 'string', 'object' ],
                    'description' => 'Min height: 400, "100vh", or {size, unit}',
                ],
                'background' => [
                    'type'        => [ 'string', 'object' ],
                    'description' => 'Background: "#fff", {"gradient": ["#000","#333"], "angle": 135}, {"image": "url"}',
                ],
                'border_radius' => [
                    'type'        => [ 'integer', 'array' ],
                    'description' => 'Border radius: 15 or [tl, tr, br, bl]',
                ],
                'shadow' => [
                    'type'        => [ 'boolean', 'string', 'object' ],
                    'description' => 'Box shadow: true, "sm"|"md"|"lg"|"xl", or {x, y, blur, spread, color}',
                ],

                // Column shortcuts
                'columns' => [
                    'type'        => [ 'integer', 'array' ],
                    'description' => 'Column layout: 3 (equal columns) or [33, 33, 34] (percentages). Creates nested containers.',
                ],
                'column_settings' => [
                    'type'        => 'object',
                    'description' => 'Default settings applied to all columns (background, padding, shadow, etc.)',
                ],

                // Widgets
                'widgets' => [
                    'type'        => 'array',
                    'description' => 'Widgets array. Flat array for single column, nested arrays for multi-column: [[col1 widgets], [col2 widgets]]. ' .
                                   'Shorthand: {"heading": "Title"}, {"button": "Click", "bg": "#000"}, {"text": "<p>...</p>"}, {"icon": "fas fa-star"}',
                ],

                // Settings passthrough
                'settings' => [
                    'type'        => 'object',
                    'description' => 'Additional raw Elementor settings to merge',
                ],
            ],
            'required' => [ 'post_id' ],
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

        $post_id  = absint( $args['post_id'] );
        $position = isset( $args['position'] ) ? intval( $args['position'] ) : -1;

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

        try {
            // Build section element
            if ( isset( $args['section'] ) && ! empty( $args['section'] ) ) {
                // Passthrough mode - use provided structure
                $section_element = $this->normalize_section( $args['section'] );
            } else {
                // Build from shorthand parameters
                $section_element = $this->build_section_from_shorthand( $args );
            }

            // Validate section type
            $el_type = $section_element['elType'] ?? '';
            if ( ! in_array( $el_type, [ 'section', 'container' ], true ) ) {
                return $this->format_error(
                    sprintf( 'Root element must be section or container, got "%s"', $el_type ),
                    'invalid_element_type'
                );
            }

            // Get document
            $document = $this->get_document( $post_id );
            if ( ! $document ) {
                return $this->format_error( 'Document not found', 'document_not_found' );
            }

            // Get current elements
            $elements = $document->get_elements_data();
            if ( ! is_array( $elements ) ) {
                $elements = [];
            }

            // Insert section at position
            if ( $position < 0 || $position >= count( $elements ) ) {
                $elements[] = $section_element;
                $final_position = count( $elements ) - 1;
            } elseif ( $position === 0 ) {
                array_unshift( $elements, $section_element );
                $final_position = 0;
            } else {
                array_splice( $elements, $position, 0, [ $section_element ] );
                $final_position = $position;
            }

            // Save document
            $save_result = $this->save_document_and_invalidate( $document, $elements, $post_id );

            if ( is_wp_error( $save_result ) ) {
                return $this->format_error(
                    'Failed to save document: ' . $save_result->get_error_message(),
                    'save_failed'
                );
            }

            // Count stats
            $widget_count = $this->count_widgets_recursive( $section_element );
            $column_count = $this->count_columns( $section_element );

            return $this->format_success(
                [
                    'section_id'     => $section_element['id'],
                    'section_type'   => $el_type,
                    'position'       => $final_position,
                    'total_sections' => count( $elements ),
                    'columns_added'  => $column_count,
                    'widgets_added'  => $widget_count,
                    'section'        => $section_element,
                ],
                sprintf(
                    'Added %s with %d column(s) and %d widget(s) at position %d',
                    $el_type,
                    $column_count,
                    $widget_count,
                    $final_position
                )
            );

        } catch ( \Exception $e ) {
            return $this->format_error(
                'Failed to add section: ' . $e->getMessage(),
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
                // Equal columns: columns: 3
                $is_multi_column = true;
                $width = round( 100 / (int) $columns, 2 );
                $column_widths = array_fill( 0, (int) $columns, $width );
            } elseif ( is_array( $columns ) && count( $columns ) > 1 ) {
                // Custom widths: columns: [33, 33, 34]
                $is_multi_column = true;
                $column_widths = $columns;
            }
        } elseif ( is_array( $widgets ) && ! empty( $widgets ) && isset( $widgets[0] ) && is_array( $widgets[0] ) ) {
            // Check if widgets is nested array (multi-column)
            $first = $widgets[0];
            // If first element has widget structure, it's a flat array
            // If first element is an array without widget keys, it's multi-column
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
            // Set parent to row direction for columns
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
            // Boxed content width helps columns display properly
            if ( ! isset( $settings['content_width'] ) ) {
                $settings['content_width'] = 'boxed';
            }

            // Build column containers
            $num_columns = count( $column_widths );

            // Calculate gap adjustment if gap is set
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

                // Get widgets for this column
                $col_widgets = [];
                if ( is_array( $widgets ) && isset( $widgets[ $i ] ) && is_array( $widgets[ $i ] ) ) {
                    if ( $this->is_widget_definition( $widgets[ $i ] ) ) {
                        // Single widget in this column slot
                        $col_widgets = [ $widgets[ $i ] ];
                    } else {
                        // Array of widgets for this column
                        $col_widgets = $widgets[ $i ];
                    }
                }

                $elements[] = $this->build_column_container( $col_width, $col_widgets, $column_settings, $num_columns, $gap_size );
            }
        } else {
            // Single column - widgets go directly in container
            if ( ! empty( $widgets ) ) {
                foreach ( $widgets as $widget_def ) {
                    $elements[] = $this->expand_and_build_widget( $widget_def );
                }
            }

            // Default to column direction if not set
            if ( ! isset( $settings['flex_direction'] ) ) {
                $settings['flex_direction'] = 'column';
            }
        }

        // Create section container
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
     * @param int   $num_columns      Total number of columns (for flex-grow calculation).
     * @param float $gap_size         Gap size in pixels (for width adjustment).
     * @return array Column container element.
     */
    private function build_column_container( $width, $widgets, $default_settings = [], $num_columns = 1, $gap_size = 0 ) {
        // Start with default settings
        $settings = [];

        // Apply default column settings
        if ( ! empty( $default_settings ) ) {
            $settings = Style_Shorthand::build_container_settings( $default_settings );
        }

        // Use flex-grow for equal columns, adjusted width for custom splits
        $is_equal_columns = true;
        if ( $num_columns > 1 ) {
            $equal_width = round( 100 / $num_columns, 2 );
            $is_equal_columns = ( abs( $width - $equal_width ) < 1 ); // Within 1% = equal
        }

        if ( $is_equal_columns && $num_columns > 1 ) {
            // Use flex-grow for equal columns - handles gaps automatically
            $settings['flex_grow'] = '1';
            $settings['flex_basis'] = '0';
            $settings['flex_shrink'] = '1';
        } else {
            // Custom width split - adjust for gaps
            $settings['flex_size'] = 'none';

            // If there's a gap, we need to account for it
            if ( $gap_size > 0 && $num_columns > 1 ) {
                // Calculate how much to reduce each column
                // Total gap space = (num_columns - 1) * gap_size
                // Each column loses: total_gap / num_columns (distributed evenly)
                $total_gap_px = ( $num_columns - 1 ) * $gap_size;

                // Reduce width proportionally
                // If original is 25%, and we have 75px of gaps over 4 columns
                // Each column loses about 18.75px worth of %
                // Simpler: just reduce by a flat amount based on gap count
                $adjusted_width = $width - ( ( $num_columns - 1 ) * 1.5 ); // ~1.5% per gap
                $adjusted_width = max( $adjusted_width, 10 ); // Minimum 10%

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

        // Default to column direction for content inside
        if ( ! isset( $settings['flex_direction'] ) ) {
            $settings['flex_direction'] = 'column';
        }

        // Build widgets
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
     * @param array $widget_def Widget definition (shorthand or full).
     * @return array Widget element.
     */
    private function expand_and_build_widget( $widget_def ) {
        // Use Widget_Shorthand to expand
        $expanded = Widget_Shorthand::expand( $widget_def );

        // Ensure ID
        if ( empty( $expanded['id'] ) ) {
            $expanded['id'] = $this->generate_element_id();
        }

        // Ensure elements array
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

        // Check for full format
        if ( isset( $arr['widget_type'] ) || isset( $arr['widgetType'] ) ) {
            return true;
        }

        // Check for shorthand keys
        $shorthand_keys = [
            'heading', 'title', 'h1', 'h2', 'h3',
            'text', 'paragraph', 'content', 'editor',
            'button', 'btn', 'cta',
            'image', 'img',
            'icon',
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
     * Normalize section structure and ensure IDs exist.
     *
     * @since 1.2.0
     * @param array $section Section data.
     * @return array Normalized section.
     */
    private function normalize_section( $section ) {
        if ( empty( $section['id'] ) ) {
            $section['id'] = $this->generate_element_id();
        }

        if ( empty( $section['elType'] ) ) {
            $section['elType'] = 'container';
        }

        if ( ! isset( $section['settings'] ) ) {
            $section['settings'] = new \stdClass();
        }

        if ( ! isset( $section['elements'] ) ) {
            $section['elements'] = [];
        }

        $section['elements'] = array_map(
            [ $this, 'normalize_element_recursive' ],
            $section['elements']
        );

        return $section;
    }

    /**
     * Recursively normalize an element.
     *
     * @since 1.2.0
     * @param array $element Element data.
     * @return array Normalized element.
     */
    private function normalize_element_recursive( $element ) {
        if ( empty( $element['id'] ) ) {
            $element['id'] = $this->generate_element_id();
        }

        if ( ! isset( $element['settings'] ) ) {
            $element['settings'] = new \stdClass();
        }

        if ( ! empty( $element['elements'] ) ) {
            $element['elements'] = array_map(
                [ $this, 'normalize_element_recursive' ],
                $element['elements']
            );
        } elseif ( ! isset( $element['elements'] ) ) {
            $element['elements'] = [];
        }

        return $element;
    }

    /**
     * Count widgets in element tree.
     *
     * @since 1.2.0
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
     * @since 1.2.0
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

        // If no columns/containers, it's a single-column layout
        return $count > 0 ? $count : 1;
    }
}
