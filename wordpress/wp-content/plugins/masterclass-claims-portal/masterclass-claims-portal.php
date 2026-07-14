<?php
/**
 * Plugin Name: Master Class Claims Portal
 * Description: Claims submission, tracking, documents, permissions, audit logging and SMTP configuration.
 * Version: 0.1.0
 * Author: Master Class Claims Services Limited
 * Requires at least: 6.8
 * Requires PHP: 8.2
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class MCCS_Claims_Portal
{
    private const VERSION = '0.1.0';
    private const MAX_UPLOAD_BYTES = 26214400; // 25 MB.

    public static function boot(): void
    {
        register_activation_hook(__FILE__, [self::class, 'activate']);
        add_action('admin_menu', [self::class, 'register_admin_menu']);
        add_action('admin_init', [self::class, 'register_settings']);
        add_action('phpmailer_init', [self::class, 'configure_smtp']);
        add_action('admin_post_mccs_send_test_email', [self::class, 'send_test_email']);
        add_action('admin_notices', [self::class, 'show_environment_notices']);
    }

    public static function activate(): void
    {
        self::create_tables();
        self::create_roles();
        self::create_portal_pages();
        update_option('mccs_plugin_version', self::VERSION);
        flush_rewrite_rules();
    }

    private static function create_tables(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $claims = $wpdb->prefix . 'mccs_claims';
        $documents = $wpdb->prefix . 'mccs_claim_documents';
        $history = $wpdb->prefix . 'mccs_claim_status_history';
        $messages = $wpdb->prefix . 'mccs_claim_messages';
        $permissions = $wpdb->prefix . 'mccs_user_permissions';
        $audit = $wpdb->prefix . 'mccs_audit_log';

        dbDelta("CREATE TABLE {$claims} (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            reference_no varchar(32) NOT NULL,
            client_user_id bigint unsigned NOT NULL,
            assigned_user_id bigint unsigned NULL,
            claim_type varchar(80) NOT NULL,
            policy_number varchar(120) NULL,
            insurer_name varchar(190) NULL,
            incident_date date NULL,
            incident_location varchar(255) NULL,
            description longtext NOT NULL,
            status varchar(60) NOT NULL DEFAULT 'submitted',
            priority varchar(20) NOT NULL DEFAULT 'normal',
            estimated_loss decimal(18,2) NULL,
            currency char(3) NOT NULL DEFAULT 'KES',
            submitted_at datetime NULL,
            closed_at datetime NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY reference_no (reference_no),
            KEY client_user_id (client_user_id),
            KEY assigned_user_id (assigned_user_id),
            KEY status (status)
        ) {$charset};");

        dbDelta("CREATE TABLE {$documents} (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            claim_id bigint unsigned NOT NULL,
            uploaded_by bigint unsigned NOT NULL,
            document_type varchar(80) NULL,
            original_name varchar(255) NOT NULL,
            stored_name varchar(255) NOT NULL,
            relative_path varchar(500) NOT NULL,
            mime_type varchar(120) NOT NULL,
            file_size bigint unsigned NOT NULL,
            review_status varchar(30) NOT NULL DEFAULT 'pending',
            review_note text NULL,
            version_no int unsigned NOT NULL DEFAULT 1,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY claim_id (claim_id),
            KEY review_status (review_status)
        ) {$charset};");

        dbDelta("CREATE TABLE {$history} (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            claim_id bigint unsigned NOT NULL,
            previous_status varchar(60) NULL,
            new_status varchar(60) NOT NULL,
            public_note text NULL,
            internal_note text NULL,
            changed_by bigint unsigned NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY claim_id (claim_id)
        ) {$charset};");

        dbDelta("CREATE TABLE {$messages} (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            claim_id bigint unsigned NOT NULL,
            sender_user_id bigint unsigned NOT NULL,
            message longtext NOT NULL,
            visibility varchar(20) NOT NULL DEFAULT 'client',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY claim_id (claim_id)
        ) {$charset};");

        dbDelta("CREATE TABLE {$permissions} (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint unsigned NOT NULL,
            permission_key varchar(100) NOT NULL,
            granted tinyint(1) NOT NULL DEFAULT 1,
            granted_by bigint unsigned NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_permission (user_id, permission_key)
        ) {$charset};");

        dbDelta("CREATE TABLE {$audit} (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint unsigned NULL,
            claim_id bigint unsigned NULL,
            action_key varchar(100) NOT NULL,
            object_type varchar(80) NULL,
            object_id bigint unsigned NULL,
            metadata_json longtext NULL,
            ip_address varchar(64) NULL,
            user_agent varchar(500) NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY claim_id (claim_id),
            KEY action_key (action_key)
        ) {$charset};");
    }

    private static function create_roles(): void
    {
        $capabilities = [
            'mccs_view_claims', 'mccs_edit_claims', 'mccs_assign_claims',
            'mccs_update_claim_status', 'mccs_manage_documents',
            'mccs_view_reports', 'mccs_manage_users', 'mccs_manage_settings',
            'mccs_view_audit_logs',
        ];

        $roles = [
            'mccs_claims_manager' => ['Claims Manager', $capabilities],
            'mccs_claims_officer' => ['Claims Officer', array_slice($capabilities, 0, 5)],
            'mccs_document_reviewer' => ['Document Reviewer', ['mccs_view_claims', 'mccs_manage_documents']],
            'mccs_finance_officer' => ['Finance Officer', ['mccs_view_claims', 'mccs_view_reports']],
            'mccs_client' => ['Client', ['read']],
        ];

        foreach ($roles as $slug => [$label, $caps]) {
            $mapped = ['read' => true];
            foreach ($caps as $cap) {
                $mapped[$cap] = true;
            }
            add_role($slug, $label, $mapped);
        }

        $admin = get_role('administrator');
        if ($admin) {
            foreach ($capabilities as $cap) {
                $admin->add_cap($cap);
            }
        }
    }

    private static function create_portal_pages(): void
    {
        $pages = [
            'client-login' => ['Client Login', '[mccs_client_login]'],
            'client-register' => ['Client Registration', '[mccs_client_register]'],
            'client-dashboard' => ['Client Dashboard', '[mccs_client_dashboard]'],
            'submit-claim' => ['Submit a Claim', '[mccs_submit_claim]'],
            'my-claims' => ['My Claims', '[mccs_my_claims]'],
            'track-claim' => ['Track a Claim', '[mccs_track_claim]'],
        ];

        foreach ($pages as $slug => [$title, $content]) {
            if (get_page_by_path($slug)) {
                continue;
            }
            wp_insert_post([
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => $title,
                'post_name' => $slug,
                'post_content' => $content,
            ]);
        }
    }

    public static function register_admin_menu(): void
    {
        add_menu_page('Claims Portal', 'Claims Portal', 'mccs_view_claims', 'mccs-claims', [self::class, 'render_dashboard'], 'dashicons-clipboard', 25);
        add_submenu_page('mccs-claims', 'Email Settings', 'Email Settings', 'mccs_manage_settings', 'mccs-email-settings', [self::class, 'render_email_settings']);
    }

    public static function render_dashboard(): void
    {
        echo '<div class="wrap"><h1>Master Class Claims Portal</h1><p>The database, roles, permissions and portal pages are installed. Claim workflow screens are implemented in the next development milestone.</p></div>';
    }

    public static function register_settings(): void
    {
        register_setting('mccs_email', 'mccs_smtp', ['sanitize_callback' => [self::class, 'sanitize_smtp']]);
    }

    public static function sanitize_smtp(array $value): array
    {
        return [
            'enabled' => empty($value['enabled']) ? 0 : 1,
            'host' => sanitize_text_field($value['host'] ?? ''),
            'port' => max(1, min(65535, absint($value['port'] ?? 587))),
            'username' => sanitize_text_field($value['username'] ?? ''),
            'password' => (string) ($value['password'] ?? ''),
            'encryption' => in_array(($value['encryption'] ?? ''), ['tls', 'ssl', 'none'], true) ? $value['encryption'] : 'tls',
            'auth' => empty($value['auth']) ? 0 : 1,
            'from_name' => sanitize_text_field($value['from_name'] ?? 'Master Class Claims Services'),
            'from_email' => sanitize_email($value['from_email'] ?? 'info@masterclassclaims.co.ke'),
        ];
    }

    public static function render_email_settings(): void
    {
        $settings = wp_parse_args(get_option('mccs_smtp', []), [
            'enabled' => 0, 'host' => '', 'port' => 587, 'username' => '', 'password' => '',
            'encryption' => 'tls', 'auth' => 1,
            'from_name' => 'Master Class Claims Services', 'from_email' => 'info@masterclassclaims.co.ke',
        ]);
        ?>
        <div class="wrap"><h1>Email Settings</h1>
        <?php if (!empty($_GET['mccs_test'])): ?><div class="notice notice-<?php echo $_GET['mccs_test'] === 'success' ? 'success' : 'error'; ?>"><p><?php echo $_GET['mccs_test'] === 'success' ? 'Test email sent.' : 'Test email failed. Check settings and server logs.'; ?></p></div><?php endif; ?>
        <form method="post" action="options.php"><?php settings_fields('mccs_email'); ?>
        <table class="form-table">
        <tr><th>Enable SMTP</th><td><label><input type="checkbox" name="mccs_smtp[enabled]" value="1" <?php checked($settings['enabled'], 1); ?>> Use configured SMTP server</label></td></tr>
        <tr><th>Host</th><td><input class="regular-text" name="mccs_smtp[host]" value="<?php echo esc_attr($settings['host']); ?>" required></td></tr>
        <tr><th>Port</th><td><input type="number" name="mccs_smtp[port]" value="<?php echo esc_attr($settings['port']); ?>" min="1" max="65535"></td></tr>
        <tr><th>Username</th><td><input class="regular-text" name="mccs_smtp[username]" value="<?php echo esc_attr($settings['username']); ?>"></td></tr>
        <tr><th>Password</th><td><input class="regular-text" type="password" name="mccs_smtp[password]" value="<?php echo esc_attr($settings['password']); ?>" autocomplete="new-password"></td></tr>
        <tr><th>Encryption</th><td><select name="mccs_smtp[encryption]"><option value="tls" <?php selected($settings['encryption'], 'tls'); ?>>TLS</option><option value="ssl" <?php selected($settings['encryption'], 'ssl'); ?>>SSL</option><option value="none" <?php selected($settings['encryption'], 'none'); ?>>None</option></select></td></tr>
        <tr><th>Authentication</th><td><label><input type="checkbox" name="mccs_smtp[auth]" value="1" <?php checked($settings['auth'], 1); ?>> Required</label></td></tr>
        <tr><th>Sender name</th><td><input class="regular-text" name="mccs_smtp[from_name]" value="<?php echo esc_attr($settings['from_name']); ?>"></td></tr>
        <tr><th>Sender email</th><td><input class="regular-text" type="email" name="mccs_smtp[from_email]" value="<?php echo esc_attr($settings['from_email']); ?>"></td></tr>
        </table><?php submit_button(); ?></form>
        <hr><h2>Send test email</h2><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="mccs_send_test_email"><?php wp_nonce_field('mccs_send_test_email'); ?><input type="email" name="recipient" required placeholder="recipient@example.com" class="regular-text"> <?php submit_button('Send Test Email', 'secondary', 'submit', false); ?></form></div>
        <?php
    }

    public static function configure_smtp($phpmailer): void
    {
        $settings = get_option('mccs_smtp', []);
        if (empty($settings['enabled']) || empty($settings['host'])) {
            return;
        }
        $phpmailer->isSMTP();
        $phpmailer->Host = $settings['host'];
        $phpmailer->Port = (int) ($settings['port'] ?? 587);
        $phpmailer->SMTPAuth = !empty($settings['auth']);
        $phpmailer->Username = $settings['username'] ?? '';
        $phpmailer->Password = $settings['password'] ?? '';
        if (($settings['encryption'] ?? 'tls') !== 'none') {
            $phpmailer->SMTPSecure = $settings['encryption'];
        }
        $phpmailer->From = $settings['from_email'] ?? 'info@masterclassclaims.co.ke';
        $phpmailer->FromName = $settings['from_name'] ?? 'Master Class Claims Services';
    }

    public static function send_test_email(): void
    {
        if (!current_user_can('mccs_manage_settings')) {
            wp_die('Not allowed.');
        }
        check_admin_referer('mccs_send_test_email');
        $recipient = sanitize_email($_POST['recipient'] ?? '');
        $sent = $recipient && wp_mail($recipient, 'Master Class SMTP Test', 'Your Master Class Claims Services SMTP configuration is working.');
        wp_safe_redirect(add_query_arg('mccs_test', $sent ? 'success' : 'failed', admin_url('admin.php?page=mccs-email-settings')));
        exit;
    }

    public static function show_environment_notices(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $uploadLimit = wp_max_upload_size();
        if ($uploadLimit < self::MAX_UPLOAD_BYTES) {
            echo '<div class="notice notice-warning"><p><strong>Master Class Claims Portal:</strong> The server upload limit is below 25 MB. Increase <code>upload_max_filesize</code> and <code>post_max_size</code> in HostAfrica PHP settings.</p></div>';
        }
    }
}

MCCS_Claims_Portal::boot();
