<?php

/**
 * Reign Child Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Reign-child
 *
 * @since 1.0.0
 */
/**
 * Define Constants
 */
define('REIGN_CHILD_THEME_VERSION', '1.0.0');

/**
 * Enqueue styles.
 */
add_action('wp_enqueue_scripts', 'child_enqueue_styles', 99);

function child_enqueue_styles() {
    $parent_style = 'parent-style';
    wp_enqueue_style($parent_style, get_template_directory_uri() . '/style.css');
    // Add version parameter to force cache refresh when styles change
    $child_style_version = filemtime(get_stylesheet_directory() . '/style.css');
    wp_enqueue_style('child-style', get_stylesheet_directory_uri() . '/style.css', array($parent_style), $child_style_version);
}

/**
 * Hide sidebar on homepage
 */
add_filter('reign_alter_display_right_sidebar', 'reign_child_hide_sidebar_on_homepage', 10, 1);
function reign_child_hide_sidebar_on_homepage($display) {
    // Hide sidebar on homepage (front page)
    if (is_front_page()) {
        return false;
    }
    return $display;
}

if (get_stylesheet() !== get_template()) {
    add_filter('pre_update_option_theme_mods_' . get_stylesheet(), function ( $value, $old_value ) {
        global $pagenow;
        if ($pagenow != 'themes.php') {
            update_option('theme_mods_' . get_template(), $value);
        }
        return $value; // prevent update to child theme mods
    }, 10, 2);
}

/**
 * Fix undefined variable warning for $reign_subheader_settings
 * Remove the parent theme's action and replace it with a fixed version
 */
add_action('init', 'reign_child_fix_subheader_settings_warning', 1);

function reign_child_fix_subheader_settings_warning() {
    // Remove the parent theme's action
    remove_action('reign_before_content', array(Reign_Theme_Structure::instance(), 'render_page_header'));
    
    // Add our fixed version
    add_action('reign_before_content', 'reign_child_render_page_header_fixed', 10);
}

function reign_child_render_page_header_fixed() {
    global $wp_query, $post;
    
    if (is_front_page() && is_home()) {
        // Default homepage.
        return;
    } elseif (is_front_page()) {
        // static homepage.
        return;
    }

    /* content layout support added */
    if (!$post) {
        $post = new stdClass();
        $post->ID = 0;
    }
    
    if ($post) {
        $theme_slug = apply_filters('wbcom_essential_theme_slug', 'reign');
        $wbcom_metabox_data = get_post_meta($post->ID, $theme_slug . '_wbcom_metabox_data', true);
        $reign_subheader_settings = get_post_meta($post->ID, '_subheader_overwrite', true);
        $site_layout = isset($wbcom_metabox_data['layout']['site_layout']) ? $wbcom_metabox_data['layout']['site_layout'] : '';
        if (('stretched_view_no_title' === $site_layout) || ('full_width_no_title' === $site_layout)) {
            return;
        }
    } else {
        // Initialize the variable if $post doesn't exist
        $reign_subheader_settings = '';
    }

    $post_type = get_post_type();

    $kirki_post_types_support_class = new Reign_Customizer_Post_Types_Fields();
    $supported_post_types = $kirki_post_types_support_class->get_post_types_to_support();
    if (is_singular()) {
        $single_header_enable = false;
        $default_single_header_enable = get_theme_mod('reign_cpt_default_sub_header_switch', false);
        $cpt_single_header_enable = get_theme_mod('reign_' . $post_type . '_single_header_enable', true);

        if (false === $default_single_header_enable) {
            if (false === $cpt_single_header_enable) {
                $single_header_enable = true;
            } else {
                $single_header_enable = false;
            }
        }

        // Check if variable is set before using it
        if (isset($reign_subheader_settings) && $reign_subheader_settings == 'yes') {
            $single_header_enable = true;
        }
        if ($single_header_enable) {
            get_template_part('template-parts/reign', 'page-header');
        }
    } elseif (is_search()) {
        $search_header_enable = get_theme_mod('reign_search_header_enable', true);
        if (!$search_header_enable) {
            get_template_part('template-parts/reign', 'page-header');
        }
    } elseif (is_archive() || is_home()) {
        $archive_header_enable = false;
        $default_single_header_enable = get_theme_mod('reign_cpt_default_sub_header_switch', false);
        $archive_post_type_header_enable = get_theme_mod('reign_' . $post_type . '_archive_header_enable', true);
        if (false === $default_single_header_enable) {
            if (false === $archive_post_type_header_enable) {
                $archive_header_enable = true;
            } else {
                $archive_header_enable = false;
            }
        }
        if ($archive_header_enable) {
            get_template_part('template-parts/reign', 'page-header');
        }
    } else {
        get_template_part('template-parts/reign', 'page-header');
    }
}

/**
 * Fix BuddyPress Check-ins Pro map initialization
 * Ensures the map element exists before trying to initialize
 */
add_action('wp_footer', 'reign_child_fix_bp_checkins_map', 25);

function reign_child_fix_bp_checkins_map() {
    // Only on members directory page
    if (!function_exists('bp_is_members_directory') || !bp_is_members_directory()) {
        return;
    }
    ?>
    <script>
    jQuery(document).ready(function($) {
        var mapInitialized = false;
        var retryCount = 0;
        var maxRetries = 100; // 20 seconds max wait
        var storedMapArgs = null;
        
        // Store mapArgs from the original script before it runs
        var scripts = document.querySelectorAll('script');
        for (var i = 0; i < scripts.length; i++) {
            var content = scripts[i].textContent || scripts[i].innerText;
            if (content.indexOf('var mapArgs') !== -1 && content.indexOf('CheckinsProMemberMap') !== -1) {
                try {
                    // Extract mapArgs from the script
                    var mapArgsMatch = content.match(/var mapArgs = ({[\s\S]*?});/);
                    if (mapArgsMatch) {
                        storedMapArgs = JSON.parse(mapArgsMatch[1]);
                        // Remove the original script to prevent it from running
                        scripts[i].textContent = '';
                        scripts[i].innerText = '';
                        break;
                    }
                } catch(e) {
                    console.error('Error parsing map args:', e);
                }
            }
        }
        
        // Wait for map element to exist before initializing
        function waitForMapElement() {
            retryCount++;
            if (retryCount > maxRetries) {
                console.warn('Map element not found after maximum retries');
                return;
            }
            
            var mapElement = document.getElementById('bpchkpro-map-wrapper-bpmdg');
            
            // Check if element exists and all dependencies are loaded
            if (mapElement && 
                typeof CheckinsProMemberMap !== 'undefined' && 
                typeof bpchkproVars !== 'undefined' &&
                typeof google !== 'undefined' && 
                typeof google.maps !== 'undefined' &&
                storedMapArgs) {
                
                // Map element exists and all dependencies are loaded
                if (!mapInitialized) {
                    try {
                        // Initialize the map
                        var map = new CheckinsProMemberMap(storedMapArgs.map_options, storedMapArgs.locations);
                        mapInitialized = true;
                        return;
                    } catch(e) {
                        console.error('Error initializing map:', e);
                        // Retry after error
                        setTimeout(waitForMapElement, 500);
                    }
                }
            } else {
                // Dependencies not ready yet, retry
                setTimeout(waitForMapElement, 200);
            }
        }
        
        // Start checking for map element
        waitForMapElement();
        
        // Also listen for AJAX updates (BuddyPress uses AJAX for member directory)
        $(document).on('bp_ajax_request', function() {
            mapInitialized = false;
            retryCount = 0;
            // Re-extract mapArgs after AJAX update
            setTimeout(function() {
                var scripts = document.querySelectorAll('script');
                for (var i = 0; i < scripts.length; i++) {
                    var content = scripts[i].textContent || scripts[i].innerText;
                    if (content.indexOf('var mapArgs') !== -1 && content.indexOf('CheckinsProMemberMap') !== -1) {
                        try {
                            var mapArgsMatch = content.match(/var mapArgs = ({[\s\S]*?});/);
                            if (mapArgsMatch) {
                                storedMapArgs = JSON.parse(mapArgsMatch[1]);
                                scripts[i].textContent = '';
                                scripts[i].innerText = '';
                                break;
                            }
                        } catch(e) {
                            console.error('Error parsing map args after AJAX:', e);
                        }
                    }
                }
                waitForMapElement();
            }, 500);
        });
    });
    </script>
    <?php
}

/**
 * Add custom JavaScript to fix sticky map positioning
 */
add_action('wp_footer', 'reign_child_fix_sticky_map', 20);

