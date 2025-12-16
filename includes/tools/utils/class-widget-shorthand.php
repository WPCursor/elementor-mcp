<?php
/**
 * Widget Shorthand Utility
 *
 * Expands shorthand widget definitions to full Elementor widget format.
 * Allows simplified widget creation while maintaining full flexibility.
 *
 * @package ElementorMCP\Tools\Utils
 * @since 1.3.0
 */

namespace ElementorMCP\Tools\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Widget Shorthand Class
 *
 * Converts shorthand widget definitions to full Elementor-compatible structures.
 *
 * Supported shorthand formats:
 * - {"heading": "Title", "color": "#fff", "size": 48}
 * - {"button": "Click Me", "bg": "#000", "color": "#fff"}
 * - {"text": "<p>Content</p>", "align": "center"}
 * - {"image": "url", "width": 100}
 * - {"icon": "fas fa-star", "color": "#gold", "size": 40}
 * - {"widget_type": "...", "settings": {...}} (passthrough)
 *
 * @since 1.3.0
 */
class Widget_Shorthand {

    /**
     * Shorthand keys that map to widget types.
     *
     * @var array
     */
    private static $widget_keys = [
        'heading'     => 'heading',
        'title'       => 'heading',
        'h1'          => 'heading',
        'h2'          => 'heading',
        'h3'          => 'heading',
        'text'        => 'text-editor',
        'paragraph'   => 'text-editor',
        'content'     => 'text-editor',
        'editor'      => 'text-editor',
        'button'      => 'button',
        'btn'         => 'button',
        'cta'         => 'button',
        'image'       => 'image',
        'img'         => 'image',
        'icon'        => 'icon',
        'spacer'      => 'spacer',
        'divider'     => 'divider',
        'video'       => 'video',
        'html'        => 'html',
        'shortcode'   => 'shortcode',
        'google_maps' => 'google_maps',
        'map'         => 'google_maps',
        'form'        => 'form',
        'star_rating' => 'star-rating',
        'rating'      => 'star-rating',
        'progress'    => 'progress',
        'counter'     => 'counter',
        'countdown'   => 'countdown',
        'testimonial' => 'testimonial',
        'tabs'        => 'tabs',
        'accordion'   => 'accordion',
        'toggle'      => 'toggle',
        'social'      => 'social-icons',
        'social_icons'=> 'social-icons',
        'alert'       => 'alert',
        'icon_box'    => 'icon-box',
        'image_box'   => 'image-box',
        'icon_list'   => 'icon-list',
        'list'        => 'icon-list',
    ];

    /**
     * Expand a widget definition from shorthand to full format.
     *
     * @since 1.3.0
     * @param array $widget Widget definition (shorthand or full).
     * @return array Full Elementor widget structure.
     */
    public static function expand( $widget ) {
        // Already full format - passthrough
        if ( isset( $widget['widget_type'] ) || isset( $widget['widgetType'] ) ) {
            return self::normalize_full_widget( $widget );
        }

        // Detect shorthand type
        foreach ( self::$widget_keys as $key => $widget_type ) {
            if ( isset( $widget[ $key ] ) ) {
                return self::expand_shorthand( $widget_type, $key, $widget );
            }
        }

        // Unknown format - return as-is with warning
        return $widget;
    }

    /**
     * Expand multiple widgets.
     *
     * @since 1.3.0
     * @param array $widgets Array of widget definitions.
     * @return array Array of expanded widgets.
     */
    public static function expand_all( $widgets ) {
        if ( ! is_array( $widgets ) ) {
            return [];
        }

        return array_map( [ self::class, 'expand' ], $widgets );
    }

    /**
     * Normalize a full-format widget definition.
     *
     * @since 1.3.0
     * @param array $widget Widget definition.
     * @return array Normalized widget.
     */
    private static function normalize_full_widget( $widget ) {
        $widget_type = $widget['widget_type'] ?? $widget['widgetType'] ?? 'text-editor';
        $settings = $widget['settings'] ?? [];

        return [
            'elType'     => 'widget',
            'widgetType' => $widget_type,
            'settings'   => ! empty( $settings ) ? $settings : new \stdClass(),
            'elements'   => [],
        ];
    }

