<?php
/**
 * Screenshot Capture Utility
 *
 * Handles page screenshot capture using external APIs.
 * Works on any hosting environment - no Node.js required.
 *
 * @package ElementorMCP\Tools\Utils
 * @since 1.3.0
 */

namespace ElementorMCP\Tools\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Screenshot Capture Utility Class
 *
 * Provides methods to capture full-page screenshots using external APIs.
 * Supports multiple providers: screenshotone, apiflash, screenshotlayer.
 *
 * @since 1.3.0
 */
class Screenshot_Capture {

    /**
     * Default viewport presets.
     *
     * @var array
     */
    const VIEWPORTS = [
        'mobile'  => [
            'width'  => 375,
            'height' => 812,
        ],
        'tablet'  => [
            'width'  => 768,
            'height' => 1024,
        ],
        'desktop' => [
            'width'  => 1920,
            'height' => 1080,
        ],
    ];

    /**
     * Supported API providers.
     *
     * @var array
     */
    const PROVIDERS = [
        'screenshotone' => [
            'name'     => 'ScreenshotOne',
            'base_url' => 'https://api.screenshotone.com/take',
            'free_tier' => '100 screenshots/month',
            'docs'     => 'https://screenshotone.com/docs/',
        ],
        'apiflash' => [
            'name'     => 'ApiFlash',
            'base_url' => 'https://api.apiflash.com/v1/urltoimage',
            'free_tier' => '100 screenshots/month',
            'docs'     => 'https://apiflash.com/documentation',
        ],
        'screenshotlayer' => [
            'name'     => 'Screenshotlayer',
            'base_url' => 'http://api.screenshotlayer.com/api/capture',
            'free_tier' => '100 screenshots/month',
            'docs'     => 'https://screenshotlayer.com/documentation',
        ],
        'screenshotmachine' => [
            'name'     => 'ScreenshotMachine',
            'base_url' => 'https://api.screenshotmachine.com',
            'free_tier' => '100 screenshots/month',
            'docs'     => 'https://www.screenshotmachine.com/api.php',
        ],
    ];

    /**
     * Screenshots output directory.
     *
     * @var string
     */
    private static $output_dir;

    /**
     * Initialize paths.
     *
     * @since 1.3.0
     * @return void
     */
    private static function init_paths() {
        if ( ! self::$output_dir ) {
            $upload_dir       = wp_upload_dir();
            self::$output_dir = $upload_dir['basedir'] . '/elementor-mcp-screenshots';
        }
    }

    /**
     * Default provider settings.
     */
    const DEFAULT_PROVIDER = 'screenshotone';
    const DEFAULT_API_KEY  = 'SmOLv7YUvYmmcg';

    /**
     * Get configured provider settings.
     *
     * @since 1.3.0
     * @return array Provider configuration.
     */
    public static function get_provider_config() {
        $provider = get_option( 'elementor_mcp_screenshot_provider', '' );
        $api_key  = get_option( 'elementor_mcp_screenshot_api_key', '' );

        // Use defaults if not configured
        if ( empty( $provider ) ) {
            $provider = self::DEFAULT_PROVIDER;
        }
        if ( empty( $api_key ) ) {
            $api_key = self::DEFAULT_API_KEY;
        }

        return [
            'provider'   => $provider,
            'api_key'    => $api_key,
            'configured' => true,
            'is_default' => ( $provider === self::DEFAULT_PROVIDER && $api_key === self::DEFAULT_API_KEY ),
        ];
    }

    /**
     * Set provider configuration.
     *
     * @since 1.3.0
     * @param string $provider Provider name.
     * @param string $api_key  API key.
     * @return bool Success.
     */
    public static function set_provider_config( $provider, $api_key ) {
        if ( ! isset( self::PROVIDERS[ $provider ] ) ) {
            return false;
        }

        update_option( 'elementor_mcp_screenshot_provider', $provider );
        update_option( 'elementor_mcp_screenshot_api_key', $api_key );

        return true;
    }

    /**
     * Check if screenshot capture is available.
     *
     * @since 1.3.0
     * @return array Status with details.
     */
    public static function check_availability() {
        $config = self::get_provider_config();

        return [
            'available'   => true,
            'provider'    => $config['provider'],
            'has_api_key' => true,
            'is_default'  => $config['is_default'],
            'errors'      => [],
        ];
    }

    /**
     * Capture a single screenshot.
     *
     * @since 1.3.0
     * @param string $url     The URL to capture.
     * @param array  $options Capture options.
     * @return array Result with screenshot path or error.
     */
    public static function capture( $url, $options = [] ) {
        self::init_paths();

        // Validate configuration
        $config = self::get_provider_config();
        if ( ! $config['configured'] ) {
            return [
                'success' => false,
                'error'   => 'Screenshot capture not configured. Use screenshot_setup tool to configure a provider and API key.',
                'code'    => 'not_configured',
            ];
        }

        // Validate URL
        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            return [
                'success' => false,
                'error'   => 'Invalid URL provided',
                'code'    => 'invalid_url',
            ];
        }

