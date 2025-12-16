<?php
/**
 * MCP Proxy Utility
 *
 * Proxies requests to external MCP servers to aggregate tools.
 *
 * @package ElementorMCP\Tools\Utils
 * @since 1.4.0
 */

namespace ElementorMCP\Tools\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MCP Proxy Utility Class
 *
 * Enables connecting to external MCP servers and proxying tool calls.
 * This allows aggregating multiple MCP servers into one unified interface.
 *
 * @since 1.4.0
 */
class MCP_Proxy {

    /**
     * Configured external MCP servers.
     *
     * @var array
     */
    private static $servers = [];

    /**
     * Cached tools from external servers.
     *
     * @var array
     */
    private static $cached_tools = [];

    /**
     * Cache expiration time in seconds.
     *
     * @var int
     */
    const CACHE_EXPIRATION = 3600; // 1 hour

    /**
     * Initialize with configured servers.
     *
     * @since 1.4.0
     * @return void
     */
    public static function init() {
        self::$servers = self::get_configured_servers();
    }

    /**
     * Get configured external MCP servers.
     *
     * @since 1.4.0
     * @return array Server configurations.
     */
    public static function get_configured_servers() {
        $servers = get_option( 'elementor_mcp_external_servers', [] );

        // Ensure it's an array
        if ( ! is_array( $servers ) ) {
            $servers = [];
        }

        return $servers;
    }

    /**
     * Add an external MCP server configuration.
     *
     * @since 1.4.0
     * @param string $id      Unique server identifier.
     * @param string $name    Display name.
     * @param string $url     Server URL.
     * @param array  $headers Optional headers (for authentication).
     * @return bool Success.
     */
    public static function add_server( $id, $name, $url, $headers = [] ) {
        $servers = self::get_configured_servers();

        $servers[ $id ] = [
            'id'      => $id,
            'name'    => $name,
            'url'     => $url,
            'headers' => $headers,
            'enabled' => true,
        ];

        $success = update_option( 'elementor_mcp_external_servers', $servers );

        if ( $success ) {
            // Clear cached tools
            delete_transient( 'elementor_mcp_external_tools_' . $id );
            self::$servers = $servers;
        }

        return $success;
    }

    /**
     * Remove an external MCP server.
     *
     * @since 1.4.0
     * @param string $id Server identifier.
     * @return bool Success.
     */
    public static function remove_server( $id ) {
        $servers = self::get_configured_servers();

        if ( ! isset( $servers[ $id ] ) ) {
            return false;
        }

        unset( $servers[ $id ] );
        delete_transient( 'elementor_mcp_external_tools_' . $id );

        return update_option( 'elementor_mcp_external_servers', $servers );
    }

    /**
     * Enable or disable an external server.
     *
     * @since 1.4.0
     * @param string $id      Server identifier.
     * @param bool   $enabled Enable status.
     * @return bool Success.
     */
    public static function set_server_enabled( $id, $enabled ) {
        $servers = self::get_configured_servers();

        if ( ! isset( $servers[ $id ] ) ) {
            return false;
        }

        $servers[ $id ]['enabled'] = (bool) $enabled;

        return update_option( 'elementor_mcp_external_servers', $servers );
    }

    /**
     * Get tools from an external MCP server.
     *
     * @since 1.4.0
     * @param string $server_id Server identifier.
     * @return array Tools list or empty array on failure.
     */
    public static function get_server_tools( $server_id ) {
        $servers = self::get_configured_servers();

        if ( ! isset( $servers[ $server_id ] ) || ! $servers[ $server_id ]['enabled'] ) {
            return [];
        }

        // Check cache first
        $cache_key = 'elementor_mcp_external_tools_' . $server_id;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $server = $servers[ $server_id ];
        $tools  = self::fetch_tools_from_server( $server );

        if ( ! empty( $tools ) ) {
            set_transient( $cache_key, $tools, self::CACHE_EXPIRATION );
        }

        return $tools;
    }

