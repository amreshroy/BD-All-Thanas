<?php
/**
 * Plugin Name: BD Thana System
 */

if (!defined('ABSPATH')) exit;

/**
 * 1. ADD CHECKOUT FIELDS
 */
add_filter('woocommerce_checkout_fields', function($fields){

    $fields['billing']['billing_thana'] = [
        'type' => 'select',
        'label' => 'Thana',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 85,
        'options' => ['' => 'Select District First']
    ];

    $fields['shipping']['shipping_thana'] = [
        'type' => 'select',
        'label' => 'Thana',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 85,
        'options' => ['' => 'Select District First']
    ];

    return $fields;
});

/**
 * 2. LOAD SCRIPT
 */
add_action('wp_enqueue_scripts', function(){

    if (!is_checkout()) return;

    wp_enqueue_script(
        'bd-thana-js',
        plugin_dir_url(__FILE__) . 'assets/script.js',
        ['jquery'],
        '3.0',
        true
    );

    wp_localize_script('bd-thana-js', 'bd_ajax', [
        'url' => plugin_dir_url(__FILE__) . 'assets/bd-thana.json'
    ]);
});

/**
 * 3. SAVE CLEAN DATA
 */
add_action('woocommerce_checkout_create_order', function($order){

    $json = file_get_contents(plugin_dir_path(__FILE__) . 'assets/bd-thana.json');
    $data = json_decode($json, true);

    // Billing
    $b_code = $_POST['billing_state'] ?? '';
    $b_thana = $_POST['billing_thana'] ?? '';
    $b_district = $data[$b_code]['name'] ?? $b_code;

    $order->update_meta_data('Billing District', sanitize_text_field($b_district));
    $order->update_meta_data('Billing Thana', sanitize_text_field($b_thana));

    // Shipping
    $s_code = $_POST['shipping_state'] ?? '';
    $s_thana = $_POST['shipping_thana'] ?? '';
    $s_district = $data[$s_code]['name'] ?? $s_code;

    $order->update_meta_data('Shipping District', sanitize_text_field($s_district));
    $order->update_meta_data('Shipping Thana', sanitize_text_field($s_thana));

}, 10);

/**
 * 4. FIX BILLING ADDRESS (NO BD-XX)
 */
add_filter('woocommerce_order_formatted_billing_address', function($address, $order){

    $district = $order->get_meta('Billing District');
    $thana    = $order->get_meta('Billing Thana');

    if(!empty($district)){
        $address['state'] = $district;
    }

    if(!empty($thana)){
        if(!empty($address['address_2'])){
            $address['address_2'] .= ', ' . $thana;
        } else {
            $address['address_2'] = $thana;
        }
    }

    return $address;

}, 20, 2);

/**
 * 5. FIX SHIPPING ADDRESS
 */
add_filter('woocommerce_order_formatted_shipping_address', function($address, $order){

    $district = $order->get_meta('Shipping District');
    $thana    = $order->get_meta('Shipping Thana');

    if(!empty($district)){
        $address['state'] = $district;
    }

    if(!empty($thana)){
        if(!empty($address['address_2'])){
            $address['address_2'] .= ', ' . $thana;
        } else {
            $address['address_2'] = $thana;
        }
    }

    return $address;

}, 20, 2);

/**
 * 6. ADMIN DISPLAY
 */
add_action('woocommerce_admin_order_data_after_shipping_address', function($order){

    echo '<p><strong>District:</strong> ' . esc_html($order->get_meta('Shipping District')) . '</p>';
    echo '<p><strong>Thana:</strong> ' . esc_html($order->get_meta('Shipping Thana')) . '</p>';

});

/**
 * 7. EMAIL DISPLAY
 */
add_filter('woocommerce_email_order_meta_fields', function($fields, $sent_to_admin, $order){

    $fields['district'] = [
        'label' => 'District',
        'value' => $order->get_meta('Shipping District')
    ];

    $fields['thana'] = [
        'label' => 'Thana',
        'value' => $order->get_meta('Shipping Thana')
    ];

    return $fields;

}, 10, 3);

/**
 * 8. WOODMART / MY ACCOUNT FIX
 */
add_filter('woocommerce_my_account_my_address_formatted_address', function($address, $customer_id, $name){

    if($name !== 'billing') return $address;

    $orders = wc_get_orders([
        'customer_id' => $customer_id,
        'limit' => 1
    ]);

    if(!empty($orders)){
        $order = $orders[0];

        $district = $order->get_meta('Billing District');
        $thana    = $order->get_meta('Billing Thana');

        if($district){
            $address['state'] = $district;
        }

        if($thana){
            $address['address_2'] .= ', ' . $thana;
        }
    }

    return $address;

}, 20, 3);

add_filter('woocommerce_states', function($states){

    if (!isset($states['BD'])) return $states;

    $bd = $states['BD'];

    // Extract priority districts
    $priority = [];

    if(isset($bd['BD-13'])) $priority['BD-13'] = $bd['BD-13']; // Dhaka
    if(isset($bd['BD-10'])) $priority['BD-10'] = $bd['BD-10']; // Chattogram

    // Remove them from original list
    unset($bd['BD-13'], $bd['BD-10']);

    // Sort remaining alphabetically
    asort($bd);

    // Merge: priority first + rest
    $states['BD'] = $priority + $bd;

    return $states;

});