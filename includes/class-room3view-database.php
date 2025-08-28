<?php

if (!defined('ABSPATH')) {
    exit;
}

class Room3View_Database {
    
    private static $db_version = '1.0.0';
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $properties_table = $wpdb->prefix . 'room3view_properties';
        $sql_properties = "CREATE TABLE $properties_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned NOT NULL,
            title varchar(255) NOT NULL,
            description text,
            address varchar(500),
            featured_image_id bigint(20) unsigned,
            floor_plan_id bigint(20) unsigned,
            settings longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        $rooms_table = $wpdb->prefix . 'room3view_rooms';
        $sql_rooms = "CREATE TABLE $rooms_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            property_id bigint(20) unsigned NOT NULL,
            name varchar(255) NOT NULL,
            description text,
            panorama_image_id bigint(20) unsigned,
            panorama_url varchar(500),
            thumbnail_id bigint(20) unsigned,
            room_type varchar(100),
            position_x float DEFAULT 0,
            position_y float DEFAULT 0,
            position_z float DEFAULT 0,
            rotation_x float DEFAULT 0,
            rotation_y float DEFAULT 0,
            rotation_z float DEFAULT 0,
            is_starting_room tinyint(1) DEFAULT 0,
            sort_order int(11) DEFAULT 0,
            metadata longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY property_id (property_id),
            KEY is_starting_room (is_starting_room),
            KEY sort_order (sort_order)
        ) $charset_collate;";
        
        $waypoints_table = $wpdb->prefix . 'room3view_waypoints';
        $sql_waypoints = "CREATE TABLE $waypoints_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            from_room_id bigint(20) unsigned NOT NULL,
            to_room_id bigint(20) unsigned NOT NULL,
            label varchar(255),
            icon varchar(100),
            position_x float DEFAULT 0,
            position_y float DEFAULT 0,
            position_z float DEFAULT 0,
            yaw float DEFAULT 0,
            pitch float DEFAULT 0,
            tooltip text,
            color varchar(7) DEFAULT '#FFFFFF',
            size float DEFAULT 1.0,
            animation varchar(50) DEFAULT 'pulse',
            metadata longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY from_room_id (from_room_id),
            KEY to_room_id (to_room_id),
            KEY from_to (from_room_id, to_room_id)
        ) $charset_collate;";
        
        $hotspots_table = $wpdb->prefix . 'room3view_hotspots';
        $sql_hotspots = "CREATE TABLE $hotspots_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            room_id bigint(20) unsigned NOT NULL,
            type varchar(50) NOT NULL DEFAULT 'info',
            title varchar(255),
            content text,
            media_id bigint(20) unsigned,
            media_url varchar(500),
            position_x float DEFAULT 0,
            position_y float DEFAULT 0,
            position_z float DEFAULT 0,
            yaw float DEFAULT 0,
            pitch float DEFAULT 0,
            icon varchar(100),
            color varchar(7) DEFAULT '#FFFFFF',
            size float DEFAULT 1.0,
            action_type varchar(50),
            action_data text,
            metadata longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY room_id (room_id),
            KEY type (type)
        ) $charset_collate;";
        
        $floor_plans_table = $wpdb->prefix . 'room3view_floor_plans';
        $sql_floor_plans = "CREATE TABLE $floor_plans_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            property_id bigint(20) unsigned NOT NULL,
            floor_level int(11) DEFAULT 0,
            name varchar(255),
            image_id bigint(20) unsigned,
            image_url varchar(500),
            scale float DEFAULT 1.0,
            offset_x float DEFAULT 0,
            offset_y float DEFAULT 0,
            rotation float DEFAULT 0,
            metadata longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY property_id (property_id),
            KEY floor_level (floor_level)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        dbDelta($sql_properties);
        dbDelta($sql_rooms);
        dbDelta($sql_waypoints);
        dbDelta($sql_hotspots);
        dbDelta($sql_floor_plans);
        
        add_option('room3view_db_version', self::$db_version);
    }
    
    public static function update_tables() {
        $current_version = get_option('room3view_db_version', '0.0.0');
        
        if (version_compare($current_version, self::$db_version, '<')) {
            self::create_tables();
            update_option('room3view_db_version', self::$db_version);
        }
    }
    
    public static function drop_tables() {
        global $wpdb;
        
        $tables = array(
            $wpdb->prefix . 'room3view_hotspots',
            $wpdb->prefix . 'room3view_waypoints',
            $wpdb->prefix . 'room3view_floor_plans',
            $wpdb->prefix . 'room3view_rooms',
            $wpdb->prefix . 'room3view_properties'
        );
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
        
        delete_option('room3view_db_version');
    }
    
    public static function get_property($property_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'room3view_properties';
        $property = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d OR post_id = %d",
            $property_id,
            $property_id
        ), ARRAY_A);
        
        if ($property && !empty($property['settings'])) {
            $property['settings'] = maybe_unserialize($property['settings']);
        }
        
        return $property;
    }
    
    public static function get_property_rooms($property_id) {
        global $wpdb;
        
        $rooms_table = $wpdb->prefix . 'room3view_rooms';
        $rooms = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $rooms_table WHERE property_id = %d ORDER BY sort_order ASC, id ASC",
            $property_id
        ), ARRAY_A);
        
        foreach ($rooms as &$room) {
            if (!empty($room['metadata'])) {
                $room['metadata'] = maybe_unserialize($room['metadata']);
            }
        }
        
        return $rooms;
    }
    
    public static function get_room_waypoints($room_id) {
        global $wpdb;
        
        $waypoints_table = $wpdb->prefix . 'room3view_waypoints';
        $rooms_table = $wpdb->prefix . 'room3view_rooms';
        
        $waypoints = $wpdb->get_results($wpdb->prepare(
            "SELECT w.*, r.name as to_room_name, r.thumbnail_id as to_room_thumbnail 
             FROM $waypoints_table w
             LEFT JOIN $rooms_table r ON w.to_room_id = r.id
             WHERE w.from_room_id = %d",
            $room_id
        ), ARRAY_A);
        
        foreach ($waypoints as &$waypoint) {
            if (!empty($waypoint['metadata'])) {
                $waypoint['metadata'] = maybe_unserialize($waypoint['metadata']);
            }
        }
        
        return $waypoints;
    }
    
    public static function get_room_hotspots($room_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'room3view_hotspots';
        $hotspots = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE room_id = %d",
            $room_id
        ), ARRAY_A);
        
        foreach ($hotspots as &$hotspot) {
            if (!empty($hotspot['metadata'])) {
                $hotspot['metadata'] = maybe_unserialize($hotspot['metadata']);
            }
            if (!empty($hotspot['action_data'])) {
                $hotspot['action_data'] = maybe_unserialize($hotspot['action_data']);
            }
        }
        
        return $hotspots;
    }
    
    public static function save_property($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'room3view_properties';
        
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data['settings'] = maybe_serialize($data['settings']);
        }
        
        if (isset($data['id']) && $data['id']) {
            $wpdb->update($table, $data, array('id' => $data['id']));
            return $data['id'];
        } else {
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    public static function save_room($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'room3view_rooms';
        
        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $data['metadata'] = maybe_serialize($data['metadata']);
        }
        
        if (isset($data['id']) && $data['id']) {
            $wpdb->update($table, $data, array('id' => $data['id']));
            return $data['id'];
        } else {
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    public static function save_waypoint($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'room3view_waypoints';
        
        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $data['metadata'] = maybe_serialize($data['metadata']);
        }
        
        if (isset($data['id']) && $data['id']) {
            $wpdb->update($table, $data, array('id' => $data['id']));
            return $data['id'];
        } else {
            $wpdb->insert($table, $data);
            return $wpdb->insert_id;
        }
    }
    
    public static function delete_room($room_id) {
        global $wpdb;
        
        $wpdb->delete($wpdb->prefix . 'room3view_waypoints', array('from_room_id' => $room_id));
        $wpdb->delete($wpdb->prefix . 'room3view_waypoints', array('to_room_id' => $room_id));
        $wpdb->delete($wpdb->prefix . 'room3view_hotspots', array('room_id' => $room_id));
        $wpdb->delete($wpdb->prefix . 'room3view_rooms', array('id' => $room_id));
        
        return true;
    }
    
    public static function delete_property_data($post_id) {
        global $wpdb;
        
        $property = self::get_property($post_id);
        if ($property) {
            $rooms = self::get_property_rooms($property['id']);
            foreach ($rooms as $room) {
                self::delete_room($room['id']);
            }
            
            $wpdb->delete($wpdb->prefix . 'room3view_floor_plans', array('property_id' => $property['id']));
            $wpdb->delete($wpdb->prefix . 'room3view_properties', array('id' => $property['id']));
        }
        
        return true;
    }
}