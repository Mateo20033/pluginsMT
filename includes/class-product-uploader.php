<?php
defined('ABSPATH') || exit;

class CG_Product_Uploader {

    /**
     * Crea un producto WooCommerce (simple o booking) y lo asigna al vendedor.
     */
    public static function create(array $data, int $vendor_id): int|\WP_Error {
        if (!function_exists('wc_get_product')) {
            return new \WP_Error('no_woo', 'WooCommerce no está activo.');
        }

        $pub_type = sanitize_key($data['publication_type'] ?? 'producto');

        if ($pub_type === 'servicio') {
            return self::create_booking($data, $vendor_id);
        }

        return self::create_simple($data, $vendor_id);
    }

    /* ────────────────────────────────────────────
     * PRODUCTO SIMPLE
     * ─────────────────────────────────────────── */
    private static function create_simple(array $data, int $vendor_id): int|\WP_Error {
        $title  = sanitize_text_field($data['title'] ?? '');
        $price  = (float) ($data['price'] ?? 0);
        $sale   = isset($data['sale_price']) && $data['sale_price'] !== '' ? (float) $data['sale_price'] : '';
        $desc   = wp_kses_post($data['description'] ?? '');
        $short  = wp_kses_post($data['short_description'] ?? '');
        $type   = sanitize_key($data['type'] ?? 'simple');
        $tags   = sanitize_text_field($data['tags'] ?? '');
        $brand  = sanitize_text_field($data['brand'] ?? '');
        $cat_id = (int) ($data['category_id'] ?? 0);

        if (!$title) return new \WP_Error('no_title', 'El nombre del producto es requerido.');

        $product = new \WC_Product_Simple();
        $product->set_virtual($type === 'virtual');
        $product->set_downloadable($type === 'downloadable');
        $product->set_name($title);
        $product->set_status('publish');
        $product->set_description($desc);
        $product->set_short_description($short);
        $product->set_regular_price((string) $price);
        if ($sale !== '') $product->set_sale_price((string) $sale);
        if ($cat_id) $product->set_category_ids([$cat_id]);

        $product_id = $product->save();
        if (!$product_id) return new \WP_Error('save_error', 'Error al guardar el producto.');

        self::assign_vendor($product_id, $vendor_id, $data);

        if ($tags) {
            wp_set_object_terms($product_id, array_map('trim', explode(',', $tags)), 'product_tag');
        }
        if ($brand) {
            update_post_meta($product_id, '_woosea_brand', $brand);
            wp_set_object_terms($product_id, [$brand], 'product_brand', true);
        }

        return $product_id;
    }

