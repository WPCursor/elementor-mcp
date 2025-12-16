<?php
/**
 * Capture Responsive Screenshots Tool
 *
 * Captures full-page screenshots at mobile, tablet, and desktop viewports.
 *
 * @package ElementorMCP\Tools\Screenshots
 * @since 1.3.0
 */

namespace ElementorMCP\Tools\Screenshots;

use ElementorMCP\Tools\Base_Tool;
use ElementorMCP\Tools\Utils\Screenshot_Capture;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Capture Responsive Screenshots Tool Class
 *
 * Captures screenshots at all three responsive breakpoints in one call.
 * Returns base64 images for AI analysis of responsive design.
 *
 * @since 1.3.0
 */
class Capture_Responsive_Screenshots extends Base_Tool {

    /**
     * Get tool name.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_name() {
        return 'capture_responsive_screenshots';
    }

    /**
     * Get tool description.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_description() {
        return 'Capture full-page screenshots at all responsive breakpoints (mobile: 375px, tablet: 768px, desktop: 1920px) in one call. Ready to use - pre-configured with ScreenshotOne. Returns base64 images for AI visual analysis.';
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
                'url' => [
                    'type'        => 'string',
                    'description' => 'The URL to capture. Can be a full URL.',
                ],
                'post_id' => [
                    'type'        => 'integer',
                    'description' => 'WordPress post ID to capture (alternative to URL).',
                    'minimum'     => 1,
                ],
                'viewports' => [
                    'type'        => 'array',
                    'description' => 'Which viewports to capture',
                    'items'       => [
                        'type' => 'string',
                        'enum' => [ 'mobile', 'tablet', 'desktop' ],
                    ],
                    'default'     => [ 'mobile', 'tablet', 'desktop' ],
                ],
                'full_page' => [
                    'type'        => 'boolean',
                    'description' => 'Capture full scrollable page (true) or just viewport (false)',
                    'default'     => true,
                ],
                'wait_for' => [
                    'type'        => 'integer',
                    'description' => 'Milliseconds to wait after page load for animations/lazy content',
                    'default'     => 2000,
                    'minimum'     => 0,
                    'maximum'     => 10000,
                ],
                'include_base64' => [
                    'type'        => 'boolean',
                    'description' => 'Include base64 encoded images in response for AI analysis',
                    'default'     => true,
                ],
            ],
            'required' => [],
        ];
    }

    /**
     * Execute the tool.
     *
     * @since 1.3.0
     * @param array $args Tool arguments.
     * @return array Result with screenshots data.
     */
    public function execute( $args ) {
        // Determine URL
        $url = null;

        if ( ! empty( $args['url'] ) ) {
            $url = $args['url'];
        } elseif ( ! empty( $args['post_id'] ) ) {
            $post_id   = absint( $args['post_id'] );
            $permalink = get_permalink( $post_id );
            if ( ! $permalink ) {
                return $this->format_error(
                    'Could not get permalink for post ID: ' . $post_id,
                    'invalid_post_id'
                );
            }
            $url = $permalink;
        } else {
            return $this->format_error(
                'Either url or post_id is required',
                'missing_url'
            );
        }

        // Validate URL
        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            return $this->format_error(
                'Invalid URL: ' . $url,
                'invalid_url'
            );
        }

        // Check availability
        $availability = Screenshot_Capture::check_availability();
        if ( ! $availability['available'] ) {
            return $this->format_error(
                'Screenshot capture not configured. ' . implode( '. ', $availability['errors'] ) .
                '. Use screenshot_setup tool to configure a provider and API key.',
                'not_configured',
                [ 'availability' => $availability ]
            );
        }

        // Build options
        $viewports = isset( $args['viewports'] ) ? $args['viewports'] : [ 'mobile', 'tablet', 'desktop' ];
        $options   = [
            'viewports'      => $viewports,
            'fullPage'       => isset( $args['full_page'] ) ? (bool) $args['full_page'] : true,
            'waitFor'        => isset( $args['wait_for'] ) ? absint( $args['wait_for'] ) : 2000,
            'include_base64' => isset( $args['include_base64'] ) ? (bool) $args['include_base64'] : true,
        ];

        // Capture all viewports
        $result = Screenshot_Capture::capture_responsive( $url, $options );

        // Build response
        $screenshots = [];
        $errors      = [];

        foreach ( $viewports as $viewport ) {
            if ( isset( $result['screenshots'][ $viewport ] ) ) {
                $ss = $result['screenshots'][ $viewport ];
                $screenshots[ $viewport ] = [
                    'viewport'   => $ss['viewport'],
                    'file_url'   => $ss['file_url'],
                    'file_size'  => size_format( $ss['file_size'] ),
                ];
                if ( ! empty( $ss['base64'] ) ) {
                    $screenshots[ $viewport ]['base64'] = $ss['base64'];
                }
            }
            if ( isset( $result['errors'][ $viewport ] ) ) {
                $errors[ $viewport ] = $result['errors'][ $viewport ];
            }
        }

        // Check if all failed
        if ( empty( $screenshots ) ) {
            return $this->format_error(
                'All screenshot captures failed: ' . implode( ', ', $errors ),
                'all_captures_failed'
            );
        }

        $response = [
            'url'          => $url,
            'screenshots'  => $screenshots,
            'captured'     => count( $screenshots ),
            'requested'    => count( $viewports ),
        ];

        if ( ! empty( $errors ) ) {
            $response['errors'] = $errors;
        }

        $message = sprintf(
            'Captured %d/%d responsive screenshots for %s',
            count( $screenshots ),
            count( $viewports ),
            $url
        );

        if ( ! empty( $errors ) ) {
            return $this->format_success( $response, $message . ' (some viewports failed)' );
        }

        return $this->format_success( $response, $message );
    }
}
