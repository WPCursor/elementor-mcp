<?php
/**
 * Style Shorthand Utility
 *
 * Expands shorthand style definitions to full Elementor format.
 * Handles padding, margin, gap, background, and other common styles.
 *
 * @package ElementorMCP\Tools\Utils
 * @since 1.3.0
 */

namespace ElementorMCP\Tools\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Style Shorthand Class
 *
 * Converts shorthand style definitions to full Elementor-compatible structures.
 *
 * Supported shorthand formats:
 * - padding: 20 | [20, 30] | [20, 30, 20, 30]
 * - margin: same as padding
 * - gap: 20 | "20px"
 * - background: "#fff" | {"color": "#fff", "gradient": [...]}
 * - border_radius: 15 | [15, 15, 15, 15]
 * - min_height: 100 | "100vh"
 * - width: 100 | "50%"
 *
 * Responsive shorthand:
 * - padding: {desktop: 20, tablet: 15, mobile: 10}
 * - Any property can have device-specific values
 *
 * Global colors/fonts:
 * - color: "global:primary" => references global color
 * - font: "global:primary" => references global font
 *
 * @since 1.3.0
 */
class Style_Shorthand {

    /**
     * Responsive device suffixes (Elementor breakpoint keys).
     *
     * @var array
     */
    const DEVICE_SUFFIXES = [
        'desktop' => '',           // Desktop is default (no suffix)
        'tablet'  => '_tablet',
        'mobile'  => '_mobile',
        'tablet_extra' => '_tablet_extra',
        'mobile_extra' => '_mobile_extra',
        'laptop'  => '_laptop',
        'widescreen' => '_widescreen',
    ];

    /**
     * Properties that support responsive values.
     *
     * @var array
     */
    const RESPONSIVE_PROPERTIES = [
        'padding', 'margin', 'gap', 'flex_gap',
        'min_height', 'max_width', 'width', 'height',
        'border_radius', 'font_size', 'line_height',
    ];

    /**
     * Expand all shorthand styles in a settings object.
     *
     * @since 1.3.0
     * @param array $settings Settings with potential shorthand values.
     * @return array Expanded settings.
     */
    public static function expand_all( $settings ) {
        if ( empty( $settings ) || ! is_array( $settings ) ) {
            return $settings;
        }

        $expanded = [];

        foreach ( $settings as $key => $value ) {
            $expanded_values = self::expand_setting( $key, $value );
            $expanded = array_merge( $expanded, $expanded_values );
        }

        return $expanded;
    }

    /**
     * Expand a single setting.
     *
     * @since 1.3.0
     * @param string $key   Setting key.
     * @param mixed  $value Setting value.
     * @return array Expanded key-value pairs.
     */
    public static function expand_setting( $key, $value ) {
        // Check for responsive value format: {desktop: x, tablet: y, mobile: z}
        if ( self::is_responsive_value( $value ) ) {
            return self::expand_responsive_setting( $key, $value );
        }

        // Check for global color/font reference: "global:primary"
        if ( is_string( $value ) && strpos( $value, 'global:' ) === 0 ) {
            return self::expand_global_reference( $key, $value );
        }

        switch ( $key ) {
            case 'padding':
                return [ 'padding' => self::parse_spacing( $value ) ];

            case 'margin':
                return [ 'margin' => self::parse_spacing( $value ) ];

            case 'gap':
            case 'flex_gap':
                return [ 'flex_gap' => self::parse_gap( $value ) ];

            case 'min_height':
                return [ 'min_height' => self::parse_size( $value, 'px' ) ];

            case 'max_width':
                return [ 'max_width' => self::parse_size( $value, 'px' ) ];

            case 'width':
                return self::parse_width( $value );

            case 'height':
                return [ 'height' => self::parse_size( $value, 'px' ) ];

            case 'background':
            case 'bg':
                return self::parse_background( $value );

            case 'border_radius':
            case 'radius':
                return [ 'border_radius' => self::parse_border_radius( $value ) ];

            case 'shadow':
            case 'box_shadow':
                return self::parse_box_shadow( $value );

            case 'border':
                return self::parse_border( $value );

            case 'direction':
            case 'flex_direction':
                return [ 'flex_direction' => $value ];

            case 'justify':
            case 'flex_justify_content':
                return [ 'flex_justify_content' => self::normalize_flex_value( $value ) ];

            case 'align':
            case 'flex_align_items':
                return [ 'flex_align_items' => self::normalize_flex_value( $value ) ];

            case 'wrap':
            case 'flex_wrap':
                return [ 'flex_wrap' => $value ];

            case 'content_width':
                if ( in_array( $value, [ 'boxed', 'full' ], true ) ) {
                    return [ 'content_width' => $value ];
                }
                return [ 'content_width' => 'boxed', 'boxed_width' => self::parse_size( $value, 'px' ) ];

            case 'z_index':
                return [ 'z_index' => (int) $value ];

            case 'overflow':
                return [ 'overflow' => $value ];

            case 'css_classes':
            case 'css_class':
            case 'class':
                return [ 'css_classes' => $value ];

            case 'css_id':
            case 'id':
                return [ '_element_id' => $value ];

            case 'animation':
                return self::parse_animation( $value );

            default:
                return [ $key => $value ];
        }
    }

