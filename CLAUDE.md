# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Elementor MCP is a WordPress plugin implementing a Model Context Protocol (MCP) server for Elementor. It enables AI assistants (Claude Desktop, web apps) to programmatically interact with Elementor's page builder through JSON-RPC 2.0.

**Requirements:** PHP 7.4+, WordPress 6.6+, Elementor 3.0+

## Commands

```bash
# Run MCP server (Claude Desktop integration)
php mcp-server.php

# Install dependencies (optional - has fallbacks)
composer install

# Code standards
composer lint
composer lint:fix

# Run tests
composer test
```

## Architecture

### Entry Points

| File | Purpose |
|------|---------|
| `elementor-mcp.php` | WordPress plugin bootstrap (hooks into `plugins_loaded` priority 11) |
| `mcp-server.php` | CLI entry for MCP server - bootstraps WordPress, initializes STDIO transport |
| `http-server.php` | HTTP/REST API entry point |

### Core Components

```
MCP Client (Claude Desktop)
    ↓ JSON-RPC 2.0
Transport Layer (STDIO or HTTP)
    ↓
MCP_Server (class-mcp-server.php) - routes methods, handles protocol
    ↓
Tool_Manager (class-tool-manager.php) - registry, auto-discovery
    ↓
Base_Tool subclasses - execute operations against Elementor API
```

### Transport Layer

- **STDIO Transport** (`includes/transport/class-stdio-transport.php`): Primary for Claude Desktop. Reads STDIN, writes JSON to STDOUT, logs to STDERR only.
- **HTTP Transport** (`includes/transport/class-http-transport.php`): REST API at `/wp-json/elementor-mcp/v1/rpc`. Supports CORS, API key auth, rate limiting.

**Critical STDIO rule:** Never use `echo`, `print`, or `var_dump` - they corrupt STDOUT. All logs must go to STDERR.

### Tool System

Tools are auto-discovered from `includes/tools/` subdirectories:
- `elementor/` - Core info and element operations (13+ tools)
- `widgets/` - Widget management (6 tools)
- `documents/` - Page/document operations (6 tools)
- `templates/` - Template CRUD (5 tools)
- `settings/` - Global colors, fonts, breakpoints (5 tools)
- `pexels/` - Image library integration (7 tools)

Note: `rag/` tools exist but are disabled in Tool_Manager. See `TOOL_OPTIMIZATION_PLAN.md` for consolidation roadmap.

**Creating a new tool:**
1. Create `class-{name}.php` in appropriate subdirectory
2. Extend `Base_Tool` from namespace `ElementorMCP\Tools`
3. Implement: `get_name()`, `get_description()`, `get_input_schema()`, `execute($args)`
4. Tool is auto-registered on next load

```php
namespace ElementorMCP\Tools\Widgets;

class My_Tool extends \ElementorMCP\Tools\Base_Tool {
    public function get_name() { return 'my_tool'; }
    public function get_description() { return 'Description for MCP'; }
    public function get_input_schema() {
        return [
            'type' => 'object',
            'properties' => [...],
            'required' => [...]
        ];
    }
    public function execute($args) {
        // Use $this->verify_elementor_active(), $this->format_success(), $this->format_error()
        return $this->format_success($data);
    }
}
```

### Plugin Singleton Pattern

```php
// Access plugin instance
$plugin = ElementorMCP\Plugin::instance();

// Plugin fires these hooks:
// - elementor_mcp/loaded - after instantiation
// - elementor_mcp/init - after components initialized
```

### WordPress Hooks

**Tool lifecycle:**
- `elementor_mcp/tools/manager_init` - Tool_Manager initialized
- `elementor_mcp/tools/auto_discover_complete` - After tool discovery
- `elementor_mcp/tool/before_execute` - Before any tool runs
- `elementor_mcp/tool/{tool_name}/before_execute` - Before specific tool
- `elementor_mcp/tool/after_execute` - After any tool runs

**Filter:** `elementor_mcp/tools/list` - Modify tools list before sending to client

### Configuration

`config.php` defines:
- `ELEMENTOR_MCP_WP_ROOT` - WordPress installation path
- `ELEMENTOR_MCP_LOG_LEVEL` - debug|info|warning|error
- `ELEMENTOR_MCP_LOG_FILE` - Log file path

### MCP Protocol

Server implements MCP protocol version `2024-11-05` with methods:
- `initialize` / `initialized`
- `tools/list` / `tools/call`
- `resources/list` / `resources/read` (stub)
- `prompts/list` / `prompts/get` (stub)
- `ping`

### Validation

`Schema_Validator` handles JSON schema validation. Uses `justinrainbow/json-schema` if available, otherwise falls back to basic validation supporting: type checking, required fields, minLength/maxLength, minimum/maximum, pattern, enum.

### Caching

- `Page_Cache` - Caches page data, invalidated on Elementor save
- `Element_Cache` - Caches element data
- `Component_Factory` - Singleton factory with instance caching

Cache invalidation hooks into `elementor/editor/after_save` and `elementor/document/after_save`.

## Key Files Reference

| Path | Purpose |
|------|---------|
| `includes/class-plugin.php` | Main singleton, initializes all components |
| `includes/class-mcp-server.php` | JSON-RPC 2.0 handler, method routing |
| `includes/class-logger.php` | Multi-output logging (file, STDERR, WP) |
| `includes/class-security.php` | Capability checks, rate limiting |
| `includes/tools/class-base-tool.php` | Abstract base for all tools |
| `includes/tools/class-tool-manager.php` | Tool registry and auto-discovery |
| `includes/tools/class-schema-validator.php` | JSON schema validation |
| `logs/mcp.log` | Server operation logs |