    /* ────────────────────────────────────────────
     * SERVICIO RESERVABLE (WooCommerce Bookings)
     * ─────────────────────────────────────────── */
    private static function create_booking(array $data, int $vendor_id): int|\WP_Error {

        if (!class_exists('WC_Product_Booking')) {
            return new \WP_Error('no_bookings', 'WooCommerce Bookings no está activo.');
        }

        $title      = sanitize_text_field($data['booking_title'] ?? '');
        $desc       = wp_kses_post($data['description'] ?? '');
        $short      = wp_kses_post($data['short_description'] ?? '');
        $cat_id     = (int) ($data['booking_category_id'] ?? 0);
        $tags       = sanitize_text_field($data['booking_tags'] ?? '');
        $duration   = max(1, (int) ($data['booking_duration'] ?? 1));
        $dur_type   = sanitize_key($data['booking_duration_type'] ?? 'hour');
        $dur_unit   = sanitize_key($data['booking_duration_unit'] ?? 'fixed');
        $base_cost  = (float) ($data['booking_base_cost'] ?? 0);
        $per_person = (float) ($data['booking_cost_per_person'] ?? 0);
        $has_p      = $per_person > 0;
        $min_p      = max(1, (int) ($data['booking_min_persons'] ?? 1));
        $max_p      = max(1, (int) ($data['booking_max_persons'] ?? 10));
        $qty        = max(1, (int) ($data['booking_qty'] ?? 1));
        $min_date   = max(0, (int) ($data['booking_min_date'] ?? 0));
        $max_date   = max(1, (int) ($data['booking_max_date'] ?? 365));
        $confirm    = ($data['booking_requires_confirmation'] ?? 'no') === 'yes' ? 'yes' : 'no';
        $can_cancel = ($data['booking_can_cancel'] ?? 'yes') === 'yes' ? 'yes' : 'no';
        $avail_days = array_map('intval', (array) ($data['booking_available_days'] ?? [1,2,3,4,5,6,7]));

        if (!$title) return new \WP_Error('no_title', 'El nombre del servicio es requerido.');

        $availability = self::build_availability($avail_days);

        /* ── Crear el post con el flag para forzar tipo booking vía wp_after_insert_post ── */
        $product_id = wp_insert_post([
            'post_title'   => $title,
            'post_content' => $desc,
            'post_excerpt' => $short,
            'post_status'  => 'publish',
            'post_type'    => 'product',
            'post_author'  => $vendor_id,
            'meta_input'   => ['_cg_force_booking' => 'yes'],
        ], true);

        if (is_wp_error($product_id)) return $product_id;

        /* ── Intentar también con wp_set_object_terms ahora ── */
        wp_set_object_terms($product_id, 'booking', 'product_type', false);
        clean_object_term_cache($product_id, 'product_type');
        wc_delete_product_transients($product_id);

        /* ── Todos los metadatos de WooCommerce Bookings ── */
        $all_meta = [
            '_price'                                        => $base_cost,
            '_regular_price'                               => $base_cost,
            '_wc_booking_cost'                             => $base_cost,
            '_wc_booking_base_cost'                        => $base_cost,
            '_wc_booking_block_cost'                       => $base_cost,
            '_wc_booking_duration'                         => $duration,
            '_wc_booking_duration_type'                    => $dur_type,
            '_wc_booking_duration_unit'                    => $dur_unit,
            '_wc_booking_qty'                              => $qty,
            '_wc_booking_min_date'                         => $min_date,
            '_wc_booking_min_date_unit'                    => 'day',
            '_wc_booking_max_date'                         => $max_date,
            '_wc_booking_max_date_unit'                    => 'day',
            '_wc_booking_calendar_display_mode'            => 'always_visible',
            '_wc_booking_default_date_availability'        => 'available',
            '_wc_booking_apply_adjacent_buffer'            => 'no',
            '_wc_booking_requires_confirmation'            => $confirm,
            '_wc_booking_can_be_cancelled'                 => $can_cancel,
            '_wc_booking_user_can_cancel'                  => $can_cancel,
            '_wc_booking_cancel_limit'                     => 1,
            '_wc_booking_cancel_limit_unit'                => 'day',
            '_wc_booking_buffer_period'                    => 0,
            '_wc_booking_lead_time'                        => 0,
            '_wc_booking_lead_time_unit'                   => 'day',
            '_wc_booking_has_persons'                      => $has_p ? 'yes' : 'no',
            '_wc_booking_min_persons_per_booking'          => $has_p ? $min_p : 1,
            '_wc_booking_max_persons_per_booking'          => $has_p ? $max_p : 1,
            '_wc_booking_person_cost_multiplied_by_persons'=> $has_p ? 'yes' : 'no',
            '_wc_booking_cost_per_person'                  => $has_p ? $per_person : 0,
            '_wc_booking_has_resources'                    => 'no',
            '_wc_booking_resource_label'                   => '',
            '_wc_booking_availability'                     => $availability,
            '_manage_stock'                                => 'no',
            '_virtual'                                     => 'yes',
            '_downloadable'                                => 'no',
            '_sold_individually'                           => 'no',
            '_stock_status'                                => 'instock',
        ];
        foreach ($all_meta as $k => $v) {
            update_post_meta($product_id, $k, $v);
        }

        /* ── Categorías y etiquetas ── */
        if ($cat_id) wp_set_post_terms($product_id, [$cat_id], 'product_cat', false);
        if ($tags) {
            $tl = array_filter(array_map('trim', explode(',', $tags)));
            if ($tl) wp_set_post_terms($product_id, $tl, 'product_tag', false);
        }

        /* ── Vendedor Dokan ── */
        self::assign_vendor($product_id, $vendor_id, $data);

        /* ── Flush ── */
        wc_delete_product_transients($product_id);
        clean_post_cache($product_id);

        return $product_id;
    }

