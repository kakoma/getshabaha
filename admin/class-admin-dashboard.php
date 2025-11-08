<?php
if (!defined('ABSPATH')) exit;

class SHB_Admin_Dashboard {
    
    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'Shabaha',
            'Shabaha',
            'manage_options',
            'shabaha',
            [$this, 'render_dashboard'],
            'dashicons-money-alt',
            30
        );
        
        add_submenu_page(
            'shabaha',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'shabaha',
            [$this, 'render_dashboard']
        );
        
        add_submenu_page(
            'shabaha',
            'Funders',
            'Funders',
            'manage_options',
            'shabaha-funders',
            [$this, 'render_funders']
        );
        
        add_submenu_page(
            'shabaha',
            'Funding Pools',
            'Funding Pools',
            'manage_options',
            'shabaha-pools',
            [$this, 'render_pools']
        );
        
        add_submenu_page(
            'shabaha',
            'Transactions',
            'Transactions',
            'manage_options',
            'shabaha-transactions',
            [$this, 'render_transactions']
        );
        
        add_submenu_page(
            'shabaha',
            'Settings',
            'Settings',
            'manage_options',
            'shabaha-settings',
            [$this, 'render_settings']
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'shabaha') === false) {
            return;
        }
        
        wp_enqueue_style('sbh-admin', SHB_PLUGIN_URL . 'assets/css/admin.css', [], SHB_VERSION);
        wp_enqueue_script('sbh-admin', SHB_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], SHB_VERSION, true);
        
        wp_localize_script('sbh-admin', 'sbhAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('sbh_admin')
        ]);
    }
    
    /**
     * Render dashboard
     */
    public function render_dashboard() {
        global $wpdb;
        
        // Get statistics
        $total_transactions = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}sbh_transactions WHERE status = 'completed'"
        );
        
        $total_paid = $wpdb->get_var(
            "SELECT SUM(amount_paid) FROM {$wpdb->prefix}sbh_transactions WHERE status = 'completed'"
        );
        
        $total_students = $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}sbh_transactions WHERE status = 'completed'"
        );
        
        $active_pools = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}sbh_funding_pools WHERE status = 'active'"
        );
        
        include SHB_PLUGIN_DIR . 'admin/views/dashboard.php';
    }
    
    /**
     * Render funders page
     */
    public function render_funders() {
        global $wpdb;
        
        // Handle form submission
        if (isset($_POST['sbh_add_funder'])) {
            check_admin_referer('sbh_add_funder');
            
            $funder_name = sanitize_text_field($_POST['funder_name']);
            $wallet_address = sanitize_text_field($_POST['wallet_address']);
            $user_id = get_current_user_id();
            
            $wpdb->insert(
                $wpdb->prefix . 'sbh_funders',
                [
                    'user_id' => $user_id,
                    'funder_name' => $funder_name,
                    'wallet_address' => $wallet_address
                ],
                ['%d', '%s', '%s']
            );
            
            echo '<div class="notice notice-success"><p>Funder added successfully!</p></div>';
        }
        
        $funders = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}sbh_funders ORDER BY created_at DESC"
        );
        
        include SHB_PLUGIN_DIR . 'admin/views/funders.php';
    }
    
    /**
     * Render pools page
     */