function reign_child_fix_sticky_map() {
    // Only apply on frontend, not in Beaver Builder or admin
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    
    // Apply sticky map on archive, search, and events pages
    // EXCLUDE add-event and add-listing pages
    $is_add_event_page = strpos($_SERVER['REQUEST_URI'], '/add-event/') !== false || 
                         strpos($_SERVER['REQUEST_URI'], 'add-event') !== false;
    $is_add_listing_page = strpos($_SERVER['REQUEST_URI'], '/add-listing/') !== false || 
                           strpos($_SERVER['REQUEST_URI'], 'add-listing') !== false;
    $is_events_page = !$is_add_event_page && (
                      is_page('events') || 
                      is_post_type_archive('event') || 
                      is_post_type_archive('events') ||
                      (is_page() && strpos($_SERVER['REQUEST_URI'], '/events/') !== false));
    
    if (!is_archive() && !is_tax() && !is_search() && !$is_events_page) {
        // Just fix positioning issues on other pages, don't apply sticky map
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Fix positioning issues on single/add/edit pages
            function fixPositioningIssues() {
                var isSinglePage = $('body').hasClass('geodir-page-single');
                var isAddListingPage = $('body[class*="add-listing"]').length > 0;
                var isAddEventPage = $('body[class*="add-event"]').length > 0;
                
                if (isSinglePage || isAddListingPage || isAddEventPage) {
                    
                    // Ensure all Beaver Builder elements are static
                    $('.fl-row, .fl-row-content-wrap, .fl-col, .fl-col-content, .fl-col-group').each(function() {
                        var $this = $(this);
                        var computedStyle = window.getComputedStyle(this);
                        
                        if (computedStyle.position === 'fixed' || computedStyle.position === 'sticky') {
                            $this.attr('style',
                                'position: static !important; ' +
                                'top: auto !important; ' +
                                'bottom: auto !important; ' +
                                'left: auto !important; ' +
                                'right: auto !important; ' +
                                'z-index: auto !important; ' +
                                'transform: none !important; ' +
                                'height: auto !important; ' +
                                'min-height: auto !important; ' +
                                'max-height: none !important; ' +
                                'overflow: visible !important;'
                            );
                        }
                    });
                    
                            // Force map containers to be static on add/edit pages (but ensure they're visible)
                            if (isAddListingPage || isAddEventPage) {
                        
                        // Don't override height - let GeoDirectory's inline styles control it
                        $('.geodir_map_container, .gd-sa-map, [class*="col-"]:has(.geodir_map_container), .geodir-add_listing-map-wrap').each(function() {
                            var $this = $(this);
                            var existingHeight = $this.css('height') || $this.attr('style');
                            $this.attr('style',
                                'position: static !important; ' +
                                'top: auto !important; ' +
                                'bottom: auto !important; ' +
                                'left: auto !important; ' +
                                'right: auto !important; ' +
                                'z-index: auto !important; ' +
                                'transform: none !important; ' +
                                'overflow: hidden !important; ' +
                                'padding: 0 !important; ' +
                                'margin: 0 !important; ' +
                                'display: block !important;'
                            );
                        });
                        
                        // Ensure loading overlay is hidden
                        $('.geodir_map_container .loading_div').hide();
                        $('#address_map_loading_div').hide();
                        
                        // Ensure map wrapper and canvas are visible (don't override their inline heights)
                        $('.geodir_map_container .main_map_wrapper, .geodir_map_container .map_background, #address_map_wrapper').each(function() {
                            var $this = $(this);
                            var existingHeight = $this.attr('style');
                            // Preserve inline height if it exists
                            if (!existingHeight || !existingHeight.includes('height')) {
                                $this.css({
                                    'position': 'relative',
                                    'width': '100%',
                                    'min-height': '350px',
                                    'overflow': 'hidden',
                                    'display': 'block'
                                });
                            } else {
                                $this.css({
                                    'position': 'relative',
                                    'width': '100%',
                                    'overflow': 'hidden',
                                    'display': 'block'
                                });
                            }
                        });
                        
                        // Ensure map canvas is contained
                        $('.geodir_map_container .geodir-map-canvas, #address_map').each(function() {
                            var $this = $(this);
                            $this.css({
                                'position': 'relative',
                                'width': '100%',
                                'overflow': 'hidden',
                                'display': 'block'
                            });
                        });
                        
                        // Trigger map resize after a delay to ensure it renders
                        setTimeout(function() {
                            if (typeof google !== 'undefined' && google.maps) {
                                $('.geodir_map_container .geodir-map-canvas, #address_map').each(function() {
                                    var map = $(this).data('map');
                                            if (map && typeof map.resize === 'function') {
                                                google.maps.event.trigger(map, 'resize');
                                            }
                                    // Also try to get map from global scope if needed
                                    if (!map && typeof window.geodir_maps !== 'undefined') {
                                        var mapId = $(this).attr('id') || $(this).data('map-canvas');
                                        if (mapId && window.geodir_maps[mapId]) {
                                            google.maps.event.trigger(window.geodir_maps[mapId], 'resize');
                                        }
                                    }
                                });
                            }
                        }, 2000);
                    }
                }
            }
            
            fixPositioningIssues();
            setTimeout(fixPositioningIssues, 1000);
            setTimeout(fixPositioningIssues, 3000);
        });
        </script>
        <?php
        return;
    }
    
    ?>
            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Check if we're on an add-event or add-listing page - EXCLUDE these
                var isAddEventPage = window.location.pathname.indexOf('/add-event/') !== -1 || 
                                    $('body[class*="add-event"]').length > 0;
                var isAddListingPage = window.location.pathname.indexOf('/add-listing/') !== -1 || 
                                      $('body[class*="add-listing"]').length > 0;
                
                // Don't apply sticky map on add-event or add-listing pages
                if (isAddEventPage || isAddListingPage) {
                    return;
                }
                
                // Check if we're on a GeoDirectory archive page, search page, or events page
                var isGeoDirPage = $('.map-archive-container').length > 0;
                var hasMapContainer = $('.geodir_map_container').length > 0;
                var hasGdSaMap = $('.gd-sa-map').length > 0;
                var hasSidebar = $('.sd-sidebar').length > 0;
                var isEventsPage = window.location.pathname.indexOf('/events/') !== -1 && 
                                   window.location.pathname.indexOf('/add-event/') === -1 && 
                                   ($('body').hasClass('post-type-archive-event') ||
                                    $('body').hasClass('post-type-archive-events') ||
                                    $('body').hasClass('page-events') ||
                                    ($('body[class*="events"]').length > 0 && $('body[class*="add-event"]').length === 0));
                
                // Apply sticky map on archive pages, search pages, and events pages (but not add-event/add-listing)
                if (isGeoDirPage || hasMapContainer || hasGdSaMap || hasSidebar || isEventsPage) {
            
            // Wait for map to load before applying styles - try multiple times
            setTimeout(function() {
                applyStickyMapStyles();
            }, 1000);
            
            setTimeout(function() {
                applyStickyMapStyles();
            }, 3000);
        }
        
                function applyStickyMapStyles() {
                    // This function only runs on archive pages (checked at top level)
                    // Only disable parent theme sticky sidebar for MAP sidebars, not BuddyPress sidebars
                    if (typeof $.fn.theiaStickySidebar !== 'undefined') {
                        $('.sd-sidebar:has(.geodir_map_container), .sidebar:has(.geodir_map_container), .sd-sidebar:has(.gd-sa-map)').each(function() {
                            var $this = $(this);
                            // Only destroy theiaStickySidebar if it contains a map
                            if ($this.find('.geodir_map_container').length > 0 || $this.find('.gd-sa-map').length > 0) {
                                if ($this.data('theiaStickySidebar')) {
                                    $this.theiaStickySidebar('destroy');
                                }
                            }
                        });
                    }
                    
                    // Try multiple selectors for the map sidebar ONLY (not all sidebars)
                    var $mapSidebar = $('.sd-sidebar:has(.geodir_map_container), .sd-sidebar:has(.gd-sa-map), .sidebar:has(.geodir_map_container), .sd-sidebar-right:has(.geodir_map_container)');
            
            if ($mapSidebar.length > 0) {
                // Apply styles with !important using attr
                $mapSidebar.attr('style', 
                    'position: sticky !important; ' +
                    'top: 20px !important; ' +
                    'height: calc(100vh - 40px) !important; ' +
                    'overflow: hidden !important; ' +
                    'z-index: 10 !important;'
                );
                
                // Also apply to the inner sidebar
                $mapSidebar.find('.sidebar').attr('style',
                    'position: sticky !important; ' +
                    'top: 0 !important; ' +
                            'height: 100% !important;'
                        );
                    }
                    
                    // Also target .gd-sa-map directly (the column container)
                    var $gdSaMap = $('.gd-sa-map');
                    if ($gdSaMap.length > 0) {
                        $gdSaMap.attr('style',
                            'position: sticky !important; ' +
                            'top: 0px !important; ' +
                            'height: 100vh !important; ' +
                            'overflow: hidden !important; ' +
                            'z-index: 1 !important; ' +
                            'padding: 0 !important; ' +
                            'margin: 0 !important;'
                        );
                    }
                    
                    // Also try to find and fix any map containers
                    var $mapContainer = $('.geodir_map_container');
                    
                    if ($mapContainer.length > 0) {
                        // Try to find the parent container that should be sticky - including .gd-sa-map
                        var $parent = $mapContainer.closest('.sd-sidebar, .sidebar, .col, .col-md-5, .col-md-4, .col-md-6, .gd-sa-map, [class*="col-"]');
                
                if ($parent.length > 0) {
                    // Check for any parent containers that might prevent sticky behavior
                    var $problematicParents = $parent.parents().filter(function() {
                        var $this = $(this);
                        var computedStyle = window.getComputedStyle(this);
                        return computedStyle.overflow === 'hidden' || 
                               computedStyle.overflow === 'auto' || 
                               computedStyle.overflow === 'scroll' ||
                               $this.css('height') === '0px' ||
                               $this.css('height') === '0' ||
                               $this.css('max-height') === '0px' ||
                               $this.css('max-height') === '0';
                            });
                            
                            if ($problematicParents.length > 0) {
                                $problematicParents.each(function() {
                            $(this).css({
                                'overflow': 'visible',
                                'height': 'auto',
                                'max-height': 'none'
                            });
                        });
                    }
                    
                    $parent.attr('style',
                        'position: sticky !important; ' +
                        'top: 0px !important; ' +
                        'height: 100vh !important; ' +
                        'overflow: hidden !important; ' +
                                'z-index: 1 !important; ' +
                                'padding: 0 !important; ' +
                                'margin: 0 !important;'
                            );
                    
                    // Trigger map resize to fix black map issue
                    setTimeout(function() {
                        if (typeof google !== 'undefined' && google.maps) {
                            var mapElements = $parent.find('.geodir-map-canvas');
                            mapElements.each(function() {
                                var map = $(this).data('map');
                                if (map && typeof map.resize === 'function') {
                                    google.maps.event.trigger(map, 'resize');
                                }
                            });
                        }
                    }, 500);
                } else {
                    // If no parent found, try to make the map container itself sticky
                    $mapContainer.attr('style',
                        'position: sticky !important; ' +
                        'top: 0px !important; ' +
                        'height: 100vh !important; ' +
                        'min-height: 100vh !important; ' +
                        'max-height: 100vh !important; ' +
                        'overflow: hidden !important; ' +
                        'z-index: 1 !important; ' +
                        'padding: 0 !important; ' +
                        'margin: 0 !important;'
                    );
                    
                    // Also ensure the map canvas takes full height
                    $mapContainer.find('.geodir-map-canvas').attr('style',
                        'width: 100% !important; ' +
                        'height: 100vh !important; ' +
                        'min-height: 100vh !important; ' +
                        'max-height: 100vh !important;'
                    );
                    
                    // Ensure search bar stays below the map
                    $mapContainer.find('.geodir-map-directions-wrap').attr('style',
                        'position: relative !important; ' +
                        'z-index: 10 !important; ' +
                        'margin-top: 15px !important; ' +
                                'clear: both !important;'
                            );
                        }
                    }
                    
                    // Only modify sidebars that contain maps - don't touch BuddyPress sidebars
                    // Find only sidebars that contain maps
                    $('.sd-sidebar, .sidebar').each(function() {
                        var $this = $(this);
                        // Only modify if it contains a map
                        if ($this.find('.geodir_map_container').length > 0 || $this.find('.gd-sa-map').length > 0) {
                            // Only disable theiaStickySidebar for map sidebars
                            if (typeof $.fn.theiaStickySidebar !== 'undefined') {
                                if ($this.data('theiaStickySidebar')) {
                                    $this.theiaStickySidebar('destroy');
                                }
                            }
                        }
                        // Don't touch any other sidebars (BuddyPress sidebars should remain untouched)
                    });
                } // End of applyStickyMapStyles function
    });
    </script>
    <?php
}

/**
 * Override Reign theme's Beaver Builder CSS - DISABLED
 * This was too aggressive and forced all rows to be full width
 */

/**
 * Override the theme's dynamic CSS generation - DISABLED  
 * This was interfering with Beaver Builder's own width settings
 */

/**
 * Override the theme's static CSS for Beaver Builder fixed-width rows - DISABLED
 * This was still too aggressive and interfering with BB's width settings
 */

/**
 * Customize GeoDirectory tags display to show as pills/badges
 */
function customize_geodirectory_tags_display($html, $location, $cf, $output = '', $the_post = null) {
    // Only apply to post_tags field
    if ($cf['htmlvar_name'] !== 'post_tags') {
        return $html;
    }
    
    global $gd_post;
    $post_id = ! empty( $gd_post->ID ) ? absint( $gd_post->ID ) : 0;
    if ( $post_id && wp_is_post_revision( $post_id ) ) {
        $post_id = wp_get_post_parent_id( $post_id );
    }
    $post_type = $post_id ? get_post_type( $post_id ) : 'gd_place';
    $post_taxonomy = $post_type . '_tags';
    
    if ($post_taxonomy && !empty($gd_post->post_tags)) {
        $field_value = $gd_post->post_tags;
        $links = array();
        $terms = array();
        
        if (!is_array($field_value)) {
            $field_value = explode(",", trim($field_value, ","));
        }
        $field_value = array_unique($field_value);
        
        if (!empty($field_value)) {
            foreach ($field_value as $term) {
                $term = trim($term);
                if ($term != '') {
                    $term_obj = get_term_by('name', $term, $post_taxonomy);
                    if (is_object($term_obj)) {
                        $links[] = "<a href='" . esc_attr(get_term_link($term_obj, $post_taxonomy)) . "'>" . $term_obj->name . "</a>";
                        $terms[] = $term_obj;
                    }
                }
            }
        }
        
        if (!empty($links)) {
            // Create pill-style tags instead of comma-separated list
            $pills = array();
            foreach ($links as $link) {
                $pills[] = '<span class="badge bg-primary me-1 mb-1">' . $link . '</span>';
            }
            
            $html = '<div class="geodir_post_meta geodir-field-post_tags">';
            $html .= '<div class="geodir-tags-pills">' . implode('', $pills) . '</div>';
            $html .= '</div>';
        }
    }
    
    return $html;
}
add_filter('geodir_custom_field_output_tags', 'customize_geodirectory_tags_display', 10, 5);

/**
 * Add ad zone at the very beginning of body
 */
function add_top_ad_zone_early() {
    // Only show on frontend, not in admin
    if (!is_admin()) {
        if (function_exists('ads_get_zone_html')) {
            echo ads_get_zone_html(33443);
        }
    }
}
add_action('wp_body_open', 'add_top_ad_zone_early', 1);

/**
 * Add CSS to push content down below fixed header
 * Note: Removed position: relative override to allow sticky header to work
 */
function add_fixed_header_spacing() {
    if (!is_admin()) {
        echo '<style>
            body { 
                padding-top: 0 !important; 
            }
            .site { 
                margin-top: 0 !important; 
            }
            /* Allow sticky header to work - removed position: relative override */
        </style>';
    }
}
add_action('wp_head', 'add_fixed_header_spacing', 999);

/**
 * Ensure Beaver Builder fixed-width rows are centered
 */
