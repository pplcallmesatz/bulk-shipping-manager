# Bulk Shipping Class Manager

A WordPress plugin for managing shipping classes for all WooCommerce products in a single page with AJAX functionality, pagination, and search capabilities.

## Features

- **Bulk Management**: Manage shipping classes for all products from a single admin page
- **AJAX Updates**: Real-time shipping class updates without page refresh
- **Search Functionality**: Search products by name or SKU
- **Pagination**: Navigate through large product catalogs efficiently
- **Auto-save**: Changes are automatically saved when shipping class is changed
- **Status Notifications**: Visual feedback for save operations
- **Weight & Dimensions Management**: Update product weight (g) and dimensions (cm) - Length, Width, Height
- **Product Thumbnails**: Display product images with click-to-view popup functionality
- **Product Variants**: Individual rows for each product variant with variant information
- **Filter Options**: Filter to show only products with no shipping class
- **Responsive Design**: Works on desktop and mobile devices
- **WooCommerce Integration**: Seamlessly integrates with WooCommerce admin

## Requirements

- WordPress 5.0 or higher
- WooCommerce 5.0 or higher
- PHP 7.4 or higher

## Installation

1. Upload the `bulk-shipping-class-manager` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to WooCommerce > Bulk Shipping Classes in your admin menu

## Usage

### Accessing the Plugin

1. Go to your WordPress admin dashboard
2. Navigate to **WooCommerce > Bulk Shipping Classes**
3. You'll see a list of all your products with their current shipping classes

### Managing Shipping Classes

1. **View Products**: The plugin displays all published products in a table format
2. **Change Shipping Class**: Use the dropdown in the "Shipping Class" column to change a product's shipping class
3. **Auto-save**: Changes are automatically saved when you select a new shipping class
4. **Status Feedback**: You'll see a status message indicating whether the change was saved successfully

### Managing Weight & Dimensions

1. **Weight**: Update product weight in grams (g) using the number input field
2. **Dimensions**: Update product dimensions in centimeters (cm) for Length, Width, and Height
3. **Auto-save**: All changes are automatically saved with a 500ms debounce delay
4. **Real-time Feedback**: Status messages show save progress and results

### Product Images

1. **Thumbnails**: Product thumbnails are displayed next to product names
2. **Click to View**: Click on any product thumbnail to open a full-size popup
3. **Modal Controls**: Use the close button (×) or press Escape to close the popup
4. **No Image Placeholder**: Products without images show a "No Image" placeholder

### Product Variants

1. **Individual Rows**: Each product variant is displayed in its own row
2. **Variant Information**: Shows variant attributes (e.g., "Red - Large", "Blue - Medium")
3. **Visual Distinction**: Variant rows have a subtle background color to distinguish them
4. **Variant Images**: Uses variant-specific images when available, falls back to parent product image
5. **Simple Products**: Non-variable products show "Simple Product" in the variant column

### Search and Navigation

1. **Search Products**: Use the search box to find specific products by name or SKU
2. **Filter Options**: Check "Show only products with no shipping class" to filter products
3. **Pagination**: Navigate through pages if you have many products
4. **Clear Search**: Use the "Clear" button to reset the search and show all products

### Product Information

Each product row displays:
- **Product Thumbnail**: Click to view full-size image in popup modal
- **Product Name**: Click to edit the product in a new tab
- **SKU**: Product SKU (if available)
- **Variant Information**: Shows variant attributes (e.g., "Red - Large") or "Simple Product" for non-variable products
- **Current Shipping Class**: Dropdown with all available shipping classes
- **Weight & Dimensions**: Input fields for weight (g) and dimensions (cm) - Length, Width, Height

## File Structure

```
bulk-shipping-class-manager/
├── bulk-shipping-class-manager.php    # Main plugin file
├── templates/
│   └── admin-page.php                 # Admin page template
├── assets/
│   ├── js/
│   │   └── admin.js                   # JavaScript functionality
│   └── css/
│       └── admin.css                  # Admin styles
└── README.md                          # This file
```

## Technical Details

### AJAX Endpoints

- `bscm_update_shipping_class`: Updates a product's shipping class
- `bscm_update_product_data`: Updates product weight and dimensions
- `bscm_get_products`: Retrieves products for pagination and search

### Security Features

- Nonce verification for all AJAX requests
- Capability checks (`manage_woocommerce`)
- Input sanitization and validation
- Proper escaping of output

### Performance Features

- Debounced auto-save (500ms delay)
- Efficient database queries
- Pagination to handle large product catalogs
- Loading indicators for better UX

## Customization

### Styling

You can customize the appearance by modifying the CSS in `assets/css/admin.css` or by adding custom CSS to your theme.

### Functionality

The plugin is built with extensibility in mind. You can hook into various actions and filters to customize behavior:

```php
// Example: Add custom validation before saving
add_filter('bscm_before_update_shipping_class', function($product_id, $shipping_class_id) {
    // Your custom validation logic
    return true; // Return false to prevent save
}, 10, 2);
```

## Troubleshooting

### Common Issues

1. **Plugin not appearing in menu**: Ensure WooCommerce is activated
2. **AJAX errors**: Check browser console for JavaScript errors
3. **Permission denied**: Ensure user has `manage_woocommerce` capability
4. **Products not loading**: Check if products exist and are published

### Debug Mode

Enable WordPress debug mode to see detailed error messages:

```php
// Add to wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Support

For support and feature requests, please contact the plugin developer.

## Changelog

### Version 1.0.0
- Initial release
- Bulk shipping class management
- AJAX functionality
- Search and pagination
- Responsive design

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed for efficient WooCommerce product management. 