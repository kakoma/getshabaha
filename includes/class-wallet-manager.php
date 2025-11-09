<?php
if (!defined('ABSPATH')) exit;

class SHB_Wallet_Manager {
    
    private $api;
    
    public function __construct() {
        $this->api = new SHB_Open_Payments_API();
        
        // Hook for user profile
        add_action('show_user_profile', [$this, 'display_wallet_field']);
        add_action('edit_user_profile', [$this, 'display_wallet_field']);
        add_action('personal_options_update', [$this, 'save_wallet_field']);
        add_action('edit_user_profile_update', [$this, 'save_wallet_field']);
        
        // Add wallet info to student dashboard
        add_shortcode('shabaha_wallet', [$this, 'wallet_shortcode']);
        add_shortcode('shabaha_convert_button', [$this, 'convert_button_shortcode']);
    }
    
    /**
     * Display wallet address field in user profile
     */
    public function display_wallet_field($user) {
        $wallet_address = $this->get_user_wallet($user->ID);
        $user_points = gamipress_get_user_points($user->ID, 'shabaha-point');
            $phone = get_user_meta($user->ID, 'sbh_phone_number', true);

        ?>
        <h3>Interledger Wallet</h3>
        <table class="form-table">
            <tr>
                <th><label for="sbh_wallet_address">Wallet Address / Payment Pointer</label></th>
                <td>
                    <input type="text" 
                           name="sbh_wallet_address" 
                           id="sbh_wallet_address" 
                           value="<?php echo esc_attr($wallet_address); ?>" 
                           class="regular-text"
                           placeholder="$ilp.rafiki.money/username or https://ilp.rafiki.money/username" />
                    <p class="description">
                        Your Interledger wallet address or payment pointer for receiving payments.<br>
                        <strong>Don't have one?</strong> Create a free wallet at 
                        <a href="https://rafiki.money" target="_blank">Rafiki Money</a> or 
                        <a href="https://fynbos.dev" target="_blank">Fynbos</a>
                    </p>
                    
                    <?php if ($wallet_address): ?>
                        <p style="color: #28a745; font-weight: bold;">✓ Wallet connected - You can receive payments!</p>
                    <?php else: ?>
                        <p style="color: #dc3545; font-weight: bold;">⚠ Add your wallet to receive payments when you reach milestones</p>
                    <?php endif; ?>
                </td>
            </tr>
                   <tr>
            <th><label for="sbh_phone_number">Phone Number</label></th>
            <td>
                <input type="text" 
                       name="sbh_phone_number" 
                       id="sbh_phone_number" 
                       value="<?php echo esc_attr($phone); ?>" 
                       class="regular-text"
                       placeholder="256705540340" />
                <p class="description">Your phone number (optional, for transaction notifications)</p>
            </td>
        </tr>
            <?php if ($user_points > 0): ?>
            <tr>
                <th>Current Points Balance</th>
                <td>
                    <strong style="font-size: 24px; color: #2271b1;">
                        <?php echo number_format($user_points); ?> Shabaha Points
                    </strong>
                    
                    <?php
                    // Show available payout info
                    global $wpdb;
                    $active_pool = $wpdb->get_row(
                        "SELECT * FROM {$wpdb->prefix}sbh_funding_pools 
                        WHERE status = 'active' 
                        AND remaining_amount > 0 
                        ORDER BY id DESC LIMIT 1"
                    );
                    
                    if ($active_pool) {
                        $money_value = $user_points * $active_pool->points_to_currency_rate;
                        echo '<p class="description">Worth approximately <strong>$' . number_format($money_value, 2) . ' USD</strong></p>';
                    }
                    ?>
                </td>
            </tr>
            <?php endif; ?>
        </table>
        <?php
    }
    