    private static function build_availability(array $available_days): array {
        $blocked = [];
        for ($i = 1; $i <= 7; $i++) {
            if (!in_array($i, $available_days, true)) {
                $blocked[] = ['type'=>'weekday','weekday'=>(string)$i,'from'=>'','to'=>'','bookable'=>'no','priority'=>10];
            }
        }
        return $blocked;
    }

    /**
     * Asigna el vendedor Dokan y metas de geolocalización al producto.
     */
    private static function assign_vendor(int $product_id, int $vendor_id, array $data): void {
        // Sobrescribir post_author
        wp_update_post(['ID' => $product_id, 'post_author' => $vendor_id]);

        // Metadatos obligatorios Dokan
        update_post_meta($product_id, '_dokan_vendor_id', $vendor_id);

        // Geo del producto (si se envió lat/lng)
        $lat = (float) ($data['lat'] ?? 0);
        $lng = (float) ($data['lng'] ?? 0);
        if ($lat && $lng) {
            update_post_meta($product_id, 'dokan_geo_latitude',  $lat);
            update_post_meta($product_id, 'dokan_geo_longitude', $lng);
            update_post_meta($product_id, 'dokan_geo_address',   sanitize_text_field($data['store_address']['street_1'] ?? ''));
            update_post_meta($product_id, 'dokan_geo_public',    1);
        }
    }

    /**
     * Actualiza la dirección / ubicación de la tienda Dokan del vendedor.
     */
    public static function update_store_location(int $vendor_id, array $address_data, float $lat, float $lng): void {
        $profile = get_user_meta($vendor_id, 'dokan_profile_settings', true);
        if (!is_array($profile)) $profile = [];

        $profile['address'] = [
            'street_1' => sanitize_text_field($address_data['street_1'] ?? ''),
            'street_2' => sanitize_text_field($address_data['street_2'] ?? ''),
            'city'     => sanitize_text_field($address_data['city'] ?? ''),
            'state'    => sanitize_text_field($address_data['state'] ?? ''),
            'country'  => sanitize_text_field($address_data['country'] ?? 'CO'),
            'zip'      => sanitize_text_field($address_data['zip'] ?? ''),
        ];

        if ($lat && $lng) {
            $profile['location']  = $lat . ',' . $lng;
            $profile['dokan_geo_latitude']  = $lat;
            $profile['dokan_geo_longitude'] = $lng;
        }

        update_user_meta($vendor_id, 'dokan_profile_settings', $profile);

        // También actualizar meta directa de dirección billing (WooCommerce)
        update_user_meta($vendor_id, 'billing_address_1', $profile['address']['street_1']);
        update_user_meta($vendor_id, 'billing_city',      $profile['address']['city']);
        update_user_meta($vendor_id, 'billing_state',     $profile['address']['state']);
        update_user_meta($vendor_id, 'billing_country',   $profile['address']['country']);
        update_user_meta($vendor_id, 'billing_postcode',  $profile['address']['zip']);
    }

    /**
     * Sube imágenes a la Media Library y las asigna al producto.
     */
    public static function attach_images(int $product_id, array $files): void {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $gallery_ids  = [];
        $featured_set = false;

        foreach ($files as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK) continue;

            $upload = wp_handle_upload($file, ['test_form' => false]);
            if (isset($upload['error'])) continue;

            $attach_id = wp_insert_attachment([
                'post_mime_type' => $upload['type'],
                'post_title'     => sanitize_file_name($file['name']),
                'post_status'    => 'inherit',
            ], $upload['file'], $product_id);

            if (!$attach_id) continue;

            wp_update_attachment_metadata($attach_id, wp_generate_attachment_metadata($attach_id, $upload['file']));

            if (!$featured_set) {
                set_post_thumbnail($product_id, $attach_id);
                $featured_set = true;
            } else {
                $gallery_ids[] = $attach_id;
            }
        }

        if ($gallery_ids) {
            update_post_meta($product_id, '_product_image_gallery', implode(',', $gallery_ids));
        }
    }
}
