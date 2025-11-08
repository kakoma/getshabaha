<?php
if (!defined('ABSPATH')) exit;

class SHB_Conversion_Engine {
    
    private $api;
    private $wallet_manager;
    
    public function __construct() {
        $this->api = new SHB_Open_Payments_API();
        $this->wallet_manager = new SHB_Wallet_Manager();
        
        // Hook for manual conversion trigger (we'll add button in user profile)
        add_action('wp_ajax_sbh_convert_points', [$this, 'ajax_convert_points']);
        
        // Hook for automatic conversion when milestone reached
        add_action('sbh_milestone_reached', [$this, 'process_milestone_payout'], 10, 3);
    }
    
    /**
     * Calculate how much money a user can claim based on their points
     */
    public function calculate_available_payout($user_id, $pool_id) {
        global $wpdb;
        
        // Get user's current points
        $points_balance = gamipress_get_user_points($user_id, 'shabaha-point');
        
        // Get pool details
        $pool = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}sbh_funding_pools WHERE id = %d AND status = 'active'",
            $pool_id
        ));
        
        if (!$pool || $pool->remaining_amount <= 0) {
            return [
                'can_convert' => false,
                'points_available' => $points_balance,
                'money_equivalent' => 0,
                'reason' => 'No active funding pool available'
            ];
        }
        
        // Calculate money equivalent
        $money_equivalent = $points_balance * $pool->points_to_currency_rate;
        
        // Check if pool has enough funds
        if ($money_equivalent > $pool->remaining_amount) {
            $money_equivalent = $pool->remaining_amount;
            $points_available = floor($pool->remaining_amount / $pool->points_to_currency_rate);
        } else {
            $points_available = $points_balance;
        }
        
        // Check if user has already converted these points
        $already_converted = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(points_converted) FROM {$wpdb->prefix}sbh_transactions 
            WHERE user_id = %d AND pool_id = %d AND status IN ('completed', 'pending')",
            $user_id,
            $pool_id
        ));
        
        $available_points = $points_balance - intval($already_converted);
        $available_money = $available_points * $pool->points_to_currency_rate;
        
        return [
            'can_convert' => $available_points > 0 && $available_money > 0,
            'points_available' => $available_points,
            'money_equivalent' => $available_money,
            'conversion_rate' => $pool->points_to_currency_rate,
            'pool_remaining' => $pool->remaining_amount
        ];
    }
    
    /**
     * Convert points to money and trigger Interledger payment
     */
    public function convert_points_to_money($user_id, $pool_id, $points_to_convert) {
        global $wpdb;
        
        // Validate user has wallet
        if (!$this->wallet_manager->user_has_wallet($user_id)) {
            return [
                'success' => false,
                'message' => 'Please set up your Interledger wallet address first'
            ];
        }
        
        // Get conversion details
        $payout_info = $this->calculate_available_payout($user_id, $pool_id);
        
        if (!$payout_info['can_convert']) {
            return [
                'success' => false,
                'message' => $payout_info['reason'] ?? 'Cannot convert points at this time'
            ];
        }
        
        // Validate points to convert
        if ($points_to_convert > $payout_info['points_available']) {
            return [
                'success' => false,
                'message' => 'Insufficient points available for conversion'
            ];
        }
        
        // Get pool info
        $pool = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}sbh_funding_pools WHERE id = %d",
            $pool_id
        ));
        
        // Calculate amount
        $amount_to_pay = $points_to_convert * $pool->points_to_currency_rate;
        
        // Create transaction record
        $transaction_id = $wpdb->insert(
            $wpdb->prefix . 'sbh_transactions',
            [
                'user_id' => $user_id,
                'pool_id' => $pool_id,
                'points_converted' => $points_to_convert,
                'amount_paid' => $amount_to_pay,
                'currency' => 'USD',
                'status' => 'pending'
            ],
            ['%d', '%d', '%d', '%f', '%s', '%s']
        );
        
        if (!$transaction_id) {
            return [
                'success' => false,
                'message' => 'Failed to create transaction record'
            ];
        }
        
        // Get wallet addresses
        $student_wallet = $this->wallet_manager->get_user_wallet($user_id);
        
        // Get funder wallet
        $funder = $wpdb->get_row($wpdb->prepare(
            "SELECT wallet_address FROM {$wpdb->prefix}sbh_funders WHERE id = %d",
            $pool->funder_id
        ));
        
        if (!$funder) {
            $wpdb->update(
                $wpdb->prefix . 'sbh_transactions',
                ['status' => 'failed'],
                ['id' => $transaction_id]
            );
            
            return [
                'success' => false,
                'message' => 'Funder wallet not found'
            ];
        }
        
        // TODO: Get access token (this would require OAuth flow)
        // For hackathon demo, we'll simulate or use pre-configured token
