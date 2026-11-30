<?php
/**
 * Plugin Name: Sandstorm Integration
 * Description: Grain identity, sharing permissions, HTTP capabilities and static publishing.
 */

function sandstorm_role() {
    $permissions = array_map('trim', explode(',', $_SERVER['HTTP_X_SANDSTORM_PERMISSIONS'] ?? ''));
    foreach (['admin' => 'administrator', 'editor' => 'editor', 'author' => 'author',
              'contributor' => 'contributor', 'subscriber' => 'subscriber'] as $permission => $role) {
        if (in_array($permission, $permissions, true)) {
            return $role;
        }
    }
    return '';
}

function sandstorm_login_name() {
    $id = $_SERVER['HTTP_X_SANDSTORM_USER_ID'] ?? '';
    if (preg_match('/^[0-9a-f]{32}$/iD', $id)) {
        return $id; // Also the login used by the 4.x package.
    }
    $tab = $_SERVER['HTTP_X_SANDSTORM_TAB_ID'] ?? '';
    return $id === '' && $tab !== '' ? 'guest-' . substr(hash('sha256', $tab), 0, 32) : '';
}

add_filter('determine_current_user', function () {
    static $creating = false;
    $login = sandstorm_login_name();
    if ($creating || !$login || !sandstorm_role() || wp_installing()) {
        return 0;
    }
    $user = get_user_by('login', $login);
    if ($user) {
        $picture = esc_url_raw($_SERVER['HTTP_X_SANDSTORM_USER_PICTURE'] ?? '');
        if ($picture && get_user_meta($user->ID, 'sandstorm_user_picture', true) !== $picture) {
            update_user_meta($user->ID, 'sandstorm_user_picture', $picture);
        }
        return $user->ID;
    }
    $creating = true;
    try {
        $name = sanitize_text_field(rawurldecode($_SERVER['HTTP_X_SANDSTORM_USERNAME'] ?? 'Guest'));
        $id = wp_insert_user(['user_login' => $login, 'user_pass' => wp_generate_password(64),
            'display_name' => $name, 'nickname' => $name, 'role' => '']);
        if (is_wp_error($id)) {
            $user = get_user_by('login', $login);
            return $user ? $user->ID : 0;
        }
        return $id;
    } finally {
        $creating = false;
    }
}, PHP_INT_MAX);

add_action('set_current_user', function () {
    $user = $GLOBALS['current_user'];
    if ($user->ID && $user->user_login === sandstorm_login_name()) {
        // One user can have two open sharing links with different permissions.
        $role = sandstorm_role();
        $user->caps = $role ? [$role => true] : [];
        $user->get_role_caps();
    }
});
function auth_redirect() {
    if (!is_user_logged_in()) {
        wp_die('This page requires a Sandstorm sharing permission.', '', ['response' => 403]);
    }
}

add_action('template_redirect', function () {
    if ($_SERVER['REQUEST_URI'] === '/' && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
        && is_user_logged_in()) {
        wp_safe_redirect(admin_url());
        exit;
    }
}, 1);

// Sandstorm owns the session, including sign-out.
add_action('admin_bar_menu', function ($bar) {
    $bar->remove_node('logout');
}, PHP_INT_MAX);
add_filter('loginout', '__return_empty_string');
add_filter('render_block_core/loginout', '__return_empty_string');
add_filter('register_block_type_args', function ($args, $name) {
    if ($name === 'core/loginout') {
        $args['supports']['inserter'] = false;
    }
    return $args;
}, 10, 2);
add_action('enqueue_block_editor_assets', function () {
    wp_add_inline_script('wp-hooks', "wp.hooks.addFilter('editor.BlockEdit', 'sandstorm/loginout',
        function (BlockEdit) {
            return function (props) {
                return props.name === 'core/loginout' ? null : wp.element.createElement(BlockEdit, props);
            };
        });");
});
// Use core REST nonce checks for the block editor even though identity comes from the bridge.
add_filter('rest_authentication_errors', function ($result) {
    $GLOBALS['wp_rest_auth_cookie'] = true;
    return $result;
}, 99);
add_filter('wp_is_application_passwords_available', '__return_false');
add_filter('show_password_fields', '__return_false');
add_filter('allow_password_reset', '__return_false');
add_filter('editable_roles', '__return_empty_array');
add_filter('map_meta_cap', function ($caps, $cap) {
    if (in_array($cap, ['update_core', 'create_users', 'delete_users', 'promote_users'], true)) {
        return ['do_not_allow'];
    }
    return $caps;
}, 10, 2);

