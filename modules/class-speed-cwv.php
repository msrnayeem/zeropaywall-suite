<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module 1: Core Web Vitals & Speed Booster (Free Perfmatters / WP Rocket Lite Alternative)
 */
class ZPW_Speed_CWV {
    private array $cfg;

    public function __construct() {
        $settings  = zpw_get_settings();
        $this->cfg = $settings['speed'];

        add_action('init', [$this, 'apply_bloat_cleanup']);
        add_filter('heartbeat_settings', [$this, 'tune_heartbeat']);

        if (!empty($this->cfg['lcp_preload'])) {
            add_action('wp_head', [$this, 'preload_lcp_image'], 2);
            add_filter('wp_get_attachment_image_attributes', [$this, 'boost_featured_lcp_attr'], 10, 3);
        }

        if (!empty($this->cfg['fix_cls_dimensions'])) {
            add_filter('the_content', [$this, 'add_missing_img_dimensions'], 20);
        }

        if (!empty($this->cfg['auto_webp'])) {
            add_filter('wp_handle_upload', [$this, 'convert_upload_to_webp']);
        }

        if (!empty($this->cfg['delay_js_enabled']) && !is_admin()) {
            add_filter('script_loader_tag', [$this, 'delay_matching_scripts'], 99, 3);
            add_action('wp_footer', [$this, 'print_delay_js_loader'], 999);
        }

        // Per-Page Script Manager
        add_action('add_meta_boxes', [$this, 'register_script_manager_metabox']);
        add_action('save_post', [$this, 'save_script_manager_meta']);
        add_action('wp_enqueue_scripts', [$this, 'dequeue_disabled_page_scripts'], 9999);
    }

    public function apply_bloat_cleanup(): void {
        if (!empty($this->cfg['disable_emojis'])) {
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('admin_print_scripts', 'print_emoji_detection_script');
            remove_action('wp_print_styles', 'print_emoji_styles');
            remove_action('admin_print_styles', 'print_emoji_styles');
            remove_filter('the_content_feed', 'wp_staticize_emoji');
            remove_filter('comment_text_rss', 'wp_staticize_emoji');
            remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        }

        if (!empty($this->cfg['disable_embeds'])) {
            remove_action('wp_head', 'wp_oembed_add_discovery_links');
            remove_action('wp_head', 'wp_oembed_add_host_js');
        }

        if (!empty($this->cfg['disable_xmlrpc'])) {
            add_filter('xmlrpc_enabled', '__return_false');
        }

        if (!empty($this->cfg['clean_head'])) {
            remove_action('wp_head', 'wp_generator');
            remove_action('wp_head', 'rsd_link');
            remove_action('wp_head', 'wlwmanifest_link');
            remove_action('wp_head', 'wp_shortlink_wp_head');
        }

        if (!empty($this->cfg['disable_dashicons']) && !is_user_logged_in()) {
            add_action('wp_enqueue_scripts', function () {
                wp_deregister_style('dashicons');
            }, 100);
        }

        if (($this->cfg['heartbeat_control'] ?? '') === 'disable_frontend' && !is_admin()) {
            add_action('wp_enqueue_scripts', function () {
                wp_deregister_script('heartbeat');
            }, 100);
        }
    }

    public function tune_heartbeat(array $settings): array {
        if (($this->cfg['heartbeat_control'] ?? '') === '60') {
            $settings['interval'] = 60;
        }
        return $settings;
    }

    public function preload_lcp_image(): void {
        if (!is_singular() || !has_post_thumbnail()) {
            return;
        }
        $img_url = get_the_post_thumbnail_url(get_the_ID(), 'full');
        if ($img_url) {
            echo '<link rel="preload" as="image" href="' . esc_url($img_url) . '" fetchpriority="high" />' . "\n";
        }
    }

    public function boost_featured_lcp_attr(array $attr, $attachment, $size): array {
        if (is_singular() && get_post_thumbnail_id() === $attachment->ID) {
            $attr['fetchpriority'] = 'high';
            $attr['loading']       = 'eager';
        }
        return $attr;
    }