// Get stored access token from pool
$grant_manager = new SHB_Grant_Manager();

if (!$grant_manager->pool_has_valid_grant($pool_id)) {
    $wpdb->update(
        $wpdb->prefix . 'sbh_transactions',
        ['status' => 'pending_auth'],
        ['id' => $transaction_id]
    );
    
    return [
        'success' => false,
        'message' => 'Pool authorization expired. Please contact the funder to re-authorize.',
        'transaction_id' => $transaction_id
    ];
}

$access_token = $grant_manager->get_pool_access_token($pool_id);        
        if (!$access_token) {
            // For now, mark as pending_auth
            $wpdb->update(
                $wpdb->prefix . 'sbh_transactions',
                ['status' => 'pending_auth'],
                ['id' => $transaction_id]
            );
            
            return [
                'success' => false,
                'message' => 'Funder authorization required. Transaction saved as pending.',
                'transaction_id' => $transaction_id
            ];
        }
        
        // Create incoming payment for student
        $incoming_payment = $this->api->create_incoming_payment(
            $student_wallet,
            $access_token,
            $amount_to_pay,
            "Shabaha learning reward - {$points_to_convert} points"
        );
        
        if (!$incoming_payment) {
            $wpdb->update(
                $wpdb->prefix . 'sbh_transactions',
                ['status' => 'failed'],
                ['id' => $transaction_id]
            );
            
            return [
                'success' => false,
                'message' => 'Failed to create incoming payment'
            ];
        }
        
        // Create outgoing payment from funder
        $payment_result = $this->api->create_outgoing_payment(
            $funder->wallet_address,
            $access_token,
            $amount_to_pay,
            $incoming_payment['id'],
            "Shabaha funding payout to student #{$user_id}"
        );
        
        if (!$payment_result) {
            $wpdb->update(
                $wpdb->prefix . 'sbh_transactions',
                ['status' => 'failed'],
                ['id' => $transaction_id]
            );
            
            return [
                'success' => false,
                'message' => 'Payment failed. Please try again.'
            ];
        }
        
        // Update transaction with Interledger TX ID
        $wpdb->update(
            $wpdb->prefix . 'sbh_transactions',
            [
                'interledger_tx_id' => $payment_result['id'],
                'status' => 'completed'
            ],
            ['id' => $transaction_id],
            ['%s', '%s'],
            ['%d']
        );
        
        // Update pool remaining amount
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}sbh_funding_pools 
            SET remaining_amount = remaining_amount - %f 
            WHERE id = %d",
            $amount_to_pay,
            $pool_id
        ));
        
        // Log the conversion
        error_log("SHB: Converted {$points_to_convert} points to \${$amount_to_pay} for user {$user_id}");
        
        return [
            'success' => true,
            'message' => "Successfully converted {$points_to_convert} points to \${$amount_to_pay}!",
            'transaction_id' => $transaction_id,
            'amount' => $amount_to_pay,
            'interledger_tx_id' => $payment_result['id']
        ];
    }
    
    /**
     * Process payout when milestone is reached
     */
    public function process_milestone_payout($user_id, $milestone_id, $pool_id) {
        global $wpdb;
        
        // Get milestone details
        $milestone = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}sbh_milestones WHERE id = %d",
            $milestone_id
        ));
        
        if (!$milestone) {
            return false;
        }
        
        // Get user's points
        $user_points = gamipress_get_user_points($user_id, 'shabaha-point');
        
        // Check if user has reached the milestone
        if ($user_points < $milestone->points_required) {
            return false;
        }
        
        // Automatically convert the milestone points
        return $this->convert_points_to_money($user_id, $pool_id, $milestone->points_required);
    }
    
    /**
     * AJAX handler for manual conversion
     */
    public function ajax_convert_points() {
        check_ajax_referer('sbh_convert_points', 'nonce');
        
        $user_id = get_current_user_id();
        $pool_id = intval($_POST['pool_id'] ?? 0);
        $points = intval($_POST['points'] ?? 0);
        
        if (!$user_id || !$pool_id || !$points) {
            wp_send_json_error(['message' => 'Invalid parameters']);
        }
        
        $result = $this->convert_points_to_money($user_id, $pool_id, $points);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    /**
     * Get user's transaction history
     */
    public function get_user_transactions($user_id, $limit = 10) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT t.*, p.course_id, p.points_to_currency_rate 
            FROM {$wpdb->prefix}sbh_transactions t
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON t.pool_id = p.id
            WHERE t.user_id = %d
            ORDER BY t.created_at DESC
            LIMIT %d",
            $user_id,
            $limit
        ));
    }
}