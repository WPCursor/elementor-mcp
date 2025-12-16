<?php
/**
 * Streamline API Utility
 *
 * Handles communication with Streamline HQ REST API for icons,
 * illustrations, emojis, and design elements.
 *
 * @package ElementorMCP\Tools\Utils
 * @since 1.4.0
 */

namespace ElementorMCP\Tools\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Streamline API Utility Class
 *
 * Provides methods to search and retrieve design assets from Streamline.
 *
 * @since 1.4.0
 */
class Streamline_API {

    /**
     * API base URL.
     *
     * @var string
     */
    const API_BASE = 'https://public-api.streamlinehq.com/v1';

    /**
     * Default API key (shared for basic usage).
     *
     * @var string
     */
    const DEFAULT_API_KEY = 'fTn0JYAIaW3xwDs0.057757ad1c8bcfc8b2e3f47032d039eb';

    /**
     * Valid product types.
     *
     * @var array
     */
    const PRODUCT_TYPES = [ 'icons', 'illustrations', 'emojis', 'elements' ];

    /**
     * Valid product tiers.
     *
     * @var array
     */
    const PRODUCT_TIERS = [ 'all', 'free', 'premium' ];

    /**
     * Valid styles.
     *
     * @var array
     */
    const STYLES = [
        'line',
        'solid',
        'flat',
        'duo',
        'color',
        'hand-drawn',
        'outline',
        'filled',
        'sharp',
        'rounded',
        'bold',
        'light',
        'regular',
        'thin',
        'duotone',
        'gradient',
        'isometric',
        '3d',
        'animated',
    ];

    /**
     * Get configured API key.
     *
     * @since 1.4.0
     * @return string API key.
     */
    public static function get_api_key() {
        $api_key = get_option( 'elementor_mcp_streamline_api_key', '' );
        return ! empty( $api_key ) ? $api_key : self::DEFAULT_API_KEY;
    }

    /**
     * Set API key.
     *
     * @since 1.4.0
     * @param string $api_key API key.
     * @return bool Success.
     */
    public static function set_api_key( $api_key ) {
        return update_option( 'elementor_mcp_streamline_api_key', sanitize_text_field( $api_key ) );
    }

    /**
     * Check if using default API key.
     *
     * @since 1.4.0
     * @return bool True if using default key.
     */
    public static function is_using_default_key() {
        $api_key = get_option( 'elementor_mcp_streamline_api_key', '' );
        return empty( $api_key ) || $api_key === self::DEFAULT_API_KEY;
    }

    /**
     * Global search for assets.
     *
     * @since 1.4.0
     * @param string $product_type Product type (icons, illustrations, emojis, elements).
     * @param string $query        Search query.
     * @param array  $options      Optional parameters (offset, limit, productTier, style).
     * @return array|WP_Error Search results or error.
     */
    public static function search( $product_type, $query, $options = [] ) {
        if ( ! in_array( $product_type, self::PRODUCT_TYPES, true ) ) {
            return new \WP_Error(
                'invalid_product_type',
                'Invalid product type. Must be one of: ' . implode( ', ', self::PRODUCT_TYPES )
            );
        }

        $params = [
            'productType' => $product_type,
            'query'       => $query,
        ];

        // Add optional parameters
        if ( isset( $options['offset'] ) ) {
            $params['offset'] = absint( $options['offset'] );
        }

        if ( isset( $options['limit'] ) ) {
            $params['limit'] = min( 100, absint( $options['limit'] ) );
        }

        if ( isset( $options['productTier'] ) && in_array( $options['productTier'], self::PRODUCT_TIERS, true ) ) {
            $params['productTier'] = $options['productTier'];
        }

        if ( isset( $options['style'] ) && in_array( $options['style'], self::STYLES, true ) ) {
            $params['style'] = $options['style'];
        }

        return self::make_request( '/search/global', $params );
    }

    /**
     * Get asset details by ID.
     *
     * @since 1.4.0
     * @param string $asset_id   Asset ID.
     * @param string $family_slug Family slug.
     * @return array|WP_Error Asset details or error.
     */
    public static function get_asset( $asset_id, $family_slug ) {
        return self::make_request( '/assets/' . urlencode( $family_slug ) . '/' . urlencode( $asset_id ) );
    }

    /**
     * Get asset download URL.
     *
     * @since 1.4.0
     * @param string $asset_id   Asset ID.
     * @param string $family_slug Family slug.
     * @param string $format     Format (svg or png).
     * @param array  $options    Options for PNG (size, color).
     * @return array|WP_Error Download URL or error.
     */
    public static function get_download_url( $asset_id, $family_slug, $format = 'svg', $options = [] ) {
        $params = [
            'format' => $format,
        ];

        if ( $format === 'png' ) {
            if ( isset( $options['size'] ) ) {
                $params['size'] = absint( $options['size'] );
            }
            if ( isset( $options['color'] ) ) {
                $params['color'] = sanitize_hex_color_no_hash( $options['color'] );
            }
        }

        return self::make_request(
            '/assets/' . urlencode( $family_slug ) . '/' . urlencode( $asset_id ) . '/download',
            $params
        );
    }

