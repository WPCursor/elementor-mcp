<?php
/**
 * Elementor MCP Plugin Class
 *
 * Main plugin handler class responsible for initializing Elementor MCP.
 * Registers and initializes all components required to run the plugin.
 *
 * @package ElementorMCP
 * @since 1.0.0
 */

namespace ElementorMCP;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Elementor MCP plugin.
 *
 * The main plugin handler class is responsible for initializing Elementor MCP.
 * The class registers all the components required to run the plugin.
 *
 * @since 1.0.0
 */
class Plugin {

	/**
	 * Instance.
	 *
	 * Holds the plugin instance.
	 *
	 * @since 1.0.0
	 * @access public
	 * @static
	 *
	 * @var Plugin
	 */
	public static $instance = null;

	/**
	 * MCP Server Manager.
	 *
	 * Holds the MCP server manager instance.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @var object
	 */
	public $server_manager;

	/**
	 * Tools Manager.
	 *
	 * Holds the tools manager instance for MCP tools.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @var object
	 */
	public $tools_manager;

	/**
	 * Clone.
	 *
	 * Disable class cloning and throw an error on object clone.
	 *
	 * The whole idea of the singleton design pattern is that there is a single
	 * object. Therefore, we don't want the object to be cloned.
	 *
	 * @access public
	 * @since 1.0.0
	 */
	public function __clone() {
		_doing_it_wrong(
			__FUNCTION__,
			sprintf( 'Cloning instances of the singleton "%s" class is forbidden.', get_class( $this ) ),
			'1.0.0'
		);
	}

	/**
	 * Wakeup.
	 *
	 * Disable unserializing of the class.
	 *
	 * @access public
	 * @since 1.0.0
	 */
	public function __wakeup() {
		_doing_it_wrong(
			__FUNCTION__,
			sprintf( 'Unserializing instances of the singleton "%s" class is forbidden.', get_class( $this ) ),
			'1.0.0'
		);
	}

	/**
	 * Instance.
	 *
	 * Ensures only one instance of the plugin class is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @access public
	 * @static
	 *
	 * @return Plugin An instance of the class.
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();

			/**
			 * Elementor MCP loaded.
			 *
			 * Fires when Elementor MCP was fully loaded and instantiated.
			 *
			 * @since 1.0.0
			 */
			do_action( 'elementor_mcp/loaded' );
		}

		return self::$instance;
	}

	/**
	 * Initialize the plugin.
	 *
	 * Register actions and initialize components.
	 *
	 * @since 1.0.0
	 * @access public
	 */
	public function init() {
		$this->init_components();

		/**
		 * Elementor MCP init.
		 *
		 * Fires when Elementor MCP components are initialized.
		 *
		 * @since 1.0.0
		 */
		do_action( 'elementor_mcp/init' );
	}

	/**
	 * Initialize plugin components.
	 *
	 * Register and initialize all plugin components.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function init_components() {
		// Initialize HTTP transport for REST API access
		$this->init_http_transport();

		// Initialize tools manager
		$this->init_tools_manager();
	}

	/**
	 * Initialize HTTP transport.
	 *
	 * Sets up REST API endpoint for MCP communication.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function init_http_transport() {
		// Load REST handler
		require_once ELEMENTOR_MCP_PATH . 'includes/class-rest-handler.php';

		// Register REST routes on rest_api_init
		add_action('rest_api_init', ['\ElementorMCP\REST_Handler', 'register_routes']);
	}

	/**
	 * Initialize tools manager.
	 *
	 * Sets up the tools manager for MCP tools.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function init_tools_manager() {
		// Load base tool class first
		if (!class_exists('\ElementorMCP\Tools\Base_Tool')) {
			require_once ELEMENTOR_MCP_PATH . 'includes/tools/class-base-tool.php';
		}

		// Load schema validator
		if (!class_exists('\ElementorMCP\Tools\Schema_Validator')) {
			require_once ELEMENTOR_MCP_PATH . 'includes/tools/class-schema-validator.php';
		}

		// Load tool manager
		if (!class_exists('\ElementorMCP\Tools\Tool_Manager')) {
			require_once ELEMENTOR_MCP_PATH . 'includes/tools/class-tool-manager.php';
		}

		$this->tools_manager = new Tools\Tool_Manager();
	}

	/**
	 * Register plugin hooks.
	 *
	 * Register actions and filters.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function register_hooks() {
		// Register WordPress hooks
		add_action( 'init', [ $this, 'init' ], 0 );

		// Register CLI commands if in WP-CLI context
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$this->register_cli_commands();
		}
	}

	/**
	 * Register WP-CLI commands.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function register_cli_commands() {
		// Will register MCP server command
		// Example: wp elementor-mcp server
	}

	/**
	 * Register autoloader.
	 *
	 * Elementor MCP autoloader loads all the classes needed to run the plugin.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function register_autoloader() {
		require_once ELEMENTOR_MCP_PATH . 'includes/class-autoloader.php';

		Autoloader::run();
	}

	/**
	 * Get plugin version.
	 *
	 * Retrieve the plugin version.
	 *
	 * @since 1.0.0
	 * @access public
	 * @static
	 *
	 * @return string Plugin version.
	 */
	public static function get_version() {
		return ELEMENTOR_MCP_VERSION;
	}

	/**
	 * Get plugin title.
	 *
	 * Retrieve the plugin title.
	 *
	 * @since 1.0.0
	 * @access public
	 * @static
	 *
	 * @return string Plugin title.
	 */
	public static function get_title() {
		return esc_html__( 'Elementor MCP', 'elementor-mcp' );
	}

	/**
	 * Check if Elementor is active and meets minimum version.
	 *
	 * @since 1.0.0
	 * @access public
	 * @static
	 *
	 * @return bool True if Elementor is active and meets requirements.
	 */
	public static function is_elementor_compatible() {
		// Check if Elementor is loaded
		if ( ! did_action( 'elementor/loaded' ) ) {
			return false;
		}

		// Check minimum Elementor version (3.0.0+)
		if ( ! version_compare( ELEMENTOR_VERSION, '3.0.0', '>=' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Get Elementor plugin instance.
	 *
	 * Retrieve the Elementor plugin instance.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @return \Elementor\Plugin|null Elementor plugin instance or null.
	 */
	public function get_elementor() {
		if ( class_exists( '\Elementor\Plugin' ) ) {
			return \Elementor\Plugin::instance();
		}

		return null;
	}

	/**
	 * Plugin constructor.
	 *
	 * Initializing Elementor MCP plugin.
	 *
	 * @since 1.0.0
	 * @access private
	 */
	private function __construct() {
		// Register autoloader
		$this->register_autoloader();

		// Register hooks
		$this->register_hooks();
	}
}
