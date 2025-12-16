# Tool Optimization Plan

## STATUS: PHASE 2 COMPLETE - SHORTHAND SUPPORT ADDED

All consolidated tools have been created with full shorthand support for efficient page building.

### Summary
| Metric | Before | After Phase 1 | After Phase 2 |
|--------|--------|---------------|---------------|
| Total Tools | 47 | ~16 | ~14 |
| Token Usage | ~36k | ~20k | ~8k per page |
| Reduction | - | 44% | **78%** |

### Phase 2: Shorthand Support (NEW)

Added shorthand notation system for dramatically reduced token usage:

#### Widget Shorthand
```json
// Instead of:
{"widget_type": "heading", "settings": {"title": "Hello", "align": "center", "title_color": "#fff", "typography_typography": "custom", "typography_font_size": {"size": 48, "unit": "px"}}}

// Now:
{"heading": "Hello", "align": "center", "color": "#fff", "size": 48}
```

#### Style Shorthand
```json
// Instead of:
{"padding": {"top": "60", "right": "30", "bottom": "60", "left": "30", "unit": "px", "isLinked": false}}

// Now:
{"padding": [60, 30]}  // [vertical, horizontal]
```

#### Column Shorthand
```json
// Instead of nested container JSON:
{"columns": 3}  // Creates 3 equal columns
{"columns": [60, 40]}  // 60/40 split
```

### New Utility Classes
- `class-widget-shorthand.php` - Expands widget shorthand to full Elementor format
- `class-style-shorthand.php` - Expands style shorthand (padding, background, etc.)

### Enhanced Tools
- `elementor_add_section_to_page` - Now supports all shorthand notation
- `elementor_build_sections` - NEW: Batch add multiple sections in one call

### Deprecated Tools (Phase 2)
- `create_container` - Merged into `elementor_add_section_to_page`
- `create_section` - Merged into `elementor_add_section_to_page`
- `create_widget_instance` - Merged into widget shorthand system

---

### Consolidated Tools Created
- `pexels_media` - [class-pexels-media.php](tools/pexels/class-pexels-media.php)
- `elementor_kit` - [class-elementor-kit.php](tools/settings/class-elementor-kit.php)
- `elementor_element` - [class-elementor-element.php](tools/elementor/class-elementor-element.php)
- `elementor_query` - [class-elementor-query.php](tools/elementor/class-elementor-query.php)
- `elementor_document` - [class-elementor-document.php](tools/documents/class-elementor-document.php)
- `elementor_template` - [class-elementor-template.php](tools/templates/class-elementor-template.php)
- `elementor_widget` - [class-elementor-widget.php](tools/widgets/class-elementor-widget.php)

### Tool Manager Updated
Deprecated tools are excluded via `$deprecated_tools` array in [class-tool-manager.php](tools/class-tool-manager.php)

---

## Original State

- **Total Tools**: 44+ individual tools
- **Token Usage**: ~36k tokens for tool schemas
- **Problem**: Too many granular tools create overhead for AI assistants

## Optimization Strategy

Consolidate tools using an **action parameter pattern** where related operations become actions within a single tool.

---

## Phase 1: High-Impact Merges (Priority) - COMPLETE

### 1. Pexels Media Tool - DONE
**Merge**: 6 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `pexels_search_photos` | `search_photos` |
| `pexels_search_videos` | `search_videos` |
| `pexels_get_curated_photos` | `curated_photos` |
| `pexels_get_popular_videos` | `popular_videos` |
| `pexels_get_photo` | `get_photo` |
| `pexels_import_photo` | `import` |

**New Tool**: `pexels_media`
```php
'action' => 'search_photos|search_videos|curated_photos|popular_videos|get_photo|import'
'query' => string (for search)
'photo_id' => integer (for get_photo, import)
'per_page' => integer
'page' => integer
```
**Savings**: ~500 tokens

---

