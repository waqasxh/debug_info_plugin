<?php

/**
 * Plugin Name:       AI Debug Info
 * Plugin URI:        https://github.com/waqasxh/debug_info_plugin
 * Description:       Comprehensive system & WordPress information panel for AI-assisted diagnostics, troubleshooting, and code assistance.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            NextGen Digital
 * Author URI:        https://nextgendigital.uk/
 * License:           GPL-2.0-or-later
 * Text Domain:       ai-debug-info
 */

if (! defined('ABSPATH')) {
    exit;
}

define('AIDBI_VERSION', '1.0.0');
define('AIDBI_PATH', plugin_dir_path(__FILE__));
define('AIDBI_URL', plugin_dir_url(__FILE__));

// ── Admin menu ────────────────────────────────────────────────────────────────

add_action('admin_menu', function () {
    add_menu_page(
        __('AI Debug Info', 'ai-debug-info'),
        __('AI Debug Info', 'ai-debug-info'),
        'manage_options',
        'ai-debug-info',
        'aidbi_render_page',
        'dashicons-info-outline',
        3
    );
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_ai-debug-info') {
        return;
    }
    wp_enqueue_style('aidbi-style', AIDBI_URL . 'assets/admin.css', [], AIDBI_VERSION);
    wp_enqueue_script('aidbi-script', AIDBI_URL . 'assets/admin.js', [], AIDBI_VERSION, true);
});

// ── Copy-to-clipboard AJAX ────────────────────────────────────────────────────

add_action('wp_ajax_aidbi_get_full_report', function () {
    if (! current_user_can('manage_options')) {
        wp_die('Forbidden', 403);
    }
    check_ajax_referer('aidbi_nonce', 'nonce');
    wp_send_json_success(aidbi_build_text_report());
});

// ── Page renderer ─────────────────────────────────────────────────────────────

function aidbi_render_page()
{
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to view this page.', 'ai-debug-info'));
    }

    $sections = aidbi_collect_all_sections();
    $nonce    = wp_create_nonce('aidbi_nonce');
?>
    <div class="wrap aidbi-wrap">
        <h1 class="aidbi-title">
            <span class="dashicons dashicons-info-outline"></span>
            <?php esc_html_e('AI Debug Info', 'ai-debug-info'); ?>
        </h1>
        <p class="aidbi-subtitle">
            <?php esc_html_e('Comprehensive system snapshot for AI-assisted diagnostics. Copy the full report and paste it into your AI assistant.', 'ai-debug-info'); ?>
        </p>

        <div class="aidbi-toolbar">
            <button id="aidbi-copy-btn" class="button button-primary" data-nonce="<?php echo esc_attr($nonce); ?>">
                <span class="dashicons dashicons-clipboard"></span>
                <?php esc_html_e('Copy Full Report to Clipboard', 'ai-debug-info'); ?>
            </button>
            <button id="aidbi-toggle-all" class="button">
                <?php esc_html_e('Expand / Collapse All', 'ai-debug-info'); ?>
            </button>
            <span id="aidbi-copy-notice" class="aidbi-notice" style="display:none;">
                <?php esc_html_e('Copied!', 'ai-debug-info'); ?>
            </span>
        </div>

        <div class="aidbi-sections">
            <?php foreach ($sections as $section) : ?>
                <div class="aidbi-section">
                    <button class="aidbi-section-toggle" aria-expanded="true">
                        <span class="aidbi-section-icon dashicons <?php echo esc_attr($section['icon']); ?>"></span>
                        <span class="aidbi-section-title"><?php echo esc_html($section['title']); ?></span>
                        <span class="aidbi-chevron dashicons dashicons-arrow-up-alt2"></span>
                    </button>
                    <div class="aidbi-section-body">
                        <?php aidbi_render_table($section['rows']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php
}