add_action('wp_footer', 'reign_child_center_beaver_builder_rows', 25);
function reign_child_center_beaver_builder_rows() {
    // Only apply on frontend, not in Beaver Builder or admin
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        function centerFixedWidthRows() {
            var fixedRowsFound = 0;
            
            // Find all Beaver Builder rows with fixed width
            $('.fl-row').each(function() {
                var $row = $(this);
                var $contentWrap = $row.find('.fl-row-content-wrap');
                
                var rowDataWidth = $row.attr('data-width');
                var rowStyle = $row.attr('style') || '';
                var contentWrapStyle = $contentWrap.attr('style') || '';
                var contentWrapMaxWidth = $contentWrap.css('max-width');
                
                // Check if row has fixed width - use class as primary indicator
                // fl-row-fixed-width is Beaver Builder's class for fixed-width rows
                var hasFixedWidthClass = $row.hasClass('fl-row-fixed-width');
                // Only treat as fixed-width if max-width is NOT 100% (full-width rows have 100%)
                var hasActualFixedWidth = hasFixedWidthClass && 
                                         contentWrapMaxWidth && 
                                         contentWrapMaxWidth !== 'none' && 
                                         contentWrapMaxWidth !== '0px' &&
                                         contentWrapMaxWidth !== '100%';
                
                var hasFixedWidth = hasActualFixedWidth;
                
                if (hasFixedWidth) {
                    fixedRowsFound++;
                    
                    // Check parent containers that might prevent centering
                    var $parent = $row.parent();
                    var parentMaxWidth = $parent.css('max-width');
                    var parentPaddingLeft = $parent.css('padding-left');
                    var parentPaddingRight = $parent.css('padding-right');
                    
                    // Ensure parent allows full width if it's constraining
                    if (parentMaxWidth && parentMaxWidth !== 'none' && parentMaxWidth !== '100%') {
                        $parent.css('max-width', 'none');
                    }
                    
                    // Remove padding that might prevent centering (but only if it's not a main content container)
                    if (!$parent.hasClass('site-content') && !$parent.hasClass('site') && !$parent.hasClass('page')) {
                        if (parentPaddingLeft !== '0px' || parentPaddingRight !== '0px') {
                            $parent.css({
                                'padding-left': '0',
                                'padding-right': '0'
                            });
                        }
                    }
                    
                    // Ensure row is block and full width
                    $row.css({
                        'display': 'block',
                        'width': '100%',
                        'margin-left': 'auto',
                        'margin-right': 'auto',
                        'box-sizing': 'border-box',
                        'max-width': 'none'
                    });
                    
                    // Get max-width value to preserve
                    var maxWidthValue = '1140px'; // Default
                    if (contentWrapStyle.toLowerCase().includes('max-width')) {
                        var maxWidthMatch = contentWrapStyle.match(/max-width\s*:\s*([^;!]+)/i);
                        if (maxWidthMatch && maxWidthMatch[1]) {
                            var extracted = maxWidthMatch[1].trim();
                            // Only use if it's not 100%
                            if (extracted !== '100%') {
                                maxWidthValue = extracted.replace(/!important/gi, '').trim();
                            }
                        }
                    } else if (contentWrapMaxWidth && contentWrapMaxWidth !== 'none' && contentWrapMaxWidth !== '0px' && contentWrapMaxWidth !== '100%') {
                        maxWidthValue = contentWrapMaxWidth;
                    }
                    
                    // Build inline style string - use shorthand margin for better browser support
                    // Also set width explicitly to ensure centering works
                    var contentWrapStyleStr = 'margin-left: auto !important; ' +
                                             'margin-right: auto !important; ' +
                                             'margin-top: 0 !important; ' +
                                             'margin-bottom: 0 !important; ' +
                                             'display: block !important; ' +
                                             'box-sizing: border-box !important; ' +
                                             'max-width: ' + maxWidthValue + ' !important; ' +
                                             'width: auto !important;';
                    
                    $contentWrap.attr('style', contentWrapStyleStr);
                    
                    // Also force the row itself to be centered
                    $row.css({
                        'margin-left': 'auto',
                        'margin-right': 'auto',
                        'display': 'block',
                        'width': '100%',
                        'max-width': 'none'
                    });
                }
            });
        }
        
        // Run on page load and after a delay to catch dynamically loaded rows
        centerFixedWidthRows();
        setTimeout(centerFixedWidthRows, 500);
        setTimeout(centerFixedWidthRows, 2000);
        setTimeout(centerFixedWidthRows, 3000);
        
        // Watch for DOM changes and re-center if needed
        if (typeof MutationObserver !== 'undefined') {
            var observer = new MutationObserver(function(mutations) {
                var needsRecenter = false;
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                        var $target = $(mutation.target);
                        if ($target.hasClass('fl-row-content-wrap') || $target.hasClass('fl-row')) {
                            needsRecenter = true;
                        }
                    }
                });
                if (needsRecenter) {
                    setTimeout(centerFixedWidthRows, 100);
                }
            });
            
            // Observe all Beaver Builder rows and content wraps
            $('.fl-row, .fl-row-content-wrap').each(function() {
                observer.observe(this, {
                    attributes: true,
                    attributeFilter: ['style']
                });
            });
        }
        
        // Also re-center on window resize
        $(window).on('resize', function() {
            setTimeout(centerFixedWidthRows, 100);
        });
    });
    </script>
    <?php
}

/**
 * Add blog post hover effect using JavaScript as fallback
 */
add_action('wp_footer', 'reign_child_blog_post_hover', 30);
function reign_child_blog_post_hover() {
    // Only apply on frontend, not in Beaver Builder or admin
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Add hover effect to blog posts
        $('.uabb-post-wrapper').on('mouseenter', function() {
            $(this).find('.uabb-blog-post-inner-wrap, .uabb-blog-posts-shadow').css({
                'box-shadow': 'rgba(7, 10, 25, 0.25) 0px 15px 45px -5px',
                'transform': 'matrix(1, 0, 0, 1, 0, -2)'
            });
        }).on('mouseleave', function() {
            $(this).find('.uabb-blog-post-inner-wrap, .uabb-blog-posts-shadow').css({
                'box-shadow': '',
                'transform': ''
            });
        });
        
        // Also handle hover on the link element
        $('.uabb-blog-post-element-link').on('mouseenter', function() {
            var $wrapper = $(this).closest('.uabb-post-wrapper');
            $wrapper.find('.uabb-blog-post-inner-wrap, .uabb-blog-posts-shadow').css({
                'box-shadow': 'rgba(7, 10, 25, 0.25) 0px 15px 45px -5px',
                'transform': 'matrix(1, 0, 0, 1, 0, -2)'
            });
        }).on('mouseleave', function() {
            var $wrapper = $(this).closest('.uabb-post-wrapper');
            $wrapper.find('.uabb-blog-post-inner-wrap, .uabb-blog-posts-shadow').css({
                'box-shadow': '',
                'transform': ''
            });
        });
    });
    </script>
    <?php
}

/**
 * Make header sticky only after scrolling past initial position
 */
add_action('wp_footer', 'reign_child_fix_sticky_navigation', 34);
function reign_child_fix_sticky_navigation() {
    // Only apply on frontend, not in Beaver Builder or admin
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var $navBar = $('.rg-hdr-v4-row-2');
        var $header = $('header, #masthead, .site-header').first();
        
        if ($navBar.length > 0 && $header.length > 0) {
            // Get initial header position and height
            var headerInitialTop = $header.offset().top;
            var headerHeight = $header.outerHeight();
            var isSticky = false;
            
            function checkScrollPosition() {
                var scrollTop = $(window).scrollTop();
                
                // Only make sticky after scrolling past the header's initial position
                if (scrollTop > headerInitialTop && !isSticky) {
                    isSticky = true;
                    // Apply sticky positioning
                    $navBar.css({
                        'position': '-webkit-sticky',
                        'position': 'sticky',
                        'top': '0',
                        'z-index': '99998',
                        'width': '100%',
                        'display': 'block'
                    });
                    
                    // Also ensure header container allows sticky
                    $header.css({
                        'overflow': 'visible',
                        'overflow-x': 'visible',
                        'overflow-y': 'visible'
                    });
                } else if (scrollTop <= headerInitialTop && isSticky) {
                    isSticky = false;
                    // Remove sticky positioning - let it scroll normally
                    $navBar.css({
                        'position': 'relative',
                        'top': 'auto',
                        'z-index': 'auto'
                    });
                }
            }
            
            // Initial check
            checkScrollPosition();
            
            // Check on scroll - throttle to prevent excessive calls
            var scrollTimeout;
            $(window).on('scroll', function() {
                clearTimeout(scrollTimeout);
                scrollTimeout = setTimeout(checkScrollPosition, 10);
            });
            
            // Also check on resize in case header position changes
            var resizeTimeout;
            $(window).on('resize', function() {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(function() {
                    headerInitialTop = $header.offset().top;
                    headerHeight = $header.outerHeight();
                    checkScrollPosition();
                }, 100);
            });
        } else if ($navBar.length > 0) {
            // Fallback: If we can't find header, make it always sticky
            $navBar.css({
                'position': '-webkit-sticky',
                'position': 'sticky',
                'top': '0',
                'z-index': '99998',
                'width': '100%',
                'display': 'block'
            });
        }
    });
    </script>
    <?php
}

/**
 * Ensure mobile menu displays vertically when opened
 */
add_action('wp_footer', 'reign_child_mobile_menu_vertical', 35);
function reign_child_mobile_menu_vertical() {
    // Only apply on frontend, not in Beaver Builder or admin
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Only apply on mobile devices
        if (window.innerWidth <= 991) {
            function ensureVerticalMenu() {
                var $menu = $('#primary-menu, .primary-menu');
                var $navRow = $('.rg-hdr-v4-row-2');
                
                // When menu is toggled open, ensure it's vertical
                $navRow.on('click', '.menu-toggle, .mobile-menu-toggle, [class*="toggle"], [class*="hamburger"]', function() {
                    setTimeout(function() {
                        // Check if menu is open (has toggled class or is visible)
                        if ($navRow.hasClass('toggled') || 
                            $navRow.attr('aria-expanded') === 'true' ||
                            $menu.hasClass('toggled') ||
                            $menu.hasClass('menu-open') ||
                            $menu.is(':visible')) {
                            
                            // Ensure menu is vertical
                            $menu.css({
                                'display': 'flex',
                                'flex-direction': 'column',
                                'flex-wrap': 'nowrap',
                                'width': '100%',
                                'position': 'absolute',
                                'top': '100%',
                                'left': '0',
                                'right': '0',
                                'z-index': '99999',
                                'background-color': 'rgba(255, 255, 255, 0.98)',
                                'box-shadow': '0 4px 6px rgba(0, 0, 0, 0.1)'
                            });
                            
                            // Ensure menu items are full width
                            $menu.find('li').css({
                                'width': '100%',
                                'flex': '1 1 auto'
                            });
                            
                            // Ensure links are full width
                            $menu.find('a').css({
                                'width': '100%',
                                'display': 'flex',
                                'align-items': 'center'
                            });
                        }
                    }, 50);
                });
                
                // Watch for menu state changes
                if (typeof MutationObserver !== 'undefined') {
                    var observer = new MutationObserver(function(mutations) {
                        mutations.forEach(function(mutation) {
                            if (mutation.type === 'attributes' && 
                                (mutation.attributeName === 'class' || mutation.attributeName === 'aria-expanded')) {
                                
                                var $target = $(mutation.target);
                                if ($target.hasClass('rg-hdr-v4-row-2') || $target.is('#primary-menu, .primary-menu')) {
                                    setTimeout(function() {
                                        if ($menu.is(':visible') || 
                                            $navRow.hasClass('toggled') ||
                                            $navRow.attr('aria-expanded') === 'true') {
                                            
                                            $menu.css({
                                                'display': 'flex',
                                                'flex-direction': 'column',
                                                'flex-wrap': 'nowrap'
                                            });
                                        }
                                    }, 50);
                                }
                            }
                        });
                    });
                    
                    $navRow.each(function() {
                        observer.observe(this, {
                            attributes: true,
                            attributeFilter: ['class', 'aria-expanded']
                        });
                    });
                }
            }
            
            ensureVerticalMenu();
            setTimeout(ensureVerticalMenu, 500);
        }
    });
    </script>
    <?php
}

/**
 * Fix GeoDirectory maps not loading when Perfmatters defers/delays scripts
 */