    /**
     * Get all tools from all enabled external servers.
     *
     * @since 1.4.0
     * @return array All external tools with server prefix.
     */
    public static function get_all_external_tools() {
        $servers   = self::get_configured_servers();
        $all_tools = [];

        foreach ( $servers as $server_id => $server ) {
            if ( ! $server['enabled'] ) {
                continue;
            }

            $tools = self::get_server_tools( $server_id );

            foreach ( $tools as $tool ) {
                // Prefix tool name with server ID to avoid conflicts
                $tool['name']        = $server_id . '__' . $tool['name'];
                $tool['_server_id']  = $server_id;
                $tool['_server_name'] = $server['name'];
                $tool['description'] = '[' . $server['name'] . '] ' . $tool['description'];

                $all_tools[] = $tool;
            }
        }

        return $all_tools;
    }

    /**
     * Fetch tools list from an external MCP server.
     *
     * @since 1.4.0
     * @param array $server Server configuration.
     * @return array Tools list.
     */
    private static function fetch_tools_from_server( $server ) {
        $request = [
            'jsonrpc' => '2.0',
            'id'      => 1,
            'method'  => 'tools/list',
            'params'  => new \stdClass(),
        ];

        $response = self::send_request( $server, $request );

        if ( is_wp_error( $response ) || ! isset( $response['result']['tools'] ) ) {
            return [];
        }

        return $response['result']['tools'];
    }

    /**
     * Call a tool on an external MCP server.
     *
     * @since 1.4.0
     * @param string $prefixed_tool_name Tool name with server prefix.
     * @param array  $arguments          Tool arguments.
     * @return array Result or error.
     */
    public static function call_external_tool( $prefixed_tool_name, $arguments = [] ) {
        // Parse server ID and tool name from prefixed name
        $parts = explode( '__', $prefixed_tool_name, 2 );

        if ( count( $parts ) !== 2 ) {
            return [
                'success' => false,
                'error'   => 'Invalid external tool name format',
                'code'    => 'invalid_tool_name',
            ];
        }

        $server_id = $parts[0];
        $tool_name = $parts[1];

        $servers = self::get_configured_servers();

        if ( ! isset( $servers[ $server_id ] ) ) {
            return [
                'success' => false,
                'error'   => 'External server not found: ' . $server_id,
                'code'    => 'server_not_found',
            ];
        }

        if ( ! $servers[ $server_id ]['enabled'] ) {
            return [
                'success' => false,
                'error'   => 'External server is disabled: ' . $server_id,
                'code'    => 'server_disabled',
            ];
        }

        $server = $servers[ $server_id ];

        $request = [
            'jsonrpc' => '2.0',
            'id'      => 1,
            'method'  => 'tools/call',
            'params'  => [
                'name'      => $tool_name,
                'arguments' => ! empty( $arguments ) ? $arguments : new \stdClass(),
            ],
        ];

        $response = self::send_request( $server, $request );

        if ( is_wp_error( $response ) ) {
            return [
                'success' => false,
                'error'   => $response->get_error_message(),
                'code'    => 'proxy_request_failed',
            ];
        }

        if ( isset( $response['error'] ) ) {
            return [
                'success' => false,
                'error'   => $response['error']['message'] ?? 'Unknown error from external server',
                'code'    => 'external_server_error',
            ];
        }

        return [
            'success' => true,
            'result'  => $response['result'] ?? [],
            'server'  => $server['name'],
        ];
    }

    /**
     * Send JSON-RPC request to external server.
     *
     * Supports both standard JSON-RPC and HTTP+SSE (Server-Sent Events) transports.
     *
     * @since 1.4.0
     * @param array $server  Server configuration.
     * @param array $request JSON-RPC request.
     * @return array|WP_Error Response or error.
     */
    private static function send_request( $server, $request ) {
        // Accept both JSON and SSE for MCP HTTP+SSE transport compatibility
        $headers = [
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json, text/event-stream',
        ];

        // Add configured headers (for API keys, etc.)
        if ( ! empty( $server['headers'] ) && is_array( $server['headers'] ) ) {
            $headers = array_merge( $headers, $server['headers'] );
        }

        $response = wp_remote_post( $server['url'], [
            'timeout' => 60, // Longer timeout for SSE
            'headers' => $headers,
            'body'    => wp_json_encode( $request ),
        ] );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status_code  = wp_remote_retrieve_response_code( $response );
        $body         = wp_remote_retrieve_body( $response );
        $content_type = wp_remote_retrieve_header( $response, 'content-type' );

        if ( $status_code !== 200 ) {
            return new \WP_Error(
                'http_error',
                'External server returned status ' . $status_code . ': ' . substr( $body, 0, 200 )
            );
        }

        // Handle SSE response
        if ( strpos( $content_type, 'text/event-stream' ) !== false ) {
            return self::parse_sse_response( $body );
        }

        // Handle standard JSON response
        $decoded = json_decode( $body, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new \WP_Error(
                'json_error',
                'Failed to decode response from external server: ' . json_last_error_msg()
            );
        }

        return $decoded;
    }

