<?php

if (!defined('ABSPATH')) {
    exit;
}

class Room3View_Post_Types {
    
    public static function init() {
        add_action('init', array(__CLASS__, 'register'));
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
        add_action('save_post_room3view_property', array(__CLASS__, 'save_property_meta'), 10, 3);
        add_action('before_delete_post', array(__CLASS__, 'before_delete_property'));
        add_filter('single_template', array(__CLASS__, 'property_template'));
        add_shortcode('room3view', array(__CLASS__, 'room3view_shortcode'));
    }
    
    public static function register() {
        $labels = array(
            'name'                  => _x('Properties', 'Post type general name', 'room3view'),
            'singular_name'         => _x('Property', 'Post type singular name', 'room3view'),
            'menu_name'             => _x('Room3View', 'Admin Menu text', 'room3view'),
            'name_admin_bar'        => _x('Property', 'Add New on Toolbar', 'room3view'),
            'add_new'               => __('Add New', 'room3view'),
            'add_new_item'          => __('Add New Property', 'room3view'),
            'new_item'              => __('New Property', 'room3view'),
            'edit_item'             => __('Edit Property', 'room3view'),
            'view_item'             => __('View Property', 'room3view'),
            'all_items'             => __('All Properties', 'room3view'),
            'search_items'          => __('Search Properties', 'room3view'),
            'parent_item_colon'     => __('Parent Properties:', 'room3view'),
            'not_found'             => __('No properties found.', 'room3view'),
            'not_found_in_trash'    => __('No properties found in Trash.', 'room3view'),
            'featured_image'        => _x('Property Featured Image', 'Overrides the "Featured Image" phrase', 'room3view'),
            'set_featured_image'    => _x('Set featured image', 'Overrides the "Set featured image" phrase', 'room3view'),
            'remove_featured_image' => _x('Remove featured image', 'Overrides the "Remove featured image" phrase', 'room3view'),
            'use_featured_image'    => _x('Use as featured image', 'Overrides the "Use as featured image" phrase', 'room3view'),
            'archives'              => _x('Property archives', 'The post type archive label', 'room3view'),
            'insert_into_item'      => _x('Insert into property', 'Overrides the "Insert into post" phrase', 'room3view'),
            'uploaded_to_this_item' => _x('Uploaded to this property', 'Overrides the "Uploaded to this post" phrase', 'room3view'),
            'filter_items_list'     => _x('Filter properties list', 'Screen reader text', 'room3view'),
            'items_list_navigation' => _x('Properties list navigation', 'Screen reader text', 'room3view'),
            'items_list'            => _x('Properties list', 'Screen reader text', 'room3view'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'property'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 20,
            'menu_icon'          => 'dashicons-building',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'),
            'show_in_rest'       => true,
            'rest_base'          => 'room3view-properties',
        );
        
        register_post_type('room3view_property', $args);
        
        $tax_labels = array(
            'name'              => _x('Property Categories', 'taxonomy general name', 'room3view'),
            'singular_name'     => _x('Property Category', 'taxonomy singular name', 'room3view'),
            'search_items'      => __('Search Categories', 'room3view'),
            'all_items'         => __('All Categories', 'room3view'),
            'parent_item'       => __('Parent Category', 'room3view'),
            'parent_item_colon' => __('Parent Category:', 'room3view'),
            'edit_item'         => __('Edit Category', 'room3view'),
            'update_item'       => __('Update Category', 'room3view'),
            'add_new_item'      => __('Add New Category', 'room3view'),
            'new_item_name'     => __('New Category Name', 'room3view'),
            'menu_name'         => __('Categories', 'room3view'),
        );
        
        $tax_args = array(
            'hierarchical'      => true,
            'labels'            => $tax_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'property-category'),
            'show_in_rest'      => true,
        );
        
        register_taxonomy('room3view_category', array('room3view_property'), $tax_args);
    }
    
