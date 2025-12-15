<?php

class WC_Gateway_VietQR extends WC_Payment_Gateway {
         
    
public function __construct() {
            $this->id = 'vietqr';
            $this->icon = '';
            $this->has_fields = false;
            $this->method_title = __('VietQR', 'woo-vietqr');
            $this->method_description = __('Thanh toán bằng QR code qua VietQR', 'woo-vietqr');
            
            $this->supports = array('products');
            
            // Load settings
            $this->init_form_fields();
            $this->init_settings();
            
            // Get settings
            $this->title = $this->get_option('title');
            $this->description = $this->get_option('description');
            $this->enabled = $this->get_option('enabled');
            $this->bank_id = $this->get_option('bank_id');
            $this->account_no = $this->get_option('account_no');
            $this->account_name = $this->get_option('account_name');
            $this->template = $this->get_option('template', 'compact');
            
            // Save settings
            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            
            // Thank you page
            add_action('woocommerce_thankyou_' . $this->id, array($this, 'thankyou_page'));
        }
        
        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array(
                    'title' => __('Bật/Tắt', 'woo-vietqr'),
                    'type' => 'checkbox',
                    'label' => __('Kích hoạt thanh toán VietQR', 'woo-vietqr'),
                    'default' => 'no'
                ),
                'title' => array(
                    'title' => __('Tiêu đề', 'woo-vietqr'),
                    'type' => 'text',
                    'description' => __('Tiêu đề hiển thị khi khách hàng thanh toán', 'woo-vietqr'),
                    'default' => __('Thanh toán qua VietQR', 'woo-vietqr'),
                    'desc_tip' => true,
                ),
                'description' => array(
                    'title' => __('Mô tả', 'woo-vietqr'),
                    'type' => 'textarea',
                    'description' => __('Mô tả phương thức thanh toán', 'woo-vietqr'),
                    'default' => __('Quét mã QR để thanh toán nhanh chóng', 'woo-vietqr'),
                    'desc_tip' => true,
                ),
                'bank_id' => array(
                    'title' => __('Mã ngân hàng', 'woo-vietqr'),
                    'type' => 'text',
                    'description' => __('Mã BIN ngân hàng (VD: 970422 cho MB Bank)', 'woo-vietqr'),
                    'default' => '',
                    'desc_tip' => true,
                ),
                'account_no' => array(
                    'title' => __('Số tài khoản', 'woo-vietqr'),
                    'type' => 'text',
                    'description' => __('Số tài khoản ngân hàng nhận tiền', 'woo-vietqr'),
                    'default' => '',
                    'desc_tip' => true,
                ),
                'account_name' => array(
                    'title' => __('Tên tài khoản', 'woo-vietqr'),
                    'type' => 'text',
                    'description' => __('Tên chủ tài khoản', 'woo-vietqr'),
                    'default' => '',
                    'desc_tip' => true,
                ),
                'template' => array(
                    'title' => __('Template QR', 'woo-vietqr'),
                    'type' => 'select',
                    'description' => __('Chọn template hiển thị mã QR', 'woo-vietqr'),
                    'default' => 'compact',
                    'options' => array(
                        'compact' => 'Compact',
                        'compact2' => 'Compact 2',
                        'qr_only' => 'QR Only',
                        'print' => 'Print',
                    ),
                    'desc_tip' => true,
                ),
            );
        }
        
        public function process_payment($order_id) {
            $order = wc_get_order($order_id);
            
            // Mark as on-hold (đang chờ thanh toán)
            $order->update_status('on-hold', __('Đang chờ thanh toán qua VietQR', 'woo-vietqr'));
            
            // Giảm stock
            wc_reduce_stock_levels($order_id);
            
            // Xóa cart
            WC()->cart->empty_cart();
            
            // Chuyển đến trang thank you
            return array(
                'result' => 'success',
                'redirect' => $this->get_return_url($order)
            );
        }
        
        public function thankyou_page($order_id) {
            if (!$order_id) return;
            
            $order = wc_get_order($order_id);
            $amount = $order->get_total();
            // $order_key = $order->get_order_key();
            
            // Tạo nội dung chuyển khoản
            $content = sprintf('DH %s', $order->get_order_number());
            
            // URL VietQR API
            $qr_url = sprintf(
                'https://img.vietqr.io/image/%s-%s-%s.png?amount=%s&addInfo=%s&accountName=%s',
                $this->bank_id,
                $this->account_no,
                $this->template,
                $amount,
                urlencode($content),
                urlencode($this->account_name)
            );
            
            ?>
            <div class="vietqr-payment-info" style="text-align: center; padding: 20px; border: 2px solid #0073aa; border-radius: 8px; margin: 20px 0; background: #f7f7f7;">
                <h2 style="color: #0073aa; margin-bottom: 20px;">
                    <?php _e('Thông tin thanh toán', 'woo-vietqr'); ?>
                </h2>
                
                <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <img src="<?php echo esc_url($qr_url); ?>" alt="VietQR" style="max-width: 400px; width: 100%; height: auto; margin: 0 auto; display: block;">
                </div>
                
                <div style="text-align: left; max-width: 500px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px;">
                    <p style="margin: 10px 0;"><strong><?php _e('Ngân hàng:', 'woo-vietqr'); ?></strong> <?php echo esc_html($this->get_bank_name($this->bank_id)); ?></p>
                    <p style="margin: 10px 0;"><strong><?php _e('Số tài khoản:', 'woo-vietqr'); ?></strong> <?php echo esc_html($this->account_no); ?></p>
                    <p style="margin: 10px 0;"><strong><?php _e('Chủ tài khoản:', 'woo-vietqr'); ?></strong> <?php echo esc_html($this->account_name); ?></p>
                    <p style="margin: 10px 0;"><strong><?php _e('Số tiền:', 'woo-vietqr'); ?></strong> <span style="color: #e74c3c; font-size: 1.2em;"><?php echo wc_price($amount); ?></span></p>
                    <p style="margin: 10px 0;"><strong><?php _e('Nội dung:', 'woo-vietqr'); ?></strong> <code style="background: #f0f0f0; padding: 5px 10px; border-radius: 3px;"><?php echo esc_html($content); ?></code></p>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <p style="margin: 0; color: #856404;">
                        <strong><?php _e('Lưu ý:', 'woo-vietqr'); ?></strong>
                        <?php _e('Vui lòng chuyển khoản ĐÚNG nội dung để đơn hàng được xử lý tự động.', 'woo-vietqr'); ?>
                    </p>
                </div>
            </div>
            <?php
        }
        
        private function get_bank_name($bank_id) {
            $banks = array(
                '970422' => 'MB Bank',
                '970415' => 'Vietinbank',
                '970436' => 'Vietcombank',
                '970418' => 'BIDV',
                '970405' => 'Agribank',
                '970416' => 'ACB',
                '970432' => 'VPBank',
                '970423' => 'TPBank',
                '970403' => 'Sacombank',
                '970437' => 'HDBank',
                '970454' => 'VietCapital Bank',
                '970429' => 'SCB',
                '970407' => 'Techcombank',
                '970441' => 'VIB',
                '970448' => 'OCB',
                '970414' => 'Oceanbank',
                '970419' => 'NCB',
                '970426' => 'MSB',
                '970433' => 'VietBank',
            );
            
            return isset($banks[$bank_id]) ? $banks[$bank_id] : $bank_id;
        }
}