<?php
/**
 * Elementor Kit Tool (Consolidated)
 *
 * Unified tool for all Elementor kit/settings operations.
 * Replaces: get_global_colors, update_global_colors, get_global_fonts,
 *           update_global_fonts, get_breakpoints
 *
 * @package ElementorMCP
 * @since 1.1.0
 */

namespace ElementorMCP\Tools\Settings;

use ElementorMCP\Tools\Base_Tool;
use Elementor\Plugin;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor Kit Tool
 *
 * @since 1.1.0
 */
class Elementor_Kit extends Base_Tool {

	/**
	 * System color IDs.
	 *
	 * @var array
	 */
	private $system_color_ids = array( 'primary', 'secondary', 'text', 'accent' );

	/**
	 * System typography IDs.
	 *
	 * @var array
	 */
	private $system_typography_ids = array( 'primary', 'secondary', 'text', 'accent' );

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'elementor_kit';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified Elementor kit operations: manage global colors, typography/fonts, and breakpoints. Actions: get_colors, set_colors, get_fonts, set_fonts, get_breakpoints.';
	}

	/**
	 * Get input schema
	 *
	 * @since 1.1.0
	 * @return array
	 */
	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'action'         => array(
					'type'        => 'string',
					'enum'        => array( 'get_colors', 'set_colors', 'get_fonts', 'set_fonts', 'get_breakpoints' ),
					'description' => 'Action to perform: get_colors, set_colors (requires colors array), get_fonts, set_fonts (requires fonts array), get_breakpoints',
				),
				'colors'         => array(
					'type'        => 'array',
					'description' => 'Array of color objects for set_colors action. Each: {id, color, title?}',
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'id'    => array(
								'type'        => 'string',
								'description' => 'Color ID (primary, secondary, text, accent, or custom ID)',
							),
							'color' => array(
								'type'        => 'string',
								'description' => 'Hex color value (#RGB, #RRGGBB, or #RRGGBBAA)',
							),
							'title' => array(
								'type'        => 'string',
								'description' => 'Optional color title/label',
							),
						),
						'required'   => array( 'id', 'color' ),
					),
				),
				'fonts'          => array(
					'type'        => 'array',
					'description' => 'Array of typography objects for set_fonts action',
					'items'       => array(
						'type'       => 'object',
						'properties' => array(
							'id'              => array(
								'type'        => 'string',
								'description' => 'Typography ID (primary, secondary, text, accent, or custom ID)',
							),
							'title'           => array(
								'type'        => 'string',
								'description' => 'Typography title/label',
							),
							'font_family'     => array(
								'type'        => 'string',
								'description' => 'Font family name',
							),
							'font_size'       => array(
								'type'        => 'object',
								'description' => 'Font size {size, unit}',
							),
							'font_weight'     => array(
								'type'        => 'string',
								'description' => 'Font weight (100-900, normal, bold)',
							),
							'text_transform'  => array(
								'type'        => 'string',
								'description' => 'Text transform (none, uppercase, lowercase, capitalize)',
							),
							'font_style'      => array(
								'type'        => 'string',
								'description' => 'Font style (normal, italic, oblique)',
							),
							'text_decoration' => array(
								'type'        => 'string',
								'description' => 'Text decoration (none, underline, overline, line-through)',
							),
							'line_height'     => array(
								'type'        => 'object',
								'description' => 'Line height {size, unit}',
							),
							'letter_spacing'  => array(
								'type'        => 'object',
								'description' => 'Letter spacing {size, unit}',
							),
							'word_spacing'    => array(
								'type'        => 'object',
								'description' => 'Word spacing {size, unit}',
							),
						),
						'required'   => array( 'id' ),
					),
				),
				'include_custom' => array(
					'type'        => 'boolean',
					'description' => 'Include custom colors/fonts in get_colors/get_fonts (default: true)',
					'default'     => true,
				),
				'active_only'    => array(
					'type'        => 'boolean',
					'description' => 'Return only active breakpoints in get_breakpoints (default: false)',
					'default'     => false,
				),
				'regenerate_css' => array(
					'type'        => 'boolean',
					'description' => 'Regenerate CSS after set_colors/set_fonts (default: true)',
					'default'     => true,
				),
			),
			'required'   => array( 'action' ),
		);
	}

	/**
	 * Execute tool
	 *
	 * @since 1.1.0
	 * @param array $args Tool arguments.
	 * @return array
	 */
	public function execute( $args ) {
		// Verify Elementor is active
		if ( ! $this->verify_elementor_active() ) {
			return $this->format_error( 'Elementor is not active or loaded.', 'elementor_not_active' );
		}

		$action = $args['action'];

		switch ( $action ) {
			case 'get_colors':
				return $this->handle_get_colors( $args );
			case 'set_colors':
				return $this->handle_set_colors( $args );
			case 'get_fonts':
				return $this->handle_get_fonts( $args );
			case 'set_fonts':
				return $this->handle_set_fonts( $args );
			case 'get_breakpoints':
				return $this->handle_get_breakpoints( $args );
			default:
				return $this->format_error( "Unknown action: {$action}", 'invalid_action' );
		}
	}

	/**
	 * Handle get_colors action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_get_colors( $args ) {
		if ( ! $this->check_permissions( 'edit_theme_options' ) ) {
			return $this->format_error( 'Insufficient permissions to access global colors.', 'permission_denied' );
		}

		try {
			$kits_manager = Plugin::$instance->kits_manager;
			$active_kit = $kits_manager->get_active_kit();

			if ( ! $active_kit ) {
				return $this->format_error( 'No active kit found.', 'no_active_kit' );
			}

			$kit_id = $active_kit->get_id();
			$include_custom = isset( $args['include_custom'] ) ? $args['include_custom'] : true;

			$system_colors = $active_kit->get_settings( 'system_colors' );
			$custom_colors = $include_custom ? $active_kit->get_settings( 'custom_colors' ) : array();

			$formatted_system = $this->format_colors( $system_colors, 'system' );
			$formatted_custom = $this->format_colors( $custom_colors, 'custom' );

			return $this->format_success(
				array(
					'kit_id'        => $kit_id,
					'system_colors' => $formatted_system,
					'custom_colors' => $formatted_custom,
					'total_system'  => count( $formatted_system ),
					'total_custom'  => count( $formatted_custom ),
				),
				sprintf( 'Retrieved %d system colors and %d custom colors from kit #%d.', count( $formatted_system ), count( $formatted_custom ), $kit_id )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle set_colors action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_set_colors( $args ) {
		if ( ! $this->check_permissions( 'edit_theme_options' ) ) {
			return $this->format_error( 'Insufficient permissions to update global colors.', 'permission_denied' );
		}

		if ( empty( $args['colors'] ) || ! is_array( $args['colors'] ) ) {
			return $this->format_error( 'Colors array is required for set_colors action.', 'missing_colors' );
		}

		$colors = $args['colors'];
		$regenerate_css = isset( $args['regenerate_css'] ) ? $args['regenerate_css'] : true;

		try {
			$kits_manager = Plugin::$instance->kits_manager;
			$active_kit = $kits_manager->get_active_kit();

			if ( ! $active_kit ) {
				return $this->format_error( 'No active kit found.', 'no_active_kit' );
			}

			$kit_id = $active_kit->get_id();
			$system_colors = $active_kit->get_settings( 'system_colors' );
			$custom_colors = $active_kit->get_settings( 'custom_colors' );

			if ( ! is_array( $custom_colors ) ) {
				$custom_colors = array();
			}

			$updated_system = array();
			$updated_custom = array();
			$added_custom = array();

			foreach ( $colors as $color_update ) {
				if ( ! isset( $color_update['id'] ) || ! isset( $color_update['color'] ) ) {
					continue;
				}

				$color_id = $color_update['id'];
				$color_value = $color_update['color'];
				$color_title = isset( $color_update['title'] ) ? $color_update['title'] : '';

				if ( ! $this->is_valid_color( $color_value ) ) {
					return $this->format_error( sprintf( 'Invalid color value for ID "%s": %s', $color_id, $color_value ), 'invalid_color_value' );
				}

				$is_system = in_array( $color_id, $this->system_color_ids, true );

				if ( $is_system ) {
					$found = false;
					if ( is_array( $system_colors ) ) {
						foreach ( $system_colors as &$sys_color ) {
							if ( isset( $sys_color['_id'] ) && $sys_color['_id'] === $color_id ) {
								$sys_color['color'] = $color_value;
								if ( ! empty( $color_title ) ) {
									$sys_color['title'] = $color_title;
								}
								$found = true;
								$updated_system[] = $color_id;
								break;
							}
						}
					}
					if ( ! $found ) {
						return $this->format_error( sprintf( 'System color "%s" not found in kit.', $color_id ), 'system_color_not_found' );
					}
				} else {
					$found = false;
					foreach ( $custom_colors as &$cust_color ) {
						if ( isset( $cust_color['_id'] ) && $cust_color['_id'] === $color_id ) {
							$cust_color['color'] = $color_value;
							if ( ! empty( $color_title ) ) {
								$cust_color['title'] = $color_title;
							}
							$found = true;
							$updated_custom[] = $color_id;
							break;
						}
					}
					if ( ! $found ) {
						$custom_colors[] = array(
							'_id'   => $color_id,
							'title' => ! empty( $color_title ) ? $color_title : ucfirst( $color_id ),
							'color' => $color_value,
						);
						$added_custom[] = $color_id;
					}
				}
			}

			$settings_update = array(
				'settings' => array(
					'system_colors' => $system_colors,
					'custom_colors' => $custom_colors,
				),
			);

			$saved = $active_kit->save( $settings_update );

			if ( ! $saved ) {
				return $this->format_error( 'Failed to save kit settings.', 'save_failed' );
			}

			if ( $regenerate_css ) {
				Plugin::$instance->files_manager->clear_cache();
			}

			return $this->format_success(
				array(
					'kit_id'          => $kit_id,
					'updated_system'  => $updated_system,
					'updated_custom'  => $updated_custom,
					'added_custom'    => $added_custom,
					'css_regenerated' => $regenerate_css,
				),
				sprintf( 'Updated %d system colors, %d custom colors, and added %d new custom colors.', count( $updated_system ), count( $updated_custom ), count( $added_custom ) )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle get_fonts action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_get_fonts( $args ) {
		if ( ! $this->check_permissions( 'edit_theme_options' ) ) {
			return $this->format_error( 'Insufficient permissions to access global fonts.', 'permission_denied' );
		}

		try {
			$kits_manager = Plugin::$instance->kits_manager;
			$active_kit = $kits_manager->get_active_kit();

			if ( ! $active_kit ) {
				return $this->format_error( 'No active kit found.', 'no_active_kit' );
			}

			$kit_id = $active_kit->get_id();
			$include_custom = isset( $args['include_custom'] ) ? $args['include_custom'] : true;

			$system_typography = $active_kit->get_settings( 'system_typography' );
			$custom_typography = $include_custom ? $active_kit->get_settings( 'custom_typography' ) : array();
			$default_generic_fonts = $active_kit->get_settings( 'default_generic_fonts' );

			$typography_prefix = Global_Typography::TYPOGRAPHY_GROUP_PREFIX;

			$formatted_system = $this->format_typography( $system_typography, 'system', $typography_prefix );
			$formatted_custom = $this->format_typography( $custom_typography, 'custom', $typography_prefix );

			return $this->format_success(
				array(
					'kit_id'               => $kit_id,
					'system_typography'    => $formatted_system,
					'custom_typography'    => $formatted_custom,
					'total_system'         => count( $formatted_system ),
					'total_custom'         => count( $formatted_custom ),
					'fallback_font_family' => $default_generic_fonts,
				),
				sprintf( 'Retrieved %d system fonts and %d custom fonts from kit #%d.', count( $formatted_system ), count( $formatted_custom ), $kit_id )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle set_fonts action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_set_fonts( $args ) {
		if ( ! $this->check_permissions( 'edit_theme_options' ) ) {
			return $this->format_error( 'Insufficient permissions to update global fonts.', 'permission_denied' );
		}

		if ( empty( $args['fonts'] ) || ! is_array( $args['fonts'] ) ) {
			return $this->format_error( 'Fonts array is required for set_fonts action.', 'missing_fonts' );
		}

		$fonts = $args['fonts'];
		$regenerate_css = isset( $args['regenerate_css'] ) ? $args['regenerate_css'] : true;

		try {
			$kits_manager = Plugin::$instance->kits_manager;
			$active_kit = $kits_manager->get_active_kit();

			if ( ! $active_kit ) {
				return $this->format_error( 'No active kit found.', 'no_active_kit' );
			}

			$kit_id = $active_kit->get_id();
			$system_typography = $active_kit->get_settings( 'system_typography' );
			$custom_typography = $active_kit->get_settings( 'custom_typography' );

			if ( ! is_array( $system_typography ) ) {
				$system_typography = array();
			}
			if ( ! is_array( $custom_typography ) ) {
				$custom_typography = array();
			}

			$prefix = Global_Typography::TYPOGRAPHY_GROUP_PREFIX;

			$updated_system = array();
			$updated_custom = array();
			$added_custom = array();

			foreach ( $fonts as $font_update ) {
				if ( empty( $font_update['id'] ) ) {
					continue;
				}

				$font_id = $font_update['id'];
				$is_system = in_array( $font_id, $this->system_typography_ids, true );
				$typography_props = $this->build_typography_properties( $font_update, $prefix );

				if ( $is_system ) {
					$found = false;
					foreach ( $system_typography as &$sys_typo ) {
						if ( isset( $sys_typo['_id'] ) && $sys_typo['_id'] === $font_id ) {
							$sys_typo = array_merge( $sys_typo, $typography_props );
							if ( isset( $font_update['title'] ) ) {
								$sys_typo['title'] = $font_update['title'];
							}
							$found = true;
							$updated_system[] = $font_id;
							break;
						}
					}
					if ( ! $found ) {
						return $this->format_error( sprintf( 'System typography "%s" not found in kit.', $font_id ), 'system_typography_not_found' );
					}
				} else {
					$found = false;
					foreach ( $custom_typography as &$cust_typo ) {
						if ( isset( $cust_typo['_id'] ) && $cust_typo['_id'] === $font_id ) {
							$cust_typo = array_merge( $cust_typo, $typography_props );
							if ( isset( $font_update['title'] ) ) {
								$cust_typo['title'] = $font_update['title'];
							}
							$found = true;
							$updated_custom[] = $font_id;
							break;
						}
					}
					if ( ! $found ) {
						$new_typo = array_merge(
							array(
								'_id'   => $font_id,
								'title' => isset( $font_update['title'] ) ? $font_update['title'] : ucfirst( str_replace( array( '-', '_' ), ' ', $font_id ) ),
							),
							$typography_props
						);
						$custom_typography[] = $new_typo;
						$added_custom[] = $font_id;
					}
				}
			}

			$settings_update = array(
				'settings' => array(
					'system_typography' => $system_typography,
					'custom_typography' => $custom_typography,
				),
			);

			$saved = $active_kit->save( $settings_update );

			if ( ! $saved ) {
				return $this->format_error( 'Failed to save kit settings.', 'save_failed' );
			}

			if ( $regenerate_css ) {
				Plugin::$instance->files_manager->clear_cache();
			}

			return $this->format_success(
				array(
					'kit_id'          => $kit_id,
					'updated_system'  => $updated_system,
					'updated_custom'  => $updated_custom,
					'added_custom'    => $added_custom,
					'css_regenerated' => $regenerate_css,
				),
				sprintf( 'Updated %d system fonts, %d custom fonts, and added %d new custom fonts.', count( $updated_system ), count( $updated_custom ), count( $added_custom ) )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle get_breakpoints action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_get_breakpoints( $args ) {
		if ( ! $this->check_permissions( 'edit_posts' ) ) {
			return $this->format_error( 'Insufficient permissions to access breakpoints.', 'permission_denied' );
		}

		try {
			$breakpoints_manager = Plugin::$instance->breakpoints;
			$active_only = isset( $args['active_only'] ) ? $args['active_only'] : false;

			if ( $active_only ) {
				$breakpoints = $breakpoints_manager->get_active_breakpoints();
			} else {
				$breakpoints = $breakpoints_manager->get_breakpoints();
			}

			$formatted_breakpoints = array();

			foreach ( $breakpoints as $breakpoint_name => $breakpoint ) {
				$formatted_breakpoints[ $breakpoint_name ] = array(
					'name'          => $breakpoint_name,
					'label'         => $breakpoint->get_label(),
					'value'         => $breakpoint->get_value(),
					'default_value' => $breakpoint->get_default_value(),
					'direction'     => $breakpoint->get_direction(),
					'is_enabled'    => $breakpoint->is_enabled(),
					'is_custom'     => $breakpoint->is_custom(),
				);

				if ( method_exists( $breakpoints_manager, 'get_device_min_breakpoint' ) ) {
					$formatted_breakpoints[ $breakpoint_name ]['min_breakpoint'] = $breakpoints_manager->get_device_min_breakpoint( $breakpoint_name );
				}
			}

			$active_devices = $breakpoints_manager->get_active_devices_list();

			$desktop_min_point = method_exists( $breakpoints_manager, 'get_desktop_min_point' )
				? $breakpoints_manager->get_desktop_min_point()
				: null;

			$has_custom = method_exists( $breakpoints_manager, 'has_custom_breakpoints' )
				? $breakpoints_manager->has_custom_breakpoints()
				: false;

			return $this->format_success(
				array(
					'breakpoints'            => $formatted_breakpoints,
					'active_devices'         => $active_devices,
					'desktop_min_point'      => $desktop_min_point,
					'has_custom_breakpoints' => $has_custom,
					'total_breakpoints'      => count( $formatted_breakpoints ),
				),
				sprintf( 'Retrieved %d breakpoints (%d active).', count( $formatted_breakpoints ), count( $active_devices ) )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Format colors array
	 *
	 * @param array  $colors Colors from kit.
	 * @param string $type   Type (system or custom).
	 * @return array
	 */
	private function format_colors( $colors, $type ) {
		$formatted = array();
		if ( is_array( $colors ) ) {
			foreach ( $colors as $color ) {
				if ( isset( $color['_id'] ) ) {
					$formatted[] = array(
						'id'           => $color['_id'],
						'title'        => isset( $color['title'] ) ? $color['title'] : '',
						'color'        => isset( $color['color'] ) ? $color['color'] : '',
						'type'         => $type,
						'css_variable' => '--e-global-color-' . $color['_id'],
						'reference'    => 'globals/colors?id=' . $color['_id'],
					);
				}
			}
		}
		return $formatted;
	}

	/**
	 * Format typography array
	 *
	 * @param array  $typography Typography from kit.
	 * @param string $type       Type (system or custom).
	 * @param string $prefix     Typography field prefix.
	 * @return array
	 */
	private function format_typography( $typography, $type, $prefix ) {
		$formatted = array();
		if ( is_array( $typography ) ) {
			foreach ( $typography as $typo ) {
				if ( isset( $typo['_id'] ) ) {
					$id = $typo['_id'];
					$item = array(
						'id'        => $id,
						'title'     => isset( $typo['title'] ) ? $typo['title'] : '',
						'type'      => $type,
						'reference' => 'globals/typography?id=' . $id,
					);

					$properties = array();
					$prop_keys = array( 'font_family', 'font_size', 'font_weight', 'text_transform', 'font_style', 'text_decoration', 'line_height', 'letter_spacing', 'word_spacing' );
					foreach ( $prop_keys as $key ) {
						$full_key = $prefix . $key;
						if ( isset( $typo[ $full_key ] ) ) {
							$properties[ $key ] = $typo[ $full_key ];
						}
					}
					$item['properties'] = $properties;

					$item['css_variables'] = array(
						'font_family'     => '--e-global-typography-' . $id . '-font-family',
						'font_size'       => '--e-global-typography-' . $id . '-font-size',
						'font_weight'     => '--e-global-typography-' . $id . '-font-weight',
						'text_transform'  => '--e-global-typography-' . $id . '-text-transform',
						'font_style'      => '--e-global-typography-' . $id . '-font-style',
						'text_decoration' => '--e-global-typography-' . $id . '-text-decoration',
						'line_height'     => '--e-global-typography-' . $id . '-line-height',
						'letter_spacing'  => '--e-global-typography-' . $id . '-letter-spacing',
						'word_spacing'    => '--e-global-typography-' . $id . '-word-spacing',
					);

					$formatted[] = $item;
				}
			}
		}
		return $formatted;
	}

	/**
	 * Build typography properties with prefixed keys
	 *
	 * @param array  $font_update Font update data.
	 * @param string $prefix      Typography field prefix.
	 * @return array
	 */
	private function build_typography_properties( $font_update, $prefix ) {
		$props = array();
		$mappings = array(
			'font_family'     => $prefix . 'font_family',
			'font_size'       => $prefix . 'font_size',
			'font_weight'     => $prefix . 'font_weight',
			'text_transform'  => $prefix . 'text_transform',
			'font_style'      => $prefix . 'font_style',
			'text_decoration' => $prefix . 'text_decoration',
			'line_height'     => $prefix . 'line_height',
			'letter_spacing'  => $prefix . 'letter_spacing',
			'word_spacing'    => $prefix . 'word_spacing',
		);

		foreach ( $mappings as $input_key => $elementor_key ) {
			if ( isset( $font_update[ $input_key ] ) ) {
				$props[ $elementor_key ] = $font_update[ $input_key ];
			}
		}

		if ( ! empty( $props ) ) {
			$props[ $prefix . 'typography' ] = 'custom';
		}

		return $props;
	}

	/**
	 * Validate hex color
	 *
	 * @param string $color Color value.
	 * @return bool
	 */
	private function is_valid_color( $color ) {
		return (bool) preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})$/', $color );
	}
}
