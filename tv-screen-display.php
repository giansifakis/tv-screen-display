<?php
/**
 * Plugin Name: TV Screen Display
 * Description: Create standalone TV display pages that rotate custom items with images, galleries, videos, titles and QR codes.
 * Version: 1.0.0
 * Author: Giannis Sifakis
 * Text Domain: tv-screen-display
 */

if (!defined('ABSPATH')) {
    exit;
}

final class TSD_TV_Screen_Display {
    const VERSION = '1.0.0';
    const DISPLAY_CPT = 'tsd_display';
    const ITEM_CPT = 'tsd_item';

    public function __construct() {
        add_action('init', [$this, 'register_post_types']);
        add_action('add_meta_boxes', [$this, 'register_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_boxes']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('template_redirect', [$this, 'render_standalone_display']);
        add_filter('manage_' . self::DISPLAY_CPT . '_posts_columns', [$this, 'display_columns']);
        add_action('manage_' . self::DISPLAY_CPT . '_posts_custom_column', [$this, 'display_column_content'], 10, 2);
        add_filter('manage_' . self::ITEM_CPT . '_posts_columns', [$this, 'item_columns']);
        add_action('manage_' . self::ITEM_CPT . '_posts_custom_column', [$this, 'item_column_content'], 10, 2);
    }

    public static function activate() {
        $plugin = new self();
        $plugin->register_post_types();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    public function register_post_types() {
        register_post_type(self::DISPLAY_CPT, [
            'labels' => [
                'name' => __('TV Displays', 'tv-screen-display'),
                'singular_name' => __('TV Display', 'tv-screen-display'),
                'add_new_item' => __('Add New TV Display', 'tv-screen-display'),
                'edit_item' => __('Edit TV Display', 'tv-screen-display'),
                'new_item' => __('New TV Display', 'tv-screen-display'),
                'view_item' => __('View TV Display', 'tv-screen-display'),
                'search_items' => __('Search TV Displays', 'tv-screen-display'),
            ],
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-desktop',
            'supports' => ['title', 'page-attributes'],
            'has_archive' => false,
            'rewrite' => [
                'slug' => 'tv-display',
                'with_front' => false,
            ],
            'show_in_rest' => true,
        ]);

        register_post_type(self::ITEM_CPT, [
            'labels' => [
                'name' => __('TV Items', 'tv-screen-display'),
                'singular_name' => __('TV Item', 'tv-screen-display'),
                'add_new_item' => __('Add New TV Item', 'tv-screen-display'),
                'edit_item' => __('Edit TV Item', 'tv-screen-display'),
                'new_item' => __('New TV Item', 'tv-screen-display'),
                'search_items' => __('Search TV Items', 'tv-screen-display'),
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=' . self::DISPLAY_CPT,
            'supports' => ['title', 'thumbnail', 'page-attributes'],
            'has_archive' => false,
            'show_in_rest' => true,
        ]);
    }

    public function register_meta_boxes() {
        add_meta_box(
            'tsd_display_settings',
            __('TV Display Settings', 'tv-screen-display'),
            [$this, 'render_display_settings_box'],
            self::DISPLAY_CPT,
            'normal',
            'high'
        );

        add_meta_box(
            'tsd_item_settings',
            __('TV Item Settings', 'tv-screen-display'),
            [$this, 'render_item_settings_box'],
            self::ITEM_CPT,
            'normal',
            'high'
        );
    }

    public function render_display_settings_box($post) {
        wp_nonce_field('tsd_save_display_settings', 'tsd_display_nonce');

        $label = get_post_meta($post->ID, '_tsd_label', true) ?: 'Scan to open';
        $qr_caption = get_post_meta($post->ID, '_tsd_qr_caption', true) ?: 'Scan the QR code to learn more.';
        $reload_minutes = get_post_meta($post->ID, '_tsd_reload_minutes', true) ?: 30;
        $default_duration = get_post_meta($post->ID, '_tsd_default_duration', true) ?: 12;
        $layout = get_post_meta($post->ID, '_tsd_layout', true) ?: 'media_left';
        $display_url = get_permalink($post->ID);
        ?>
        <style>
            .tsd-admin-grid { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 14px 20px; align-items: center; }
            .tsd-admin-grid input, .tsd-admin-grid select { width: 100%; max-width: 520px; }
            .tsd-help { color: #646970; margin-top: 6px; }
            .tsd-url-box { padding: 14px 16px; background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 6px; }
        </style>

        <div class="tsd-url-box">
            <strong><?php esc_html_e('Standalone TV URL:', 'tv-screen-display'); ?></strong><br>
            <a href="<?php echo esc_url($display_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($display_url); ?></a>
            <p class="tsd-help"><?php esc_html_e('Open this URL on the TV screen. This plugin renders the page without your theme header, footer or normal layout.', 'tv-screen-display'); ?></p>
        </div>

        <p></p>

        <div class="tsd-admin-grid">
            <label for="tsd_label"><strong><?php esc_html_e('Small label', 'tv-screen-display'); ?></strong></label>
            <input type="text" id="tsd_label" name="tsd_label" value="<?php echo esc_attr($label); ?>">

            <label for="tsd_qr_caption"><strong><?php esc_html_e('QR caption', 'tv-screen-display'); ?></strong></label>
            <input type="text" id="tsd_qr_caption" name="tsd_qr_caption" value="<?php echo esc_attr($qr_caption); ?>">

            <label for="tsd_default_duration"><strong><?php esc_html_e('Default slide duration', 'tv-screen-display'); ?></strong></label>
            <input type="number" min="3" step="1" id="tsd_default_duration" name="tsd_default_duration" value="<?php echo esc_attr($default_duration); ?>">

            <label for="tsd_reload_minutes"><strong><?php esc_html_e('Auto-refresh page every', 'tv-screen-display'); ?></strong></label>
            <input type="number" min="0" step="1" id="tsd_reload_minutes" name="tsd_reload_minutes" value="<?php echo esc_attr($reload_minutes); ?>">

            <label for="tsd_layout"><strong><?php esc_html_e('Layout', 'tv-screen-display'); ?></strong></label>
            <select id="tsd_layout" name="tsd_layout">
                <option value="media_left" <?php selected($layout, 'media_left'); ?>><?php esc_html_e('Media left / QR right', 'tv-screen-display'); ?></option>
                <option value="media_right" <?php selected($layout, 'media_right'); ?>><?php esc_html_e('QR left / Media right', 'tv-screen-display'); ?></option>
            </select>
        </div>
        <?php
    }

    public function render_item_settings_box($post) {
        wp_nonce_field('tsd_save_item_settings', 'tsd_item_nonce');

        $display_id = absint(get_post_meta($post->ID, '_tsd_display_id', true));
        $media_type = get_post_meta($post->ID, '_tsd_media_type', true) ?: 'image';
        $gallery_ids = get_post_meta($post->ID, '_tsd_gallery_ids', true);
        $video_url = get_post_meta($post->ID, '_tsd_video_url', true);
        $qr_url = get_post_meta($post->ID, '_tsd_qr_url', true);
        $duration = get_post_meta($post->ID, '_tsd_duration', true);
        $description = get_post_meta($post->ID, '_tsd_description', true);

        $displays = get_posts([
            'post_type' => self::DISPLAY_CPT,
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        ?>
        <style>
            .tsd-admin-grid { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 14px 20px; align-items: center; }
            .tsd-admin-grid input, .tsd-admin-grid select, .tsd-admin-grid textarea { width: 100%; max-width: 620px; }
            .tsd-help { color: #646970; margin-top: 6px; }
            .tsd-gallery-preview { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
            .tsd-gallery-preview img { width: 72px; height: 72px; object-fit: cover; border-radius: 6px; border: 1px solid #dcdcde; }
        </style>

        <div class="tsd-admin-grid">
            <label for="tsd_display_id"><strong><?php esc_html_e('TV Display', 'tv-screen-display'); ?></strong></label>
            <select id="tsd_display_id" name="tsd_display_id" required>
                <option value=""><?php esc_html_e('Select display', 'tv-screen-display'); ?></option>
                <?php foreach ($displays as $display) : ?>
                    <option value="<?php echo esc_attr($display->ID); ?>" <?php selected($display_id, $display->ID); ?>>
                        <?php echo esc_html(get_the_title($display)); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="tsd_media_type"><strong><?php esc_html_e('Media type', 'tv-screen-display'); ?></strong></label>
            <select id="tsd_media_type" name="tsd_media_type">
                <option value="image" <?php selected($media_type, 'image'); ?>><?php esc_html_e('Featured image', 'tv-screen-display'); ?></option>
                <option value="gallery" <?php selected($media_type, 'gallery'); ?>><?php esc_html_e('Image carousel', 'tv-screen-display'); ?></option>
                <option value="video" <?php selected($media_type, 'video'); ?>><?php esc_html_e('Video', 'tv-screen-display'); ?></option>
            </select>

            <label><strong><?php esc_html_e('Carousel images', 'tv-screen-display'); ?></strong></label>
            <div>
                <input type="hidden" id="tsd_gallery_ids" name="tsd_gallery_ids" value="<?php echo esc_attr($gallery_ids); ?>">
                <button type="button" class="button" id="tsd_select_gallery"><?php esc_html_e('Select carousel images', 'tv-screen-display'); ?></button>
                <button type="button" class="button" id="tsd_clear_gallery"><?php esc_html_e('Clear', 'tv-screen-display'); ?></button>
                <div class="tsd-gallery-preview" id="tsd_gallery_preview">
                    <?php
                    if (!empty($gallery_ids)) {
                        foreach (array_filter(array_map('absint', explode(',', $gallery_ids))) as $attachment_id) {
                            $thumb = wp_get_attachment_image_url($attachment_id, 'thumbnail');
                            if ($thumb) {
                                echo '<img src="' . esc_url($thumb) . '" alt="">';
                            }
                        }
                    }
                    ?>
                </div>
                <p class="tsd-help"><?php esc_html_e('Used only when Media type is Image carousel.', 'tv-screen-display'); ?></p>
            </div>

            <label for="tsd_video_url"><strong><?php esc_html_e('Video URL', 'tv-screen-display'); ?></strong></label>
            <div>
                <input type="url" id="tsd_video_url" name="tsd_video_url" value="<?php echo esc_attr($video_url); ?>" placeholder="https://example.com/video.mp4">
                <p class="tsd-help"><?php esc_html_e('Use a direct MP4 URL for reliable TV autoplay. The video is muted automatically.', 'tv-screen-display'); ?></p>
            </div>

            <label for="tsd_qr_url"><strong><?php esc_html_e('QR URL', 'tv-screen-display'); ?></strong></label>
            <input type="url" id="tsd_qr_url" name="tsd_qr_url" value="<?php echo esc_attr($qr_url); ?>" placeholder="https://example.com/page">

            <label for="tsd_duration"><strong><?php esc_html_e('Slide duration', 'tv-screen-display'); ?></strong></label>
            <div>
                <input type="number" min="3" step="1" id="tsd_duration" name="tsd_duration" value="<?php echo esc_attr($duration); ?>" placeholder="12">
                <p class="tsd-help"><?php esc_html_e('In seconds. Leave empty to use the default duration from the selected TV Display.', 'tv-screen-display'); ?></p>
            </div>

            <label for="tsd_description"><strong><?php esc_html_e('Optional short text', 'tv-screen-display'); ?></strong></label>
            <textarea id="tsd_description" name="tsd_description" rows="4"><?php echo esc_textarea($description); ?></textarea>
        </div>
        <?php
    }

    public function save_meta_boxes($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $post_type = get_post_type($post_id);

        if ($post_type === self::DISPLAY_CPT) {
            if (!isset($_POST['tsd_display_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tsd_display_nonce'])), 'tsd_save_display_settings')) {
                return;
            }

            update_post_meta($post_id, '_tsd_label', isset($_POST['tsd_label']) ? sanitize_text_field(wp_unslash($_POST['tsd_label'])) : '');
            update_post_meta($post_id, '_tsd_qr_caption', isset($_POST['tsd_qr_caption']) ? sanitize_text_field(wp_unslash($_POST['tsd_qr_caption'])) : '');
            update_post_meta($post_id, '_tsd_default_duration', isset($_POST['tsd_default_duration']) ? max(3, absint($_POST['tsd_default_duration'])) : 12);
            update_post_meta($post_id, '_tsd_reload_minutes', isset($_POST['tsd_reload_minutes']) ? absint($_POST['tsd_reload_minutes']) : 30);

            $layout = isset($_POST['tsd_layout']) ? sanitize_key(wp_unslash($_POST['tsd_layout'])) : 'media_left';
            update_post_meta($post_id, '_tsd_layout', in_array($layout, ['media_left', 'media_right'], true) ? $layout : 'media_left');
        }

        if ($post_type === self::ITEM_CPT) {
            if (!isset($_POST['tsd_item_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tsd_item_nonce'])), 'tsd_save_item_settings')) {
                return;
            }

            $media_type = isset($_POST['tsd_media_type']) ? sanitize_key(wp_unslash($_POST['tsd_media_type'])) : 'image';
            $media_type = in_array($media_type, ['image', 'gallery', 'video'], true) ? $media_type : 'image';

            $gallery_ids = isset($_POST['tsd_gallery_ids']) ? sanitize_text_field(wp_unslash($_POST['tsd_gallery_ids'])) : '';
            $gallery_ids = implode(',', array_filter(array_map('absint', explode(',', $gallery_ids))));

            update_post_meta($post_id, '_tsd_display_id', isset($_POST['tsd_display_id']) ? absint($_POST['tsd_display_id']) : 0);
            update_post_meta($post_id, '_tsd_media_type', $media_type);
            update_post_meta($post_id, '_tsd_gallery_ids', $gallery_ids);
            update_post_meta($post_id, '_tsd_video_url', isset($_POST['tsd_video_url']) ? esc_url_raw(wp_unslash($_POST['tsd_video_url'])) : '');
            update_post_meta($post_id, '_tsd_qr_url', isset($_POST['tsd_qr_url']) ? esc_url_raw(wp_unslash($_POST['tsd_qr_url'])) : '');
            update_post_meta($post_id, '_tsd_duration', isset($_POST['tsd_duration']) ? absint($_POST['tsd_duration']) : '');
            update_post_meta($post_id, '_tsd_description', isset($_POST['tsd_description']) ? sanitize_textarea_field(wp_unslash($_POST['tsd_description'])) : '');
        }
    }

    public function admin_assets($hook) {
        global $post_type;

        if ($post_type !== self::ITEM_CPT) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_script(
            'tsd-admin',
            plugin_dir_url(__FILE__) . 'assets/js/admin.js',
            ['jquery'],
            self::VERSION,
            true
        );
    }

    public function render_standalone_display() {
        if (!is_singular(self::DISPLAY_CPT)) {
            return;
        }

        global $post;

        status_header(200);
        nocache_headers();

        $display_id = $post->ID;
        $label = get_post_meta($display_id, '_tsd_label', true) ?: 'Scan to open';
        $qr_caption = get_post_meta($display_id, '_tsd_qr_caption', true) ?: 'Scan the QR code to learn more.';
        $default_duration = absint(get_post_meta($display_id, '_tsd_default_duration', true)) ?: 12;
        $reload_minutes = absint(get_post_meta($display_id, '_tsd_reload_minutes', true));
        $layout = get_post_meta($display_id, '_tsd_layout', true) ?: 'media_left';

        $items = new WP_Query([
            'post_type' => self::ITEM_CPT,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => '_tsd_display_id',
                    'value' => $display_id,
                    'compare' => '=',
                ],
            ],
            'orderby' => [
                'menu_order' => 'ASC',
                'date' => 'DESC',
            ],
        ]);

        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html(get_the_title($display_id)); ?></title>
    <?php wp_print_styles(); ?>
    <link rel="stylesheet" href="<?php echo esc_url(plugin_dir_url(__FILE__) . 'assets/css/tv-screen.css?ver=' . self::VERSION); ?>">
</head>
<body class="tsd-body">
    <main class="tsd-screen <?php echo esc_attr($layout === 'media_right' ? 'tsd-layout-media-right' : 'tsd-layout-media-left'); ?>" data-reload-minutes="<?php echo esc_attr($reload_minutes); ?>">
        <?php if ($items->have_posts()) : ?>
            <?php while ($items->have_posts()) : $items->the_post(); ?>
                <?php
                $item_id = get_the_ID();
                $media_type = get_post_meta($item_id, '_tsd_media_type', true) ?: 'image';
                $gallery_ids = get_post_meta($item_id, '_tsd_gallery_ids', true);
                $video_url = get_post_meta($item_id, '_tsd_video_url', true);
                $qr_url = get_post_meta($item_id, '_tsd_qr_url', true) ?: get_permalink($display_id);
                $duration = absint(get_post_meta($item_id, '_tsd_duration', true)) ?: $default_duration;
                $description = get_post_meta($item_id, '_tsd_description', true);
                $featured_image = get_the_post_thumbnail_url($item_id, 'full');
                ?>

                <section class="tsd-slide" data-duration="<?php echo esc_attr($duration * 1000); ?>">
                    <div class="tsd-media">
                        <?php if ($media_type === 'video' && $video_url) : ?>
                            <video muted playsinline preload="auto">
                                <source src="<?php echo esc_url($video_url); ?>">
                            </video>
                        <?php elseif ($media_type === 'gallery' && $gallery_ids) : ?>
                            <div class="tsd-gallery">
                                <?php foreach (array_filter(array_map('absint', explode(',', $gallery_ids))) as $index => $attachment_id) : ?>
                                    <?php $image_url = wp_get_attachment_image_url($attachment_id, 'full'); ?>
                                    <?php if ($image_url) : ?>
                                        <img src="<?php echo esc_url($image_url); ?>" alt="" class="<?php echo $index === 0 ? 'is-active' : ''; ?>">
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($featured_image) : ?>
                            <img src="<?php echo esc_url($featured_image); ?>" alt="<?php echo esc_attr(get_the_title()); ?>">
                        <?php else : ?>
                            <div class="tsd-media-placeholder"><?php esc_html_e('No media selected', 'tv-screen-display'); ?></div>
                        <?php endif; ?>
                    </div>

                    <aside class="tsd-panel">
                        <div class="tsd-copy">
                            <p class="tsd-label"><?php echo esc_html($label); ?></p>
                            <h1 class="tsd-title"><?php the_title(); ?></h1>
                            <?php if ($description) : ?>
                                <p class="tsd-description"><?php echo nl2br(esc_html($description)); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="tsd-qr-card">
                            <img
                                class="tsd-qr-image"
                                src="<?php echo esc_url($this->get_qr_src($qr_url)); ?>"
                                alt="<?php echo esc_attr__('QR code', 'tv-screen-display'); ?>"
                            >
                            <p><?php echo esc_html($qr_caption); ?></p>
                        </div>
                    </aside>
                </section>
            <?php endwhile; ?>
            <?php wp_reset_postdata(); ?>
        <?php else : ?>
            <div class="tsd-empty">
                <h1><?php echo esc_html(get_the_title($display_id)); ?></h1>
                <p><?php esc_html_e('No published TV items are assigned to this display yet.', 'tv-screen-display'); ?></p>
            </div>
        <?php endif; ?>
    </main>

    <script src="<?php echo esc_url(plugin_dir_url(__FILE__) . 'assets/js/tv-screen.js?ver=' . self::VERSION); ?>"></script>
</body>
</html><?php
        exit;
    }

    private function get_qr_src($url) {
        $url = esc_url_raw($url);
        return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&margin=14&data=' . rawurlencode($url);
    }

    public function display_columns($columns) {
        $columns['tsd_url'] = __('TV URL', 'tv-screen-display');
        return $columns;
    }

    public function display_column_content($column, $post_id) {
        if ($column === 'tsd_url') {
            $url = get_permalink($post_id);
            echo '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($url) . '</a>';
        }
    }

    public function item_columns($columns) {
        $columns['tsd_display'] = __('TV Display', 'tv-screen-display');
        $columns['tsd_media_type'] = __('Media', 'tv-screen-display');
        return $columns;
    }

    public function item_column_content($column, $post_id) {
        if ($column === 'tsd_display') {
            $display_id = absint(get_post_meta($post_id, '_tsd_display_id', true));
            echo $display_id ? esc_html(get_the_title($display_id)) : '—';
        }

        if ($column === 'tsd_media_type') {
            echo esc_html(get_post_meta($post_id, '_tsd_media_type', true) ?: 'image');
        }
    }
}

register_activation_hook(__FILE__, ['TSD_TV_Screen_Display', 'activate']);
register_deactivation_hook(__FILE__, ['TSD_TV_Screen_Display', 'deactivate']);

new TSD_TV_Screen_Display();
