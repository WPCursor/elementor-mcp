# Elementor MCP Tool Optimization Plan

This document tracks optimizations made to align MCP tools with Elementor's internal architecture.

## Phase 1: Widget and Style Shorthands

### Widget Shorthand (`class-widget-shorthand.php`)
Allows creating common widgets with simplified syntax:
- `heading`: Simple text/HTML headings
- `text`: Text editor widgets
- `image`: Image widgets with src and alt
- `button`: Clickable buttons with text, link, style
- `video`: Video embeds (YouTube, Vimeo, self-hosted)

### Style Shorthand (`class-style-shorthand.php`)
Converts CSS-like properties to Elementor format:
- `padding`, `margin` → `{unit: 'px', top: X, right: X, ...}`
- `background_color` → `{background_background: 'classic', background_color: '#xxx'}`
- `border` → Border style, width, color, radius
- `typography` → Font family, size, weight, style

## Phase 2: Batch Operations

### Build Sections (`class-build-sections.php`)
Batch tool for creating multiple sections in one call:
- Creates containers with proper `isInner` flags
- Supports column layouts with flex configuration
- Uses `flex_wrap: nowrap` for predictable layouts

## Phase 3: Elementor Internal Optimizations

Based on deep analysis of Elementor's core architecture (`/wp-content/plugins/elementor/`), the following optimizations were implemented:

### 3.1 `isInner` Property Requirement

**Finding**: Elementor requires nested containers to have `isInner: true` for proper processing.

**Implementation**: Updated `class-add-section-to-page.php` and `class-build-sections.php`:
```php
// Main section container
'isInner' => false,

// Nested/column containers
'isInner' => true,
```

**Files Modified**:
- `includes/tools/elementor/class-add-section-to-page.php`
- `includes/tools/elementor/class-build-sections.php`

### 3.2 Responsive Shorthand Support

**Finding**: Elementor uses device suffixes for responsive controls:
- Desktop: no suffix (default)
- Tablet: `_tablet`
- Mobile: `_mobile`
- Additional: `_tablet_extra`, `_mobile_extra`, `_laptop`, `_widescreen`

**Implementation**: Style shorthand now accepts responsive values:
```php
// Input
'padding' => [
    'desktop' => 20,
    'tablet'  => 15,
    'mobile'  => 10
]

// Output
'padding' => ['unit' => 'px', 'top' => 20, ...],
'padding_tablet' => ['unit' => 'px', 'top' => 15, ...],
'padding_mobile' => ['unit' => 'px', 'top' => 10, ...]
```

**Files Modified**:
- `includes/tools/utils/class-style-shorthand.php`

### 3.3 Global Colors/Fonts Reference Support

**Finding**: Elementor uses `__globals__` property to reference global colors and fonts:
```php
'__globals__' => [
    'color' => 'globals/colors?id=primary',
    'typography_typography' => 'globals/typography?id=primary'
]
```

**Implementation**: Style shorthand now supports `global:` prefix:
```php
// Input
'color' => 'global:primary',
'typography' => 'global:secondary'

// Output
'__globals__' => [
    'color' => 'globals/colors?id=primary'
],
// or for typography
'__globals__' => [
    'typography_typography' => 'globals/typography?id=secondary'
]
```

**Files Modified**:
- `includes/tools/utils/class-style-shorthand.php`

### 3.4 Typography Group Control Handling

**Finding**: Typography controls require `typography_typography: 'custom'` before individual settings take effect.

**Status**: Already correctly implemented in style shorthand. The `typography` expansion sets:
```php
'typography_typography' => 'custom',
'typography_font_family' => ...,
'typography_font_size' => ...,
// etc.
```

## Phase 4: Screenshot Capture Tools

External API-based screenshot capture for shared hosting compatibility:

### Tools Created
1. **`screenshot_setup`**: Configure or check screenshot provider status
2. **`capture_page_screenshot`**: Capture single viewport screenshot
3. **`capture_responsive_screenshots`**: Capture mobile, tablet, desktop in one call

### Supported Providers
- ScreenshotOne (default, pre-configured)
- ApiFlash
- Screenshotlayer
- ScreenshotMachine

### Default Configuration
Pre-configured with ScreenshotOne API key - works out-of-box, no setup required.

**Files Created**:
- `includes/tools/screenshots/class-screenshot-setup.php`
- `includes/tools/screenshots/class-capture-page-screenshot.php`
- `includes/tools/screenshots/class-capture-responsive-screenshots.php`
- `includes/tools/utils/class-screenshot-capture.php`

