<?php
if (!defined('ABSPATH')) {
    exit;
}

class ZPW_Admin_UI {
    public function __construct() {
        add_action('admin_menu', [$this, 'register_menu'], 9);
        add_action('admin_init', [$this, 'handle_save']);
    }

    public function register_menu(): void {
        add_menu_page(
            'ZeroPaywall Suite',
            'ZeroPaywall',
            'manage_options',
            'zeropaywall-suite',
            [$this, 'render_page'],
            'dashicons-superhero-alt',
            58
        );
        add_submenu_page(
            'zeropaywall-suite',
            'ZeroPaywall Settings',
            'Settings',
            'manage_options',
            'zeropaywall-suite',
            [$this, 'render_page']
        );
    }

    public function handle_save(): void {
        if (!isset($_POST['zpw_save_settings']) || !current_user_can('manage_options')) {
            return;
        }
        check_admin_referer('zpw_save_nonce', 'zpw_nonce');

        $current = zpw_get_settings();
        $tab     = sanitize_key(wp_unslash($_POST['zpw_tab'] ?? 'modules'));

        if ($tab === 'modules') {
            $mods = isset($_POST['modules']) && is_array($_POST['modules']) ? map_deep(wp_unslash($_POST['modules']), 'sanitize_text_field') : [];
            foreach (array_keys($current['modules']) as $key) {
                $current['modules'][$key] = !empty($mods[$key]) ? 1 : 0;
            }
        } elseif ($tab === 'speed') {
            $s = isset($_POST['speed']) && is_array($_POST['speed']) ? map_deep(wp_unslash($_POST['speed']), 'sanitize_text_field') : [];
            foreach (['disable_emojis', 'disable_embeds', 'disable_xmlrpc', 'disable_dashicons', 'clean_head', 'lcp_preload', 'fix_cls_dimensions', 'auto_webp', 'delay_js_enabled'] as $k) {
                $current['speed'][$k] = !empty($s[$k]) ? 1 : 0;
            }
            $current['speed']['heartbeat_control'] = sanitize_text_field($s['heartbeat_control'] ?? '60');
            $raw_keywords = isset($_POST['speed']['delay_js_keywords']) ? sanitize_textarea_field(wp_unslash($_POST['speed']['delay_js_keywords'])) : '';
            $current['speed']['delay_js_keywords'] = $raw_keywords;
        } elseif ($tab === 'elementor') {
            $e = isset($_POST['elementor']) && is_array($_POST['elementor']) ? map_deep(wp_unslash($_POST['elementor']), 'sanitize_text_field') : [];
            foreach (['custom_css', 'sticky_element', 'display_conditions'] as $k) {
                $current['elementor'][$k] = !empty($e[$k]) ? 1 : 0;
            }
            $current['elementor']['header_template_id'] = absint($e['header_template_id'] ?? 0);
            $current['elementor']['footer_template_id'] = absint($e['footer_template_id'] ?? 0);
        } elseif ($tab === 'r2') {
            $r = isset($_POST['r2']) && is_array($_POST['r2']) ? map_deep(wp_unslash($_POST['r2']), 'sanitize_text_field') : [];
            $current['r2']['account_id']   = sanitize_text_field($r['account_id'] ?? '');
            $current['r2']['access_key']   = sanitize_text_field($r['access_key'] ?? '');
            $current['r2']['secret_key']   = sanitize_text_field($r['secret_key'] ?? '');
            $current['r2']['bucket']       = sanitize_text_field($r['bucket'] ?? '');
            $current['r2']['public_url']   = esc_url_raw(rtrim($r['public_url'] ?? '', '/'));
            $current['r2']['delete_local'] = !empty($r['delete_local']) ? 1 : 0;
        } elseif ($tab === 'ai') {
            $a = isset($_POST['ai']) && is_array($_POST['ai']) ? map_deep(wp_unslash($_POST['ai']), 'sanitize_text_field') : [];
            $provider = sanitize_key($a['provider'] ?? 'gemini');
            $current['ai']['provider'] = in_array($provider, ['gemini', 'openai', 'openrouter'], true) ? $provider : 'gemini';
            $current['ai']['api_key']  = sanitize_text_field($a['api_key'] ?? '');
            $current['ai']['model']    = sanitize_text_field($a['model'] ?? 'gemini-2.5-flash');
        }

        update_option(ZPW_OPTION_KEY, $current);
        wp_safe_redirect(add_query_arg(['page' => 'zeropaywall-suite', 'tab' => $tab, 'saved' => '1'], admin_url('admin.php')));
        exit;
    }