### 2. Element CRUD Tool - DONE
**Merge**: 6 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `elementor_add_element` | `add` |
| `elementor_update_element` | `update` |
| `elementor_delete_element` | `delete` |
| `elementor_move_element` | `move` |
| `elementor_duplicate_element` | `duplicate` |
| `elementor_replace_element` | `replace` |

**New Tool**: `elementor_element`
```php
'action' => 'add|update|delete|move|duplicate|replace'
'post_id' => integer
'element_id' => string (for update/delete/move/duplicate/replace)
'element' => object (for add/replace)
'parent_id' => string (for add/move)
'position' => integer (for add/move)
'settings' => object (for update)
```
**Savings**: ~900 tokens

---

### 3. Kit Settings Tool - DONE
**Merge**: 5 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `get_global_colors` | `get_colors` |
| `update_global_colors` | `set_colors` |
| `get_global_fonts` | `get_fonts` |
| `update_global_fonts` | `set_fonts` |
| `get_breakpoints` | `get_breakpoints` |

**New Tool**: `elementor_kit`
```php
'action' => 'get_colors|set_colors|get_fonts|set_fonts|get_breakpoints'
'colors' => array (for set_colors)
'fonts' => array (for set_fonts)
'include_custom' => boolean
```
**Savings**: ~400 tokens

---

### 4. Element Query Tool - DONE
**Merge**: 4 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `elementor_get_element` | `get` |
| `elementor_find_elements` | `find` |
| `elementor_get_element_path` | `path` |
| `elementor_get_element_siblings` | `siblings` |

**New Tool**: `elementor_query`
```php
'action' => 'get|find|path|siblings'
'post_id' => integer
'element_id' => string (for get/path/siblings)
'criteria' => object (for find)
'include_children' => boolean
'limit' => integer
```
**Savings**: ~500 tokens

---

## Phase 2: Medium-Impact Merges - COMPLETE

### 5. Document Tool - DONE
**Merge**: 4 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `get_document` | `get` |
| `get_elementor_data` | `get_raw` |
| `save_document` | `save` |
| `update_elementor_data` | `update_raw` |

**New Tool**: `elementor_document`
```php
'action' => 'get|get_raw|save|update_raw'
'post_id' => integer
'elements' => array (for save)
'data' => string (for update_raw)
```
**Savings**: ~400 tokens

---

### 6. Template Tool - DONE
**Merge**: 5 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `list_templates` | `list` |
| `get_template` | `get` |
| `save_template` | `save` |
| `import_template` | `import` |
| `export_template` | `export` |

**New Tool**: `elementor_template`
```php
'action' => 'list|get|save|import|export'
'template_id' => integer (for get/export)
'title' => string (for save)
'content' => array (for save/import)
```
**Savings**: ~400 tokens

---

### 7. Widget Info Tool - DONE
**Merge**: 3 tools → 1 tool

| Current Tools | Action |
|---------------|--------|
| `list_widgets` | `list` |
| `get_widget_schema` | `schema` |
| `get_widget_controls` | `controls` |

**New Tool**: `elementor_widget`
```php
'action' => 'list|schema|controls'
'widget_name' => string (for schema/controls)
'category' => string (for list)
```
**Savings**: ~300 tokens

---

## Phase 3: Cleanup - COMPLETE

Deprecated tools are excluded via Tool_Manager `$deprecated_tools` array.

### Tools to Remove/Deprecate
1. `elementor_get_info_tool` - Merge into `elementor_info` or remove
2. `elementor_update_widget_content` - Duplicate of `elementor_update_element`
3. `elementor_add_section_to_page` - Covered by `elementor_element.add`
4. `elementor_add_widget_to_column` - Covered by `elementor_element.add`

### Tools to Keep As-Is
1. `elementor_batch_update_elements` - Unique bulk operation
2. `create_elementor_page` - Unique page creation
3. `update_page_settings` - Specific page settings
4. `create_container` - Widget creation helper
5. `create_section` - Widget creation helper
6. `create_widget_instance` - Widget creation helper
7. `pexels_set_api_key` - Configuration (keep separate)
8. `get_control_schema` - Control info
9. `list_control_types` - Control info

