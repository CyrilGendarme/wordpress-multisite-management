<?php
function set_prices_for_all_products(){
    
    $base_price = 40;
    
    $special_prices = array(
        "Belgae Original" => 35,
    );
    
    $sites = get_sites();
        
        
    foreach ($sites as $site) {
        
        // only  client-displayed site
        if ($site->blogname === 'ImageHolder' || $site->blog_id == get_current_blog_id()) {
            continue;
        }
        
        // // TODO Test debug : only base site
        // if (! $site->blog_id == get_current_blog_id()) {
        //     continue;
        // }
    
        switch_to_blog($site->blog_id);
        
        $args = array(
            'limit' => -1, // -1 retrieves all products
        );
        $products = wc_get_products($args);
        
        
        foreach ($products as $product) {
            $product_id = $product->get_id();
            
            // Check if special price applies
            $product_name = $product->get_name();
            if (array_key_exists($product_name, $special_prices)) {
                // Do foo - you can define what "foo" does here
                $price = $special_prices[$product_name]; // Set the price to the special price for this product
            }
            else {
                $price = $base_price;
            }

            
            // Check if the product is a variable product
            if ($product->is_type('variable')) {
                // Get variations of the product
                $variations = $product->get_children(); // Get the IDs of variations
    
                // Loop through each variation
                foreach ($variations as $variation_id) {
                    // Check if the variation ID is valid
                    if (!$variation_id || !get_post($variation_id)) {
                        error_log("Invalid variation ID for product ID $product_id: $variation_id");
                        continue; // Skip invalid variation IDs
                    }
    
                    try {
                        $variation = new WC_Product_Variation($variation_id);
                        $variation->set_regular_price($price);
                        $variation->set_sale_price($price); // Optional: set sale price if desired
                        $variation->save(); // Save the changes
                        error_log("Updated price for variation ID $variation_id to $price.");
                    } catch (Exception $e) {
                        error_log("Error updating variation ID $variation_id: " . $e->getMessage());
                    }
                }
            } else {
                // If it's a simple product, set its price directly
                try {
                    $product->set_regular_price($price);
                    $product->set_sale_price($price); // Optional: set sale price if desired
                    $product->save(); // Save the changes
                    error_log("Updated price for product ID $product_id to $price.");
                } catch (Exception $e) {
                    error_log("Error updating product ID $product_id: " . $e->getMessage());
                }
            }
        }
       // // Switch back to the main site
        restore_current_blog();
    }
}

?>