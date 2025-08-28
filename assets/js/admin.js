(function($) {
    'use strict';

    class Room3ViewAdmin {
        constructor() {
            this.roomIndex = 0;
            this.mediaFrame = null;
            this.currentTarget = null;
            
            this.init();
        }

        init() {
            this.bindEvents();
            this.initSortable();
            this.initColorPicker();
            this.setupExistingRooms();
        }

        bindEvents() {
            $(document)
                .on('click', '#add-new-room', this.addNewRoom.bind(this))
                .on('click', '.edit-room', this.toggleRoomContent.bind(this))
                .on('click', '.delete-room', this.deleteRoom.bind(this))
                .on('click', '.upload-panorama', this.uploadPanorama.bind(this))
                .on('click', '.remove-panorama', this.removePanorama.bind(this))
                .on('click', '.add-waypoint', this.addWaypoint.bind(this))
                .on('click', '.remove-waypoint', this.removeWaypoint.bind(this))
                .on('change', '.starting-room-checkbox', this.handleStartingRoomChange.bind(this))
                .on('click', '#manage-floor-plans', this.manageFloorPlans.bind(this))
                .on('click', '#preview-3d-view', this.preview3DView.bind(this));
        }

        initSortable() {
            if ($.fn.sortable) {
                $('#rooms-list').sortable({
                    handle: '.room-handle',
                    placeholder: 'room-item-placeholder',
                    tolerance: 'pointer',
                    helper: 'clone',
                    opacity: 0.8,
                    update: this.updateRoomOrder.bind(this)
                });
            }
        }

        initColorPicker() {
            if ($.fn.wpColorPicker) {
                $('.color-field').wpColorPicker();
            }
        }

        setupExistingRooms() {
            $('.room-item').each((index, element) => {
                const $room = $(element);
                const roomId = parseInt($room.data('room-id'));
                
                if (roomId > this.roomIndex) {
                    this.roomIndex = roomId;
                }
            });
            this.roomIndex++;
        }

        addNewRoom() {
            const roomHtml = this.generateRoomHTML({
                id: '',
                name: 'New Room',
                description: '',
                room_type: 'living',
                panorama_image_id: '',
                is_starting_room: false,
                waypoints: []
            }, this.roomIndex);

            $('#rooms-list').append(roomHtml);
            $('.no-rooms-message').hide();
            
            const $newRoom = $('#rooms-list .room-item:last-child');
            $newRoom.find('.room-content').show();
            $newRoom.find('input[name$="[name]"]').focus().select();
            
            this.roomIndex++;
            this.initColorPicker();
        }

        toggleRoomContent(e) {
            e.preventDefault();
            const $room = $(e.target).closest('.room-item');
            const $content = $room.find('.room-content');
            
            $content.slideToggle(300);
        }

        deleteRoom(e) {
            e.preventDefault();
            
            if (!confirm(room3view_admin.strings.confirm_delete)) {
                return;
            }

            const $room = $(e.target).closest('.room-item');
            const roomId = $room.data('room-id');

            if (roomId) {
                this.deleteRoomFromServer(roomId);
            }

            $room.fadeOut(300, function() {
                $(this).remove();
                
                if ($('#rooms-list .room-item').length === 0) {
                    $('.no-rooms-message').show();
                }
            });
        }

        deleteRoomFromServer(roomId) {
            $.post(room3view_admin.ajax_url, {
                action: 'room3view_delete_room',
                nonce: room3view_admin.nonce,
                room_id: roomId
            }).fail(function(xhr) {
                console.error('Failed to delete room from server:', xhr.responseText);
            });
        }

        uploadPanorama(e) {
            e.preventDefault();
            
            this.currentTarget = $(e.target).closest('.media-uploader');
            
            if (this.mediaFrame) {
                this.mediaFrame.open();
                return;
            }

            this.mediaFrame = wp.media({
                title: room3view_admin.strings.select_panorama,
                button: {
                    text: room3view_admin.strings.select_panorama
                },
                library: {
                    type: 'image'
                },
                multiple: false
            });

            this.mediaFrame.on('select', () => {
                const attachment = this.mediaFrame.state().get('selection').first().toJSON();
                this.setPanoramaImage(attachment);
            });

            this.mediaFrame.open();
        }

        setPanoramaImage(attachment) {
            if (!this.currentTarget) return;

            const $idInput = this.currentTarget.find('.panorama-image-id');
            const $preview = this.currentTarget.find('.panorama-preview');
            const $removeBtn = this.currentTarget.find('.remove-panorama');

            $idInput.val(attachment.id);
            $preview.html(`<img src="${attachment.sizes.thumbnail.url}" alt="${attachment.alt}" />`);
            $removeBtn.show();
            
            this.currentTarget = null;
        }

        removePanorama(e) {
            e.preventDefault();
            
            const $uploader = $(e.target).closest('.media-uploader');
            const $idInput = $uploader.find('.panorama-image-id');
            const $preview = $uploader.find('.panorama-preview');
            const $removeBtn = $uploader.find('.remove-panorama');

            $idInput.val('');
            $preview.empty();
            $removeBtn.hide();
        }

        addWaypoint(e) {
            e.preventDefault();
            
            const $room = $(e.target).closest('.room-item');
            const $waypointsList = $room.find('.waypoints-list');
            const roomIndex = $('#rooms-list .room-item').index($room);
            const waypointIndex = $waypointsList.find('.waypoint-item').length;
            
            const waypointHtml = this.generateWaypointHTML(roomIndex, waypointIndex, {
                id: '',
                to_room_id: '',
                label: ''
            });
            
            $waypointsList.append(waypointHtml);
        }

        removeWaypoint(e) {
            e.preventDefault();
            $(e.target).closest('.waypoint-item').fadeOut(200, function() {
                $(this).remove();
            });
        }

        handleStartingRoomChange(e) {
            if ($(e.target).is(':checked')) {
                $('.starting-room-checkbox').not(e.target).prop('checked', false);
            }
        }

        updateRoomOrder() {
            $('#rooms-list .room-item').each(function(index) {
                $(this).find('input[name*="[sort_order]"]').val(index);
            });
        }

        manageFloorPlans(e) {
            e.preventDefault();
            
            const propertyId = $('input[name="property_id"]').val();
            
            if (!propertyId) {
                alert('Please save the property first before managing floor plans.');
                return;
            }

            this.openFloorPlanManager(propertyId);
        }

        openFloorPlanManager(propertyId) {
            const modal = this.createModal('Manage Floor Plans', this.getFloorPlanManagerHTML());
            $('body').append(modal);
            
            const $modal = $('#floor-plan-modal');
            $modal.find('.close-modal, .modal-overlay').on('click', function() {
                $modal.remove();
            });
            
            this.loadFloorPlans(propertyId);
        }

        createModal(title, content) {
            return `
                <div id="floor-plan-modal" class="room3view-modal">
                    <div class="modal-overlay"></div>
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2>${title}</h2>
                            <button class="close-modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            ${content}
                        </div>
                    </div>
                </div>
            `;
        }

        getFloorPlanManagerHTML() {
            return `
                <div class="floor-plan-manager">
                    <div class="floor-plan-toolbar">
                        <button type="button" class="button button-primary" id="add-floor-plan">
                            Add Floor Plan
                        </button>
                    </div>
                    <div id="floor-plans-list">
                        <div class="loading">Loading floor plans...</div>
                    </div>
                </div>
            `;
        }

        loadFloorPlans(propertyId) {
            $.get(`${room3view_admin.ajax_url}?action=room3view_get_floor_plans&property_id=${propertyId}&nonce=${room3view_admin.nonce}`)
                .done((response) => {
                    if (response.success) {
                        this.renderFloorPlans(response.data);
                    } else {
                        $('#floor-plans-list').html('<div class="error">Failed to load floor plans.</div>');
                    }
                })
                .fail(() => {
                    $('#floor-plans-list').html('<div class="error">Failed to load floor plans.</div>');
                });
        }

        renderFloorPlans(floorPlans) {
            let html = '';
            
            if (floorPlans.length === 0) {
                html = '<div class="no-floor-plans">No floor plans added yet.</div>';
            } else {
                floorPlans.forEach((plan, index) => {
                    html += this.generateFloorPlanHTML(plan, index);
                });
            }
            
            $('#floor-plans-list').html(html);
        }

        generateFloorPlanHTML(plan, index) {
            return `
                <div class="floor-plan-item" data-plan-id="${plan.id}">
                    <div class="floor-plan-header">
                        <h4>Floor ${plan.floor_level}: ${plan.name || 'Unnamed'}</h4>
                        <div class="floor-plan-actions">
                            <button class="button-link edit-floor-plan">Edit</button>
                            <button class="button-link delete-floor-plan">Delete</button>
                        </div>
                    </div>
                    <div class="floor-plan-preview">
                        ${plan.image_url ? `<img src="${plan.image_url}" alt="Floor Plan" />` : '<div class="no-image">No image uploaded</div>'}
                    </div>
                </div>
            `;
        }

        preview3DView(e) {
            e.preventDefault();
            
            const propertyId = $('input[name="property_id"]').val();
            
            if (!propertyId) {
                alert('Please save the property first before previewing.');
                return;
            }

            $.post(room3view_admin.ajax_url, {
                action: 'room3view_preview_property',
                nonce: room3view_admin.nonce,
                property_id: propertyId
            }).done((response) => {
                if (response.success && response.data.preview_url) {
                    window.open(response.data.preview_url, '_blank');
                } else {
                    alert('Failed to generate preview URL.');
                }
            }).fail(() => {
                alert('Failed to generate preview URL.');
            });
        }

        generateRoomHTML(room, index) {
            const roomTypes = {
                living: 'Living Room',
                bedroom: 'Bedroom',
                kitchen: 'Kitchen',
                bathroom: 'Bathroom',
                dining: 'Dining Room',
                office: 'Office',
                hallway: 'Hallway',
                exterior: 'Exterior',
                other: 'Other'
            };

            let roomTypeOptions = '';
            Object.keys(roomTypes).forEach(key => {
                const selected = room.room_type === key ? 'selected' : '';
                roomTypeOptions += `<option value="${key}" ${selected}>${roomTypes[key]}</option>`;
            });

            let waypointsHTML = '';
            if (room.waypoints && room.waypoints.length > 0) {
                room.waypoints.forEach((waypoint, wpIndex) => {
                    waypointsHTML += this.generateWaypointHTML(index, wpIndex, waypoint);
                });
            }

            return `
                <div class="room-item" data-room-id="${room.id}">
                    <div class="room-header">
                        <span class="room-handle dashicons dashicons-move"></span>
                        <h3 class="room-title">${room.name}</h3>
                        <div class="room-actions">
                            <button type="button" class="button-link edit-room" data-room-id="${room.id}">
                                <span class="dashicons dashicons-edit"></span>
                            </button>
                            <button type="button" class="button-link delete-room" data-room-id="${room.id}">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    <div class="room-content" style="display: none;">
                        <div class="room-field">
                            <label>Room Name</label>
                            <input type="text" name="rooms[${index}][name]" value="${room.name}" class="regular-text" />
                        </div>
                        
                        <div class="room-field">
                            <label>Room Type</label>
                            <select name="rooms[${index}][room_type]">
                                ${roomTypeOptions}
                            </select>
                        </div>
                        
                        <div class="room-field">
                            <label>360° Panorama Image</label>
                            <div class="media-uploader">
                                <input type="hidden" name="rooms[${index}][panorama_image_id]" value="${room.panorama_image_id}" class="panorama-image-id" />
                                <button type="button" class="button upload-panorama">Select Panorama</button>
                                <button type="button" class="button remove-panorama" ${!room.panorama_image_id ? 'style="display:none;"' : ''}>Remove</button>
                                <div class="panorama-preview">
                                    ${room.panorama_image_id ? `<img src="${room.thumbnail_url || ''}" alt="Panorama Preview" />` : ''}
                                </div>
                            </div>
                        </div>
                        
                        <div class="room-field">
                            <label>Description</label>
                            <textarea name="rooms[${index}][description]" rows="3" class="large-text">${room.description}</textarea>
                        </div>
                        
                        <div class="room-field">
                            <label>
                                <input type="checkbox" name="rooms[${index}][is_starting_room]" value="1" ${room.is_starting_room ? 'checked' : ''} class="starting-room-checkbox" />
                                Set as starting room
                            </label>
                        </div>
                        
                        <div class="room-waypoints">
                            <h4>Waypoints to Other Rooms</h4>
                            <button type="button" class="button add-waypoint" data-room-id="${room.id}">Add Waypoint</button>
                            <div class="waypoints-list">
                                ${waypointsHTML}
                            </div>
                        </div>
                        
                        <input type="hidden" name="rooms[${index}][id]" value="${room.id}" />
                    </div>
                </div>
            `;
        }

        generateWaypointHTML(roomIndex, waypointIndex, waypoint) {
            const allRooms = this.getAllRooms();
            let roomOptions = '<option value="">Select target room</option>';
            
            allRooms.forEach(room => {
                const selected = waypoint.to_room_id == room.id ? 'selected' : '';
                roomOptions += `<option value="${room.id}" ${selected}>${room.name}</option>`;
            });

            return `
                <div class="waypoint-item">
                    <select name="rooms[${roomIndex}][waypoints][${waypointIndex}][to_room_id]">
                        ${roomOptions}
                    </select>
                    <input type="text" name="rooms[${roomIndex}][waypoints][${waypointIndex}][label]" value="${waypoint.label}" placeholder="Label" />
                    <input type="hidden" name="rooms[${roomIndex}][waypoints][${waypointIndex}][id]" value="${waypoint.id}" />
                    <button type="button" class="button-link remove-waypoint">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            `;
        }

        getAllRooms() {
            const rooms = [];
            $('#rooms-list .room-item').each(function() {
                const $room = $(this);
                const name = $room.find('input[name*="[name]"]').val() || $room.find('.room-title').text();
                const id = $room.data('room-id') || $room.find('input[name*="[id]"]').val();
                
                if (name && id) {
                    rooms.push({ id, name });
                }
            });
            return rooms;
        }
    }

    $(document).ready(function() {
        if ($('#room3view-rooms-container').length > 0) {
            new Room3ViewAdmin();
        }
    });

})(jQuery);