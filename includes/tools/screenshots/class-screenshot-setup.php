<?php
/**
 * Screenshot Setup Tool
 *
 * Configures screenshot capture with external API providers.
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
 * Screenshot Setup Tool Class
 *
 * Configures screenshot API provider and manages screenshot settings.
 * Supports multiple providers with free tiers.
 *
 * @since 1.3.0
 */
class Screenshot_Setup extends Base_Tool {

    /**
     * Get tool name.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_name() {
        return 'screenshot_setup';
    }

    /**
     * Get tool description.
     *
     * @since 1.3.0
     * @return string
     */
    public function get_description() {
        return 'Check or configure screenshot capture. Pre-configured with ScreenshotOne by default - ready to use immediately. Use action="configure" to use your own API key if needed.';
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
                'action' => [
                    'type'        => 'string',
                    'description' => 'Action: "check" status, "configure" provider, "cleanup" old screenshots, "providers" list available providers',
                    'enum'        => [ 'check', 'configure', 'cleanup', 'providers' ],
                    'default'     => 'check',
                ],
                'provider' => [
                    'type'        => 'string',
                    'description' => 'Screenshot API provider (for configure action)',
                    'enum'        => [ 'screenshotone', 'apiflash', 'screenshotlayer', 'screenshotmachine' ],
                ],
                'api_key' => [
                    'type'        => 'string',
                    'description' => 'API key for the provider (for configure action)',
                ],
                'cleanup_hours' => [
                    'type'        => 'integer',
                    'description' => 'For cleanup action: delete screenshots older than this many hours',
                    'default'     => 24,
                    'minimum'     => 1,
                    'maximum'     => 720,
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
     * @return array Result.
     */
    public function execute( $args ) {
        $action = isset( $args['action'] ) ? $args['action'] : 'check';

        switch ( $action ) {
            case 'configure':
                return $this->handle_configure( $args );

            case 'cleanup':
                $hours = isset( $args['cleanup_hours'] ) ? absint( $args['cleanup_hours'] ) : 24;
                return $this->handle_cleanup( $hours );

            case 'providers':
                return $this->handle_providers();

            case 'check':
            default:
                return $this->handle_check();
        }
    }

    /**
     * Handle check action.
     *
     * @since 1.3.0
     * @return array Result.
     */
    private function handle_check() {
        $availability = Screenshot_Capture::check_availability();
        $config       = Screenshot_Capture::get_provider_config();
        $providers    = Screenshot_Capture::get_providers();

        $provider_info = isset( $providers[ $config['provider'] ] )
            ? $providers[ $config['provider'] ]
            : null;

        $response = [
            'ready'       => true,
            'provider'    => $config['provider'],
            'is_default'  => $config['is_default'],
            'viewports'   => Screenshot_Capture::get_viewports(),
        ];

        if ( $provider_info ) {
            $response['provider_info'] = [
                'name'      => $provider_info['name'],
                'free_tier' => $provider_info['free_tier'],
            ];
        }

        if ( $config['is_default'] ) {
            $response['note'] = 'Using shared default API key. Configure your own key for higher limits.';
        }

        $message = $config['is_default']
            ? 'Screenshot capture ready (using default ScreenshotOne key)'
            : 'Screenshot capture ready with ' . ( $provider_info ? $provider_info['name'] : $config['provider'] );

        return $this->format_success( $response, $message );
    }

    /**
     * Handle configure action.
     *
     * @since 1.3.0
     * @param array $args Arguments with provider and api_key.
     * @return array Result.
     */
    private function handle_configure( $args ) {
        if ( empty( $args['provider'] ) ) {
            return $this->format_error(
                'Provider is required. Use one of: screenshotone, apiflash, screenshotlayer, screenshotmachine',
                'missing_provider'
            );
        }

        if ( empty( $args['api_key'] ) ) {
            return $this->format_error(
                'API key is required. Get a free key from the provider website.',
                'missing_api_key'
            );
        }

        $provider = sanitize_text_field( $args['provider'] );
        $api_key  = sanitize_text_field( $args['api_key'] );

        $providers = Screenshot_Capture::get_providers();
        if ( ! isset( $providers[ $provider ] ) ) {
            return $this->format_error(
                'Unknown provider: ' . $provider . '. Use one of: ' . implode( ', ', array_keys( $providers ) ),
                'invalid_provider'
            );
        }

        $success = Screenshot_Capture::set_provider_config( $provider, $api_key );

        if ( ! $success ) {
            return $this->format_error(
                'Failed to save configuration',
                'save_failed'
            );
        }

        $provider_info = $providers[ $provider ];

        return $this->format_success(
            [
                'configured'    => true,
                'provider'      => $provider,
                'provider_name' => $provider_info['name'],
                'free_tier'     => $provider_info['free_tier'],
            ],
            'Screenshot capture configured with ' . $provider_info['name'] . '. Ready to use.'
        );
    }

    /**
     * Handle providers action.
     *
     * @since 1.3.0
     * @return array Result.
     */
    private function handle_providers() {
        $providers = Screenshot_Capture::get_providers();

        $provider_list = [];
        foreach ( $providers as $key => $info ) {
            $provider_list[] = [
                'id'        => $key,
                'name'      => $info['name'],
                'free_tier' => $info['free_tier'],
                'docs'      => $info['docs'],
                'signup'    => str_replace( '/documentation', '', str_replace( '/docs/', '', $info['docs'] ) ),
            ];
        }

        return $this->format_success(
            [
                'providers' => $provider_list,
                'recommendation' => 'apiflash or screenshotone are recommended - reliable with good free tiers',
            ],
            'Available screenshot providers (all have free tiers)'
        );
    }

    /**
     * Handle cleanup action.
     *
     * @since 1.3.0
     * @param int $hours Maximum age in hours.
     * @return array Result.
     */
    private function handle_cleanup( $hours ) {
        $result = Screenshot_Capture::cleanup( $hours );

        return $this->format_success(
            $result,
            sprintf(
                'Cleanup complete. Deleted %d screenshot(s) older than %d hours, freed %s.',
                $result['deleted'],
                $hours,
                $result['freed_human']
            )
        );
    }
}