add_action('wp_footer', 'reign_child_fix_geodir_maps_loading', 20);
function reign_child_fix_geodir_maps_loading() {
    // Only on frontend
    if (is_admin()) {
        return;
    }
    ?>
    <script type="text/javascript">
    (function() {
        var retryCount = 0;
        var maxRetries = 100; // 10 seconds max wait
        var mapsInitialized = false;
        
        // Wait for Google Maps API to load before initializing goMap
        function waitForGoogleMaps() {
            retryCount++;
            
            if (retryCount > maxRetries) {
                console.warn('GeoDirectory maps: Google Maps API did not load within timeout period');
                return;
            }
            
            if (typeof google !== 'undefined' && typeof google.maps !== 'undefined') {
                // Google Maps API is loaded
                
                // Set gdMaps to 'google' if it's not set or is null
                if (typeof window.gdMaps === 'undefined' || window.gdMaps === null) {
                    window.gdMaps = 'google';
                }
                
                // Set gdSetMap if needed
                if (typeof window.gdSetMap === 'undefined') {
                    window.gdSetMap = 'google';
                }
                
                // Re-initialize geodirGoMapInit if it exists and hasn't been called successfully
                if (typeof geodirGoMapInit === 'function') {
                    try {
                        // Check if it was already called but failed
                        if (window.gdMaps === null || !jQuery('body').hasClass('gd-google-maps')) {
                            geodirGoMapInit();
                        }
                    } catch(e) {
                        console.error('Error initializing GeoDirectory maps:', e);
                    }
                }
                
                // Trigger the callback if it hasn't been called yet
                if (typeof geodirInitGoogleMap === 'function' && !window.geodirGoogleMapsCallback) {
                    try {
                        geodirInitGoogleMap();
                        window.geodirGoogleMapsCallback = true;
                    } catch(e) {
                        console.error('Error calling geodirInitGoogleMap:', e);
                    }
                }
                
                // Trigger jQuery event for GeoDirectory
                if (typeof jQuery !== 'undefined') {
                    jQuery(document).trigger('geodir.googleMapsCallback');
                    
                    // Add class to body to indicate maps are loaded
                    jQuery('body').addClass('gd-google-maps').removeClass('gd-no-gmaps');
                    
                    // Re-initialize any maps that failed to load
                    if (typeof initMap === 'function') {
                        // Look for any map containers that need initialization
                        jQuery('.geodir_map_container, .gd-sa-map, .map-archive-container').each(function() {
                            var $container = jQuery(this);
                            var mapCanvas = $container.find('.geodir-map-canvas, [id*="map"]').first().attr('id');
                            if (mapCanvas && typeof jQuery.fn.goMap === 'function') {
                                try {
                                    // Try to initialize the map if it hasn't been initialized
                                    var $map = jQuery('#' + mapCanvas);
                                    if ($map.length && !$map.data('goMap')) {
                                        // Map hasn't been initialized, trigger a re-check
                                        jQuery(document).trigger('geodir.googleMapsCallback');
                                    }
                                } catch(e) {
                                    console.error('Error re-initializing map:', e);
                                }
                            }
                        });
                    }
                }
                
                mapsInitialized = true;
            } else {
                // Retry after a short delay
                setTimeout(waitForGoogleMaps, 100);
            }
        }
        
        // Start waiting for Google Maps API
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', waitForGoogleMaps);
        } else {
            waitForGoogleMaps();
        }
        
        // Also listen for the callback to be called
        if (typeof window.geodirInitGoogleMap === 'function') {
            // Override the callback to ensure it sets the flag
            var originalCallback = window.geodirInitGoogleMap;
            window.geodirInitGoogleMap = function() {
                originalCallback();
                window.geodirGoogleMapsCallback = true;
                if (typeof jQuery !== 'undefined') {
                    jQuery('body').addClass('gd-google-maps').removeClass('gd-no-gmaps');
                }
            };
        }
    })();
    </script>
    <?php
}

/**
 * Fix user account dropdown z-index to appear above navigation
 */
add_action('wp_footer', 'reign_child_fix_account_dropdown_zindex', 37);
function reign_child_fix_account_dropdown_zindex() {
    // Only apply on frontend, not in Beaver Builder or admin
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        function fixAccountDropdownZIndex() {
            // Find the navigation bar
            var $navBar = $('.rg-hdr-v4-row-2');
            var navBarZIndex = 99998;
            
            if ($navBar.length > 0) {
                // Find all elements in the header that are positioned above the nav bar
                // Look for dropdowns, menus, or elements with position absolute/fixed in header
                var $header = $('header, #masthead, .site-header');
                
                if ($header.length > 0) {
                    // Find all potential dropdown elements
                    $header.find('*').each(function() {
                        var $elem = $(this);
                        var computedStyle = window.getComputedStyle(this);
                        var elemTag = this.tagName.toLowerCase();
                        var elemClass = $elem.attr('class') || '';
                        var elemId = $elem.attr('id') || '';
                        
                        // Check if it's a dropdown menu (has dropdown in class/id, or is positioned absolutely/fixed)
                        var isDropdown = (elemClass.indexOf('dropdown') !== -1 || 
                                         elemId.indexOf('dropdown') !== -1 ||
                                         elemClass.indexOf('menu') !== -1) &&
                                         (computedStyle.position === 'absolute' || 
                                          computedStyle.position === 'fixed' ||
                                          computedStyle.display === 'block');
                        
                        // Also check if it's a user/account/profile menu
                        var isUserMenu = elemClass.indexOf('user') !== -1 || 
                                        elemId.indexOf('user') !== -1 ||
                                        elemClass.indexOf('account') !== -1 ||
                                        elemId.indexOf('account') !== -1 ||
                                        elemClass.indexOf('profile') !== -1 ||
                                        elemId.indexOf('profile') !== -1;
                        
                        // If it's a dropdown or user menu and not part of navigation bar
                        if ((isDropdown || isUserMenu) && 
                            !$elem.closest('.rg-hdr-v4-row-2').length &&
                            computedStyle.display !== 'none') {
                            
                            // Ensure it has higher z-index than navigation
                            var currentZIndex = parseInt(computedStyle.zIndex) || 0;
                            if (currentZIndex <= navBarZIndex) {
                                $elem.css('z-index', '99999');
                            }
                            
                            // Also fix parent containers if needed
                            $elem.parents().each(function() {
                                var $parent = $(this);
                                // Don't modify nav bar or body/html
                                if (!$parent.hasClass('rg-hdr-v4-row-2') && 
                                    this.tagName.toLowerCase() !== 'body' &&
                                    this.tagName.toLowerCase() !== 'html') {
                                    var parentStyle = window.getComputedStyle(this);
                                    var parentZIndex = parseInt(parentStyle.zIndex) || 0;
                                    if (parentZIndex > 0 && parentZIndex <= navBarZIndex && parentZIndex < 99999) {
                                        $parent.css('z-index', '99999');
                                    }
                                }
                            });
                        }
                    });
                }
            }
        }
        
        // Run on page load
        fixAccountDropdownZIndex();
        
        // Re-run after delays to catch dynamically loaded menus
        setTimeout(fixAccountDropdownZIndex, 100);
        setTimeout(fixAccountDropdownZIndex, 500);
        setTimeout(fixAccountDropdownZIndex, 1000);
        setTimeout(fixAccountDropdownZIndex, 2000);
        
        // Watch for menu interactions (clicks, hover) and fix when menus appear
        $(document).on('click mouseenter', 'header *, #masthead *, .site-header *', function() {
            setTimeout(fixAccountDropdownZIndex, 50);
        });
    });
    </script>
    <?php
}

/**
 * Fix fatal error in reign-page-header.php template
 * Ensures $wbcom_metabox_data is always an array before template uses it
 */
add_filter('get_post_metadata', 'reign_child_fix_metabox_data_array', 10, 4);
function reign_child_fix_metabox_data_array($value, $object_id, $meta_key, $single) {
    // Only fix the reign_wbcom_metabox_data meta key
    if ($meta_key === 'reign_wbcom_metabox_data' && $value !== false) {
        // If value is a string, try to unserialize it
        if (is_string($value) && !empty($value)) {
            $unserialized = maybe_unserialize($value);
            if (is_array($unserialized)) {
                return $unserialized;
            }
        }
        // If value is not an array, return empty array
        if (!is_array($value)) {
            return array();
        }
    }
    return $value;
}

/**
 * Additional safety check: Ensure subheader data is an array
 */
add_action('template_redirect', 'reign_child_fix_subheader_metabox_data', 1);
function reign_child_fix_subheader_metabox_data() {
    global $post;
    
    // Skip for WooCommerce pages (cart, checkout, etc.) to avoid issues
    if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
        return;
    }
    
    if (!$post || !is_singular()) {
        return;
    }
    
    $wbcom_metabox_data = get_post_meta($post->ID, 'reign_wbcom_metabox_data', true);
    
    // Ensure it's an array
    if (!is_array($wbcom_metabox_data)) {
        $wbcom_metabox_data = array();
    }
    
    // Ensure subheader key exists and is an array
    if (!isset($wbcom_metabox_data['subheader']) || !is_array($wbcom_metabox_data['subheader'])) {
        $wbcom_metabox_data['subheader'] = array();
    }
    
    // Update the meta to ensure it's properly formatted
    update_post_meta($post->ID, 'reign_wbcom_metabox_data', $wbcom_metabox_data);
}

/**
 * Fix hamburger dots (More Options) not working on social page
 * Ensures the click handler is attached even if script is deferred/delayed
 */
add_action('wp_footer', 'reign_child_fix_activity_more_options', 25);
function reign_child_fix_activity_more_options() {
    // Only on BuddyPress activity pages
    if (!function_exists('bp_is_activity_component') || !bp_is_activity_component()) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Wait for ReignBuddyPress to be available, or attach handler directly
        function attachMoreOptionsHandler() {
            // Remove any existing handlers to avoid duplicates
            $(document).off('click', '.bp-activity-more-options-wrap .bp-activity-more-options-action');
            
            // Attach click handler for more options button
            $(document).on('click', '.bp-activity-more-options-wrap .bp-activity-more-options-action', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var current = $(this).closest('.bp-activity-more-options-wrap');
                
                // Remove 'selected' class from all others
                $('.bp-activity-more-options-wrap').not(current).removeClass('selected');
                
                // Toggle 'selected' on current one
                current.toggleClass('selected');
            });
            
            // Close dropdown when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.bp-activity-more-options-wrap').length) {
                    $('.bp-activity-more-options-wrap').removeClass('selected');
                }
            });
        }
        
        // Try to attach immediately
        attachMoreOptionsHandler();
        
        // Also try after a short delay in case script loads later
        setTimeout(attachMoreOptionsHandler, 500);
        
        // Also try when ReignBuddyPress is available
        if (typeof window.ReignBuddyPress !== 'undefined') {
            attachMoreOptionsHandler();
        } else {
            // Wait for ReignBuddyPress to load
            var checkReignBP = setInterval(function() {
                if (typeof window.ReignBuddyPress !== 'undefined') {
                    attachMoreOptionsHandler();
                    clearInterval(checkReignBP);
                }
            }, 100);
            
            // Stop checking after 5 seconds
            setTimeout(function() {
                clearInterval(checkReignBP);
            }, 5000);
        }
        
        // Also handle dynamically loaded activities (AJAX)
        $(document).on('bp_ajax_append', function() {
            attachMoreOptionsHandler();
        });
    });
    </script>
    <?php
}

/**
 * Filter out GeoDirectory review activities from BuddyPress activity feed
 */
add_filter('bp_activity_get_where_conditions', 'reign_child_exclude_geodir_review_activities', 10, 5);
function reign_child_exclude_geodir_review_activities($where_conditions, $r, $select_sql, $from_sql, $join_sql) {
    // Safety checks: Only run if BuddyPress is active and $wpdb is available
    if (!function_exists('bp_is_active') || !bp_is_active('activity')) {
        return $where_conditions;
    }
    
    global $wpdb;
    
    // Ensure $wpdb is available
    if (!isset($wpdb) || !is_object($wpdb)) {
        return $where_conditions;
    }
    
    // Ensure $where_conditions is an array
    if (!is_array($where_conditions)) {
        return $where_conditions;
    }
    
    // Exclude activities with type 'geodir_review_update'
    if (!isset($where_conditions['exclude_geodir_reviews'])) {
        $where_conditions['exclude_geodir_reviews'] = $wpdb->prepare("a.type != %s", 'geodir_review_update');
    }
    
    return $where_conditions;
}


/**
 * Ensure Beaver Builder photo module connections resolve properly on frontend
 * Fixes issue where connected featured images show placeholder instead of actual image
 */

// Hook into the noimage filter to catch when connections fail
add_filter('fl_builder_photo_noimage', 'reign_child_fix_bb_photo_noimage', 10, 1);
function reign_child_fix_bb_photo_noimage($default_url) {
    if (!isset($_GET['fl_builder']) && strpos($default_url, 'pixel.png') !== false) {
        // Try to get featured image from current post
        $post_id = get_the_ID();
        if (!$post_id && isset($GLOBALS['post']) && isset($GLOBALS['post']->ID)) {
            $post_id = $GLOBALS['post']->ID;
        }
        
        if ($post_id && has_post_thumbnail($post_id)) {
            $featured_url = get_the_post_thumbnail_url($post_id, 'full');
            if ($featured_url) {
                return $featured_url;
            }
        }
    }
    return $default_url;
}

// Also hook into the module URL filter as backup
add_filter('fl_builder_photo_module_url', 'reign_child_fix_bb_photo_connection', 10, 2);
function reign_child_fix_bb_photo_connection($src, $module = null) {
    // If src is the placeholder, try to get featured image
    if (strpos($src, 'pixel.png') !== false && !isset($_GET['fl_builder'])) {
        // Check if module has a connection that failed
        if ($module && isset($module->settings)) {
            $settings = $module->settings;
            // Check if there's a connection to featured image
            if (isset($settings->connections) && isset($settings->connections->photo)) {
                $connection = $settings->connections->photo;
                if (isset($connection->object) && $connection->object === 'post' && 
                    isset($connection->property) && $connection->property === 'featured_image_url') {
                    // Connection exists but failed - manually resolve it
                    $post_id = get_the_ID();
                    if (!$post_id && isset($GLOBALS['post']) && isset($GLOBALS['post']->ID)) {
                        $post_id = $GLOBALS['post']->ID;
                    }
                    
                    if ($post_id && has_post_thumbnail($post_id)) {
                        $size = isset($connection->settings->size) ? $connection->settings->size : 'large';
                        $featured_url = get_the_post_thumbnail_url($post_id, $size);
                        if ($featured_url) {
                            return $featured_url;
                        }
                    }
                }
            }
        }
        
        // Fallback: try to get featured image from current post
        $post_id = get_the_ID();
        if (!$post_id && isset($GLOBALS['post']) && isset($GLOBALS['post']->ID)) {
            $post_id = $GLOBALS['post']->ID;
        }
        
        if ($post_id && has_post_thumbnail($post_id)) {
            $featured_url = get_the_post_thumbnail_url($post_id, 'full');
            if ($featured_url) {
                return $featured_url;
            }
        }
    }
    return $src;
}