    /**
     * Parse spacing value (padding/margin).
     *
     * @since 1.3.0
     * @param mixed  $value Spacing value.
     * @param string $unit  Default unit.
     * @return array Elementor spacing format.
     */
    public static function parse_spacing( $value, $unit = 'px' ) {
        // Already in Elementor format
        if ( is_array( $value ) && isset( $value['top'] ) ) {
            return $value;
        }

        // Single value - all sides
        if ( is_numeric( $value ) ) {
            return [
                'top'      => (string) $value,
                'right'    => (string) $value,
                'bottom'   => (string) $value,
                'left'     => (string) $value,
                'unit'     => $unit,
                'isLinked' => true,
            ];
        }

        // String with unit like "20px"
        if ( is_string( $value ) && preg_match( '/^([\d.]+)\s*(px|em|rem|%|vh|vw)?$/i', $value, $matches ) ) {
            $num = $matches[1];
            $unit = ! empty( $matches[2] ) ? strtolower( $matches[2] ) : 'px';
            return [
                'top'      => $num,
                'right'    => $num,
                'bottom'   => $num,
                'left'     => $num,
                'unit'     => $unit,
                'isLinked' => true,
            ];
        }

        // Array shorthand
        if ( is_array( $value ) ) {
            $count = count( $value );

            // Check if first element has a unit
            $first = reset( $value );
            if ( is_string( $first ) && preg_match( '/(px|em|rem|%|vh|vw)$/i', $first, $matches ) ) {
                $unit = strtolower( $matches[1] );
            }

            // Parse each value to number
            $values = array_map( function( $v ) {
                if ( is_numeric( $v ) ) {
                    return (string) $v;
                }
                return preg_replace( '/[^\d.]/', '', (string) $v );
            }, $value );

            if ( $count === 2 ) {
                // [vertical, horizontal]
                return [
                    'top'      => $values[0],
                    'right'    => $values[1],
                    'bottom'   => $values[0],
                    'left'     => $values[1],
                    'unit'     => $unit,
                    'isLinked' => false,
                ];
            } elseif ( $count === 4 ) {
                // [top, right, bottom, left]
                return [
                    'top'      => $values[0],
                    'right'    => $values[1],
                    'bottom'   => $values[2],
                    'left'     => $values[3],
                    'unit'     => $unit,
                    'isLinked' => false,
                ];
            } elseif ( $count === 1 ) {
                return [
                    'top'      => $values[0],
                    'right'    => $values[0],
                    'bottom'   => $values[0],
                    'left'     => $values[0],
                    'unit'     => $unit,
                    'isLinked' => true,
                ];
            }
        }

        return [
            'top'      => '0',
            'right'    => '0',
            'bottom'   => '0',
            'left'     => '0',
            'unit'     => $unit,
            'isLinked' => true,
        ];
    }

    /**
     * Parse gap value.
     *
     * @since 1.3.0
     * @param mixed $value Gap value.
     * @return array Elementor gap format.
     */
    public static function parse_gap( $value ) {
        // Already in format
        if ( is_array( $value ) && isset( $value['size'] ) ) {
            if ( ! isset( $value['isLinked'] ) ) {
                $value['isLinked'] = true;
            }
            return $value;
        }

        $size = self::parse_size( $value, 'px' );
        $size['isLinked'] = true;

        return $size;
    }

