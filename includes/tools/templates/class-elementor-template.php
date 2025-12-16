<?php
/**
 * Elementor Template Tool (Consolidated)
 *
 * Unified tool for all Elementor template operations.
 * Replaces: list_templates, get_template, save_template, import_template, export_template
 *
 * @package ElementorMCP
 * @since 1.1.0
 */

namespace ElementorMCP\Tools\Templates;

use ElementorMCP\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor Template Tool
 *
 * @since 1.1.0
 */
class Elementor_Template extends Base_Tool {

	/**
	 * Get tool name
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_name() {
		return 'elementor_template';
	}

	/**
	 * Get tool description
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public function get_description() {
		return 'Unified template operations: list (browse templates), get (retrieve full template), save (create new), import (from JSON or remote), export (to JSON). Actions: list, get (requires template_id), save (requires title, type), import (requires template_data or template_id), export (requires template_id).';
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
				'action'        => array(
					'type'        => 'string',
					'enum'        => array( 'list', 'get', 'save', 'import', 'export' ),
					'description' => 'Template operation to perform',
				),
				'template_id'   => array(
					'type'        => 'string',
					'description' => 'Template ID (for get, export actions)',
				),
				'type'          => array(
					'type'        => 'string',
					'description' => 'Template type (for list filter or save)',
					'enum'        => array( 'page', 'section', 'widget', 'header', 'footer', 'single', 'archive', 'all' ),
				),
				'source'        => array(
					'type'        => 'string',
					'description' => 'Template source (for list, get)',
					'enum'        => array( 'local', 'remote', 'all' ),
					'default'     => 'local',
				),
				'title'         => array(
					'type'        => 'string',
					'description' => 'Template title (for save)',
				),
				'content'       => array(
					'type'        => 'array',
					'description' => 'Template elements array (for save)',
					'items'       => array( 'type' => 'object' ),
				),
				'page_settings' => array(
					'type'        => 'object',
					'description' => 'Template page settings (for save, import)',
				),
				'template_data' => array(
					'type'        => 'object',
					'description' => 'Full template data for import (content, title, type)',
				),
				'import_images' => array(
					'type'        => 'boolean',
					'description' => 'Import images from remote URLs (for import)',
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
		if ( ! $this->verify_elementor_active() ) {
			return $this->format_error( 'Elementor is not active', 'elementor_inactive' );
		}

		if ( ! $this->check_permissions( 'edit_posts' ) ) {
			return $this->format_error( 'Insufficient permissions', 'permission_denied' );
		}

		$action = $args['action'];

		switch ( $action ) {
			case 'list':
				return $this->handle_list( $args );
			case 'get':
				return $this->handle_get( $args );
			case 'save':
				return $this->handle_save( $args );
			case 'import':
				return $this->handle_import( $args );
			case 'export':
				return $this->handle_export( $args );
			default:
				return $this->format_error( "Unknown action: {$action}", 'invalid_action' );
		}
	}

	/**
	 * Handle list action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_list( $args ) {
		$type   = isset( $args['type'] ) ? $args['type'] : 'all';
		$source = isset( $args['source'] ) ? $args['source'] : 'all';

		try {
			$templates_manager = \Elementor\Plugin::$instance->templates_manager;

			$filter_sources = array();
			if ( 'all' !== $source ) {
				$filter_sources[] = $source;
			}

			$templates = $templates_manager->get_templates( $filter_sources );

			if ( 'all' !== $type ) {
				$templates = array_filter( $templates, function( $template ) use ( $type ) {
					return isset( $template['type'] ) && $template['type'] === $type;
				} );
			}

			$formatted_templates = array();
			foreach ( $templates as $template ) {
				$formatted_templates[] = array(
					'template_id' => $template['template_id'],
					'title'       => $template['title'],
					'type'        => $template['type'],
					'source'      => $template['source'],
					'thumbnail'   => isset( $template['thumbnail'] ) ? $template['thumbnail'] : '',
					'date'        => isset( $template['date'] ) ? $template['date'] : '',
					'author'      => isset( $template['author'] ) ? $template['author'] : '',
					'url'         => isset( $template['url'] ) ? $template['url'] : '',
				);
			}

			return $this->format_success(
				array(
					'templates' => $formatted_templates,
					'count'     => count( $formatted_templates ),
					'filters'   => array( 'type' => $type, 'source' => $source ),
				),
				sprintf( 'Found %d templates', count( $formatted_templates ) )
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to list templates: ' . $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle get action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_get( $args ) {
		if ( empty( $args['template_id'] ) ) {
			return $this->format_error( 'template_id is required for get action', 'missing_template_id' );
		}

		$template_id = $args['template_id'];
		$source      = isset( $args['source'] ) ? $args['source'] : 'local';

		try {
			$templates_manager = \Elementor\Plugin::$instance->templates_manager;
			$source_instance   = $templates_manager->get_source( $source );

			if ( ! $source_instance ) {
				return $this->format_error( 'Invalid template source: ' . $source, 'invalid_source' );
			}

			$template_item = $source_instance->get_item( $template_id );

			if ( is_wp_error( $template_item ) ) {
				return $this->format_error( 'Failed to get template: ' . $template_item->get_error_message(), 'template_error' );
			}

			$template_data = $source_instance->get_data( array(
				'template_id'        => $template_id,
				'with_page_settings' => true,
			) );

			if ( is_wp_error( $template_data ) ) {
				return $this->format_error( 'Failed to get template data: ' . $template_data->get_error_message(), 'template_data_error' );
			}

			return $this->format_success(
				array(
					'template_id'   => $template_item['template_id'],
					'title'         => $template_item['title'],
					'type'          => $template_item['type'],
					'source'        => $template_item['source'],
					'content'       => isset( $template_data['content'] ) ? $template_data['content'] : array(),
					'page_settings' => isset( $template_data['page_settings'] ) ? $template_data['page_settings'] : array(),
					'metadata'      => array(
						'thumbnail' => isset( $template_item['thumbnail'] ) ? $template_item['thumbnail'] : '',
						'date'      => isset( $template_item['date'] ) ? $template_item['date'] : '',
						'author'    => isset( $template_item['author'] ) ? $template_item['author'] : '',
						'url'       => isset( $template_item['url'] ) ? $template_item['url'] : '',
					),
				),
				'Template retrieved successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to get template: ' . $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle save action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_save( $args ) {
		if ( empty( $args['title'] ) ) {
			return $this->format_error( 'title is required for save action', 'missing_title' );
		}

		if ( empty( $args['type'] ) || $args['type'] === 'all' ) {
			return $this->format_error( 'type is required for save action', 'missing_type' );
		}

		if ( ! $this->check_permissions( 'publish_posts' ) ) {
			return $this->format_error( 'Insufficient permissions to create template', 'permission_denied' );
		}

		$title         = $args['title'];
		$type          = $args['type'];
		$content       = isset( $args['content'] ) ? $args['content'] : array();
		$page_settings = isset( $args['page_settings'] ) ? $args['page_settings'] : array();

		try {
			$document = \Elementor\Plugin::$instance->documents->create(
				$type,
				array(
					'post_title'  => $title,
					'post_status' => 'publish',
					'post_type'   => 'elementor_library',
				)
			);

			if ( is_wp_error( $document ) ) {
				return $this->format_error( 'Failed to create template: ' . $document->get_error_message(), 'create_error' );
			}

			$template_id = $document->get_main_id();

			if ( ! empty( $content ) || ! empty( $page_settings ) ) {
				$document->save( array(
					'elements' => $content,
					'settings' => $page_settings,
				) );
			}

			wp_set_object_terms( $template_id, $type, 'elementor_library_type' );

			$templates_manager = \Elementor\Plugin::$instance->templates_manager;
			$local_source      = $templates_manager->get_source( 'local' );
			$template_data     = $local_source->get_item( $template_id );

			return $this->format_success(
				array(
					'template_id' => $template_id,
					'title'       => $template_data['title'],
					'type'        => $template_data['type'],
					'url'         => $template_data['url'],
					'edit_url'    => admin_url( 'post.php?post=' . $template_id . '&action=elementor' ),
					'export_link' => isset( $template_data['export_link'] ) ? $template_data['export_link'] : '',
					'status'      => 'publish',
				),
				'Template created successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to save template: ' . $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle import action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_import( $args ) {
		$import_images = isset( $args['import_images'] ) ? (bool) $args['import_images'] : true;

		try {
			$templates_manager = \Elementor\Plugin::$instance->templates_manager;
			$local_source      = $templates_manager->get_source( 'local' );

			if ( ! $local_source ) {
				return $this->format_error( 'Local template source not available', 'source_error' );
			}

			if ( isset( $args['template_data'] ) ) {
				$template_data = $args['template_data'];

				if ( empty( $template_data['content'] ) || empty( $template_data['title'] ) || empty( $template_data['type'] ) ) {
					return $this->format_error( 'Template data must include content, title, and type', 'invalid_template_data' );
				}

				if ( $import_images ) {
					$template_data['content'] = $this->process_import_images( $template_data['content'] );
				}

				$save_data = array(
					'content'       => $template_data['content'],
					'title'         => $template_data['title'],
					'type'          => $template_data['type'],
					'page_settings' => isset( $template_data['page_settings'] ) ? $template_data['page_settings'] : array(),
				);

			} elseif ( isset( $args['template_id'] ) ) {
				$remote_template_id = $args['template_id'];
				$remote_source      = $templates_manager->get_source( 'remote' );

				if ( ! $remote_source ) {
					return $this->format_error( 'Remote template source not available', 'source_error' );
				}

				$remote_data = $remote_source->get_data( array(
					'template_id'        => $remote_template_id,
					'with_page_settings' => true,
				) );

				if ( is_wp_error( $remote_data ) ) {
					return $this->format_error( 'Failed to get remote template: ' . $remote_data->get_error_message(), 'remote_error' );
				}

				$remote_item = $remote_source->get_item( $remote_template_id );

				$save_data = array(
					'content'       => $remote_data['content'],
					'title'         => $remote_item['title'],
					'type'          => $remote_item['type'],
					'page_settings' => isset( $remote_data['page_settings'] ) ? $remote_data['page_settings'] : array(),
				);
			} else {
				return $this->format_error( 'Either template_data or template_id must be provided', 'missing_input' );
			}

			$template_id = $local_source->save_item( $save_data );

			if ( is_wp_error( $template_id ) ) {
				return $this->format_error( 'Failed to save template: ' . $template_id->get_error_message(), 'save_error' );
			}

			$imported_template = $local_source->get_item( $template_id );

			return $this->format_success(
				array(
					'template_id'   => $template_id,
					'title'         => $imported_template['title'],
					'type'          => $imported_template['type'],
					'url'           => $imported_template['url'],
					'export_link'   => isset( $imported_template['export_link'] ) ? $imported_template['export_link'] : '',
					'import_method' => isset( $args['template_data'] ) ? 'json_data' : 'remote_id',
				),
				'Template imported successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to import template: ' . $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Handle export action
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	private function handle_export( $args ) {
		if ( empty( $args['template_id'] ) ) {
			return $this->format_error( 'template_id is required for export action', 'missing_template_id' );
		}

		$template_id = absint( $args['template_id'] );

		try {
			$post = get_post( $template_id );

			if ( ! $post ) {
				return $this->format_error( 'Template not found', 'template_not_found' );
			}

			if ( 'elementor_library' !== $post->post_type ) {
				return $this->format_error( 'Post is not an Elementor template', 'invalid_template_type' );
			}

			if ( ! current_user_can( 'edit_post', $template_id ) ) {
				return $this->format_error( 'Insufficient permissions to export this template', 'permission_denied' );
			}

			$document = \Elementor\Plugin::$instance->documents->get( $template_id );

			if ( ! $document ) {
				return $this->format_error( 'Failed to load template document', 'document_error' );
			}

			$template_data = $document->get_export_data();

			if ( empty( $template_data['content'] ) ) {
				return $this->format_error( 'Template is empty', 'empty_template' );
			}

			$export_data = array(
				'content'       => $template_data['content'],
				'page_settings' => $template_data['settings'],
				'version'       => \Elementor\DB::DB_VERSION,
				'title'         => $document->get_main_post()->post_title,
				'type'          => \Elementor\TemplateLibrary\Source_Local::get_template_type( $template_id ),
			);

			$filename = 'elementor-' . $template_id . '-' . gmdate( 'Y-m-d' ) . '.json';

			return $this->format_success(
				array(
					'template_id' => $template_id,
					'title'       => $export_data['title'],
					'type'        => $export_data['type'],
					'filename'    => $filename,
					'export_data' => $export_data,
					'json'        => wp_json_encode( $export_data ),
					'version'     => $export_data['version'],
				),
				'Template exported successfully'
			);
		} catch ( \Exception $e ) {
			return $this->format_error( 'Failed to export template: ' . $e->getMessage(), 'execution_error' );
		}
	}

	/**
	 * Process template content to import images
	 *
	 * @param array $content Template content.
	 * @return array Processed content.
	 */
	private function process_import_images( $content ) {
		$import_images = \Elementor\Plugin::$instance->templates_manager->get_import_images_instance();

		return \Elementor\Plugin::$instance->db->iterate_data( $content, function( $element ) use ( $import_images ) {
			foreach ( array( 'image', 'background_image', 'background_video' ) as $control_name ) {
				if ( isset( $element['settings'][ $control_name ] ) && is_array( $element['settings'][ $control_name ] ) ) {
					$attachment = $element['settings'][ $control_name ];
					if ( ! empty( $attachment['url'] ) ) {
						$imported = $import_images->import( $attachment );
						if ( $imported ) {
							$element['settings'][ $control_name ] = $imported;
						}
					}
				}
			}
			return $element;
		} );
	}
}
