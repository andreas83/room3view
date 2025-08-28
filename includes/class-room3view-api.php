<?php

if (!defined('ABSPATH')) {
    exit;
}

class Room3View_API {
    
    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }
    
    public static function register_routes() {
        $namespace = 'room3view/v1';
        
        register_rest_route($namespace, '/property/(?P<id>\d+)', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_property'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/property/(?P<id>\d+)/rooms', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_property_rooms'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/room/(?P<id>\d+)', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_room'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/room/(?P<id>\d+)/waypoints', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_room_waypoints'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/room/(?P<id>\d+)/hotspots', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_room_hotspots'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/property/(?P<id>\d+)/floor-plans', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_floor_plans'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/viewer-data/(?P<id>\d+)', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array(__CLASS__, 'get_viewer_data'),
                'permission_callback' => '__return_true',
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param) {
                            return is_numeric($param);
                        }
                    ),
                ),
            ),
        ));
        
        register_rest_route($namespace, '/analytics', array(
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => array(__CLASS__, 'track_analytics'),
                'permission_callback' => '__return_true',
            ),
        ));
    }
    
    public static function get_property($request) {
        $property_id = $request['id'];
        $property = Room3View_Database::get_property($property_id);
        
        if (!$property) {
            return new WP_Error('not_found', __('Property not found', 'room3view'), array('status' => 404));
        }
        
        $property['featured_image_url'] = '';
        if ($property['featured_image_id']) {
            $property['featured_image_url'] = wp_get_attachment_image_url($property['featured_image_id'], 'full');
        }
        
        $property['floor_plan_url'] = '';
        if ($property['floor_plan_id']) {
            $property['floor_plan_url'] = wp_get_attachment_image_url($property['floor_plan_id'], 'full');
        }
        
        return rest_ensure_response($property);
    }
    
    public static function get_property_rooms($request) {
        $property_id = $request['id'];
        $property = Room3View_Database::get_property($property_id);
        
        if (!$property) {
            return new WP_Error('not_found', __('Property not found', 'room3view'), array('status' => 404));
        }
        
        $rooms = Room3View_Database::get_property_rooms($property['id']);
        
        foreach ($rooms as &$room) {
            $room['panorama_url'] = '';
            if ($room['panorama_image_id']) {
                $room['panorama_url'] = wp_get_attachment_image_url($room['panorama_image_id'], 'full');
            }
            
            $room['thumbnail_url'] = '';
            if ($room['thumbnail_id']) {
                $room['thumbnail_url'] = wp_get_attachment_image_url($room['thumbnail_id'], 'medium');
            }
            
            $room['waypoints_count'] = count(Room3View_Database::get_room_waypoints($room['id']));
            $room['hotspots_count'] = count(Room3View_Database::get_room_hotspots($room['id']));
        }
        
        return rest_ensure_response($rooms);
    }
    
    public static function get_room($request) {
        $room_id = $request['id'];
        
        global $wpdb;
        $table = $wpdb->prefix . 'room3view_rooms';
        $room = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $room_id), ARRAY_A);
        
        if (!$room) {
            return new WP_Error('not_found', __('Room not found', 'room3view'), array('status' => 404));
        }
        
        if (!empty($room['metadata'])) {
            $room['metadata'] = maybe_unserialize($room['metadata']);
        }
        
        $room['panorama_url'] = '';
        if ($room['panorama_image_id']) {
            $room['panorama_url'] = wp_get_attachment_image_url($room['panorama_image_id'], 'full');
        }
        
        $room['thumbnail_url'] = '';
        if ($room['thumbnail_id']) {
            $room['thumbnail_url'] = wp_get_attachment_image_url($room['thumbnail_id'], 'medium');
        }
        
        return rest_ensure_response($room);
    }
    
    public static function get_room_waypoints($request) {
        $room_id = $request['id'];
        $waypoints = Room3View_Database::get_room_waypoints($room_id);
        
        foreach ($waypoints as &$waypoint) {
            if ($waypoint['to_room_thumbnail']) {
                $waypoint['to_room_thumbnail_url'] = wp_get_attachment_image_url($waypoint['to_room_thumbnail'], 'thumbnail');
            }
        }
        
        return rest_ensure_response($waypoints);
    }
    
    public static function get_room_hotspots($request) {
        $room_id = $request['id'];
        $hotspots = Room3View_Database::get_room_hotspots($room_id);
        
        foreach ($hotspots as &$hotspot) {
            if ($hotspot['media_id']) {
                $hotspot['media_url'] = wp_get_attachment_url($hotspot['media_id']);
                $hotspot['media_type'] = get_post_mime_type($hotspot['media_id']);
            }
        }
        
        return rest_ensure_response($hotspots);
    }
    
    public static function get_floor_plans($request) {
        $property_id = $request['id'];
        
        global $wpdb;
        $table = $wpdb->prefix . 'room3view_floor_plans';
        $floor_plans = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE property_id = %d ORDER BY floor_level ASC",
            $property_id
        ), ARRAY_A);
        
        foreach ($floor_plans as &$floor_plan) {
            if ($floor_plan['image_id']) {
                $floor_plan['image_url'] = wp_get_attachment_image_url($floor_plan['image_id'], 'full');
            }
            if (!empty($floor_plan['metadata'])) {
                $floor_plan['metadata'] = maybe_unserialize($floor_plan['metadata']);
            }
        }
        
        return rest_ensure_response($floor_plans);
    }
    
    public static function get_viewer_data($request) {
        $property_id = $request['id'];
        $property = Room3View_Database::get_property($property_id);
        
        if (!$property) {
            return new WP_Error('not_found', __('Property not found', 'room3view'), array('status' => 404));
        }
        
        $rooms = Room3View_Database::get_property_rooms($property['id']);
        
        $starting_room = null;
        $rooms_data = array();
        
        foreach ($rooms as $room) {
            $room_data = array(
                'id' => $room['id'],
                'name' => $room['name'],
                'description' => $room['description'],
                'type' => $room['room_type'],
                'panorama' => '',
                'thumbnail' => '',
                'position' => array(
                    'x' => floatval($room['position_x']),
                    'y' => floatval($room['position_y']),
                    'z' => floatval($room['position_z'])
                ),
                'rotation' => array(
                    'x' => floatval($room['rotation_x']),
                    'y' => floatval($room['rotation_y']),
                    'z' => floatval($room['rotation_z'])
                ),
                'waypoints' => array(),
                'hotspots' => array()
            );
            
            if ($room['panorama_image_id']) {
                $room_data['panorama'] = wp_get_attachment_image_url($room['panorama_image_id'], 'full');
            }
            
            if ($room['thumbnail_id']) {
                $room_data['thumbnail'] = wp_get_attachment_image_url($room['thumbnail_id'], 'medium');
            }
            
            $waypoints = Room3View_Database::get_room_waypoints($room['id']);
            foreach ($waypoints as $waypoint) {
                $room_data['waypoints'][] = array(
                    'id' => $waypoint['id'],
                    'toRoomId' => $waypoint['to_room_id'],
                    'label' => $waypoint['label'],
                    'position' => array(
                        'yaw' => floatval($waypoint['yaw']),
                        'pitch' => floatval($waypoint['pitch'])
                    ),
                    'tooltip' => $waypoint['tooltip'],
                    'color' => $waypoint['color'],
                    'size' => floatval($waypoint['size']),
                    'animation' => $waypoint['animation']
                );
            }
            
            $hotspots = Room3View_Database::get_room_hotspots($room['id']);
            foreach ($hotspots as $hotspot) {
                $hotspot_data = array(
                    'id' => $hotspot['id'],
                    'type' => $hotspot['type'],
                    'title' => $hotspot['title'],
                    'content' => $hotspot['content'],
                    'position' => array(
                        'yaw' => floatval($hotspot['yaw']),
                        'pitch' => floatval($hotspot['pitch'])
                    ),
                    'icon' => $hotspot['icon'],
                    'color' => $hotspot['color'],
                    'size' => floatval($hotspot['size'])
                );
                
                if ($hotspot['media_id']) {
                    $hotspot_data['media'] = array(
                        'url' => wp_get_attachment_url($hotspot['media_id']),
                        'type' => get_post_mime_type($hotspot['media_id'])
                    );
                }
                
                if ($hotspot['action_type']) {
                    $hotspot_data['action'] = array(
                        'type' => $hotspot['action_type'],
                        'data' => $hotspot['action_data']
                    );
                }
                
                $room_data['hotspots'][] = $hotspot_data;
            }
            
            $rooms_data[] = $room_data;
            
            if ($room['is_starting_room'] && !$starting_room) {
                $starting_room = $room['id'];
            }
        }
        
        if (!$starting_room && !empty($rooms)) {
            $starting_room = $rooms[0]['id'];
        }
        
        global $wpdb;
        $floor_plans_table = $wpdb->prefix . 'room3view_floor_plans';
        $floor_plans = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $floor_plans_table WHERE property_id = %d ORDER BY floor_level ASC",
            $property['id']
        ), ARRAY_A);
        
        $floor_plans_data = array();
        foreach ($floor_plans as $floor_plan) {
            $plan_data = array(
                'id' => $floor_plan['id'],
                'level' => intval($floor_plan['floor_level']),
                'name' => $floor_plan['name'],
                'image' => '',
                'scale' => floatval($floor_plan['scale']),
                'offset' => array(
                    'x' => floatval($floor_plan['offset_x']),
                    'y' => floatval($floor_plan['offset_y'])
                ),
                'rotation' => floatval($floor_plan['rotation'])
            );
            
            if ($floor_plan['image_id']) {
                $plan_data['image'] = wp_get_attachment_image_url($floor_plan['image_id'], 'full');
            }
            
            $floor_plans_data[] = $plan_data;
        }
        
        $viewer_data = array(
            'property' => array(
                'id' => $property['id'],
                'title' => $property['title'],
                'description' => $property['description'],
                'settings' => $property['settings'] ?: array()
            ),
            'rooms' => $rooms_data,
            'floorPlans' => $floor_plans_data,
            'startingRoom' => $starting_room,
            'config' => array(
                'enableZoom' => isset($property['settings']['enable_zoom']) ? $property['settings']['enable_zoom'] === 'yes' : true,
                'enableFullscreen' => isset($property['settings']['enable_fullscreen']) ? $property['settings']['enable_fullscreen'] === 'yes' : true,
                'enableVR' => isset($property['settings']['enable_vr']) ? $property['settings']['enable_vr'] === 'yes' : false,
                'enableGyroscope' => isset($property['settings']['enable_gyroscope']) ? $property['settings']['enable_gyroscope'] === 'yes' : false,
                'autoRotate' => isset($property['settings']['auto_rotate']) ? $property['settings']['auto_rotate'] === 'yes' : false,
                'autoRotateSpeed' => isset($property['settings']['auto_rotate_speed']) ? floatval($property['settings']['auto_rotate_speed']) : 2,
                'initialFov' => isset($property['settings']['initial_fov']) ? intval($property['settings']['initial_fov']) : 75,
                'minFov' => isset($property['settings']['min_fov']) ? intval($property['settings']['min_fov']) : 30,
                'maxFov' => isset($property['settings']['max_fov']) ? intval($property['settings']['max_fov']) : 90,
                'defaultTransition' => isset($property['settings']['default_transition']) ? $property['settings']['default_transition'] : 'fade',
                'transitionDuration' => isset($property['settings']['transition_duration']) ? intval($property['settings']['transition_duration']) : 1000,
                'showLoading' => isset($property['settings']['show_loading']) ? $property['settings']['show_loading'] === 'yes' : true,
                'showNavigation' => isset($property['settings']['show_navigation']) ? $property['settings']['show_navigation'] === 'yes' : true,
                'showFloorPlan' => isset($property['settings']['show_floor_plan']) ? $property['settings']['show_floor_plan'] === 'yes' : true,
                'themeColor' => isset($property['settings']['theme_color']) ? $property['settings']['theme_color'] : '#007cba',
            )
        );
        
        return rest_ensure_response($viewer_data);
    }
    
    public static function track_analytics($request) {
        if (get_option('room3view_enable_analytics', 'no') !== 'yes') {
            return rest_ensure_response(array('tracked' => false));
        }
        
        $data = $request->get_json_params();
        
        global $wpdb;
        $table = $wpdb->prefix . 'room3view_analytics';
        
        $wpdb->query("CREATE TABLE IF NOT EXISTS $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            property_id bigint(20) unsigned NOT NULL,
            room_id bigint(20) unsigned,
            event_type varchar(50) NOT NULL,
            event_data longtext,
            user_ip varchar(45),
            user_agent text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY property_id (property_id),
            KEY event_type (event_type),
            KEY created_at (created_at)
        ) " . $wpdb->get_charset_collate());
        
        $wpdb->insert($table, array(
            'property_id' => intval($data['property_id']),
            'room_id' => isset($data['room_id']) ? intval($data['room_id']) : null,
            'event_type' => sanitize_text_field($data['event']),
            'event_data' => isset($data['data']) ? wp_json_encode($data['data']) : null,
            'user_ip' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
        ));
        
        return rest_ensure_response(array('tracked' => true));
    }
}