    public static function add_meta_boxes() {
        add_meta_box(
            'room3view_rooms',
            __('3D Rooms Manager', 'room3view'),
            array(__CLASS__, 'render_rooms_meta_box'),
            'room3view_property',
            'normal',
            'high'
        );
        
        add_meta_box(
            'room3view_settings',
            __('3D Viewer Settings', 'room3view'),
            array(__CLASS__, 'render_settings_meta_box'),
            'room3view_property',
            'side',
            'default'
        );
        
        add_meta_box(
            'room3view_shortcode',
            __('Shortcode', 'room3view'),
            array(__CLASS__, 'render_shortcode_meta_box'),
            'room3view_property',
            'side',
            'default'
        );
    }
    
    public static function render_rooms_meta_box($post) {
        wp_nonce_field('room3view_save_meta', 'room3view_meta_nonce');
        
        $property = Room3View_Database::get_property($post->ID);
        $rooms = array();
        
        if ($property) {
            $rooms = Room3View_Database::get_property_rooms($property['id']);
        }
        ?>
        <div id="room3view-rooms-container">
            <div class="room3view-toolbar">
                <button type="button" class="button button-primary" id="add-new-room">
                    <span class="dashicons dashicons-plus-alt"></span> <?php _e('Add New Room', 'room3view'); ?>
                </button>
                <button type="button" class="button" id="manage-floor-plans">
                    <span class="dashicons dashicons-layout"></span> <?php _e('Manage Floor Plans', 'room3view'); ?>
                </button>
                <button type="button" class="button" id="preview-3d-view">
                    <span class="dashicons dashicons-visibility"></span> <?php _e('Preview 3D View', 'room3view'); ?>
                </button>
            </div>
            
            <div id="rooms-list" class="room3view-rooms-list">
                <?php if (empty($rooms)) : ?>
                    <p class="no-rooms-message"><?php _e('No rooms added yet. Click "Add New Room" to get started.', 'room3view'); ?></p>
                <?php else : ?>
                    <?php foreach ($rooms as $index => $room) : ?>
                        <div class="room-item" data-room-id="<?php echo esc_attr($room['id']); ?>">
                            <div class="room-header">
                                <span class="room-handle dashicons dashicons-move"></span>
                                <h3 class="room-title"><?php echo esc_html($room['name']); ?></h3>
                                <div class="room-actions">
                                    <button type="button" class="button-link edit-room" data-room-id="<?php echo esc_attr($room['id']); ?>">
                                        <span class="dashicons dashicons-edit"></span>
                                    </button>
                                    <button type="button" class="button-link delete-room" data-room-id="<?php echo esc_attr($room['id']); ?>">
                                        <span class="dashicons dashicons-trash"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="room-content" style="display: none;">
                                <div class="room-field">
                                    <label><?php _e('Room Name', 'room3view'); ?></label>
                                    <input type="text" name="rooms[<?php echo $index; ?>][name]" value="<?php echo esc_attr($room['name']); ?>" class="regular-text" />
                                </div>
                                
                                <div class="room-field">
                                    <label><?php _e('Room Type', 'room3view'); ?></label>
                                    <select name="rooms[<?php echo $index; ?>][room_type]">
                                        <option value="living" <?php selected($room['room_type'], 'living'); ?>><?php _e('Living Room', 'room3view'); ?></option>
                                        <option value="bedroom" <?php selected($room['room_type'], 'bedroom'); ?>><?php _e('Bedroom', 'room3view'); ?></option>
                                        <option value="kitchen" <?php selected($room['room_type'], 'kitchen'); ?>><?php _e('Kitchen', 'room3view'); ?></option>
                                        <option value="bathroom" <?php selected($room['room_type'], 'bathroom'); ?>><?php _e('Bathroom', 'room3view'); ?></option>
                                        <option value="dining" <?php selected($room['room_type'], 'dining'); ?>><?php _e('Dining Room', 'room3view'); ?></option>
                                        <option value="office" <?php selected($room['room_type'], 'office'); ?>><?php _e('Office', 'room3view'); ?></option>
                                        <option value="hallway" <?php selected($room['room_type'], 'hallway'); ?>><?php _e('Hallway', 'room3view'); ?></option>
                                        <option value="exterior" <?php selected($room['room_type'], 'exterior'); ?>><?php _e('Exterior', 'room3view'); ?></option>
                                        <option value="other" <?php selected($room['room_type'], 'other'); ?>><?php _e('Other', 'room3view'); ?></option>
                                    </select>
                                </div>
                                
                                <div class="room-field">
                                    <label><?php _e('360° Panorama Image', 'room3view'); ?></label>
                                    <div class="media-uploader">
                                        <input type="hidden" name="rooms[<?php echo $index; ?>][panorama_image_id]" value="<?php echo esc_attr($room['panorama_image_id']); ?>" class="panorama-image-id" />
                                        <button type="button" class="button upload-panorama"><?php _e('Select Panorama', 'room3view'); ?></button>
                                        <button type="button" class="button remove-panorama" <?php echo empty($room['panorama_image_id']) ? 'style="display:none;"' : ''; ?>><?php _e('Remove', 'room3view'); ?></button>
                                        <div class="panorama-preview">
                                            <?php if (!empty($room['panorama_image_id'])) : ?>
                                                <?php echo wp_get_attachment_image($room['panorama_image_id'], 'thumbnail'); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="room-field">
                                    <label><?php _e('Description', 'room3view'); ?></label>
                                    <textarea name="rooms[<?php echo $index; ?>][description]" rows="3" class="large-text"><?php echo esc_textarea($room['description']); ?></textarea>
                                </div>
                                
                                <div class="room-field">
                                    <label>
                                        <input type="checkbox" name="rooms[<?php echo $index; ?>][is_starting_room]" value="1" <?php checked($room['is_starting_room'], 1); ?> class="starting-room-checkbox" />
                                        <?php _e('Set as starting room', 'room3view'); ?>
                                    </label>
                                </div>
                                
                                <div class="room-waypoints">
                                    <h4><?php _e('Waypoints to Other Rooms', 'room3view'); ?></h4>
                                    <button type="button" class="button add-waypoint" data-room-id="<?php echo esc_attr($room['id']); ?>"><?php _e('Add Waypoint', 'room3view'); ?></button>
                                    <div class="waypoints-list">
                                        <?php
                                        $waypoints = Room3View_Database::get_room_waypoints($room['id']);
                                        foreach ($waypoints as $waypoint) :
                                        ?>
                                            <div class="waypoint-item">
                                                <select name="rooms[<?php echo $index; ?>][waypoints][<?php echo $waypoint['id']; ?>][to_room_id]">
                                                    <?php foreach ($rooms as $target_room) : ?>
                                                        <?php if ($target_room['id'] != $room['id']) : ?>
                                                            <option value="<?php echo $target_room['id']; ?>" <?php selected($waypoint['to_room_id'], $target_room['id']); ?>>
                                                                <?php echo esc_html($target_room['name']); ?>
                                                            </option>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="text" name="rooms[<?php echo $index; ?>][waypoints][<?php echo $waypoint['id']; ?>][label]" value="<?php echo esc_attr($waypoint['label']); ?>" placeholder="<?php _e('Label', 'room3view'); ?>" />
                                                <button type="button" class="button-link remove-waypoint"><span class="dashicons dashicons-trash"></span></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <input type="hidden" name="rooms[<?php echo $index; ?>][id]" value="<?php echo esc_attr($room['id']); ?>" />
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <input type="hidden" name="property_id" value="<?php echo $property ? esc_attr($property['id']) : ''; ?>" />
        </div>
        <?php
    }
    