function aidbi_render_table(array $rows)
{
    echo '<table class="aidbi-table widefat striped">';
    echo '<thead><tr><th>' . esc_html__('Name', 'ai-debug-info') . '</th><th>' . esc_html__('Value', 'ai-debug-info') . '</th></tr></thead>';
    echo '<tbody>';
    foreach ($rows as $row) {
        $label  = $row[0] ?? '';
        $value  = $row[1] ?? '';
        $status = $row[2] ?? ''; // 'ok', 'warn', 'error', ''

        $status_class = $status ? 'aidbi-status-' . esc_attr($status) : '';
        echo '<tr class="' . esc_attr($status_class) . '">';
        echo '<td class="aidbi-label">' . esc_html($label) . '</td>';
        echo '<td class="aidbi-value"><code>' . wp_kses_post(nl2br(esc_html((string) $value))) . '</code></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}

// ── Data collection ───────────────────────────────────────────────────────────

function aidbi_collect_all_sections(): array
{
    return [
        ['title' => __('WordPress Core',            'ai-debug-info'), 'icon' => 'dashicons-wordpress',      'rows' => aidbi_section_wp_core()],
        ['title' => __('PHP & Runtime',              'ai-debug-info'), 'icon' => 'dashicons-editor-code',    'rows' => aidbi_section_php()],
        ['title' => __('PHP Extensions',             'ai-debug-info'), 'icon' => 'dashicons-plugin-install', 'rows' => aidbi_section_php_extensions()],
        ['title' => __('Server & Hosting',           'ai-debug-info'), 'icon' => 'dashicons-desktop',        'rows' => aidbi_section_server()],
        ['title' => __('Database',                   'ai-debug-info'), 'icon' => 'dashicons-database',       'rows' => aidbi_section_database()],
        ['title' => __('Active Plugins',             'ai-debug-info'), 'icon' => 'dashicons-admin-plugins',  'rows' => aidbi_section_active_plugins()],
        ['title' => __('Inactive Plugins',           'ai-debug-info'), 'icon' => 'dashicons-admin-plugins',  'rows' => aidbi_section_inactive_plugins()],
        ['title' => __('Theme',                      'ai-debug-info'), 'icon' => 'dashicons-admin-appearance', 'rows' => aidbi_section_theme()],
        ['title' => __('WordPress Configuration',   'ai-debug-info'), 'icon' => 'dashicons-admin-settings',  'rows' => aidbi_section_wp_config()],
        ['title' => __('Media & Uploads',            'ai-debug-info'), 'icon' => 'dashicons-admin-media',    'rows' => aidbi_section_media()],
        ['title' => __('Content Summary',            'ai-debug-info'), 'icon' => 'dashicons-admin-post',     'rows' => aidbi_section_content()],
        ['title' => __('User Roles & Counts',        'ai-debug-info'), 'icon' => 'dashicons-admin-users',    'rows' => aidbi_section_users()],
        ['title' => __('Filesystem & Permissions',  'ai-debug-info'), 'icon' => 'dashicons-media-document',  'rows' => aidbi_section_filesystem()],
        ['title' => __('Cron Jobs',                  'ai-debug-info'), 'icon' => 'dashicons-clock',          'rows' => aidbi_section_cron()],
        ['title' => __('REST API & Rewrites',        'ai-debug-info'), 'icon' => 'dashicons-rest-api',       'rows' => aidbi_section_rest()],
        ['title' => __('Security',                   'ai-debug-info'), 'icon' => 'dashicons-shield',         'rows' => aidbi_section_security()],
        ['title' => __('WooCommerce',                'ai-debug-info'), 'icon' => 'dashicons-cart',           'rows' => aidbi_section_woocommerce()],
        ['title' => __('Key WordPress Constants',    'ai-debug-info'), 'icon' => 'dashicons-code-standards', 'rows' => aidbi_section_constants()],
        ['title' => __('PHP ini / Limits',           'ai-debug-info'), 'icon' => 'dashicons-controls-skipforward', 'rows' => aidbi_section_php_ini()],
        ['title' => __('Error Log Tail',             'ai-debug-info'), 'icon' => 'dashicons-warning',        'rows' => aidbi_section_error_log()],
    ];
}

// ── Sections ──────────────────────────────────────────────────────────────────

function aidbi_section_wp_core(): array
{
    global $wp_version;
    $update      = get_site_transient('update_core');
    $latest      = isset($update->updates[0]->version) ? $update->updates[0]->version : __('Unknown', 'ai-debug-info');
    $up_to_date  = version_compare($wp_version, $latest, '>=');

    return [
        ['WordPress Version',       $wp_version,                                                     $up_to_date ? 'ok' : 'warn'],
        ['Latest WP Available',     $latest],
        ['Site URL',                get_site_url()],
        ['Home URL',                get_home_url()],
        ['Site Title',              get_bloginfo('name')],
        ['Tagline',                 get_bloginfo('description')],
        ['Admin Email',             get_bloginfo('admin_email')],
        ['Language',                get_bloginfo('language')],
        ['Charset',                 get_bloginfo('charset')],
        ['Multisite',               is_multisite() ? 'Yes' : 'No'],
        ['Table Prefix',            $GLOBALS['wpdb']->prefix],
        ['ABSPATH',                 ABSPATH],
        ['WP_CONTENT_DIR',          WP_CONTENT_DIR],
        ['Permalink Structure',     get_option('permalink_structure') ?: 'Plain (default)'],
        ['Blog Public (Vis.)',      get_option('blog_public') ? 'Visible to search engines' : 'Discourage search engines', get_option('blog_public') ? 'ok' : 'warn'],
        ['Default Post Category',   get_cat_name((int) get_option('default_category'))],
        ['Date Format',             get_option('date_format')],
        ['Time Format',             get_option('time_format')],
        ['Timezone',                wp_timezone_string()],
        ['Current UTC Time',        gmdate('Y-m-d H:i:s') . ' UTC'],
    ];
}

function aidbi_section_php(): array
{
    $rows   = [];
    $ver    = phpversion();
    $status = version_compare($ver, '8.0', '>=') ? 'ok' : (version_compare($ver, '7.4', '>=') ? 'warn' : 'error');

    $rows[] = ['PHP Version',            $ver,                                        $status];
    $rows[] = ['PHP SAPI',               php_sapi_name()];
    $rows[] = ['PHP Binary',             PHP_BINARY];
    $rows[] = ['PHP OS',                 PHP_OS_FAMILY . ' (' . PHP_OS . ')'];
    $rows[] = ['Zend Engine Version',    zend_version()];
    $rows[] = ['OPcache Enabled',        ini_get('opcache.enable') ? 'Yes' : 'No',  ini_get('opcache.enable') ? 'ok' : 'warn'];
    if (function_exists('opcache_get_status')) {
        $oc = @opcache_get_status(false);
        if (is_array($oc)) {
            $rows[] = ['OPcache Hit Rate', isset($oc['opcache_statistics']['opcache_hit_rate']) ? round($oc['opcache_statistics']['opcache_hit_rate'], 2) . '%' : 'N/A'];
            $rows[] = ['OPcache Mem Used', isset($oc['memory_usage']['used_memory']) ? size_format($oc['memory_usage']['used_memory']) : 'N/A'];
        }
    }
    $rows[] = ['memory_limit',           ini_get('memory_limit')];
    $rows[] = ['post_max_size',          ini_get('post_max_size')];
    $rows[] = ['upload_max_filesize',    ini_get('upload_max_filesize')];
    $rows[] = ['max_execution_time',     ini_get('max_execution_time') . 's'];
    $rows[] = ['max_input_time',         ini_get('max_input_time') . 's'];
    $rows[] = ['max_input_vars',         ini_get('max_input_vars')];
    $rows[] = ['display_errors',         ini_get('display_errors') ? 'On' : 'Off',  ini_get('display_errors') ? 'warn' : 'ok'];
    $rows[] = ['error_reporting level',  ini_get('error_reporting')];
    $rows[] = ['allow_url_fopen',        ini_get('allow_url_fopen') ? 'On' : 'Off'];
    $rows[] = ['default_charset',        ini_get('default_charset')];
    $rows[] = ['date.timezone',          ini_get('date.timezone') ?: 'Not set (using UTC)', ini_get('date.timezone') ? '' : 'warn'];

    return $rows;
}

function aidbi_section_php_extensions(): array
{
    $important = [
        'curl',
        'dom',
        'exif',
        'fileinfo',
        'gd',
        'imagick',
        'iconv',
        'intl',
        'json',
        'mbstring',
        'mysqli',
        'mysqlnd',
        'openssl',
        'pcre',
        'pdo_mysql',
        'simplexml',
        'soap',
        'xml',
        'xmlreader',
        'zip',
        'zlib',
        'redis',
        'memcached',
        'xdebug',
        'sodium',
        'bcmath',
        'filter',
    ];
    $loaded = get_loaded_extensions();
    sort($loaded);
    $rows = [];
    foreach ($important as $ext) {
        $rows[] = [$ext, in_array($ext, $loaded, true) ? 'Loaded' : 'Not loaded', in_array($ext, $loaded, true) ? 'ok' : 'warn'];
    }
    $rows[] = ['── All loaded extensions ──', implode(', ', $loaded)];
    return $rows;
}

function aidbi_section_server(): array
{
    $server  = $_SERVER;
    $ua      = $server['SERVER_SOFTWARE'] ?? 'Unknown';
    $uname   = function_exists('php_uname') ? php_uname() : 'N/A';

    $rows = [
        ['Server Software',    $ua],
        ['Server OS (uname)',  $uname],
        ['Server Name',        $server['SERVER_NAME'] ?? 'N/A'],
        ['Server IP',          $server['SERVER_ADDR'] ?? 'N/A'],
        ['Server Port',        $server['SERVER_PORT'] ?? 'N/A'],
        ['HTTPS',              (isset($server['HTTPS']) && $server['HTTPS'] !== 'off') ? 'Yes' : 'No'],
        ['HTTP_HOST',          $server['HTTP_HOST'] ?? 'N/A'],
        ['Document Root',      $server['DOCUMENT_ROOT'] ?? 'N/A'],
        ['Request Time',       isset($server['REQUEST_TIME']) ? gmdate('Y-m-d H:i:s', $server['REQUEST_TIME']) . ' UTC' : 'N/A'],
    ];

    // Hosting/environment detection (best-effort)
    $hosting = 'Unknown';
    if (defined('WPE_PLUGIN_VERSION'))                      $hosting = 'WP Engine';
    elseif (defined('PANTHEON_ENVIRONMENT'))                $hosting = 'Pantheon (' . PANTHEON_ENVIRONMENT . ')';
    elseif (getenv('KINSTA_ENVIRONMENT_NAME'))              $hosting = 'Kinsta';
    elseif (defined('FLYWHEEL_PLUGIN_DIR'))                 $hosting = 'Flywheel / Local';
    elseif (getenv('PLATFORM_APPLICATION_NAME'))            $hosting = 'Platform.sh';
    elseif (defined('WPMUDEV_HOSTING'))                     $hosting = 'WPMU DEV Hosting';
    elseif (file_exists('/etc/cloudlinux-release'))         $hosting = 'CloudLinux (Shared Hosting)';
    $rows[] = ['Detected Hosting',   $hosting];

    return $rows;
}

function aidbi_section_database(): array
{
    global $wpdb;
    $db_ver     = $wpdb->db_version();
    $db_host    = DB_HOST;
    $db_name    = DB_NAME;
    $db_charset = DB_CHARSET;
    $db_collate = DB_COLLATE ?: 'default';
    $status_ver = version_compare($db_ver, '5.7', '>=') ? 'ok' : 'warn';

    $rows = [
        ['DB Version (MySQL/MariaDB)', $db_ver,    $status_ver],
        ['DB Host',                    $db_host],
        ['DB Name',                    $db_name],
        ['DB Charset',                 $db_charset],
        ['DB Collation',               $db_collate],
        ['DB User',                    DB_USER],
        ['Max Allowed Packet',         aidbi_db_var('max_allowed_packet')],
        ['innodb_buffer_pool_size',    aidbi_db_var('innodb_buffer_pool_size')],
        ['query_cache_type',           aidbi_db_var('query_cache_type')],
    ];

    // Table list & sizes
    $tables = $wpdb->get_results($wpdb->prepare(
        'SELECT table_name AS name, ROUND((data_length + index_length)/1024/1024, 2) AS size_mb
		 FROM information_schema.TABLES
		 WHERE table_schema = %s
		 ORDER BY (data_length + index_length) DESC',
        $db_name
    ));
    if ($tables) {
        $rows[] = ['── Tables ──', sprintf(__('%d tables found', 'ai-debug-info'), count($tables))];
        foreach ($tables as $t) {
            $rows[] = [$t->name, $t->size_mb . ' MB'];
        }
    }

    // Auto-increments (useful for detecting large sites)
    $ai = $wpdb->get_results(
        "SELECT table_name AS name, auto_increment AS ai
		 FROM information_schema.TABLES
		 WHERE table_schema = '" . esc_sql($db_name) . "'
		   AND auto_increment IS NOT NULL
		 ORDER BY auto_increment DESC
		 LIMIT 10"
    );
    if ($ai) {
        $rows[] = ['── Auto Increments (top 10) ──', ''];
        foreach ($ai as $r) {
            $rows[] = [$r->name . ' (AUTO_INCREMENT)', number_format((float) $r->ai)];
        }
    }

    return $rows;
}

function aidbi_db_var(string $name): string
{
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare('SHOW VARIABLES LIKE %s', $name));
    return $row ? $row->Value : 'N/A';
}

function aidbi_section_active_plugins(): array
{
    $active  = get_option('active_plugins', []);
    $all     = get_plugins();
    $update  = get_site_transient('update_plugins');
    $rows    = [];

    foreach ($active as $plugin_file) {
        if (! isset($all[$plugin_file])) {
            continue;
        }
        $p          = $all[$plugin_file];
        $has_update = isset($update->response[$plugin_file]);
        $rows[]     = [
            $p['Name'],
            sprintf(
                'v%s | %s | %s%s',
                $p['Version'],
                $p['Author'],
                $p['PluginURI'] ? $p['PluginURI'] : 'no URI',
                $has_update ? ' [UPDATE AVAILABLE: ' . $update->response[$plugin_file]->new_version . ']' : ''
            ),
            $has_update ? 'warn' : 'ok',
        ];
    }

    if (empty($rows)) {
        $rows[] = ['No active plugins', ''];
    }

    return $rows;
}

function aidbi_section_inactive_plugins(): array
{
    $active = get_option('active_plugins', []);
    $all    = get_plugins();
    $rows   = [];

    foreach ($all as $plugin_file => $p) {
        if (in_array($plugin_file, $active, true)) {
            continue;
        }
        $rows[] = [
            $p['Name'],
            sprintf('v%s | %s | Inactive', $p['Version'], $p['Author']),
            'warn',
        ];
    }

    if (empty($rows)) {
        $rows[] = ['No inactive plugins', ''];
    }

    return $rows;
}

function aidbi_section_theme(): array
{
    $theme  = wp_get_theme();
    $parent = $theme->parent();
    $update = get_site_transient('update_themes');
    $slug   = $theme->get_stylesheet();
    $rows   = [
        ['Active Theme Name',     $theme->get('Name')],
        ['Theme Version',         $theme->get('Version'),   $theme->get('Version') ? 'ok' : 'warn'],
        ['Theme Author',          $theme->get('Author')],
        ['Theme URI',             $theme->get('ThemeURI') ?: 'N/A'],
        ['Template (stylesheet)', $slug],
        ['Theme Directory',       $theme->get_theme_root() . DIRECTORY_SEPARATOR . $slug],
        [
            'Theme Update Available',
            isset($update->response[$slug]) ? $update->response[$slug]['new_version'] : 'Up to date',
            isset($update->response[$slug]) ? 'warn' : 'ok'
        ],
        ['Is Child Theme',        $parent ? 'Yes (parent: ' . $parent->get('Name') . ' v' . $parent->get('Version') . ')' : 'No'],
    ];

    // All installed themes
    $all_themes = wp_get_themes();
    $rows[]     = ['── All Installed Themes ──', count($all_themes) . ' themes installed'];
    foreach ($all_themes as $t_slug => $t) {
        $rows[] = [$t->get('Name'), 'v' . $t->get('Version') . ' | ' . $t->get('Author')];
    }

    return $rows;
}

function aidbi_section_wp_config(): array
{
    $debug          = defined('WP_DEBUG') && WP_DEBUG;
    $debug_log      = defined('WP_DEBUG_LOG') && WP_DEBUG_LOG;
    $debug_display  = defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY;
    $script_debug   = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG;
    $savequeries    = defined('SAVEQUERIES') && SAVEQUERIES;
    $cron_disabled  = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
    $alt_cron       = defined('ALTERNATE_WP_CRON') && ALTERNATE_WP_CRON;
    $ssl_admin      = defined('FORCE_SSL_ADMIN') && FORCE_SSL_ADMIN;
    $concatenate    = defined('CONCATENATE_SCRIPTS') && ! CONCATENATE_SCRIPTS;

    return [
        ['WP_DEBUG',             $debug ? 'Enabled' : 'Disabled',              $debug ? 'warn' : 'ok'],
        ['WP_DEBUG_LOG',         $debug_log ? 'Enabled' : 'Disabled',          $debug_log ? 'warn' : 'ok'],
        ['WP_DEBUG_DISPLAY',     $debug_display ? 'Enabled' : 'Disabled',      $debug_display ? 'warn' : 'ok'],
        ['SCRIPT_DEBUG',         $script_debug ? 'Enabled' : 'Disabled'],
        ['SAVEQUERIES',          $savequeries ? 'Enabled' : 'Disabled',        $savequeries ? 'warn' : 'ok'],
        ['DISABLE_WP_CRON',      $cron_disabled ? 'Yes' : 'No'],
        ['ALTERNATE_WP_CRON',    $alt_cron ? 'Yes' : 'No'],
        ['FORCE_SSL_ADMIN',      $ssl_admin ? 'Yes' : 'No',                    $ssl_admin ? 'ok' : ''],
        ['CONCATENATE_SCRIPTS=false', $concatenate ? 'Yes' : 'No'],
        ['WP Memory Limit',      WP_MEMORY_LIMIT],
        ['WP Max Memory Limit',  defined('WP_MAX_MEMORY_LIMIT') ? WP_MAX_MEMORY_LIMIT : 'N/A'],
        ['Cache (WP_CACHE)',     (defined('WP_CACHE') && WP_CACHE) ? 'Enabled' : 'Disabled'],
        ['Object Cache',         wp_using_ext_object_cache() ? 'External (Redis/Memcached/etc)' : 'Default (DB transients)', wp_using_ext_object_cache() ? 'ok' : ''],
        ['Block Editor (Gutenberg)', get_option('gutenberg-editor-default-template-part-post-status') !== false || class_exists('WP_REST_Blocks_Controller') ? 'Active' : 'Active (core)'],
        ['wp-config.php location', aidbi_find_wp_config()],
    ];
}

function aidbi_find_wp_config(): string
{
    if (file_exists(ABSPATH . 'wp-config.php')) {
        return ABSPATH . 'wp-config.php';
    }
    $parent = dirname(ABSPATH);
    if (file_exists($parent . '/wp-config.php') && ! file_exists($parent . '/wp-settings.php')) {
        return $parent . '/wp-config.php';
    }
    return 'Not found in standard locations';
}

function aidbi_section_media(): array
{
    $upload      = wp_upload_dir();
    $upload_path = $upload['basedir'];
    $upload_url  = $upload['baseurl'];
    $disk_free   = function_exists('disk_free_space') ? @disk_free_space($upload_path) : false;
    $disk_total  = function_exists('disk_total_space') ? @disk_total_space($upload_path) : false;

    $rows = [
        ['Upload Base Dir',        $upload_path],
        ['Upload Base URL',        $upload_url],
        ['Upload Subdir (current)', $upload['subdir']],
        ['Uploads Writable',       wp_is_writable($upload_path) ? 'Yes' : 'No', wp_is_writable($upload_path) ? 'ok' : 'error'],
        ['Disk Free Space',        $disk_free !== false ? size_format($disk_free) : 'N/A', ($disk_free && $disk_free < 524288000) ? 'warn' : 'ok'],
        ['Disk Total Space',       $disk_total !== false ? size_format($disk_total) : 'N/A'],
        ['Max Upload Size (WP)',    size_format(wp_max_upload_size())],
        ['Organize by Month/Year', get_option('uploads_use_yearmonth_folders') ? 'Yes' : 'No'],
        ['Image Sizes',            implode(', ', get_intermediate_image_sizes())],
    ];

    // Image editing library
    $editor = _wp_image_editor_choose();
    $rows[] = ['Image Editor', $editor ?: 'None available', $editor ? 'ok' : 'warn'];

    return $rows;
}

function aidbi_section_content(): array
{
    global $wpdb;
    $rows = [];

    $post_types = get_post_types(['public' => true], 'objects');
    foreach ($post_types as $pt) {
        $count    = wp_count_posts($pt->name);
        $published = isset($count->publish) ? (int) $count->publish : 0;
        $rows[]   = ['Post Type: ' . $pt->label . ' (' . $pt->name . ')', 'Published: ' . $published];
    }

    $rows[] = ['Total Comments', (string) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments}")];
    $rows[] = ['Spam Comments',  (string) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'")];
    $rows[] = ['Pending Comments', (string) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = '0'")];

    $terms_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->terms}");
    $rows[]      = ['Total Terms (all taxonomies)', (string) $terms_count];

    $rows[] = ['WP Options Table Rows', (string) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options}")];
    $rows[] = ['Autoloaded Options Size', aidbi_autoload_size()];
    $rows[] = ['Registered Post Types', implode(', ', array_keys(get_post_types()))];
    $rows[] = ['Registered Taxonomies', implode(', ', array_keys(get_taxonomies()))];

    return $rows;
}

function aidbi_autoload_size(): string
{
    global $wpdb;
    $size = $wpdb->get_var(
        "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','1','true')"
    );
    return $size ? size_format((int) $size) : 'N/A';
}

function aidbi_section_users(): array
{
    global $wpdb;
    $rows  = [];
    $roles = wp_roles()->roles;
    foreach ($roles as $role_key => $role) {
        $count  = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
                $wpdb->prefix . 'capabilities',
                '%' . $wpdb->esc_like('"' . $role_key . '"') . '%'
            )
        );
        $rows[] = ['Role: ' . $role['name'], $count . ' users'];
    }

    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}");
    $rows  = array_merge([['Total Users', (string) $total]], $rows);

    return $rows;
}