    public function render_page(): void {
        $settings = zpw_get_settings();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab selection.
        $tab      = sanitize_key(wp_unslash($_GET['tab'] ?? 'modules'));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only saved notice flag.
        $saved    = !empty($_GET['saved']);
        $tabs     = [
            'modules'   => '1. Modules',
            'speed'     => '2. Speed & CWV',
            'elementor' => '3. Elementor Essentials',
            'r2'        => '4. Cloudflare R2',
            'linker'    => '5. Internal Linker',
            'ai'        => '6. BYOK AI Copilot',
        ];
        ?>
        <div class="wrap">
            <h1>ZeroPaywall Suite <span style="font-size:13px;font-weight:400;color:#2271b1;">v<?php echo esc_html(ZPW_VERSION); ?> — 100% Free, Zero Upsells</span></h1>
            <?php if ($saved): ?>
                <div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
            <?php endif; ?>

            <h2 class="nav-tab-wrapper">
                <?php foreach ($tabs as $slug => $label): ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=zeropaywall-suite&tab=' . $slug)); ?>"
                       class="nav-tab <?php echo $tab === $slug ? 'nav-tab-active' : ''; ?>">
                        <?php echo esc_html($label); ?>
                    </a>
                <?php endforeach; ?>
            </h2>

            <div style="background:#fff;padding:20px;border:1px solid #ccd0d4;border-top:none;max-width:980px;">
                <?php
                if ($tab === 'linker') {
                    if (class_exists('ZPW_Internal_Linker')) {
                        ZPW_Internal_Linker::render_audit_tab();
                    } else {
                        echo '<p>Enable the <strong>Internal Linker</strong> module in the Modules tab first.</p>';
                    }
                } else {
                    ?>
                    <form method="post">
                        <?php wp_nonce_field('zpw_save_nonce', 'zpw_nonce'); ?>
                        <input type="hidden" name="zpw_tab" value="<?php echo esc_attr($tab); ?>" />
                        <?php
                        if ($tab === 'modules') {
                            $this->render_modules_tab($settings);
                        } elseif ($tab === 'speed') {
                            $this->render_speed_tab($settings);
                        } elseif ($tab === 'elementor') {
                            $this->render_elementor_tab($settings);
                        } elseif ($tab === 'r2') {
                            $this->render_r2_tab($settings);
                        } elseif ($tab === 'ai') {
                            $this->render_ai_tab($settings);
                        }
                        submit_button('Save Changes', 'primary', 'zpw_save_settings');
                        ?>
                    </form>
                    <?php
                }
                ?>
            </div>
        </div>
        <?php
    }

