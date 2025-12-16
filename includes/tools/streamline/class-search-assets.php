<?php
/**
 * Streamline Search Assets Tool
 *
 * Search for icons, illustrations, emojis, and elements from Streamline.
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
 * Search Assets Tool Class
 *
 * Searches Streamline's library for design assets.
 *
 * @since 1.4.0
 */
class Search_Assets extends Base_Tool {

    /**
     * Get tool name.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_name() {
        return 'streamline_search';
    }

    /**
     * Get tool description.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_description() {
        return 'Search Streamline for icons, illustrations, emojis, or elements. Returns matching assets with preview URLs. Pre-configured API key included.';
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
                'type' => [
                    'type'        => 'string',
                    'description' => 'Type of assets to search',
                    'enum'        => [ 'icons', 'illustrations', 'emojis', 'elements' ],
                    'default'     => 'icons',
                ],
                'query' => [
                    'type'        => 'string',
                    'description' => 'Search term (e.g., "arrow", "home", "user", "shopping cart")',
                ],
                'style' => [
                    'type'        => 'string',
                    'description' => 'Filter by style (line, solid, flat, duo, color, hand-drawn, outline, filled, etc.)',
                    'enum'        => Streamline_API::STYLES,
                ],
                'tier' => [
                    'type'        => 'string',
                    'description' => 'Filter by pricing tier',
                    'enum'        => [ 'all', 'free', 'premium' ],
                    'default'     => 'all',
                ],
                'limit' => [
                    'type'        => 'integer',
                    'description' => 'Maximum results to return (1-100)',
                    'default'     => 20,
                    'minimum'     => 1,
                    'maximum'     => 100,
                ],
                'offset' => [
                    'type'        => 'integer',
                    'description' => 'Number of results to skip (for pagination)',
                    'default'     => 0,
                    'minimum'     => 0,
                ],
            ],
            'required' => [ 'query' ],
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
        $type   = isset( $args['type'] ) ? $args['type'] : 'icons';
        $query  = isset( $args['query'] ) ? sanitize_text_field( $args['query'] ) : '';

        if ( empty( $query ) ) {
            return $this->format_error( 'Search query is required', 'missing_query' );
        }

        $options = [];

        if ( isset( $args['style'] ) ) {
            $options['style'] = $args['style'];
        }

        if ( isset( $args['tier'] ) ) {
            $options['productTier'] = $args['tier'];
        }

        if ( isset( $args['limit'] ) ) {
            $options['limit'] = min( 100, max( 1, absint( $args['limit'] ) ) );
        } else {
            $options['limit'] = 20;
        }

        if ( isset( $args['offset'] ) ) {
            $options['offset'] = absint( $args['offset'] );
        }

        $result = Streamline_API::search( $type, $query, $options );

        if ( is_wp_error( $result ) ) {
            return $this->format_error( $result->get_error_message(), $result->get_error_code() );
        }

        // Format results for easier consumption
        $assets = [];
        $items = isset( $result['data'] ) ? $result['data'] : ( isset( $result['items'] ) ? $result['items'] : [] );

        foreach ( $items as $item ) {
            $asset = [
                'id'          => isset( $item['id'] ) ? $item['id'] : null,
                'name'        => isset( $item['name'] ) ? $item['name'] : null,
                'family'      => isset( $item['familySlug'] ) ? $item['familySlug'] : ( isset( $item['family'] ) ? $item['family'] : null ),
                'family_name' => isset( $item['familyName'] ) ? $item['familyName'] : null,
                'style'       => isset( $item['style'] ) ? $item['style'] : null,
                'tier'        => isset( $item['productTier'] ) ? $item['productTier'] : null,
            ];

            // Include preview URL if available
            if ( isset( $item['previewUrl'] ) ) {
                $asset['preview_url'] = $item['previewUrl'];
            } elseif ( isset( $item['preview'] ) ) {
                $asset['preview_url'] = $item['preview'];
            }

            // Include SVG URL if available
            if ( isset( $item['svgUrl'] ) ) {
                $asset['svg_url'] = $item['svgUrl'];
            }

            $assets[] = $asset;
        }

        $pagination = [
            'total'   => isset( $result['total'] ) ? $result['total'] : count( $assets ),
            'offset'  => isset( $result['offset'] ) ? $result['offset'] : $options['offset'],
            'limit'   => isset( $result['limit'] ) ? $result['limit'] : $options['limit'],
            'hasMore' => isset( $result['hasMore'] ) ? $result['hasMore'] : false,
        ];

        return $this->format_success(
            [
                'type'       => $type,
                'query'      => $query,
                'count'      => count( $assets ),
                'pagination' => $pagination,
                'assets'     => $assets,
            ],
            sprintf( 'Found %d %s for "%s"', count( $assets ), $type, $query )
        );
    }
}