function aidbi_section_filesystem(): array
{
    $paths = [
        ABSPATH                           => 'ABSPATH',
        ABSPATH . 'wp-admin'              => 'wp-admin',
        ABSPATH . 'wp-includes'           => 'wp-includes',
        WP_CONTENT_DIR                    => 'wp-content',
        WP_CONTENT_DIR . '/plugins'       => 'plugins dir',
        WP_CONTENT_DIR . '/themes'        => 'themes dir',
        WP_CONTENT_DIR . '/uploads'       => 'uploads dir',
        WP_CONTENT_DIR . '/upgrade'       => 'upgrade dir',
    ];
    $rows = [];
    foreach ($paths as $path => $label) {
        if (! file_exists($path)) {
            $rows[] = [$label, 'Does not exist', 'warn'];
            continue;
        }
        $writable = wp_is_writable($path);
        $perms    = file_exists($path) ? substr(sprintf('%o', fileperms($path)), -4) : 'N/A';
        $rows[]   = [$label . ' (' . $perms . ')', $writable ? 'Writable' : 'Not writable', $writable ? '' : 'warn'];
    }

    // .htaccess / nginx
    $htaccess     = ABSPATH . '.htaccess';
    $nginx_conf   = '/etc/nginx/nginx.conf';
    $rows[]       = ['.htaccess exists',     file_exists($htaccess) ? 'Yes' : 'No'];
    $rows[]       = ['nginx.conf exists',    file_exists($nginx_conf) ? 'Yes (server)' : 'Not found at default path'];
    $rows[]       = ['WP_CONTENT writable',  wp_is_writable(WP_CONTENT_DIR) ? 'Yes' : 'No', wp_is_writable(WP_CONTENT_DIR) ? 'ok' : 'error'];

    // Symlink check
    $rows[] = ['ABSPATH is symlink', is_link(rtrim(ABSPATH, '/')) ? 'Yes' : 'No'];

    return $rows;
}