// Keep routine admin, REST and cron traffic away from the WordPress.org proxy.
function sandstorm_requested_update_check() {
    return is_admin() && ($GLOBALS['pagenow'] ?? '') === 'update-core.php'
        && ($_GET['force-check'] ?? '') === '1';
}

function sandstorm_directory_request_allowed($path) {
    if (!is_admin() || wp_doing_cron()) {
        return false;
    }
    $page = $GLOBALS['pagenow'] ?? '';
    $action = $_REQUEST['action'] ?? '';
    foreach (['plugin', 'theme'] as $type) {
        if (str_starts_with($path, "/{$type}s/info/") && current_user_can("install_{$type}s")) {
            return $page === "$type-install.php"
                || ($page === 'update.php' && $action === "install-$type")
                || (wp_doing_ajax() && in_array($action, ["install-$type", $type === 'plugin' ? 'search-install-plugins' : 'query-themes'], true));
        }
        if (str_starts_with($path, "/{$type}s/update-check/") && current_user_can("update_{$type}s")) {
            return sandstorm_requested_update_check()
                || (wp_doing_ajax() && $action === "update-$type")
                || ($page === 'update.php' && in_array($action, ["upgrade-$type",
                    $type === 'plugin' ? 'update-selected' : 'update-selected-themes'], true));
        }
    }
    return false;
}

add_filter('pre_http_request', function ($response, $args, $url) {
    if ($response === false && wp_parse_url($url, PHP_URL_HOST) === 'api.wordpress.org'
        && !sandstorm_directory_request_allowed(wp_parse_url($url, PHP_URL_PATH) ?? '/')) {
        return new WP_Error('sandstorm_offline', 'Automatic WordPress.org requests are disabled in this grain.');
    }
    return $response;
}, 10, 3);

// The native installer opens its remote catalog immediately, even for ZIP uploads.
function sandstorm_installer_landing() {
    $plugin = current_filter() === 'load-plugin-install.php';
    $catalog = $plugin ? 'plugin-install.php?tab=featured' : 'theme-install.php?browse=popular';
    $parameters = $plugin ? ['tab', 's'] : ['browse', 'search', 'theme'];
    foreach ($parameters as $parameter) {
        if (!empty($_GET[$parameter]) && $_GET[$parameter] !== 'upload') {
            return;
        }
    }
    $type = $plugin ? 'plugins' : 'themes';
    if (!current_user_can("install_$type")) {
        return; // Core handles the permission error.
    }
    global $title, $parent_file;
    $title = $plugin ? __('Add Plugins') : __('Add Themes');
    $parent_file = $plugin ? 'plugins.php' : 'themes.php';
    require ABSPATH . 'wp-admin/admin-header.php';
    echo '<div class="wrap show-upload-view"><h1>' . esc_html($title) . '</h1><p><a class="button" href="' .
        esc_url(self_admin_url($catalog)) . '">Browse WordPress.org ' . esc_html($type) . '</a></p>';
    if (current_user_can("upload_$type")) {
        if ($plugin) {
            require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
            install_plugins_upload();
        } else {
            require_once ABSPATH . 'wp-admin/includes/theme-install.php';
            install_themes_upload();
        }
    }
    echo '</div>';
    require ABSPATH . 'wp-admin/admin-footer.php';
    exit;
}
add_action('load-plugin-install.php', 'sandstorm_installer_landing');
add_action('load-theme-install.php', 'sandstorm_installer_landing');
add_filter('pre_site_transient_available_translations', '__return_empty_array');