/**
 * Fix carousel controls affecting multiple carousels
 * MOBILE-SPECIFIC FIX: Completely isolates each carousel's event handling
 * Runs AFTER GeoDirectory initializes carousels to override Bootstrap's handlers
 */
add_action('wp_footer', 'reign_child_fix_carousel_controls', 999); // Run LATE to override everything
function reign_child_fix_carousel_controls() {
    // Only apply on frontend
    if (is_admin() || isset($_GET['fl_builder'])) {
        return;
    }
    ?>
    <script type="text/javascript">
    (function() {
        var fixApplied = false;
        
        function applyCarouselFix() {
            if (fixApplied) return;
            
            if (typeof jQuery === 'undefined' || typeof bootstrap === 'undefined') {
                setTimeout(applyCarouselFix, 100);
                return;
            }
            
            var $ = jQuery;
            
            // COMPLETELY DISABLE Bootstrap's data-api for carousels
            if (bootstrap.Carousel && bootstrap.Carousel._dataApiClickHandler) {
                bootstrap.Carousel._dataApiClickHandler = function() {
                    // Do nothing - completely disabled
                    return false;
                };
            }
            
            // Remove ALL Bootstrap event delegation
            $(document).off('.bs.carousel.data-api');
            $(document).off('click.bs.carousel.data-api');
            $(document).off('touchstart.bs.carousel.data-api touchmove.bs.carousel.data-api touchend.bs.carousel.data-api');
            
            // Override Bootstrap's Swipe helper to prevent cross-carousel interference
            if (bootstrap.Carousel && bootstrap.Carousel.prototype._addTouchEventListeners) {
                var originalAddTouch = bootstrap.Carousel.prototype._addTouchEventListeners;
                bootstrap.Carousel.prototype._addTouchEventListeners = function() {
                    // Only add touch listeners if this is the first time
                    if (!this._touchListenersAdded) {
                        originalAddTouch.call(this);
                        this._touchListenersAdded = true;
                        
                        // Override the swipe callbacks to ensure isolation
                        if (this._swipeHelper) {
                            var originalLeft = this._swipeHelper._config.leftCallback;
                            var originalRight = this._swipeHelper._config.rightCallback;
                            var carouselEl = this._element;
                            
                            this._swipeHelper._config.leftCallback = function() {
                                // Only slide if this is the carousel that was swiped
                                if (document.activeElement === carouselEl || carouselEl.contains(document.activeElement)) {
                                    originalLeft.call(this);
                                }
                            };
                            
                            this._swipeHelper._config.rightCallback = function() {
                                // Only slide if this is the carousel that was swiped
                                if (document.activeElement === carouselEl || carouselEl.contains(document.activeElement)) {
                                    originalRight.call(this);
                                }
                            };
                        }
                    }
                };
            }
            
            // Process each carousel
            $('.carousel').each(function() {
                var carouselEl = this;
                var carouselId = carouselEl.id;
                
                if (!carouselId) {
                    carouselId = 'carousel-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
                    carouselEl.id = carouselId;
                }
                
                // Find and replace controls for THIS carousel
                var controls = document.querySelectorAll('.carousel-control-prev, .carousel-control-next');
                controls.forEach(function(control) {
                    var href = control.getAttribute('href');
                    if (href !== '#' + carouselId) return;
                    
                    // Clone to remove all listeners
                    var newControl = control.cloneNode(true);
                    control.parentNode.replaceChild(newControl, control);
                    
                    // Determine direction
                    var direction = newControl.classList.contains('carousel-control-prev') ? 'prev' : 'next';
                    var dataSlide = newControl.getAttribute('data-bs-slide') || newControl.getAttribute('data-slide');
                    if (dataSlide === 'prev' || dataSlide === 'next') {
                        direction = dataSlide;
                    }
                    
                    // Create isolated handler
                    function isolatedHandler(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        
                        // Verify target
                        if (this.getAttribute('href') !== '#' + carouselId) return false;
                        
                        var target = document.getElementById(carouselId);
                        if (!target || target !== carouselEl) return false;
                        
                        // Slide ONLY this carousel
                        try {
                            if (bootstrap.Carousel) {
                                var instance = bootstrap.Carousel.getOrCreateInstance(target);
                                instance[direction]();
                            } else if ($.fn.carousel) {
                                $(target).carousel(direction);
                            }
                        } catch(err) {
                            console.error('Carousel error:', err);
                        }
                        
                        return false;
                    }
                    
                    // Attach with capture phase
                    newControl.addEventListener('click', isolatedHandler, true);
                    newControl.addEventListener('touchend', isolatedHandler, true);
                });
                
                // Also handle indicators
                var indicators = document.querySelectorAll('[data-bs-target="#' + carouselId + '"], [data-target="#' + carouselId + '"]');
                indicators.forEach(function(indicator) {
                    var newIndicator = indicator.cloneNode(true);
                    indicator.parentNode.replaceChild(newIndicator, indicator);
                    
                    function indicatorHandler(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        
                        var target = document.getElementById(carouselId);
                        if (!target || target !== carouselEl) return false;
                        
                        var slideTo = parseInt(newIndicator.getAttribute('data-bs-slide-to') || newIndicator.getAttribute('data-slide-to') || 0);
                        
                        try {
                            if (bootstrap.Carousel) {
                                var instance = bootstrap.Carousel.getOrCreateInstance(target);
                                instance.to(slideTo);
                            } else if ($.fn.carousel) {
                                $(target).carousel(slideTo);
                            }
                        } catch(err) {
                            console.error('Carousel indicator error:', err);
                        }
                        
                        return false;
                    }
                    
                    newIndicator.addEventListener('click', indicatorHandler, true);
                    newIndicator.addEventListener('touchend', indicatorHandler, true);
                });
            });
            
            fixApplied = true;
        }
        
        // Run multiple times to catch dynamically loaded carousels
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(applyCarouselFix, 100);
                setTimeout(applyCarouselFix, 500);
                setTimeout(applyCarouselFix, 1000);
                setTimeout(applyCarouselFix, 2000);
            });
        } else {
            setTimeout(applyCarouselFix, 100);
            setTimeout(applyCarouselFix, 500);
            setTimeout(applyCarouselFix, 1000);
            setTimeout(applyCarouselFix, 2000);
        }
        
        // Also listen for GeoDirectory carousel initialization
        if (typeof jQuery !== 'undefined') {
            jQuery(document).on('geodir.init-posts-carousel', function() {
                fixApplied = false;
                setTimeout(applyCarouselFix, 100);
            });
        }
    })();
    </script>
    <?php
}

