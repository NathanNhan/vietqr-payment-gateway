<?php
/**
 * Plugin Name: WooCommerce VietQR Payment Gateway
 * Plugin URI: https://example.com
 * Description: Cổng thanh toán VietQR cho WooCommerce
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: woo-vietqr
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 */

if (!defined('ABSPATH')) {
    exit;
}

// Kiểm tra WooCommerce đã được kích hoạt chưa
add_action('plugins_loaded', 'wc_vietqr_init', 11);

function wc_vietqr_init() {
    if (!class_exists('WC_Payment_Gateway')) {
        add_action('admin_notices', 'wc_vietqr_missing_wc_notice');
        return;
    }

    // Include gateway class
    add_filter('woocommerce_payment_gateways', 'wc_add_vietqr_gateway');
    
    require_once plugin_dir_path( __FILE__ ) . "/inc/init-vietqr-payment.php";
    
    function wc_add_vietqr_gateway($gateways) {
        $gateways[] = 'WC_Gateway_VietQR';
        return $gateways;
    }
}

function wc_vietqr_missing_wc_notice() {
    echo '<div class="error"><p><strong>' . sprintf(esc_html__('VietQR Payment Gateway yêu cầu WooCommerce phải được cài đặt và kích hoạt.', 'woo-vietqr')) . '</strong></p></div>';
}

// Add settings link
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'wc_vietqr_plugin_links');

function wc_vietqr_plugin_links($links) {
    $settings_link = '<a href="' . admin_url('admin.php?page=wc-settings&tab=checkout&section=vietqr') . '">' . __('Cài đặt', 'woo-vietqr') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
?>