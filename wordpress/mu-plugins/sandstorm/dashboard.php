<?php

add_action('template_redirect', function () {
    if ($_SERVER['REQUEST_URI'] === '/' && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
        && is_user_logged_in()) {
        wp_safe_redirect(admin_url());
        exit;
    }
}, 1);

add_action('wp_dashboard_setup', function () {
    if (current_user_can('publish_pages')) {
        wp_add_dashboard_widget('sandstorm-publish', __('Public site generation', 'sandstorm-integration'),
            'sandstorm_publish_widget', null, null, 'side', 'high');
        wp_add_dashboard_widget('sandstorm-domain', __('Public site domain', 'sandstorm-integration'),
            'sandstorm_domain_widget', null, null, 'side', 'high');
    }
});

function sandstorm_publish_widget() {
    $status = '/var/wordpress/publication-status';
    if (is_file($status)) {
        printf('<p role="status">%s</p>', esc_html((string) file_get_contents($status)));
    }
    if (isset($_GET['sandstorm-rebuilt'])) {
        echo '<p role="status"><strong>Public site regenerated.</strong></p>';
    }
    echo '<p>Sandstorm-hosted WordPress public sites are statically generated to keep them secure. The site is automatically regenerated on post publishing and editing. Switching themes or saving theme changes also regenerates the site.</p>';
    $snapshot = sandstorm_public_snapshot_directory();
    if ($snapshot === null) {
        echo '<p>Use the button below to generate your first public snapshot.</p>';
    } else {
        // The exporter writes the homepage on every rebuild, including in older packages.
        $generated = filemtime($snapshot . '/index.html');
        if ($generated !== false) {
            printf('<p>Last generated: <time datetime="%s">%s</time></p>',
                esc_attr(gmdate('c', $generated)),
                esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $generated)));
        }
    }
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="generate_static">';
    wp_nonce_field('generate-static');
    submit_button(__('Regenerate public site', 'sandstorm-integration'));
    echo '</form>';
}
function sandstorm_domain_widget() {
    $info = sandstorm_publication_info();
    if (!$info) {
        echo '<p>The public site address is unavailable. Reopen the grain to try again.</p>';
        return;
    }
    $url = sandstorm_public_origin();
    printf('<p>Public site: <a target="_blank" rel="noopener noreferrer" href="%1$s">%2$s</a></p>', esc_url($url), esc_html($url));
    if (!$info['isDemoUser'] && current_user_can('manage_options')) {
        sandstorm_publish_domain_form($info);
    }
}
function sandstorm_publish_domain_form($info) {
    $host = wp_parse_url(get_option('sandstorm_custom_public_url', ''), PHP_URL_HOST) ?: '';
    if (isset($_GET['sandstorm-domain-saved'])) {
        echo '<p role="status"><strong>Publishing domain saved.</strong></p>';
    }
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="sandstorm-domain-form">
        <input type="hidden" name="action" value="sandstorm_save_domain">
        <?php wp_nonce_field('sandstorm-save-domain', 'sandstorm_domain_nonce'); ?>
        <label for="sandstorm-domain-mode">Publishing domain</label>
        <select id="sandstorm-domain-mode" name="domain_mode">
            <option value="default" <?php selected($host, ''); ?>>Default domain</option>
            <option value="custom" <?php selected($host !== ''); ?>>Custom domain</option>
        </select>
        <div id="sandstorm-custom-domain">
            <p><label for="sandstorm-domain-name">Custom domain name</label><br>
                <input class="regular-text" id="sandstorm-domain-name" name="domain_name" type="text"
                    placeholder="www.example.com" value="<?php echo esc_attr($host); ?>" maxlength="254" autocapitalize="none" spellcheck="false"></p>
            <p>Add these records at your DNS provider. The public link will use HTTPS.</p>
            <table class="widefat"><thead><tr><th>Type</th><th>Name</th><th>Value</th></tr></thead><tbody>
                <tr><td>CNAME</td><td><code data-domain><?php echo esc_html($host ?: 'www.example.com'); ?></code></td>
                    <td><code><?php echo esc_html(wp_parse_url($info['autoUrl'], PHP_URL_HOST)); ?></code></td></tr>
                <tr><td>TXT</td><td><code>sandstorm-www.<span data-domain><?php echo esc_html($host ?: 'www.example.com'); ?></span></code></td>
                    <td><code><?php echo esc_html($info['publicId']); ?></code></td></tr>
            </tbody></table>
        </div>
        <p class="submit" style="margin-top: 16px">
            <?php submit_button(__('Save Changes'), 'secondary', 'sandstorm-save-domain', false); ?>
        </p>
    </form>
    <?php
    wp_print_inline_script_tag(<<<'JS'
(() => {
    const form = document.getElementById('sandstorm-domain-form');
    const mode = form.elements.domain_mode;
    const name = form.elements.domain_name;
    function update() {
        const custom = mode.value === 'custom';
        form.querySelector('#sandstorm-custom-domain').hidden = !custom;
        name.required = custom;
        name.disabled = !custom;
        const host = name.value.trim().toLowerCase().replace(/\.$/, '') || name.placeholder;
        form.querySelectorAll('[data-domain]').forEach(node => { node.textContent = host; });
    }
    mode.addEventListener('change', update);
    name.addEventListener('input', update);
    update();
})();
JS);
}

