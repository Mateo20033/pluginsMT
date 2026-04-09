<?php
defined('ABSPATH') || exit;

class CG_Vendor_Manager {

    /**
     * Busca vendedores Dokan por nombre o tienda.
     */
    public static function search(string $query): array {
        $args = [
            'role__in'   => ['seller', 'vendor', 'administrator'],
            'search'     => '*' . sanitize_text_field($query) . '*',
            'search_columns' => ['user_login', 'user_email', 'display_name'],
            'number'     => 20,
        ];
        $users  = get_users($args);
        $result = [];

        foreach ($users as $user) {
            $store_info = function_exists('dokan_get_store_info') ? dokan_get_store_info($user->ID) : [];
            $store_name = $store_info['store_name'] ?? $user->display_name;
            $result[]   = [
                'id'         => $user->ID,
                'name'       => $user->display_name,
                'email'      => $user->user_email,
                'store_name' => $store_name,
                'avatar'     => get_avatar_url($user->ID, ['size' => 40]),
            ];
        }
        return $result;
    }

    /**
     * Crea un nuevo vendedor Dokan con su tienda.
     */
    public static function create(array $data): int|\WP_Error {
        $email = sanitize_email($data['email'] ?? '');
        $name  = sanitize_text_field($data['name'] ?? '');
        $store = sanitize_text_field($data['store_name'] ?? $name);
        $slug  = sanitize_title($data['store_slug'] ?? $store);
        $desc  = sanitize_textarea_field($data['store_desc'] ?? '');

        if (!$email || !$name) {
            return new \WP_Error('missing_fields', 'Nombre y email son requeridos.');
        }

        if (email_exists($email)) {
            $user = get_user_by('email', $email);
            if (!$user) return new \WP_Error('user_error', 'Error al obtener usuario existente.');
            return (int) $user->ID;
        }

        $password = wp_generate_password(12, false);
        $user_id  = wp_create_user(
            sanitize_user($slug . '_' . time()),
            $password,
            $email
        );

        if (is_wp_error($user_id)) return $user_id;

        wp_update_user(['ID' => $user_id, 'display_name' => $name, 'role' => 'seller']);

        // Registrar tienda en Dokan
        $store_data = [
            'store_name'  => $store,
            'social'      => [],
            'payment'     => [],
            'phone'       => '',
            'show_email'  => 'no',
            'address'     => [],
            'location'    => '',
            'banner'      => 0,
            'icon'        => 0,
            'gravatar'    => 0,
            'show_more_ptab' => 'yes',
            'store_ppp'   => 10,
            'enabled_tnc_vendor' => 'off',
            'store_description'  => $desc,
            'biographie'  => $desc,
            'store_slug'  => $slug,
        ];

        update_user_meta($user_id, 'dokan_profile_settings', $store_data);
        update_user_meta($user_id, 'dokan_store_name', $store);
        update_user_meta($user_id, 'dokan_enable_selling', 'yes');

        // Notificar al vendedor (opcional)
        wp_new_user_notification($user_id, null, 'both');

        return $user_id;
    }
}
