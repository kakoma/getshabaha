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
    
    // Handle grant authorization redirect
    if (isset($_GET['authorize_pool'])) {
        $pool_id = intval($_GET['authorize_pool']);
        
        $pool = $wpdb->get_row($wpdb->prepare(
            "SELECT grant_redirect_url FROM {$wpdb->prefix}sbh_funding_pools WHERE id = %d",
            $pool_id
        ));
        
            
    // ADD DEBUGGING
    error_log('SHB: Authorize pool request. Pool ID: ' . $pool_id);
    error_log('SHB: Pool data: ' . print_r($pool, true));
    
 if ($pool && $pool->grant_redirect_url) {
        // Use JavaScript redirect since headers are already sent
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Redirecting to Authorization...</title>
            <style>
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                    background: #f0f0f1;
                }
                .redirect-box {
                    background: white;
                    padding: 40px;
                    border-radius: 8px;
                    box-shadow: 0 1px 3px rgba(0,0,0,0.13);
                    text-align: center;
                    max-width: 500px;
                }
                .spinner {
                    border: 4px solid #f3f3f3;
                    border-top: 4px solid #2271b1;
                    border-radius: 50%;
                    width: 40px;
                    height: 40px;
                    animation: spin 1s linear infinite;
                    margin: 20px auto;
                }
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
                .manual-link {
                    margin-top: 20px;
                    padding: 10px;
                    background: #f0f0f1;
                    border-radius: 4px;
                    word-break: break-all;
                    font-size: 12px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div class="redirect-box">
                <h2>🔐 Redirecting to Authorization</h2>
                <div class="spinner"></div>
                <p>Please wait while we redirect you to the Interledger authorization page...</p>
                <p style="color: #666; font-size: 14px;">If you are not redirected automatically, 
                   <a href="<?php echo esc_url($pool->grant_redirect_url); ?>" id="manual-redirect">click here</a>
                </p>
                <div class="manual-link">
                    <strong>Or copy this link:</strong><br>
                    <input type="text" value="<?php echo esc_attr($pool->grant_redirect_url); ?>" 
                           readonly onclick="this.select()" 
                           style="width: 100%; padding: 5px; margin-top: 5px;">
                </div>
            </div>
            <script>
                // Redirect after 1 second
                setTimeout(function() {
                    window.location.href = <?php echo json_encode($pool->grant_redirect_url); ?>;
                }, 1000);
            </script>
        </body>
        </html>
        <?php
        exit;
    } else {
        echo '<div class="notice notice-error"><p>Authorization URL not found for pool ID: ' . $pool_id . '</p></div>';
    }
    
    // Important: Don't continue to render the rest of the page
    return;
    }
    
    // Handle authorization completion callback
    if (isset($_GET['auth_complete']) && isset($_GET['pool_id'])) {
        $pool_id = intval($_GET['pool_id']);
        
        // Update pool status to active
        $wpdb->update(
            $wpdb->prefix . 'sbh_funding_pools',
            ['status' => 'active'],
            ['id' => $pool_id],
            ['%s'],
            ['%d']
        );
        
        echo '<div class="notice notice-success"><p>✅ Authorization successful! Pool is now active and students can claim rewards.</p></div>';
    }
    
    // Handle form submission - CREATE FUNDING POOL
    if (isset($_POST['sbh_create_pool'])) {
        check_admin_referer('sbh_create_pool');
        
        $funder_id = intval($_POST['funder_id']);
        $course_id = intval($_POST['course_id']);
        $rate = floatval($_POST['points_to_currency_rate']);
        $amount = floatval($_POST['total_pool_amount']);
        
        // Get funder info
        $funder = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}sbh_funders WHERE id = %d",
            $funder_id
        ));
        
        if (!$funder) {
            echo '<div class="notice notice-error"><p>Funder not found</p></div>';
        } else {
            // Get course info
            $course = get_post($course_id);
            
            // STEP 1: Create pool record first to get pool_id
            $pool_id = $wpdb->insert(
                $wpdb->prefix . 'sbh_funding_pools',
                [
                    'funder_id' => $funder_id,
                    'course_id' => $course_id,
                    'points_to_currency_rate' => $rate,
                    'total_pool_amount' => $amount,
                    'remaining_amount' => $amount,
                    'status' => 'creating'
                ],
                ['%d', '%d', '%f', '%f', '%f', '%s']
            );
            
            if (!$pool_id) {
                echo '<div class="notice notice-error"><p>Failed to create pool record in database</p></div>';
            } else {
                // Get the actual insert ID
                $pool_id = $wpdb->insert_id;
                
                // STEP 2: Call fund-wallet API with pool_id
                $api = new SHB_Open_Payments_API();
                
                $fund_data = [
                    'id' => (string)$funder_id,
                    'transactionAmount' => (string)round($amount * 100), // Convert to cents
                    'studentId' => 0,
                    'accountNumber' => $funder_id,
                    'currencyCode' => 'USD',
                    'externalId' => 'FUND-' . time(),
                    'StudentName' => $funder->funder_name,
                    'phoneNumber' => 'N/A',
                    'fromWallet' => $funder->wallet_address,
                    'toWallet' => 'https://ilp.interledger-test.dev/f42a647f', // Platform wallet
                    'comment' => "Funding pool for: {$course->post_title}",
                    'poolId' => $pool_id  // Pass pool_id for callback
                ];
                
                $fund_result = $api->fund_wallet($fund_data);
                
                if (!$fund_result['success']) {
                    // API call failed - delete the pool record
                    $wpdb->delete(
                        $wpdb->prefix . 'sbh_funding_pools',
                        ['id' => $pool_id],
                        ['%d']
                    );
                    
                    echo '<div class="notice notice-error"><p>Failed to fund wallet: ' . esc_html($fund_result['message']) . '</p></div>';
                } else {
                    $grant_data = $fund_result['data'];
                    
                    // STEP 3: Update pool with grant information
                    $update_result = $wpdb->update(
                        $wpdb->prefix . 'sbh_funding_pools',
                        [
                            'status' => 'pending_auth',
                            'continue_access_token' => $grant_data['grant']['continue']['access_token']['value'] ?? null,
                            'continue_uri' => $grant_data['grant']['continue']['uri'] ?? null,
                            'incoming_payment_id' => $grant_data['incomingPaymentId'] ?? null,
                            'quote_id' => $grant_data['quoteId'] ?? null,
                            'grant_redirect_url' => $grant_data['grant']['interact']['redirect'] ?? null,
                            'grant_finish_token' => $grant_data['grant']['interact']['finish'] ?? null
                        ],
                        ['id' => $pool_id],
                        ['%s', '%s', '%s', '%s', '%s', '%s', '%s'],
                        ['%d']
                    );
                    
                    if ($update_result === false) {
                        echo '<div class="notice notice-error"><p>Pool created but failed to save grant information</p></div>';
                        error_log('SHB: Failed to update pool with grant data. Pool ID: ' . $pool_id);
                    } else {
                        // STEP 4: Add milestones
                        if (isset($_POST['milestones'])) {
                            foreach ($_POST['milestones'] as $milestone) {
                                if (!empty($milestone['points'])) {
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
                        }
                        
                        // STEP 5: Show success message with authorization prompt
                        echo '<div class="notice notice-warning" style="border-left-color: #ffc107; padding: 15px;">';
                        echo '<h3 style="margin-top: 0;">⚠️ Pool Created - Authorization Required</h3>';
                        echo '<p><strong>The funding pool has been created successfully!</strong></p>';
                        echo '<p>However, before students can claim rewards, <strong>the funder must authorize the payment</strong>.</p>';
                        echo '<p>This is a one-time authorization that allows the system to automatically process student payouts.</p>';
                        echo '<p style="margin-top: 20px;">';
                        echo '<a href="' . admin_url('admin.php?page=shabaha-pools&authorize_pool=' . $pool_id) . '" ';
                        echo 'class="button button-primary button-hero" ';
                        echo 'style="background: #2271b1; border-color: #2271b1; box-shadow: 0 1px 0 #2271b1; text-shadow: 0 -1px 1px #2271b1, 1px 0 1px #2271b1, 0 1px 1px #2271b1, -1px 0 1px #2271b1;">';
                        echo '🔐 Authorize Payment Now</a>';
                        echo '</p>';
                        echo '<p><small><em>Pool ID: ' . $pool_id . ' | Amount: $' . number_format($amount, 2) . ' | Course: ' . esc_html($course->post_title) . '</em></small></p>';
                        echo '</div>';
                    }
                }
            }
        }
    }
    
    // Get pools list for display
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
                    update_option('sbh_platform_wallet', sanitize_text_field($_POST['platform_wallet'])); 

            echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
        }
        
        $wallet_address_url = get_option('sbh_wallet_address_url', '');
        $auth_server = get_option('sbh_auth_server', '');
        
        include SHB_PLUGIN_DIR . 'admin/views/settings.php';
    }
}