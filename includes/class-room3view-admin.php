<?php

if (!defined('ABSPATH')) {
    exit;
}

class Room3View_Admin {
    
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
        add_action('wp_ajax_room3view_upload_image', array(__CLASS__, 'handle_image_upload'));
        add_action('wp_ajax_room3view_delete_room', array(__CLASS__, 'handle_room_delete'));
        add_action('wp_ajax_room3view_get_room_data', array(__CLASS__, 'get_room_data'));
        add_action('wp_ajax_room3view_save_floor_plan', array(__CLASS__, 'save_floor_plan'));
        add_action('wp_ajax_room3view_preview_property', array(__CLASS__, 'preview_property'));
        add_filter('manage_room3view_property_posts_columns', array(__CLASS__, 'add_custom_columns'));
        add_action('manage_room3view_property_posts_custom_column', array(__CLASS__, 'render_custom_columns'), 10, 2);
    }
    
    public static function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=room3view_property',
            __('Room3View Settings', 'room3view'),
            __('Settings', 'room3view'),
            'manage_options',
            'room3view-settings',
            array(__CLASS__, 'render_settings_page')
        );
        
        add_submenu_page(
            'edit.php?post_type=room3view_property',
            __('Room3View Help', 'room3view'),
            __('Help & Documentation', 'room3view'),
            'manage_options',
            'room3view-help',
            array(__CLASS__, 'render_help_page')
        );
    }
    
    public static function render_settings_page() {
        if (isset($_POST['submit'])) {
            check_admin_referer('room3view_settings_nonce', 'room3view_settings_nonce_field');
            
            $options = array(
                'room3view_default_transition' => sanitize_text_field($_POST['room3view_default_transition']),
                'room3view_default_fov' => intval($_POST['room3view_default_fov']),
                'room3view_enable_analytics' => isset($_POST['room3view_enable_analytics']) ? 'yes' : 'no',
                'room3view_watermark_text' => sanitize_text_field($_POST['room3view_watermark_text']),
                'room3view_max_file_size' => intval($_POST['room3view_max_file_size']),
                'room3view_supported_formats' => sanitize_text_field($_POST['room3view_supported_formats']),
            );
            
            foreach ($options as $key => $value) {
                update_option($key, $value);
            }
            
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully.', 'room3view') . '</p></div>';
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('room3view_settings_nonce', 'room3view_settings_nonce_field'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="room3view_default_transition"><?php _e('Default Transition Effect', 'room3view'); ?></label>
                        </th>
                        <td>
                            <select name="room3view_default_transition" id="room3view_default_transition">
                                <option value="fade" <?php selected(get_option('room3view_default_transition', 'fade'), 'fade'); ?>><?php _e('Fade', 'room3view'); ?></option>
                                <option value="slide" <?php selected(get_option('room3view_default_transition', 'fade'), 'slide'); ?>><?php _e('Slide', 'room3view'); ?></option>
                                <option value="zoom" <?php selected(get_option('room3view_default_transition', 'fade'), 'zoom'); ?>><?php _e('Zoom', 'room3view'); ?></option>
                            </select>
                            <p class="description"><?php _e('Default transition effect between rooms.', 'room3view'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="room3view_default_fov"><?php _e('Default Field of View', 'room3view'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="room3view_default_fov" id="room3view_default_fov" value="<?php echo get_option('room3view_default_fov', 75); ?>" min="30" max="120" />
                            <p class="description"><?php _e('Default camera field of view (30-120 degrees).', 'room3view'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="room3view_enable_analytics"><?php _e('Enable Analytics', 'room3view'); ?></label>
                        </th>
                        <td>
                            <input type="checkbox" name="room3view_enable_analytics" id="room3view_enable_analytics" value="yes" <?php checked(get_option('room3view_enable_analytics', 'no'), 'yes'); ?> />
                            <label for="room3view_enable_analytics"><?php _e('Track user interactions with 3D views', 'room3view'); ?></label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="room3view_watermark_text"><?php _e('Watermark Text', 'room3view'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="room3view_watermark_text" id="room3view_watermark_text" value="<?php echo get_option('room3view_watermark_text', ''); ?>" class="regular-text" />
                            <p class="description"><?php _e('Optional watermark text to display on 3D views.', 'room3view'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="room3view_max_file_size"><?php _e('Max Image Size (MB)', 'room3view'); ?></label>
                        </th>
                        <td>
                            <input type="number" name="room3view_max_file_size" id="room3view_max_file_size" value="<?php echo get_option('room3view_max_file_size', 10); ?>" min="1" max="50" />
                            <p class="description"><?php _e('Maximum file size for panoramic images in megabytes.', 'room3view'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="room3view_supported_formats"><?php _e('Supported Image Formats', 'room3view'); ?></label>
                        </th>
                        <td>
                            <input type="text" name="room3view_supported_formats" id="room3view_supported_formats" value="<?php echo get_option('room3view_supported_formats', 'jpg,jpeg,png,webp'); ?>" class="regular-text" />
                            <p class="description"><?php _e('Comma-separated list of supported image formats.', 'room3view'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    public static function render_help_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Room3View Help & Documentation', 'room3view'); ?></h1>
            
            <div class="room3view-help-content">
                <h2><?php _e('Getting Started', 'room3view'); ?></h2>
                <ol>
                    <li><?php _e('Create a new Property from the Room3View menu', 'room3view'); ?></li>
                    <li><?php _e('Add rooms by clicking "Add New Room" in the Rooms Manager', 'room3view'); ?></li>
                    <li><?php _e('Upload 360° panoramic images for each room', 'room3view'); ?></li>
                    <li><?php _e('Set up waypoints to connect rooms together', 'room3view'); ?></li>
                    <li><?php _e('Configure viewer settings and publish your property', 'room3view'); ?></li>
                    <li><?php _e('Use the provided shortcode to display the 3D viewer anywhere on your site', 'room3view'); ?></li>
                </ol>
                
                <h2><?php _e('Image Requirements', 'room3view'); ?></h2>
                <ul>
                    <li><?php _e('Panoramic images should be in 2:1 aspect ratio (equirectangular projection)', 'room3view'); ?></li>
                    <li><?php _e('Recommended resolution: 4096x2048 or higher for best quality', 'room3view'); ?></li>
                    <li><?php _e('Supported formats: JPG, PNG, WebP', 'room3view'); ?></li>
                    <li><?php _e('Maximum file size: 10MB per image (configurable in settings)', 'room3view'); ?></li>
                </ul>
                
                <h2><?php _e('Shortcode Parameters', 'room3view'); ?></h2>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><?php _e('Parameter', 'room3view'); ?></th>
                            <th><?php _e('Description', 'room3view'); ?></th>
                            <th><?php _e('Default', 'room3view'); ?></th>
                            <th><?php _e('Example', 'room3view'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>id</code></td>
                            <td><?php _e('Property ID (required)', 'room3view'); ?></td>
                            <td>-</td>
                            <td><code>[room3view id="123"]</code></td>
                        </tr>
                        <tr>
                            <td><code>width</code></td>
                            <td><?php _e('Container width', 'room3view'); ?></td>
                            <td>100%</td>
                            <td><code>[room3view id="123" width="800px"]</code></td>
                        </tr>
                        <tr>
                            <td><code>height</code></td>
                            <td><?php _e('Container height', 'room3view'); ?></td>
                            <td>600px</td>
                            <td><code>[room3view id="123" height="500px"]</code></td>
                        </tr>
                        <tr>
                            <td><code>room</code></td>
                            <td><?php _e('Starting room ID', 'room3view'); ?></td>
                            <td>First room</td>
                            <td><code>[room3view id="123" room="5"]</code></td>
                        </tr>
                        <tr>
                            <td><code>class</code></td>
                            <td><?php _e('Additional CSS classes', 'room3view'); ?></td>
                            <td>-</td>
                            <td><code>[room3view id="123" class="my-custom-class"]</code></td>
                        </tr>
                    </tbody>
                </table>
                
                <h2><?php _e('Troubleshooting', 'room3view'); ?></h2>
                <ul>
                    <li><strong><?php _e('3D viewer not loading:', 'room3view'); ?></strong> <?php _e('Check that JavaScript is enabled and there are no console errors', 'room3view'); ?></li>
                    <li><strong><?php _e('Images not displaying:', 'room3view'); ?></strong> <?php _e('Ensure images are properly uploaded and accessible', 'room3view'); ?></li>
                    <li><strong><?php _e('Navigation not working:', 'room3view'); ?></strong> <?php _e('Verify waypoints are correctly configured between rooms', 'room3view'); ?></li>
                    <li><strong><?php _e('Performance issues:', 'room3view'); ?></strong> <?php _e('Optimize image sizes and consider reducing resolution for better performance', 'room3view'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    public static function add_custom_columns($columns) {
        $new_columns = array();
        foreach ($columns as $key => $title) {
            $new_columns[$key] = $title;
            if ($key === 'title') {
                $new_columns['room_count'] = __('Rooms', 'room3view');
                $new_columns['shortcode'] = __('Shortcode', 'room3view');
            }
        }
        return $new_columns;
    }
    
    public static function render_custom_columns($column, $post_id) {
        switch ($column) {
            case 'room_count':
                $property = Room3View_Database::get_property($post_id);
                if ($property) {
                    $rooms = Room3View_Database::get_property_rooms($property['id']);
                    echo count($rooms);
                } else {
                    echo '0';
                }
                break;
                
            case 'shortcode':
                echo '<input type="text" value=\'[room3view id="' . $post_id . '"]\' class="widefat" readonly onclick="this.select();" style="max-width: 200px;" />';
                break;
        }
    }
    
    public static function handle_image_upload() {
        check_ajax_referer('room3view_admin_nonce', 'nonce');
        
        if (!current_user_can('upload_files')) {
            wp_send_json_error(__('You do not have permission to upload files.', 'room3view'));
        }
        
        if (!isset($_FILES['image'])) {
            wp_send_json_error(__('No file uploaded.', 'room3view'));
        }
        
        $file = $_FILES['image'];
        $upload = wp_handle_upload($file, array('test_form' => false));
        
        if (isset($upload['error'])) {
            wp_send_json_error($upload['error']);
        }
        
        $attachment = array(
            'post_mime_type' => $upload['type'],
            'post_title' => sanitize_file_name($file['name']),
            'post_content' => '',
            'post_status' => 'inherit'
        );
        
        $attachment_id = wp_insert_attachment($attachment, $upload['file']);
        
        if (!is_wp_error($attachment_id)) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            $attachment_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
            wp_update_attachment_metadata($attachment_id, $attachment_data);
            
            wp_send_json_success(array(
                'id' => $attachment_id,
                'url' => wp_get_attachment_url($attachment_id),
                'thumbnail' => wp_get_attachment_image_url($attachment_id, 'thumbnail'),
            ));
        } else {
            wp_send_json_error(__('Failed to create attachment.', 'room3view'));
        }
    }
    
    public static function handle_room_delete() {
        check_ajax_referer('room3view_admin_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('You do not have permission to delete rooms.', 'room3view'));
        }
        
        $room_id = intval($_POST['room_id']);
        if (Room3View_Database::delete_room($room_id)) {
            wp_send_json_success();
        } else {
            wp_send_json_error(__('Failed to delete room.', 'room3view'));
        }
    }
    
    public static function get_room_data() {
        check_ajax_referer('room3view_admin_nonce', 'nonce');
        
        $room_id = intval($_POST['room_id']);
        $room = Room3View_Database::get_room($room_id);
        
        if ($room) {
            $room['waypoints'] = Room3View_Database::get_room_waypoints($room_id);
            $room['hotspots'] = Room3View_Database::get_room_hotspots($room_id);
            wp_send_json_success($room);
        } else {
            wp_send_json_error(__('Room not found.', 'room3view'));
        }
    }
    
    public static function save_floor_plan() {
        check_ajax_referer('room3view_admin_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(__('You do not have permission to save floor plans.', 'room3view'));
        }
        
        $data = array(
            'property_id' => intval($_POST['property_id']),
            'floor_level' => intval($_POST['floor_level']),
            'name' => sanitize_text_field($_POST['name']),
            'image_id' => intval($_POST['image_id']),
            'scale' => floatval($_POST['scale']),
            'offset_x' => floatval($_POST['offset_x']),
            'offset_y' => floatval($_POST['offset_y']),
            'rotation' => floatval($_POST['rotation']),
        );
        
        if (isset($_POST['id'])) {
            $data['id'] = intval($_POST['id']);
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'room3view_floor_plans';
        
        if (isset($data['id'])) {
            $wpdb->update($table, $data, array('id' => $data['id']));
            wp_send_json_success($data['id']);
        } else {
            $wpdb->insert($table, $data);
            wp_send_json_success($wpdb->insert_id);
        }
    }
    
    public static function preview_property() {
        check_ajax_referer('room3view_admin_nonce', 'nonce');
        
        $property_id = intval($_POST['property_id']);
        $preview_url = add_query_arg(array(
            'preview' => 'true',
            'room3view_preview' => $property_id,
        ), home_url());
        
        wp_send_json_success(array('preview_url' => $preview_url));
    }
}