---

## Summary: Before & After

### Before Optimization
| Category | Tools Count |
|----------|-------------|
| Elementor | 16 |
| Documents | 6 |
| Widgets | 6 |
| Templates | 5 |
| Settings | 5 |
| Pexels | 7 |
| Controls | 2 |
| **Total** | **47** |

### After Optimization
| Category | Tools Count |
|----------|-------------|
| `elementor_element` | 1 (was 6) |
| `elementor_query` | 1 (was 4) |
| `elementor_document` | 1 (was 4) |
| `elementor_kit` | 1 (was 5) |
| `elementor_template` | 1 (was 5) |
| `elementor_widget` | 1 (was 3) |
| `pexels_media` | 1 (was 6) |
| Keep as-is | 9 |
| **Total** | **16** |

### Token Savings
- **Before**: ~36k tokens
- **After**: ~20k tokens (estimated)
- **Savings**: ~44% reduction

---

## Implementation Order - COMPLETED

1. ~~**Week 1**: `pexels_media` + `elementor_kit`~~ DONE
2. ~~**Week 2**: `elementor_element` + `elementor_query`~~ DONE
3. ~~**Week 3**: `elementor_document` + `elementor_template`~~ DONE
4. ~~**Week 4**: `elementor_widget` + cleanup deprecated tools~~ DONE

---

## Migration Strategy - IMPLEMENTED

Approach taken:
1. Created new consolidated tool classes
2. Added `$deprecated_tools` array to Tool_Manager
3. Old tools are skipped during auto-discovery
4. Old tool files kept for reference (can be deleted later)

---

## New Tool Schema Template

```php
public function get_input_schema() {
    return [
        'type' => 'object',
        'properties' => [
            'action' => [
                'type' => 'string',
                'enum' => ['action1', 'action2', 'action3'],
                'description' => 'The operation to perform'
            ],
            // Common params
            'post_id' => [
                'type' => 'integer',
                'description' => 'Post/page ID'
            ],
            // Action-specific params documented in description
        ],
        'required' => ['action'],
        'description' => 'Actions: action1 (requires X), action2 (requires Y)...'
    ];
}

public function execute($args) {
    $action = $args['action'];

    switch ($action) {
        case 'action1':
            return $this->handle_action1($args);
        case 'action2':
            return $this->handle_action2($args);
        default:
            return $this->format_error("Unknown action: {$action}");
    }
}
```

---

## Phase 2: Shorthand Examples

### Building a Complete Landing Page

**OLD WAY (6+ tool calls, ~3000 tokens):**
```
1. create_container(...100 lines of JSON...) → Hero
2. elementor_add_section_to_page(section: JSON)
3. create_container(...) → Services
4. elementor_add_section_to_page(...)
... repeat for each section
```

