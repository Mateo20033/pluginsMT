<?php
defined('ABSPATH') || exit;

class CG_Shortcode {

    public static function init(): void {
        add_shortcode('gestor_formulario', [self::class, 'render']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function enqueue(): void {
        global $post;
        if (!$post || !has_shortcode($post->post_content, 'gestor_formulario')) return;

        // Leaflet
        wp_enqueue_style('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4');
        wp_enqueue_script('leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', true);

        // Plugin CSS y JS
        wp_enqueue_style('cg-form', CG_URL . 'assets/form.css', [], CG_VERSION);
        wp_enqueue_script('cg-form', CG_URL . 'assets/form.js', ['leaflet'], CG_VERSION, true);

        wp_localize_script('cg-form', 'CG', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('cg_nonce'),
        ]);
    }

    public static function render(): string {
        ob_start();
        include CG_PATH . 'templates/form-page.php';
        return ob_get_clean();
    }
}