function aidbi_section_cron(): array
{
    $cron_jobs = _get_cron_array();
    $rows      = [];

    if (empty($cron_jobs)) {
        return [['WP Cron', 'No scheduled events found', 'warn']];
    }

    $all_events = [];
    foreach ($cron_jobs as $timestamp => $hooks) {
        foreach ($hooks as $hook => $events) {
            foreach ($events as $event) {
                $all_events[] = [
                    'hook'      => $hook,
                    'timestamp' => $timestamp,
                    'schedule'  => $event['schedule'] ?? 'single',
                    'interval'  => $event['interval'] ?? 0,
                    'args'      => wp_json_encode($event['args'] ?? []),
                ];
            }
        }
    }

    usort($all_events, fn($a, $b) => $a['timestamp'] - $b['timestamp']);

    $rows[] = ['Total Scheduled Events', (string) count($all_events)];

    foreach (array_slice($all_events, 0, 40) as $ev) {
        $due  = $ev['timestamp'] - time();
        $when = $due > 0 ? 'in ' . human_time_diff(time(), $ev['timestamp']) : 'overdue by ' . human_time_diff($ev['timestamp']);
        $rows[] = [
            $ev['hook'],
            $ev['schedule'] . ' | Due: ' . $when . ' | ' . gmdate('Y-m-d H:i:s', $ev['timestamp']) . ' UTC',
            $due < -600 ? 'warn' : '',
        ];
    }

    if (count($all_events) > 40) {
        $rows[] = ['...', count($all_events) - 40 . ' more events not shown'];
    }

    return $rows;
}