add_action('admin_post_sandstorm_save_domain', function () {
    if (!current_user_can('manage_options')) {
        wp_die('Administrator permission required.', '', ['response' => 403]);
    }
    check_admin_referer('sandstorm-save-domain', 'sandstorm_domain_nonce');
    $info = sandstorm_publication_info();
    if (!$info || $info['isDemoUser']) {
        wp_die('Custom domain settings are unavailable for this session.', '', ['response' => 403]);
    }
    $mode = $_POST['domain_mode'] ?? '';
    $url = '';
    if ($mode === 'custom') {
        $name = $_POST['domain_name'] ?? '';
        $host = is_string($name) ? strtolower(trim(wp_unslash($name))) : '';
        if (str_ends_with($host, '.')) {
            $host = substr($host, 0, -1);
        }
        if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || !preg_match('/\.[a-z][a-z0-9-]*$/D', $host) || strlen($host) > 253) {
            wp_die('Enter a domain name such as www.example.com, without a scheme, port, or path.', '',
                ['response' => 400, 'back_link' => true]);
        }
        $url = 'https://' . $host;
    } elseif ($mode !== 'default') {
        wp_die('Choose Default domain or Custom domain.', '', ['response' => 400]);
    }
    $changed = $url ? update_option('sandstorm_custom_public_url', $url) : delete_option('sandstorm_custom_public_url');
    if ($changed && sandstorm_has_public_snapshot()) {
        sandstorm_queue_refresh();
    }
    wp_safe_redirect(add_query_arg('sandstorm-domain-saved', '1', admin_url()) . '#sandstorm-domain');
    exit;
});

add_action('admin_post_generate_static', function () {
    if (!current_user_can('publish_pages')) {
        wp_die('Publishing permission required.', '', ['response' => 403]);
    }
    check_admin_referer('generate-static');
    $info = sandstorm_publication_info();
    if (empty($info['autoUrl'])) {
        wp_die('Sandstorm could not provide the public address for the snapshot. Reopen the grain and try again.', '', ['response' => 503]);
    }
    sandstorm_remember_editor_address();
    $stream = popen('/opt/app/publishing/publish.sh ' . escapeshellarg($info['autoUrl']) . ' 2>&1', 'r');
    if (!$stream) {
        wp_die('Could not start the public site rebuild.', '', ['response' => 500]);
    }
    $recent = [];
    while (($line = fgets($stream)) !== false) {
        $line = rtrim($line);
        file_put_contents('php://stderr', 'Public site rebuild: ' . $line . PHP_EOL);
        $recent[] = $line;
        if (count($recent) > 6) {
            array_shift($recent);
        }
    }
    $code = pclose($stream);
    if ($code !== 0) {
        $detail = implode("\n", $recent) ?: "Exporter exited with status $code.";
        wp_die('Could not rebuild the public site.<pre>' . esc_html($detail) . '</pre>',
            'Public site rebuild failed', ['response' => 500, 'back_link' => true]);
    }
    update_option('sandstorm_publication_url', $info['autoUrl'], false);
    wp_safe_redirect(add_query_arg('sandstorm-rebuilt', '1', admin_url()) . '#sandstorm-publish');
    exit;
});

add_action('wp_dashboard_setup', function () {
    remove_meta_box('dashboard_primary', 'dashboard', 'side');
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
});
