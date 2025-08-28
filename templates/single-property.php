<?php
/**
 * Single Room3View Property Template
 * 
 * This template can be overridden by copying it to your active theme's folder
 */

get_header(); ?>

<div class="room3view-single-property">
    <?php while (have_posts()) : the_post(); ?>
        
        <article id="post-<?php the_ID(); ?>" <?php post_class('room3view-property-article'); ?>>
            
            <header class="property-header">
                <h1 class="property-title"><?php the_title(); ?></h1>
                
                <?php if (has_excerpt()) : ?>
                    <div class="property-excerpt">
                        <?php the_excerpt(); ?>
                    </div>
                <?php endif; ?>
                
                <?php
                $categories = get_the_terms(get_the_ID(), 'room3view_category');
                if ($categories && !is_wp_error($categories)) : ?>
                    <div class="property-categories">
                        <span class="categories-label"><?php _e('Categories:', 'room3view'); ?></span>
                        <?php 
                        $category_names = array_map(function($cat) {
                            return '<a href="' . get_term_link($cat) . '">' . $cat->name . '</a>';
                        }, $categories);
                        echo implode(', ', $category_names);
                        ?>
                    </div>
                <?php endif; ?>
            </header>
            
            <div class="property-content">
                
                <div class="property-viewer">
                    <?php
                    $property = Room3View_Database::get_property(get_the_ID());
                    if ($property) {
                        $rooms = Room3View_Database::get_property_rooms($property['id']);
                        
                        if (!empty($rooms)) {
                            echo do_shortcode('[room3view id="' . get_the_ID() . '" width="100%" height="70vh"]');
                        } else {
                            echo '<div class="no-rooms-message">';
                            echo '<p>' . __('No rooms available for this property yet.', 'room3view') . '</p>';
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="no-property-data">';
                        echo '<p>' . __('Property data not found.', 'room3view') . '</p>';
                        echo '</div>';
                    }
                    ?>
                </div>
                
                <?php if (get_the_content()) : ?>
                    <div class="property-description">
                        <h2><?php _e('About This Property', 'room3view'); ?></h2>
                        <?php the_content(); ?>
                    </div>
                <?php endif; ?>
                
                <?php
                if ($property && $property['address']) : ?>
                    <div class="property-details">
                        <h3><?php _e('Property Details', 'room3view'); ?></h3>
                        <div class="property-address">
                            <strong><?php _e('Address:', 'room3view'); ?></strong>
                            <span><?php echo esc_html($property['address']); ?></span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($property && !empty($rooms)) : ?>
                    <div class="rooms-list">
                        <h3><?php _e('Available Rooms', 'room3view'); ?></h3>
                        <div class="rooms-grid">
                            <?php foreach ($rooms as $room) : ?>
                                <div class="room-card" data-room-id="<?php echo $room['id']; ?>">
                                    <div class="room-thumbnail">
                                        <?php if ($room['thumbnail_id']) : ?>
                                            <?php echo wp_get_attachment_image($room['thumbnail_id'], 'medium', false, array('alt' => $room['name'])); ?>
                                        <?php elseif ($room['panorama_image_id']) : ?>
                                            <?php echo wp_get_attachment_image($room['panorama_image_id'], 'medium', false, array('alt' => $room['name'])); ?>
                                        <?php else : ?>
                                            <div class="no-thumbnail">
                                                <span class="dashicons dashicons-building"></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="room-info">
                                        <h4 class="room-name"><?php echo esc_html($room['name']); ?></h4>
                                        
                                        <?php if ($room['room_type']) : ?>
                                            <div class="room-type">
                                                <span class="type-label"><?php echo esc_html(ucfirst(str_replace('_', ' ', $room['room_type']))); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($room['description']) : ?>
                                            <div class="room-description">
                                                <p><?php echo esc_html($room['description']); ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <button class="view-room-btn" data-room-id="<?php echo $room['id']; ?>">
                                            <?php _e('View Room', 'room3view'); ?>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
            </div>
            
            <footer class="property-footer">
                <div class="property-meta">
                    <div class="publish-date">
                        <?php _e('Published:', 'room3view'); ?>
                        <time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time>
                    </div>
                    
                    <?php if (get_the_modified_date() !== get_the_date()) : ?>
                        <div class="modified-date">
                            <?php _e('Updated:', 'room3view'); ?>
                            <time datetime="<?php echo get_the_modified_date('c'); ?>"><?php echo get_the_modified_date(); ?></time>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="property-sharing">
                    <h4><?php _e('Share This Property', 'room3view'); ?></h4>
                    <div class="social-buttons">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(get_permalink()); ?>" target="_blank" rel="noopener" class="share-btn facebook">
                            <?php _e('Facebook', 'room3view'); ?>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(get_permalink()); ?>&text=<?php echo urlencode(get_the_title()); ?>" target="_blank" rel="noopener" class="share-btn twitter">
                            <?php _e('Twitter', 'room3view'); ?>
                        </a>
                        <a href="mailto:?subject=<?php echo urlencode(get_the_title()); ?>&body=<?php echo urlencode(get_permalink()); ?>" class="share-btn email">
                            <?php _e('Email', 'room3view'); ?>
                        </a>
                        <button class="share-btn copy-link" data-url="<?php echo get_permalink(); ?>">
                            <?php _e('Copy Link', 'room3view'); ?>
                        </button>
                    </div>
                </div>
            </footer>
            
        </article>
        
        <?php
        if (comments_open() || get_comments_number()) {
            comments_template();
        }
        ?>
        
    <?php endwhile; ?>
</div>

<style>
.room3view-single-property {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.property-header {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #eee;
}

.property-title {
    font-size: 2.5em;
    margin-bottom: 15px;
    color: #333;
}

.property-excerpt {
    font-size: 1.2em;
    color: #666;
    margin-bottom: 15px;
}

.property-categories {
    font-size: 14px;
    color: #888;
}

.property-categories a {
    color: #007cba;
    text-decoration: none;
}

.property-categories a:hover {
    text-decoration: underline;
}

.property-viewer {
    margin-bottom: 40px;
}

.no-rooms-message,
.no-property-data {
    text-align: center;
    padding: 60px 20px;
    background: #f9f9f9;
    border-radius: 8px;
    color: #666;
}

.property-description {
    margin-bottom: 40px;
}

.property-description h2 {
    color: #333;
    border-bottom: 2px solid #007cba;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.property-details {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 40px;
}

.property-details h3 {
    margin-top: 0;
    color: #333;
}

.property-address {
    font-size: 16px;
}

.rooms-list {
    margin-bottom: 40px;
}

.rooms-list h3 {
    color: #333;
    border-bottom: 2px solid #007cba;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.rooms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.room-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.3s ease;
    cursor: pointer;
}

.room-card:hover {
    border-color: #007cba;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.room-thumbnail {
    height: 200px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f5f5;
}

.room-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-thumbnail {
    font-size: 48px;
    color: #ccc;
}

.room-info {
    padding: 20px;
}

.room-name {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 18px;
}

.room-type {
    margin-bottom: 10px;
}

.type-label {
    background: #007cba;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    text-transform: uppercase;
}

.room-description {
    margin-bottom: 15px;
    color: #666;
    font-size: 14px;
}

.view-room-btn {
    background: #007cba;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    transition: background-color 0.3s ease;
}

.view-room-btn:hover {
    background: #005a8b;
}

.property-footer {
    border-top: 2px solid #eee;
    padding-top: 20px;
    margin-top: 40px;
}

.property-meta {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
    font-size: 14px;
    color: #666;
}

.property-sharing h4 {
    margin-bottom: 15px;
    color: #333;
}

.social-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.share-btn {
    background: #333;
    color: white;
    padding: 8px 16px;
    text-decoration: none;
    border-radius: 4px;
    font-size: 14px;
    border: none;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.share-btn:hover {
    background: #555;
    color: white;
}

.share-btn.facebook {
    background: #3b5998;
}

.share-btn.twitter {
    background: #1da1f2;
}

.share-btn.email {
    background: #34495e;
}

@media (max-width: 768px) {
    .room3view-single-property {
        padding: 15px;
    }
    
    .property-title {
        font-size: 2em;
    }
    
    .rooms-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .property-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .social-buttons {
        justify-content: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle room card clicks
    document.querySelectorAll('.room-card').forEach(function(card) {
        card.addEventListener('click', function() {
            const roomId = this.dataset.roomId;
            const viewer = document.querySelector('.room3view-container');
            
            if (viewer && viewer._room3viewer) {
                viewer._room3viewer.navigateToRoom(parseInt(roomId));
                viewer.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
    
    // Handle view room button clicks
    document.querySelectorAll('.view-room-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const roomId = this.dataset.roomId;
            const viewer = document.querySelector('.room3view-container');
            
            if (viewer && viewer._room3viewer) {
                viewer._room3viewer.navigateToRoom(parseInt(roomId));
                viewer.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
    
    // Handle copy link button
    document.querySelectorAll('.copy-link').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const url = this.dataset.url;
            
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function() {
                    btn.textContent = 'Copied!';
                    setTimeout(function() {
                        btn.textContent = 'Copy Link';
                    }, 2000);
                });
            } else {
                // Fallback for older browsers
                const tempInput = document.createElement('input');
                tempInput.value = url;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                
                btn.textContent = 'Copied!';
                setTimeout(function() {
                    btn.textContent = 'Copy Link';
                }, 2000);
            }
        });
    });
});
</script>

<?php get_footer(); ?>