public function render_pools() {
    global $wpdb;
    
    // Handle form submission
    if (isset($_POST['sbh_create_pool'])) {
        check_admin_referer('sbh_create_pool');
        
        $funder_id = intval($_POST['funder_id']);
        $course_id = intval($_POST['course_id']);
        $rate = floatval($_POST['points_to_currency_rate']);
        $amount = floatval($_POST['total_pool_amount']);
        
        $pool_id = $wpdb->insert(
            $wpdb->prefix . 'sbh_funding_pools',
            [
                'funder_id' => $funder_id,
                'course_id' => $course_id,
                'points_to_currency_rate' => $rate,
                'total_pool_amount' => $amount,
                'remaining_amount' => $amount,
                'status' => 'pending_auth' // Changed from 'active'
            ],
            ['%d', '%d', '%f', '%f', '%f', '%s']
        );
        
        // Add milestones
        if ($pool_id && isset($_POST['milestones'])) {
            foreach ($_POST['milestones'] as $milestone) {
                $wpdb->insert(
                    $wpdb->prefix . 'sbh_milestones',
                    [
                        'pool_id' => $pool_id,
                        'milestone_type' => 'points',
                        'milestone_value' => $milestone['points'],
                        'points_required' => intval($milestone['points']),
                        'description' => sanitize_text_field($milestone['description'])
                    ],
                    ['%d', '%s', '%s', '%d', '%s']
                );
            }
        }
        
        // Initiate grant request
        $grant_manager = new SHB_Grant_Manager();
        
        // Get funder wallet
        $funder = $wpdb->get_row($wpdb->prepare(
            "SELECT wallet_address FROM {$wpdb->prefix}sbh_funders WHERE id = %d",
            $funder_id
        ));
        
        if ($funder) {
            $grant_result = $grant_manager->request_grant($funder->wallet_address, $pool_id, $amount);
            
            if ($grant_result['success']) {
                // Redirect to authorization
                wp_redirect($grant_result['redirect_url']);
                exit;
            } else {
                echo '<div class="notice notice-error"><p>Pool created but authorization failed: ' . $grant_result['message'] . '</p></div>';
            }
        }
    }
    
    // Handle grant success message
    if (isset($_GET['grant_success']) && isset($_GET['pool_id'])) {
        $pool_id = intval($_GET['pool_id']);
        
        // Update pool to active
        $wpdb->update(
            $wpdb->prefix . 'sbh_funding_pools',
            ['status' => 'active'],
            ['id' => $pool_id],
            ['%s'],
            ['%d']
        );
        
        echo '<div class="notice notice-success"><p>Funding pool authorized successfully! Students can now claim rewards.</p></div>';
    }
    
    // Rest of the function...
    $pools = $wpdb->get_results(
        "SELECT p.*, f.funder_name, c.post_title as course_name 
        FROM {$wpdb->prefix}sbh_funding_pools p
        LEFT JOIN {$wpdb->prefix}sbh_funders f ON p.funder_id = f.id
        LEFT JOIN {$wpdb->posts} c ON p.course_id = c.ID
        ORDER BY p.created_at DESC"
    );
    
    $funders = $wpdb->get_results(
        "SELECT * FROM {$wpdb->prefix}sbh_funders"
    );
    
    $courses = get_posts([
        'post_type' => 'sfwd-courses',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    
    include SHB_PLUGIN_DIR . 'admin/views/pools.php';
}
    
    /**
     * Render transactions page
     */
    public function render_transactions() {
        global $wpdb;
        
        $transactions = $wpdb->get_results(
            "SELECT t.*, u.display_name, u.user_email, p.course_id, c.post_title as course_name
            FROM {$wpdb->prefix}sbh_transactions t
            LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON t.pool_id = p.id
            LEFT JOIN {$wpdb->posts} c ON p.course_id = c.ID
            ORDER BY t.created_at DESC
            LIMIT 100"
        );
        
        include SHB_PLUGIN_DIR . 'admin/views/transactions.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings() {
        // Handle form submission
        if (isset($_POST['sbh_save_settings'])) {
            check_admin_referer('sbh_save_settings');
            
            update_option('sbh_wallet_address_url', sanitize_text_field($_POST['wallet_address_url']));
            update_option('sbh_auth_server', sanitize_text_field($_POST['auth_server']));
            
            echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
        }
        
        $wallet_address_url = get_option('sbh_wallet_address_url', '');
        $auth_server = get_option('sbh_auth_server', '');
        
        include SHB_PLUGIN_DIR . 'admin/views/settings.php';
    }
}