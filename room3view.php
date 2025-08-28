<?php
/**
 * Plugin Name: Room3View - 3D Room Explorer
 * Plugin URI: https://github.com/andreas83/room3view
 * Description: Interactive 3D room explorer with 360° panoramic views, waypoint navigation, and floor plan support. Built with Claude Code assistance.
 * Version: 1.0.0
 * Author: Andreas Beder
 * Author URI: https://github.com/andreas83
 * License: GPL v2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: room3view
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 * 
 * This plugin was developed with assistance from Claude Code,
 * Anthropic's AI coding assistant.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ROOM3VIEW_VERSION', '1.0.0');
define('ROOM3VIEW_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ROOM3VIEW_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ROOM3VIEW_PLUGIN_BASENAME', plugin_basename(__FILE__));

class Room3View {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    private function load_dependencies() {
        require_once ROOM3VIEW_PLUGIN_DIR . 'includes/class-room3view-database.php';
        require_once ROOM3VIEW_PLUGIN_DIR . 'includes/class-room3view-post-types.php';
        require_once ROOM3VIEW_PLUGIN_DIR . 'includes/class-room3view-admin.php';
        require_once ROOM3VIEW_PLUGIN_DIR . 'includes/class-room3view-api.php';
        require_once ROOM3VIEW_PLUGIN_DIR . 'includes/class-room3view-frontend.php';
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'plugins_loaded'));
        
        Room3View_Post_Types::init();
        Room3View_Admin::init();
        Room3View_API::init();
        Room3View_Frontend::init();
    }
    
    public function activate() {
        Room3View_Database::create_tables();
        Room3View_Post_Types::register();
        flush_rewrite_rules();
        
        $this->create_upload_directory();
        
        if (!get_option('room3view_version')) {
            add_option('room3view_version', ROOM3VIEW_VERSION);
        }
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    public function init() {
        load_plugin_textdomain('room3view', false, dirname(ROOM3VIEW_PLUGIN_BASENAME) . '/languages');
        
        $this->register_scripts_and_styles();
    }
    
    public function plugins_loaded() {
        if (get_option('room3view_version') !== ROOM3VIEW_VERSION) {
            Room3View_Database::update_tables();
            update_option('room3view_version', ROOM3VIEW_VERSION);
        }
    }
    
    private function register_scripts_and_styles() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }
    
    public function enqueue_frontend_assets() {
        if (is_singular('room3view_property') || has_shortcode(get_post_field('post_content', get_the_ID()), 'room3view')) {
            wp_enqueue_style(
                'room3view-frontend',
                ROOM3VIEW_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                ROOM3VIEW_VERSION
            );
            
            wp_enqueue_script(
                'three-js',
                'https://cdn.jsdelivr.net/npm/three@0.150.0/build/three.min.js',
                array(),
                '0.150.0',
                true
            );
            
            wp_enqueue_script(
                'photo-sphere-viewer',
                'https://cdn.jsdelivr.net/npm/@photo-sphere-viewer/core@5.1.0/index.min.js',
                array(),
                '5.1.0',
                true
            );
            
            wp_enqueue_style(
                'photo-sphere-viewer',
                'https://cdn.jsdelivr.net/npm/@photo-sphere-viewer/core@5.1.0/index.min.css',
                array(),
                '5.1.0'
            );
            
            wp_enqueue_script(
                'room3view-viewer',
                ROOM3VIEW_PLUGIN_URL . 'assets/js/viewer.js',
                array('jquery', 'three-js', 'photo-sphere-viewer'),
                ROOM3VIEW_VERSION,
                true
            );
            
            wp_localize_script('room3view-viewer', 'room3view_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'rest_url' => rest_url('room3view/v1/'),
                'nonce' => wp_create_nonce('room3view_nonce'),
                'plugin_url' => ROOM3VIEW_PLUGIN_URL
            ));
        }
    }
    
    public function enqueue_admin_assets($hook) {
        global $post_type;
        
        if ('room3view_property' === $post_type) {
            wp_enqueue_media();
            
            wp_enqueue_style(
                'room3view-admin',
                ROOM3VIEW_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                ROOM3VIEW_VERSION
            );
            
            wp_enqueue_script(
                'room3view-admin',
                ROOM3VIEW_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery', 'jquery-ui-sortable'),
                ROOM3VIEW_VERSION,
                true
            );
            
            wp_localize_script('room3view-admin', 'room3view_admin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('room3view_admin_nonce'),
                'plugin_url' => ROOM3VIEW_PLUGIN_URL,
                'strings' => array(
                    'select_image' => __('Select Image', 'room3view'),
                    'select_panorama' => __('Select 360° Panorama', 'room3view'),
                    'select_floor_plan' => __('Select Floor Plan', 'room3view'),
                    'add_room' => __('Add Room', 'room3view'),
                    'remove_room' => __('Remove Room', 'room3view'),
                    'confirm_delete' => __('Are you sure you want to delete this room?', 'room3view')
                )
            ));
        }
    }
    
    private function create_upload_directory() {
        $upload_dir = wp_upload_dir();
        $room3view_dir = $upload_dir['basedir'] . '/room3view';
        
        if (!file_exists($room3view_dir)) {
            wp_mkdir_p($room3view_dir);
            
            $htaccess_file = $room3view_dir . '/.htaccess';
            if (!file_exists($htaccess_file)) {
                $htaccess_content = "Options -Indexes\n";
                $htaccess_content .= "<FilesMatch '\.(jpg|jpeg|png|gif|webp)$'>\n";
                $htaccess_content .= "    Order Allow,Deny\n";
                $htaccess_content .= "    Allow from all\n";
                $htaccess_content .= "</FilesMatch>\n";
                file_put_contents($htaccess_file, $htaccess_content);
            }
        }
    }
}

Room3View::get_instance();