<?php
if (!defined('ABSPATH')) exit;

class SHB_Open_Payments_API {
    
    private $base_url;
    
    public function __construct() {
        $this->base_url = 'https://076d0638a607.ngrok-free.app/kanzu';
    }
    
    /**
     * Fund a wallet (called by funder when creating pool)
     * Returns grant information that needs to be stored
     */
    public function fund_wallet($data) {
        $endpoint = $this->base_url . '/fund-wallet';
        
        error_log('SHB: Calling fund-wallet with data: ' . print_r($data, true));
        
        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($data),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            error_log('SHB: Fund wallet failed - ' . $response->get_error_message());
            return [
                'success' => false,
                'message' => $response->get_error_message()
            ];
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);
        
        error_log('SHB: Fund wallet response (Status: ' . $status_code . '): ' . print_r($result, true));
        
        if ($status_code !== 200 || !isset($result['status']) || $result['status'] !== 'success') {
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Fund wallet request failed'
            ];
        }
        
        return [
            'success' => true,
            'data' => $result
        ];
    }
    
    /**
     * Process disbursement (student redeeming points)
     */
    public function process_disbursement($data) {
        $endpoint = $this->base_url . '/disbursement';
        
        error_log('SHB: Calling disbursement with data: ' . print_r($data, true));
        
        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($data),
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            error_log('SHB: Disbursement failed - ' . $response->get_error_message());
            return [
                'success' => false,
                'message' => $response->get_error_message()
            ];
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);
        
        error_log('SHB: Disbursement response (Status: ' . $status_code . '): ' . print_r($result, true));
        
        if ($status_code !== 200 || !isset($result['status']) || $result['status'] !== 'success') {
            return [
                'success' => false,
                'message' => $result['message'] ?? 'Disbursement request failed'
            ];
        }
        
        return [
            'success' => true,
            'data' => $result
        ];
    }
    
    /**
     * Validate wallet address format
     */
    public function validate_wallet_address($address) {
        $pattern = '/^(https:\/\/|\$)[a-zA-Z0-9.-]+/';
        return preg_match($pattern, $address) === 1;
    }
}