    /**
     * Expand shorthand widget to full format.
     *
     * @since 1.3.0
     * @param string $widget_type Elementor widget type.
     * @param string $key         Shorthand key used.
     * @param array  $widget      Shorthand widget definition.
     * @return array Full widget structure.
     */
    private static function expand_shorthand( $widget_type, $key, $widget ) {
        $value = $widget[ $key ];
        $settings = [];

        switch ( $widget_type ) {
            case 'heading':
                $settings = self::build_heading_settings( $value, $widget, $key );
                break;

            case 'text-editor':
                $settings = self::build_text_settings( $value, $widget );
                break;

            case 'button':
                $settings = self::build_button_settings( $value, $widget );
                break;

            case 'image':
                $settings = self::build_image_settings( $value, $widget );
                break;

            case 'icon':
                $settings = self::build_icon_settings( $value, $widget );
                break;

            case 'spacer':
                $settings = self::build_spacer_settings( $value, $widget );
                break;

            case 'divider':
                $settings = self::build_divider_settings( $value, $widget );
                break;

            case 'icon-box':
                $settings = self::build_icon_box_settings( $value, $widget );
                break;

            case 'icon-list':
                $settings = self::build_icon_list_settings( $value, $widget );
                break;

            case 'star-rating':
                $settings = self::build_rating_settings( $value, $widget );
                break;

            case 'counter':
                $settings = self::build_counter_settings( $value, $widget );
                break;

            case 'progress':
                $settings = self::build_progress_settings( $value, $widget );
                break;

            case 'video':
                $settings = self::build_video_settings( $value, $widget );
                break;

            case 'google_maps':
                $settings = self::build_map_settings( $value, $widget );
                break;

            case 'social-icons':
                $settings = self::build_social_settings( $value, $widget );
                break;

            case 'alert':
                $settings = self::build_alert_settings( $value, $widget );
                break;

            case 'html':
                $settings = [ 'html' => $value ];
                break;

            case 'shortcode':
                $settings = [ 'shortcode' => $value ];
                break;

            default:
                // Generic passthrough for unknown types
                $settings = is_array( $value ) ? $value : [];
                break;
        }

        // Apply any extra settings passed directly
        $settings = self::apply_extra_settings( $settings, $widget, $key );

        return [
            'elType'     => 'widget',
            'widgetType' => $widget_type,
            'settings'   => ! empty( $settings ) ? $settings : new \stdClass(),
            'elements'   => [],
        ];
    }

    /**
     * Build heading widget settings.
     *
     * @param string|array $value  The heading value.
     * @param array        $widget Full shorthand definition.
     * @param string       $key    The key used (heading, h1, h2, etc).
     * @return array Settings.
     */
    private static function build_heading_settings( $value, $widget, $key ) {
        $settings = [
            'title' => is_string( $value ) ? $value : ( $value['text'] ?? '' ),
        ];

        // Header size from key (h1, h2, h3) or explicit
        $tag_map = [ 'h1' => 'h1', 'h2' => 'h2', 'h3' => 'h3', 'title' => 'h1', 'heading' => 'h2' ];
        if ( isset( $widget['tag'] ) ) {
            $settings['header_size'] = $widget['tag'];
        } elseif ( isset( $tag_map[ $key ] ) ) {
            $settings['header_size'] = $tag_map[ $key ];
        }

        // Alignment
        if ( isset( $widget['align'] ) ) {
            $settings['align'] = $widget['align'];
        }

        // Color
        if ( isset( $widget['color'] ) ) {
            $settings['title_color'] = $widget['color'];
        }

        // Typography
        $has_typography = false;
        if ( isset( $widget['size'] ) ) {
            $settings['typography_font_size'] = self::parse_size( $widget['size'] );
            $has_typography = true;
        }
        if ( isset( $widget['weight'] ) ) {
            $settings['typography_font_weight'] = (string) $widget['weight'];
            $has_typography = true;
        }
        if ( isset( $widget['font'] ) ) {
            $settings['typography_font_family'] = $widget['font'];
            $has_typography = true;
        }
        if ( isset( $widget['line_height'] ) ) {
            $settings['typography_line_height'] = self::parse_size( $widget['line_height'], 'em' );
            $has_typography = true;
        }
        if ( isset( $widget['letter_spacing'] ) ) {
            $settings['typography_letter_spacing'] = self::parse_size( $widget['letter_spacing'] );
            $has_typography = true;
        }
        if ( isset( $widget['transform'] ) ) {
            $settings['typography_text_transform'] = $widget['transform'];
            $has_typography = true;
        }

        if ( $has_typography ) {
            $settings['typography_typography'] = 'custom';
        }

        return $settings;
    }