    /**
     * Parse Server-Sent Events (SSE) response.
     *
     * SSE format:
     * event: message
     * data: {"jsonrpc":"2.0",...}
     *
     * @since 1.4.0
     * @param string $body SSE response body.
     * @return array|WP_Error Parsed JSON-RPC response or error.
     */
    private static function parse_sse_response( $body ) {
        $events = [];
        $lines  = explode( "\n", $body );
        $current_event = [
            'event' => null,
            'data'  => '',
        ];

        foreach ( $lines as $line ) {
            $line = trim( $line );

            if ( empty( $line ) ) {
                // Empty line marks end of event
                if ( ! empty( $current_event['data'] ) ) {
                    $events[] = $current_event;
                }
                $current_event = [
                    'event' => null,
                    'data'  => '',
                ];
                continue;
            }

            if ( strpos( $line, 'event:' ) === 0 ) {
                $current_event['event'] = trim( substr( $line, 6 ) );
            } elseif ( strpos( $line, 'data:' ) === 0 ) {
                $data = trim( substr( $line, 5 ) );
                $current_event['data'] .= $data;
            }
        }

        // Don't forget the last event if no trailing newline
        if ( ! empty( $current_event['data'] ) ) {
            $events[] = $current_event;
        }

        // Find the JSON-RPC response in events
        foreach ( $events as $event ) {
            $decoded = json_decode( $event['data'], true );
            if ( json_last_error() === JSON_ERROR_NONE && isset( $decoded['jsonrpc'] ) ) {
                return $decoded;
            }
        }

        // If no valid JSON-RPC found, try parsing entire body as JSON
        $decoded = json_decode( $body, true );
        if ( json_last_error() === JSON_ERROR_NONE ) {
            return $decoded;
        }

        return new \WP_Error(
            'sse_parse_error',
            'Failed to parse SSE response from external server'
        );
    }

    /**
     * Check if a tool name is an external (proxied) tool.
     *
     * @since 1.4.0
     * @param string $tool_name Tool name.
     * @return bool True if external tool.
     */
    public static function is_external_tool( $tool_name ) {
        return strpos( $tool_name, '__' ) !== false;
    }

    /**
     * Test connection to an external server.
     *
     * @since 1.4.0
     * @param string $url     Server URL.
     * @param array  $headers Headers for authentication.
     * @return array Test result.
     */
    public static function test_connection( $url, $headers = [] ) {
        $server = [
            'url'     => $url,
            'headers' => $headers,
        ];

        $request = [
            'jsonrpc' => '2.0',
            'id'      => 1,
            'method'  => 'tools/list',
            'params'  => new \stdClass(),
        ];

        $start_time = microtime( true );
        $response   = self::send_request( $server, $request );
        $duration   = round( ( microtime( true ) - $start_time ) * 1000 );

        if ( is_wp_error( $response ) ) {
            return [
                'success'  => false,
                'error'    => $response->get_error_message(),
                'duration' => $duration,
            ];
        }

        $tools_count = isset( $response['result']['tools'] ) ? count( $response['result']['tools'] ) : 0;

        return [
            'success'     => true,
            'tools_count' => $tools_count,
            'duration'    => $duration,
            'message'     => "Connected successfully. Found {$tools_count} tools.",
        ];
    }

    /**
     * Clear all cached external tools.
     *
     * @since 1.4.0
     * @return void
     */
    public static function clear_cache() {
        $servers = self::get_configured_servers();

        foreach ( array_keys( $servers ) as $server_id ) {
            delete_transient( 'elementor_mcp_external_tools_' . $server_id );
        }

        self::$cached_tools = [];
    }
}
