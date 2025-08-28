<?php

if (!defined('ABSPATH')) {
    exit;
}

class Room3View_Frontend {
    
    public static function init() {
        add_action('wp_head', array(__CLASS__, 'add_meta_tags'));
        add_filter('body_class', array(__CLASS__, 'add_body_class'));
        add_action('wp_footer', array(__CLASS__, 'add_viewer_templates'));
    }
    
    public static function add_meta_tags() {
        if (is_singular('room3view_property')) {
            global $post;
            $property = Room3View_Database::get_property($post->ID);
            
            if ($property) {
                echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">' . "\n";
                echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
                echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
                
                if ($property['featured_image_id']) {
                    $image_url = wp_get_attachment_image_url($property['featured_image_id'], 'large');
                    echo '<meta property="og:image" content="' . esc_url($image_url) . '">' . "\n";
                }
                
                echo '<meta property="og:title" content="' . esc_attr($property['title']) . ' - 3D Virtual Tour">' . "\n";
                
                if ($property['description']) {
                    echo '<meta property="og:description" content="' . esc_attr($property['description']) . '">' . "\n";
                }
            }
        }
    }
    
    public static function add_body_class($classes) {
        if (is_singular('room3view_property')) {
            $classes[] = 'room3view-property-page';
        }
        
        if (isset($_GET['room3view_preview'])) {
            $classes[] = 'room3view-preview-mode';
        }
        
        return $classes;
    }
    