add_filter('http_request_args', function ($args, $url) {
    if (str_starts_with($url, 'https://')) {
        $args['sslcertificates'] = '/var/certificates/ca-bundle.crt';
    }
    return $args;
}, 10, 2);
function sandstorm_enqueue_grain_path() {
    if (!empty($_SERVER['HTTP_X_SANDSTORM_SESSION_ID'])) {
        wp_enqueue_script('sandstorm-grain-path', '/grain-path.js', [], '2');
    }
}
add_action('wp_enqueue_scripts', 'sandstorm_enqueue_grain_path');
add_action('admin_enqueue_scripts', 'sandstorm_enqueue_grain_path');

add_action('admin_enqueue_scripts', function () {
    if (current_user_can('manage_options')) {
        wp_enqueue_script('sandstorm-powerbox', '/powerbox.js', [], false, true);
    }
});
add_action('wp_dashboard_setup', function () {
    if (current_user_can('publish_pages')) {
        wp_add_dashboard_widget('sandstorm-publish', __('Public site generation', 'sandstorm-integration'),
            'sandstorm_publish_widget', null, null, 'side', 'high');
        wp_add_dashboard_widget('sandstorm-domain', __('Public site domain', 'sandstorm-integration'),
            'sandstorm_domain_widget', null, null, 'side', 'high');
    }
});
function sandstorm_publication_info() {
    static $info;
    if ($info !== null) {
        return $info;
    }
    $info = [];
    $session = $_SERVER['HTTP_X_SANDSTORM_SESSION_ID'] ?? '';
    if ($session !== '') {
        exec('/opt/app/.sandstorm/utils/get-public-id --json ' . escapeshellarg($session), $lines, $status);
        $result = json_decode(implode("\n", $lines), true);
        if ($status === 0 && isset($result['autoUrl'], $result['isDemoUser'], $result['publicId'])
            && in_array(wp_parse_url($result['autoUrl'], PHP_URL_SCHEME), ['https', 'http'], true)) {
            $info = $result;
        }
    }
    return $info;
}

function sandstorm_public_origin() {
    return get_option('sandstorm_custom_public_url') ?: (sandstorm_publication_info()['autoUrl'] ?? null);
}

function sandstorm_published_post_url($post) {
    static $paths;
    if (!$post || empty($_SERVER['HTTP_X_SANDSTORM_SESSION_ID'])) {
        return null;
    }
    if ($paths === null) {
        $index = '/var/www/.sandstorm-posts.json';
        $paths = is_file($index) ? (json_decode(file_get_contents($index), true) ?: []) : [];
    }
    $path = $paths[$post->ID] ?? null;
    $base = $path ? sandstorm_public_origin() : null;
    return $base ? rtrim($base, '/') . $path : null;
}

// Keep routing inside the grain live. Advertise the published canonical URL
// to the editor and REST clients, while keeping editable permalink templates.
function sandstorm_editor_permalink($url, $post, $sample = false, $custom_sample = false) {
    if ($sample || $custom_sample || !(is_admin() || wp_is_rest_endpoint())) {
        return $url;
    }
    return sandstorm_published_post_url(get_post($post)) ?? $url;
}
foreach (['post_link', 'page_link', 'post_type_link'] as $hook) {
    add_filter($hook, 'sandstorm_editor_permalink', 10, 4);
}
add_filter('get_canonical_url', function ($url, $post) {
    return sandstorm_published_post_url($post) ?? $url;
}, 10, 2);

add_filter('preview_post_link', function ($url, $post) {
    $public = sandstorm_published_post_url($post);
    if (!$public || wp_parse_url($url, PHP_URL_HOST) !== wp_parse_url($public, PHP_URL_HOST)) {
        return $url;
    }
    // Address the post by ID inside the grain even if its slug has changed.
    wp_parse_str(wp_parse_url($url, PHP_URL_QUERY) ?? '', $args);
    $query = $post->post_type === 'page' ? ['page_id' => $post->ID] : ['p' => $post->ID, 'post_type' => $post->post_type];
    return add_query_arg($query + $args, home_url('/'));
}, 10, 2);