    /**
     * List available families (icon sets).
     *
     * @since 1.4.0
     * @param string $product_type Product type filter.
     * @param array  $options      Optional parameters.
     * @return array|WP_Error Families list or error.
     */
    public static function list_families( $product_type = null, $options = [] ) {
        $params = [];

        if ( $product_type && in_array( $product_type, self::PRODUCT_TYPES, true ) ) {
            $params['productType'] = $product_type;
        }

        if ( isset( $options['offset'] ) ) {
            $params['offset'] = absint( $options['offset'] );
        }

        if ( isset( $options['limit'] ) ) {
            $params['limit'] = min( 100, absint( $options['limit'] ) );
        }

        return self::make_request( '/families', $params );
    }

    /**
     * Search within a specific family.
     *
     * @since 1.4.0
     * @param string $family_slug Family slug.
     * @param string $query       Search query.
     * @param array  $options     Optional parameters.
     * @return array|WP_Error Search results or error.
     */
    public static function search_family( $family_slug, $query, $options = [] ) {
        $params = [
            'query' => $query,
        ];

        if ( isset( $options['offset'] ) ) {
            $params['offset'] = absint( $options['offset'] );
        }

        if ( isset( $options['limit'] ) ) {
            $params['limit'] = min( 100, absint( $options['limit'] ) );
        }

        return self::make_request( '/families/' . urlencode( $family_slug ) . '/search', $params );
    }

    /**
     * Make API request.
     *
     * @since 1.4.0
     * @param string $endpoint API endpoint.
     * @param array  $params   Query parameters.
     * @param string $method   HTTP method.
     * @return array|WP_Error Response data or error.
     */
    private static function make_request( $endpoint, $params = [], $method = 'GET' ) {
        $url = self::API_BASE . $endpoint;

        if ( ! empty( $params ) && $method === 'GET' ) {
            $url = add_query_arg( $params, $url );
        }

        $args = [
            'method'  => $method,
            'timeout' => 30,
            'headers' => [
                'X-API-Key'    => self::get_api_key(),
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ];

        if ( ! empty( $params ) && $method === 'POST' ) {
            $args['body'] = wp_json_encode( $params );
        }

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = wp_remote_retrieve_body( $response );
        $data        = json_decode( $body, true );

        if ( $status_code === 401 ) {
            return new \WP_Error(
                'unauthorized',
                'Invalid or missing API key. Configure your Streamline API key.'
            );
        }

        if ( $status_code === 400 ) {
            $message = isset( $data['message'] ) ? $data['message'] : 'Bad request';
            return new \WP_Error( 'bad_request', $message );
        }

        if ( $status_code !== 200 ) {
            $message = isset( $data['message'] ) ? $data['message'] : 'API request failed';
            return new \WP_Error( 'api_error', $message . ' (HTTP ' . $status_code . ')' );
        }

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new \WP_Error( 'json_error', 'Failed to parse API response' );
        }

        return $data;
    }

    /**
     * Download asset and save to media library.
     *
     * @since 1.4.0
     * @param string $asset_id    Asset ID.
     * @param string $family_slug Family slug.
     * @param string $format      Format (svg or png).
     * @param array  $options     Options for download.
     * @return array|WP_Error Media attachment data or error.
     */
    public static function import_to_media_library( $asset_id, $family_slug, $format = 'svg', $options = [] ) {
        // Get download URL
        $download_result = self::get_download_url( $asset_id, $family_slug, $format, $options );

        if ( is_wp_error( $download_result ) ) {
            return $download_result;
        }

        if ( ! isset( $download_result['url'] ) ) {
            return new \WP_Error( 'no_download_url', 'Failed to get download URL' );
        }

        $download_url = $download_result['url'];

        // Download the file
        $temp_file = download_url( $download_url );

        if ( is_wp_error( $temp_file ) ) {
            return $temp_file;
        }

        // Prepare file for upload
        $filename = sanitize_file_name( $asset_id . '.' . $format );
        $file_array = [
            'name'     => $filename,
            'tmp_name' => $temp_file,
        ];

        // Import to media library
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = media_handle_sideload( $file_array, 0 );

        // Clean up temp file
        if ( file_exists( $temp_file ) ) {
            @unlink( $temp_file );
        }

        if ( is_wp_error( $attachment_id ) ) {
            return $attachment_id;
        }

        // Get attachment URL
        $attachment_url = wp_get_attachment_url( $attachment_id );

        return [
            'attachment_id'  => $attachment_id,
            'url'            => $attachment_url,
            'filename'       => $filename,
            'format'         => $format,
            'asset_id'       => $asset_id,
            'family_slug'    => $family_slug,
        ];
    }

    /**
     * Get valid styles.
     *
     * @since 1.4.0
     * @return array Valid styles.
     */
    public static function get_styles() {
        return self::STYLES;
    }

    /**
     * Get valid product types.
     *
     * @since 1.4.0
     * @return array Valid product types.
     */
    public static function get_product_types() {
        return self::PRODUCT_TYPES;
    }
}
