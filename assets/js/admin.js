jQuery(document).ready(function($) {
    'use strict';
    
    var currentPage = 1;
    var currentSearch = '';
    var currentFilterNoShipping = false;
    var saveTimeout = null;
    var dimensionTimeouts = {};
    
    // Initialize the plugin
    function initBSCM() {
        // Set initial filter state
        currentFilterNoShipping = $('#bscm-filter-no-shipping').is(':checked');
        console.log('Initial filter state:', currentFilterNoShipping);
        
        bindEvents();
        updateStats();
    }
    
    // Bind all event handlers
    function bindEvents() {
        // Shipping class change
        $(document).on('change', '.shipping-class-select', function() {
            var $select = $(this);
            var productId = $select.data('product-id');
            var shippingClassId = $select.val();
            var $status = $select.siblings('.save-status');
            
            // Clear previous timeout
            if (saveTimeout) {
                clearTimeout(saveTimeout);
            }
            
            // Show saving status
            $status.html('<span class="saving">' + bscm_ajax.strings.saving + '</span>');
            
            // Debounce the save to avoid too many requests
            saveTimeout = setTimeout(function() {
                updateShippingClass(productId, shippingClassId, $status);
            }, 500);
        });
        
        // Search functionality
        $('#bscm-search-btn').on('click', function() {
            performSearch();
        });
        
        $('#bscm-search').on('keypress', function(e) {
            if (e.which === 13) { // Enter key
                performSearch();
            }
        });
        
        // Clear search
        $('#bscm-clear-search').on('click', function() {
            $('#bscm-search').val('');
            currentSearch = '';
            currentPage = 1;
            loadProducts();
        });
        
        // Filter no shipping class
        $('#bscm-filter-no-shipping').on('change', function() {
            currentFilterNoShipping = $(this).is(':checked');
            console.log('Filter changed:', currentFilterNoShipping);
            currentPage = 1;
            loadProducts();
        });
        
        // Dimension inputs
        $(document).on('input', '.product-weight, .product-length, .product-width, .product-height', function() {
            var $input = $(this);
            var productId = $input.data('product-id');
            var field = $input.hasClass('product-weight') ? 'weight' : 
                       $input.hasClass('product-length') ? 'length' : 
                       $input.hasClass('product-width') ? 'width' : 'height';
            var value = $input.val();
            var $status = $input.siblings('.save-status');
            
            // Clear previous timeout
            if (dimensionTimeouts[productId + '_' + field]) {
                clearTimeout(dimensionTimeouts[productId + '_' + field]);
            }
            
            // Show saving status
            if (!$status.length) {
                $status = $('<span class="save-status"></span>');
                $input.parent().append($status);
            }
            $status.html('<span class="saving">' + bscm_ajax.strings.saving + '</span>');
            
            // Debounce the save
            dimensionTimeouts[productId + '_' + field] = setTimeout(function() {
                updateProductData(productId, field, value, $status);
            }, 500);
        });
        
        // Pagination
        $(document).on('click', '.bscm-page-link', function(e) {
            e.preventDefault();
            var page = $(this).data('page');
            if (page && page !== currentPage) {
                currentPage = page;
                loadProducts();
            }
        });
        
        // Image popup
        $(document).on('click', '.product-image', function() {
            var fullImageUrl = $(this).data('full-image');
            var productTitle = $(this).data('product-title');
            
            if (fullImageUrl) {
                showImageModal(fullImageUrl, productTitle);
            }
        });
        
        // Close modal
        $(document).on('click', '.bscm-modal-close, .bscm-modal-overlay', function() {
            hideImageModal();
        });
        
        // Close modal on escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                hideImageModal();
            }
        });
    }
    
    // Update shipping class via AJAX
    function updateShippingClass(productId, shippingClassId, $status) {
        $.ajax({
            url: bscm_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'bscm_update_shipping_class',
                nonce: bscm_ajax.nonce,
                product_id: productId,
                shipping_class_id: shippingClassId
            },
            beforeSend: function() {
                $status.html('<span class="saving">' + bscm_ajax.strings.saving + '</span>');
            },
            success: function(response) {
                if (response.success) {
                    $status.html('<span class="saved">' + bscm_ajax.strings.saved + '</span>');
                    
                    // Hide success message after 3 seconds
                    setTimeout(function() {
                        $status.fadeOut();
                    }, 3000);
                } else {
                    $status.html('<span class="error">' + (response.data || bscm_ajax.strings.error) + '</span>');
                }
            },
            error: function() {
                $status.html('<span class="error">' + bscm_ajax.strings.error + '</span>');
            }
        });
    }
    
    // Perform search
    function performSearch() {
        currentSearch = $('#bscm-search').val().trim();
        currentPage = 1;
        loadProducts();
    }
    
    // Update product data via AJAX
    function updateProductData(productId, field, value, $status) {
        $.ajax({
            url: bscm_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'bscm_update_product_data',
                nonce: bscm_ajax.nonce,
                product_id: productId,
                field: field,
                value: value
            },
            beforeSend: function() {
                $status.html('<span class="saving">' + bscm_ajax.strings.saving + '</span>');
            },
            success: function(response) {
                if (response.success) {
                    $status.html('<span class="saved">' + bscm_ajax.strings.saved + '</span>');
                    
                    // Hide success message after 3 seconds
                    setTimeout(function() {
                        $status.fadeOut();
                    }, 3000);
                } else {
                    $status.html('<span class="error">' + (response.data || bscm_ajax.strings.error) + '</span>');
                }
            },
            error: function() {
                $status.html('<span class="error">' + bscm_ajax.strings.error + '</span>');
            }
        });
    }
    
    // Load products via AJAX
    function loadProducts() {
        showLoading();
        
        console.log('Loading products with filter:', currentFilterNoShipping);
        
        $.ajax({
            url: bscm_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'bscm_get_products',
                nonce: bscm_ajax.nonce,
                page: currentPage,
                search: currentSearch,
                filter_no_shipping: currentFilterNoShipping
            },
            success: function(response) {
                if (response.success) {
                    updateProductsTable(response.data.table_html);
                    updatePagination(response.data);
                    updateStats(response.data.total_products);
                } else {
                    console.error('Error loading products:', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
            },
            complete: function() {
                hideLoading();
            }
        });
    }
    
    // Update products table
    function updateProductsTable(tableHtml) {
        $('#bscm-products-tbody').html(tableHtml);
    }
    
    // Update pagination
    function updatePagination(data) {
        var $pagination = $('.bscm-pagination');
        
        if (data.total_pages <= 1) {
            $pagination.hide();
            return;
        }
        
        $pagination.show();
        
        // Update pagination info
        var start = ((data.current_page - 1) * 20) + 1;
        var end = Math.min(data.current_page * 20, data.total_products);
        $('.bscm-pagination-info').text('Showing ' + start + '-' + end + ' of ' + data.total_products + ' products');
        
        // Update pagination links
        var linksHtml = '';
        
        // First and Previous
        if (data.current_page > 1) {
            linksHtml += '<a href="#" class="bscm-page-link" data-page="1">&laquo; First</a>';
            linksHtml += '<a href="#" class="bscm-page-link" data-page="' + (data.current_page - 1) + '">&lsaquo; Previous</a>';
        }
        
        // Page numbers
        var startPage = Math.max(1, data.current_page - 2);
        var endPage = Math.min(data.total_pages, data.current_page + 2);
        
        for (var i = startPage; i <= endPage; i++) {
            var currentClass = (i == data.current_page) ? 'current' : '';
            linksHtml += '<a href="#" class="bscm-page-link ' + currentClass + '" data-page="' + i + '">' + i + '</a>';
        }
        
        // Next and Last
        if (data.current_page < data.total_pages) {
            linksHtml += '<a href="#" class="bscm-page-link" data-page="' + (data.current_page + 1) + '">Next &rsaquo;</a>';
            linksHtml += '<a href="#" class="bscm-page-link" data-page="' + data.total_pages + '">Last &raquo;</a>';
        }
        
        $('.bscm-pagination-links').html(linksHtml);
    }
    
    // Update stats
    function updateStats(totalProducts) {
        if (totalProducts !== undefined) {
            $('.bscm-total-products').text('Total Products: ' + totalProducts);
        }
    }
    
    // Show loading indicator
    function showLoading() {
        $('#bscm-loading').show();
        $('.bscm-table-container').addClass('loading');
    }
    
    // Hide loading indicator
    function hideLoading() {
        $('#bscm-loading').hide();
        $('.bscm-table-container').removeClass('loading');
    }
    
    // Show image modal
    function showImageModal(imageUrl, productTitle) {
        $('#bscm-modal-image').attr('src', imageUrl).attr('alt', productTitle);
        $('#bscm-modal-title').text(productTitle);
        $('#bscm-image-modal').fadeIn(300);
        $('body').addClass('bscm-modal-open');
    }
    
    // Hide image modal
    function hideImageModal() {
        $('#bscm-image-modal').fadeOut(300);
        $('body').removeClass('bscm-modal-open');
    }
    
    // Initialize the plugin
    initBSCM();
}); 