    /**
     * Save wallet address
     */
    public function save_wallet_field($user_id) {
        if (!current_user_can('edit_user', $user_id)) {
            return false;
        }
        
        $wallet_address = sanitize_text_field($_POST['sbh_wallet_address'] ?? '');
        $phone_number = sanitize_text_field($_POST['sbh_phone_number'] ?? '');

        if(!empty($phone_number)){
            update_user_meta($user_id, 'sbh_phone_number', $phone_number);
        }
        // Validate if not empty
        if (!empty($wallet_address) && !$this->api->validate_wallet_address($wallet_address)) {
            add_action('admin_notices', function() {
                echo '<div class="error"><p>Invalid wallet address format. Use $domain.com/path or https://domain.com/path</p></div>';
            });
            return false;
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'sbh_wallets';
        
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table WHERE user_id = %d",
            $user_id
        ));
        
        if ($existing) {
            $wpdb->update(
                $table,
                ['wallet_address' => $wallet_address],
                ['user_id' => $user_id],
                ['%s'],
                ['%d']
            );
        } else {
            $wpdb->insert($table, [
                'user_id' => $user_id,
                'wallet_address' => $wallet_address
            ], ['%d', '%s']);
        }
        
        return true;
    }
    
    /**
     * Get user's wallet address
     */
    public function get_user_wallet($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'sbh_wallets';
        
        $wallet = $wpdb->get_var($wpdb->prepare(
            "SELECT wallet_address FROM $table WHERE user_id = %d",
            $user_id
        ));
        
        return $wallet ?: '';
    }
    
    /**
     * Check if user has wallet configured
     */
    public function user_has_wallet($user_id) {
        return !empty($this->get_user_wallet($user_id));
    }
    
    /**
     * Get all users without wallets
     */
    public function get_users_without_wallets() {
        global $wpdb;
        
        $users = get_users(['fields' => 'ID']);
        $user_ids = array_map('intval', $users);
        
        $wallets_table = $wpdb->prefix . 'sbh_wallets';
        
        $users_with_wallets = $wpdb->get_col(
            "SELECT user_id FROM $wallets_table WHERE wallet_address != ''"
        );
        
        return array_diff($user_ids, $users_with_wallets);
    }
    
/**
 * Shortcode to display wallet info and conversion options
 * Usage: [shabaha_wallet]
 */