    /**
     * Parse size value.
     *
     * @since 1.3.0
     * @param mixed  $value        Size value.
     * @param string $default_unit Default unit.
     * @return array Elementor size format.
     */
    public static function parse_size( $value, $default_unit = 'px' ) {
        // Already in format
        if ( is_array( $value ) && isset( $value['size'] ) ) {
            return $value;
        }

        // Numeric value
        if ( is_numeric( $value ) ) {
            return [
                'size' => (float) $value,
                'unit' => $default_unit,
            ];
        }

        // String with unit
        if ( is_string( $value ) && preg_match( '/^([\d.]+)\s*(px|em|rem|%|vh|vw)?$/i', $value, $matches ) ) {
            return [
                'size' => (float) $matches[1],
                'unit' => ! empty( $matches[2] ) ? strtolower( $matches[2] ) : $default_unit,
            ];
        }

        return [
            'size' => 0,
            'unit' => $default_unit,
        ];
    }

    /**
     * Parse width value.
     *
     * @since 1.3.0
     * @param mixed $value Width value.
     * @return array Settings array.
     */
    public static function parse_width( $value ) {
        // String values like "full" or "boxed"
        if ( $value === 'full' ) {
            return [ 'content_width' => 'full' ];
        }

        if ( $value === 'boxed' ) {
            return [ 'content_width' => 'boxed' ];
        }

        // Numeric or size string
        $size = self::parse_size( $value, '%' );

        return [
            'flex_size' => 'none',
            'width'     => $size,
        ];
    }

    /**
     * Parse background value.
     *
     * @since 1.3.0
     * @param mixed $value Background value.
     * @return array Settings array.
     */
    public static function parse_background( $value ) {
        // Simple color string
        if ( is_string( $value ) && ( strpos( $value, '#' ) === 0 || strpos( $value, 'rgb' ) === 0 ) ) {
            return [
                'background_background' => 'classic',
                'background_color'      => $value,
            ];
        }

        // Already settings object
        if ( ! is_array( $value ) ) {
            return [];
        }

        $settings = [];

        // Gradient
        if ( isset( $value['gradient'] ) ) {
            $gradient = $value['gradient'];
            $settings['background_background'] = 'gradient';

            if ( is_array( $gradient ) && count( $gradient ) >= 2 ) {
                $settings['background_color'] = $gradient[0];
                $settings['background_color_b'] = $gradient[1];
                $settings['background_gradient_type'] = $value['gradient_type'] ?? 'linear';
                if ( isset( $value['angle'] ) ) {
                    $settings['background_gradient_angle'] = self::parse_size( $value['angle'], 'deg' );
                }
            }
        }
        // Simple color
        elseif ( isset( $value['color'] ) ) {
            $settings['background_background'] = $value['type'] ?? 'classic';
            $settings['background_color'] = $value['color'];
        }
        // Image
        elseif ( isset( $value['image'] ) ) {
            $settings['background_background'] = 'classic';
            $settings['background_image'] = is_array( $value['image'] )
                ? $value['image']
                : [ 'url' => $value['image'] ];

            if ( isset( $value['position'] ) ) {
                $settings['background_position'] = $value['position'];
            }
            if ( isset( $value['size'] ) ) {
                $settings['background_size'] = $value['size'];
            }
            if ( isset( $value['repeat'] ) ) {
                $settings['background_repeat'] = $value['repeat'];
            }
        }
        // Video
        elseif ( isset( $value['video'] ) ) {
            $settings['background_background'] = 'video';
            $settings['background_video_link'] = $value['video'];
        }
        // Type specified
        elseif ( isset( $value['type'] ) ) {
            $settings['background_background'] = $value['type'];
            // Copy other background settings
            foreach ( $value as $k => $v ) {
                if ( $k !== 'type' ) {
                    $settings[ 'background_' . $k ] = $v;
                }
            }
        }

        return $settings;
    }

    /**
     * Parse border radius value.
     *
     * @since 1.3.0
     * @param mixed $value Border radius value.
     * @return array Elementor border radius format.
     */
    public static function parse_border_radius( $value ) {
        // Already in format
        if ( is_array( $value ) && isset( $value['top'] ) ) {
            return $value;
        }

        // Single value
        if ( is_numeric( $value ) ) {
            return [
                'top'      => (string) $value,
                'right'    => (string) $value,
                'bottom'   => (string) $value,
                'left'     => (string) $value,
                'unit'     => 'px',
                'isLinked' => true,
            ];
        }

        // Parse size string
        if ( is_string( $value ) ) {
            $parsed = self::parse_size( $value, 'px' );
            return [
                'top'      => (string) $parsed['size'],
                'right'    => (string) $parsed['size'],
                'bottom'   => (string) $parsed['size'],
                'left'     => (string) $parsed['size'],
                'unit'     => $parsed['unit'],
                'isLinked' => true,
            ];
        }

        // Array of values
        if ( is_array( $value ) ) {
            $count = count( $value );
            $unit = 'px';

            $values = array_map( function( $v ) {
                return is_numeric( $v ) ? (string) $v : preg_replace( '/[^\d.]/', '', (string) $v );
            }, $value );

            if ( $count === 4 ) {
                return [
                    'top'      => $values[0],
                    'right'    => $values[1],
                    'bottom'   => $values[2],
                    'left'     => $values[3],
                    'unit'     => $unit,
                    'isLinked' => false,
                ];
            }
        }

        return [
            'top'      => '0',
            'right'    => '0',
            'bottom'   => '0',
            'left'     => '0',
            'unit'     => 'px',
            'isLinked' => true,
        ];
    }

