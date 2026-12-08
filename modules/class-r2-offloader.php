<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module 3: Cloudflare R2 Media Offloader (Free WP Offload Media Alternative)
 * Uses pure PHP AWS SigV4 with WordPress HTTP API (zero Composer/SDK bloat).
 */
class ZPW_R2_Offloader {
    private array $cfg;

    public function __construct() {
        $settings  = zpw_get_settings();
        $this->cfg = $settings['r2'];

        if (!$this->is_configured()) {
            return;
        }

        add_filter('wp_generate_attachment_metadata', [$this, 'offload_attachment'], 20, 2);
        add_filter('wp_get_attachment_url', [$this, 'rewrite_attachment_url'], 20, 2);
        add_filter('wp_calculate_image_srcset', [$this, 'rewrite_srcset_urls'], 20, 5);
    }

    private function is_configured(): bool {
        return !empty($this->cfg['account_id'])
            && !empty($this->cfg['access_key'])
            && !empty($this->cfg['secret_key'])
            && !empty($this->cfg['bucket'])
            && !empty($this->cfg['public_url']);
    }

    public function offload_attachment(array $metadata, int $attachment_id): array {
        $upload_dir = wp_get_upload_dir();
        $basedir    = trailingslashit($upload_dir['basedir']);

        $files = [];
        if (!empty($metadata['file'])) {
            $files[] = $metadata['file'];
            $subdir  = trailingslashit(dirname($metadata['file']));
            if (!empty($metadata['sizes']) && is_array($metadata['sizes'])) {
                foreach ($metadata['sizes'] as $size) {
                    if (!empty($size['file'])) {
                        $files[] = ltrim($subdir . $size['file'], './');
                    }
                }
            }
        } else {
            $attached = get_post_meta($attachment_id, '_wp_attached_file', true);
            if ($attached) {
                $files[] = $attached;
            }
        }

        $uploaded_ok = true;
        foreach (array_unique($files) as $rel_path) {
            $local_file = $basedir . $rel_path;
            if (!file_exists($local_file)) {
                continue;
            }
            $ok = $this->put_object($rel_path, $local_file);
            if (!$ok) {
                $uploaded_ok = false;
            } elseif (!empty($this->cfg['delete_local'])) {
                wp_delete_file($local_file);
            }
        }

        if ($uploaded_ok && !empty($files)) {
            update_post_meta($attachment_id, '_zpw_r2_offloaded', 1);
            update_post_meta($attachment_id, '_zpw_r2_key', $files[0]);
        }

        return $metadata;
    }

    public function rewrite_attachment_url(string $url, int $post_id): string {
        if (!get_post_meta($post_id, '_zpw_r2_offloaded', true)) {
            return $url;
        }
        $upload_dir = wp_get_upload_dir();
        return str_replace($upload_dir['baseurl'], rtrim($this->cfg['public_url'], '/'), $url);
    }

    public function rewrite_srcset_urls($sources, $size_array, $image_src, $image_meta, $attachment_id) {
        if (!is_array($sources) || !get_post_meta($attachment_id, '_zpw_r2_offloaded', true)) {
            return $sources;
        }
        $upload_dir = wp_get_upload_dir();
        $pub        = rtrim($this->cfg['public_url'], '/');
        foreach ($sources as &$src) {
            if (!empty($src['url'])) {
                $src['url'] = str_replace($upload_dir['baseurl'], $pub, $src['url']);
            }
        }
        return $sources;
    }

    /**
     * Upload a single file to Cloudflare R2 via AWS Signature Version 4.
     */
    private function put_object(string $object_key, string $local_path): bool {
        $body = @file_get_contents($local_path);
        if ($body === false) {
            return false;
        }

        $mime        = wp_check_filetype($local_path)['type'] ?: 'application/octet-stream';
        $host        = $this->cfg['account_id'] . '.r2.cloudflarestorage.com';
        $encoded_key = implode('/', array_map('rawurlencode', explode('/', ltrim($object_key, '/'))));
        $uri         = '/' . rawurlencode($this->cfg['bucket']) . '/' . $encoded_key;
        $endpoint    = 'https://' . $host . $uri;

        $region       = 'auto';
        $service      = 's3';
        $amz_date     = gmdate('Ymd\THis\Z');
        $date_stamp   = gmdate('Ymd');
        $payload_hash = hash('sha256', $body);

        $canonical_headers = "content-type:{$mime}\nhost:{$host}\nx-amz-content-sha256:{$payload_hash}\nx-amz-date:{$amz_date}\n";
        $signed_headers    = 'content-type;host;x-amz-content-sha256;x-amz-date';
        $canonical_request = "PUT\n{$uri}\n\n{$canonical_headers}\n{$signed_headers}\n{$payload_hash}";

        $credential_scope = "{$date_stamp}/{$region}/{$service}/aws4_request";
        $string_to_sign   = "AWS4-HMAC-SHA256\n{$amz_date}\n{$credential_scope}\n" . hash('sha256', $canonical_request);

        $k_date    = hash_hmac('sha256', $date_stamp, 'AWS4' . $this->cfg['secret_key'], true);
        $k_region  = hash_hmac('sha256', $region, $k_date, true);
        $k_service = hash_hmac('sha256', $service, $k_region, true);
        $k_signing = hash_hmac('sha256', 'aws4_request', $k_service, true);
        $signature = hash_hmac('sha256', $string_to_sign, $k_signing);

        $auth_header = "AWS4-HMAC-SHA256 Credential={$this->cfg['access_key']}/{$credential_scope}, SignedHeaders={$signed_headers}, Signature={$signature}";

        $response = wp_remote_request($endpoint, [
            'method'  => 'PUT',
            'timeout' => 30,
            'headers' => [
                'Content-Type'         => $mime,
                'x-amz-content-sha256' => $payload_hash,
                'x-amz-date'           => $amz_date,
                'Authorization'        => $auth_header,
            ],
            'body' => $body,
        ]);

        if (is_wp_error($response)) {
            return false;
        }
        $code = wp_remote_retrieve_response_code($response);
        return $code >= 200 && $code < 300;
    }
}
