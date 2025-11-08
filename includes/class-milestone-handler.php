<?php
if (!defined('ABSPATH')) exit;

class SHB_Milestone_Handler {
    
    public function __construct() {
        // Hook into GamiPress point updates
        add_action('gamipress_update_user_points', [$this, 'check_milestones'], 10, 8);
        
        // Hook into GamiPress achievement unlock
        add_action('gamipress_unlock_achievement', [$this, 'handle_achievement_unlock'], 10, 4);
        
        // Add milestone info to user profile
        add_action('show_user_profile', [$this, 'display_milestone_progress']);
        add_action('edit_user_profile', [$this, 'display_milestone_progress']);
    }
    
    /**
     * Check if user has reached any milestones
     */
    public function check_milestones($user_id, $new_points, $total_points, $admin_id, $achievement_id, $points_type, $reason, $log_type) {
        // Only check for shabaha-points
        if ($points_type !== 'shabaha-points') {
            return;
        }
        
        global $wpdb;
        
        // Get all active milestones
        $milestones = $wpdb->get_results(
            "SELECT m.*, p.id as pool_id, p.status as pool_status 
            FROM {$wpdb->prefix}sbh_milestones m
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON m.pool_id = p.id
            WHERE p.status = 'active' AND p.remaining_amount > 0
            ORDER BY m.points_required ASC"
        );
        
        foreach ($milestones as $milestone) {
            // Check if user has reached this milestone
            if ($total_points >= $milestone->points_required) {
                // Check if user has already been paid for this milestone
                $already_paid = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}sbh_transactions 
                    WHERE user_id = %d 
                    AND pool_id = %d 
                    AND points_converted >= %d 
                    AND status = 'completed'",
                    $user_id,
                    $milestone->pool_id,
                    $milestone->points_required
                ));
                
                if (!$already_paid) {
                    // Trigger milestone reached action
                    do_action('sbh_milestone_reached', $user_id, $milestone->id, $milestone->pool_id);
                    
                    // Send notification
                    $this->send_milestone_notification($user_id, $milestone);
                    
                    // Log milestone achievement
                    error_log("SHB: User {$user_id} reached milestone {$milestone->id} ({$milestone->points_required} points)");
                }
            }
        }
    }
    
    /**
     * Handle GamiPress achievement unlock
     */
    public function handle_achievement_unlock($user_id, $achievement_id, $trigger, $site_id) {
        // Get achievement details
        $achievement = get_post($achievement_id);
        
        // Check if it's a Payment Milestone achievement
        if (get_post_type($achievement_id) !== 'payment-milestone') {
            return;
        }
        
        // Get user's current points
        $user_points = gamipress_get_user_points($user_id, 'shabaha-points');
        
        // Find matching milestone in database
        global $wpdb;
        $milestone = $wpdb->get_row($wpdb->prepare(
            "SELECT m.*, p.id as pool_id 
            FROM {$wpdb->prefix}sbh_milestones m
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON m.pool_id = p.id
            WHERE m.points_required <= %d 
            AND p.status = 'active'
            ORDER BY m.points_required DESC
            LIMIT 1",
            $user_points
        ));
        
        if ($milestone) {
            do_action('sbh_milestone_reached', $user_id, $milestone->id, $milestone->pool_id);
        }
    }
    
    /**
     * Send notification when milestone reached
     */
    private function send_milestone_notification($user_id, $milestone) {
        $user = get_userdata($user_id);
        
        if (!$user) {
            return;
        }
        
        // Create admin notice
        $notice = sprintf(
            'Congratulations! You reached a milestone: %s. You can now convert your points to money!',
            $milestone->description
        );
        
        // Store as user meta for display
        add_user_meta($user_id, 'sbh_pending_milestone_' . $milestone->id, [
            'milestone_id' => $milestone->id,
            'points_required' => $milestone->points_required,
            'description' => $milestone->description,
            'timestamp' => current_time('timestamp')
        ]);
        
        // Optional: Send email notification
        $this->send_milestone_email($user, $milestone);
    }
    
    /**
     * Send email notification
     */
    private function send_milestone_email($user, $milestone) {
        $subject = 'Shabaha Milestone Reached! 🎉';
        
        $message = sprintf(
            "Hi %s,\n\n" .
            "Congratulations! You've reached a new milestone:\n\n" .
            "%s\n\n" .
            "You've earned %d Shabaha Points and can now convert them to money!\n\n" .
            "Log in to your account to claim your reward: %s\n\n" .
            "Keep learning!\n" .
            "The Shabaha Team",
            $user->display_name,
            $milestone->description,
            $milestone->points_required,
            wp_login_url()
        );
        
        wp_mail($user->user_email, $subject, $message);
    }
    
    /**
     * Display milestone progress in user profile
     */
    public function display_milestone_progress($user) {
        $user_points = gamipress_get_user_points($user->ID, 'shabaha-points');
        
        global $wpdb;
        $milestones = $wpdb->get_results(
            "SELECT m.*, p.points_to_currency_rate, p.remaining_amount 
            FROM {$wpdb->prefix}sbh_milestones m
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON m.pool_id = p.id
            WHERE p.status = 'active'
            ORDER BY m.points_required ASC"
        );
        
        if (!$milestones) {
            return;
        }
        
        ?>
        <h3>Shabaha Milestones</h3>
        <table class="form-table">
            <tr>
                <th>Current Points</th>
                <td><strong><?php echo number_format($user_points); ?> Shabaha Points</strong></td>
            </tr>
            <tr>
                <th>Milestones Progress</th>
                <td>
                    <?php foreach ($milestones as $milestone): 
                        $reached = $user_points >= $milestone->points_required;
                        $money_value = $milestone->points_required * $milestone->points_to_currency_rate;
                        $progress = min(100, ($user_points / $milestone->points_required) * 100);
                    ?>
                        <div style="margin-bottom: 15px; padding: 10px; background: <?php echo $reached ? '#d4edda' : '#f8f9fa'; ?>; border-radius: 5px;">
                            <strong><?php echo esc_html($milestone->description); ?></strong><br>
                            <span style="color: #666;">
                                <?php echo number_format($milestone->points_required); ?> points = $<?php echo number_format($money_value, 2); ?>
                            </span>
                            <?php if ($reached): ?>
                                <span style="color: #28a745; font-weight: bold;"> ✓ REACHED!</span>
                            <?php else: ?>
                                <div style="margin-top: 5px;">
                                    <div style="background: #e9ecef; height: 20px; border-radius: 10px; overflow: hidden;">
                                        <div style="background: #007bff; height: 100%; width: <?php echo $progress; ?>%;"></div>
                                    </div>
                                    <small><?php echo number_format($progress, 1); ?>% complete</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Get next milestone for user
     */
    public function get_next_milestone($user_id) {
        $user_points = gamipress_get_user_points($user_id, 'shabaha-points');
        
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT m.*, p.points_to_currency_rate 
            FROM {$wpdb->prefix}sbh_milestones m
            LEFT JOIN {$wpdb->prefix}sbh_funding_pools p ON m.pool_id = p.id
            WHERE m.points_required > %d 
            AND p.status = 'active'
            ORDER BY m.points_required ASC
            LIMIT 1",
            $user_points
        ));
    }
}