function aidbi_section_rest(): array
{
    $rows = [
        ['REST API URL',      get_rest_url()],
        ['REST API Prefix',   rest_get_url_prefix()],
        ['Permalink Structure (for REST)', get_option('permalink_structure') ? 'Pretty permalinks (OK)' : 'Plain (REST may need index.php prefix)', get_option('permalink_structure') ? 'ok' : 'warn'],
    ];

    // Quick internal REST health check
    $rest_response = rest_do_request(new WP_REST_Request('GET', '/wp/v2/types'));
    $rows[]        = ['REST /wp/v2/types status', $rest_response->get_status() === 200 ? '200 OK' : $rest_response->get_status(), $rest_response->get_status() === 200 ? 'ok' : 'error'];

    // Rewrite rules
    global $wp_rewrite;
    $rows[] = ['Rewrite Rules Exist', $wp_rewrite->rules ? count($wp_rewrite->rules) . ' rules' : 'None (flush permalinks!)', $wp_rewrite->rules ? 'ok' : 'error'];
    $rows[] = ['Using Index Permalinks', $wp_rewrite->using_index_permalinks() ? 'Yes (index.php)' : 'No'];
    $rows[] = ['Using Mod_Rewrite', $wp_rewrite->using_mod_rewrite_permalinks() ? 'Yes' : 'No'];

    return $rows;
}