    public static function render_settings_meta_box($post) {
        $property = Room3View_Database::get_property($post->ID);
        $settings = $property && isset($property['settings']) ? $property['settings'] : array();
        
        $defaults = array(
            'enable_zoom' => 'yes',
            'enable_fullscreen' => 'yes',
            'enable_vr' => 'no',
            'enable_gyroscope' => 'no',
            'auto_rotate' => 'no',
            'auto_rotate_speed' => '2',
            'initial_fov' => '75',
            'min_fov' => '30',
            'max_fov' => '90',
            'default_transition' => 'fade',
            'transition_duration' => '1000',
            'show_loading' => 'yes',
            'show_navigation' => 'yes',
            'show_floor_plan' => 'yes',
            'theme_color' => '#007cba',
        );
        
        $settings = wp_parse_args($settings, $defaults);
        ?>
        <div class="room3view-settings">
            <p>
                <label>
                    <input type="checkbox" name="settings[enable_zoom]" value="yes" <?php checked($settings['enable_zoom'], 'yes'); ?> />
                    <?php _e('Enable Zoom Controls', 'room3view'); ?>
                </label>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="settings[enable_fullscreen]" value="yes" <?php checked($settings['enable_fullscreen'], 'yes'); ?> />
                    <?php _e('Enable Fullscreen', 'room3view'); ?>
                </label>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="settings[enable_vr]" value="yes" <?php checked($settings['enable_vr'], 'yes'); ?> />
                    <?php _e('Enable VR Mode', 'room3view'); ?>
                </label>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="settings[enable_gyroscope]" value="yes" <?php checked($settings['enable_gyroscope'], 'yes'); ?> />
                    <?php _e('Enable Gyroscope (Mobile)', 'room3view'); ?>
                </label>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="settings[auto_rotate]" value="yes" <?php checked($settings['auto_rotate'], 'yes'); ?> />
                    <?php _e('Auto Rotate', 'room3view'); ?>
                </label>
            </p>
            
            <p>
                <label><?php _e('Auto Rotate Speed', 'room3view'); ?></label>
                <input type="number" name="settings[auto_rotate_speed]" value="<?php echo esc_attr($settings['auto_rotate_speed']); ?>" min="0.5" max="10" step="0.5" class="small-text" />
            </p>
            
            <p>
                <label><?php _e('Initial Field of View', 'room3view'); ?></label>
                <input type="number" name="settings[initial_fov]" value="<?php echo esc_attr($settings['initial_fov']); ?>" min="30" max="120" class="small-text" />
            </p>
            
            <p>
                <label><?php _e('Transition Effect', 'room3view'); ?></label>
                <select name="settings[default_transition]">
                    <option value="fade" <?php selected($settings['default_transition'], 'fade'); ?>><?php _e('Fade', 'room3view'); ?></option>
                    <option value="slide" <?php selected($settings['default_transition'], 'slide'); ?>><?php _e('Slide', 'room3view'); ?></option>
                    <option value="zoom" <?php selected($settings['default_transition'], 'zoom'); ?>><?php _e('Zoom', 'room3view'); ?></option>
                    <option value="none" <?php selected($settings['default_transition'], 'none'); ?>><?php _e('None', 'room3view'); ?></option>
                </select>
            </p>
            
            <p>
                <label><?php _e('Theme Color', 'room3view'); ?></label>
                <input type="text" name="settings[theme_color]" value="<?php echo esc_attr($settings['theme_color']); ?>" class="color-field" />
            </p>
        </div>
        <?php
    }
    