add_action('init', function () {
    $string_fields = [
        'rank_math_title',
        'rank_math_description',
        'rank_math_focus_keyword',
        'rank_math_canonical_url',
        'rank_math_robots',

        'rank_math_facebook_title',
        'rank_math_facebook_description',
        'rank_math_facebook_image',
        'rank_math_facebook_image_id',

        'rank_math_twitter_title',
        'rank_math_twitter_description',
        'rank_math_twitter_image',
        'rank_math_twitter_image_id',
        'rank_math_twitter_card_type',

        'rank_math_primary_category',
    ];

    foreach ($string_fields as $field) {
        register_post_meta('post', $field, [
            'show_in_rest'  => true,
            'single'        => true,
            'type'          => 'string',
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);
    }

    register_post_meta('post', 'rank_math_schema', [
        'show_in_rest'  => true,
        'single'        => true,
        'type'          => 'object',
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);
});


add_action('after_setup_theme', function () {
    add_image_size('cc-card-landscape', 420, 236, true);
    add_image_size('cc-card-square', 420, 420, true);
    add_image_size('cc-card-tall', 420, 560, true);
    add_image_size('cc-banner-ad', 480, 124, true);
    add_image_size('cc-hero-mobile', 768, 432, true);
    add_image_size('cc-hero-desktop', 1280, 720, true);
});

/**
 * Replace the doubled primary navigation with one Spectra header.
 * Reign prints the Global Nav menu twice. The first copy becomes the
 * Spectra header block (reusable block "site-header"). Later copies,
 * including the mobile duplicate, are removed. Footer menus are left as they are.
 */
function cc_spectra_site_header() {
    static $html = null;
    if ( null !== $html ) {
        return $html;
    }
    $posts = get_posts(
        array(
            'name'           => 'site-header',
            'post_type'      => 'wp_block',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
        )
    );
    if ( empty( $posts ) ) {
        $html = '';
        return $html;
    }
    $html = do_blocks( $posts[0]->post_content );
    return $html;
}

function cc_replace_doubled_primary_nav( $nav, $args ) {
    $class = isset( $args->menu_class ) ? (string) $args->menu_class : '';
    $id    = isset( $args->menu_id ) ? (string) $args->menu_id : '';
    $loc   = isset( $args->theme_location ) ? (string) $args->theme_location : '';
    $primary_locations = array( 'menu-1', 'menu-1-logout', 'mobile-menu-logged-in', 'mobile-menu-logged-out' );
    $is_primary        = in_array( $loc, $primary_locations, true )
        || false !== strpos( $class, 'primary-menu' )
        || in_array( $id, array( 'primary-menu', 'primary-mobile-menu' ), true );
    if ( ! $is_primary ) {
        return $nav;
    }
    static $shown = false;
    if ( $shown || false !== strpos( $class, 'reign-mobile-menu' ) || 'primary-mobile-menu' === $id ) {
        return '';
    }
    $shown  = true;
    $header = cc_spectra_site_header();
    return '' === $header ? $nav : $header;
}
add_filter( 'wp_nav_menu', 'cc_replace_doubled_primary_nav', 20, 2 );

function cc_spectra_header_css() {
    $css = '#cc-spectra-header.wp-block-spectra-container{display:flex !important;flex-flow:row nowrap !important;justify-content:safe center;align-items:center;gap:0;width:100%;max-width:100%;margin:0;padding:0 8px;background:transparent;overflow-x:auto;box-sizing:border-box}#cc-spectra-header .wp-block-spectra-button{display:inline-flex !important;align-items:center;justify-content:center;gap:8px !important;padding:14px 8px !important;margin:0 !important;background:transparent !important;color:inherit !important;text-decoration:none !important;font-weight:600 !important;font-size:14px !important;line-height:1.2 !important;letter-spacing:.4px;text-transform:uppercase;white-space:nowrap;border:0 !important;box-shadow:none !important;min-width:0 !important;width:auto !important}#cc-spectra-header .wp-block-spectra-button:hover{opacity:.8}#cc-spectra-header .spectra-icon,#cc-spectra-header .spectra-button__icon{width:20px !important;height:20px !important;flex:0 0 auto}#primary-mobile-menu{display:none !important}body:has(#cc-spectra-header) #primary-menu{display:none !important}@media (max-width:1023px){#cc-spectra-header.wp-block-spectra-container{justify-content:flex-start}#cc-spectra-header .wp-block-spectra-button{padding:16px 14px !important;font-size:15px !important}}';
    wp_register_style( 'cc-spectra-header', false );
    wp_enqueue_style( 'cc-spectra-header' );
    wp_add_inline_style( 'cc-spectra-header', $css );
}
add_action( 'wp_enqueue_scripts', 'cc_spectra_header_css', 120 );


/**
 * Listing cards: drop the "Listed by" line and phone numbers.
 * Single listing pages use a different template, so the owner bar and
 * contact phone there stay. Title, image, location, badges, favorite,
 * and compare are untouched.
 */
function cc_trim_listing_card( $data ) {
    if ( ! is_array( $data ) ) {
        return $data;
    }
    $data['owner_name'] = '';
    $data['owner_url']  = '';
    if ( ! empty( $data['card_fields'] ) && is_array( $data['card_fields'] ) ) {
        $data['card_fields'] = array_values(
            array_filter(
                $data['card_fields'],
                static function ( $field ) {
                    if ( ! is_array( $field ) ) {
                        return true;
                    }
                    $key  = isset( $field['key'] ) ? (string) $field['key'] : '';
                    $type = isset( $field['type'] ) ? (string) $field['type'] : '';
                    if ( 'phone' === $type || 'phone' === $key || str_ends_with( $key, '_phone' ) ) {
                        return false;
                    }
                    return true;
                }
            )
        );
    }
    return $data;
}
add_filter( 'wb_listora_card_view_data', 'cc_trim_listing_card', 20 );

/**
 * Category archives and the listings directory: cards beside a full-height map.
 * The map sticks under the header while the cards scroll.
 * The cruise-ship feature archive has no map.
 */
function cc_request_path() {
    $path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
    return trim( $path, '/' );
}

function cc_is_cruise_ship_archive() {
    return 'listing-feature/cruise-ship' === cc_request_path();
}

function cc_is_split_map_view() {
    $path = cc_request_path();
    return 'listings' === $path || 0 === strpos( $path, 'listing-category/' );
}

function cc_is_directory_archive() {
    $path = cc_request_path();
    if ( 'listings' === $path ) {
        return true;
    }
    foreach ( array( 'listing-category/', 'listing-feature/', 'listing-type/', 'listing-location/' ) as $prefix ) {
        if ( 0 === strpos( $path, $prefix ) ) {
            return true;
        }
    }
    return false;
}

function cc_is_listing_type_archive() {
    return 0 === strpos( cc_request_path(), 'listing-type/' );
}

add_filter( 'body_class', function ( $classes ) {
    if ( cc_is_split_map_view() ) {
        $classes[] = 'cc-split-map';
    }
    if ( cc_is_cruise_ship_archive() ) {
        $classes[] = 'cc-cruise-ship-archive';
    }
    if ( cc_is_directory_archive() ) {
        $classes[] = 'cc-directory-archive';
    }
    if ( cc_is_listing_type_archive() ) {
        $classes[] = 'cc-listing-type-archive';
    }
    return $classes;
} );

add_filter( 'render_block', function ( $html, $block ) {
    if ( ! cc_is_cruise_ship_archive() ) {
        return $html;
    }
    $name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
    if ( 'listora/listing-map' === $name ) {
        return '';
    }
    return $html;
}, 10, 2 );

function cc_category_archive_layout() {
    $css = 'body.cc-split-map .site,body.cc-split-map .site-content,body.cc-split-map .site-content>.container,body.cc-split-map .site-content-grid,body.cc-split-map .content-wrapper,body.cc-split-map .entry-content{overflow:visible !important}'
        . 'body.cc-split-map .entry-content{display:grid !important;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr) !important;column-gap:24px !important;row-gap:16px !important;align-items:start !important}'
        . 'body.cc-split-map .entry-content>.listora-term-archive,body.cc-split-map .entry-content>.listora-search,body.cc-split-map .entry-content>.listora-grid-wrapper{grid-column:1 !important;min-width:0 !important}'
        . 'body.cc-split-map .entry-content>.listora-map-wrapper{grid-column:2 !important;grid-row:1 / span 12 !important;position:sticky !important;top:12px !important;align-self:start !important;height:calc(100vh - 24px) !important;margin:0 !important;z-index:2 !important}'
        . 'body.cc-split-map .entry-content>.listora-map-wrapper .listora-map{height:100% !important;min-height:0 !important}'
        . 'body.cc-cruise-ship-archive .listora-map-wrapper,body.cc-cruise-ship-archive .listora-map{display:none !important}'
        . 'body.cc-directory-archive .listora-search__bar{display:none !important}'
        . 'body.cc-listing-type-archive .listora-search__type-tabs-wrap{display:none !important}'
        . 'body.listora-term-archive--listora_listing_cat .listora-search__type-tabs-wrap,body.listora-term-archive--listora_listing_cat .listora-search__actions-row,body.listora-term-archive--listora_listing_cat .listora-search__filters-toggle,body.listora-term-archive--listora_listing_cat .listora-search__filters-panel,body.listora-term-archive--listora_listing_cat .listora-search{display:none !important}'
        . '.cc-header-search{display:flex;align-items:center;gap:8px;width:100%;max-width:560px}'
        . '.cc-header-search .bn-search-input-wrap{flex:1 1 auto;min-width:0}'
        . '.cc-header-search .cc-header-search__location{flex:0 1 190px}'
        . '@media (max-width:900px){body.cc-split-map .entry-content{display:block !important}body.cc-split-map .entry-content>.listora-map-wrapper{position:relative !important;top:auto !important;height:320px !important;grid-column:auto !important;grid-row:auto !important}body.cc-split-map .entry-content>.listora-map-wrapper .listora-map{height:320px !important}.cc-header-search{max-width:none;flex-wrap:wrap}.cc-header-search .cc-header-search__location{flex:1 1 140px}}';
    wp_register_style( 'cc-category-archive-layout', false );
    wp_enqueue_style( 'cc-category-archive-layout' );
    wp_add_inline_style( 'cc-category-archive-layout', $css );
    wp_register_script( 'cc-category-archive-layout', false, array(), null, true );
    wp_enqueue_script( 'cc-category-archive-layout' );
    wp_add_inline_script( 'cc-category-archive-layout', 'window.addEventListener("load",function(){window.dispatchEvent(new Event("resize"));});' );
}
add_action( 'wp_enqueue_scripts', 'cc_category_archive_layout', 130 );

/**
 * Cruise ship calls are their own event type (an Eventonomy category),
 * separate from community and annual events.
 */
function cc_split_cruise_event_type() {
    if ( get_option( 'cc_cruise_event_type_v1' ) ) {
        return;
    }
    if ( ! taxonomy_exists( 'evnm_event_category' ) || ! taxonomy_exists( 'evnm_event_tag' ) ) {
        return;
    }
    $cat = term_exists( 'cruise-ship', 'evnm_event_category' );
    if ( ! $cat ) {
        $cat = wp_insert_term( 'Cruise Ship', 'evnm_event_category', array( 'slug' => 'cruise-ship' ) );
    }
    $tag = term_exists( 'cruise-ship', 'evnm_event_tag' );
    if ( ! $tag ) {
        $tag = wp_insert_term( 'Cruise Ship', 'evnm_event_tag', array( 'slug' => 'cruise-ship' ) );
    }
    if ( is_wp_error( $cat ) || is_wp_error( $tag ) || empty( $cat['term_taxonomy_id'] ) || empty( $tag['term_taxonomy_id'] ) ) {
        return;
    }
    global $wpdb;
    $table = $wpdb->prefix . 'evnm_events';
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE excerpt LIKE 'port-call:%'" );
    foreach ( array( (int) $cat['term_taxonomy_id'] => 'evnm_event_category', (int) $tag['term_taxonomy_id'] => 'evnm_event_tag' ) as $tt => $tax ) {
        $wpdb->query(
            $wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order)
                 SELECT id, %d, 0 FROM {$table} WHERE excerpt LIKE 'port-call:%'",
                $tt
            )
        );
        wp_update_term_count_now( array( $tt ), $tax );
    }
    update_option(
        'cc_cruise_event_type_v1',
        array(
            'events'   => $count,
            'category' => (int) $cat['term_taxonomy_id'],
            'tag'      => (int) $tag['term_taxonomy_id'],
        ),
        false
    );
}
add_action( 'init', 'cc_split_cruise_event_type', 30 );

/**
 * Events browse: cruise ship calls stay on the port listings and off the Events page.
 */
function cc_cruise_event_ids() {
    global $wpdb;
    $tagged = $wpdb->get_col(
        "SELECT tr.object_id FROM {$wpdb->term_relationships} tr
         INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
         INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
         WHERE tt.taxonomy IN ('evnm_event_tag','evnm_event_category') AND t.slug = 'cruise-ship'"
    );
    $calls = $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}evnm_events WHERE excerpt LIKE 'port-call:%'" );
    $ids   = array_merge( $tagged ? $tagged : array(), $calls ? $calls : array() );
    return array_values( array_unique( array_map( 'intval', $ids ) ) );
}

function cc_non_cruise_events( $limit = 24, $search = '', $category = '' ) {
    global $wpdb;
    $table = $wpdb->prefix . 'evnm_events';
    $now   = gmdate( 'Y-m-d H:i:s' );
    $sql   = "SELECT id, title, slug, next_occurrence_utc, current_until_utc, all_day, city, venue, excerpt, settings FROM {$table} e
        WHERE e.status = 'published' AND e.visibility = 'public'
        AND e.excerpt NOT LIKE 'port-call:%'
        AND e.id NOT IN (
            SELECT tr.object_id FROM {$wpdb->term_relationships} tr
            INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
            INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
            WHERE tt.taxonomy IN ('evnm_event_tag','evnm_event_category') AND t.slug = 'cruise-ship'
        )
        AND ( e.current_until_utc >= %s OR ( e.current_until_utc IS NULL AND e.next_occurrence_utc IS NULL ) )";
    $params = array( $now );
    if ( '' !== $search ) {
        $sql     .= ' AND ( e.title LIKE %s OR e.excerpt LIKE %s )';
        $like     = '%' . $wpdb->esc_like( $search ) . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ( '' !== $category ) {
        $sql     .= " AND e.id IN (
            SELECT tr.object_id FROM {$wpdb->term_relationships} tr
            INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
            INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
            WHERE tt.taxonomy = 'evnm_event_category' AND t.slug = %s
        )";
        $params[] = $category;
    }
    $sql     .= ' ORDER BY ( e.next_occurrence_utc IS NULL ), e.next_occurrence_utc ASC LIMIT %d';
    $params[] = (int) $limit;
    return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
}

function cc_event_card_when( $event ) {
    if ( empty( $event->next_occurrence_utc ) ) {
        return '';
    }
    $start = strtotime( $event->next_occurrence_utc . ' UTC' );
    $end   = ! empty( $event->current_until_utc ) ? strtotime( $event->current_until_utc . ' UTC' ) : $start;
    if ( wp_date( 'Y-m-d', $start ) === wp_date( 'Y-m-d', $end ) ) {
        return wp_date( 'M j, Y', $start );
    }
    if ( wp_date( 'M Y', $start ) === wp_date( 'M Y', $end ) ) {
        return wp_date( 'M j', $start ) . '–' . wp_date( 'j, Y', $end );
    }
    return wp_date( 'M j, Y', $start ) . ' – ' . wp_date( 'M j, Y', $end );
}

function cc_event_card_place( $event ) {
    $venue = json_decode( (string) ( $event->venue ?? '' ), true );
    if ( is_array( $venue ) && ! empty( $venue['name'] ) ) {
        return $venue['name'];
    }
    return ! empty( $event->city ) ? $event->city : '';
}

function cc_event_card_image( $event ) {
    $settings = json_decode( (string) ( $event->settings ?? '' ), true );
    if ( is_array( $settings ) && ! empty( $settings['image'] ) ) {
        return $settings['image'];
    }
    return plugins_url( 'wb-listora/assets/images/placeholder.svg' );
}

function cc_event_card_badge( $event ) {
    $terms = wp_get_object_terms( (int) $event->id, 'evnm_event_category' );
    if ( ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            if ( 'cruise-ship' !== $term->slug ) {
                return $term->name;
            }
        }
    }
    return __( 'Event', 'reign-child' );
}

function cc_event_card_html( $event ) {
    $url   = home_url( '/event/' . $event->slug . '/' );
    $when  = cc_event_card_when( $event );
    $place = cc_event_card_place( $event );
    $meta  = trim( $when . ( $when && $place ? ' · ' : '' ) . $place );
    ob_start();
    ?>
    <article class="listora-card listora-card--standard listora-block cc-event-card" role="listitem">
        <div class="listora-card__media">
            <a class="listora-card__image-link" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
                <img class="listora-card__image" src="<?php echo esc_url( cc_event_card_image( $event ) ); ?>" alt="<?php echo esc_attr( $event->title ); ?>" loading="lazy" decoding="async">
            </a>
        </div>
        <div class="listora-card__body">
            <div class="listora-card__badges">
                <span class="listora-badge listora-badge--type listora-card__type"><?php echo esc_html( cc_event_card_badge( $event ) ); ?></span>
            </div>
            <h3 class="listora-card__title">
                <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $event->title ); ?></a>
            </h3>
            <?php if ( $meta ) : ?>
                <address class="listora-card__location"><?php echo esc_html( $meta ); ?></address>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