function sandstorm_post_view($post) {
    $public = sandstorm_published_post_url($post);
    $preview = get_preview_post_link($post);
    $type = get_post_type_object($post->post_type);
    return [
        'url' => $public ?? $preview,
        'label' => $public ? sprintf(__('View published %s', 'sandstorm-integration'), strtolower($type->labels->singular_name)) : __('Preview'),
        'preview' => $preview,
        'published' => (bool) $public,
        'rebuild' => current_user_can('publish_pages') ? admin_url('index.php#sandstorm-publish') : null,
    ];
}

add_action('rest_api_init', function () {
    register_rest_field(array_values(get_post_types(['show_in_rest' => true, 'public' => true])), 'sandstorm_view', [
        'get_callback' => static fn($item) => sandstorm_post_view(get_post($item['id'])),
        'schema' => ['type' => 'object', 'context' => ['edit'], 'readonly' => true],
    ]);
});

function sandstorm_view_anchor($view) {
    return '<a href="' . esc_url($view['url']) . '"' .
        ($view['published'] ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc_html($view['label']) . '</a>';
}
function sandstorm_post_row_actions($actions, $post) {
    if (isset($actions['view'])) {
        $view = sandstorm_post_view($post);
        $actions['view'] = sandstorm_view_anchor($view);
        if ($view['published']) {
            $actions['preview'] = '<a href="' . esc_url($view['preview']) . '">Preview</a>';
        }
    }
    return $actions;
}

add_action('admin_bar_menu', function ($bar) {
    $post = $GLOBALS['post'] ?? null;
    $screen = is_admin() ? get_current_screen() : null;
    if (!$post || !$screen || !in_array($screen->base, ['post', 'edit-comments'], true)) {
        return;
    }
    foreach (['view', 'preview'] as $id) {
        if ($bar->get_node($id)) {
            $view = sandstorm_post_view($post);
            $bar->add_node(['id' => $id, 'title' => $view['label'], 'href' => $view['url'],
                'meta' => $view['published'] ? ['target' => '_blank', 'rel' => 'noopener noreferrer'] : []]);
        }
    }
}, 100);

add_filter('post_updated_messages', function ($messages) {
    $post = $GLOBALS['post'] ?? null;
    if (!$post || !in_array($post->post_type, ['post', 'page'], true)) {
        return $messages;
    }
    $label = $post->post_type === 'page' ? __('View page') : __('View post');
    $old = '<a href="' . esc_url(get_permalink($post)) . '">' . $label . '</a>';
    $messages[$post->post_type] = str_replace($old, sandstorm_view_anchor(sandstorm_post_view($post)), $messages[$post->post_type]);
    return $messages;
});

add_filter('post_row_actions', 'sandstorm_post_row_actions', 10, 2);
add_filter('page_row_actions', 'sandstorm_post_row_actions', 10, 2);

function sandstorm_public_site_url() {
    return sandstorm_public_origin() ?? admin_url('admin-post.php?action=sandstorm_visit_site');
}

add_action('admin_post_sandstorm_visit_site', function () {
    $url = sandstorm_public_origin();
    if (!$url) {
        wp_die('Sandstorm could not provide the public site address. Reopen the grain and try again.',
            'Public site unavailable', ['response' => 503]);
    }
    wp_redirect($url);
    exit;
});

add_action('admin_bar_menu', function ($bar) {
    if (!$bar->get_node('site-name')) {
        return;
    }
    $link = ['href' => sandstorm_public_site_url(),
        'meta' => ['target' => '_blank', 'rel' => 'noopener noreferrer']];
    $bar->add_node(['id' => 'view-site', 'parent' => 'site-name',
        'title' => __('View public site', 'sandstorm-integration')] + $link);
    if (is_admin()) {
        $bar->add_node(['id' => 'site-name'] + $link);
    }
}, 100);

add_action('admin_enqueue_scripts', function () {
    // Both block editor bundles depend on wp-hooks.
    wp_add_inline_script('wp-hooks', 'window.sandstormPublicSiteUrl = ' .
        wp_json_encode(sandstorm_public_site_url(), JSON_HEX_TAG) . ';', 'before');
});

add_filter('wp_admin_notice_markup', function ($markup) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->id, ['themes', 'appearance_page_custom-header', 'appearance_page_custom-background'], true)) {
        return $markup;
    }
    $tags = new WP_HTML_Tag_Processor($markup);
    while ($tags->next_tag('a')) {
        if ($tags->get_attribute('href') === home_url('/')) {
            $tags->set_attribute('href', sandstorm_public_site_url());
            $tags->set_attribute('target', '_blank');
            $tags->set_attribute('rel', 'noopener noreferrer');
        }
    }
    return $tags->get_updated_html();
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