    /**
     * Parse box shadow value.
     *
     * @since 1.3.0
     * @param mixed $value Box shadow value.
     * @return array Settings array.
     */
    public static function parse_box_shadow( $value ) {
        // Boolean true = default shadow
        if ( $value === true ) {
            return [
                'box_shadow_box_shadow_type' => 'yes',
                'box_shadow_box_shadow'      => [
                    'horizontal' => 0,
                    'vertical'   => 10,
                    'blur'       => 40,
                    'spread'     => 0,
                    'color'      => 'rgba(0,0,0,0.1)',
                ],
            ];
        }

        // Boolean false = no shadow
        if ( $value === false ) {
            return [
                'box_shadow_box_shadow_type' => '',
            ];
        }

        // Preset string
        if ( is_string( $value ) ) {
            $presets = [
                'sm'    => [ 0, 2, 8, 0, 'rgba(0,0,0,0.08)' ],
                'md'    => [ 0, 4, 16, 0, 'rgba(0,0,0,0.1)' ],
                'lg'    => [ 0, 10, 40, 0, 'rgba(0,0,0,0.1)' ],
                'xl'    => [ 0, 20, 60, 0, 'rgba(0,0,0,0.15)' ],
                'inner' => [ 0, 2, 8, 0, 'rgba(0,0,0,0.1)' ],
            ];

            if ( isset( $presets[ $value ] ) ) {
                $p = $presets[ $value ];
                return [
                    'box_shadow_box_shadow_type' => 'yes',
                    'box_shadow_box_shadow'      => [
                        'horizontal' => $p[0],
                        'vertical'   => $p[1],
                        'blur'       => $p[2],
                        'spread'     => $p[3],
                        'color'      => $p[4],
                        'position'   => $value === 'inner' ? 'inset' : '',
                    ],
                ];
            }
        }

        // Object format
        if ( is_array( $value ) ) {
            return [
                'box_shadow_box_shadow_type' => 'yes',
                'box_shadow_box_shadow'      => [
                    'horizontal' => $value['horizontal'] ?? $value['x'] ?? 0,
                    'vertical'   => $value['vertical'] ?? $value['y'] ?? 10,
                    'blur'       => $value['blur'] ?? 40,
                    'spread'     => $value['spread'] ?? 0,
                    'color'      => $value['color'] ?? 'rgba(0,0,0,0.1)',
                    'position'   => $value['position'] ?? ( isset( $value['inset'] ) && $value['inset'] ? 'inset' : '' ),
                ],
            ];
        }

        return [];
    }