    public static function add_viewer_templates() {
        if (is_singular('room3view_property') || has_shortcode(get_post_field('post_content', get_the_ID()), 'room3view')) {
            ?>
            <script type="text/template" id="room3view-waypoint-template">
                <div class="room3view-waypoint" data-waypoint-id="{{id}}" data-to-room="{{toRoomId}}" style="transform: translate(-50%, -50%);">
                    <div class="waypoint-marker {{animation}}">
                        <svg width="40" height="40" viewBox="0 0 40 40">
                            <circle cx="20" cy="20" r="18" fill="{{color}}" fill-opacity="0.8"/>
                            <circle cx="20" cy="20" r="15" fill="none" stroke="#ffffff" stroke-width="2"/>
                            <path d="M 15,20 L 25,20 M 20,15 L 20,25" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    {{#if label}}
                    <div class="waypoint-label">{{label}}</div>
                    {{/if}}
                    {{#if tooltip}}
                    <div class="waypoint-tooltip">{{tooltip}}</div>
                    {{/if}}
                </div>
            </script>
            
            <script type="text/template" id="room3view-hotspot-template">
                <div class="room3view-hotspot hotspot-{{type}}" data-hotspot-id="{{id}}" style="transform: translate(-50%, -50%);">
                    <div class="hotspot-marker">
                        {{#if icon}}
                        <span class="dashicons dashicons-{{icon}}"></span>
                        {{else}}
                        <span class="hotspot-dot" style="background-color: {{color}};"></span>
                        {{/if}}
                    </div>
                    <div class="hotspot-popup">
                        {{#if title}}
                        <h4>{{title}}</h4>
                        {{/if}}
                        {{#if content}}
                        <div class="hotspot-content">{{{content}}}</div>
                        {{/if}}
                        {{#if media}}
                        <div class="hotspot-media">
                            {{#if isImage}}
                            <img src="{{media.url}}" alt="{{title}}" />
                            {{else if isVideo}}
                            <video controls>
                                <source src="{{media.url}}" type="{{media.type}}">
                            </video>
                            {{/if}}
                        </div>
                        {{/if}}
                    </div>
                </div>
            </script>
            
            <script type="text/template" id="room3view-loading-template">
                <div class="room3view-loading-overlay">
                    <div class="loading-content">
                        <div class="loading-spinner">
                            <div class="spinner-ring"></div>
                            <div class="spinner-ring"></div>
                            <div class="spinner-ring"></div>
                        </div>
                        <div class="loading-text">{{text}}</div>
                        <div class="loading-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: {{progress}}%;"></div>
                            </div>
                            <div class="progress-text">{{progress}}%</div>
                        </div>
                    </div>
                </div>
            </script>
            
            <script type="text/template" id="room3view-controls-template">
                <div class="room3view-controls-wrapper">
                    <div class="controls-top">
                        <div class="room-breadcrumb">
                            <span class="property-name">{{propertyName}}</span>
                            <span class="separator">/</span>
                            <span class="room-name">{{roomName}}</span>
                        </div>
                    </div>
                    
                    <div class="controls-bottom">
                        <div class="controls-left">
                            {{#if enableZoom}}
                            <button class="control-btn zoom-in" title="Zoom In">
                                <svg width="24" height="24" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5 11h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/>
                                </svg>
                            </button>
                            <button class="control-btn zoom-out" title="Zoom Out">
                                <svg width="24" height="24" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5 11H7v-2h10v2z"/>
                                </svg>
                            </button>
                            {{/if}}
                            
                            {{#if enableGyroscope}}
                            <button class="control-btn gyroscope-toggle" title="Toggle Gyroscope">
                                <svg width="24" height="24" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm0-14c-3.31 0-6 2.69-6 6s2.69 6 6 6 6-2.69 6-6-2.69-6-6-6zm0 10c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4z"/>
                                </svg>
                            </button>
                            {{/if}}
                        </div>
                        
                        <div class="controls-center">
                            <div class="room-selector">
                                <select class="room-dropdown">
                                    {{#each rooms}}
                                    <option value="{{id}}" {{#if isCurrent}}selected{{/if}}>{{name}}</option>
                                    {{/each}}
                                </select>
                            </div>
                        </div>
                        
                        <div class="controls-right">
                            {{#if showFloorPlan}}
                            <button class="control-btn floor-plan-toggle" title="Toggle Floor Plan">
                                <svg width="24" height="24" viewBox="0 0 24 24">
                                    <path d="M10 2v20h4V2h-4zm-8 8v12h6V10H2zm14 0v12h6V10h-6z"/>
                                </svg>
                            </button>
                            {{/if}}
                            
                            {{#if enableVR}}
                            <button class="control-btn vr-toggle" title="Enter VR Mode">
                                <svg width="24" height="24" viewBox="0 0 24 24">
                                    <path d="M20.5 6c-2.61.7-5.67 1-8.5 1s-5.89-.3-8.5-1L3 8c1.86.5 4 .83 6 1v13h2v-6h2v6h2V9c2-.17 4.14-.5 6-1l-.5-2z"/>
                                </svg>
                            </button>
                            {{/if}}
                            
                            {{#if enableFullscreen}}
                            <button class="control-btn fullscreen-toggle" title="Toggle Fullscreen">
                                <svg width="24" height="24" viewBox="0 0 24 24" class="fullscreen-enter">
                                    <path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/>
                                </svg>
                                <svg width="24" height="24" viewBox="0 0 24 24" class="fullscreen-exit" style="display:none;">
                                    <path d="M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z"/>
                                </svg>
                            </button>
                            {{/if}}
                        </div>
                    </div>
                </div>
            </script>
            
            <script type="text/template" id="room3view-floorplan-template">
                <div class="room3view-floorplan-overlay">
                    <div class="floorplan-container">
                        <div class="floorplan-header">
                            <h3>Floor Plan</h3>
                            <button class="close-floorplan">&times;</button>
                        </div>
                        <div class="floorplan-content">
                            <div class="floorplan-image-wrapper">
                                <img src="{{imageUrl}}" alt="Floor Plan" />
                                <div class="room-markers">
                                    {{#each rooms}}
                                    <div class="room-marker {{#if isActive}}active{{/if}}" 
                                         data-room-id="{{id}}" 
                                         style="left: {{x}}%; top: {{y}}%;"
                                         title="{{name}}">
                                        <span class="marker-dot"></span>
                                        <span class="marker-label">{{name}}</span>
                                    </div>
                                    {{/each}}
                                </div>
                            </div>
                            {{#if hasMultipleFloors}}
                            <div class="floor-selector">
                                {{#each floors}}
                                <button class="floor-btn {{#if isActive}}active{{/if}}" data-floor="{{level}}">
                                    {{name}}
                                </button>
                                {{/each}}
                            </div>
                            {{/if}}
                        </div>
                    </div>
                </div>
            </script>
            
            <script type="text/template" id="room3view-info-template">
                <div class="room3view-info-panel">
                    <div class="info-header">
                        <h3>{{title}}</h3>
                        <button class="close-info">&times;</button>
                    </div>
                    <div class="info-content">
                        {{#if description}}
                        <div class="info-section">
                            <h4>Description</h4>
                            <p>{{description}}</p>
                        </div>
                        {{/if}}
                        
                        {{#if details}}
                        <div class="info-section">
                            <h4>Details</h4>
                            <ul class="info-details">
                                {{#each details}}
                                <li><strong>{{label}}:</strong> {{value}}</li>
                                {{/each}}
                            </ul>
                        </div>
                        {{/if}}
                        
                        {{#if features}}
                        <div class="info-section">
                            <h4>Features</h4>
                            <ul class="info-features">
                                {{#each features}}
                                <li>{{this}}</li>
                                {{/each}}
                            </ul>
                        </div>
                        {{/if}}
                    </div>
                </div>
            </script>
            <?php
        }
    }
}