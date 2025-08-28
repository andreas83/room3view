<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/class-room3view-database.php';

class Room3View_Uninstaller {
    
    public static function uninstall() {
        global $wpdb;
        
        if (!current_user_can('activate_plugins')) {
            return;
        }
        
        check_admin_referer('bulk-plugins');
        
        if (__FILE__ != WP_UNINSTALL_PLUGIN) {
            return;
        }
        
        self::delete_posts();
        self::delete_terms();
        self::delete_database_tables();
        self::delete_options();
        self::delete_user_meta();
        self::delete_uploaded_files();
        self::clean_rewrite_rules();
    }
    
    private static function delete_posts() {
        global $wpdb;
        
        $post_ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'room3view_property'");
        
        foreach ($post_ids as $post_id) {
            wp_delete_post($post_id, true);
        }
    }
    
    private static function delete_terms() {
        global $wpdb;
        
        $terms = $wpdb->get_results("SELECT term_id, term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'room3view_category'");
        
        foreach ($terms as $term) {
            $wpdb->delete($wpdb->term_relationships, array('term_taxonomy_id' => $term->term_taxonomy_id));
            $wpdb->delete($wpdb->term_taxonomy, array('term_taxonomy_id' => $term->term_taxonomy_id));
            $wpdb->delete($wpdb->terms, array('term_id' => $term->term_id));
        }
    }
    
    private static function delete_database_tables() {
        if (class_exists('Room3View_Database')) {
            Room3View_Database::drop_tables();
        }
        
        global $wpdb;
        
        $tables_to_drop = array(
            $wpdb->prefix . 'room3view_analytics',
            $wpdb->prefix . 'room3view_hotspots',
            $wpdb->prefix . 'room3view_waypoints',
            $wpdb->prefix . 'room3view_floor_plans', 
            $wpdb->prefix . 'room3view_rooms',
            $wpdb->prefix . 'room3view_properties'
        );
        
        foreach ($tables_to_drop as $table) {
            $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
        }
    }
    
    private static function delete_options() {
        $options_to_delete = array(
            'room3view_version',
            'room3view_db_version',
            'room3view_default_transition',
            'room3view_default_fov',
            'room3view_enable_analytics',
            'room3view_watermark_text',
            'room3view_max_file_size',
            'room3view_supported_formats',
            'room3view_enable_debug',
            'room3view_cdn_url',
            'room3view_cache_duration',
            'room3view_compression_quality'
        );
        
        foreach ($options_to_delete as $option) {
            delete_option($option);
        }
        
        global $wpdb;
        
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'room3view_%'");
    }
    
    private static function delete_user_meta() {
        global $wpdb;
        
        $wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'room3view_%'");
    }
    
    private static function delete_uploaded_files() {
        $upload_dir = wp_upload_dir();
        $room3view_dir = $upload_dir['basedir'] . '/room3view';
        
        if (is_dir($room3view_dir)) {
            self::delete_directory_recursive($room3view_dir);
        }
        
        global $wpdb;
        $attachment_ids = $wpdb->get_col("
            SELECT post_id 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_wp_attached_file' 
            AND meta_value LIKE '%room3view/%'
        ");
        
        foreach ($attachment_ids as $attachment_id) {
            wp_delete_attachment($attachment_id, true);
        }
    }
    
    private static function delete_directory_recursive($dir) {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), array('.', '..'));
        
        foreach ($files as $file) {
            $filepath = $dir . DIRECTORY_SEPARATOR . $file;
            
            if (is_dir($filepath)) {
                self::delete_directory_recursive($filepath);
            } else {
                unlink($filepath);
            }
        }
        
        return rmdir($dir);
    }
    
    private static function clean_rewrite_rules() {
        flush_rewrite_rules();
        
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name = 'rewrite_rules'");
    }
}

Room3View_Uninstaller::uninstall();