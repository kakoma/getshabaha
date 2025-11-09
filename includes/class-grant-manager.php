<?php
if (!defined('ABSPATH')) exit;

class SHB_Grant_Manager {
    
    private $api;
    
    public function __construct() {
        $this->api = new SHB_Open_Payments_API();
        
        // Handle OAuth callback
        add_action('admin_init', [$this, 'handle_grant_callback']);
    }
    
    /**
     * Initiate grant request for a funding pool
     * This redirects the funder to authorize the payment
     */
    public function request_grant($funder_wallet, $pool_id, $total_amount) {
        // Create grant request
        $grant_request = [
            'access_token' => [
                'access' => [
                    [
                        'type' => 'outgoing-payment',
                        'actions' => ['create', 'read', 'list'],
                        'identifier' => $funder_wallet,
                        'limits' => [
                            'debitAmount' => [
                                'value' => strval(round($total_amount * 100)),
                                'assetCode' => 'EUR',
                                'assetScale' => 2
                            ]
                        ]
                    ]
                ]
            ],
            'client' => get_site_url(),
            'interact' => [
                'start' => ['redirect'],
                'finish' => [
                    'method' => 'redirect',
                    'uri' => admin_url('admin.php?page=shabaha-pools&grant_callback=1&pool_id=' . $pool_id),
                    'nonce' => wp_create_nonce('sbh_grant_callback_' . $pool_id)
                ]
            ]
        ];
        
        // Get auth server from wallet
        $wallet_info = $this->api->get_wallet_address($funder_wallet);
        
        if (!$wallet_info || !isset($wallet_info['authServer'])) {
            return [
                'success' => false,
                'message' => 'Could not determine authorization server for wallet'
            ];
        }
        
        $auth_server = $wallet_info['authServer'];
        
        // Send grant request
        $response = wp_remote_post($auth_server, [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($grant_request),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            return [
                'success' => false,
                'message' => 'Grant request failed: ' . $response->get_error_message()
            ];
        }
        
        $result = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!isset($result['interact']['redirect'])) {
            error_log('SHB Grant Error: ' . print_r($result, true));
            return [
                'success' => false,
                'message' => 'Invalid grant response from authorization server'
            ];
        }
        
        // Store the continue info
        update_option('sbh_grant_continue_' . $pool_id, [
            'continue_uri' => $result['continue']['uri'],
            'continue_token' => $result['continue']['access_token']['value'],
            'interact_ref' => $result['interact']['finish']
        ], false);
        
        return [
            'success' => true,
            'redirect_url' => $result['interact']['redirect']
        ];
    }
    
    /**
     * Handle the OAuth callback after funder authorizes
     */
    public function handle_grant_callback() {
        if (!isset($_GET['grant_callback']) || !isset($_GET['pool_id'])) {
            return;
        }
        
        $pool_id = intval($_GET['pool_id']);
        
        // Verify nonce
        if (!isset($_GET['interact_ref']) || !wp_verify_nonce($_GET['nonce'] ?? '', 'sbh_grant_callback_' . $pool_id)) {
            wp_die('Invalid grant callback');
        }
        
        // Get continue info
        $continue_info = get_option('sbh_grant_continue_' . $pool_id);
        
        if (!$continue_info) {
            wp_die('Grant session expired');
        }
        
        // Continue the grant to get the access token
        $response = wp_remote_post($continue_info['continue_uri'], [
            'headers' => [
                'Authorization' => 'GNAP ' . $continue_info['continue_token'],
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode([
                'interact_ref' => $_GET['interact_ref']
            ]),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            wp_die('Failed to complete grant: ' . $response->get_error_message());
        }
        
        $result = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!isset($result['access_token'])) {
            error_log('SHB Grant Complete Error: ' . print_r($result, true));
            wp_die('Failed to retrieve access token');
        }
        
        // Store the access token with the pool
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'sbh_funding_pools',
            [
                'access_token' => $result['access_token']['value'],
                'grant_id' => $result['access_token']['manage'] ?? null,
                'grant_expires_at' => isset($result['access_token']['expires_in']) 
                    ? date('Y-m-d H:i:s', time() + $result['access_token']['expires_in'])
                    : null
            ],
            ['id' => $pool_id],
            ['%s', '%s', '%s'],
            ['%d']
        );
        
        // Clean up temporary data
        delete_option('sbh_grant_continue_' . $pool_id);
        
        // Redirect back to pools page with success message
        wp_redirect(admin_url('admin.php?page=shabaha-pools&grant_success=1&pool_id=' . $pool_id));
        exit;
    }
    
    /**
     * Check if pool has valid grant
     */
    public function pool_has_valid_grant($pool_id) {
        global $wpdb;
        
        $pool = $wpdb->get_row($wpdb->prepare(
            "SELECT access_token, grant_expires_at FROM {$wpdb->prefix}sbh_funding_pools WHERE id = %d",
            $pool_id
        ));
        
        if (!$pool || !$pool->access_token) {
            return false;
        }
        
        // Check if expired
        if ($pool->grant_expires_at && strtotime($pool->grant_expires_at) < time()) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get access token for a pool
     */
    public function get_pool_access_token($pool_id) {
        global $wpdb;
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT access_token FROM {$wpdb->prefix}sbh_funding_pools WHERE id = %d",
            $pool_id
        ));
    }
}