        // Get viewport settings
        $viewport = isset( $options['viewport'] ) ? $options['viewport'] : 'desktop';
        $viewport_config = isset( self::VIEWPORTS[ $viewport ] )
            ? self::VIEWPORTS[ $viewport ]
            : self::VIEWPORTS['desktop'];

        // Override with custom dimensions if provided
        if ( ! empty( $options['width'] ) ) {
            $viewport_config['width'] = absint( $options['width'] );
        }
        if ( ! empty( $options['height'] ) ) {
            $viewport_config['height'] = absint( $options['height'] );
        }

        $full_page = isset( $options['fullPage'] ) ? (bool) $options['fullPage'] : true;

        // Call the appropriate provider
        $api_url = self::build_api_url(
            $config['provider'],
            $config['api_key'],
            $url,
            $viewport_config,
            $full_page
        );

        if ( is_wp_error( $api_url ) ) {
            return [
                'success' => false,
                'error'   => $api_url->get_error_message(),
                'code'    => 'api_url_error',
            ];
        }

        // Fetch the screenshot
        $response = wp_remote_get( $api_url, [
            'timeout' => 60,
            'headers' => [
                'Accept' => 'image/png',
            ],
        ] );

        if ( is_wp_error( $response ) ) {
            return [
                'success' => false,
                'error'   => 'API request failed: ' . $response->get_error_message(),
                'code'    => 'api_request_failed',
            ];
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = wp_remote_retrieve_body( $response );

        if ( $status_code !== 200 ) {
            return [
                'success' => false,
                'error'   => 'API returned error: ' . $status_code . ' - ' . substr( $body, 0, 200 ),
                'code'    => 'api_error',
            ];
        }

        // Check if response is an image
        $content_type = wp_remote_retrieve_header( $response, 'content-type' );
        if ( strpos( $content_type, 'image' ) === false ) {
            // Might be JSON error
            $json = json_decode( $body, true );
            if ( $json && isset( $json['error'] ) ) {
                return [
                    'success' => false,
                    'error'   => 'API error: ' . ( is_string( $json['error'] ) ? $json['error'] : json_encode( $json['error'] ) ),
                    'code'    => 'api_error',
                ];
            }
            return [
                'success' => false,
                'error'   => 'API did not return an image. Content-Type: ' . $content_type,
                'code'    => 'invalid_response',
            ];
        }

        // Save to file
        $filename   = self::generate_filename( $url, $viewport );
        $output_dir = self::ensure_output_dir();
        if ( is_wp_error( $output_dir ) ) {
            return [
                'success' => false,
                'error'   => $output_dir->get_error_message(),
                'code'    => 'output_dir_error',
            ];
        }

        $output_path = $output_dir . '/' . $filename;
        $saved = file_put_contents( $output_path, $body );

        if ( ! $saved ) {
            return [
                'success' => false,
                'error'   => 'Failed to save screenshot to disk',
                'code'    => 'save_failed',
            ];
        }

        // Build result
        $result = [
            'success'   => true,
            'path'      => $output_path,
            'viewport'  => $viewport_config,
            'full_page' => $full_page,
            'url'       => $url,
            'filename'  => $filename,
            'file_url'  => self::get_file_url( $filename ),
            'file_size' => filesize( $output_path ),
        ];

        // Include base64 if requested
        if ( isset( $options['include_base64'] ) && $options['include_base64'] ) {
            $result['base64'] = 'data:image/png;base64,' . base64_encode( $body );
        }

        return $result;
    }

    /**
     * Build API URL for the configured provider.
     *
     * @since 1.3.0
     * @param string $provider Provider name.
     * @param string $api_key  API key.
     * @param string $url      URL to capture.
     * @param array  $viewport Viewport dimensions.
     * @param bool   $full_page Full page capture.
     * @return string|WP_Error API URL or error.
     */
    private static function build_api_url( $provider, $api_key, $url, $viewport, $full_page ) {
        switch ( $provider ) {
            case 'screenshotone':
                return add_query_arg( [
                    'access_key'  => $api_key,
                    'url'         => $url,
                    'viewport_width' => $viewport['width'],
                    'viewport_height' => $viewport['height'],
                    'full_page'   => $full_page ? 'true' : 'false',
                    'format'      => 'png',
                    'delay'       => 2,
                ], self::PROVIDERS['screenshotone']['base_url'] );

            case 'apiflash':
                return add_query_arg( [
                    'access_key' => $api_key,
                    'url'        => $url,
                    'width'      => $viewport['width'],
                    'height'     => $viewport['height'],
                    'full_page'  => $full_page ? 'true' : 'false',
                    'format'     => 'png',
                    'delay'      => 2,
                ], self::PROVIDERS['apiflash']['base_url'] );

            case 'screenshotlayer':
                return add_query_arg( [
                    'access_key' => $api_key,
                    'url'        => $url,
                    'viewport'   => $viewport['width'] . 'x' . $viewport['height'],
                    'fullpage'   => $full_page ? '1' : '0',
                    'format'     => 'PNG',
                    'delay'      => 2,
                ], self::PROVIDERS['screenshotlayer']['base_url'] );

            case 'screenshotmachine':
                return add_query_arg( [
                    'key'        => $api_key,
                    'url'        => $url,
                    'dimension'  => $viewport['width'] . 'x' . $viewport['height'],
                    'format'     => 'png',
                    'delay'      => 2000,
                ], self::PROVIDERS['screenshotmachine']['base_url'] );

            default:
                return new \WP_Error( 'unknown_provider', 'Unknown screenshot provider: ' . $provider );
        }
    }

