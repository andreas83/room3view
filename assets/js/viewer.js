(function($) {
    'use strict';

    class Room3ViewViewer {
        constructor(containerId, options = {}) {
            this.containerId = containerId;
            this.container = document.getElementById(containerId);
            this.options = Object.assign({
                propertyId: null,
                startingRoom: null,
                width: '100%',
                height: '600px',
                debug: false
            }, options);
            
            this.viewer = null;
            this.currentRoom = null;
            this.rooms = [];
            this.waypoints = [];
            this.hotspots = [];
            this.floorPlans = [];
            this.settings = {};
            
            this.isLoading = false;
            this.loadingProgress = 0;
            this.preloadedImages = new Map();
            
            this.templates = {};
            this.eventListeners = new Map();
            
            this.init();
        }

        init() {
            if (!this.container) {
                console.error('Room3View: Container not found');
                return;
            }
            
            this.loadTemplates();
            this.fetchViewerData()
                .then(() => this.initializeViewer())
                .then(() => this.setupControls())
                .then(() => this.preloadRoomImages())
                .catch(error => {
                    console.error('Room3View initialization failed:', error);
                    this.showError('Failed to load 3D viewer');
                });
        }

        loadTemplates() {
            const templateElements = document.querySelectorAll('script[type="text/template"]');
            templateElements.forEach(element => {
                const id = element.id.replace('-template', '').replace('room3view-', '');
                this.templates[id] = element.innerHTML;
            });
        }

        async fetchViewerData() {
            if (!this.options.propertyId) {
                throw new Error('Property ID is required');
            }

            this.showLoading('Loading property data...');

            try {
                const response = await fetch(`${room3view_ajax.rest_url}viewer-data/${this.options.propertyId}`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();
                
                this.rooms = data.rooms;
                this.floorPlans = data.floorPlans || [];
                this.settings = Object.assign({
                    enableZoom: true,
                    enableFullscreen: true,
                    enableVR: false,
                    enableGyroscope: false,
                    autoRotate: false,
                    autoRotateSpeed: 2,
                    initialFov: 75,
                    minFov: 30,
                    maxFov: 90,
                    defaultTransition: 'fade',
                    transitionDuration: 1000,
                    showLoading: true,
                    showNavigation: true,
                    showFloorPlan: true,
                    themeColor: '#007cba'
                }, data.config);

                this.property = data.property;
                
                if (this.rooms.length === 0) {
                    throw new Error('No rooms available for this property');
                }

                this.currentRoom = this.findStartingRoom(data.startingRoom);
                
            } catch (error) {
                console.error('Error fetching viewer data:', error);
                throw error;
            }
        }

        findStartingRoom(startingRoomId) {
            if (startingRoomId) {
                const room = this.rooms.find(r => r.id == startingRoomId);
                if (room) return room;
            }
            
            if (this.options.startingRoom) {
                const room = this.rooms.find(r => r.id == this.options.startingRoom);
                if (room) return room;
            }
            
            return this.rooms[0];
        }

        async initializeViewer() {
            this.showLoading('Initializing 3D viewer...');

            if (!this.currentRoom || !this.currentRoom.panorama) {
                throw new Error('No panoramic image available for starting room');
            }

            const viewerConfig = {
                container: this.container,
                panorama: this.currentRoom.panorama,
                size: {
                    width: this.options.width,
                    height: this.options.height
                },
                defaultFov: this.settings.initialFov,
                minFov: this.settings.minFov,
                maxFov: this.settings.maxFov,
                autorotateSpeed: this.settings.autoRotateSpeed + 'rpm',
                autorotateDelay: null,
                loadingImg: room3view_ajax.plugin_url + 'assets/images/loader.gif',
                loadingTxt: 'Loading...',
                navbar: false,
                plugins: []
            };

            if (this.settings.autoRotate) {
                viewerConfig.autorotateDelay = 2000;
            }

            try {
                this.viewer = new PhotoSphereViewer.Viewer(viewerConfig);
                
                this.viewer.on('ready', () => {
                    this.onViewerReady();
                });

                this.viewer.on('position-updated', (e) => {
                    this.onPositionUpdate(e);
                });

                this.viewer.on('click', (e) => {
                    this.onViewerClick(e);
                });

                this.viewer.on('zoom-updated', (e) => {
                    this.onZoomUpdate(e);
                });

            } catch (error) {
                console.error('Error initializing PhotoSphere viewer:', error);
                throw error;
            }
        }

        onViewerReady() {
            this.hideLoading();
            this.updateWaypoints();
            this.updateHotspots();
            this.trackEvent('room_view', { 
                roomId: this.currentRoom.id, 
                roomName: this.currentRoom.name 
            });
        }

        onPositionUpdate(e) {
            this.updateWaypointVisibility(e.position);
        }

        onViewerClick(e) {
            const clickedElement = document.elementFromPoint(e.data.clientX, e.data.clientY);
            
            if (clickedElement && clickedElement.closest('.room3view-waypoint')) {
                const waypoint = clickedElement.closest('.room3view-waypoint');
                const toRoomId = waypoint.dataset.toRoom;
                this.navigateToRoom(parseInt(toRoomId));
                e.preventDefault();
            }
            
            if (clickedElement && clickedElement.closest('.room3view-hotspot')) {
                const hotspot = clickedElement.closest('.room3view-hotspot');
                const hotspotId = hotspot.dataset.hotspotId;
                this.showHotspotInfo(parseInt(hotspotId));
                e.preventDefault();
            }
        }

        onZoomUpdate(e) {
            this.updateWaypointScale(e.zoomLevel);
        }

        async navigateToRoom(roomId) {
            if (this.isLoading) return;
            
            const targetRoom = this.rooms.find(r => r.id === roomId);
            if (!targetRoom) {
                console.error('Room not found:', roomId);
                return;
            }

            if (!targetRoom.panorama) {
                console.error('No panoramic image for room:', roomId);
                return;
            }

            this.showLoading(`Loading ${targetRoom.name}...`);
            
            try {
                await this.preloadImage(targetRoom.panorama);
                
                this.viewer.setPanorama(targetRoom.panorama, {
                    transition: this.settings.defaultTransition,
                    speed: this.settings.transitionDuration
                });

                this.currentRoom = targetRoom;
                this.updateWaypoints();
                this.updateHotspots();
                this.updateControls();
                
                this.trackEvent('room_navigate', { 
                    fromRoom: this.currentRoom?.id,
                    toRoom: roomId,
                    roomName: targetRoom.name 
                });
                
                this.hideLoading();
                
            } catch (error) {
                console.error('Error navigating to room:', error);
                this.showError('Failed to load room');
                this.hideLoading();
            }
        }

        updateWaypoints() {
            this.clearWaypoints();
            
            if (!this.currentRoom.waypoints || this.currentRoom.waypoints.length === 0) {
                return;
            }

            this.currentRoom.waypoints.forEach(waypoint => {
                this.addWaypoint(waypoint);
            });
        }

        addWaypoint(waypoint) {
            const template = this.compileTemplate('waypoint', waypoint);
            const waypointElement = this.createElementFromHTML(template);
            
            waypointElement.style.position = 'absolute';
            waypointElement.style.zIndex = '1000';
            waypointElement.style.cursor = 'pointer';
            waypointElement.style.pointerEvents = 'auto';
            
            this.viewer.container.appendChild(waypointElement);
            
            this.updateWaypointPosition(waypointElement, waypoint.position);
            
            waypointElement.addEventListener('click', (e) => {
                e.stopPropagation();
                this.navigateToRoom(waypoint.toRoomId);
            });
            
            this.waypoints.push({
                element: waypointElement,
                data: waypoint
            });
        }

        updateWaypointPosition(element, position) {
            if (!this.viewer) return;
            
            const viewerSize = this.viewer.getSize();
            const coords = this.sphericalToScreen(position.yaw, position.pitch, viewerSize);
            
            if (coords) {
                element.style.left = coords.x + 'px';
                element.style.top = coords.y + 'px';
                element.style.display = coords.visible ? 'block' : 'none';
            }
        }

        updateWaypointVisibility(position) {
            this.waypoints.forEach(waypoint => {
                this.updateWaypointPosition(waypoint.element, waypoint.data.position);
            });
        }

        updateWaypointScale(zoomLevel) {
            const scale = Math.max(0.5, Math.min(1.5, 1 / zoomLevel));
            this.waypoints.forEach(waypoint => {
                waypoint.element.style.transform = `translate(-50%, -50%) scale(${scale})`;
            });
        }

        clearWaypoints() {
            this.waypoints.forEach(waypoint => {
                if (waypoint.element && waypoint.element.parentNode) {
                    waypoint.element.parentNode.removeChild(waypoint.element);
                }
            });
            this.waypoints = [];
        }

        updateHotspots() {
            this.clearHotspots();
            
            if (!this.currentRoom.hotspots || this.currentRoom.hotspots.length === 0) {
                return;
            }

            this.currentRoom.hotspots.forEach(hotspot => {
                this.addHotspot(hotspot);
            });
        }

        addHotspot(hotspot) {
            hotspot.isImage = hotspot.media && hotspot.media.type.startsWith('image/');
            hotspot.isVideo = hotspot.media && hotspot.media.type.startsWith('video/');
            
            const template = this.compileTemplate('hotspot', hotspot);
            const hotspotElement = this.createElementFromHTML(template);
            
            hotspotElement.style.position = 'absolute';
            hotspotElement.style.zIndex = '999';
            hotspotElement.style.cursor = 'pointer';
            hotspotElement.style.pointerEvents = 'auto';
            
            this.viewer.container.appendChild(hotspotElement);
            
            this.updateHotspotPosition(hotspotElement, hotspot.position);
            
            hotspotElement.addEventListener('click', (e) => {
                e.stopPropagation();
                this.showHotspotInfo(hotspot.id);
            });
            
            this.hotspots.push({
                element: hotspotElement,
                data: hotspot
            });
        }

        updateHotspotPosition(element, position) {
            if (!this.viewer) return;
            
            const viewerSize = this.viewer.getSize();
            const coords = this.sphericalToScreen(position.yaw, position.pitch, viewerSize);
            
            if (coords) {
                element.style.left = coords.x + 'px';
                element.style.top = coords.y + 'px';
                element.style.display = coords.visible ? 'block' : 'none';
            }
        }

        clearHotspots() {
            this.hotspots.forEach(hotspot => {
                if (hotspot.element && hotspot.element.parentNode) {
                    hotspot.element.parentNode.removeChild(hotspot.element);
                }
            });
            this.hotspots = [];
        }

        showHotspotInfo(hotspotId) {
            const hotspot = this.hotspots.find(h => h.data.id === hotspotId);
            if (!hotspot) return;

            const popup = hotspot.element.querySelector('.hotspot-popup');
            if (popup) {
                popup.style.display = popup.style.display === 'block' ? 'none' : 'block';
            }
        }

        sphericalToScreen(yaw, pitch, viewerSize) {
            if (!this.viewer) return null;
            
            const position = this.viewer.getPosition();
            const fov = this.viewer.getZoomLevel();
            
            const relativeYaw = yaw - position.yaw;
            const relativePitch = pitch - position.pitch;
            
            const fovRadians = (this.settings.initialFov / fov) * (Math.PI / 180);
            const halfFov = fovRadians / 2;
            
            if (Math.abs(relativeYaw) > halfFov || Math.abs(relativePitch) > halfFov) {
                return { x: 0, y: 0, visible: false };
            }
            
            const x = (viewerSize.width / 2) + (relativeYaw / halfFov) * (viewerSize.width / 2);
            const y = (viewerSize.height / 2) - (relativePitch / halfFov) * (viewerSize.height / 2);
            
            return {
                x: Math.max(0, Math.min(viewerSize.width, x)),
                y: Math.max(0, Math.min(viewerSize.height, y)),
                visible: true
            };
        }

        setupControls() {
            if (!this.settings.showNavigation) return;

            const controlsData = {
                propertyName: this.property.title,
                roomName: this.currentRoom.name,
                rooms: this.rooms.map(room => ({
                    ...room,
                    isCurrent: room.id === this.currentRoom.id
                })),
                enableZoom: this.settings.enableZoom,
                enableFullscreen: this.settings.enableFullscreen,
                enableVR: this.settings.enableVR,
                enableGyroscope: this.settings.enableGyroscope,
                showFloorPlan: this.settings.showFloorPlan && this.floorPlans.length > 0
            };

            const template = this.compileTemplate('controls', controlsData);
            const controlsElement = this.createElementFromHTML(template);
            
            this.container.appendChild(controlsElement);
            
            this.bindControlEvents(controlsElement);
        }

        bindControlEvents(controlsElement) {
            if (this.settings.enableZoom) {
                const zoomInBtn = controlsElement.querySelector('.zoom-in');
                const zoomOutBtn = controlsElement.querySelector('.zoom-out');
                
                if (zoomInBtn) {
                    zoomInBtn.addEventListener('click', () => {
                        this.viewer.zoom(this.viewer.getZoomLevel() + 1);
                    });
                }
                
                if (zoomOutBtn) {
                    zoomOutBtn.addEventListener('click', () => {
                        this.viewer.zoom(this.viewer.getZoomLevel() - 1);
                    });
                }
            }

            if (this.settings.enableFullscreen) {
                const fullscreenBtn = controlsElement.querySelector('.fullscreen-toggle');
                if (fullscreenBtn) {
                    fullscreenBtn.addEventListener('click', () => {
                        this.toggleFullscreen();
                    });
                }
            }

            if (this.settings.showFloorPlan) {
                const floorPlanBtn = controlsElement.querySelector('.floor-plan-toggle');
                if (floorPlanBtn) {
                    floorPlanBtn.addEventListener('click', () => {
                        this.showFloorPlan();
                    });
                }
            }

            const roomDropdown = controlsElement.querySelector('.room-dropdown');
            if (roomDropdown) {
                roomDropdown.addEventListener('change', (e) => {
                    this.navigateToRoom(parseInt(e.target.value));
                });
            }
        }

        updateControls() {
            const breadcrumb = this.container.querySelector('.room-breadcrumb .room-name');
            if (breadcrumb) {
                breadcrumb.textContent = this.currentRoom.name;
            }

            const roomDropdown = this.container.querySelector('.room-dropdown');
            if (roomDropdown) {
                roomDropdown.value = this.currentRoom.id;
            }
        }

        toggleFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                this.container.requestFullscreen().catch(err => {
                    console.error('Error attempting to enable fullscreen:', err);
                });
            }
        }

        showFloorPlan() {
            if (this.floorPlans.length === 0) return;

            const floorPlan = this.floorPlans[0];
            const floorPlanData = {
                imageUrl: floorPlan.image,
                rooms: this.rooms.map(room => ({
                    ...room,
                    isActive: room.id === this.currentRoom.id,
                    x: (room.position.x + floorPlan.offset.x) * floorPlan.scale,
                    y: (room.position.y + floorPlan.offset.y) * floorPlan.scale
                })),
                floors: this.floorPlans.map(plan => ({
                    ...plan,
                    isActive: plan.id === floorPlan.id
                })),
                hasMultipleFloors: this.floorPlans.length > 1
            };

            const template = this.compileTemplate('floorplan', floorPlanData);
            const floorPlanElement = this.createElementFromHTML(template);
            
            document.body.appendChild(floorPlanElement);
            
            floorPlanElement.querySelector('.close-floorplan').addEventListener('click', () => {
                document.body.removeChild(floorPlanElement);
            });

            floorPlanElement.addEventListener('click', (e) => {
                if (e.target === floorPlanElement) {
                    document.body.removeChild(floorPlanElement);
                }
            });

            floorPlanElement.querySelectorAll('.room-marker').forEach(marker => {
                marker.addEventListener('click', () => {
                    const roomId = parseInt(marker.dataset.roomId);
                    this.navigateToRoom(roomId);
                    document.body.removeChild(floorPlanElement);
                });
            });
        }

        async preloadRoomImages() {
            if (!this.settings.showLoading) return;

            this.showLoading('Preloading images...', 0);
            
            const imagesToPreload = this.rooms
                .filter(room => room.panorama)
                .map(room => room.panorama);

            for (let i = 0; i < imagesToPreload.length; i++) {
                try {
                    await this.preloadImage(imagesToPreload[i]);
                    const progress = Math.round(((i + 1) / imagesToPreload.length) * 100);
                    this.updateLoadingProgress(progress);
                } catch (error) {
                    console.warn('Failed to preload image:', imagesToPreload[i]);
                }
            }
            
            setTimeout(() => this.hideLoading(), 500);
        }

        preloadImage(src) {
            if (this.preloadedImages.has(src)) {
                return Promise.resolve();
            }

            return new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = () => {
                    this.preloadedImages.set(src, img);
                    resolve();
                };
                img.onerror = reject;
                img.src = src;
            });
        }

        showLoading(text = 'Loading...', progress = null) {
            this.isLoading = true;
            
            let loadingElement = this.container.querySelector('.room3view-loading-overlay');
            
            if (!loadingElement) {
                const template = this.compileTemplate('loading', { 
                    text: text, 
                    progress: progress || 0 
                });
                loadingElement = this.createElementFromHTML(template);
                this.container.appendChild(loadingElement);
            } else {
                loadingElement.querySelector('.loading-text').textContent = text;
                if (progress !== null) {
                    this.updateLoadingProgress(progress);
                }
            }
            
            loadingElement.style.display = 'flex';
        }

        updateLoadingProgress(progress) {
            const loadingElement = this.container.querySelector('.room3view-loading-overlay');
            if (loadingElement) {
                const progressBar = loadingElement.querySelector('.progress-fill');
                const progressText = loadingElement.querySelector('.progress-text');
                
                if (progressBar) {
                    progressBar.style.width = progress + '%';
                }
                if (progressText) {
                    progressText.textContent = progress + '%';
                }
            }
        }

        hideLoading() {
            this.isLoading = false;
            
            const loadingElement = this.container.querySelector('.room3view-loading-overlay');
            if (loadingElement) {
                loadingElement.style.display = 'none';
            }
        }

        showError(message) {
            this.container.innerHTML = `
                <div class="room3view-error">
                    <div class="error-icon">⚠️</div>
                    <div class="error-message">${message}</div>
                    <button class="retry-button" onclick="location.reload()">Retry</button>
                </div>
            `;
        }

        compileTemplate(templateName, data) {
            const template = this.templates[templateName];
            if (!template) {
                console.error('Template not found:', templateName);
                return '';
            }

            return template.replace(/\{\{#if (\w+)\}\}(.*?)\{\{\/if\}\}/gs, (match, condition, content) => {
                return data[condition] ? content : '';
            }).replace(/\{\{#each (\w+)\}\}(.*?)\{\{\/each\}\}/gs, (match, arrayName, content) => {
                const array = data[arrayName];
                if (!Array.isArray(array)) return '';
                return array.map(item => {
                    return content.replace(/\{\{(\w+)\}\}/g, (match, prop) => {
                        return item[prop] || '';
                    });
                }).join('');
            }).replace(/\{\{(\w+)\}\}/g, (match, prop) => {
                return data[prop] || '';
            }).replace(/\{\{\{(\w+)\}\}\}/g, (match, prop) => {
                return data[prop] || '';
            });
        }

        createElementFromHTML(htmlString) {
            const div = document.createElement('div');
            div.innerHTML = htmlString.trim();
            return div.firstChild;
        }

        trackEvent(event, data = {}) {
            if (!room3view_ajax.rest_url) return;

            const eventData = {
                property_id: this.options.propertyId,
                event: event,
                data: data
            };

            fetch(`${room3view_ajax.rest_url}analytics`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(eventData)
            }).catch(error => {
                console.warn('Analytics tracking failed:', error);
            });
        }

        destroy() {
            if (this.viewer) {
                this.viewer.destroy();
                this.viewer = null;
            }
            
            this.clearWaypoints();
            this.clearHotspots();
            this.preloadedImages.clear();
            
            this.eventListeners.forEach((listener, element) => {
                element.removeEventListener(listener.event, listener.handler);
            });
            this.eventListeners.clear();
        }
    }

    window.Room3ViewViewer = Room3ViewViewer;

    $(document).ready(function() {
        $('.room3view-container').each(function() {
            const container = this;
            const propertyId = container.dataset.propertyId;
            const startingRoom = container.dataset.startingRoom;
            
            if (!propertyId) return;
            
            const viewerId = container.querySelector('.room3view-viewer').id;
            
            const viewer = new Room3ViewViewer(viewerId, {
                propertyId: propertyId,
                startingRoom: startingRoom || null,
                width: container.style.width || '100%',
                height: container.style.height || '600px'
            });
            
            container._room3viewer = viewer;
        });
    });

})(jQuery);