    /**
     * Build text-editor widget settings.
     *
     * @param string|array $value  The text value.
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_text_settings( $value, $widget ) {
        $text = is_string( $value ) ? $value : ( $value['content'] ?? '' );

        // Wrap in <p> if not already HTML
        if ( strpos( $text, '<' ) === false ) {
            $text = '<p>' . $text . '</p>';
        }

        // Apply inline styles
        $styles = [];
        if ( isset( $widget['color'] ) ) {
            $styles[] = 'color: ' . $widget['color'];
        }
        if ( isset( $widget['size'] ) ) {
            $size = is_numeric( $widget['size'] ) ? $widget['size'] . 'px' : $widget['size'];
            $styles[] = 'font-size: ' . $size;
        }
        if ( isset( $widget['align'] ) ) {
            $styles[] = 'text-align: ' . $widget['align'];
        }
        if ( isset( $widget['line_height'] ) ) {
            $styles[] = 'line-height: ' . $widget['line_height'];
        }

        if ( ! empty( $styles ) ) {
            $style_attr = implode( '; ', $styles );
            // Add style to first tag
            $text = preg_replace( '/^<(\w+)/', '<$1 style="' . $style_attr . '"', $text, 1 );
        }

        $settings = [ 'editor' => $text ];

        if ( isset( $widget['align'] ) ) {
            $settings['align'] = $widget['align'];
        }

        return $settings;
    }

    /**
     * Build button widget settings.
     *
     * @param string|array $value  The button value.
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_button_settings( $value, $widget ) {
        $settings = [
            'text' => is_string( $value ) ? $value : ( $value['text'] ?? 'Click Here' ),
        ];

        // Alignment
        if ( isset( $widget['align'] ) ) {
            $settings['align'] = $widget['align'];
        }

        // Size
        if ( isset( $widget['size'] ) ) {
            $size_map = [ 'xs' => 'xs', 'sm' => 'sm', 'md' => 'md', 'lg' => 'lg', 'xl' => 'xl' ];
            if ( isset( $size_map[ $widget['size'] ] ) ) {
                $settings['size'] = $size_map[ $widget['size'] ];
            }
        }

        // Colors
        if ( isset( $widget['bg'] ) || isset( $widget['background'] ) ) {
            $settings['background_color'] = $widget['bg'] ?? $widget['background'];
        }
        if ( isset( $widget['color'] ) ) {
            $settings['button_text_color'] = $widget['color'];
        }

        // Border radius
        if ( isset( $widget['radius'] ) ) {
            $settings['border_radius'] = self::parse_size( $widget['radius'] );
        }

        // Padding
        if ( isset( $widget['padding'] ) ) {
            $padding = self::parse_padding( $widget['padding'] );
            $settings['button_padding'] = $padding;
        }

        // Link
        if ( isset( $widget['link'] ) || isset( $widget['url'] ) ) {
            $url = $widget['link'] ?? $widget['url'];
            $settings['link'] = is_array( $url ) ? $url : [ 'url' => $url ];
        }

        // Icon
        if ( isset( $widget['icon'] ) ) {
            $settings['selected_icon'] = self::parse_icon( $widget['icon'] );
            $settings['icon_align'] = $widget['icon_position'] ?? 'left';
        }

        // Typography
        if ( isset( $widget['weight'] ) ) {
            $settings['typography_typography'] = 'custom';
            $settings['typography_font_weight'] = (string) $widget['weight'];
        }

        return $settings;
    }

    /**
     * Build image widget settings.
     *
     * @param string|array $value  The image value (URL or object).
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_image_settings( $value, $widget ) {
        $settings = [];

        if ( is_string( $value ) ) {
            $settings['image'] = [ 'url' => $value ];
        } elseif ( is_array( $value ) ) {
            $settings['image'] = $value;
        }

        // Size
        if ( isset( $widget['width'] ) ) {
            $settings['image_size'] = 'custom';
            $settings['image_custom_dimension'] = [
                'width'  => $widget['width'],
                'height' => $widget['height'] ?? '',
            ];
        }

        // Alignment
        if ( isset( $widget['align'] ) ) {
            $settings['align'] = $widget['align'];
        }

        // Link
        if ( isset( $widget['link'] ) || isset( $widget['url'] ) ) {
            $url = $widget['link'] ?? $widget['url'];
            $settings['link_to'] = 'custom';
            $settings['link'] = is_array( $url ) ? $url : [ 'url' => $url ];
        }

        // Border radius
        if ( isset( $widget['radius'] ) ) {
            $settings['image_border_radius'] = self::parse_dimensions( $widget['radius'] );
        }

        return $settings;
    }

    /**
     * Build icon widget settings.
     *
     * @param string|array $value  The icon value.
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_icon_settings( $value, $widget ) {
        $settings = [
            'selected_icon' => self::parse_icon( $value ),
        ];

        // Color
        if ( isset( $widget['color'] ) ) {
            $settings['primary_color'] = $widget['color'];
        }
        if ( isset( $widget['secondary_color'] ) ) {
            $settings['secondary_color'] = $widget['secondary_color'];
        }

        // Size
        if ( isset( $widget['size'] ) ) {
            $settings['icon_size'] = self::parse_size( $widget['size'] );
        }

        // Alignment
        if ( isset( $widget['align'] ) ) {
            $settings['align'] = $widget['align'];
        }

        // View (default, stacked, framed)
        if ( isset( $widget['view'] ) ) {
            $settings['view'] = $widget['view'];
        }

        // Shape (circle, square)
        if ( isset( $widget['shape'] ) ) {
            $settings['shape'] = $widget['shape'];
        }

        // Link
        if ( isset( $widget['link'] ) || isset( $widget['url'] ) ) {
            $url = $widget['link'] ?? $widget['url'];
            $settings['link'] = is_array( $url ) ? $url : [ 'url' => $url ];
        }

        return $settings;
    }

    /**
     * Build spacer widget settings.
     *
     * @param int|array $value  The spacer value (height).
     * @param array     $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_spacer_settings( $value, $widget ) {
        $height = is_numeric( $value ) ? $value : ( $widget['height'] ?? 50 );

        return [
            'space' => self::parse_size( $height ),
        ];
    }

    /**
     * Build divider widget settings.
     *
     * @param mixed $value  The divider value.
     * @param array $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_divider_settings( $value, $widget ) {
        $settings = [];

        // Style
        if ( isset( $widget['style'] ) ) {
            $settings['style'] = $widget['style']; // solid, double, dotted, dashed
        }

        // Color
        if ( isset( $widget['color'] ) ) {
            $settings['color'] = $widget['color'];
        }

        // Width
        if ( isset( $widget['width'] ) ) {
            $settings['width'] = self::parse_size( $widget['width'], '%' );
        }

        // Weight (thickness)
        if ( isset( $widget['weight'] ) || isset( $widget['thickness'] ) ) {
            $settings['weight'] = self::parse_size( $widget['weight'] ?? $widget['thickness'] );
        }

        // Alignment
        if ( isset( $widget['align'] ) ) {
            $settings['align'] = $widget['align'];
        }

        return $settings;
    }

    /**
     * Build icon-box widget settings.
     *
     * @param array $value  The icon-box value.
     * @param array $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_icon_box_settings( $value, $widget ) {
        $settings = [];

        if ( is_array( $value ) ) {
            if ( isset( $value['icon'] ) ) {
                $settings['selected_icon'] = self::parse_icon( $value['icon'] );
            }
            if ( isset( $value['title'] ) ) {
                $settings['title_text'] = $value['title'];
            }
            if ( isset( $value['description'] ) || isset( $value['text'] ) ) {
                $settings['description_text'] = $value['description'] ?? $value['text'];
            }
        }

        // Icon from widget level
        if ( isset( $widget['icon'] ) ) {
            $settings['selected_icon'] = self::parse_icon( $widget['icon'] );
        }

        // Colors
        if ( isset( $widget['icon_color'] ) ) {
            $settings['primary_color'] = $widget['icon_color'];
        }
        if ( isset( $widget['title_color'] ) ) {
            $settings['title_color'] = $widget['title_color'];
        }

        // Position
        if ( isset( $widget['position'] ) ) {
            $settings['position'] = $widget['position']; // left, top, right
        }

        return $settings;
    }

    /**
     * Build icon-list widget settings.
     *
     * @param array $value  The list items.
     * @param array $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_icon_list_settings( $value, $widget ) {
        $items = [];

        if ( is_array( $value ) ) {
            foreach ( $value as $item ) {
                if ( is_string( $item ) ) {
                    $items[] = [ 'text' => $item ];
                } elseif ( is_array( $item ) ) {
                    $list_item = [ 'text' => $item['text'] ?? $item['label'] ?? '' ];
                    if ( isset( $item['icon'] ) ) {
                        $list_item['selected_icon'] = self::parse_icon( $item['icon'] );
                    }
                    if ( isset( $item['link'] ) || isset( $item['url'] ) ) {
                        $url = $item['link'] ?? $item['url'];
                        $list_item['link'] = is_array( $url ) ? $url : [ 'url' => $url ];
                    }
                    $items[] = $list_item;
                }
            }
        }

        $settings = [ 'icon_list' => $items ];

        // Default icon for all items
        if ( isset( $widget['icon'] ) ) {
            $settings['selected_icon'] = self::parse_icon( $widget['icon'] );
        }

        // Colors
        if ( isset( $widget['color'] ) ) {
            $settings['icon_color'] = $widget['color'];
        }

        return $settings;
    }

    /**
     * Build star-rating widget settings.
     *
     * @param float|array $value  The rating value.
     * @param array       $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_rating_settings( $value, $widget ) {
        $settings = [
            'rating_scale' => $widget['scale'] ?? 5,
            'rating_value' => is_numeric( $value ) ? $value : ( $value['value'] ?? 5 ),
        ];

        if ( isset( $widget['color'] ) ) {
            $settings['star_color'] = $widget['color'];
        }

        if ( isset( $widget['size'] ) ) {
            $settings['star_size'] = self::parse_size( $widget['size'] );
        }

        return $settings;
    }

    /**
     * Build counter widget settings.
     *
     * @param int|array $value  The counter value.
     * @param array     $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_counter_settings( $value, $widget ) {
        $settings = [
            'ending_number' => is_numeric( $value ) ? $value : ( $value['number'] ?? 100 ),
        ];

        if ( isset( $widget['prefix'] ) ) {
            $settings['prefix'] = $widget['prefix'];
        }
        if ( isset( $widget['suffix'] ) ) {
            $settings['suffix'] = $widget['suffix'];
        }
        if ( isset( $widget['title'] ) ) {
            $settings['title'] = $widget['title'];
        }
        if ( isset( $widget['duration'] ) ) {
            $settings['duration'] = $widget['duration'];
        }

        return $settings;
    }

    /**
     * Build progress widget settings.
     *
     * @param int|array $value  The progress value.
     * @param array     $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_progress_settings( $value, $widget ) {
        $settings = [
            'percent' => is_numeric( $value ) ? $value : ( $value['percent'] ?? 50 ),
        ];

        if ( isset( $widget['title'] ) ) {
            $settings['title'] = $widget['title'];
        }
        if ( isset( $widget['color'] ) ) {
            $settings['bar_color'] = $widget['color'];
        }
        if ( isset( $widget['bg'] ) ) {
            $settings['bar_bg_color'] = $widget['bg'];
        }

        return $settings;
    }

    /**
     * Build video widget settings.
     *
     * @param string|array $value  The video URL.
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_video_settings( $value, $widget ) {
        $url = is_string( $value ) ? $value : ( $value['url'] ?? '' );

        $settings = [];

        // Detect video type
        if ( strpos( $url, 'youtube' ) !== false || strpos( $url, 'youtu.be' ) !== false ) {
            $settings['video_type'] = 'youtube';
            $settings['youtube_url'] = $url;
        } elseif ( strpos( $url, 'vimeo' ) !== false ) {
            $settings['video_type'] = 'vimeo';
            $settings['vimeo_url'] = $url;
        } else {
            $settings['video_type'] = 'hosted';
            $settings['hosted_url'] = [ 'url' => $url ];
        }

        if ( isset( $widget['autoplay'] ) ) {
            $settings['autoplay'] = $widget['autoplay'] ? 'yes' : '';
        }
        if ( isset( $widget['mute'] ) ) {
            $settings['mute'] = $widget['mute'] ? 'yes' : '';
        }
        if ( isset( $widget['loop'] ) ) {
            $settings['loop'] = $widget['loop'] ? 'yes' : '';
        }

        return $settings;
    }

    /**
     * Build google maps widget settings.
     *
     * @param string|array $value  The address or coordinates.
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_map_settings( $value, $widget ) {
        $settings = [
            'address' => is_string( $value ) ? $value : ( $value['address'] ?? '' ),
        ];

        if ( isset( $widget['zoom'] ) ) {
            $settings['zoom'] = self::parse_size( $widget['zoom'] );
        }
        if ( isset( $widget['height'] ) ) {
            $settings['height'] = self::parse_size( $widget['height'] );
        }

        return $settings;
    }

    /**
     * Build social-icons widget settings.
     *
     * @param array $value  The social links.
     * @param array $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_social_settings( $value, $widget ) {
        $items = [];

        if ( is_array( $value ) ) {
            foreach ( $value as $platform => $url ) {
                if ( is_string( $platform ) && is_string( $url ) ) {
                    $items[] = [
                        'social_icon' => self::parse_icon( 'fab fa-' . strtolower( $platform ) ),
                        'link'        => [ 'url' => $url ],
                    ];
                } elseif ( is_array( $url ) ) {
                    $items[] = [
                        'social_icon' => self::parse_icon( $url['icon'] ?? 'fab fa-' . strtolower( $platform ) ),
                        'link'        => [ 'url' => $url['url'] ?? '' ],
                    ];
                }
            }
        }

        $settings = [ 'social_icon_list' => $items ];

        if ( isset( $widget['shape'] ) ) {
            $settings['shape'] = $widget['shape']; // rounded, square, circle
        }
        if ( isset( $widget['color'] ) ) {
            $settings['icon_color'] = $widget['color'];
        }

        return $settings;
    }

    /**
     * Build alert widget settings.
     *
     * @param string|array $value  The alert message.
     * @param array        $widget Full shorthand definition.
     * @return array Settings.
     */
    private static function build_alert_settings( $value, $widget ) {
        $settings = [
            'alert_description' => is_string( $value ) ? $value : ( $value['message'] ?? '' ),
        ];

        if ( isset( $widget['title'] ) ) {
            $settings['alert_title'] = $widget['title'];
        }
        if ( isset( $widget['type'] ) ) {
            $settings['alert_type'] = $widget['type']; // info, success, warning, danger
        }
        if ( isset( $widget['dismiss'] ) ) {
            $settings['show_dismiss'] = $widget['dismiss'] ? 'show' : '';
        }

        return $settings;
    }

