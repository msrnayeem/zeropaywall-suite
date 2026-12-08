<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module 4: Smart Internal Linker & Orphan Page Finder (Free Link Whisper Alternative)
 * 100% local PHP/MySQL analysis — zero paid APIs required.
 */
class ZPW_Internal_Linker {
    public function __construct() {
        add_action('wp_ajax_zpw_insert_internal_link', [$this, 'ajax_insert_link']);
    }

    public static function analyze_site(): array {
        $posts = get_posts([
            'post_type'      => ['post', 'page'],
            'post_status'    => 'publish',
            'posts_per_page' => 200,
        ]);

        $home_host = wp_parse_url(home_url(), PHP_URL_HOST);
        $index     = [];
        foreach ($posts as $p) {
            $url   = get_permalink($p->ID);
            $path  = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
            $index[$p->ID] = [
                'id'          => $p->ID,
                'title'       => $p->post_title,
                'type'        => $p->post_type,
                'url'         => $url,
                'path'        => $path,
                'content'     => $p->post_content,
                'inbound'     => 0,
                'outbound'    => 0,
                'suggestions' => [],
            ];
        }

        // Count inbound & outbound internal links
        foreach ($index as $src_id => &$src) {
            if (preg_match_all('/<a\s[^>]*href=["\']([^"\']+)["\']/i', $src['content'], $m)) {
                foreach ($m[1] as $href) {
                    $h_host = wp_parse_url($href, PHP_URL_HOST);
                    if ($h_host && $h_host !== $home_host) {
                        continue;
                    }
                    $h_path = trim((string) wp_parse_url($href, PHP_URL_PATH), '/');
                    if ($h_path === '') {
                        continue;
                    }
                    $src['outbound']++;
                    foreach ($index as $tgt_id => &$tgt) {
                        if ($tgt_id !== $src_id && $tgt['path'] === $h_path) {
                            $tgt['inbound']++;
                        }
                    }
                }
            }
        }
        unset($src, $tgt);

        // Find unlinked keyword/title mentions for suggestions
        foreach ($index as $src_id => &$src) {
            $plain = wp_strip_all_tags($src['content']);
            foreach ($index as $tgt_id => $tgt) {
                if ($tgt_id === $src_id) {
                    continue;
                }
                $kw = trim($tgt['title']);
                if (strlen($kw) < 4) {
                    continue;
                }
                // Skip if already linked
                if (stripos($src['content'], $tgt['url']) !== false) {
                    continue;
                }
                if (preg_match('/\b' . preg_quote($kw, '/') . '\b/i', $plain)) {
                    $src['suggestions'][] = [
                        'target_id'    => $tgt_id,
                        'target_title' => $tgt['title'],
                        'target_url'   => $tgt['url'],
                        'anchor'       => $kw,
                    ];
                }
            }
        }
        unset($src);

        return $index;
    }

    public static function render_audit_tab(): void {
        $data    = self::analyze_site();
        $orphans = array_filter($data, fn($row) => $row['inbound'] === 0);
        $nonce   = wp_create_nonce('zpw_linker_nonce');
        ?>
        <p><strong>Scanned <?php echo count($data); ?> published posts/pages.</strong> Found <span style="color:#d63638;font-weight:700;"><?php echo count($orphans); ?> Orphan Page(s)</span> (0 inbound internal links).</p>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Post / Page</th>
                    <th>Type</th>
                    <th>Inbound</th>
                    <th>Outbound</th>
                    <th>Status</th>
                    <th>Smart Link Suggestions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <td><a href="<?php echo esc_url(get_edit_post_link($row['id'])); ?>" target="_blank"><strong><?php echo esc_html($row['title']); ?></strong></a></td>
                        <td><?php echo esc_html($row['type']); ?></td>
                        <td><?php echo (int) $row['inbound']; ?></td>
                        <td><?php echo (int) $row['outbound']; ?></td>
                        <td>
                            <?php if ($row['inbound'] === 0): ?>
                                <span style="color:#d63638;font-weight:600;">Orphan</span>
                            <?php else: ?>
                                <span style="color:#00a32a;font-weight:600;">Linked</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (empty($row['suggestions'])): ?>
                                <span style="color:#777;">No unlinked title matches</span>
                            <?php else: ?>
                                <?php foreach ($row['suggestions'] as $sug): ?>
                                    <div style="margin-bottom:4px;">
                                        Link <code><?php echo esc_html($sug['anchor']); ?></code> → <?php echo esc_html($sug['target_title']); ?>
                                        <button type="button" class="button button-small zpw-insert-link"
                                                data-source="<?php echo (int) $row['id']; ?>"
                                                data-target="<?php echo (int) $sug['target_id']; ?>"
                                                data-anchor="<?php echo esc_attr($sug['anchor']); ?>">
                                            Insert Link
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <script>
        document.querySelectorAll('.zpw-insert-link').forEach(function(btn){
            btn.addEventListener('click', function(){
                btn.disabled = true;
                btn.textContent = 'Inserting...';
                var fd = new FormData();
                fd.append('action', 'zpw_insert_internal_link');
                fd.append('nonce', '<?php echo esc_js($nonce); ?>');
                fd.append('source_id', btn.dataset.source);
                fd.append('target_id', btn.dataset.target);
                fd.append('anchor', btn.dataset.anchor);
                fetch(ajaxurl, {method:'POST', body:fd})
                    .then(r => r.json())
                    .then(res => {
                        if(res.success){ btn.textContent = 'Inserted!'; }
                        else { btn.disabled = false; btn.textContent = res.data || 'Failed'; }
                    });
            });
        });
        </script>
        <?php
    }

    public function ajax_insert_link(): void {
        check_ajax_referer('zpw_linker_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Unauthorized');
        }

        $source_id = absint(wp_unslash($_POST['source_id'] ?? 0));
        $target_id = absint(wp_unslash($_POST['target_id'] ?? 0));
        $anchor    = sanitize_text_field(wp_unslash($_POST['anchor'] ?? ''));
        $source    = get_post($source_id);
        $url       = get_permalink($target_id);

        if (!$source || !$url || $anchor === '') {
            wp_send_json_error('Invalid parameters');
        }

        // Replace first occurrence of anchor text outside existing HTML tags
        $pattern = '/(?![^<]*>)(\b' . preg_quote($anchor, '/') . '\b)/i';
        $updated = preg_replace($pattern, '<a href="' . esc_url($url) . '">$1</a>', $source->post_content, 1, $count);

        if ($count > 0 && $updated !== null) {
            wp_update_post(['ID' => $source_id, 'post_content' => $updated]);
            wp_send_json_success('Linked');
        }
        wp_send_json_error('Anchor not found outside HTML tags');
    }
}
