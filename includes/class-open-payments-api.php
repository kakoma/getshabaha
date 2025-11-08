<?php
if (!defined('ABSPATH')) exit;

class SHB_Open_Payments_API {
    
    private $wallet_address_url;
    private $auth_server;
    private $access_token;
    
    public function __construct() {
        // Get settings from WordPress options
        $this->wallet_address_url = get_option('sbh_wallet_address_url', '');
        $this->auth_server = get_option('sbh_auth_server', '');
    }
    
    /**
     * Get wallet address information
     */
    public function get_wallet_address($wallet_url) {
        $response = wp_remote_get($wallet_url, [
            'headers' => [
                'Accept' => 'application/json'
            ],
            'timeout' => 15
        ]);
        
        if (is_wp_error($response)) {
            error_log('SHB: Wallet address fetch failed - ' . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }
    
    /**
     * Get access token for outgoing payment
     */
    public function get_access_token($wallet_address, $scopes = ['outgoing-payment']) {
        $auth_server = $this->get_auth_server($wallet_address);
        
        if (!$auth_server) {
            error_log('SHB: Could not determine auth server for wallet: ' . $wallet_address);
            return false;
        }
        
        $body = [
            'access_token' => [
                'access' => array_map(function($scope) use ($wallet_address) {
                    return [
                        'type' => $scope,
                        'actions' => ['create', 'read'],
                        'identifier' => $wallet_address
                    ];
                }, $scopes)
            ],
            'client' => get_site_url(),
            'interact' => [
                'start' => ['redirect'],
                'finish' => [
                    'method' => 'redirect',
                    'uri' => admin_url('admin.php?page=shabaha-settings&auth=complete'),
                    'nonce' => wp_create_nonce('sbh_auth_complete')
                ]
            ]
        ];
        
        $response = wp_remote_post($auth_server, [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($body),
            'timeout' => 15
        ]);
        
        if (is_wp_error($response)) {
            error_log('SHB: Access token request failed - ' . $response->get_error_message());
            return false;
        }
        
        return json_decode(wp_remote_retrieve_body($response), true);
    }
    
    /**
     * Create an outgoing payment
     */
    public function create_outgoing_payment($wallet_address, $access_token, $amount, $receiver_wallet, $description = '') {
        $wallet_info = $this->get_wallet_address($wallet_address);
        
        if (!$wallet_info || !isset($wallet_info['resourceServer'])) {
            error_log('SHB: Invalid wallet info for: ' . $wallet_address);
            return false;
        }
        
        $payment_url = rtrim($wallet_info['resourceServer'], '/') . '/outgoing-payments';
        
        $body = [
            'walletAddress' => $wallet_address,
            'incomingPayment' => $receiver_wallet,
            'debitAmount' => [
                'value' => strval(round($amount * 100)), // Convert to cents
                'assetCode' => 'USD',
                'assetScale' => 2
            ],
            'metadata' => [
                'description' => $description
            ]
        ];
        
        $response = wp_remote_post($payment_url, [
            'headers' => [
                'Authorization' => 'GNAP ' . $access_token,
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($body),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            error_log('SHB: Outgoing payment failed - ' . $response->get_error_message());
            return false;
        }
        
        $result = json_decode(wp_remote_retrieve_body($response), true);
        
        // Check for API errors
        if (isset($result['error'])) {
            error_log('SHB: Payment API error - ' . print_r($result, true));
            return false;
        }
        
        error_log('SHB: Payment created - ' . print_r($result, true));
        
        return $result;
    }
    
    /**
     * Create an incoming payment pointer for receiving funds
     */
    public function create_incoming_payment($wallet_address, $access_token, $amount, $description = '') {
        $wallet_info = $this->get_wallet_address($wallet_address);
        
        if (!$wallet_info || !isset($wallet_info['resourceServer'])) {
            error_log('SHB: Invalid wallet info for: ' . $wallet_address);
            return false;
        }
        
        $payment_url = rtrim($wallet_info['resourceServer'], '/') . '/incoming-payments';
        
        $body = [
            'walletAddress' => $wallet_address,
            'incomingAmount' => [
                'value' => strval(round($amount * 100)),
                'assetCode' => 'USD',
                'assetScale' => 2
            ],
            'metadata' => [
                'description' => $description
            ]
        ];
        
        $response = wp_remote_post($payment_url, [
            'headers' => [
                'Authorization' => 'GNAP ' . $access_token,
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($body),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            error_log('SHB: Incoming payment creation failed - ' . $response->get_error_message());
            return false;
        }
        
        $result = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($result['error'])) {
            error_log('SHB: Incoming payment API error - ' . print_r($result, true));
            return false;
        }
        
        return $result;
    }
    
    /**
     * Get authorization server from wallet address
     */
    private function get_auth_server($wallet_address) {
        $wallet_info = $this->get_wallet_address($wallet_address);
        return $wallet_info['authServer'] ?? '';
    }
    
    /**
     * Validate wallet address format
     */
    public function validate_wallet_address($address) {
        // Payment pointer format: $domain.com/path or https://domain.com/path
        $pattern = '/^(https:\/\/|\$)[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(\/[a-zA-Z0-9._~:\/?#\[\]@!$&\'()*+,;=-]*)?$/';
        return preg_match($pattern, $address) === 1;
    }
    
    /**
     * Quote an outgoing payment (get exchange rate and fees)
     */
    public function quote_payment($wallet_address, $access_token, $receiver_wallet, $amount) {
        $wallet_info = $this->get_wallet_address($wallet_address);
        
        if (!$wallet_info || !isset($wallet_info['resourceServer'])) {
            return false;
        }
        
        $quote_url = rtrim($wallet_info['resourceServer'], '/') . '/quotes';
        
        $body = [
            'walletAddress' => $wallet_address,
            'receiver' => $receiver_wallet,
            'debitAmount' => [
                'value' => strval(round($amount * 100)),
                'assetCode' => 'USD',
                'assetScale' => 2
            ]
        ];
        
        $response = wp_remote_post($quote_url, [
            'headers' => [
                'Authorization' => 'GNAP ' . $access_token,
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($body),
            'timeout' => 15
        ]);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        return json_decode(wp_remote_retrieve_body($response), true);
    }
} 