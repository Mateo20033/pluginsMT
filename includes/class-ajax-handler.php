<?php
defined('ABSPATH') || exit;

class CG_Ajax_Handler {

    public static function init(): void {
        add_action('wp_ajax_cg_search_vendors',        [self::class, 'search_vendors']);
        add_action('wp_ajax_nopriv_cg_search_vendors', [self::class, 'search_vendors']);

        add_action('wp_ajax_cg_save_product',          [self::class, 'save_product']);
        add_action('wp_ajax_nopriv_cg_save_product',   [self::class, 'save_product']);

        add_action('wp_ajax_cg_get_categories',        [self::class, 'get_categories']);
        add_action('wp_ajax_nopriv_cg_get_categories', [self::class, 'get_categories']);
    }

    public static function search_vendors(): void {
        check_ajax_referer('cg_nonce', 'nonce');
        $q       = sanitize_text_field($_GET['q'] ?? '');
        $vendors = CG_Vendor_Manager::search($q);
        wp_send_json_success($vendors);
    }

    public static function get_categories(): void {
        check_ajax_referer('cg_nonce', 'nonce');
        $cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 200, 'orderby' => 'name']);
        $result = [];
        if (!is_wp_error($cats)) {
            foreach ($cats as $cat) {
                $result[] = ['id' => $cat->term_id, 'name' => $cat->name];
            }
        }
        wp_send_json_success($result);
    }

    public static function save_product(): void {
        // Capturar errores PHP y devolverlos como JSON
        set_error_handler(function($errno, $errstr) {
            wp_send_json_error(['message' => 'Error PHP: ' . $errstr . ' (código ' . $errno . ')']);
        });

        check_ajax_referer('cg_nonce', 'nonce');

        $vendor_id = (int) ($_POST['vendor_id'] ?? 0);
        if (!$vendor_id) {
            wp_send_json_error(['message' => 'Debes seleccionar un vendedor.']);
        }

        // Actualizar ubicación de tienda si el gestor lo indicó
        $change_location = !empty($_POST['change_store_location']);
        if ($change_location && !empty($_POST['store_address'])) {
            $addr = array_map('sanitize_text_field', (array) $_POST['store_address']);
            $lat  = (float) ($_POST['lat'] ?? 0);
            $lng  = (float) ($_POST['lng'] ?? 0);
            CG_Product_Uploader::update_store_location($vendor_id, $addr, $lat, $lng);
        }

        $pub_type      = sanitize_key($_POST['publication_type'] ?? 'producto');
        $has_title     = $pub_type === 'servicio'
            ? !empty(trim($_POST['booking_title'] ?? ''))
            : !empty(trim($_POST['title'] ?? ''));

        // Solo cambio de ubicación, sin producto
        if (!$has_title) {
            $msg = $change_location
                ? 'Ubicación de la tienda actualizada correctamente.'
                : 'No se realizó ningún cambio.';
            wp_send_json_success(['message' => $msg, 'product_id' => 0]);
        }

        // Crear producto o servicio
        $product_id = CG_Product_Uploader::create($_POST, $vendor_id);
        if (is_wp_error($product_id)) {
            wp_send_json_error(['message' => $product_id->get_error_message()]);
        }

        // Adjuntar imágenes
        if (!empty($_FILES['images']['name'][0])) {
            CG_Product_Uploader::attach_images($product_id, self::reorganize_files($_FILES['images']));
        }

        $label    = $pub_type === 'servicio' ? 'Servicio' : 'Producto';
        $edit_url = admin_url('post.php?post=' . $product_id . '&action=edit');
        $msg      = $label . ' guardado correctamente.';
        if ($change_location) $msg .= ' Ubicación actualizada.';

        wp_send_json_success([
            'message'    => $msg,
            'product_id' => $product_id,
            'edit_link'  => $edit_url,
            'view_link'  => get_permalink($product_id),
        ]);
    }

    private static function reorganize_files(array $files): array {
        $result = [];
        $count  = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $result[] = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];
        }
        return $result;
    }
}