function aidbi_section_security(): array
{
    $rows = [];

    // Secret keys defined
    $keys = ['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'];
    foreach ($keys as $k) {
        $defined = defined($k);
        $rows[]  = [$k, $defined ? 'Defined (' . strlen(constant($k)) . ' chars)' : 'NOT DEFINED', $defined ? 'ok' : 'error'];
    }

    // Admin username "admin" check — count only, never reveal names
    $admin_exists = username_exists('admin');
    $rows[] = ['Username "admin" exists', $admin_exists ? 'Yes (security risk)' : 'No', $admin_exists ? 'error' : 'ok'];

    // File editor
    $file_edit_disabled = defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT;
    $rows[] = ['DISALLOW_FILE_EDIT', $file_edit_disabled ? 'Yes (secure)' : 'No (editor enabled)', $file_edit_disabled ? 'ok' : 'warn'];

    $file_mods_disabled = defined('DISALLOW_FILE_MODS') && DISALLOW_FILE_MODS;
    $rows[] = ['DISALLOW_FILE_MODS', $file_mods_disabled ? 'Yes' : 'No'];

    // SSL
    $ssl = is_ssl();
    $rows[] = ['SSL Active', $ssl ? 'Yes' : 'No', $ssl ? 'ok' : 'warn'];
    $rows[] = ['FORCE_SSL_ADMIN', (defined('FORCE_SSL_ADMIN') && FORCE_SSL_ADMIN) ? 'Yes' : 'No', (defined('FORCE_SSL_ADMIN') && FORCE_SSL_ADMIN) ? 'ok' : ''];

    // Login URL
    $rows[] = ['Login URL', wp_login_url()];

    // Failed logins - generic check via transients pattern (if plugin logs them)
    $rows[] = ['wp-login.php accessible', 'Use a security plugin to restrict it (informational)'];

    return $rows;
}

