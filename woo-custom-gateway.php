<?php
/**
 * Plugin Name: WooCommerce Custom Payment Gateway
 * Plugin URI: https://github.com/MarcusDunne/woo-custom-payment-gateway
 * Description: A demonstration of a custom WooCommerce payment gateway implementation
 * Version: 1.0.0
 * Author: Marcus Dunne
 * Author URI: https://github.com/MarcusDunne
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: woo-custom-gateway
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Check if WooCommerce is active
 */
if (in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {

    add_action('plugins_loaded', 'init_custom_gateway_class');

    function init_custom_gateway_class()
    {
        /**
         * Custom Payment Gateway Class
         */
        class WC_Custom_Gateway extends WC_Payment_Gateway
        {
            /**
             * Constructor for the gateway.
             */
            public function __construct()
            {
                $this->id                 = 'custom_gateway';
                $this->icon               = apply_filters('woocommerce_custom_gateway_icon', '');
                $this->has_fields         = true;
                $this->method_title       = __('Custom Payment Gateway', 'woo-custom-gateway');
                $this->method_description = __('Demo custom payment gateway for portfolio purposes', 'woo-custom-gateway');

                // Load the settings
                $this->init_form_fields();
                $this->init_settings();

                // Define user set variables
                $this->title        = $this->get_option('title');
                $this->description  = $this->get_option('description');
                $this->instructions = $this->get_option('instructions');
                $this->testmode     = 'yes' === $this->get_option('testmode');

                // Actions
                add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
                add_action('woocommerce_thankyou_' . $this->id, array($this, 'thankyou_page'));
                
                // Customer Emails
                add_action('woocommerce_email_before_order_table', array($this, 'email_instructions'), 10, 3);
            }

            /**
             * Initialize Gateway Settings Form Fields
             */
            public function init_form_fields()
            {
                $this->form_fields = array(
                    'enabled' => array(
                        'title'   => __('Enable/Disable', 'woo-custom-gateway'),
                        'type'    => 'checkbox',
                        'label'   => __('Enable Custom Payment Gateway', 'woo-custom-gateway'),
                        'default' => 'yes'
                    ),
                    'title' => array(
                        'title'       => __('Title', 'woo-custom-gateway'),
                        'type'        => 'text',
                        'description' => __('This controls the title which the user sees during checkout.', 'woo-custom-gateway'),
                        'default'     => __('Custom Payment', 'woo-custom-gateway'),
                        'desc_tip'    => true,
                    ),
                    'description' => array(
                        'title'       => __('Description', 'woo-custom-gateway'),
                        'type'        => 'textarea',
                        'description' => __('Payment method description that the customer will see on your checkout.', 'woo-custom-gateway'),
                        'default'     => __('Pay securely using our custom payment method.', 'woo-custom-gateway'),
                        'desc_tip'    => true,
                    ),
                    'instructions' => array(
                        'title'       => __('Instructions', 'woo-custom-gateway'),
                        'type'        => 'textarea',
                        'description' => __('Instructions that will be added to the thank you page and emails.', 'woo-custom-gateway'),
                        'default'     => '',
                        'desc_tip'    => true,
                    ),
                    'testmode' => array(
                        'title'       => __('Test mode', 'woo-custom-gateway'),
                        'label'       => __('Enable Test Mode', 'woo-custom-gateway'),
                        'type'        => 'checkbox',
                        'description' => __('Place the payment gateway in test mode.', 'woo-custom-gateway'),
                        'default'     => 'yes',
                        'desc_tip'    => true,
                    ),
                    'api_key' => array(
                        'title'       => __('API Key', 'woo-custom-gateway'),
                        'type'        => 'password',
                        'description' => __('Enter your API key (demo purposes only).', 'woo-custom-gateway'),
                        'default'     => '',
                        'desc_tip'    => true,
                    ),
                );
            }

            /**
             * Output for the order received page.
             */
            public function thankyou_page()
            {
                if ($this->instructions) {
                    echo wpautop(wptexturize($this->instructions));
                }
            }

            /**
             * Add content to the WC emails.
             */
            public function email_instructions($order, $sent_to_admin, $plain_text = false)
            {
                if ($this->instructions && !$sent_to_admin && $this->id === $order->get_payment_method() && $order->has_status('on-hold')) {
                    echo wpautop(wptexturize($this->instructions)) . PHP_EOL;
                }
            }

            /**
             * Process the payment and return the result
             */
            public function process_payment($order_id)
            {
                $order = wc_get_order($order_id);

                // Simulate payment processing
                if ($this->testmode) {
                    // In test mode, automatically approve
                    $order->payment_complete();
                    $order->add_order_note(__('Test payment processed successfully.', 'woo-custom-gateway'));
                } else {
                    // In live mode, you would integrate with actual payment API here
                    $payment_result = $this->process_payment_api($order);
                    
                    if ($payment_result['success']) {
                        $order->payment_complete($payment_result['transaction_id']);
                        $order->add_order_note(
                            sprintf(__('Payment processed successfully. Transaction ID: %s', 'woo-custom-gateway'), 
                            $payment_result['transaction_id'])
                        );
                    } else {
                        wc_add_notice(__('Payment error: ', 'woo-custom-gateway') . $payment_result['error'], 'error');
                        return array('result' => 'fail');
                    }
                }

                // Remove cart
                WC()->cart->empty_cart();

                // Return thankyou redirect
                return array(
                    'result'   => 'success',
                    'redirect' => $this->get_return_url($order)
                );
            }

            /**
             * Simulate payment API call (placeholder for actual integration)
             */
            private function process_payment_api($order)
            {
                // This is where you would integrate with your actual payment processor
                // For demo purposes, we'll simulate a successful payment
                
                return array(
                    'success'        => true,
                    'transaction_id' => 'demo_' . uniqid(),
                    'error'          => ''
                );
            }

            /**
             * Payment form on checkout page
             */
            public function payment_fields()
            {
                if ($this->description) {
                    echo wpautop(wp_kses_post($this->description));
                }

                if ($this->testmode) {
                    echo '<p class="form-row form-row-wide">';
                    echo '<em>' . __('TEST MODE ENABLED - No actual charges will be made.', 'woo-custom-gateway') . '</em>';
                    echo '</p>';
                }

                // You can add custom form fields here
                ?>
                <fieldset id="wc-<?php echo esc_attr($this->id); ?>-form" class="wc-payment-form">
                    <p class="form-row form-row-wide">
                        <label><?php echo __('Card Number', 'woo-custom-gateway'); ?> <span class="required">*</span></label>
                        <input type="text" class="input-text" name="custom_card_number" placeholder="1234 5678 9012 3456" />
                    </p>
                    <p class="form-row form-row-first">
                        <label><?php echo __('Expiry Date', 'woo-custom-gateway'); ?> <span class="required">*</span></label>
                        <input type="text" class="input-text" name="custom_card_expiry" placeholder="MM/YY" />
                    </p>
                    <p class="form-row form-row-last">
                        <label><?php echo __('CVV', 'woo-custom-gateway'); ?> <span class="required">*</span></label>
                        <input type="text" class="input-text" name="custom_card_cvv" placeholder="123" />
                    </p>
                    <div class="clear"></div>
                </fieldset>
                <?php
            }
        }
    }

    /**
     * Add the Gateway to WooCommerce
     */
    function add_custom_gateway_class($methods)
    {
        $methods[] = 'WC_Custom_Gateway';
        return $methods;
    }
    add_filter('woocommerce_payment_gateways', 'add_custom_gateway_class');
}