add_filter('should_load_remote_block_patterns', '__return_false');
add_action('plugins_loaded', function () {
    // A background request cannot ask a user for an outbound Powerbox grant.
    remove_action('init', 'wp_schedule_update_checks');
    foreach (['_maybe_update_core', '_maybe_update_plugins', '_maybe_update_themes'] as $check) {
        remove_action('admin_init', $check);
    }
    foreach (['wp_version_check', 'wp_update_plugins', 'wp_update_themes'] as $check) {
        remove_action($check, $check);
    }
    foreach (['plugins' => 'wp_update_plugins', 'themes' => 'wp_update_themes'] as $screen => $check) {
        remove_action("load-$screen.php", $check);
        add_action('load-update.php', function () use ($screen, $check) {
            if (!sandstorm_directory_request_allowed("/$screen/update-check/")) {
                remove_action('load-update.php', $check);
            }
        }, 1);
        if (!sandstorm_requested_update_check()) {
            remove_action('load-update-core.php', $check);
        }
    }
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
});
add_action('wp_dashboard_setup', function () {
    remove_meta_box('dashboard_primary', 'dashboard', 'side');
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal');
});
add_action('plugins_loaded', function () {
    load_textdomain('sandstorm-integration', __DIR__ . '/languages/sandstorm-integration-' . get_locale() . '.mo');
});

// A grain can have different editor addresses over its lifetime. Remember only
// addresses provided by the bridge on writes, never infer them from pasted links.
function sandstorm_remember_editor_address() {
    $base = rtrim($_SERVER['HTTP_X_SANDSTORM_BASE_PATH'] ?? '', '/');
    if ($base !== '' && in_array(wp_parse_url($base, PHP_URL_SCHEME), ['http', 'https'], true)) {
        add_option('sandstorm_editor_url_' . hash('sha256', $base), $base, '', false);
    }
}
add_action('wp_after_insert_post', 'sandstorm_remember_editor_address');