    /**
     * Parse border value.
     *
     * @since 1.3.0
     * @param mixed $value Border value.
     * @return array Settings array.
     */
    public static function parse_border( $value ) {
        // Simple width number
        if ( is_numeric( $value ) ) {
            return [
                'border_border' => 'solid',
                'border_width'  => [
                    'top'      => (string) $value,
                    'right'    => (string) $value,
                    'bottom'   => (string) $value,
                    'left'     => (string) $value,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
            ];
        }

        // Object format
        if ( is_array( $value ) ) {
            $settings = [];

            if ( isset( $value['style'] ) || isset( $value['type'] ) ) {
                $settings['border_border'] = $value['style'] ?? $value['type'];
            } else {
                $settings['border_border'] = 'solid';
            }

            if ( isset( $value['width'] ) ) {
                $settings['border_width'] = self::parse_spacing( $value['width'] );
            }

            if ( isset( $value['color'] ) ) {
                $settings['border_color'] = $value['color'];
            }

            return $settings;
        }

        return [];
    }

    /**
     * Parse animation value.
     *
     * @since 1.3.0
     * @param mixed $value Animation value.
     * @return array Settings array.
     */
    public static function parse_animation( $value ) {
        // Simple animation name
        if ( is_string( $value ) ) {
            return [
                '_animation' => $value,
            ];
        }

        // Object with options
        if ( is_array( $value ) ) {
            $settings = [];

            if ( isset( $value['name'] ) || isset( $value['type'] ) ) {
                $settings['_animation'] = $value['name'] ?? $value['type'];
            }
            if ( isset( $value['duration'] ) ) {
                $settings['_animation_duration'] = $value['duration'];
            }
            if ( isset( $value['delay'] ) ) {
                $settings['_animation_delay'] = $value['delay'];
            }

            return $settings;
        }

        return [];
    }

    /**
     * Normalize flex alignment value.
     *
     * @since 1.3.0
     * @param string $value Flex value.
     * @return string Normalized value.
     */
    public static function normalize_flex_value( $value ) {
        $map = [
            'start'   => 'flex-start',
            'end'     => 'flex-end',
            'center'  => 'center',
            'between' => 'space-between',
            'around'  => 'space-around',
            'evenly'  => 'space-evenly',
            'stretch' => 'stretch',
        ];

        return $map[ $value ] ?? $value;
    }

    /**
     * Build container settings from shorthand.
     *
     * @since 1.3.0
     * @param array $args Shorthand arguments.
     * @return array Elementor container settings.
     */
    public static function build_container_settings( $args ) {
        $settings = [];

        // Direction
        if ( isset( $args['direction'] ) ) {
            $settings['flex_direction'] = $args['direction'];
        }

        // Justify
        if ( isset( $args['justify'] ) ) {
            $settings['flex_justify_content'] = self::normalize_flex_value( $args['justify'] );
        }

        // Align
        if ( isset( $args['align'] ) ) {
            $settings['flex_align_items'] = self::normalize_flex_value( $args['align'] );
        }

        // Wrap
        if ( isset( $args['wrap'] ) ) {
            $settings['flex_wrap'] = $args['wrap'];
        }

        // Gap
        if ( isset( $args['gap'] ) ) {
            $settings['flex_gap'] = self::parse_gap( $args['gap'] );
        }

        // Width
        if ( isset( $args['width'] ) ) {
            if ( $args['width'] === 'full' ) {
                $settings['content_width'] = 'full';
            } elseif ( $args['width'] === 'boxed' ) {
                $settings['content_width'] = 'boxed';
            } else {
                $settings['flex_size'] = 'none';
                $settings['width'] = self::parse_size( $args['width'], '%' );
            }
        }

        // Content width
        if ( isset( $args['content_width'] ) ) {
            if ( in_array( $args['content_width'], [ 'boxed', 'full' ], true ) ) {
                $settings['content_width'] = $args['content_width'];
            }
        }

        // Min height
        if ( isset( $args['min_height'] ) ) {
            $settings['min_height'] = self::parse_size( $args['min_height'], 'px' );
        }

        // Padding
        if ( isset( $args['padding'] ) ) {
            $settings['padding'] = self::parse_spacing( $args['padding'] );
        }

        // Margin
        if ( isset( $args['margin'] ) ) {
            $settings['margin'] = self::parse_spacing( $args['margin'] );
        }

        // Background
        if ( isset( $args['background'] ) || isset( $args['bg'] ) ) {
            $bg_settings = self::parse_background( $args['background'] ?? $args['bg'] );
            $settings = array_merge( $settings, $bg_settings );
        }

        // Border radius
        if ( isset( $args['border_radius'] ) || isset( $args['radius'] ) ) {
            $settings['border_radius'] = self::parse_border_radius( $args['border_radius'] ?? $args['radius'] );
        }

        // Box shadow
        if ( isset( $args['shadow'] ) || isset( $args['box_shadow'] ) ) {
            $shadow_settings = self::parse_box_shadow( $args['shadow'] ?? $args['box_shadow'] );
            $settings = array_merge( $settings, $shadow_settings );
        }

        // Border
        if ( isset( $args['border'] ) ) {
            $border_settings = self::parse_border( $args['border'] );
            $settings = array_merge( $settings, $border_settings );
        }

        // Z-index
        if ( isset( $args['z_index'] ) ) {
            $settings['z_index'] = (int) $args['z_index'];
        }

        // CSS classes
        if ( isset( $args['class'] ) || isset( $args['css_class'] ) ) {
            $settings['css_classes'] = $args['class'] ?? $args['css_class'];
        }

        // Element ID
        if ( isset( $args['id'] ) || isset( $args['css_id'] ) ) {
            $settings['_element_id'] = $args['id'] ?? $args['css_id'];
        }

        // Animation
        if ( isset( $args['animation'] ) ) {
            $anim_settings = self::parse_animation( $args['animation'] );
            $settings = array_merge( $settings, $anim_settings );
        }

        return $settings;
    }

    /**
     * Check if value is a responsive format.
     *
     * Responsive format: {desktop: x, tablet: y, mobile: z}
     *
     * @since 1.3.0
     * @param mixed $value Value to check.
     * @return bool True if responsive format.
     */
    public static function is_responsive_value( $value ) {
        if ( ! is_array( $value ) ) {
            return false;
        }

        // Check for device keys
        $device_keys = array_keys( self::DEVICE_SUFFIXES );
        foreach ( $device_keys as $device ) {
            if ( isset( $value[ $device ] ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Expand responsive setting to device-specific keys.
     *
     * Input: padding => {desktop: 20, tablet: 15, mobile: 10}
     * Output: padding => 20, padding_tablet => 15, padding_mobile => 10
     *
     * @since 1.3.0
     * @param string $key   Base setting key.
     * @param array  $value Responsive values by device.
     * @return array Expanded settings with device suffixes.
     */
    public static function expand_responsive_setting( $key, $value ) {
        $expanded = [];

        foreach ( self::DEVICE_SUFFIXES as $device => $suffix ) {
            if ( isset( $value[ $device ] ) ) {
                $device_key = $key . $suffix;

                // Parse the value based on key type
                $parsed = self::parse_value_for_key( $key, $value[ $device ] );

                if ( is_array( $parsed ) && count( $parsed ) === 1 ) {
                    // Single key-value, use the value
                    $expanded[ $device_key ] = reset( $parsed );
                } else {
                    $expanded[ $device_key ] = $parsed;
                }
            }
        }

        return $expanded;
    }

    /**
     * Parse a value based on its key type.
     *
     * @since 1.3.0
     * @param string $key   Setting key.
     * @param mixed  $value Value to parse.
     * @return mixed Parsed value.
     */
    private static function parse_value_for_key( $key, $value ) {
        switch ( $key ) {
            case 'padding':
            case 'margin':
                return self::parse_spacing( $value );

            case 'gap':
            case 'flex_gap':
                return self::parse_gap( $value );

            case 'min_height':
            case 'max_width':
            case 'height':
            case 'font_size':
            case 'line_height':
                return self::parse_size( $value );

            case 'width':
                $parsed = self::parse_width( $value );
                return $parsed['width'] ?? self::parse_size( $value, '%' );

            case 'border_radius':
                return self::parse_border_radius( $value );

            default:
                return $value;
        }
    }

    /**
     * Expand global color/font reference.
     *
     * Input: color => "global:primary"
     * Output: __globals__ => {color: "globals/colors?id=primary"}
     *
     * @since 1.3.0
     * @param string $key   Setting key.
     * @param string $value Global reference string.
     * @return array Settings with __globals__ reference.
     */
    public static function expand_global_reference( $key, $value ) {
        // Extract global ID from "global:primary"
        $global_id = substr( $value, 7 ); // Remove "global:" prefix

        // Determine if this is a color or typography reference
        $color_keys = [
            'color', 'background_color', 'title_color', 'text_color',
            'button_text_color', 'border_color', 'icon_color',
        ];

        $typography_keys = [
            'typography', 'font', 'typography_font_family',
        ];

        $result = [];

        if ( in_array( $key, $color_keys, true ) || strpos( $key, 'color' ) !== false ) {
            // Color global reference
            $result['__globals__'] = [
                $key => 'globals/colors?id=' . $global_id,
            ];
        } elseif ( in_array( $key, $typography_keys, true ) ) {
            // Typography global reference
            $result['__globals__'] = [
                'typography_typography' => 'globals/typography?id=' . $global_id,
            ];
            $result['typography_typography'] = 'custom';
        } else {
            // Generic - assume color
            $result['__globals__'] = [
                $key => 'globals/colors?id=' . $global_id,
            ];
        }

        return $result;
    }

    /**
     * Parse a color value, handling global references.
     *
     * @since 1.3.0
     * @param string $value Color value or global reference.
     * @param string $key   Setting key for the color.
     * @return array Settings array.
     */
    public static function parse_color( $value, $key = 'color' ) {
        // Check for global reference
        if ( is_string( $value ) && strpos( $value, 'global:' ) === 0 ) {
            return self::expand_global_reference( $key, $value );
        }

        // Regular color value
        return [ $key => $value ];
    }
}
