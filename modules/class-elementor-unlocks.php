<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module 2: Elementor Essentials (Free)
 * - Per-Widget Custom CSS (supports `selector`)
 * - Sticky Element toggle + top offset
 * - Display Conditions (Logged-in/out, Desktop/Mobile, URL query param)
 * - Free Header & Footer Builder (CPT editable in Elementor)
 */
class ZPW_Elementor_Unlocks {
    private array $cfg;

    public function __construct() {
        $settings  = zpw_get_settings();
        $this->cfg = $settings['elementor'];

        add_action('init', [$this, 'register_hf_cpt']);

        // Elementor controls (safe even if Elementor isn't active yet)
        if (!empty($this->cfg['custom_css']) || !empty($this->cfg['sticky_element']) || !empty($this->cfg['display_conditions'])) {
            add_action('elementor/element/common/_section_style/after_section_end', [$this, 'register_elementor_controls'], 10, 2);
            add_action('elementor/element/container/section_layout/after_section_end', [$this, 'register_elementor_controls'], 10, 2);
            add_action('elementor/element/section/section_advanced/after_section_end', [$this, 'register_elementor_controls'], 10, 2);
            add_action('elementor/frontend/after_render', [$this, 'render_custom_css_and_sticky'], 10, 1);
            add_filter('elementor/frontend/widget/should_render', [$this, 'evaluate_display_conditions'], 10, 2);
            add_filter('elementor/frontend/container/should_render', [$this, 'evaluate_display_conditions'], 10, 2);
            add_filter('elementor/frontend/section/should_render', [$this, 'evaluate_display_conditions'], 10, 2);
        }

        // Global Header & Footer Injection
        if (!empty($this->cfg['header_template_id'])) {
            add_action('wp_body_open', [$this, 'render_global_header'], 5);
        }
        if (!empty($this->cfg['footer_template_id'])) {
            add_action('wp_footer', [$this, 'render_global_footer'], 5);
        }
    }

    public function register_hf_cpt(): void {
        register_post_type('zpw_template', [
            'labels' => [
                'name'          => 'HF Templates',
                'singular_name' => 'HF Template',
                'add_new_item'  => 'Add New Header/Footer Template',
            ],
            'public'            => true,
            'show_ui'           => true,
            'show_in_menu'      => 'zeropaywall-suite',
            'supports'          => ['title', 'editor', 'elementor'],
            'show_in_rest'      => true,
            'exclude_from_search' => true,
        ]);
    }

    public function register_elementor_controls($element, $args): void {
        if (!class_exists('\Elementor\Controls_Manager')) {
            return;
        }

        $element->start_controls_section('zpw_pro_unlocks_section', [
            'label' => 'ZeroPaywall Essentials (Free)',
            'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
        ]);

        if (!empty($this->cfg['custom_css'])) {
            $element->add_control('zpw_custom_css', [
                'label'       => 'Custom CSS (Free)',
                'type'        => \Elementor\Controls_Manager::CODE,
                'language'    => 'css',
                'rows'        => 10,
                'description' => 'Use <code>selector</code> to target this element. Example: <code>selector { border-radius: 12px; }</code>',
            ]);
        }

        if (!empty($this->cfg['sticky_element'])) {
            $element->add_control('zpw_sticky_enable', [
                'label'        => 'Make Element Sticky',
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => 'Yes',
                'label_off'    => 'No',
                'return_value' => 'yes',
                'default'      => '',
            ]);
            $element->add_control('zpw_sticky_offset', [
                'label'     => 'Sticky Top Offset (px)',
                'type'      => \Elementor\Controls_Manager::NUMBER,
                'default'   => 0,
                'condition' => ['zpw_sticky_enable' => 'yes'],
            ]);
        }

        if (!empty($this->cfg['display_conditions'])) {
            $element->add_control('zpw_display_rule', [
                'label'   => 'Display Condition',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'always',
                'options' => [
                    'always'     => 'Always Show',
                    'logged_in'  => 'Logged-In Users Only',
                    'logged_out' => 'Guests (Logged-Out) Only',
                    'mobile'     => 'Mobile Devices Only',
                    'desktop'    => 'Desktop Only',
                ],
            ]);
            $element->add_control('zpw_query_param', [
                'label'       => 'Show Only If URL Param Exists',
                'type'        => \Elementor\Controls_Manager::TEXT,
                'placeholder' => 'e.g. ref=promo',
                'description' => 'Optional: key or key=value in URL query string.',
            ]);
        }

        $element->end_controls_section();
    }

    public function render_custom_css_and_sticky($element): void {
        $settings = $element->get_settings_for_display();
        $id       = $element->get_id();
        $css_out  = '';

        if (!empty($settings['zpw_custom_css'])) {
            $raw     = trim($settings['zpw_custom_css']);
            $scoped  = str_replace('selector', '.elementor-element-' . $id, $raw);
            $css_out .= $scoped . "\n";
        }

        if (($settings['zpw_sticky_enable'] ?? '') === 'yes') {
            $offset   = intval($settings['zpw_sticky_offset'] ?? 0);
            $css_out .= ".elementor-element-{$id} { position: sticky; top: {$offset}px; z-index: 99; }\n";
        }

        if ($css_out !== '') {
            wp_register_style('zpw-elementor-inline', false, [], ZPW_VERSION);
            wp_enqueue_style('zpw-elementor-inline');
            wp_add_inline_style('zpw-elementor-inline', wp_strip_all_tags($css_out));
        }
    }

    public function evaluate_display_conditions(bool $should_render, $element): bool {
        if (!$should_render) {
            return false;
        }
        if (class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->editor->is_edit_mode()) {
            return true;
        }

        $settings = $element->get_settings_for_display();
        $rule     = $settings['zpw_display_rule'] ?? 'always';

        if ($rule === 'logged_in' && !is_user_logged_in()) {
            return false;
        }
        if ($rule === 'logged_out' && is_user_logged_in()) {
            return false;
        }
        if ($rule === 'mobile' && !wp_is_mobile()) {
            return false;
        }
        if ($rule === 'desktop' && wp_is_mobile()) {
            return false;
        }

        $param = trim((string) ($settings['zpw_query_param'] ?? ''));
        if ($param !== '') {
            if (strpos($param, '=') !== false) {
                [$k, $v] = array_map('trim', explode('=', $param, 2));
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only frontend URL query condition.
                $actual  = isset($_GET[$k]) ? sanitize_text_field(wp_unslash($_GET[$k])) : null;
                if ($actual === null || $actual !== $v) {
                    return false;
                }
            } else {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only frontend URL query condition.
                if (!isset($_GET[$param])) {
                    return false;
                }
            }
        }

        return true;
    }

    public function render_global_header(): void {
        $id = absint($this->cfg['header_template_id']);
        if ($id && class_exists('\Elementor\Plugin')) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered Elementor template HTML.
            echo '<header class="zpw-global-header">' . \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($id) . '</header>';
        }
    }

    public function render_global_footer(): void {
        $id = absint($this->cfg['footer_template_id']);
        if ($id && class_exists('\Elementor\Plugin')) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered Elementor template HTML.
            echo '<footer class="zpw-global-footer">' . \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($id) . '</footer>';
        }
    }
}