// Only an existing public snapshot opts a site into automatic refreshes.
function sandstorm_public_snapshot_directory() {
    foreach (['/var/www', '/var/publication-previous'] as $directory) {
        if (is_file($directory . '/.sandstorm-published')) {
            return $directory;
        }
    }
    return null;
}
function sandstorm_has_public_snapshot() {
    return sandstorm_public_snapshot_directory() !== null;
}
function sandstorm_queue_post_refresh($post) {
    $site_editor_types = ['wp_template', 'wp_template_part', 'wp_navigation', 'wp_block'];
    if (!wp_is_post_revision($post) && (is_post_type_viewable($post->post_type) || in_array($post->post_type, $site_editor_types, true))) {
        sandstorm_queue_refresh();
    }
}
function sandstorm_queue_refresh() {
    if (SANDSTORM_EXPORTING || getenv('WORDPRESS_STAGING_DB') || !sandstorm_has_public_snapshot()) {
        return;
    }
    // A restored grain can have a different public address. Prefer the current
    // bridge session and remember it for changes made by background jobs.
    $saved = get_option('sandstorm_publication_url');
    $public = sandstorm_publication_info()['autoUrl'] ?? $saved;
    if (!$public) {
        error_log('Could not queue public site rebuild: Sandstorm public address unavailable.');
        return;
    }
    if ($public !== $saved) {
        update_option('sandstorm_publication_url', $public, false);
    }
    $dir = '/var/wordpress';
    $tmp = tempnam($dir, 'publish-request-');
    if (!$tmp || file_put_contents($tmp, $public) === false || !rename($tmp, "$dir/publish-pending")) {
        if ($tmp) {
            unlink($tmp);
        }
        error_log('Could not queue public site rebuild.');
    }
}
add_action('switch_theme', 'sandstorm_queue_refresh');
add_action('customize_save_after', 'sandstorm_queue_refresh');
// Core also creates a global styles record on read. Only a committed editor save needs a rebuild.
add_action('rest_after_insert_wp_global_styles', 'sandstorm_queue_refresh');
add_action('wp_after_insert_post', function ($id, $post, $update, $before) {
    if (($post->post_status === 'publish' || ($before && $before->post_status === 'publish'))
        && !(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
        sandstorm_queue_post_refresh($post);
    }
}, 20, 4);
add_action('deleted_post', function ($id, $post) {
    if ($post->post_status === 'publish') {
        sandstorm_queue_post_refresh($post);
    }
}, 10, 2);


if (SANDSTORM_EXPORTING) {
    // Plain permalinks have no distinct static filenames. Use WordPress's own
    // pretty routing for the crawler without changing the grain's settings.
    if (!get_option('permalink_structure')) {
        add_filter('pre_option_permalink_structure', static fn() => '/%post_id%/');
        add_filter('pre_option_rewrite_rules', static function () {
            global $wp_rewrite;
            // WordPress uses $matches[n] references for its internal PHP router.
            $wp_rewrite->matches = 'matches';
            return $wp_rewrite->rewrite_rules();
        });
    }
    add_action('template_redirect', function () {
        global $wpdb;
        require_once '/opt/app/publishing/snapshot-urls.php';
        $sources = $wpdb->get_col($wpdb->prepare(
            "SELECT option_value FROM $wpdb->options WHERE option_name LIKE %s OR option_name IN ('home','siteurl')",
            $wpdb->esc_like('sandstorm_editor_url_') . '%'
        ));
        $post_id = (is_singular() || is_home()) && !is_feed() && !is_embed() && !is_trackback()
            && !get_query_var('page') && !get_query_var('cpage') ? get_queried_object_id() : 0;
        ob_start(static function ($text) use ($sources, $post_id) {
            if ($post_id && http_response_code() === 200) {
                $text = "<!--sandstorm-post:$post_id-->" . $text;
            }
            foreach (array_unique($sources) as $base) {
                $base = rtrim($base, '/');
                if ($base && $base !== WP_HOME) {
                    $text = sandstorm_replace_url_base($text, $base, WP_HOME);
                }
            }
            // Saved links may use WordPress's query form even on a pretty site.
            $pattern = '~(\bhref\s*=\s*["\'])(?:' . preg_quote(WP_HOME, '~') . ')?/?\?(?:p|page_id|attachment_id)=(\d+)(?=[#\'"])~i';
            return preg_replace_callback($pattern, static function ($match) {
                $post = get_post((int) $match[2]);
                return $post && is_post_publicly_viewable($post)
                    ? $match[1] . esc_url(get_permalink($post)) : $match[0];
            }, $text);
        });
    }, 0);
}

// The public snapshot serves static files and cannot receive comment submissions.
if (PHP_SAPI !== 'cli' && empty($_SERVER['HTTP_X_SANDSTORM_SESSION_ID'])) {
    add_filter('comments_open', '__return_false');
    add_filter('pings_open', '__return_false');
}

add_filter('get_avatar_url', function ($url, $person) {
    if ($person instanceof WP_Comment) {
        $person = $person->user_id;
    }
    $id = $person instanceof WP_User ? $person->ID : (is_numeric($person) ? (int) $person : 0);
    return ($id ? get_user_meta($id, 'sandstorm_user_picture', true) : '') ?: $url;
}, 10, 2);
