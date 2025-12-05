<?php
/**
 * Plugin Name: Bulk Shipping Class Manager
 * Plugin URI: https://example.com/bulk-shipping-class-manager
 * Description: Manage shipping classes for all products in a single page with AJAX functionality, pagination, and search.
 * Version: 1.0.0
 * Author: Satheesh Kumar S 
 * Author URI: https://github.com/pplcallmesatz/
 * Website: https://github.com/pplcallmesatz/
 * Text Domain: bulk-shipping-class-manager
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BSCM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BSCM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('BSCM_VERSION', '1.0.0');

class BulkShippingClassManager {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_bscm_update_shipping_class', array($this, 'ajax_update_shipping_class'));
        add_action('wp_ajax_bscm_update_product_data', array($this, 'ajax_update_product_data'));
        add_action('wp_ajax_bscm_get_products', array($this, 'ajax_get_products'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    public function init() {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
    }
    
    public function woocommerce_missing_notice() {
        echo '<div class="notice notice-error"><p>' . 
             __('Bulk Shipping Class Manager requires WooCommerce to be installed and activated.', 'bulk-shipping-class-manager') . 
             '</p></div>';
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Bulk Shipping Class Manager', 'bulk-shipping-class-manager'),
            __('Bulk Shipping Classes', 'bulk-shipping-class-manager'),
            'manage_woocommerce',
            'bulk-shipping-class-manager',
            array($this, 'admin_page')
        );
    }
    
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'woocommerce_page_bulk-shipping-class-manager') {
            return;
        }
        
        wp_enqueue_script(
            'bscm-admin-script',
            BSCM_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            BSCM_VERSION,
            true
        );
        
        wp_enqueue_style(
            'bscm-admin-style',
            BSCM_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            BSCM_VERSION
        );
        
        wp_localize_script('bscm-admin-script', 'bscm_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bscm_nonce'),
            'strings' => array(
                'saving' => __('Saving...', 'bulk-shipping-class-manager'),
                'saved' => __('Changes saved successfully!', 'bulk-shipping-class-manager'),
                'error' => __('Error saving changes. Please try again.', 'bulk-shipping-class-manager'),
                'confirm_delete' => __('Are you sure you want to remove the shipping class?', 'bulk-shipping-class-manager')
            )
        ));
    }
    
    public function admin_page() {
        $shipping_classes = $this->get_shipping_classes();
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
        $filter_no_shipping = isset($_GET['filter_no_shipping']) ? filter_var($_GET['filter_no_shipping'], FILTER_VALIDATE_BOOLEAN) : false;
        $per_page = 20;
        
        $products = $this->get_products($current_page, $per_page, $search, $filter_no_shipping);
        $total_products = $this->get_total_products($search, $filter_no_shipping);
        $total_pages = ceil($total_products / $per_page);
        
        include BSCM_PLUGIN_PATH . 'templates/admin-page.php';
    }
    
    public function get_shipping_classes() {
        $shipping_classes = array();
        $terms = get_terms(array(
            'taxonomy' => 'product_shipping_class',
            'hide_empty' => false,
        ));
        
        if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
                $shipping_classes[$term->term_id] = $term->name;
            }
        }
        
        return $shipping_classes;
    }
    
    public function get_products($page = 1, $per_page = 20, $search = '', $filter_no_shipping = false) {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'title',
            'order' => 'ASC',
        );
        
        if (!empty($search)) {
            $args['s'] = $search;
        }
        
        $query = new WP_Query($args);
        $products = array();
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $product_id = get_the_ID();
                $product = wc_get_product($product_id);
                
                if ($product) {
                    $product_type = $product->get_type();
                    
                    if ($product_type === 'variable') {
                        // Handle variable products - get all variants
                        $variations = $product->get_children(true); // Get all children, including unpublished
                        
                        // Also check if the product has variations in its meta
                        $variation_count = $product->get_meta('_wc_product_attributes');
                        
                        if (!empty($variations) || !empty($variation_count)) {
                            foreach ($variations as $variation_id) {
                                $variation_product = wc_get_product($variation_id);
                                
                                if ($variation_product && $variation_product->get_status() === 'publish') {
                                    // Check if this variation should be included based on filter
                                    if ($filter_no_shipping) {
                                        $variation_shipping_class_id = $variation_product->get_shipping_class_id();
                                        if (!empty($variation_shipping_class_id)) {
                                            continue; // Skip this variation if it has a shipping class
                                        }
                                    }
                                    // If filter is not active, include all variations
                                    
                                    // Get variation attributes
                                    $variation_attributes = array();
                                    $attributes = $variation_product->get_variation_attributes();
                                    
                                    foreach ($attributes as $attr_name => $attr_value) {
                                        if (!empty($attr_value)) {
                                            $taxonomy = str_replace('attribute_', '', $attr_name);
                                            $term = get_term_by('slug', $attr_value, $taxonomy);
                                            $variation_attributes[] = $term ? $term->name : $attr_value;
                                        }
                                    }
                                    
                                    // If no attributes found, try to get them from the variation data
                                    if (empty($variation_attributes)) {
                                        $variation_data = $variation_product->get_meta_data();
                                        foreach ($variation_data as $meta) {
                                            if (strpos($meta->key, 'attribute_') === 0) {
                                                $attr_value = $meta->value;
                                                if (!empty($attr_value)) {
                                                    $taxonomy = str_replace('attribute_', '', $meta->key);
                                                    $term = get_term_by('slug', $attr_value, $taxonomy);
                                                    $variation_attributes[] = $term ? $term->name : $attr_value;
                                                }
                                            }
                                        }
                                    }
                                    
                                    $products[] = array(
                                        'id' => $variation_id,
                                        'parent_id' => $product_id,
                                        'title' => $product->get_name(),
                                        'variant_name' => !empty($variation_attributes) ? implode(' - ', $variation_attributes) : __('Variation', 'bulk-shipping-class-manager'),
                                        'sku' => $variation_product->get_sku(),
                                        'shipping_class_id' => $variation_product->get_shipping_class_id(),
                                        'shipping_class_name' => $variation_product->get_shipping_class(),
                                        'weight' => $variation_product->get_weight(),
                                        'length' => $variation_product->get_length(),
                                        'width' => $variation_product->get_width(),
                                        'height' => $variation_product->get_height(),
                                        'thumbnail_url' => get_the_post_thumbnail_url($variation_id, 'thumbnail') ?: get_the_post_thumbnail_url($product_id, 'thumbnail'),
                                        'full_image_url' => get_the_post_thumbnail_url($variation_id, 'full') ?: get_the_post_thumbnail_url($product_id, 'full'),
                                        'edit_url' => get_edit_post_link($variation_id),
                                        'is_variant' => true
                                    );
                                }
                            }
                        }
                        
                        // If no variations were added, try alternative method
                        if (empty(array_filter($products, function($p) use ($product_id) { return $p['parent_id'] == $product_id; }))) {
                            // Try getting variations using WP_Query
                            $variation_query = new WP_Query(array(
                                'post_type' => 'product_variation',
                                'post_parent' => $product_id,
                                'post_status' => 'publish',
                                'posts_per_page' => -1,
                                'fields' => 'ids'
                            ));
                            
                            if ($variation_query->have_posts()) {
                                foreach ($variation_query->posts as $variation_id) {
                                    $variation_product = wc_get_product($variation_id);
                                    
                                    if ($variation_product) {
                                        // Check if this variation should be included based on filter
                                        if ($filter_no_shipping) {
                                            $variation_shipping_class_id = $variation_product->get_shipping_class_id();
                                            if (!empty($variation_shipping_class_id)) {
                                                continue; // Skip this variation if it has a shipping class
                                            }
                                        }
                                        // If filter is not active, include all variations
                                        
                                        $variation_attributes = array();
                                        $attributes = $variation_product->get_variation_attributes();
                                        
                                        foreach ($attributes as $attr_name => $attr_value) {
                                            if (!empty($attr_value)) {
                                                $taxonomy = str_replace('attribute_', '', $attr_name);
                                                $term = get_term_by('slug', $attr_value, $taxonomy);
                                                $variation_attributes[] = $term ? $term->name : $attr_value;
                                            }
                                        }
                                        
                                        $products[] = array(
                                            'id' => $variation_id,
                                            'parent_id' => $product_id,
                                            'title' => $product->get_name(),
                                            'variant_name' => !empty($variation_attributes) ? implode(' - ', $variation_attributes) : __('Variation', 'bulk-shipping-class-manager'),
                                            'sku' => $variation_product->get_sku(),
                                            'shipping_class_id' => $variation_product->get_shipping_class_id(),
                                            'shipping_class_name' => $variation_product->get_shipping_class(),
                                            'weight' => $variation_product->get_weight(),
                                            'length' => $variation_product->get_length(),
                                            'width' => $variation_product->get_width(),
                                            'height' => $variation_product->get_height(),
                                            'thumbnail_url' => get_the_post_thumbnail_url($variation_id, 'thumbnail') ?: get_the_post_thumbnail_url($product_id, 'thumbnail'),
                                            'full_image_url' => get_the_post_thumbnail_url($variation_id, 'full') ?: get_the_post_thumbnail_url($product_id, 'full'),
                                            'edit_url' => get_edit_post_link($variation_id),
                                            'is_variant' => true
                                        );
                                    }
                                }
                            } else {
                                // Still no variations found, check if parent should be shown
                                if (!$filter_no_shipping || empty($product->get_shipping_class_id())) {
                                    $products[] = $this->create_product_array($product, false);
                                }
                            }
                        }
                    } else {
                        // Simple product - check if it should be included based on filter
                        if (!$filter_no_shipping || empty($product->get_shipping_class_id())) {
                            $products[] = $this->create_product_array($product, false);
                        }
                    }
                }
            }
        }
        
        wp_reset_postdata();
        return $products;
    }
    
    private function create_product_array($product, $is_variant = false) {
        $product_id = $product->get_id();
        $shipping_class_id = $product->get_shipping_class_id();
        
        return array(
            'id' => $product_id,
            'parent_id' => $is_variant ? $product->get_parent_id() : null,
            'title' => $product->get_name(),
            'variant_name' => null,
            'sku' => $product->get_sku(),
            'shipping_class_id' => $shipping_class_id,
            'shipping_class_name' => $product->get_shipping_class(),
            'weight' => $product->get_weight(),
            'length' => $product->get_length(),
            'width' => $product->get_width(),
            'height' => $product->get_height(),
            'thumbnail_url' => get_the_post_thumbnail_url($product_id, 'thumbnail'),
            'full_image_url' => get_the_post_thumbnail_url($product_id, 'full'),
            'edit_url' => get_edit_post_link($product_id),
            'is_variant' => $is_variant
        );
    }
    
    // Debug function - uncomment the line below to enable debugging
    // private function debug_variations($product_id) {
    //     $product = wc_get_product($product_id);
    //     if ($product && $product->get_type() === 'variable') {
    //         error_log("Debug: Product {$product_id} is variable");
    //         $children = $product->get_children(true);
    //         error_log("Debug: Children count: " . count($children));
    //         foreach ($children as $child_id) {
    //             $child = wc_get_product($child_id);
    //             if ($child) {
    //                 error_log("Debug: Child {$child_id} status: " . $child->get_status());
    //                 $attributes = $child->get_variation_attributes();
    //                 error_log("Debug: Child {$child_id} attributes: " . print_r($attributes, true));
    //             }
    //         }
    //     }
    // }
    
    public function get_total_products($search = '', $filter_no_shipping = false) {
        // Get all products first
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        );
        
        if (!empty($search)) {
            $args['s'] = $search;
        }
        
        $query = new WP_Query($args);
        $total_count = 0;
        
        if ($query->have_posts()) {
            foreach ($query->posts as $product_id) {
                $product = wc_get_product($product_id);
                
                if ($product) {
                    $product_type = $product->get_type();
                    
                    if ($product_type === 'variable') {
                        // Count variable product variants
                        $variations = $product->get_children(true);
                        
                        if (!empty($variations)) {
                            foreach ($variations as $variation_id) {
                                $variation_product = wc_get_product($variation_id);
                                
                                if ($variation_product && $variation_product->get_status() === 'publish') {
                                    // Check if this variation should be counted based on filter
                                    if ($filter_no_shipping) {
                                        $variation_shipping_class_id = $variation_product->get_shipping_class_id();
                                        if (!empty($variation_shipping_class_id)) {
                                            continue; // Skip this variation if it has a shipping class
                                        }
                                    }
                                    $total_count++;
                                }
                            }
                        }
                        
                        // If no variations were counted, try alternative method
                        if ($total_count == 0) {
                            $variation_query = new WP_Query(array(
                                'post_type' => 'product_variation',
                                'post_parent' => $product_id,
                                'post_status' => 'publish',
                                'posts_per_page' => -1,
                                'fields' => 'ids'
                            ));
                            
                            if ($variation_query->have_posts()) {
                                foreach ($variation_query->posts as $variation_id) {
                                    $variation_product = wc_get_product($variation_id);
                                    
                                    if ($variation_product) {
                                        // Check if this variation should be counted based on filter
                                        if ($filter_no_shipping) {
                                            $variation_shipping_class_id = $variation_product->get_shipping_class_id();
                                            if (!empty($variation_shipping_class_id)) {
                                                continue; // Skip this variation if it has a shipping class
                                            }
                                        }
                                        $total_count++;
                                    }
                                }
                            } else {
                                // No variations found, check if parent should be counted
                                if (!$filter_no_shipping || empty($product->get_shipping_class_id())) {
                                    $total_count++;
                                }
                            }
                        }
                    } else {
                        // Simple product - check if it should be counted based on filter
                        if (!$filter_no_shipping || empty($product->get_shipping_class_id())) {
                            $total_count++;
                        }
                    }
                }
            }
        }
        
        return $total_count;
    }
    
    public function ajax_update_shipping_class() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bscm_nonce')) {
            wp_die(__('Security check failed.', 'bulk-shipping-class-manager'));
        }
        
        // Check permissions
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have permission to perform this action.', 'bulk-shipping-class-manager'));
        }
        
        $product_id = intval($_POST['product_id']);
        $shipping_class_id = $_POST['shipping_class_id'] === '' ? '' : intval($_POST['shipping_class_id']);
        
        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error(__('Product not found.', 'bulk-shipping-class-manager'));
        }
        
        // Update shipping class
        $product->set_shipping_class_id($shipping_class_id);
        $result = $product->save();
        
        if ($result) {
            $shipping_class_name = '';
            if ($shipping_class_id) {
                $term = get_term($shipping_class_id, 'product_shipping_class');
                $shipping_class_name = $term ? $term->name : '';
            }
            
            wp_send_json_success(array(
                'message' => __('Shipping class updated successfully.', 'bulk-shipping-class-manager'),
                'shipping_class_name' => $shipping_class_name
            ));
        } else {
            wp_send_json_error(__('Failed to update shipping class.', 'bulk-shipping-class-manager'));
        }
    }
    
    public function ajax_update_product_data() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bscm_nonce')) {
            wp_die(__('Security check failed.', 'bulk-shipping-class-manager'));
        }
        
        // Check permissions
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have permission to perform this action.', 'bulk-shipping-class-manager'));
        }
        
        $product_id = intval($_POST['product_id']);
        $field = sanitize_text_field($_POST['field']);
        $value = sanitize_text_field($_POST['value']);
        
        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error(__('Product not found.', 'bulk-shipping-class-manager'));
        }
        
        $result = false;
        
        switch ($field) {
            case 'weight':
                $product->set_weight($value);
                $result = $product->save();
                break;
            case 'length':
                $product->set_length($value);
                $result = $product->save();
                break;
            case 'width':
                $product->set_width($value);
                $result = $product->save();
                break;
            case 'height':
                $product->set_height($value);
                $result = $product->save();
                break;
            default:
                wp_send_json_error(__('Invalid field.', 'bulk-shipping-class-manager'));
        }
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Product data updated successfully.', 'bulk-shipping-class-manager')
            ));
        } else {
            wp_send_json_error(__('Failed to update product data.', 'bulk-shipping-class-manager'));
        }
    }
    
    public function ajax_get_products() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bscm_nonce')) {
            wp_die(__('Security check failed.', 'bulk-shipping-class-manager'));
        }
        
        // Check permissions
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have permission to perform this action.', 'bulk-shipping-class-manager'));
        }
        
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $filter_no_shipping = isset($_POST['filter_no_shipping']) ? filter_var($_POST['filter_no_shipping'], FILTER_VALIDATE_BOOLEAN) : false;
        
        // Debug logging
        if (current_user_can('manage_options')) {
            error_log('BSCM Debug - Filter received: ' . ($filter_no_shipping ? 'true' : 'false'));
        }
        
        $per_page = 20;
        
        $products = $this->get_products($page, $per_page, $search, $filter_no_shipping);
        $total_products = $this->get_total_products($search, $filter_no_shipping);
        $total_pages = ceil($total_products / $per_page);
        
        ob_start();
        $this->render_products_table($products);
        $table_html = ob_get_clean();
        
        wp_send_json_success(array(
            'table_html' => $table_html,
            'total_pages' => $total_pages,
            'current_page' => $page,
            'total_products' => $total_products
        ));
    }
    
    public function render_products_table($products) {
        $shipping_classes = $this->get_shipping_classes();
        
        if (empty($products)) {
            echo '<tr><td colspan="4" class="no-products">' . __('No products found.', 'bulk-shipping-class-manager') . '</td></tr>';
            return;
        }
        
        foreach ($products as $product) {
            $row_class = $product['is_variant'] ? 'product-variant' : 'product-simple';
            echo '<tr data-product-id="' . esc_attr($product['id']) . '" class="' . $row_class . '">';
            
            // Product column
            echo '<td>';
            echo '<div class="product-info">';
            if (!empty($product['thumbnail_url'])) {
                echo '<div class="product-thumbnail">';
                echo '<img src="' . esc_url($product['thumbnail_url']) . '" alt="' . esc_attr($product['title']) . '" class="product-image" data-full-image="' . esc_url($product['full_image_url']) . '" data-product-title="' . esc_attr($product['title']) . '">';
                echo '</div>';
            } else {
                echo '<div class="product-thumbnail no-image">';
                echo '<span class="no-image-placeholder">' . __('No Image', 'bulk-shipping-class-manager') . '</span>';
                echo '</div>';
            }
            echo '<div class="product-details">';
            echo '<strong><a href="' . esc_url($product['edit_url']) . '" target="_blank">' . esc_html($product['title']) . '</a></strong>';
            if (!empty($product['sku'])) {
                echo '<br><small>SKU: ' . esc_html($product['sku']) . '</small>';
            }
            echo '</div>';
            echo '</div>';
            echo '</td>';
            
            // Variant column
            echo '<td>';
            if ($product['is_variant'] && !empty($product['variant_name'])) {
                echo '<span class="variant-name">' . esc_html($product['variant_name']) . '</span>';
            } else {
                echo '<span class="no-variant">' . __('Simple Product', 'bulk-shipping-class-manager') . '</span>';
            }
            echo '</td>';
            
            // Shipping class column
            echo '<td>';
            echo '<select class="shipping-class-select" data-product-id="' . esc_attr($product['id']) . '">';
            echo '<option value="">' . __('No shipping class', 'bulk-shipping-class-manager') . '</option>';
            
            foreach ($shipping_classes as $class_id => $class_name) {
                $selected = ($class_id == $product['shipping_class_id']) ? 'selected' : '';
                echo '<option value="' . esc_attr($class_id) . '" ' . $selected . '>' . esc_html($class_name) . '</option>';
            }
            
            echo '</select>';
            echo '<span class="save-status"></span>';
            echo '</td>';
            
            // Dimensions column
            echo '<td>';
            echo '<div class="product-dimensions">';
            echo '<div class="dimension-row">';
            echo '<label>' . __('Weight (g):', 'bulk-shipping-class-manager') . '</label>';
            echo '<input type="number" step="0.01" min="0" class="product-weight" data-product-id="' . esc_attr($product['id']) . '" value="' . esc_attr($product['weight']) . '" placeholder="0.00">';
            echo '</div>';
            echo '<div class="dimension-row">';
            echo '<label>' . __('Length (cm):', 'bulk-shipping-class-manager') . '</label>';
            echo '<input type="number" step="0.01" min="0" class="product-length" data-product-id="' . esc_attr($product['id']) . '" value="' . esc_attr($product['length']) . '" placeholder="0.00">';
            echo '</div>';
            echo '<div class="dimension-row">';
            echo '<label>' . __('Width (cm):', 'bulk-shipping-class-manager') . '</label>';
            echo '<input type="number" step="0.01" min="0" class="product-width" data-product-id="' . esc_attr($product['id']) . '" value="' . esc_attr($product['width']) . '" placeholder="0.00">';
            echo '</div>';
            echo '<div class="dimension-row">';
            echo '<label>' . __('Height (cm):', 'bulk-shipping-class-manager') . '</label>';
            echo '<input type="number" step="0.01" min="0" class="product-height" data-product-id="' . esc_attr($product['id']) . '" value="' . esc_attr($product['height']) . '" placeholder="0.00">';
            echo '</div>';
            echo '</div>';
            echo '</td>';
            echo '</tr>';
        }
    }
}

// Initialize the plugin
new BulkShippingClassManager(); 