    /**
     * Apply extra settings that weren't handled by specific builders.
     *
     * @param array  $settings Built settings.
     * @param array  $widget   Original widget definition.
     * @param string $key      The shorthand key used.
     * @return array Merged settings.
     */
    private static function apply_extra_settings( $settings, $widget, $key ) {
        // List of keys to skip (already processed or meta)
        $skip_keys = [
            $key, 'widget_type', 'widgetType', 'settings',
            'color', 'bg', 'background', 'size', 'weight', 'font',
            'align', 'radius', 'padding', 'margin', 'link', 'url',
            'icon', 'tag', 'transform', 'line_height', 'letter_spacing',
            'width', 'height', 'scale', 'prefix', 'suffix', 'title',
            'duration', 'percent', 'autoplay', 'mute', 'loop', 'zoom',
            'shape', 'dismiss', 'type', 'position', 'icon_color',
            'title_color', 'secondary_color', 'view', 'icon_position',
            'thickness',
        ];

        // Apply any remaining settings directly
        foreach ( $widget as $wkey => $wvalue ) {
            if ( ! in_array( $wkey, $skip_keys, true ) ) {
                $settings[ $wkey ] = $wvalue;
            }
        }

        return $settings;
    }

    /**
     * Parse a size value into Elementor format.
     *
     * @param mixed  $value        Size value (number or string like "50px").
     * @param string $default_unit Default unit if not specified.
     * @return array Size array with size and unit.
     */
    public static function parse_size( $value, $default_unit = 'px' ) {
        if ( is_array( $value ) && isset( $value['size'] ) ) {
            return $value;
        }

        if ( is_numeric( $value ) ) {
            return [
                'size' => (float) $value,
                'unit' => $default_unit,
            ];
        }

        // Parse string like "50px", "2em", "100%"
        if ( preg_match( '/^([\d.]+)\s*(px|em|rem|%|vh|vw)?$/i', (string) $value, $matches ) ) {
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
     * Parse padding/margin value.
     *
     * @param mixed $value Padding value.
     * @return array Elementor padding format.
     */
    public static function parse_padding( $value ) {
        if ( is_array( $value ) && isset( $value['top'] ) ) {
            return $value; // Already in format
        }

        $unit = 'px';
        $isLinked = false;

        if ( is_numeric( $value ) ) {
            // Single value - all sides
            return [
                'top'      => (string) $value,
                'right'    => (string) $value,
                'bottom'   => (string) $value,
                'left'     => (string) $value,
                'unit'     => $unit,
                'isLinked' => true,
            ];
        }

        if ( is_array( $value ) ) {
            $count = count( $value );
            if ( $count === 2 ) {
                // [vertical, horizontal]
                return [
                    'top'      => (string) $value[0],
                    'right'    => (string) $value[1],
                    'bottom'   => (string) $value[0],
                    'left'     => (string) $value[1],
                    'unit'     => $unit,
                    'isLinked' => false,
                ];
            } elseif ( $count === 4 ) {
                // [top, right, bottom, left]
                return [
                    'top'      => (string) $value[0],
                    'right'    => (string) $value[1],
                    'bottom'   => (string) $value[2],
                    'left'     => (string) $value[3],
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
            'unit'     => $unit,
            'isLinked' => true,
        ];
    }

    /**
     * Parse dimensions (for border-radius, etc).
     *
     * @param mixed $value Dimension value.
     * @return array Elementor dimensions format.
     */
    public static function parse_dimensions( $value ) {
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

        return self::parse_padding( $value );
    }

    /**
     * Parse icon value into Elementor format.
     *
     * @param string|array $value Icon value.
     * @return array Elementor icon format.
     */
    public static function parse_icon( $value ) {
        if ( is_array( $value ) && isset( $value['value'] ) ) {
            return $value; // Already in format
        }

        if ( is_string( $value ) ) {
            // Detect library from prefix
            $library = 'fa-solid';
            if ( strpos( $value, 'fab ' ) === 0 || strpos( $value, 'fa-brands' ) !== false ) {
                $library = 'fa-brands';
            } elseif ( strpos( $value, 'far ' ) === 0 || strpos( $value, 'fa-regular' ) !== false ) {
                $library = 'fa-regular';
            } elseif ( strpos( $value, 'fas ' ) === 0 || strpos( $value, 'fa-solid' ) !== false ) {
                $library = 'fa-solid';
            }

            return [
                'value'   => $value,
                'library' => $library,
            ];
        }

        return [
            'value'   => '',
            'library' => 'fa-solid',
        ];
    }
}
