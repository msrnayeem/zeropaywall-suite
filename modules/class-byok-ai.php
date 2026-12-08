<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module 5: BYOK AI Copilot (Free Elementor AI & Content AI Alternative)
 * Uses user's own free Gemini API key (Google AI Studio), OpenAI, or OpenRouter.
 */
class ZPW_BYOK_AI {
    private array $cfg;

    public function __construct() {
        $settings  = zpw_get_settings();
        $this->cfg = $settings['ai'];

        add_action('add_meta_boxes', [$this, 'register_ai_metabox']);
        add_action('wp_ajax_zpw_ai_generate', [$this, 'ajax_generate']);
    }

    public function register_ai_metabox(): void {
        foreach (['post', 'page'] as $pt) {
            add_meta_box('zpw_byok_ai_box', 'ZeroPaywall — Free BYOK AI Copilot', [$this, 'render_metabox'], $pt, 'normal', 'high');
        }
    }

    public function render_metabox($post): void {
        $nonce = wp_create_nonce('zpw_ai_nonce');
        $has_key = !empty($this->cfg['api_key']);
        ?>
        <div id="zpw-ai-wrap">
            <?php if (!$has_key): ?>
                <p style="color:#d63638;">Add your free Gemini / OpenRouter / OpenAI API key in <a href="<?php echo esc_url(admin_url('admin.php?page=zeropaywall-suite&tab=ai')); ?>">ZeroPaywall → BYOK AI Copilot</a> first.</p>
            <?php endif; ?>
            <p>
                <button type="button" class="button button-primary zpw-ai-btn" data-task="seo_meta">Generate SEO Title &amp; Meta</button>
                <button type="button" class="button zpw-ai-btn" data-task="faq_schema">Generate FAQ JSON-LD Schema</button>
                <button type="button" class="button zpw-ai-btn" data-task="alt_text">Generate Image Alt Text Ideas</button>
                <button type="button" class="button zpw-ai-btn" data-task="elementor_css">Generate Elementor Custom CSS</button>
            </p>
            <p>
                <input type="text" id="zpw-ai-custom-prompt" class="widefat" placeholder="Optional instruction (e.g. 'glassmorphism card hover effect' for Elementor CSS)" />
            </p>
            <textarea id="zpw-ai-output" rows="7" class="widefat code" placeholder="AI output will appear here..."></textarea>
        </div>
        <script>
        (function(){
            document.querySelectorAll('.zpw-ai-btn').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var out = document.getElementById('zpw-ai-output');
                    var custom = document.getElementById('zpw-ai-custom-prompt').value;
                    out.value = 'Generating with <?php echo esc_js($this->cfg['provider']); ?>...';
                    var fd = new FormData();
                    fd.append('action', 'zpw_ai_generate');
                    fd.append('nonce', '<?php echo esc_js($nonce); ?>');
                    fd.append('post_id', '<?php echo (int) $post->ID; ?>');
                    fd.append('task', btn.dataset.task);
                    fd.append('custom_prompt', custom);
                    fetch(ajaxurl, {method:'POST', body:fd})
                        .then(r => r.json())
                        .then(res => {
                            out.value = res.success ? res.data : ('Error: ' + (res.data || 'Request failed'));
                        })
                        .catch(err => { out.value = 'Network error: ' + err; });
                });
            });
        })();
        </script>
        <?php
    }

    public function ajax_generate(): void {
        check_ajax_referer('zpw_ai_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Unauthorized');
        }
        if (empty($this->cfg['api_key'])) {
            wp_send_json_error('No API key configured in ZeroPaywall → BYOK AI Copilot.');
        }

        $post_id = absint(wp_unslash($_POST['post_id'] ?? 0));
        $task    = sanitize_key(wp_unslash($_POST['task'] ?? 'seo_meta'));
        $custom  = sanitize_text_field(wp_unslash($_POST['custom_prompt'] ?? ''));
        $post    = get_post($post_id);
        $title   = $post ? $post->post_title : '';
        $excerpt = $post ? wp_trim_words(wp_strip_all_tags($post->post_content), 250) : '';

        $prompts = [
            'seo_meta'      => "Write 3 SEO Title options (<=60 chars) and 3 Meta Descriptions (<=155 chars) for this WordPress page.\nTitle: {$title}\nContent: {$excerpt}\nExtra: {$custom}",
            'faq_schema'    => "Generate valid FAQPage JSON-LD <script type=\"application/ld+json\"> schema with 3 relevant FAQs based on:\nTitle: {$title}\nContent: {$excerpt}\nExtra: {$custom}",
            'alt_text'      => "Suggest 5 concise, SEO-friendly image alt text attributes (<=125 chars each) for:\nTitle: {$title}\nContent: {$excerpt}\nExtra: {$custom}",
            'elementor_css' => "Write clean, responsive Elementor Custom CSS using the `selector` keyword (no markdown fences) for: " . ($custom ?: "a modern card with subtle shadow and smooth hover lift"),
        ];
        $prompt = $prompts[$task] ?? $prompts['seo_meta'];

        $result = $this->call_provider($prompt);
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        wp_send_json_success($result);
    }

    private function call_provider(string $prompt) {
        $provider = $this->cfg['provider'] ?? 'gemini';
        $api_key  = $this->cfg['api_key'];
        $model    = $this->cfg['model'] ?: 'gemini-2.5-flash';

        if ($provider === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($api_key);
            $res = wp_remote_post($url, [
                'timeout' => 30,
                'headers' => ['Content-Type' => 'application/json'],
                'body'    => wp_json_encode([
                    'contents' => [['parts' => [['text' => $prompt]]]],
                ]),
            ]);
            if (is_wp_error($res)) {
                return $res;
            }
            $json = json_decode(wp_remote_retrieve_body($res), true);
            $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if (!$text) {
                return new WP_Error('zpw_ai_err', $json['error']['message'] ?? 'Empty Gemini response');
            }
            return $text;
        }

        // OpenAI / OpenRouter compatible chat completions
        $url = ($provider === 'openrouter')
            ? 'https://openrouter.ai/api/v1/chat/completions'
            : 'https://api.openai.com/v1/chat/completions';

        $res = wp_remote_post($url, [
            'timeout' => 30,
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ],
            'body' => wp_json_encode([
                'model'    => $model,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]),
        ]);
        if (is_wp_error($res)) {
            return $res;
        }
        $json = json_decode(wp_remote_retrieve_body($res), true);
        $text = $json['choices'][0]['message']['content'] ?? null;
        if (!$text) {
            return new WP_Error('zpw_ai_err', $json['error']['message'] ?? 'Empty API response');
        }
        return $text;
    }
}
