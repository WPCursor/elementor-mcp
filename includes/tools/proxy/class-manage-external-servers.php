<?php
/**
 * Manage External MCP Servers Tool
 *
 * Add, remove, and configure external MCP server integrations.
 *
 * @package ElementorMCP\Tools\Proxy
 * @since 1.4.0
 */

namespace ElementorMCP\Tools\Proxy;

use ElementorMCP\Tools\Base_Tool;
use ElementorMCP\Tools\Utils\MCP_Proxy;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Manage External MCP Servers Tool Class
 *
 * Manages connections to external MCP servers for tool aggregation.
 *
 * @since 1.4.0
 */
class Manage_External_Servers extends Base_Tool {

    /**
     * Known MCP servers with pre-configured URLs.
     *
     * @var array
     */
    const KNOWN_SERVERS = [
        'streamline' => [
            'name' => 'Streamline',
            'url'  => 'https://public-api.streamlinehq.com/mcp',
            'description' => 'Icons, illustrations, emojis, and design assets',
            'auth_header' => 'X-API-Key',
        ],
    ];

    /**
     * Get tool name.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_name() {
        return 'manage_external_servers';
    }

    /**
     * Get tool description.
     *
     * @since 1.4.0
     * @return string
     */
    public function get_description() {
        return 'Manage external MCP server integrations. Add servers like Streamline (icons/illustrations) to access their tools alongside Elementor tools.';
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
                    'description' => 'Action: "list" servers, "add" server, "remove" server, "test" connection, "enable"/"disable" server, "known" list known servers',
                    'enum'        => [ 'list', 'add', 'remove', 'test', 'enable', 'disable', 'known' ],
                    'default'     => 'list',
                ],
                'server_id' => [
                    'type'        => 'string',
                    'description' => 'Server identifier (for add/remove/test/enable/disable). Use known server ID (e.g., "streamline") or custom ID.',
                ],
                'name' => [
                    'type'        => 'string',
                    'description' => 'Display name for the server (for add action with custom servers)',
                ],
                'url' => [
                    'type'        => 'string',
                    'description' => 'MCP server URL (for add action with custom servers)',
                ],
                'api_key' => [
                    'type'        => 'string',
                    'description' => 'API key for authentication (required for most servers)',
                ],
                'headers' => [
                    'type'        => 'object',
                    'description' => 'Custom headers for authentication (advanced - usually just use api_key)',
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
        $action = isset( $args['action'] ) ? $args['action'] : 'list';

        switch ( $action ) {
            case 'add':
                return $this->handle_add( $args );

            case 'remove':
                return $this->handle_remove( $args );

            case 'test':
                return $this->handle_test( $args );

            case 'enable':
            case 'disable':
                return $this->handle_toggle( $args, $action === 'enable' );

            case 'known':
                return $this->handle_known();

            case 'list':
            default:
                return $this->handle_list();
        }
    }

    /**
     * Handle list action.
     *
     * @since 1.4.0
     * @return array Result.
     */
    private function handle_list() {
        $servers = MCP_Proxy::get_configured_servers();

        if ( empty( $servers ) ) {
            return $this->format_success(
                [
                    'servers' => [],
                    'count'   => 0,
                    'hint'    => 'No external servers configured. Use action="known" to see available servers, or action="add" to add one.',
                ],
                'No external MCP servers configured'
            );
        }

        $server_list = [];
        foreach ( $servers as $id => $server ) {
            $tools_count = 0;
            if ( $server['enabled'] ) {
                $tools = MCP_Proxy::get_server_tools( $id );
                $tools_count = count( $tools );
            }

            $server_list[] = [
                'id'          => $id,
                'name'        => $server['name'],
                'url'         => $server['url'],
                'enabled'     => $server['enabled'],
                'tools_count' => $tools_count,
            ];
        }

        return $this->format_success(
            [
                'servers' => $server_list,
                'count'   => count( $server_list ),
            ],
            count( $server_list ) . ' external server(s) configured'
        );
    }

    /**
     * Handle add action.
     *
     * @since 1.4.0
     * @param array $args Arguments.
     * @return array Result.
     */
    private function handle_add( $args ) {
        $server_id = isset( $args['server_id'] ) ? sanitize_key( $args['server_id'] ) : '';

        if ( empty( $server_id ) ) {
            return $this->format_error(
                'server_id is required. Use a known server ID (e.g., "streamline") or a custom identifier.',
                'missing_server_id'
            );
        }

        // Check if this is a known server
        $known = self::KNOWN_SERVERS;
        if ( isset( $known[ $server_id ] ) ) {
            $known_server = $known[ $server_id ];
            $name         = $known_server['name'];
            $url          = $known_server['url'];
            $auth_header  = $known_server['auth_header'];

            // API key is required for known servers
            if ( empty( $args['api_key'] ) ) {
                return $this->format_error(
                    'api_key is required for ' . $name . '. Get your API key from the ' . $name . ' dashboard.',
                    'missing_api_key'
                );
            }

            $headers = [
                $auth_header => sanitize_text_field( $args['api_key'] ),
            ];
        } else {
            // Custom server
            if ( empty( $args['name'] ) ) {
                return $this->format_error(
                    'name is required for custom servers',
                    'missing_name'
                );
            }

            if ( empty( $args['url'] ) ) {
                return $this->format_error(
                    'url is required for custom servers',
                    'missing_url'
                );
            }

            $name = sanitize_text_field( $args['name'] );
            $url  = esc_url_raw( $args['url'] );

            // Build headers
            $headers = [];
            if ( ! empty( $args['api_key'] ) ) {
                // Default to X-API-Key header
                $headers['X-API-Key'] = sanitize_text_field( $args['api_key'] );
            }
            if ( ! empty( $args['headers'] ) && is_array( $args['headers'] ) ) {
                foreach ( $args['headers'] as $key => $value ) {
                    $headers[ sanitize_text_field( $key ) ] = sanitize_text_field( $value );
                }
            }
        }

        // Test connection before adding
        $test_result = MCP_Proxy::test_connection( $url, $headers );

        if ( ! $test_result['success'] ) {
            return $this->format_error(
                'Failed to connect to server: ' . $test_result['error'],
                'connection_failed'
            );
        }

        // Add the server
        $success = MCP_Proxy::add_server( $server_id, $name, $url, $headers );

        if ( ! $success ) {
            return $this->format_error(
                'Failed to save server configuration',
                'save_failed'
            );
        }

        return $this->format_success(
            [
                'server_id'   => $server_id,
                'name'        => $name,
                'url'         => $url,
                'tools_count' => $test_result['tools_count'],
                'enabled'     => true,
            ],
            'Added ' . $name . ' with ' . $test_result['tools_count'] . ' tools. Tools are now available with "' . $server_id . '__" prefix.'
        );
    }

