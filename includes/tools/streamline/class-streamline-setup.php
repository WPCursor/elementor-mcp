<?php
/**
 * Streamline Setup Tool
 *
 * Configure Streamline API settings and check status.
 *
 * @package ElementorMCP\Tools\Streamline
 * @since 1.4.0
 */

namespace ElementorMCP\Tools\Streamline;

use ElementorMCP\Tools\Base_Tool;
use ElementorMCP\Tools\Utils\Streamline_API;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Streamline Setup Tool Class
 *
 * Manages Streamline API configuration.
 *
 * @since 1.4.0
 */
class Streamline_Setup extends Base_Tool {

    /**
     * Get tool name.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_name() {
        return 'streamline_setup';
    }

    /**
     * Get tool description.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_description() {
        return 'Check or configure Streamline API. Pre-configured with default API key - ready to use immediately for icons, illustrations, emojis.';
    }

    /**
     * Get input schema.
     *
     * @since 1.4.0
     * @return array
     */
    public function get_input_schema() {
        return [
            'type'       => 'object',
            'properties' => [
                'action' => [
                    'type'        => 'string',
                    'description' => 'Action: "check" status, "configure" API key, "styles" list available styles, "types" list asset types',
                    'enum'        => [ 'check', 'configure', 'styles', 'types' ],
                    'default'     => 'check',
                ],
                'api_key' => [
                    'type'        => 'string',
                    'description' => 'Your Streamline API key (for configure action)',
                ],
            ],
            'required' => [],
        ];
    }

    /**
     * Execute the tool.
     *
     * @since 1.4.0
     * @param array $args Tool arguments.
     * @return array Result.
     */
    public function execute( $args ) {
        $action = isset( $args['action'] ) ? $args['action'] : 'check';

        switch ( $action ) {
            case 'configure':
                return $this->handle_configure( $args );

            case 'styles':
                return $this->handle_styles();

            case 'types':
                return $this->handle_types();

            case 'check':
            default:
                return $this->handle_check();
        }
    }

    /**
     * Handle check action.
     *
     * @since 1.4.0
     * @return array Result.
     */
    private function handle_check() {
        $is_default = Streamline_API::is_using_default_key();

        $response = [
            'ready'      => true,
            'is_default' => $is_default,
            'features'   => [
                'search_icons'        => true,
                'search_illustrations' => true,
                'search_emojis'       => true,
                'search_elements'     => true,
                'import_to_media'     => true,
            ],
        ];

        if ( $is_default ) {
            $response['note'] = 'Using shared default API key. Configure your own key for higher limits.';
        }

        $message = $is_default
            ? 'Streamline ready (using default API key)'
            : 'Streamline ready with custom API key';

        return $this->format_success( $response, $message );
    }

    /**
     * Handle configure action.
     *
     * @since 1.4.0
     * @param array $args Arguments.
     * @return array Result.
     */
    private function handle_configure( $args ) {
        if ( empty( $args['api_key'] ) ) {
            return $this->format_error(
                'api_key is required. Get your key from Streamline dashboard.',
                'missing_api_key'
            );
        }

        $api_key = sanitize_text_field( $args['api_key'] );
        $success = Streamline_API::set_api_key( $api_key );

        if ( ! $success ) {
            return $this->format_error( 'Failed to save API key', 'save_failed' );
        }

        return $this->format_success(
            [
                'configured' => true,
                'is_default' => false,
            ],
            'Streamline API key configured successfully'
        );
    }

    /**
     * Handle styles action.
     *
     * @since 1.4.0
     * @return array Result.
     */
    private function handle_styles() {
        $styles = Streamline_API::get_styles();

        return $this->format_success(
            [
                'styles' => $styles,
                'usage'  => 'Use style parameter in streamline_search to filter by style',
            ],
            count( $styles ) . ' styles available'
        );
    }

    /**
     * Handle types action.
     *
     * @since 1.4.0
     * @return array Result.
     */
    private function handle_types() {
        $types = Streamline_API::get_product_types();

        $descriptions = [
            'icons'         => 'Vector icons for UI, navigation, and general use',
            'illustrations' => 'Detailed illustrations for marketing and content',
            'emojis'        => 'Emoji-style graphics for messaging and social',
            'elements'      => 'Design elements like shapes, patterns, backgrounds',
        ];

        $type_list = [];
        foreach ( $types as $type ) {
            $type_list[] = [
                'type'        => $type,
                'description' => $descriptions[ $type ] ?? '',
            ];
        }

        return $this->format_success(
            [
                'types' => $type_list,
                'usage' => 'Use type parameter in streamline_search to specify asset type',
            ],
            count( $types ) . ' asset types available'
        );
    }
}