function cc_events_grid_html( $events ) {
    ob_start();
    ?>
    <div class="cc-events-browse listora-grid-wrapper listora-block">
        <h1 class="cc-events-browse__title"><?php esc_html_e( 'Events', 'reign-child' ); ?></h1>
        <?php if ( ! $events ) : ?>
            <p class="cc-events-browse__empty"><?php esc_html_e( 'No events to show.', 'reign-child' ); ?></p>
        <?php else : ?>
            <div class="listora-grid cc-events-browse__grid" role="list">
                <?php foreach ( $events as $event ) { echo cc_event_card_html( $event ); } ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function cc_events_browse_html() {
    $search = isset( $_GET['evnm_search'] ) ? sanitize_text_field( wp_unslash( $_GET['evnm_search'] ) ) : '';
    return cc_events_grid_html( cc_non_cruise_events( 48, $search ) );
}

function cc_is_regular_events_view() {
    if ( is_page( 46575 ) ) {
        return true;
    }
    if ( ! is_tax( 'evnm_event_category' ) ) {
        return false;
    }
    $term = get_queried_object();
    return $term && 'cruise-ship' !== $term->slug;
}

add_filter( 'the_content', function ( $content ) {
    if ( is_page( 46575 ) && in_the_loop() && is_main_query() ) {
        return cc_events_browse_html();
    }
    return $content;
}, 20 );

add_action( 'template_redirect', function () {
    if ( ! cc_is_regular_events_view() || is_page( 46575 ) ) {
        return;
    }
    $term = get_queried_object();
    $grid = cc_events_grid_html( cc_non_cruise_events( 48, '', $term->slug ) );
    ob_start( function ( $html ) use ( $grid ) {
        if ( ! is_string( $html ) || false === strpos( $html, 'class="no-results not-found"' ) ) {
            return $html;
        }
        $start = strpos( $html, '<section class="no-results not-found">' );
        $end   = false === $start ? false : strpos( $html, '</section>', $start );
        if ( false === $start || false === $end ) {
            return $html;
        }
        return substr( $html, 0, $start ) . $grid . substr( $html, $end + strlen( '</section>' ) );
    } );
}, 1 );

function cc_events_browse_referer() {
    $ref = wp_get_referer();
    if ( ! $ref ) {
        return false;
    }
    $path = trim( (string) wp_parse_url( $ref, PHP_URL_PATH ), '/' );
    return 'events' === $path;
}

add_filter( 'rest_post_dispatch', function ( $response, $server, $request ) {
    if ( ! cc_events_browse_referer() || ! $response instanceof WP_REST_Response ) {
        return $response;
    }
    $route = (string) $request->get_route();
    if ( 0 !== strpos( $route, '/eventonomy/v1/' ) ) {
        return $response;
    }
    $data = $response->get_data();
    if ( ! is_array( $data ) || empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
        return $response;
    }
    $cruise = array_flip( cc_cruise_event_ids() );
    $kept   = array();
    foreach ( $data['items'] as $item ) {
        $id = 0;
        if ( is_array( $item ) ) {
            $id = isset( $item['event_id'] ) ? (int) $item['event_id'] : ( isset( $item['id'] ) ? (int) $item['id'] : 0 );
        }
        if ( $id && isset( $cruise[ $id ] ) ) {
            continue;
        }
        $kept[] = $item;
    }
    $data['items'] = $kept;
    if ( isset( $data['total'] ) ) {
        $data['total'] = count( $kept );
    }
    $response->set_data( $data );
    return $response;
}, 20, 3 );

/**
 * Homepage rows, one per navigation item.
 */
function cc_render_listing_card( $post_id ) {
    $dir = defined( 'WB_LISTORA_PLUGIN_DIR' ) ? WB_LISTORA_PLUGIN_DIR : WP_PLUGIN_DIR . '/wb-listora/';
    $file = trailingslashit( $dir ) . 'blocks/listing-card/render.php';
    if ( ! is_readable( $file ) ) {
        return '';
    }
    $attributes = array(
        'listingId'    => (int) $post_id,
        'layout'       => 'standard',
        'showRating'   => true,
        'showFavorite' => true,
        'showType'     => true,
    );
    ob_start();
    include $file;
    return ob_get_clean();
}

function cc_home_listing_ids( $taxonomy, $slug ) {
    $query = new WP_Query(
        array(
            'post_type'      => 'listora_listing',
            'post_status'    => 'publish',
            'posts_per_page' => 12,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'tax_query'      => array(
                array(
                    'taxonomy' => $taxonomy,
                    'field'    => 'slug',
                    'terms'    => $slug,
                ),
            ),
        )
    );
    return $query->posts;
}

function cc_home_row_open( $title, $view_all ) {
    ?>
    <section class="cc-home-row">
        <div class="cc-home-row__head">
            <h2 class="cc-home-row__title"><?php echo esc_html( $title ); ?></h2>
            <div class="cc-home-row__tools">
                <button type="button" class="cc-home-row__btn" data-cc-scroll="prev" aria-label="<?php echo esc_attr( sprintf( 'Previous %s', $title ) ); ?>">&#8592;</button>
                <button type="button" class="cc-home-row__btn" data-cc-scroll="next" aria-label="<?php echo esc_attr( sprintf( 'Next %s', $title ) ); ?>">&#8594;</button>
                <a class="cc-home-row__all" href="<?php echo esc_url( $view_all ); ?>"><?php esc_html_e( 'View All', 'reign-child' ); ?></a>
            </div>
        </div>
        <div class="cc-home-scroller">
    <?php
}

function cc_home_row_close( $has_cards ) {
    if ( ! $has_cards ) {
        echo '<p class="cc-home-row__empty">' . esc_html__( 'Nothing here yet.', 'reign-child' ) . '</p>';
    }
    echo '</div></section>';
}

function cc_past_annual_events() {
    $found = get_posts(
        array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 8,
            's'              => 'annual',
            'orderby'        => 'date',
            'order'          => 'DESC',
        )
    );
    $events = array();
    foreach ( $found as $post ) {
        $text = $post->post_title . ' ' . $post->post_content;
        if ( false === stripos( $text, 'annual' ) ) {
            continue;
        }
        if ( preg_match( '/\bat (west indian|frederiksted|crown bay|havensight)/i', $post->post_title ) ) {
            continue;
        }
        if ( ! preg_match( '/\b(fair|festival|fundraiser|gala|parade)\b/i', $text ) ) {
            continue;
        }
        $events[] = $post;
    }
    return $events;
}

function cc_annual_event_when( $post ) {
    $text = wp_strip_all_tags( $post->post_content );
    if ( preg_match( '/\b(January|February|March|April|May|June|July|August|September|October|November|December)\s+\d{1,2}(?:\s*\p{Pd}\s*\d{1,2})?,\s*\d{4}/u', $text, $match ) ) {
        return $match[0];
    }
    return get_the_date( 'F j, Y', $post );
}

function cc_annual_next_span( $post ) {
    $label = cc_annual_event_when( $post );
    if ( ! preg_match( '/\b(January|February|March|April|May|June|July|August|September|October|November|December)\s+(\d{1,2})(?:\s*\p{Pd}\s*(\d{1,2}))?,\s*(\d{4})/u', $label, $match ) ) {
        return null;
    }
    $tz    = new DateTimeZone( 'America/St_Thomas' );
    $now   = new DateTime( 'now', $tz );
    $month = $match[1];
    $start_day = (int) $match[2];
    $end_day   = ! empty( $match[3] ) ? (int) $match[3] : $start_day;
    $year      = (int) $now->format( 'Y' );
    for ( $i = 0; $i < 3; $i++ ) {
        $start = DateTime::createFromFormat( 'F j Y H:i:s', $month . ' ' . $start_day . ' ' . $year . ' 00:00:00', $tz );
        $end   = DateTime::createFromFormat( 'F j Y H:i:s', $month . ' ' . $end_day . ' ' . $year . ' 23:59:59', $tz );
        if ( $start && $end && $start > $now ) {
            return array( $start, $end );
        }
        $year++;
    }
    return null;
}

function cc_schedule_annual_events() {
    if ( get_option( 'cc_annual_events_future_v1' ) ) {
        return;
    }
    if ( ! function_exists( 'evnm' ) || ! class_exists( '\Eventonomy\Services\EventService' ) ) {
        return;
    }
    global $wpdb;
    $term = term_exists( 'annual', 'evnm_event_category' );
    if ( ! $term ) {
        $term = wp_insert_term( 'Annual', 'evnm_event_category', array( 'slug' => 'annual' ) );
    }
    if ( is_wp_error( $term ) ) {
        return;
    }
    $term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );
    $admins  = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
    $user_id = $admins ? (int) $admins[0] : 1;
    $created = array();
    foreach ( cc_past_annual_events() as $post ) {
        $span = cc_annual_next_span( $post );
        if ( ! $span ) {
            return;
        }
        $excerpt = 'annual-event:' . (int) $post->ID;
        $existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}evnm_events WHERE excerpt = %s LIMIT 1", $excerpt ) );
        if ( $existing ) {
            $created[] = $existing;
            wp_set_object_terms( $existing, array( $term_id ), 'evnm_event_category', true );
            continue;
        }
        $title = trim( preg_replace( '/\s*\?{2,}\s*$/', '', get_the_title( $post ) ) );
        $title = preg_replace( '/\b20\d{2}\b/', $span[0]->format( 'Y' ), $title, 1 );
        $image = get_the_post_thumbnail_url( $post, 'large' );
        $venue = ( false !== stripos( $post->post_content, 'Fairgrounds' ) ) ? 'Department of Agriculture Agricultural Fairgrounds' : 'Bohlke International Aviation hangar';
        $result = evnm( \Eventonomy\Services\EventService::class )->create(
            array(
                'title'       => $title,
                'slug'        => sanitize_title( $title ),
                'content'     => wp_kses_post( '<p>' . esc_html( $title ) . ' returns ' . esc_html( $span[0]->format( 'F j' ) . ( $span[0]->format( 'Y-m-d' ) === $span[1]->format( 'Y-m-d' ) ? '' : '–' . $span[1]->format( 'j' ) ) . ', ' . $span[0]->format( 'Y' ) ) . '.</p><p><a href="' . esc_url( get_permalink( $post ) ) . '">Read the previous story</a></p>' ),
                'excerpt'     => $excerpt,
                'status'      => 'published',
                'visibility'  => 'public',
                'timezone'    => 'America/St_Thomas',
                'all_day'     => 1,
                'start_local' => $span[0]->format( 'Y-m-d H:i:s' ),
                'end_local'   => $span[1]->format( 'Y-m-d H:i:s' ),
                'city'        => 'St. Croix',
                'country'     => 'VI',
                'featured'    => 1,
                'categories'  => array( $term_id ),
                'venue'       => array( 'name' => $venue, 'address' => 'St. Croix' ),
                'settings'    => $image ? array( 'image' => $image ) : array(),
            ),
            array(
                'user_id' => $user_id,
                'source'  => 'cc-annual',
            )
        );
        if ( is_wp_error( $result ) || empty( $result['id'] ) ) {
            return;
        }
        $created[] = (int) $result['id'];
    }
    if ( count( $created ) === count( cc_past_annual_events() ) && $created ) {
        update_option( 'cc_annual_events_future_v1', $created, false );
    }
}
add_action( 'init', 'cc_schedule_annual_events', 40 );

function cc_future_annual_events() {
    global $wpdb;
    $now = gmdate( 'Y-m-d H:i:s' );
    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, title, slug, next_occurrence_utc, current_until_utc, excerpt, settings
             FROM {$wpdb->prefix}evnm_events
             WHERE status = 'published' AND visibility = 'public'
             AND excerpt LIKE %s
             AND next_occurrence_utc > %s
             ORDER BY next_occurrence_utc ASC",
            $wpdb->esc_like( 'annual-event:' ) . '%',
            $now
        )
    );
}

function cc_future_event_when( $event ) {
    if ( empty( $event->next_occurrence_utc ) ) {
        return '';
    }
    $start_ts = strtotime( $event->next_occurrence_utc . ' UTC' );
    $end_ts   = ! empty( $event->current_until_utc ) ? strtotime( $event->current_until_utc . ' UTC' ) : $start_ts;
    $start    = wp_date( 'F j, Y', $start_ts );
    if ( wp_date( 'Y-m-d', $start_ts ) === wp_date( 'Y-m-d', $end_ts ) ) {
        return $start;
    }
    if ( wp_date( 'F Y', $start_ts ) === wp_date( 'F Y', $end_ts ) ) {
        return wp_date( 'F j', $start_ts ) . '–' . wp_date( 'j, Y', $end_ts );
    }
    return $start . ' – ' . wp_date( 'F j, Y', $end_ts );
}

