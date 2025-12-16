<?php
/**
 * Capture Page Screenshot Tool
 *
 * Captures a full-page screenshot at a specified viewport size.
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
 * Capture Page Screenshot Tool Class
 *
 * Captures a screenshot of any URL at mobile, tablet, or desktop viewport.
 * Returns the image as base64 for AI analysis.
 *
 * @since 1.3.0
 */
class Capture_Page_Screenshot extends Base_Tool {

    /**
     * Get tool name.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_name() {
        return 'capture_page_screenshot';
    }

    /**
     * Get tool description.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_description() {
        return 'Capture a full-page screenshot at a specified viewport (mobile: 375px, tablet: 768px, desktop: 1920px). Ready to use - pre-configured with ScreenshotOne. Returns base64 image for AI visual analysis.';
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
                    'description' => 'The URL to capture. Can be a full URL or a WordPress post ID (will be converted to permalink).',
                ],
                'post_id' => [
                    'type'        => 'integer',
                    'description' => 'WordPress post ID to capture (alternative to URL).',
                    'minimum'     => 1,
                ],
                'viewport' => [
                    'type'        => 'string',
                    'description' => 'Viewport size preset',
                    'enum'        => [ 'mobile', 'tablet', 'desktop' ],
                    'default'     => 'desktop',
                ],
                'width' => [
                    'type'        => 'integer',
                    'description' => 'Custom viewport width (overrides preset)',
                    'minimum'     => 320,
                    'maximum'     => 3840,
                ],
                'height' => [
                    'type'        => 'integer',
                    'description' => 'Custom viewport height (overrides preset)',
                    'minimum'     => 480,
                    'maximum'     => 2160,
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
                    'description' => 'Include base64 encoded image in response for AI analysis',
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
     * @return array Result with screenshot data.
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
        $options = [
            'viewport'       => isset( $args['viewport'] ) ? $args['viewport'] : 'desktop',
            'fullPage'       => isset( $args['full_page'] ) ? (bool) $args['full_page'] : true,
            'waitFor'        => isset( $args['wait_for'] ) ? absint( $args['wait_for'] ) : 2000,
            'include_base64' => isset( $args['include_base64'] ) ? (bool) $args['include_base64'] : true,
        ];

        // Custom dimensions
        if ( ! empty( $args['width'] ) ) {
            $options['width'] = absint( $args['width'] );
        }
        if ( ! empty( $args['height'] ) ) {
            $options['height'] = absint( $args['height'] );
        }

        // Capture screenshot
        $result = Screenshot_Capture::capture( $url, $options );

        if ( ! $result['success'] ) {
            return $this->format_error(
                'Screenshot capture failed: ' . $result['error'],
                isset( $result['code'] ) ? $result['code'] : 'capture_failed'
            );
        }

        // Format response
        $response = [
            'url'        => $result['url'],
            'viewport'   => $result['viewport'],
            'file_url'   => $result['file_url'],
            'file_size'  => size_format( $result['file_size'] ),
        ];

        // Include base64 for AI analysis
        if ( ! empty( $result['base64'] ) ) {
            $response['base64'] = $result['base64'];
        }

        return $this->format_success(
            $response,
            sprintf(
                'Captured %s screenshot of %s (%dx%d)',
                $options['viewport'],
                $url,
                $result['viewport']['width'],
                $result['viewport']['height']
            )
        );
    }
}