function aidbi_section_woocommerce(): array
{
    if (! class_exists('WooCommerce')) {
        return [['WooCommerce', 'Not installed / not active']];
    }

    global $woocommerce;
    $rows = [
        ['WooCommerce Version',   WC_VERSION],
        ['Store Currency',        get_woocommerce_currency() . ' (' . get_woocommerce_currency_symbol() . ')'],
        ['Store Address',         WC()->countries->get_base_address() . ', ' . WC()->countries->get_base_city() . ', ' . WC()->countries->get_base_country()],
        ['Tax Enabled',           wc_tax_enabled() ? 'Yes' : 'No'],
        ['Coupons Enabled',       wc_coupons_enabled() ? 'Yes' : 'No'],
        ['Guest Checkout',        get_option('woocommerce_enable_guest_checkout') === 'yes' ? 'Yes' : 'No'],
        ['Checkout Page',         get_permalink(wc_get_page_id('checkout'))],
        ['Cart Page',             get_permalink(wc_get_page_id('cart'))],
        ['Shop Page',             get_permalink(wc_get_page_id('shop'))],
        ['My Account Page',       get_permalink(wc_get_page_id('myaccount'))],
        ['Log Directory',         WC_LOG_DIR,  is_writable(WC_LOG_DIR) ? '' : 'warn'],
        ['Active Payment Gateways', implode(', ', array_keys(WC()->payment_gateways()->get_available_payment_gateways()))],
    ];

    // Counts
    $product_count = (int) wp_count_posts('product')->publish;
    $order_count   = function_exists('wc_orders_count') ? wc_orders_count('any') : (int) wp_count_posts('shop_order')->any;
    $rows[] = ['Published Products',  (string) $product_count];
    $rows[] = ['Total Orders',        (string) $order_count];

    return $rows;
}

