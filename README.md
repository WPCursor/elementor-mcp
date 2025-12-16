# Elementor MCP - Model Context Protocol Server for Elementor

A WordPress plugin that provides a Model Context Protocol (MCP) server interface for Elementor, enabling AI assistants like Claude to interact with Elementor's page builder functionality.

## What This Plugin Does

Elementor MCP bridges the gap between AI assistants and Elementor, WordPress's leading page builder. It implements the Model Context Protocol (MCP) to provide:

- **Widget Management**: List, query, and create Elementor widgets
- **Document Operations**: Create, read, update, and save Elementor pages
- **Element Manipulation**: Add, update, delete, move, duplicate, and replace elements
- **Template Management**: List, import, export, and save templates
- **Global Settings**: Access and modify global colors, fonts, and breakpoints
- **Image Integration**: Search and import photos from Pexels

This enables AI assistants to understand, analyze, and modify Elementor sites through a standardized protocol.

## Requirements

- **PHP**: 7.4 or higher
- **WordPress**: 6.6 or higher
- **Elementor**: 3.0.0 or higher (must be installed and activated)
- **Claude Desktop**: Latest version (for AI assistant integration)

## Installation

### Manual Installation

1. Download or clone this repository
2. Place the `elementor-mcp` folder in your WordPress `wp-content/plugins/` directory
3. Copy `config.example.php` to `config.php` and set your WordPress root path
4. Run `composer install` (optional - has fallbacks for validation)
5. Activate the plugin through the WordPress admin panel

### Configuration

Edit `config.php` to set your WordPress installation path:

```php
define('ELEMENTOR_MCP_WP_ROOT', '/path/to/your/wordpress');
define('ELEMENTOR_MCP_LOG_LEVEL', 'error'); // debug, info, warning, error
define('ELEMENTOR_MCP_LOG_FILE', __DIR__ . '/logs/mcp-server.log');
```

### Claude Desktop Integration

Add this configuration to your Claude Desktop config file:

**macOS**: `~/Library/Application Support/Claude/claude_desktop_config.json`

**Windows**: `%APPDATA%\Claude\claude_desktop_config.json`

**Linux**: `~/.config/Claude/claude_desktop_config.json`

```json
{
  "mcpServers": {
    "elementor": {
      "command": "php",
      "args": [
        "/path/to/wordpress/wp-content/plugins/elementor-mcp/mcp-server.php"
      ]
    }
  }
}
```

Replace `/path/to/wordpress/` with your actual WordPress installation path.

## Available MCP Tools

Tools use an **action parameter pattern** for efficiency - related operations are consolidated into single tools.

### Core Consolidated Tools

| Tool | Actions | Description |
|------|---------|-------------|
| `elementor_element` | `add`, `update`, `delete`, `move`, `duplicate`, `replace` | Element CRUD operations |
| `elementor_query` | `get`, `find`, `path`, `siblings` | Element search and navigation |
| `elementor_document` | `get`, `get_raw`, `save`, `update_raw` | Document/page operations |
| `elementor_template` | `list`, `get`, `save`, `import`, `export` | Template management |
| `elementor_widget` | `list`, `schema`, `controls` | Widget information |
| `elementor_kit` | `get_colors`, `set_colors`, `get_fonts`, `set_fonts`, `get_breakpoints` | Global settings |
| `pexels_media` | `search_photos`, `search_videos`, `curated_photos`, `popular_videos`, `get_photo`, `import` | Pexels integration |

### Additional Tools

| Tool | Description |
|------|-------------|
| `create_elementor_page` | Create a new Elementor page |
| `update_page_settings` | Update page-level settings |
| `batch_update_elements` | Update multiple elements at once |
| `create_widget_instance` | Create a new widget instance |
| `create_container` | Create a container element |
| `create_section` | Create a section element |
| `pexels_set_api_key` | Configure Pexels API key |

### Tool Usage Examples

```json
// List all widgets
{"tool": "elementor_widget", "args": {"action": "list"}}

// Get element by ID
{"tool": "elementor_query", "args": {"action": "get", "post_id": 123, "element_id": "abc123"}}

// Add element to page
{"tool": "elementor_element", "args": {"action": "add", "post_id": 123, "parent_id": "xyz", "element": {...}}}

// Search Pexels photos
{"tool": "pexels_media", "args": {"action": "search_photos", "query": "business"}}
```