    public static function render_shortcode_meta_box($post) {
        ?>
        <p><?php _e('Use this shortcode to display the 3D room explorer:', 'room3view'); ?></p>
        <input type="text" value='[room3view id="<?php echo $post->ID; ?>"]' class="widefat" readonly onclick="this.select();" />
        
        <p><?php _e('With custom width and height:', 'room3view'); ?></p>
        <input type="text" value='[room3view id="<?php echo $post->ID; ?>" width="100%" height="600px"]' class="widefat" readonly onclick="this.select();" />
        
        <p><?php _e('Starting from a specific room:', 'room3view'); ?></p>
        <input type="text" value='[room3view id="<?php echo $post->ID; ?>" room="2"]' class="widefat" readonly onclick="this.select();" />
        <?php
    }
    
    public static function save_property_meta($post_id, $post, $update) {
        if (!isset($_POST['room3view_meta_nonce']) || !wp_verify_nonce($_POST['room3view_meta_nonce'], 'room3view_save_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $property_data = array(
            'post_id' => $post_id,
            'title' => $post->post_title,
            'description' => $post->post_excerpt,
            'featured_image_id' => get_post_thumbnail_id($post_id),
        );
        
        if (isset($_POST['property_id']) && $_POST['property_id']) {
            $property_data['id'] = intval($_POST['property_id']);
        }
        
        if (isset($_POST['settings'])) {
            $property_data['settings'] = $_POST['settings'];
        }
        
        $property_id = Room3View_Database::save_property($property_data);
        
        if (isset($_POST['rooms']) && is_array($_POST['rooms'])) {
            $existing_room_ids = array();
            
            foreach ($_POST['rooms'] as $index => $room_data) {
                $room = array(
                    'property_id' => $property_id,
                    'name' => sanitize_text_field($room_data['name']),
                    'description' => sanitize_textarea_field($room_data['description']),
                    'room_type' => sanitize_text_field($room_data['room_type']),
                    'panorama_image_id' => intval($room_data['panorama_image_id']),
                    'is_starting_room' => isset($room_data['is_starting_room']) ? 1 : 0,
                    'sort_order' => $index,
                );
                
                if (isset($room_data['id']) && $room_data['id']) {
                    $room['id'] = intval($room_data['id']);
                    $existing_room_ids[] = $room['id'];
                }
                
                $room_id = Room3View_Database::save_room($room);
                
                if (!isset($room_data['id'])) {
                    $existing_room_ids[] = $room_id;
                }
                
                if (isset($room_data['waypoints']) && is_array($room_data['waypoints'])) {
                    foreach ($room_data['waypoints'] as $waypoint_data) {
                        if (!empty($waypoint_data['to_room_id'])) {
                            $waypoint = array(
                                'from_room_id' => $room_id,
                                'to_room_id' => intval($waypoint_data['to_room_id']),
                                'label' => sanitize_text_field($waypoint_data['label']),
                            );
                            
                            if (isset($waypoint_data['id']) && $waypoint_data['id']) {
                                $waypoint['id'] = intval($waypoint_data['id']);
                            }
                            
                            Room3View_Database::save_waypoint($waypoint);
                        }
                    }
                }
            }
            
            $all_rooms = Room3View_Database::get_property_rooms($property_id);
            foreach ($all_rooms as $room) {
                if (!in_array($room['id'], $existing_room_ids)) {
                    Room3View_Database::delete_room($room['id']);
                }
            }
        }
    }
    
    public static function before_delete_property($post_id) {
        if (get_post_type($post_id) === 'room3view_property') {
            Room3View_Database::delete_property_data($post_id);
        }
    }
    
    public static function property_template($template) {
        if (is_singular('room3view_property')) {
            $plugin_template = ROOM3VIEW_PLUGIN_DIR . 'templates/single-property.php';
            if (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        return $template;
    }
    
    public static function room3view_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
            'width' => '100%',
            'height' => '600px',
            'room' => 0,
            'class' => '',
        ), $atts, 'room3view');
        
        if (!$atts['id']) {
            return '<p>' . __('Please specify a property ID.', 'room3view') . '</p>';
        }
        
        $property = Room3View_Database::get_property($atts['id']);
        if (!$property) {
            return '<p>' . __('Property not found.', 'room3view') . '</p>';
        }
        
        $rooms = Room3View_Database::get_property_rooms($property['id']);
        if (empty($rooms)) {
            return '<p>' . __('No rooms available for this property.', 'room3view') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="room3view-container <?php echo esc_attr($atts['class']); ?>" 
             data-property-id="<?php echo esc_attr($property['id']); ?>"
             data-starting-room="<?php echo esc_attr($atts['room']); ?>"
             style="width: <?php echo esc_attr($atts['width']); ?>; height: <?php echo esc_attr($atts['height']); ?>;">
            <div class="room3view-loading">
                <div class="spinner"></div>
                <p><?php _e('Loading 3D View...', 'room3view'); ?></p>
            </div>
            <div id="room3view-viewer-<?php echo esc_attr($property['id']); ?>" class="room3view-viewer"></div>
            <div class="room3view-controls">
                <button class="room3view-btn room3view-fullscreen" title="<?php _e('Fullscreen', 'room3view'); ?>">
                    <span class="dashicons dashicons-editor-expand"></span>
                </button>
                <button class="room3view-btn room3view-floor-plan" title="<?php _e('Floor Plan', 'room3view'); ?>">
                    <span class="dashicons dashicons-layout"></span>
                </button>
                <button class="room3view-btn room3view-info" title="<?php _e('Property Info', 'room3view'); ?>">
                    <span class="dashicons dashicons-info"></span>
                </button>
            </div>
            <div class="room3view-room-info">
                <h3 class="room-name"></h3>
                <p class="room-description"></p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}