    private function render_modules_tab(array $settings): void {
        $list = [
            'speed_cwv'         => ['Core Web Vitals & Speed Booster', 'Free alternative to Perfmatters / WP Rocket (bloat cleanup, LCP preload, CLS dimensions, Delay JS, WebP auto-convert, Per-Page Script Manager).'],
            'elementor_unlocks' => ['Elementor Essentials (Free)', 'Free Custom CSS, Sticky Elements, Display Conditions, and Header/Footer Templates for Elementor.'],
            'r2_offloader'      => ['Cloudflare R2 Media Offloader', 'Free alternative to WP Offload Media (auto-upload media to Cloudflare R2 free 10GB tier with $0 egress).'],
            'internal_linker'   => ['Smart Internal Linker & Orphan Finder', 'Free alternative to Link Whisper (scans posts, finds orphan pages, suggests internal links with 1-click insert).'],
            'byok_ai'           => ['BYOK AI Copilot', 'Free alternative to Elementor AI / Rank Math Content AI (use your own free Gemini / OpenAI / OpenRouter API key for SEO meta, FAQ Schema, Alt Text, Custom CSS).'],
        ];
        echo '<p>Toggle only the modules you need. Disabled modules load <strong>0 bytes</strong>.</p>';
        echo '<table class="form-table">';
        foreach ($list as $key => [$title, $desc]) {
            echo '<tr>';
            echo '<th scope="row">' . esc_html($title) . '</th>';
            echo '<td><label><input type="checkbox" name="modules[' . esc_attr($key) . ']" value="1" ';
            checked(!empty($settings['modules'][$key]), true, true);
            echo ' /> Enable</label><p class="description">' . esc_html($desc) . '</p></td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    private function render_speed_tab(array $settings): void {
        $s = $settings['speed'];
        $checks = [
            'disable_emojis'     => 'Disable WordPress Emojis JS/CSS',
            'disable_embeds'     => 'Disable oEmbed Discovery & JS',
            'disable_xmlrpc'     => 'Disable XML-RPC (Security + Performance)',
            'disable_dashicons'  => 'Disable Dashicons on Frontend for Guests',
            'clean_head'         => 'Remove WP Generator, RSD, Shortlink & WLW tags',
            'lcp_preload'        => 'Preload Featured/Hero Image (LCP boost + fetchpriority="high")',
            'fix_cls_dimensions' => 'Auto-add missing width/height on local <img> tags (CLS fix)',
            'auto_webp'          => 'Auto-convert uploaded JPG/PNG images to WebP (GD/Imagick)',
            'delay_js_enabled'   => 'Delay matching JavaScript until user interaction (INP boost)',
        ];
        echo '<table class="form-table">';
        foreach ($checks as $key => $label) {
            echo '<tr><th scope="row">' . esc_html($label) . '</th><td><input type="checkbox" name="speed[' . esc_attr($key) . ']" value="1" ' . checked(!empty($s[$key]), true, false) . ' /></td></tr>';
        }
        echo '<tr><th scope="row">Heartbeat Interval</th><td><select name="speed[heartbeat_control]">';
        foreach (['default' => 'WordPress Default (15s)', '60' => 'Every 60s (Recommended)', 'disable_frontend' => 'Disable on Frontend'] as $val => $lbl) {
            echo '<option value="' . esc_attr($val) . '" ' . selected($s['heartbeat_control'], $val, false) . '>' . esc_html($lbl) . '</option>';
        }
        echo '</select></td></tr>';
        echo '<tr><th scope="row">Delay JS Keywords (1 per line)</th><td><textarea name="speed[delay_js_keywords]" rows="5" cols="45" class="code">' . esc_textarea($s['delay_js_keywords']) . '</textarea><p class="description">Scripts whose src/inline content matches these keywords will delay until first scroll/click/mousemove.</p></td></tr>';
        echo '</table>';
    }

    private function render_elementor_tab(array $settings): void {
        $e = $settings['elementor'];
        $templates = get_posts(['post_type' => 'zpw_template', 'numberposts' => -1, 'post_status' => 'publish']);
        echo '<p>Create reusable Header &amp; Footer templates under <strong>ZeroPaywall → HF Templates</strong> (editable directly in Elementor!).</p>';
        echo '<table class="form-table">';
        foreach ([
            'custom_css'         => 'Enable Per-Widget Custom CSS Box (supports "selector")',
            'sticky_element'     => 'Enable Sticky Element Toggle in Advanced Tab',
            'display_conditions' => 'Enable Display Conditions (Logged-in/out, Device, URL Param)',
        ] as $k => $lbl) {
            echo '<tr><th scope="row">' . esc_html($lbl) . '</th><td><input type="checkbox" name="elementor[' . esc_attr($k) . ']" value="1" ' . checked(!empty($e[$k]), true, false) . ' /></td></tr>';
        }
        foreach (['header_template_id' => 'Global Header Template', 'footer_template_id' => 'Global Footer Template'] as $k => $lbl) {
            echo '<tr><th scope="row">' . esc_html($lbl) . '</th><td><select name="elementor[' . esc_attr($k) . ']"><option value="0">— None (Use Theme Default) —</option>';
            foreach ($templates as $tpl) {
                echo '<option value="' . absint($tpl->ID) . '" ' . selected((int) $e[$k], (int) $tpl->ID, false) . '>' . esc_html($tpl->post_title) . '</option>';
            }
            echo '</select></td></tr>';
        }
        echo '</table>';
    }

    private function render_r2_tab(array $settings): void {
        $r = $settings['r2'];
        echo '<p>Offload media uploads directly to <strong>Cloudflare R2</strong> (10GB free, $0 egress) using pure PHP AWS SigV4 — no paid SaaS needed.</p>';
        echo '<table class="form-table">';
        foreach ([
            'account_id' => ['Cloudflare Account ID', 'text'],
            'access_key' => ['R2 Access Key ID', 'text'],
            'secret_key' => ['R2 Secret Access Key', 'password'],
            'bucket'     => ['R2 Bucket Name', 'text'],
            'public_url' => ['Public Custom Domain / R2.dev URL', 'url'],
        ] as $k => [$lbl, $type]) {
            echo '<tr><th scope="row">' . esc_html($lbl) . '</th><td><input type="' . esc_attr($type) . '" name="r2[' . esc_attr($k) . ']" value="' . esc_attr($r[$k]) . '" class="regular-text" /></td></tr>';
        }
        echo '<tr><th scope="row">Delete Local File After Offload</th><td><input type="checkbox" name="r2[delete_local]" value="1" ' . checked(!empty($r['delete_local']), true, false) . ' /> <span class="description">Saves local cPanel/VPS disk space.</span></td></tr>';
        echo '</table>';
    }

    private function render_ai_tab(array $settings): void {
        $a = $settings['ai'];
        echo '<p>Bring Your Own API Key (BYOK) — works with <strong>Google AI Studio (Gemini free tier)</strong>, OpenAI, or OpenRouter free models. Adds an AI Copilot metabox to every Post/Page.</p>';
        echo '<table class="form-table">';
        echo '<tr><th scope="row">Provider</th><td><select name="ai[provider]">';
        foreach (['gemini' => 'Google Gemini (Free Tier Available)', 'openai' => 'OpenAI', 'openrouter' => 'OpenRouter (Free Models Available)'] as $val => $lbl) {
            echo '<option value="' . esc_attr($val) . '" ' . selected($a['provider'], $val, false) . '>' . esc_html($lbl) . '</option>';
        }
        echo '</select></td></tr>';
        echo '<tr><th scope="row">API Key</th><td><input type="password" name="ai[api_key]" value="' . esc_attr($a['api_key']) . '" class="regular-text" /></td></tr>';
        echo '<tr><th scope="row">Model</th><td><input type="text" name="ai[model]" value="' . esc_attr($a['model']) . '" class="regular-text" /><p class="description">e.g. <code>gemini-2.5-flash</code>, <code>gpt-4o-mini</code>, or <code>google/gemini-2.0-flash-exp:free</code></p></td></tr>';
        echo '</table>';
    }
}