**NEW WAY (1 tool call, ~500 tokens):**
```json
{
  "tool": "elementor_build_sections",
  "post_id": 2222,
  "sections": [
    {
      "min_height": "90vh",
      "padding": [60, 30],
      "background": {"gradient": ["#0a4d3c", "#1a6b4a"], "angle": 135},
      "align": "center",
      "justify": "center",
      "gap": 20,
      "widgets": [
        {"heading": "Your Journey to the Holy Land", "color": "#fff", "size": 52, "weight": 700},
        {"heading": "Trusted Umrah & Hajj Visa Services", "tag": "h2", "color": "#d4af37", "size": 28},
        {"text": "We provide fast, reliable visa processing...", "color": "#fff", "align": "center"},
        {"button": "Get Your Visa Today", "bg": "#d4af37", "color": "#0a4d3c", "size": "lg", "radius": 30}
      ]
    },
    {
      "padding": [80, 30],
      "background": "#f8f9fa",
      "gap": 40,
      "widgets": [
        {"heading": "Our Visa Services", "color": "#0a4d3c", "size": 42, "align": "center"}
      ]
    },
    {
      "padding": [40, 30],
      "background": "#f8f9fa",
      "columns": 2,
      "gap": 30,
      "column_settings": {"background": "#fff", "padding": 40, "radius": 15, "shadow": true},
      "widgets": [
        [
          {"icon": "fas fa-kaaba", "color": "#d4af37", "size": 60, "align": "center"},
          {"heading": "Umrah Visa", "tag": "h3", "color": "#0a4d3c", "size": 28, "align": "center"},
          {"text": "<ul><li>Fast processing</li><li>Documentation</li></ul>"},
          {"heading": "PKR 45,000", "tag": "h4", "color": "#d4af37", "align": "center"},
          {"button": "Apply Now", "bg": "#0a4d3c", "align": "center"}
        ],
        [
          {"icon": "fas fa-mosque", "color": "#d4af37", "size": 60, "align": "center"},
          {"heading": "Hajj Visa", "tag": "h3", "color": "#fff", "size": 28, "align": "center"},
          {"text": "<ul style='color:#fff'><li>Complete package</li><li>Hotels included</li></ul>"},
          {"heading": "PKR 850,000", "tag": "h4", "color": "#d4af37", "align": "center"},
          {"button": "Reserve Spot", "bg": "#d4af37", "color": "#0a4d3c", "align": "center"}
        ]
      ]
    }
  ]
}
```

### Widget Shorthand Reference

| Shorthand | Expands To | Example |
|-----------|-----------|---------|
| `{"heading": "Text"}` | heading widget | `{"heading": "Title", "size": 48, "color": "#fff"}` |
| `{"text": "<p>...</p>"}` | text-editor widget | `{"text": "Content", "color": "#666"}` |
| `{"button": "Label"}` | button widget | `{"button": "Click", "bg": "#000", "size": "lg"}` |
| `{"icon": "fas fa-star"}` | icon widget | `{"icon": "fas fa-check", "color": "#0f0", "size": 40}` |
| `{"image": "url"}` | image widget | `{"image": "https://...", "width": 200}` |
| `{"spacer": 50}` | spacer widget | Height in pixels |
| `{"divider": true}` | divider widget | `{"divider": true, "color": "#ccc"}` |
| `{"list": [...]}` | icon-list widget | `{"list": ["Item 1", "Item 2"]}` |
| `{"counter": 500}` | counter widget | `{"counter": 1000, "suffix": "+"}` |
| `{"progress": 75}` | progress widget | `{"progress": 80, "title": "Skills"}` |
| `{"video": "url"}` | video widget | YouTube/Vimeo/hosted |
| `{"map": "address"}` | google_maps widget | `{"map": "New York", "zoom": 15}` |
| `{"social": {...}}` | social-icons widget | `{"social": {"facebook": "url", "twitter": "url"}}` |

### Style Shorthand Reference

| Shorthand | Full Format | Example |
|-----------|------------|---------|
| `padding: 20` | All sides 20px | `padding: 20` |
| `padding: [20, 30]` | V: 20, H: 30 | `padding: [60, 30]` |
| `padding: [t,r,b,l]` | Individual | `padding: [20, 30, 40, 30]` |
| `gap: 20` | Flex gap 20px | `gap: 30` |
| `min_height: "90vh"` | Size with unit | `min_height: 400` |
| `background: "#fff"` | Solid color | `background: "#0a4d3c"` |
| `background: {gradient}` | Gradient | `{"gradient": ["#000", "#333"], "angle": 135}` |
| `background: {image}` | Image | `{"image": "url", "size": "cover"}` |
| `border_radius: 15` | All corners | `radius: 15` |
| `shadow: true` | Default shadow | `shadow: "lg"` |
| `shadow: "sm\|md\|lg\|xl"` | Preset shadow | `shadow: "md"` |
| `columns: 3` | Equal columns | `columns: 3` |
| `columns: [60, 40]` | Custom widths | `columns: [33, 33, 34]` |
