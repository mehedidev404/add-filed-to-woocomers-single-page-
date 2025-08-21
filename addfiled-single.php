add_action('woocommerce_before_add_to_cart_button', 'add_custom_image_upload_field');

function add_custom_image_upload_field() {
    echo '<div class="custom-image-upload" style="margin: 20px 0;">
        <label for="custom_image"><strong>Upload Your Custom Image:</strong></label><br>
        <input type="file" name="custom_image" id="custom_image" accept="image/*" style="margin-top: 10px;" required />
        <p><small>Allowed formats: JPG, PNG, GIF (Max: 5MB)</small></p>
    </div>';
}

// 2. Handle file upload using WordPress media functions
add_filter('woocommerce_add_cart_item_data', 'save_custom_image_to_media_library', 10, 3);

function save_custom_image_to_media_library($cart_item_data, $product_id, $variation_id) {
    if (isset($_FILES['custom_image']) && !empty($_FILES['custom_image']['name'])) {
        
        // Include WordPress file handling functions
        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }
        if (!function_exists('wp_generate_attachment_metadata')) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
        }
        if (!function_exists('media_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/media.php');
        }
        
        // Validate file type and size
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['custom_image']['type'], $allowed_types)) {
            wc_add_notice('Please upload a valid image file (JPG, PNG, GIF)', 'error');
            return $cart_item_data;
        }
        
        if ($_FILES['custom_image']['size'] > $max_size) {
            wc_add_notice('Image file is too large. Maximum size is 5MB', 'error');
            return $cart_item_data;
        }
        
        // Upload file to WordPress media library
        $upload_overrides = array(
            'test_form' => false,
            'test_size' => true,
        );
        
        $uploaded_file = wp_handle_upload($_FILES['custom_image'], $upload_overrides);
        
        if ($uploaded_file && !isset($uploaded_file['error'])) {
            // Create attachment post
            $attachment = array(
                'guid' => $uploaded_file['url'],
                'post_mime_type' => $uploaded_file['type'],
                'post_title' => 'Custom Product Image - ' . sanitize_file_name($_FILES['custom_image']['name']),
                'post_content' => '',
                'post_status' => 'inherit'
            );
            
            // Insert attachment into media library
            $attach_id = wp_insert_attachment($attachment, $uploaded_file['file']);
            
            if ($attach_id) {
                // Generate metadata for attachment
                $attach_data = wp_generate_attachment_metadata($attach_id, $uploaded_file['file']);
                wp_update_attachment_metadata($attach_id, $attach_data);
                
                // Save attachment data to cart
                $cart_item_data['custom_image_id'] = $attach_id;
                $cart_item_data['custom_image_url'] = wp_get_attachment_url($attach_id);
                $cart_item_data['custom_image_name'] = $_FILES['custom_image']['name'];
                
                // Add success message
                wc_add_notice('Image uploaded successfully!', 'success');
            }
        } else {
            wc_add_notice('Upload failed: ' . $uploaded_file['error'], 'error');
        }
    }
    
    return $cart_item_data;
}

add_filter('woocommerce_get_item_data', 'display_custom_image_in_cart', 10, 2);

function display_custom_image_in_cart($item_data, $cart_item) {
    if (isset($cart_item['custom_image_url'])) {
        $image_html = '<img src="' . esc_url($cart_item['custom_image_url']) . '" style="width:60px;height:60px;object-fit:cover;border-radius:4px;" alt="Custom Image" />';
        
        $item_data[] = array(
            'name' => 'Custom Image',
            'value' => $image_html,
            'display' => $image_html,
        );
    }
    return $item_data;
}


add_action('woocommerce_checkout_create_order_line_item', 'save_custom_image_to_order', 10, 4);

function save_custom_image_to_order($item, $cart_item_key, $values, $order) {
    if (isset($values['custom_image_id']) && isset($values['custom_image_url'])) {
        $item->add_meta_data('Custom Image ID', $values['custom_image_id']);
        $item->add_meta_data('Custom Image URL', $values['custom_image_url']);
        $item->add_meta_data('Custom Image Name', $values['custom_image_name']);
    }
}


add_action('woocommerce_admin_order_item_headers', 'add_custom_image_column_header');
add_action('woocommerce_admin_order_item_values', 'add_custom_image_column_content', 10, 3);

function add_custom_image_column_header() {
    echo '<th>Custom Image</th>';
}

function add_custom_image_column_content($product, $item, $item_id) {
    $custom_image_url = $item->get_meta('Custom Image URL');
    if ($custom_image_url) {
        echo '<td><img src="' . esc_url($custom_image_url) . '" style="width:50px;height:50px;object-fit:cover;" /></td>';
    } else {
        echo '<td>-</td>';
    }
}

// 6. Add some basic styling
add_action('wp_head', 'custom_image_upload_styles');

function custom_image_upload_styles() {
    if (is_product()) {
        echo '<style>
            .custom-image-upload {
                border: 1px solid #ddd;
                padding: 15px;
                border-radius: 5px;
                background: #f9f9f9;
            }
            .custom-image-upload input[type="file"] {
                width: 100%;
                padding: 8px;
                border: 1px solid #ccc;
                border-radius: 3px;
            }
        </style>';
    }
}