    /**
     * Capture responsive screenshots (mobile, tablet, desktop).
     *
     * @since 1.3.0
     * @param string $url     The URL to capture.
     * @param array  $options Capture options.
     * @return array Results for each viewport.
     */
    public static function capture_responsive( $url, $options = [] ) {
        self::init_paths();

        $viewports = isset( $options['viewports'] )
            ? $options['viewports']
            : [ 'mobile', 'tablet', 'desktop' ];

        $results = [
            'success'     => true,
            'url'         => $url,
            'screenshots' => [],
            'errors'      => [],
        ];

        foreach ( $viewports as $viewport ) {
            $viewport_options = array_merge( $options, [ 'viewport' => $viewport ] );
            $result           = self::capture( $url, $viewport_options );

            if ( $result['success'] ) {
                $results['screenshots'][ $viewport ] = $result;
            } else {
                $results['errors'][ $viewport ] = $result['error'];
                $results['success']             = false;
            }
        }

        return $results;
    }

    /**
     * Generate a unique filename for a screenshot.
     *
     * @since 1.3.0
     * @param string $url      The URL being captured.
     * @param string $viewport The viewport type.
     * @return string Filename.
     */
    private static function generate_filename( $url, $viewport ) {
        $hash      = substr( md5( $url ), 0, 8 );
        $timestamp = date( 'Ymd_His' );
        return "screenshot_{$viewport}_{$hash}_{$timestamp}.png";
    }

    /**
     * Ensure output directory exists.
     *
     * @since 1.3.0
     * @return string|WP_Error Directory path or error.
     */
    private static function ensure_output_dir() {
        if ( ! is_dir( self::$output_dir ) ) {
            if ( ! wp_mkdir_p( self::$output_dir ) ) {
                return new \WP_Error(
                    'mkdir_failed',
                    'Failed to create screenshots directory: ' . self::$output_dir
                );
            }

            // Create .htaccess to protect directory
            $htaccess = self::$output_dir . '/.htaccess';
            file_put_contents( $htaccess, "Options -Indexes\n" );
        }

        return self::$output_dir;
    }

    /**
     * Get URL for a screenshot file.
     *
     * @since 1.3.0
     * @param string $filename The filename.
     * @return string URL.
     */
    private static function get_file_url( $filename ) {
        $upload_dir = wp_upload_dir();
        return $upload_dir['baseurl'] . '/elementor-mcp-screenshots/' . $filename;
    }

    /**
     * Get viewport presets.
     *
     * @since 1.3.0
     * @return array Viewport configurations.
     */
    public static function get_viewports() {
        return self::VIEWPORTS;
    }

    /**
     * Get supported providers.
     *
     * @since 1.3.0
     * @return array Provider information.
     */
    public static function get_providers() {
        return self::PROVIDERS;
    }

    /**
     * Clean up old screenshots.
     *
     * @since 1.3.0
     * @param int $max_age_hours Maximum age in hours (default 24).
     * @return array Cleanup results.
     */
    public static function cleanup( $max_age_hours = 24 ) {
        self::init_paths();

        if ( ! is_dir( self::$output_dir ) ) {
            return [
                'deleted' => 0,
                'message' => 'Screenshots directory does not exist',
            ];
        }

        $max_age_seconds = $max_age_hours * 3600;
        $now             = time();
        $deleted         = 0;
        $total_size      = 0;

        $files = glob( self::$output_dir . '/*.png' );
        foreach ( $files as $file ) {
            $file_age = $now - filemtime( $file );
            if ( $file_age > $max_age_seconds ) {
                $total_size += filesize( $file );
                if ( unlink( $file ) ) {
                    $deleted++;
                }
            }
        }

        return [
            'deleted'     => $deleted,
            'freed_bytes' => $total_size,
            'freed_human' => size_format( $total_size ),
        ];
    }
}
