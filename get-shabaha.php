<?php
/**
 * Plugin Name: Get Shabaha
 * Plugin URI: https://kanzucode.com
 * Description: Incentivize learning with points that convert to real money via Interledger Open Payments
 * Version: 1.0.0
 * Author: Kanzu Code Foundation
 * Author URI: https://kanzucodefoundation.org
 * License: GPL v2 or later
 * Text Domain: sbh
 */

if (!defined('ABSPATH')) exit;

// Define plugin constants
define('SHB_VERSION', '1.0.0');
define('SHB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SHB_PLUGIN_URL', plugin_dir_url(__FILE__));

// Autoload classes
// Autoload classes
spl_autoload_register(function ($class) {
    $prefix = 'SHB_';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    
    // Determine directory based on class name
    // Admin classes (SHB_Admin_*) go to admin/
    // All other classes go to includes/
    if (strpos($relative_class, 'Admin_') === 0) {
        $base_dir = SHB_PLUGIN_DIR . 'admin/';
    } else {
        $base_dir = SHB_PLUGIN_DIR . 'includes/';
    }
    
    // Convert class name to file name
    // Example: SHB_Admin_Dashboard → class-admin-dashboard.php
    // Example: SHB_Wallet_Manager → class-wallet-manager.php
    $file = $base_dir . 'class-' . strtolower(str_replace('_', '-', $relative_class)) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Initialize plugin
function sbh_init() {
    // Check dependencies
    if (!class_exists('LearnDash_Settings_Section') || !class_exists('GamiPress')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>The Shabaha plugin requires LearnDash and GamiPress to be installed and activated.</p></div>';
        });
        return;
    }
    
    // Initialize core classes
    $wallet_manager = new SHB_Wallet_Manager();
    $conversion_engine = new SHB_Conversion_Engine();
    $milestone_handler = new SHB_Milestone_Handler();
    $grant_manager = new SHB_Grant_Manager();

    // Admin interface
    if (is_admin()) {
        $admin_dashboard = new SHB_Admin_Dashboard();
    }
}
add_action('plugins_loaded', 'sbh_init');

add_action('admin_init', 'sbh_save_settings_handler');
function sbh_save_settings_handler() {
    if (isset($_POST['sbh_save_settings'])) {
        check_admin_referer('sbh_save_settings');
        
        update_option('sbh_enable_email_notifications', isset($_POST['enable_email_notifications']));
        update_option('sbh_test_mode', isset($_POST['test_mode']));
    }
}
// Activation hook - create necessary tables
register_activation_hook(__FILE__, 'sbh_activate');
function sbh_activate() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    
    // Table for wallet addresses
    $sql_wallets = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbh_wallets (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        wallet_address varchar(255) NOT NULL,
        payment_pointer varchar(255),
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY user_id (user_id)
    ) $charset_collate;";
    
    // Table for funders
    $sql_funders = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbh_funders (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        funder_name varchar(255) NOT NULL,
        wallet_address varchar(255) NOT NULL,
        total_funded decimal(10,2) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    // Table for course funding pools
    $sql_pools = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbh_funding_pools (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        funder_id bigint(20) NOT NULL,
        course_id bigint(20) NOT NULL,
        points_to_currency_rate decimal(10,4) NOT NULL,
        total_pool_amount decimal(10,2) NOT NULL,
        remaining_amount decimal(10,2) NOT NULL,
        access_token TEXT NULL AFTER remaining_amount,
        grant_id VARCHAR(255) NULL AFTER access_token,
        grant_expires_at DATETIME NULL AFTER grant_id,
        continue_access_token VARCHAR(255) NULL,
        continue_uri TEXT NULL,
        incoming_payment_id TEXT NULL,
        quote_id TEXT NULL,
        grant_redirect_url TEXT NULL,
        grant_finish_token VARCHAR(255) NULL,
        status varchar(20) DEFAULT 'active',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    // Table for milestones
    $sql_milestones = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbh_milestones (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        pool_id bigint(20) NOT NULL,
        milestone_type varchar(50) NOT NULL,
        milestone_value varchar(255) NOT NULL,
        points_required int(11) NOT NULL,
        description text,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    // Table for transactions
    $sql_transactions = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}sbh_transactions (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        pool_id bigint(20) NOT NULL,
        points_converted int(11) NOT NULL,
        amount_paid decimal(10,2) NOT NULL,
        currency varchar(3) DEFAULT 'USD',
        interledger_tx_id varchar(255),
        status varchar(20) DEFAULT 'pending',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_wallets);
    dbDelta($sql_funders);
    dbDelta($sql_pools);
    dbDelta($sql_milestones);
    dbDelta($sql_transactions);
}