## Usage Examples

Once configured, interact with Elementor through natural language in Claude Desktop:

```
"Show me all available Elementor widgets"
"Create a new page called 'About Us' with a heading and text widget"
"List all templates in my library"
"What global colors are defined on this site?"
"Search Pexels for business photos and add one to the homepage"
"Update the heading text on page ID 123"
```

## Architecture

```
elementor-mcp/
├── elementor-mcp.php           # WordPress plugin entry point
├── mcp-server.php              # CLI entry point for MCP server
├── http-server.php             # HTTP/REST API entry point
├── config.php                  # Configuration (WordPress path, logging)
├── includes/
│   ├── class-plugin.php        # Main plugin singleton
│   ├── class-mcp-server.php    # MCP protocol implementation
│   ├── class-logger.php        # Multi-output logging
│   ├── class-security.php      # Capability checks, rate limiting
│   ├── transport/              # STDIO and HTTP transport layers
│   ├── tools/                  # MCP tool implementations
│   │   ├── elementor/          # Core element operations
│   │   ├── widgets/            # Widget management
│   │   ├── documents/          # Page/document operations
│   │   ├── templates/          # Template CRUD
│   │   ├── settings/           # Global settings
│   │   └── pexels/             # Image library integration
│   ├── cache/                  # Page and element caching
│   └── integrations/           # Third-party integrations
└── logs/                       # Server logs
```

## Transport Layers

### STDIO Transport (Primary)
Used by Claude Desktop. Reads from STDIN, writes JSON to STDOUT, logs to STDERR.

```bash
php mcp-server.php
```

### HTTP Transport
REST API endpoint for web applications:

```
POST /wp-json/elementor-mcp/v1/rpc
Content-Type: application/json
X-MCP-API-Key: your-api-key

{"jsonrpc":"2.0","method":"tools/list","id":1}
```

## Development

### Code Standards

```bash
composer lint        # Check code standards
composer lint:fix    # Auto-fix code standards
```

### Running Tests

```bash
composer test
```

### Creating Custom Tools

Create a new tool by extending `Base_Tool`:

```php
namespace ElementorMCP\Tools\Widgets;

class My_Custom_Tool extends \ElementorMCP\Tools\Base_Tool {
    public function get_name() {
        return 'my_custom_tool';
    }

    public function get_description() {
        return 'Description shown in MCP tools list';
    }

    public function get_input_schema() {
        return [
            'type' => 'object',
            'properties' => [
                'page_id' => ['type' => 'integer', 'description' => 'Page ID']
            ],
            'required' => ['page_id']
        ];
    }

    public function execute($args) {
        if (!$this->verify_elementor_active()) {
            return $this->format_error('Elementor not active');
        }
        // Your logic here
        return $this->format_success($data);
    }
}
```

Tools are auto-discovered from `includes/tools/` subdirectories.

## Troubleshooting

### Plugin doesn't activate
- Ensure Elementor is installed and activated first
- Check PHP version is 7.4 or higher
- Verify WordPress version is 6.6 or higher

### MCP server not responding
- Check Claude Desktop config file syntax (must be valid JSON)
- Verify file paths are absolute and correct
- Check PHP CLI is available: `php --version`
- Review logs in `logs/mcp.log`

### Connection issues
- Ensure `config.php` has correct WordPress root path
- Check that WordPress can be bootstrapped from CLI
- Verify Elementor plugin is active

## Security

- JSON schema validation for all tool inputs
- WordPress capability checks for sensitive operations
- Rate limiting on HTTP transport
- API key authentication for REST endpoints
- No sensitive data exposed in error messages

## License

GPL v3 or later, same as WordPress and Elementor.

## Credits

- Built on top of [Elementor](https://elementor.com/)
- Implements [Model Context Protocol](https://modelcontextprotocol.io/) (version 2024-11-05)
- Designed for [Claude Desktop](https://claude.ai/desktop)
- Pexels integration via [Pexels API](https://www.pexels.com/api/)
