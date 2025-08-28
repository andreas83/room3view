# Room3View - WordPress 3D Room Explorer Plugin

Room3View is a comprehensive WordPress plugin that enables you to create immersive 3D virtual tours using 360° panoramic images. Perfect for real estate, hotels, museums, or any space you want to showcase interactively.

## Features

### 🏠 **Property Management**
- Create properties with multiple rooms
- Upload 360° panoramic images for each room
- Optional floor plan overlays
- Room categorization and organization

### 🎯 **Interactive 3D Viewer**
- Seamless navigation between rooms using waypoints
- Zoom, pan, and rotate controls
- Floor plan toggle view
- Mobile-responsive with touch gestures
- VR mode support
- Fullscreen viewing

### ⚙️ **Advanced Settings**
- Customizable viewer settings per property
- Transition effects between rooms
- Auto-rotation options
- Gyroscope support for mobile devices
- Theme color customization

### 🎨 **User Experience**
- Loading progress indicators
- Smooth transitions between rooms
- Hotspots for additional information
- Responsive design for all devices
- Accessibility features

### 📊 **Analytics (Optional)**
- Track user interactions
- Room visit statistics
- Usage analytics

## Installation

1. Upload the `room3view` folder to your `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to 'Room3View' in your admin menu to start creating properties

## Quick Start Guide

### 1. Create a Property
- Go to **Room3View > Add New Property**
- Enter property title and description
- Set a featured image

### 2. Add Rooms
- In the **3D Rooms Manager** meta box, click "Add New Room"
- Upload a 360° panoramic image
- Set room name, type, and description
- Choose which room should be the starting room

### 3. Connect Rooms with Waypoints
- Add waypoints to connect rooms together
- Set waypoint labels and tooltips
- Position waypoints within the panoramic view

### 4. Configure Settings
- Adjust viewer settings (zoom, transitions, etc.)
- Set theme colors and behavior options
- Enable/disable features as needed

### 5. Display Your Property
- Use the provided shortcode: `[room3view id="123"]`
- Or view the property post directly
- Customize display with shortcode parameters

## Shortcode Usage

### Basic Usage
```
[room3view id="123"]
```

### With Custom Dimensions
```
[room3view id="123" width="100%" height="600px"]
```

### Starting from Specific Room
```
[room3view id="123" room="5"]
```

### All Parameters
```
[room3view id="123" width="800px" height="500px" room="2" class="my-custom-class"]
```

## Image Requirements

### 360° Panoramic Images
- **Format**: JPG, PNG, or WebP
- **Aspect Ratio**: 2:1 (equirectangular projection)
- **Recommended Resolution**: 4096x2048 or higher
- **File Size**: Maximum 10MB (configurable)

### Floor Plans
- **Format**: JPG, PNG, or WebP
- **Recommended Resolution**: 1920x1080 or higher
- **Should be top-down view of the property**

## Development

### File Structure
```
room3view/
├── room3view.php              # Main plugin file
├── uninstall.php             # Cleanup script
├── includes/                 # Core PHP classes
│   ├── class-room3view-database.php
│   ├── class-room3view-post-types.php
│   ├── class-room3view-admin.php
│   ├── class-room3view-api.php
│   └── class-room3view-frontend.php
├── assets/                   # Frontend assets
│   ├── css/
│   │   ├── frontend.css
│   │   └── admin.css
│   └── js/
│       ├── viewer.js
│       └── admin.js
└── templates/               # Template files
    └── single-property.php
```

### REST API Endpoints
- `GET /wp-json/room3view/v1/property/{id}` - Get property data
- `GET /wp-json/room3view/v1/property/{id}/rooms` - Get property rooms
- `GET /wp-json/room3view/v1/room/{id}` - Get room data
- `GET /wp-json/room3view/v1/room/{id}/waypoints` - Get room waypoints
- `GET /wp-json/room3view/v1/viewer-data/{id}` - Get complete viewer data
- `POST /wp-json/room3view/v1/analytics` - Track analytics events

### Database Tables
- `wp_room3view_properties` - Property metadata
- `wp_room3view_rooms` - Room data and settings
- `wp_room3view_waypoints` - Navigation points between rooms
- `wp_room3view_hotspots` - Information hotspots
- `wp_room3view_floor_plans` - Floor plan data

## Customization

### Theming
You can override the single property template by copying `templates/single-property.php` to your active theme's directory.

### Custom Styles
Add custom CSS to target Room3View elements:
```css
.room3view-container {
    /* Your custom styles */
}
```

### JavaScript Events
Listen to viewer events:
```javascript
document.addEventListener('room3view:roomChanged', function(e) {
    console.log('Room changed to:', e.detail.roomId);
});
```

## Browser Support

- **Modern Browsers**: Chrome 60+, Firefox 60+, Safari 12+, Edge 79+
- **Mobile**: iOS Safari 12+, Chrome Mobile 60+
- **WebGL Required**: For 3D rendering
- **Touch Support**: Full mobile gesture support

## Performance Optimization

### Image Optimization
- Use WebP format when possible
- Optimize images for web (JPEG quality 80-90%)
- Consider progressive JPEG loading
- Implement lazy loading for better performance

### Caching
- Enable browser caching for panoramic images
- Use CDN for better global performance
- Consider image optimization plugins

## Troubleshooting

### Common Issues

**3D Viewer not loading**
- Check browser console for JavaScript errors
- Ensure WebGL is supported and enabled
- Verify panoramic images are accessible

**Images not displaying**
- Check file permissions
- Verify image URLs are correct
- Ensure images meet format requirements

**Navigation not working**
- Verify waypoints are properly configured
- Check that target rooms exist
- Ensure room connections are set up correctly

**Performance issues**
- Optimize image sizes
- Reduce image resolution if needed
- Check server resources and hosting performance

### Debug Mode
Enable debug mode in plugin settings to get detailed console logging.

## Support & Documentation

For additional help and documentation:
- Check the **Help & Documentation** page in the WordPress admin
- Review the shortcode reference
- Consult browser developer tools for debugging

## Changelog

### Version 1.0.0
- Initial release
- 360° panoramic room viewer
- Waypoint navigation system
- Floor plan overlay support
- Responsive design
- Admin interface for property management
- Shortcode integration
- REST API endpoints
- Analytics tracking (optional)

## License

This plugin is licensed under the GNU General Public License v2.0. See the [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html) for more details.

## Credits

- **Author**: Andreas Beder ([@andreas83](https://github.com/andreas83))
- Built with [Three.js](https://threejs.org/) for 3D rendering
- Uses [Photo Sphere Viewer](https://photo-sphere-viewer.js.org/) for panoramic display
- WordPress plugin framework and best practices
- **Developed with assistance from [Claude Code](https://claude.ai/code)** - Anthropic's AI coding assistant

---

**Room3View** - Transform your spaces into immersive 3D experiences!