    /**
     * Handle remove action.
     *
     * @since 1.4.0
     * @param array $args Arguments.
     * @return array Result.
     */
    private function handle_remove( $args ) {
        if ( empty( $args['server_id'] ) ) {
            return $this->format_error( 'server_id is required', 'missing_server_id' );
        }

        $server_id = sanitize_key( $args['server_id'] );
        $servers   = MCP_Proxy::get_configured_servers();

        if ( ! isset( $servers[ $server_id ] ) ) {
            return $this->format_error(
                'Server not found: ' . $server_id,
                'server_not_found'
            );
        }

        $name    = $servers[ $server_id ]['name'];
        $success = MCP_Proxy::remove_server( $server_id );

        if ( ! $success ) {
            return $this->format_error( 'Failed to remove server', 'remove_failed' );
        }

        return $this->format_success(
            [
                'removed'   => $server_id,
                'name'      => $name,
            ],
            'Removed ' . $name . ' from external servers'
        );
    }

    /**
     * Handle test action.
     *
     * @since 1.4.0
     * @param array $args Arguments.
     * @return array Result.
     */
    private function handle_test( $args ) {
        // Test existing server
        if ( ! empty( $args['server_id'] ) ) {
            $server_id = sanitize_key( $args['server_id'] );
            $servers   = MCP_Proxy::get_configured_servers();

            if ( isset( $servers[ $server_id ] ) ) {
                $server = $servers[ $server_id ];
                $result = MCP_Proxy::test_connection( $server['url'], $server['headers'] );

                return $this->format_success(
                    array_merge( $result, [ 'server_id' => $server_id, 'name' => $server['name'] ] ),
                    $result['success'] ? $result['message'] : 'Connection failed: ' . $result['error']
                );
            }
        }

        // Test new connection
        if ( ! empty( $args['url'] ) ) {
            $url     = esc_url_raw( $args['url'] );
            $headers = [];

            if ( ! empty( $args['api_key'] ) ) {
                $headers['X-API-Key'] = sanitize_text_field( $args['api_key'] );
            }
            if ( ! empty( $args['headers'] ) && is_array( $args['headers'] ) ) {
                foreach ( $args['headers'] as $key => $value ) {
                    $headers[ sanitize_text_field( $key ) ] = sanitize_text_field( $value );
                }
            }

            $result = MCP_Proxy::test_connection( $url, $headers );

            return $this->format_success(
                array_merge( $result, [ 'url' => $url ] ),
                $result['success'] ? $result['message'] : 'Connection failed: ' . $result['error']
            );
        }

        return $this->format_error(
            'Provide server_id (for existing server) or url (for new connection)',
            'missing_params'
        );
    }

    /**
     * Handle enable/disable action.
     *
     * @since 1.4.0
     * @param array $args    Arguments.
     * @param bool  $enabled Enable status.
     * @return array Result.
     */
    private function handle_toggle( $args, $enabled ) {
        if ( empty( $args['server_id'] ) ) {
            return $this->format_error( 'server_id is required', 'missing_server_id' );
        }

        $server_id = sanitize_key( $args['server_id'] );
        $success   = MCP_Proxy::set_server_enabled( $server_id, $enabled );

        if ( ! $success ) {
            return $this->format_error(
                'Failed to update server status. Server may not exist.',
                'update_failed'
            );
        }

        $status = $enabled ? 'enabled' : 'disabled';

        return $this->format_success(
            [
                'server_id' => $server_id,
                'enabled'   => $enabled,
            ],
            'Server ' . $server_id . ' ' . $status
        );
    }

    /**
     * Handle known servers list.
     *
     * @since 1.4.0
     * @return array Result.
     */
    private function handle_known() {
        $known     = self::KNOWN_SERVERS;
        $configured = MCP_Proxy::get_configured_servers();

        $list = [];
        foreach ( $known as $id => $server ) {
            $list[] = [
                'id'          => $id,
                'name'        => $server['name'],
                'description' => $server['description'],
                'url'         => $server['url'],
                'configured'  => isset( $configured[ $id ] ),
            ];
        }

        return $this->format_success(
            [
                'known_servers' => $list,
                'usage'         => 'To add: use action="add", server_id="streamline", api_key="YOUR_KEY"',
            ],
            'Known MCP servers that can be integrated'
        );
    }
}