    public function add_missing_img_dimensions(string $content): string {
        if (is_admin() || strpos($content, '<img') === false) {
            return $content;
        }
        $upload_dir = wp_get_upload_dir();
        return preg_replace_callback('/<img\b[^>]*>/i', function ($matches) use ($upload_dir) {
            $img = $matches[0];
            if (stripos($img, 'width=') !== false && stripos($img, 'height=') !== false) {
                return $img;
            }
            if (!preg_match('/src=["\']([^"\']+)["\']/i', $img, $src_match)) {
                return $img;
            }
            $src = $src_match[1];
            if (strpos($src, $upload_dir['baseurl']) !== 0) {
                return $img;
            }
            $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $src);
            if (!file_exists($file_path)) {
                return $img;
            }
            $size = @getimagesize($file_path);
            if (!$size) {
                return $img;
            }
            return preg_replace('/<img/i', '<img width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"', $img, 1);
        }, $content);
    }

    public function convert_upload_to_webp(array $upload): array {
        if (!in_array($upload['type'] ?? '', ['image/jpeg', 'image/png'], true)) {
            return $upload;
        }
        if (!function_exists('imagewebp')) {
            return $upload;
        }
        $file = $upload['file'];
        $img  = ($upload['type'] === 'image/png') ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);
        if (!$img) {
            return $upload;
        }
        if ($upload['type'] === 'image/png') {
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
        }
        $webp_path = preg_replace('/\.(jpe?g|png)$/i', '.webp', $file);
        if (imagewebp($img, $webp_path, 82)) {
            imagedestroy($img);
            wp_delete_file($file);
            $upload['file'] = $webp_path;
            $upload['url']  = preg_replace('/\.(jpe?g|png)$/i', '.webp', $upload['url']);
            $upload['type'] = 'image/webp';
        } else {
            imagedestroy($img);
        }
        return $upload;
    }

    public function delay_matching_scripts(string $tag, string $handle, string $src): string {
        $keywords = array_filter(array_map('trim', explode("\n", $this->cfg['delay_js_keywords'] ?? '')));
        if (empty($keywords)) {
            return $tag;
        }
        foreach ($keywords as $kw) {
            if ($kw !== '' && (stripos($src, $kw) !== false || stripos($handle, $kw) !== false)) {
                return str_replace(' src=', ' type="zpw/delayed" data-zpw-src=', $tag);
            }
        }
        return $tag;
    }

    public function print_delay_js_loader(): void {
        ?>
        <script>
        (function(){
            var loaded = false;
            function loadDelayed(){
                if(loaded) return; loaded = true;
                document.querySelectorAll('script[type="zpw/delayed"]').forEach(function(el){
                    var s = document.createElement('script');
                    s.src = el.getAttribute('data-zpw-src');
                    s.async = true;
                    document.head.appendChild(s);
                });
            }
            ['mousemove','scroll','keydown','touchstart','click'].forEach(function(ev){
                window.addEventListener(ev, loadDelayed, {once:true, passive:true});
            });
            setTimeout(loadDelayed, 6000);
        })();
        </script>
        <?php
    }

    public function register_script_manager_metabox(): void {
        foreach (['post', 'page'] as $pt) {
            add_meta_box('zpw_script_manager', 'ZeroPaywall — Per-Page Script Manager', [$this, 'render_script_manager_metabox'], $pt, 'side');
        }
    }

    public function render_script_manager_metabox($post): void {
        wp_nonce_field('zpw_script_mgr_nonce', 'zpw_script_mgr_nonce_field');
        $disabled_js  = get_post_meta($post->ID, '_zpw_disable_js', true);
        $disabled_css = get_post_meta($post->ID, '_zpw_disable_css', true);
        echo '<p><label><strong>Dequeue JS Handles</strong> (comma-separated):</label><br/>';
        echo '<input type="text" name="zpw_disable_js" value="' . esc_attr($disabled_js) . '" class="widefat" placeholder="e.g. contact-form-7, wc-cart-fragments" /></p>';
        echo '<p><label><strong>Dequeue CSS Handles</strong> (comma-separated):</label><br/>';
        echo '<input type="text" name="zpw_disable_css" value="' . esc_attr($disabled_css) . '" class="widefat" placeholder="e.g. wp-block-library, woocommerce-layout" /></p>';
    }

    public function save_script_manager_meta(int $post_id): void {
        if (!isset($_POST['zpw_script_mgr_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['zpw_script_mgr_nonce_field'])), 'zpw_script_mgr_nonce')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        update_post_meta($post_id, '_zpw_disable_js', sanitize_text_field(wp_unslash($_POST['zpw_disable_js'] ?? '')));
        update_post_meta($post_id, '_zpw_disable_css', sanitize_text_field(wp_unslash($_POST['zpw_disable_css'] ?? '')));
    }

    public function dequeue_disabled_page_scripts(): void {
        if (!is_singular()) {
            return;
        }
        $post_id = get_the_ID();
        $js      = array_filter(array_map('trim', explode(',', (string) get_post_meta($post_id, '_zpw_disable_js', true))));
        $css     = array_filter(array_map('trim', explode(',', (string) get_post_meta($post_id, '_zpw_disable_css', true))));
        foreach ($js as $handle) {
            wp_dequeue_script($handle);
        }
        foreach ($css as $handle) {
            wp_dequeue_style($handle);
        }
    }
}