## Key Elementor Architecture Insights

### Document Structure
Elements stored in `_elementor_data` post meta as JSON:
```json
{
    "id": "abc123",
    "elType": "container",
    "isInner": false,
    "settings": {...},
    "elements": [...]
}
```

### Element Types
- `container`: Modern layout element (replaces sections/columns)
- `widget`: Content widgets (heading, text, image, etc.)
- `section`: Legacy layout (deprecated but still supported)
- `column`: Legacy column (deprecated)

### Control Types Referenced
- **Dimensions**: `padding`, `margin`, `border_radius`
- **Slider**: `width`, `min_height`
- **Color**: `color`, `background_color`
- **Typography**: Group control with multiple sub-controls
- **URL**: `link` with `url`, `is_external`, `nofollow`

### CSS Generation Pipeline
1. Element settings stored in document data
2. On render, controls generate CSS from settings
3. Responsive CSS uses media queries with Elementor breakpoints
4. Global styles referenced via kit settings

## Phase 5: Streamline Integration (Native)

Direct integration with Streamline's REST API for icons, illustrations, emojis, and design elements.

### Architecture
```
Claude/AI Client
    ↓ MCP Protocol
Elementor MCP Server
    ├── Elementor Tools
    ├── Pexels Tools (photos/videos)
    └── Streamline Tools (icons/illustrations/emojis)
            ↓ REST API
        Streamline HQ API
```

### Tools Created
1. **`streamline_setup`**: Check or configure Streamline API
   - `action="check"`: Check configuration status
   - `action="configure"`: Set custom API key
   - `action="styles"`: List available icon styles
   - `action="types"`: List asset types

2. **`streamline_search`**: Search for design assets
   - `type`: icons, illustrations, emojis, elements
   - `query`: Search term
   - `style`: Filter by style (line, solid, flat, duo, etc.)
   - `tier`: all, free, premium
   - `limit`, `offset`: Pagination

3. **`streamline_import`**: Import asset to media library
   - `asset_id`: Asset ID from search
   - `family`: Family slug from search
   - `format`: svg or png
   - `size`: PNG size (16-1024px)
   - `color`: PNG color override

### Default Configuration
Pre-configured with API key - works out-of-box:
```
API Key: fTn0JYAIaW3xwDs0.057757ad1c8bcfc8b2e3f47032d039eb
```

### Usage Example
```php
// Search for icons
streamline_search(
    type: "icons",
    query: "arrow",
    style: "line",
    limit: 20
)

// Import to media library
streamline_import(
    asset_id: "arrow-right",
    family: "streamline-light",
    format: "svg"
)

// Use in Elementor widget
{
    "image": {
        "url": "returned_url",
        "id": returned_attachment_id
    }
}
```

### Available Styles
line, solid, flat, duo, color, hand-drawn, outline, filled, sharp, rounded, bold, light, regular, thin, duotone, gradient, isometric, 3d, animated

### Files Created
- `includes/tools/utils/class-streamline-api.php` - REST API utility
- `includes/tools/streamline/class-streamline-setup.php` - Setup tool
- `includes/tools/streamline/class-search-assets.php` - Search tool
- `includes/tools/streamline/class-import-asset.php` - Import tool

### Files Modified
- `includes/tools/class-tool-manager.php` - Added streamline subdirectory

## Phase 5b: External MCP Server Proxy (Advanced)

For servers that support simple JSON-RPC over HTTP (not SSE):

### Files Created
- `includes/tools/utils/class-mcp-proxy.php` - Proxy utility with SSE support
- `includes/tools/proxy/class-manage-external-servers.php` - Server management tool

### Note
Streamline's MCP server uses HTTP+SSE transport which is complex to proxy.
The native REST API integration (Phase 5) is recommended instead.

## Future Enhancement Opportunities

1. **Dynamic Tags Support**: Reference post fields, site info, custom fields
2. **Motion Effects**: Entrance animations, scroll effects
3. **Custom CSS Injection**: Per-element custom CSS
4. **Template Parts**: Header, footer, single post templates
5. **Popup Integration**: Popup creation and trigger configuration
6. **Form Builder**: Contact forms with field configuration
7. **Kit Import/Export**: Full site design transfer
8. **More MCP Integrations**: Figma, Unsplash, other design asset servers
