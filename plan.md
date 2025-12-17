Elementor MCP Tools Optimization Plan

 Objective

 Optimize MCP tools for faster, better AI-assisted page building with Claude. Focus on: widget coverage, styling capabilities, visual feedback loop, and        
 few-shot learning patterns.

 User Requirements

 - Support mixed page types (landing pages, marketing, complex layouts)
 - Fix missing widget types
 - Improve styling limitations
 - Enable faster iteration with visual feedback
 - Few-shot learning system (lightweight for shared hosting)

 ---
 Jira-Style Documentation (JSON)

 {
   "project": {
     "key": "EMCP",
     "name": "Elementor MCP Optimization",
     "description": "Optimize MCP tools for AI-assisted page building with Claude",
     "lead": "Development Team",
     "type": "Enhancement"
   },
   "epics": [
     {
       "key": "EMCP-1",
       "summary": "Widget Shorthand Expansion",
       "description": "Expand widget shorthand system to support more Elementor widget types for faster AI page building",
       "priority": "High",
       "labels": ["widgets", "shorthand", "quick-win"],
       "status": "To Do",
       "story_points": 5,
       "stories": [
         {
           "key": "EMCP-1-1",
           "type": "Story",
           "summary": "Add navigation and link widget shortcuts",
           "description": "Add shorthand support for nav-menu, breadcrumbs, and menu-anchor widgets",
           "acceptance_criteria": [
             "menu/nav keys map to nav-menu widget",
             "breadcrumb key maps to breadcrumbs widget",
             "anchor key maps to menu-anchor widget",
             "All widgets render correctly with shorthand input"
           ],
           "priority": "High",
           "story_points": 2,
           "assignee": null,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-1-1-1",
               "summary": "Add widget keys to $widget_keys array",
               "description": "Add 'menu', 'nav', 'breadcrumb', 'anchor' to widget keys mapping",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "line_range": "40-80",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-1-2",
               "summary": "Implement build_nav_menu_settings() method",
               "description": "Create builder method for nav-menu widget with menu_id, layout, hover_style support",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-1-3",
               "summary": "Implement build_breadcrumbs_settings() method",
               "description": "Create builder method for breadcrumbs widget with separator, home_text support",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-1-2",
           "type": "Story",
           "summary": "Add content display widget shortcuts",
           "description": "Add shorthand support for gallery, carousel, animated-headline, and flip-box widgets",
           "acceptance_criteria": [
             "gallery key accepts array of image URLs",
             "carousel/slider keys support slides_to_show, autoplay, navigation",
             "animated_headline supports headline_style, rotating_text",
             "flip_box supports front/back content, flip_direction"
           ],
           "priority": "High",
           "story_points": 3,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-1-2-1",
               "summary": "Add gallery/carousel/flip_box to widget keys",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "line_range": "40-80",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-2-2",
               "summary": "Implement build_gallery_settings() method",
               "description": "Support: images array, columns, gap, link_to, image_size",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-2-3",
               "summary": "Implement build_carousel_settings() method",
               "description": "Support: slides array, slides_to_show, autoplay, autoplay_speed, infinite, navigation",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-2-4",
               "summary": "Implement build_flip_box_settings() method",
               "description": "Support: front_title, front_description, front_icon, back_title, back_description, back_button, flip_direction",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-1-3",
           "type": "Story",
           "summary": "Add pricing widget shortcuts",
           "description": "Add shorthand support for price-table and price-list widgets",
           "acceptance_criteria": [
             "price_table/pricing keys create price table widget",
             "Support title, price, currency, period, features array, button",
             "price_list creates list of items with prices"
           ],
           "priority": "High",
           "story_points": 2,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-1-3-1",
               "summary": "Add price_table/pricing/price_list to widget keys",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-3-2",
               "summary": "Implement build_price_table_settings() method",
               "description": "Support: title, price, currency, period, features[], button_text, button_link, ribbon",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-3-3",
               "summary": "Implement build_price_list_settings() method",
               "description": "Support: items array with title, price, description, image",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-1-4",
           "type": "Story",
           "summary": "Add WordPress integration widget shortcuts",
           "description": "Add shorthand support for posts, search-form, and author-box widgets",
           "acceptance_criteria": [
             "posts/post_grid keys create posts widget",
             "Support posts_per_page, columns, category, orderby",
             "search key creates search form widget",
             "author_box creates author info widget"
           ],
           "priority": "Medium",
           "story_points": 2,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-1-4-1",
               "summary": "Add posts/search/author_box to widget keys",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-1-4-2",
               "summary": "Implement build_posts_settings() method",
               "description": "Support: posts_per_page, columns, category, order, orderby, show_excerpt, show_thumbnail, pagination",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-1-5",
           "type": "Story",
           "summary": "Add call-to-action widget shortcut",
           "description": "Add shorthand support for CTA widget with image, title, description, button",
           "acceptance_criteria": [
             "call_to_action key creates CTA widget",
             "Support skin (classic/cover), bg_image, title, description, button"
           ],
           "priority": "Medium",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-1-5-1",
               "summary": "Add call_to_action to widget keys and implement builder",
               "file": "includes/tools/utils/class-widget-shorthand.php",
               "status": "To Do"
             }
           ]
         }
       ]
     },
     {
       "key": "EMCP-2",
       "summary": "Style Shorthand Improvements",
       "description": "Enhance style shorthand system with typography, transforms, positions, and visibility controls",
       "priority": "High",
       "labels": ["styles", "shorthand", "quick-win"],
       "status": "To Do",
       "story_points": 5,
       "stories": [
         {
           "key": "EMCP-2-1",
           "type": "Story",
           "summary": "Add typography shorthand support",
           "description": "Enable shorthand for typography settings including font family, size, weight, transform",
           "acceptance_criteria": [
             "typography/font keys expand to full typography settings",
             "Support: family, size, weight, transform, style, decoration, line_height, letter_spacing",
             "Support global typography references: 'global:primary'"
           ],
           "priority": "High",
           "story_points": 2,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-2-1-1",
               "summary": "Add typography/font case to expand_setting()",
               "file": "includes/tools/utils/class-style-shorthand.php",
               "line_range": "100-192",
               "status": "To Do"
             },
             {
               "key": "EMCP-2-1-2",
               "summary": "Implement parse_typography() method",
               "description": "Parse typography shorthand to Elementor format with typography_typography: 'custom'",
               "file": "includes/tools/utils/class-style-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-2-2",
           "type": "Story",
           "summary": "Add position shorthand support",
           "description": "Enable shorthand for positioning elements (relative, absolute, fixed)",
           "acceptance_criteria": [
             "position key accepts string ('absolute') or object",
             "Support: type, horizontal offset, vertical offset",
             "Outputs _position, _offset_x, _offset_y settings"
           ],
           "priority": "Medium",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-2-2-1",
               "summary": "Add position case and parse_position() method",
               "file": "includes/tools/utils/class-style-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-2-3",
           "type": "Story",
           "summary": "Add transform shorthand support",
           "description": "Enable shorthand for CSS transforms (rotate, scale, translate, skew)",
           "acceptance_criteria": [
             "transform key accepts object with rotate, scale, translateX, translateY, skewX, skewY",
             "Properly enables motion_fx settings",
             "Outputs transform_* settings"
           ],
           "priority": "Medium",
           "story_points": 2,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-2-3-1",
               "summary": "Add transform case and parse_transform() method",
               "file": "includes/tools/utils/class-style-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-2-4",
           "type": "Story",
           "summary": "Add CSS filters shorthand support",
           "description": "Enable shorthand for CSS filters (blur, brightness, contrast, saturate)",
           "acceptance_criteria": [
             "filter/css_filter key accepts object",
             "Support: blur, brightness, contrast, saturate, hue",
             "Sets css_filters_css_filter: 'custom'"
           ],
           "priority": "Low",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-2-4-1",
               "summary": "Add filter case and parse_css_filters() method",
               "file": "includes/tools/utils/class-style-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-2-5",
           "type": "Story",
           "summary": "Add responsive visibility shortcuts",
           "description": "Enable hide_desktop, hide_tablet, hide_mobile shortcuts",
           "acceptance_criteria": [
             "hide_desktop: true outputs hide_desktop: 'yes'",
             "hide_tablet: true outputs hide_tablet: 'yes'",
             "hide_mobile: true outputs hide_mobile: 'yes'"
           ],
           "priority": "Medium",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-2-5-1",
               "summary": "Add hide_desktop/tablet/mobile cases",
               "file": "includes/tools/utils/class-style-shorthand.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-2-6",
           "type": "Story",
           "summary": "Add opacity shorthand support",
           "description": "Enable shorthand for element opacity",
           "acceptance_criteria": [
             "opacity key accepts number 0-1 or percentage",
             "Outputs opacity setting"
           ],
           "priority": "Low",
           "story_points": 0.5,
           "status": "To Do"
         }
       ]
     },
     {
       "key": "EMCP-3",
       "summary": "Pattern Library System",
       "description": "Create few-shot learning system with pre-built section patterns for common landing page sections",
       "priority": "High",
       "labels": ["patterns", "few-shot", "new-feature"],
       "status": "To Do",
       "story_points": 8,
       "stories": [
         {
           "key": "EMCP-3-1",
           "type": "Story",
           "summary": "Create pattern retrieval tool",
           "description": "Implement get_section_patterns tool that returns ready-to-use shorthand for common sections",
           "acceptance_criteria": [
             "Tool accepts section_type parameter (hero, features, testimonials, pricing, cta, footer)",
             "Tool accepts optional style parameter (minimal, modern, bold)",
             "Returns pattern name, description, and shorthand ready for elementor_build_sections",
             "At least 2 patterns per section type"
           ],
           "priority": "High",
           "story_points": 3,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-3-1-1",
               "summary": "Create patterns directory",
               "description": "Create includes/tools/patterns/ directory",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-2",
               "summary": "Implement Get_Patterns tool class",
               "description": "Create class-get-patterns.php with get_name(), get_description(), get_input_schema(), execute()",
               "file": "includes/tools/patterns/class-get-patterns.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-3",
               "summary": "Create hero section patterns",
               "description": "Implement at least 3 hero patterns: split_hero, centered_hero, video_hero",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-4",
               "summary": "Create features section patterns",
               "description": "Implement at least 2 features patterns: three_column_icons, alternating_features",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-5",
               "summary": "Create testimonials section patterns",
               "description": "Implement at least 2 testimonial patterns: card_grid, carousel",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-6",
               "summary": "Create pricing section patterns",
               "description": "Implement at least 2 pricing patterns: three_tier, comparison_table",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-7",
               "summary": "Create CTA section patterns",
               "description": "Implement at least 2 CTA patterns: simple_cta, split_cta",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-1-8",
               "summary": "Create footer section patterns",
               "description": "Implement at least 2 footer patterns: simple_footer, multi_column_footer",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-3-2",
           "type": "Story",
           "summary": "Create pattern save tool",
           "description": "Implement save_pattern tool to save successful page sections as reusable patterns",
           "acceptance_criteria": [
             "Tool accepts post_id and element_id to save specific section",
             "Tool accepts pattern_name, category, and tags",
             "Extracts shorthand representation from Elementor data",
             "Stores patterns in WordPress options",
             "Returns pattern_id and confirmation"
           ],
           "priority": "Medium",
           "story_points": 2,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-3-2-1",
               "summary": "Implement Save_Pattern tool class",
               "description": "Create class-save-pattern.php",
               "file": "includes/tools/patterns/class-save-pattern.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-2-2",
               "summary": "Implement element-to-shorthand converter",
               "description": "Create utility to convert Elementor element structure to simplified shorthand format",
               "status": "To Do"
             },
             {
               "key": "EMCP-3-2-3",
               "summary": "Implement pattern storage",
               "description": "Store patterns in elementor_mcp_patterns option with name, category, tags, shorthand, created, usage_count",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-3-3",
           "type": "Story",
           "summary": "Create pattern list tool",
           "description": "Implement list_patterns tool to browse saved custom patterns",
           "acceptance_criteria": [
             "Returns list of saved patterns with id, name, category, tags",
             "Supports filtering by category and tags",
             "Shows usage_count for each pattern"
           ],
           "priority": "Low",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-3-3-1",
               "summary": "Implement List_Patterns tool class",
               "file": "includes/tools/patterns/class-list-patterns.php",
               "status": "To Do"
             }
           ]
         }
       ]
     },
     {
       "key": "EMCP-4",
       "summary": "Visual Feedback System",
       "description": "Create lightweight screenshot-based visual feedback loop for design iteration",
       "priority": "High",
       "labels": ["screenshots", "feedback", "iteration"],
       "status": "To Do",
       "story_points": 6,
       "stories": [
         {
           "key": "EMCP-4-1",
           "type": "Story",
           "summary": "Create visual iteration tool",
           "description": "Implement visual_design_iterate tool for screenshot-based design feedback",
           "acceptance_criteria": [
             "Tool accepts post_id and optional viewports array",
             "Captures screenshot(s) of current page state",
             "Returns base64 screenshots for AI analysis",
             "Returns page structure summary (sections_count, widgets_count)",
             "Works with existing Screenshot_Capture utility"
           ],
           "priority": "High",
           "story_points": 3,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-4-1-1",
               "summary": "Create feedback directory",
               "description": "Create includes/tools/feedback/ directory",
               "status": "To Do"
             },
             {
               "key": "EMCP-4-1-2",
               "summary": "Implement Visual_Iterate tool class",
               "description": "Create class-visual-iterate.php",
               "file": "includes/tools/feedback/class-visual-iterate.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-4-1-3",
               "summary": "Implement page structure analyzer",
               "description": "Count sections, widgets, identify section types from element tree",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-4-2",
           "type": "Story",
           "summary": "Create section screenshot tool",
           "description": "Implement capture_section_screenshot tool for faster, focused captures",
           "acceptance_criteria": [
             "Tool accepts post_id and element_id",
             "Captures only the specified section (lighter than full page)",
             "Returns base64 and element info",
             "Uses CSS selector targeting if provider supports it"
           ],
           "priority": "Medium",
           "story_points": 2,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-4-2-1",
               "summary": "Implement Capture_Section tool class",
               "file": "includes/tools/feedback/class-capture-section.php",
               "status": "To Do"
             },
             {
               "key": "EMCP-4-2-2",
               "summary": "Add selector support to Screenshot_Capture",
               "description": "Add optional selector parameter to capture() method for providers that support it",
               "file": "includes/tools/utils/class-screenshot-capture.php",
               "status": "To Do"
             }
           ]
         },
         {
           "key": "EMCP-4-3",
           "type": "Story",
           "summary": "Add thumbnail capture method",
           "description": "Add capture_thumbnail method to Screenshot_Capture for faster previews",
           "acceptance_criteria": [
             "New method captures at reduced resolution (480px width)",
             "Returns base64 for quick preview",
             "Significantly faster than full-page capture"
           ],
           "priority": "Low",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-4-3-1",
               "summary": "Add capture_thumbnail() method",
               "file": "includes/tools/utils/class-screenshot-capture.php",
               "status": "To Do"
             }
           ]
         }
       ]
     },
     {
       "key": "EMCP-5",
       "summary": "Tool Manager Integration",
       "description": "Register new tool directories in Tool Manager for auto-discovery",
       "priority": "High",
       "labels": ["integration", "required"],
       "status": "To Do",
       "story_points": 1,
       "stories": [
         {
           "key": "EMCP-5-1",
           "type": "Story",
           "summary": "Update Tool Manager auto-discovery",
           "description": "Add new 'patterns' and 'feedback' directories to auto-discovery list",
           "acceptance_criteria": [
             "patterns directory tools are auto-discovered",
             "feedback directory tools are auto-discovered",
             "All new tools appear in tools/list response"
           ],
           "priority": "High",
           "story_points": 1,
           "status": "To Do",
           "subtasks": [
             {
               "key": "EMCP-5-1-1",
               "summary": "Add directories to $subdirs array",
               "description": "Add 'patterns' and 'feedback' to the auto-discovery subdirectories list",
               "file": "includes/tools/class-tool-manager.php",
               "line_range": "390-400",
               "status": "To Do"
             }
           ]
         }
       ]
     }
   ],
   "metadata": {
     "total_story_points": 25,
     "estimated_sprints": 2,
     "priority_order": ["EMCP-1", "EMCP-2", "EMCP-5", "EMCP-3", "EMCP-4"],
     "dependencies": {
       "EMCP-3": ["EMCP-1", "EMCP-2"],
       "EMCP-4": [],
       "EMCP-5": ["EMCP-3", "EMCP-4"]
     },
     "files_affected": [
       {
         "path": "includes/tools/utils/class-widget-shorthand.php",
         "changes": "Add 15+ widget keys, 6 new builder methods",
         "stories": ["EMCP-1-1", "EMCP-1-2", "EMCP-1-3", "EMCP-1-4", "EMCP-1-5"]
       },
       {
         "path": "includes/tools/utils/class-style-shorthand.php",
         "changes": "Add 6 new style parsers (typography, position, transform, filter, visibility, opacity)",
         "stories": ["EMCP-2-1", "EMCP-2-2", "EMCP-2-3", "EMCP-2-4", "EMCP-2-5", "EMCP-2-6"]
       },
       {
         "path": "includes/tools/utils/class-screenshot-capture.php",
         "changes": "Add capture_thumbnail method, optional selector support",
         "stories": ["EMCP-4-2", "EMCP-4-3"]
       },
       {
         "path": "includes/tools/class-tool-manager.php",
         "changes": "Add 'patterns' and 'feedback' to auto-discovery",
         "stories": ["EMCP-5-1"]
       }
     ],
     "new_files": [
       {
         "path": "includes/tools/patterns/class-get-patterns.php",
         "purpose": "Get built-in section patterns",
         "stories": ["EMCP-3-1"]
       },
       {
         "path": "includes/tools/patterns/class-save-pattern.php",
         "purpose": "Save custom section patterns",
         "stories": ["EMCP-3-2"]
       },
       {
         "path": "includes/tools/patterns/class-list-patterns.php",
         "purpose": "List saved patterns",
         "stories": ["EMCP-3-3"]
       },
       {
         "path": "includes/tools/feedback/class-visual-iterate.php",
         "purpose": "Screenshot-based design iteration",
         "stories": ["EMCP-4-1"]
       },
       {
         "path": "includes/tools/feedback/class-capture-section.php",
         "purpose": "Capture specific section screenshot",
         "stories": ["EMCP-4-2"]
       }
     ],
     "shared_hosting_compliance": {
       "no_new_extensions": true,
       "no_node_js": true,
       "no_background_processes": true,
       "storage": "WordPress options",
       "external_apis": "Existing screenshot providers only"
     }
   }
 }

 ---
 Phase 1: Widget Shorthand Expansion

 File: includes/tools/utils/class-widget-shorthand.php

 Add Missing Widget Keys (line ~40)

 // Navigation & Links
 'menu'              => 'nav-menu',
 'nav'               => 'nav-menu',
 'breadcrumb'        => 'breadcrumbs',
 'anchor'            => 'menu-anchor',

 // Content Display
 'gallery'           => 'gallery',
 'carousel'          => 'image-carousel',
 'slider'            => 'image-carousel',
 'animated_headline' => 'animated-headline',
 'price_table'       => 'price-table',
 'pricing'           => 'price-table',
 'price_list'        => 'price-list',
 'flip_box'          => 'flip-box',
 'call_to_action'    => 'call-to-action',

 // WordPress Integration
 'posts'             => 'posts',
 'post_grid'         => 'posts',
 'search'            => 'search-form',
 'author_box'        => 'author-box',
 'login'             => 'login',

 Add Builder Methods

 1. build_gallery_settings() - Support array of image URLs, columns, gap
 2. build_carousel_settings() - slides_to_show, autoplay, navigation
 3. build_price_table_settings() - title, price, currency, features[], button
 4. build_posts_settings() - posts_per_page, columns, category, show_excerpt
 5. build_flip_box_settings() - front/back content, flip_direction

 ---
 Phase 2: Style Shorthand Improvements

 File: includes/tools/utils/class-style-shorthand.php

 Add Typography Shorthand (line ~110)

 case 'typography':
 case 'font':
     return self::parse_typography( $value );

 case 'text_color':
     return [ 'color' => $value ];

 case 'text_align':
     return [ 'text_align' => $value ];

 Add Position & Transform

 case 'position':
     return self::parse_position( $value );  // relative, absolute, fixed + offsets

 case 'transform':
     return self::parse_transform( $value );  // rotate, scale, translateX/Y

 case 'opacity':
     return [ 'opacity' => self::parse_size( $value, '' ) ];

 case 'filter':
     return self::parse_css_filters( $value );  // blur, brightness, contrast

 Add Responsive Visibility

 case 'hide_desktop':
 case 'hide_tablet':
 case 'hide_mobile':
     return [ $key => $value ? 'yes' : '' ];

 New Methods to Add

 1. parse_typography() - family, size, weight, transform, line_height, letter_spacing
 2. parse_position() - type (relative/absolute/fixed), horizontal, vertical offsets
 3. parse_transform() - rotate, scale, translateX, translateY, skew
 4. parse_css_filters() - blur, brightness, contrast, saturate, hue

 ---
 Phase 3: Visual Feedback System (Lightweight)

 New Directory: includes/tools/feedback/

 Tool 1: visual_design_iterate

 File: includes/tools/feedback/class-visual-iterate.php

 Purpose: Capture screenshot and return for visual analysis

 Input:
 - post_id (required)
 - viewports (optional): ['desktop'] | ['mobile', 'tablet', 'desktop']
 - include_structure (optional): return element tree summary

 Output:
 - screenshots: { desktop: { base64, dimensions } }
 - page_structure: { sections_count, widgets_count, section_types[] }
 - iteration_hints: suggestions based on structure

 Tool 2: capture_section_screenshot

 File: includes/tools/feedback/class-capture-section.php

 Purpose: Capture specific section only (faster, lighter)

 Input:
 - post_id
 - element_id (section to capture)
 - viewport

 Output:
 - base64 screenshot of just that section
 - element_info: type, widgets, settings summary

 Enhance Screenshot_Capture Utility

 File: includes/tools/utils/class-screenshot-capture.php

 Add thumbnail method for faster previews:

 public static function capture_thumbnail( $url, $viewport = 'desktop' ) {
     return self::capture( $url, [
         'viewport' => $viewport,
         'width'    => $viewport === 'mobile' ? 187 : 480,
         'height'   => 300,
         'fullPage' => false,
         'include_base64' => true,
     ]);
 }

 ---
 Phase 4: Few-Shot Pattern Library

 New Directory: includes/tools/patterns/

 Tool 1: get_section_patterns

 File: includes/tools/patterns/class-get-patterns.php

 Purpose: Return example shorthand for common section types

 Input:
 - section_type: 'hero' | 'features' | 'testimonials' | 'pricing' | 'cta' | 'footer'
 - style: 'minimal' | 'modern' | 'bold' (optional)

 Output:
 - pattern_name
 - description
 - shorthand: ready-to-use shorthand for elementor_build_sections
 - preview_description: what it looks like

 Built-in Patterns

 Hero Patterns:
 {
   "pattern": "split_hero",
   "shorthand": {
     "direction": "row",
     "min_height": "100vh",
     "padding": [80, 60],
     "gap": 40,
     "columns": 2,
     "widgets": [
       [{"h1": "Headline", "size": 56}, {"text": "Subtext"}, {"button": "CTA"}],
       [{"image": "placeholder.jpg", "radius": 16}]
     ]
   }
 }

 Features Patterns:
 {
   "pattern": "three_column_icons",
   "shorthand": {
     "padding": [100, 60],
     "widgets": [{"h2": "Features", "align": "center"}],
     "children": [{
       "columns": 3,
       "gap": 30,
       "widgets": [
         [{"icon_box": {"icon": "fas fa-rocket", "title": "Fast", "description": "..."}}],
         [{"icon_box": {"icon": "fas fa-shield", "title": "Secure", "description": "..."}}],
         [{"icon_box": {"icon": "fas fa-chart", "title": "Analytics", "description": "..."}}]
       ]
     }]
   }
 }

 Tool 2: save_pattern

 File: includes/tools/patterns/class-save-pattern.php

 Purpose: Save successful page section as reusable pattern

 Input:
 - post_id
 - element_id (section to save)
 - pattern_name
 - category: hero, features, etc.
 - tags: ['saas', 'dark', 'gradient']

 Output:
 - pattern_id
 - saved shorthand
 - screenshot (optional)

 Storage: WordPress Options

 // Lightweight storage in wp_options
 $patterns = [
     'hero_split_dark' => [
         'name' => 'Split Hero Dark',
         'category' => 'hero',
         'tags' => ['dark', 'saas'],
         'shorthand' => [...],
         'created' => timestamp,
         'usage_count' => 5,
     ],
 ];
 update_option('elementor_mcp_patterns', $patterns);

 ---
 Phase 5: Tool Manager Updates

 File: includes/tools/class-tool-manager.php

 Add New Subdirectories to Auto-Discovery (line ~394)

 $subdirs = array(
     'elementor', 'widgets', 'documents', 'templates',
     'controls', 'settings', 'pexels', 'screenshots',
     'proxy', 'streamline',
     'feedback',   // NEW: visual iteration tools
     'patterns',   // NEW: pattern library tools
 );

 ---
 Implementation Order

 Step 1: Widget Shorthand (Quick Win)

 - Add 15+ new widget keys to $widget_keys array
 - Add builder methods for gallery, carousel, pricing, posts, flip_box
 - Files: class-widget-shorthand.php

 Step 2: Style Shorthand (Quick Win)

 - Add typography, position, transform, filter parsing
 - Add responsive visibility shortcuts
 - Files: class-style-shorthand.php

 Step 3: Pattern Library (Medium)

 - Create includes/tools/patterns/ directory
 - Implement get_section_patterns with built-in examples
 - Implement save_pattern for custom patterns
 - Files: New directory with 2 tool classes

 Step 4: Visual Feedback (Medium)

 - Create includes/tools/feedback/ directory
 - Implement visual_design_iterate tool
 - Add thumbnail capture to Screenshot_Capture
 - Files: New directory with 2 tool classes, enhance existing utility

 Step 5: Tool Manager Integration

 - Add new subdirectories to auto-discovery
 - Files: class-tool-manager.php

 ---
 Shared Hosting Compatibility

 All changes are designed for shared hosting:
 - No new PHP extensions required
 - Uses existing external screenshot APIs
 - Patterns stored in WordPress options (no new tables)
 - No background processes or cron jobs
 - No heavy image processing (GD only if needed)
 - No Node.js/Puppeteer dependencies

 ---
 Files to Modify

 1. includes/tools/utils/class-widget-shorthand.php - Add widget types
 2. includes/tools/utils/class-style-shorthand.php - Add style properties
 3. includes/tools/utils/class-screenshot-capture.php - Add thumbnail method
 4. includes/tools/class-tool-manager.php - Add new subdirectories

 New Files to Create

 1. includes/tools/patterns/class-get-patterns.php - Pattern retrieval
 2. includes/tools/patterns/class-save-pattern.php - Pattern saving
 3. includes/tools/feedback/class-visual-iterate.php - Screenshot iteration
 4. includes/tools/feedback/class-capture-section.php - Section capture

 ---
 Expected Outcome

 After implementation, Claude can:

 1. Build pages faster with expanded widget shorthand (gallery, carousel, pricing, posts)
 2. Style more precisely with typography, transforms, and visibility controls
 3. Learn from examples using built-in section patterns (hero, features, pricing, etc.)
 4. Iterate visually by capturing screenshots and adjusting based on results
 5. Save successful designs as reusable patterns for future pages