function aidbi_section_constants(): array
{
    $wanted = [
        'ABSPATH',
        'WPINC',
        'WP_CONTENT_DIR',
        'WP_CONTENT_URL',
        'WP_PLUGIN_DIR',
        'WP_PLUGIN_URL',
        'WPMU_PLUGIN_DIR',
        'WP_MEMORY_LIMIT',
        'WP_MAX_MEMORY_LIMIT',
        'WP_DEBUG',
        'WP_DEBUG_LOG',
        'WP_DEBUG_DISPLAY',
        'SAVEQUERIES',
        'SCRIPT_DEBUG',
        'WP_CACHE',
        'DISABLE_WP_CRON',
        'ALTERNATE_WP_CRON',
        'WP_POST_REVISIONS',
        'AUTOSAVE_INTERVAL',
        'EMPTY_TRASH_DAYS',
        'FORCE_SSL_ADMIN',
        'DISALLOW_FILE_EDIT',
        'DISALLOW_FILE_MODS',
        'WP_HTTP_BLOCK_EXTERNAL',
        'WP_ACCESSIBLE_HOSTS',
        'DB_HOST',
        'DB_NAME',
        'DB_CHARSET',
        'DB_COLLATE',
        'COOKIEPATH',
        'SITECOOKIEPATH',
        'COOKIE_DOMAIN',
        'WPLANG',
        'WPML_PLUGIN_PATH',
    ];
    $rows = [];
    foreach ($wanted as $c) {
        if (defined($c)) {
            $val    = constant($c);
            $display = is_bool($val) ? ($val ? 'true' : 'false') : (string) $val;
            $rows[] = [$c, $display];
        }
    }
    return $rows;
}

function aidbi_section_php_ini(): array
{
    $directives = [
        'error_log',
        'log_errors',
        'log_errors_max_len',
        'session.save_handler',
        'session.save_path',
        'session.gc_maxlifetime',
        'session.cookie_httponly',
        'session.cookie_secure',
        'session.use_strict_mode',
        'disable_functions',
        'disable_classes',
        'open_basedir',
        'safe_mode',
        'expose_php',
        'short_open_tag',
        'realpath_cache_size',
        'realpath_cache_ttl',
        'xdebug.mode',
        'xdebug.output_dir',
    ];
    $rows = [];
    foreach ($directives as $d) {
        $val = ini_get($d);
        if ($val !== false) {
            $rows[] = [$d, $val !== '' ? $val : '(empty)'];
        }
    }
    return $rows;
}

function aidbi_section_error_log(): array
{
    $log_path = ini_get('error_log');

    // Also check WP debug.log
    $wp_log   = WP_CONTENT_DIR . '/debug.log';
    $rows     = [];

    foreach (['PHP error_log' => $log_path, 'WP debug.log' => $wp_log] as $label => $path) {
        if (empty($path) || ! file_exists($path) || ! is_readable($path)) {
            $rows[] = [$label, 'Not found or not readable at: ' . ($path ?: 'not configured')];
            continue;
        }

        $size   = filesize($path);
        $rows[] = [$label . ' (size)', size_format($size)];

        // Read last 100 lines safely
        $lines = aidbi_tail_file($path, 60);
        if ($lines) {
            $rows[] = [$label . ' (last 60 lines)', implode("\n", $lines)];
        }
    }

    return $rows;
}

function aidbi_tail_file(string $path, int $n = 60): array
{
    $fp    = @fopen($path, 'r');
    if (! $fp) {
        return [];
    }
    $lines = [];
    $chunk = 4096;
    $pos   = 0;
    fseek($fp, 0, SEEK_END);
    $size = ftell($fp);
    $buffer = '';
    while (count($lines) <= $n && $pos < $size) {
        $pos    = min($pos + $chunk, $size);
        fseek($fp, $size - $pos);
        $buffer = fread($fp, $pos) . $buffer;
        $lines  = explode("\n", $buffer);
    }
    fclose($fp);
    $lines = array_filter(array_slice($lines, -$n));
    return array_values($lines);
}

// ── Plain-text report builder (for clipboard) ─────────────────────────────────

function aidbi_build_text_report(): string
{
    $sections = aidbi_collect_all_sections();
    $out      = "=== AI DEBUG INFO REPORT ===\n";
    $out     .= 'Generated: ' . gmdate('Y-m-d H:i:s') . " UTC\n";
    $out     .= 'Site: ' . get_site_url() . "\n\n";

    foreach ($sections as $section) {
        $out .= str_repeat('─', 60) . "\n";
        $out .= '## ' . $section['title'] . "\n";
        $out .= str_repeat('─', 60) . "\n";
        foreach ($section['rows'] as $row) {
            $label = str_pad($row[0] ?? '', 38);
            $value = $row[1] ?? '';
            $out  .= $label . ' : ' . $value . "\n";
        }
        $out .= "\n";
    }

    return $out;
}