public function wallet_shortcode($atts) {
    if (!is_user_logged_in()) {
        return '<p>Please log in to view your wallet.</p>';
    }
    
    $user_id = get_current_user_id();
    $wallet_address = $this->get_user_wallet($user_id);
    
    // Force fresh point retrieval
    $user_points = 0;
    if (function_exists('gamipress_get_user_points')) {
        $user_points = intval(gamipress_get_user_points($user_id, 'shabaha-point'));
    }
    
    // Debug: Log the points
    error_log("SHB Shortcode Debug - User ID: {$user_id}, Points: {$user_points}");
    
    ob_start();
    ?>
    <div class="sbh-wallet-widget" style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h2 style="margin-top: 0;">💰 Your Shabaha Wallet</h2>
        
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <div style="font-size: 14px; opacity: 0.9;">Current Balance</div>
            <div style="font-size: 36px; font-weight: bold; margin: 10px 0;">
                <?php echo number_format($user_points); ?> Points
            </div>
            
            <?php
            // Calculate money value
            global $wpdb;
            $active_pool = $wpdb->get_row(
                "SELECT * FROM {$wpdb->prefix}sbh_funding_pools 
                WHERE status = 'active' 
                AND remaining_amount > 0 
                ORDER BY id DESC LIMIT 1"
            );
            
            if ($active_pool) {
                $money_value = $user_points * $active_pool->points_to_currency_rate;
                echo '<div style="font-size: 18px; opacity: 0.9;">≈ $' . number_format($money_value, 2) . ' USD</div>';
            }
            ?>
        </div>
        
        <?php if (!$wallet_address): ?>
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-bottom: 20px;">
                <strong>⚠ Wallet Not Connected</strong>
                <p style="margin: 10px 0 0;">
                    Add your Interledger wallet address in your 
                    <a href="<?php echo get_edit_user_link($user_id); ?>">profile settings</a> 
                    to receive payments.
                </p>
            </div>
        <?php else: ?>
            <div style="background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin-bottom: 20px;">
                <strong>✓ Wallet Connected</strong>
                <p style="margin: 10px 0 0;">
                    <code style="background: #fff; padding: 5px 10px; border-radius: 3px; font-size: 12px; word-break: break-all;">
                        <?php echo esc_html($wallet_address); ?>
                    </code>
                </p>
            </div>
        <?php endif; ?>
        
        <?php
        // Show milestones
        $milestones = $wpdb->get_results(
            "SELECT m.*, p.id as pool_id, p.points_to_currency_rate, p.remaining_amount 
            FROM {$wpdb->prefix}sbh_milestones m
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON m.pool_id = p.id
            WHERE p.status = 'active'
            ORDER BY m.points_required ASC"
        );
        
        if ($milestones): ?>
            <h3>🎯 Milestones</h3>
            <?php foreach ($milestones as $milestone): 
                $reached = $user_points >= $milestone->points_required;
                $progress = $user_points > 0 ? min(100, ($user_points / $milestone->points_required) * 100) : 0;
                $money_value = $milestone->points_required * $milestone->points_to_currency_rate;
                
                // Check if already claimed
                $claimed = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}sbh_transactions 
                    WHERE user_id = %d 
                    AND pool_id = %d 
                    AND points_converted >= %d 
                    AND status = 'completed'",
                    $user_id,
                    $milestone->pool_id,
                    $milestone->points_required
                ));
                
                // Debug log
                error_log("SHB Milestone Debug - ID: {$milestone->id}, Required: {$milestone->points_required}, User Points: {$user_points}, Reached: " . ($reached ? 'YES' : 'NO') . ", Claimed: {$claimed}");
            ?>
                <div style="margin-bottom: 20px; padding: 20px; background: <?php echo $reached ? '#d4edda' : '#f8f9fa'; ?>; border-radius: 8px; border-left: 4px solid <?php echo $reached ? '#28a745' : '#dee2e6'; ?>;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 200px;">
                            <strong style="font-size: 16px;"><?php echo esc_html($milestone->description); ?></strong><br>
                            <span style="color: #666; font-size: 14px;">
                                <?php echo number_format($milestone->points_required); ?> points = 
                                $<?php echo number_format($money_value, 2); ?>
                            </span>
                        </div>
                        <div style="margin-top: 10px;">
                            <?php if ($claimed): ?>
                                <span style="background: #28a745; color: white; padding: 8px 15px; border-radius: 20px; font-size: 14px; display: inline-block;">
                                    ✓ Claimed
                                </span>
                            <?php elseif ($reached && $wallet_address): ?>
                                <button class="sbh-claim-button" 
                                        data-milestone-id="<?php echo $milestone->id; ?>"
                                        data-pool-id="<?php echo $milestone->pool_id; ?>"
                                        data-points="<?php echo $milestone->points_required; ?>"
                                        style="background: #28a745; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;">
                                    💸 Claim $<?php echo number_format($money_value, 2); ?>
                                </button>
                            <?php elseif ($reached && !$wallet_address): ?>
                                <span style="color: #dc3545; font-size: 14px; font-weight: bold;">
                                    ⚠ Add wallet to claim
                                </span>
                            <?php else: ?>
                                <span style="color: #666; font-size: 14px;">
                                    <?php echo number_format($progress, 1); ?>% complete
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!$reached): ?>
                        <div style="margin-top: 15px;">
                            <div style="background: #e9ecef; height: 10px; border-radius: 10px; overflow: hidden;">
                                <div style="background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); height: 100%; width: <?php echo $progress; ?>%; transition: width 0.3s;"></div>
                            </div>
                            <small style="color: #666; margin-top: 5px; display: block;">
                                <?php echo number_format($milestone->points_required - $user_points); ?> more points needed
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center;">
                <p>No active funding pools available yet. Check back soon!</p>
            </div>
        <?php endif; ?>
        
        <?php
        // Show recent transactions
        $transactions = $wpdb->get_results($wpdb->prepare(
            "SELECT t.*, p.points_to_currency_rate 
            FROM {$wpdb->prefix}sbh_transactions t
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON t.pool_id = p.id
            WHERE t.user_id = %d
            ORDER BY t.created_at DESC
            LIMIT 5",
            $user_id
        ));
        
        if ($transactions): ?>
            <h3 style="margin-top: 30px;">📊 Recent Transactions</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                        <th style="padding: 12px; text-align: left;">Date</th>
                        <th style="padding: 12px; text-align: left;">Points</th>
                        <th style="padding: 12px; text-align: left;">Amount</th>
                        <th style="padding: 12px; text-align: left;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                        <tr style="border-bottom: 1px solid #dee2e6;">
                            <td style="padding: 12px;"><?php echo date('M j, Y', strtotime($tx->created_at)); ?></td>
                            <td style="padding: 12px;"><?php echo number_format($tx->points_converted); ?></td>
                            <td style="padding: 12px;"><strong>$<?php echo number_format($tx->amount_paid, 2); ?></strong></td>
                            <td style="padding: 12px;">
                                <?php
                                $status_colors = [
                                    'completed' => '#28a745',
                                    'pending' => '#ffc107',
                                    'pending_auth' => '#17a2b8',
                                    'failed' => '#dc3545'
                                ];
                                $color = $status_colors[$tx->status] ?? '#6c757d';
                                ?>
                                <span style="background: <?php echo $color; ?>; color: white; padding: 4px 10px; border-radius: 3px; font-size: 12px; display: inline-block;">
                                    <?php echo ucwords(str_replace('_', ' ', $tx->status)); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('.sbh-claim-button').on('click', function(e) {
            e.preventDefault();
            
            const button = $(this);
            const milestoneId = button.data('milestone-id');
            const poolId = button.data('pool-id');
            const points = button.data('points');
            
            if (!confirm('Claim this milestone and convert ' + points + ' points to money?')) {
                return;
            }
            
            button.prop('disabled', true).text('Processing...');
            
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'sbh_convert_points',
                    nonce: '<?php echo wp_create_nonce('sbh_convert_points'); ?>',
                    pool_id: poolId,
                    points: points
                },
                success: function(response) {
                    if (response.success) {
                        alert('Success! ' + response.data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + response.data.message);
                        button.prop('disabled', false).text('💸 Claim $' + (points * 0.01).toFixed(2));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    alert('An error occurred. Please try again. Check browser console for details.');
                    button.prop('disabled', false).text('💸 Claim $' + (points * 0.01).toFixed(2));
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
    
    /**
     * Shortcode for simple convert button
     * Usage: [shabaha_convert_button pool_id="1" points="500"]
     */
    public function convert_button_shortcode($atts) {
        $atts = shortcode_atts([
            'pool_id' => 0,
            'points' => 0,
            'text' => 'Convert Points'
        ], $atts);
        
        if (!is_user_logged_in()) {
            return '<p>Please log in to convert points.</p>';
        }
        
        $user_id = get_current_user_id();
        
        if (!$this->user_has_wallet($user_id)) {
            return '<p>Please add your Interledger wallet address in your profile to convert points.</p>';
        }
        
        return sprintf(
            '<button class="sbh-convert-button" data-pool-id="%d" data-points="%d" style="background: #667eea; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer; font-weight: bold;">%s</button>',
            intval($atts['pool_id']),
            intval($atts['points']),
            esc_html($atts['text'])
        );
    }
}