<div class="wrap">
    <h1>Shabaha Settings</h1>
    
    <div style="background: #fff; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <form method="post">
            <?php wp_nonce_field('sbh_save_settings'); ?>
            
            <h2>Interledger Configuration</h2>
            <p class="description">Configure your Interledger Open Payments API settings</p>
            
            <table class="form-table">
                <tr>
                    <th><label for="wallet_address_url">Default Wallet Address URL</label></th>
                    <td>
                        <input type="text" name="wallet_address_url" id="wallet_address_url" 
                               value="<?php echo esc_attr($wallet_address_url); ?>" 
                               class="regular-text"
                               placeholder="https://ilp.rafiki.money/account">
                        <p class="description">Base URL for Interledger wallet addresses</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="auth_server">Authorization Server</label></th>
                    <td>
                        <input type="text" name="auth_server" id="auth_server" 
                               value="<?php echo esc_attr($auth_server); ?>" 
                               class="regular-text"
                               placeholder="https://auth.rafiki.money">
                        <p class="description">Interledger authorization server URL</p>
                    </td>
                </tr>
            </table>
            
            <h2>Point System</h2>
            <table class="form-table">
                <tr>
                    <th>Default Point Type</th>
                    <td>
                        <strong>Shabaha Points</strong>
                        <p class="description">Managed by GamiPress. Go to <a href="<?php echo admin_url('edit.php?post_type=points-type'); ?>">GamiPress > Points Types</a> to configure.</p>
                    </td>
                </tr>
            </table>
            
            <h2>Notification Settings</h2>
            <table class="form-table">
                <tr>
                    <th><label for="enable_email_notifications">Email Notifications</label></th>
                    <td>
                        <label>
                            <input type="checkbox" name="enable_email_notifications" id="enable_email_notifications" 
                                   <?php checked(get_option('sbh_enable_email_notifications', true)); ?>>
                            Send email when students reach milestones
                        </label>
                    </td>
                </tr>
            </table>
            
            <h2>Test Mode</h2>
            <table class="form-table">
                <tr>
                    <th><label for="test_mode">Enable Test Mode</label></th>
                    <td>
                        <label>
                            <input type="checkbox" name="test_mode" id="test_mode" 
                                   <?php checked(get_option('sbh_test_mode', false)); ?>>
                            Use test Interledger endpoints (for development)
                        </label>
                        <p class="description">When enabled, no real payments will be processed</p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="sbh_save_settings" class="button button-primary" value="Save Settings">
            </p>
        </form>
    </div>
    
    <div style="background: #fff; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h2>System Information</h2>
        <table class="widefat">
            <tr>
                <td><strong>Plugin Version:</strong></td>
                <td><?php echo SHB_VERSION; ?></td>
            </tr>
            <tr>
                <td><strong>WordPress Version:</strong></td>
                <td><?php echo get_bloginfo('version'); ?></td>
            </tr>
            <tr>
                <td><strong>PHP Version:</strong></td>
                <td><?php echo PHP_VERSION; ?></td>
            </tr>
            <tr>
                <td><strong>LearnDash Active:</strong></td>
                <td><?php echo class_exists('LearnDash_Settings_Section') ? '✓ Yes' : '✗ No'; ?></td>
            </tr>
            <tr>
                <td><strong>GamiPress Active:</strong></td>
                <td><?php echo class_exists('GamiPress') ? '✓ Yes' : '✗ No'; ?></td>
            </tr>
            <tr>
                <td><strong>Database Tables:</strong></td>
                <td>
                    <?php
                    global $wpdb;
                    $tables = [
                        'sbh_wallets',
                        'sbh_funders',
                        'sbh_funding_pools',
                        'sbh_milestones',
                        'sbh_transactions'
                    ];
                    $missing = [];
                    foreach ($tables as $table) {
                        if ($wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}{$table}'") != $wpdb->prefix . $table) {
                            $missing[] = $table;
                        }
                    }
                    if (empty($missing)) {
                        echo '✓ All tables exist';
                    } else {
                        echo '✗ Missing: ' . implode(', ', $missing);
                    }
                    ?>
                </td>
            </tr>
        </table>
    </div>
    
    <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h2 style="margin-top: 0;">🚀 Quick Start Guide</h2>
        <ol>
            <li><strong>Configure Interledger:</strong> Add your wallet address URL and auth server above</li>
            <li><strong>Add Funders:</strong> Go to <a href="<?php echo admin_url('admin.php?page=shabaha-funders'); ?>">Shabaha > Funders</a></li>
            <li><strong>Create Funding Pool:</strong> Go to <a href="<?php echo admin_url('admin.php?page=shabaha-pools'); ?>">Shabaha > Funding Pools</a></li>
            <li><strong>Students Learn:</strong> They automatically earn points through GamiPress</li>
            <li><strong>Auto Payouts:</strong> Students get paid via Interledger when hitting milestones!</li>
        </ol>
    </div>
</div>