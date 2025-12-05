<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Bulk Shipping Class Manager', 'bulk-shipping-class-manager'); ?></h1>
    
    <div class="bscm-container">
        <!-- Debug Information (temporary) -->
        <?php if (current_user_can('manage_options') && isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
        <div class="bscm-debug" style="background: #fff; padding: 15px; margin-bottom: 20px; border: 1px solid #ddd; border-radius: 4px;">
            <h3>Debug Information</h3>
            <p><strong>Filter Active:</strong> <?php echo $filter_no_shipping ? 'Yes (No Shipping Class)' : 'No'; ?></p>
            <p><strong>Filter Value:</strong> <?php var_dump($filter_no_shipping); ?></p>
            <p><strong>Total Products Found:</strong> <?php echo count($products); ?></p>
            <p><strong>Variable Products:</strong> 
                <?php 
                $variable_count = 0;
                $variant_count = 0;
                $no_shipping_count = 0;
                foreach ($products as $product) {
                    if ($product['is_variant']) {
                        $variant_count++;
                        if (empty($product['shipping_class_id'])) {
                            $no_shipping_count++;
                        }
                    } else {
                        $wc_product = wc_get_product($product['id']);
                        if ($wc_product && $wc_product->get_type() === 'variable') {
                            $variable_count++;
                        }
                        if (empty($product['shipping_class_id'])) {
                            $no_shipping_count++;
                        }
                    }
                }
                echo $variable_count;
                ?>
            </p>
            <p><strong>Variants Found:</strong> <?php echo $variant_count; ?></p>
            <p><strong>Simple Products:</strong> <?php echo count($products) - $variant_count - $variable_count; ?></p>
            <p><strong>Products with No Shipping Class:</strong> <?php echo $no_shipping_count; ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Search and Filters -->
        <div class="bscm-filters">
            <div class="bscm-search-box">
                <input type="text" id="bscm-search" placeholder="<?php _e('Search products...', 'bulk-shipping-class-manager'); ?>" value="<?php echo esc_attr($search); ?>">
                <button type="button" id="bscm-search-btn" class="button"><?php _e('Search', 'bulk-shipping-class-manager'); ?></button>
                <button type="button" id="bscm-clear-search" class="button"><?php _e('Clear', 'bulk-shipping-class-manager'); ?></button>
            </div>
            
            <div class="bscm-filter-options">
                <label class="bscm-filter-checkbox">
                    <input type="checkbox" id="bscm-filter-no-shipping" <?php checked($filter_no_shipping); ?>>
                    <?php _e('Show only products with no shipping class', 'bulk-shipping-class-manager'); ?>
                </label>
            </div>
            
            <div class="bscm-stats">
                <span class="bscm-total-products">
                    <?php printf(__('Total Products: %d', 'bulk-shipping-class-manager'), $total_products); ?>
                </span>
            </div>
        </div>
        
        <!-- Products Table -->
        <div class="bscm-table-container">
            <table class="wp-list-table widefat fixed striped bscm-products-table">
                <thead>
                    <tr>
                        <th><?php _e('Product', 'bulk-shipping-class-manager'); ?></th>
                        <th><?php _e('Variant', 'bulk-shipping-class-manager'); ?></th>
                        <th><?php _e('Shipping Class', 'bulk-shipping-class-manager'); ?></th>
                        <th><?php _e('Dimensions & Weight', 'bulk-shipping-class-manager'); ?></th>
                    </tr>
                </thead>
                <tbody id="bscm-products-tbody">
                    <?php $this->render_products_table($products); ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="bscm-pagination">
            <div class="bscm-pagination-info">
                <?php 
                $start = (($current_page - 1) * $per_page) + 1;
                $end = min($current_page * $per_page, $total_products);
                printf(__('Showing %d-%d of %d products', 'bulk-shipping-class-manager'), $start, $end, $total_products);
                ?>
            </div>
            
            <div class="bscm-pagination-links">
                <?php if ($current_page > 1): ?>
                    <a href="#" class="bscm-page-link" data-page="1"><?php _e('&laquo; First', 'bulk-shipping-class-manager'); ?></a>
                    <a href="#" class="bscm-page-link" data-page="<?php echo $current_page - 1; ?>"><?php _e('&lsaquo; Previous', 'bulk-shipping-class-manager'); ?></a>
                <?php endif; ?>
                
                <?php
                $start_page = max(1, $current_page - 2);
                $end_page = min($total_pages, $current_page + 2);
                
                for ($i = $start_page; $i <= $end_page; $i++):
                    $class = ($i == $current_page) ? 'current' : '';
                    ?>
                    <a href="#" class="bscm-page-link <?php echo $class; ?>" data-page="<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if ($current_page < $total_pages): ?>
                    <a href="#" class="bscm-page-link" data-page="<?php echo $current_page + 1; ?>"><?php _e('Next &rsaquo;', 'bulk-shipping-class-manager'); ?></a>
                    <a href="#" class="bscm-page-link" data-page="<?php echo $total_pages; ?>"><?php _e('Last &raquo;', 'bulk-shipping-class-manager'); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Loading Indicator -->
        <div id="bscm-loading" class="bscm-loading" style="display: none;">
            <div class="bscm-spinner"></div>
            <span><?php _e('Loading...', 'bulk-shipping-class-manager'); ?></span>
        </div>
        
        <!-- Image Popup Modal -->
        <div id="bscm-image-modal" class="bscm-image-modal" style="display: none;">
            <div class="bscm-modal-overlay"></div>
            <div class="bscm-modal-content">
                <div class="bscm-modal-header">
                    <h3 id="bscm-modal-title"></h3>
                    <button type="button" class="bscm-modal-close">&times;</button>
                </div>
                <div class="bscm-modal-body">
                    <img id="bscm-modal-image" src="" alt="">
                </div>
            </div>
        </div>
    </div>
</div> 