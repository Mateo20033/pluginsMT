<?php
/**
 * Plugin Name: Conecta Gestor — Cargue de Productos
 * Description: Formulario frontend para que gestores creen tiendas Dokan y carguen productos sin iniciar sesión por cada vendedor.
 * Version: 1.0.6
 * Author: MTechnology
 * Text Domain: conecta-gestor
 */

defined('ABSPATH') || exit;

define('CG_PATH', plugin_dir_path(__FILE__));
define('CG_URL',  plugin_dir_url(__FILE__));
define('CG_VERSION', '1.1.1');

require_once CG_PATH . 'includes/class-vendor-manager.php';
require_once CG_PATH . 'includes/class-product-uploader.php';
require_once CG_PATH . 'includes/class-ajax-handler.php';
require_once CG_PATH . 'includes/class-shortcode.php';
require_once CG_PATH . 'includes/class-rest-api.php';

add_action('plugins_loaded', function () {
    CG_Ajax_Handler::init();
    CG_Shortcode::init();
    CG_Rest_Api::init();
});

/**
 * wp_after_insert_post fires LAST — después de WooCommerce, Dokan y todos los plugins.
 * Si el producto tiene el meta _cg_force_booking = yes, forzamos el tipo booking aquí.
 */
add_action('wp_after_insert_post', function (int $post_id, \WP_Post $post, bool $update) {
    if ($post->post_type !== 'product') return;
    if (get_post_meta($post_id, '_cg_force_booking', true) !== 'yes') return;

    // Asignar tipo booking
    wp_set_object_terms($post_id, 'booking', 'product_type', false);
    clean_object_term_cache($post_id, 'product_type');
    wc_delete_product_transients($post_id);
    clean_post_cache($post_id);

    // Eliminar el meta temporal
    delete_post_meta($post_id, '_cg_force_booking');
}, 9999, 3);