function cc_annual_event_banner() {
    $events = cc_future_annual_events();
    if ( ! $events ) {
        return '';
    }
    ob_start();
    ?>
    <section class="cc-annual-banner" aria-label="<?php esc_attr_e( 'Upcoming annual events', 'reign-child' ); ?>">
        <?php foreach ( $events as $index => $event ) : ?>
            <?php
            $settings = json_decode( (string) $event->settings, true );
            $image    = ( is_array( $settings ) && ! empty( $settings['image'] ) ) ? $settings['image'] : '';
            $when     = cc_future_event_when( $event );
            $url      = home_url( '/event/' . $event->slug . '/' );
            ?>
            <article class="cc-annual-banner__slide<?php echo 0 === $index ? ' is-active' : ''; ?>">
                <a href="<?php echo esc_url( $url ); ?>">
                    <?php if ( $image ) : ?>
                        <img src="<?php echo esc_url( $image ); ?>" alt="">
                    <?php endif; ?>
                    <span class="cc-annual-banner__shade" aria-hidden="true"></span>
                    <span class="cc-annual-banner__copy">
                        <span class="cc-annual-banner__kicker"><?php esc_html_e( 'Annual event', 'reign-child' ); ?></span>
                        <span class="cc-annual-banner__title"><?php echo esc_html( $event->title ); ?></span>
                        <?php if ( $when ) : ?><span class="cc-annual-banner__when"><?php echo esc_html( $when ); ?></span><?php endif; ?>
                    </span>
                </a>
            </article>
        <?php endforeach; ?>
        <?php if ( count( $events ) > 1 ) : ?>
            <div class="cc-annual-banner__nav">
                <button type="button" data-cc-banner="prev" aria-label="<?php esc_attr_e( 'Previous annual event', 'reign-child' ); ?>">&#8592;</button>
                <button type="button" data-cc-banner="next" aria-label="<?php esc_attr_e( 'Next annual event', 'reign-child' ); ?>">&#8594;</button>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}

function cc_home_rows_shortcode() {
    $rows = array(
        array( 'Attractions', home_url( '/listing-category/attractions/' ), 'listora_listing_cat', 'attractions' ),
        array( 'Beaches', home_url( '/listing-category/beaches/' ), 'listora_listing_cat', 'beaches' ),
        array( 'Cruise Ships', home_url( '/listing-feature/cruise-ship/' ), 'listora_listing_feature', 'cruise-ship' ),
        array( 'Dining', home_url( '/listing-category/dining/' ), 'listora_listing_cat', 'dining' ),
        array( 'Entertainment', home_url( '/listing-category/entertainment/' ), 'listora_listing_cat', 'entertainment' ),
        array( 'Events', home_url( '/events/' ), 'events', '' ),
        array( 'Excursions', home_url( '/listing-category/excursions/' ), 'listora_listing_cat', 'excursions' ),
        array( 'Lodging', home_url( '/listing-category/lodging/' ), 'listora_listing_cat', 'lodging' ),
        array( 'Services', home_url( '/listing-category/services/' ), 'listora_listing_cat', 'services' ),
        array( 'Shopping', home_url( '/listing-category/shopping/' ), 'listora_listing_cat', 'shopping' ),
        array( 'Social', home_url( '/activity/' ), 'social', '' ),
    );
    ob_start();
    echo cc_annual_event_banner();
    echo '<div class="cc-home-rows">';
    foreach ( $rows as $row ) {
        cc_home_row_open( $row[0], $row[1] );
        $has = false;
        if ( 'events' === $row[2] ) {
            foreach ( cc_non_cruise_events( 12 ) as $event ) {
                $has = true;
                echo '<div class="cc-home-card">' . cc_event_card_html( $event ) . '</div>';
            }
        } elseif ( 'social' === $row[2] ) {
            $users = get_users(
                array(
                    'number'  => 12,
                    'orderby' => 'registered',
                    'order'   => 'DESC',
                )
            );
            foreach ( $users as $user ) {
                $has  = true;
                $link = function_exists( 'bp_core_get_user_domain' ) ? bp_core_get_user_domain( $user->ID ) : home_url( '/activity/' );
                echo '<div class="cc-home-card cc-social-card"><a href="' . esc_url( $link ) . '">';
                echo get_avatar( $user->ID, 96 );
                echo '<span class="cc-social-card__name">' . esc_html( $user->display_name ) . '</span>';
                echo '</a></div>';
            }
        } else {
            foreach ( cc_home_listing_ids( $row[2], $row[3] ) as $listing_id ) {
                $card = cc_render_listing_card( $listing_id );
                if ( '' === trim( $card ) ) {
                    continue;
                }
                $has = true;
                echo '<div class="cc-home-card">' . $card . '</div>';
            }
        }
        cc_home_row_close( $has );
    }
    echo '</div>';
    return ob_get_clean();
}
add_shortcode( 'cc_home_rows', 'cc_home_rows_shortcode' );

function cc_home_rows_assets() {
    $events_view = function_exists( 'cc_is_regular_events_view' ) && cc_is_regular_events_view();
    if ( ! is_front_page() && ! $events_view ) {
        return;
    }
    if ( $events_view ) {
        $styles = array(
            'listora-variables'          => 'wb-listora/assets/css/listora-variables.layer.css',
            'listora-base'               => 'wb-listora/assets/css/listora-base.layer.css',
            'listora-components'         => 'wb-listora/assets/css/listora-components.layer.css',
            'listora-listing-card-style' => 'wb-listora/blocks/listing-card/style.layer.css',
            'listora-listing-grid-style' => 'wb-listora/blocks/listing-grid/style.layer.css',
        );
        foreach ( $styles as $handle => $path ) {
            if ( ! wp_style_is( $handle, 'registered' ) ) {
                wp_register_style( $handle, plugins_url( $path ), array(), '2.1.4' );
            }
            wp_enqueue_style( $handle );
        }
    }
    $css = 'body.home .entry-media,body.home .rg-post-thumbnail,body.home .entry-header{display:none !important}'
        . 'body.home .site,body.home .site-content,body.home .site-content>.container,body.home .site-content-grid,body.home .content-wrapper,body.home .entry-content{overflow:visible !important}'
        . '.cc-annual-banner{position:relative;width:100%;margin:0 0 28px}'
        . '.cc-annual-banner__slide{display:none}'
        . '.cc-annual-banner__slide.is-active{display:block}'
        . '.cc-annual-banner__slide a{position:relative;display:block;color:#fff;text-decoration:none;min-height:280px;background:#16324f}'
        . '.cc-annual-banner__slide img{display:block;width:100%;height:460px;object-fit:cover}'
        . '.cc-annual-banner__shade{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.78) 0%,rgba(0,0,0,.15) 58%)}'
        . '.cc-annual-banner__copy{position:absolute;left:40px;right:140px;bottom:36px;display:flex;flex-direction:column;gap:8px;max-width:820px}'
        . '.cc-annual-banner__kicker{font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}'
        . '.cc-annual-banner__title{font-size:40px;line-height:1.15;font-weight:700}'
        . '.cc-annual-banner__when{font-size:18px}'
        . '.cc-annual-banner__nav{position:absolute;right:40px;bottom:36px;display:flex;gap:8px}'
        . '.cc-annual-banner__nav button{width:40px;height:40px;border:0;border-radius:999px;background:#fff;cursor:pointer;font-size:18px}'
        . '@media (max-width:700px){.cc-annual-banner__slide img{height:320px}.cc-annual-banner__copy{left:16px;right:16px;bottom:64px}.cc-annual-banner__title{font-size:26px}.cc-annual-banner__nav{right:16px;bottom:16px}}'
        . '.cc-home-rows{padding:8px 0 32px}'
        . '.cc-home-row{margin:0 0 36px;padding:0;box-sizing:border-box}'
        . '.cc-home-row__head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 12px;padding-left:40px;padding-right:40px;box-sizing:border-box}'
        . '.cc-home-row__title{margin:0;font-size:28px;line-height:1.2}'
        . '.cc-home-row__tools{display:flex;align-items:center;gap:8px;flex:0 0 auto}'
        . '.cc-home-row__btn{width:40px;height:40px;border:1px solid #d5d5d5;border-radius:999px;background:#fff;cursor:pointer;font-size:18px;line-height:1}'
        . '.cc-home-row__all{margin-left:6px;font-weight:600;text-decoration:none}'
        . '.cc-home-scroller{display:flex;gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;width:100%;margin:0;padding:4px 0 16px 40px;scroll-padding-left:40px;box-sizing:border-box;-webkit-overflow-scrolling:touch}'
        . '.cc-home-card{flex:0 0 280px;scroll-snap-align:start;min-width:0}'
        . '@media (max-width:700px){.cc-home-row__head{padding-left:16px;padding-right:16px}.cc-home-scroller{padding-left:16px;scroll-padding-left:16px}.cc-home-row__title{font-size:22px}.cc-home-card{flex-basis:240px}}'
        . '.cc-home-card .listora-card{height:100%}'
        . '.cc-home-row__empty{margin:0;padding:12px 0;color:#555}'
        . '.cc-social-card a{display:flex;flex-direction:column;align-items:center;gap:10px;padding:18px 12px;border:1px solid #e6e6e6;border-radius:12px;text-decoration:none;color:inherit;background:#fff;min-height:180px}'
        . '.cc-social-card img{border-radius:999px}'
        . 'body.page-id-46575 #content>.container,body.tax-evnm_event_category:not(.term-cruise-ship) #content>.container{max-width:none;width:100%;padding-left:40px;padding-right:40px;box-sizing:border-box}'
        . 'body.page-id-46575 .cc-events-browse,body.tax-evnm_event_category:not(.term-cruise-ship) .cc-events-browse{margin:8px 0 32px}'
        . '.cc-events-browse__empty{margin:0;color:#555}'
        . '.cc-events-browse__title{margin:8px 0 16px;color:#153045;font-size:28px;line-height:1.2}'
        . '.cc-event-card .listora-card__title,.cc-event-card .listora-card__title a{white-space:normal;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}'
        . '@media (max-width:700px){.cc-events-browse__title{font-size:22px}}'
        . '@media (max-width:700px){body.page-id-46575 #content>.container,body.tax-evnm_event_category:not(.term-cruise-ship) #content>.container{padding-left:16px;padding-right:16px}}';
    wp_register_style( 'cc-home-rows', false );
    wp_enqueue_style( 'cc-home-rows' );
    wp_add_inline_style( 'cc-home-rows', $css );
    if ( is_front_page() ) {
        wp_register_script( 'cc-home-rows', false, array(), null, true );
        wp_enqueue_script( 'cc-home-rows' );
        wp_add_inline_script( 'cc-home-rows', 'document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-scroll]");if(!btn)return;var row=btn.closest(".cc-home-row");var scroller=row&&row.querySelector(".cc-home-scroller");if(!scroller)return;var dir=btn.getAttribute("data-cc-scroll")==="next"?1:-1;scroller.scrollBy({left:dir*Math.max(280,scroller.clientWidth*0.8),behavior:"smooth"});});document.addEventListener("click",function(e){var btn=e.target.closest("[data-cc-banner]");if(!btn)return;var banner=btn.closest(".cc-annual-banner");var slides=[].slice.call(banner.querySelectorAll(".cc-annual-banner__slide"));var current=slides.findIndex(function(s){return s.classList.contains("is-active");});if(current<0)current=0;var dir=btn.getAttribute("data-cc-banner")==="next"?1:-1;var next=(current+dir+slides.length)%slides.length;slides[current].classList.remove("is-active");slides[next].classList.add("is-active");});' );
    }
}
add_action( 'wp_enqueue_scripts', 'cc_home_rows_assets', 140 );

/**
 * Header search takes the archive keyword and location fields.
 * The archive template no longer shows that bar. Listing type archives
 * also drop the listing-type tags. Filters, map, and listings stay.
 */
function cc_upgrade_header_search( $html ) {
    if ( ! is_string( $html ) || false === strpos( $html, 'bn-search-form' ) ) {
        return $html;
    }
    $keyword  = isset( $_GET['listora_keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['listora_keyword'] ) ) : '';
    $location = isset( $_GET['listora_location'] ) ? sanitize_text_field( wp_unslash( $_GET['listora_location'] ) ) : '';
    $form     = '<form class="bn-search-form cc-header-search" role="search" action="' . esc_url( home_url( '/listings/' ) ) . '" method="get">'
        . '<label class="screen-reader-text" for="cc-header-keyword">' . esc_html__( 'Search listings', 'reign-child' ) . '</label>'
        . '<div class="bn-search-input-wrap">'
        . '<input type="search" id="cc-header-keyword" name="listora_keyword" class="bn-input bn-search-input" placeholder="' . esc_attr__( 'Search listings…', 'reign-child' ) . '" value="' . esc_attr( $keyword ) . '" autocomplete="off">'
        . '</div>'
        . '<label class="screen-reader-text" for="cc-header-location">' . esc_html__( 'Location', 'reign-child' ) . '</label>'
        . '<div class="bn-search-input-wrap cc-header-search__location">'
        . '<input type="search" id="cc-header-location" name="listora_location" class="bn-input bn-search-input" placeholder="' . esc_attr__( 'Location…', 'reign-child' ) . '" value="' . esc_attr( $location ) . '" autocomplete="off">'
        . '</div>'
        . '</form>';
    $replaced = preg_replace( '/<form\s+class="bn-search-form"[\s\S]*?<\/form>/', $form, $html, 1 );
    return is_string( $replaced ) ? $replaced : $html;
}

add_action( 'template_redirect', function () {
    if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return;
    }
    ob_start( 'cc_upgrade_header_search' );
}, 0 );
