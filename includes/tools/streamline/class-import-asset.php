<?php
/**
 * Streamline Import Asset Tool
 *
 * Download and import Streamline assets to WordPress media library.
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
 * Import Asset Tool Class
 *
 * Downloads assets from Streamline and imports to media library.
 *
 * @since 1.4.0
 */
class Import_Asset extends Base_Tool {

    /**
     * Get tool name.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_name() {
        return 'streamline_import';
    }

    /**
     * Get tool description.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_description() {
        return 'Import a Streamline icon/illustration/emoji to WordPress media library. Returns attachment ID and URL for use in Elementor widgets.';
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
                'asset_id' => [
                    'type'        => 'string',
                    'description' => 'Asset ID from search results',
                ],
                'family' => [
                    'type'        => 'string',
                    'description' => 'Family slug from search results',
                ],
                'format' => [
                    'type'        => 'string',
                    'description' => 'Download format',
                    'enum'        => [ 'svg', 'png' ],
                    'default'     => 'svg',
                ],
                'size' => [
                    'type'        => 'integer',
                    'description' => 'PNG size in pixels (only for PNG format)',
                    'default'     => 128,
                    'minimum'     => 16,
                    'maximum'     => 1024,
                ],
                'color' => [
                    'type'        => 'string',
                    'description' => 'Color for PNG (hex without #, e.g., "FF0000" for red)',
                ],
            ],
            'required' => [ 'asset_id', 'family' ],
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
        if ( empty( $args['asset_id'] ) ) {
            return $this->format_error( 'asset_id is required', 'missing_asset_id' );
        }

        if ( empty( $args['family'] ) ) {
            return $this->format_error( 'family is required', 'missing_family' );
        }

        $asset_id = sanitize_text_field( $args['asset_id'] );
        $family   = sanitize_text_field( $args['family'] );
        $format   = isset( $args['format'] ) ? $args['format'] : 'svg';

        $options = [];

        if ( $format === 'png' ) {
            if ( isset( $args['size'] ) ) {
                $options['size'] = min( 1024, max( 16, absint( $args['size'] ) ) );
            }
            if ( isset( $args['color'] ) ) {
                $options['color'] = preg_replace( '/[^a-fA-F0-9]/', '', $args['color'] );
            }
        }

        $result = Streamline_API::import_to_media_library( $asset_id, $family, $format, $options );

        if ( is_wp_error( $result ) ) {
            return $this->format_error( $result->get_error_message(), $result->get_error_code() );
        }

        return $this->format_success(
            [
                'attachment_id' => $result['attachment_id'],
                'url'           => $result['url'],
                'filename'      => $result['filename'],
                'format'        => $result['format'],
                'asset_id'      => $result['asset_id'],
                'family'        => $result['family_slug'],
                'usage'         => [
                    'elementor_image' => [
                        'url' => $result['url'],
                        'id'  => $result['attachment_id'],
                    ],
                    'html' => '<img src="' . esc_attr( $result['url'] ) . '" alt="Streamline asset" />',
                ],
            ],
            'Imported ' . $result['filename'] . ' to media library (ID: ' . $result['attachment_id'] . ')'
        );
    }
}
