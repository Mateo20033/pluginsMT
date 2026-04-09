<?php
defined('ABSPATH') || exit;

/**
 * API REST de consulta — solo lectura, protegida por API Key.
 *
 * Endpoints:
 *   GET /wp-json/conecta-gestor/v1/vitrina?email=X        → info de vitrina por email
 *   GET /wp-json/conecta-gestor/v1/vitrina?identificacion=X → info de vitrina por cédula/NIT
 *   GET /wp-json/conecta-gestor/v1/vitrina/{id}           → info de vitrina por ID de vendedor
 *   GET /wp-json/conecta-gestor/v1/vitrina/{id}/productos → productos de una vitrina
 *
 * Autenticación: Header  X-CG-API-Key: {clave}
 *   La clave se genera en WP Admin → Ajustes → Conecta Gestor API
 */
class CG_Rest_Api {

    const NAMESPACE = 'conecta-gestor/v1';
    const OPTION_KEY = 'cg_api_key';

    public static function init(): void {
        add_action('rest_api_init', [self::class, 'register_routes']);
        add_action('admin_menu',   [self::class, 'admin_page']);
        add_action('admin_init',   [self::class, 'handle_key_actions']);
    }

    /* ── RUTAS ─────────────────────────────────────────── */
    public static function register_routes(): void {

        // GET /vitrina  (query params: email, identificacion)
        register_rest_route(self::NAMESPACE, '/vitrina', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'get_vitrina_by_query'],
            'permission_callback' => [self::class, 'check_api_key'],
            'args'                => [
                'email'          => ['sanitize_callback' => 'sanitize_email'],
                'identificacion' => ['sanitize_callback' => 'sanitize_text_field'],
            ],
        ]);

        // GET /vitrina/{id}
        register_rest_route(self::NAMESPACE, '/vitrina/(?P<id>\d+)', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'get_vitrina_by_id'],
            'permission_callback' => [self::class, 'check_api_key'],
            'args'                => [
                'id' => ['validate_callback' => fn($v) => is_numeric($v)],
            ],
        ]);

        // GET /vitrina/{id}/productos
        register_rest_route(self::NAMESPACE, '/vitrina/(?P<id>\d+)/productos', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'get_vitrina_productos'],
            'permission_callback' => [self::class, 'check_api_key'],
            'args'                => [
                'id'       => ['validate_callback' => fn($v) => is_numeric($v)],
                'per_page' => ['default' => 20, 'sanitize_callback' => 'absint'],
                'page'     => ['default' => 1,  'sanitize_callback' => 'absint'],
            ],
        ]);
    }

    /* ── AUTENTICACIÓN ─────────────────────────────────── */
    public static function check_api_key(\WP_REST_Request $request): bool|\WP_Error {
        $stored_key = get_option(self::OPTION_KEY, '');
        if (!$stored_key) {
            return new \WP_Error('no_api_key', 'API Key no configurada en el servidor.', ['status' => 500]);
        }
        $provided = $request->get_header('X-CG-API-Key')
                 ?? $request->get_param('api_key')
                 ?? '';

        if (!hash_equals($stored_key, $provided)) {
            return new \WP_Error('unauthorized', 'API Key inválida o ausente.', ['status' => 401]);
        }
        return true;
    }

    /* ── ENDPOINTS ─────────────────────────────────────── */

    /** Buscar vitrina por email, identificacion o username */
    public static function get_vitrina_by_query(\WP_REST_Request $req): \WP_REST_Response|\WP_Error {
        $email  = $req->get_param('email');
        $cedula = $req->get_param('identificacion');

        if (!$email && !$cedula) {
            return new \WP_Error('missing_param', 'Debes proporcionar email o identificacion.', ['status' => 400]);
        }

        $user = null;

        if ($email) {
            $user = get_user_by('email', $email);
        } elseif ($cedula) {
            // 1. Buscar por login (username = cédula en este sistema)
            $user = get_user_by('login', $cedula);

            // 2. Si no, buscar en meta billing_company (NIT)
            if (!$user) {
                $users = get_users(['meta_key' => 'billing_company', 'meta_value' => $cedula, 'number' => 1]);
                if (!empty($users)) $user = $users[0];
            }

            // 3. Si no, buscar en meta custom 'cedula'
            if (!$user) {
                $users = get_users(['meta_key' => 'cedula', 'meta_value' => $cedula, 'number' => 1]);
                if (!empty($users)) $user = $users[0];
            }
        }

        if (!$user) {
            return new \WP_Error('not_found', 'No se encontró ninguna vitrina con esos datos.', ['status' => 404]);
        }

        return rest_ensure_response(self::format_vitrina($user));
    }

    /** Obtener vitrina por ID de vendedor */
    public static function get_vitrina_by_id(\WP_REST_Request $req): \WP_REST_Response|\WP_Error {
        $user = get_user_by('id', (int) $req->get_param('id'));
        if (!$user) {
            return new \WP_Error('not_found', 'Vitrina no encontrada.', ['status' => 404]);
        }
        return rest_ensure_response(self::format_vitrina($user));
    }

    /** Obtener productos de una vitrina */
    public static function get_vitrina_productos(\WP_REST_Request $req): \WP_REST_Response|\WP_Error {
        $vendor_id = (int) $req->get_param('id');
        $per_page  = min(50, $req->get_param('per_page'));
        $page      = $req->get_param('page');

        $user = get_user_by('id', $vendor_id);
        if (!$user) {
            return new \WP_Error('not_found', 'Vitrina no encontrada.', ['status' => 404]);
        }

        $query = new \WP_Query([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'author'         => $vendor_id,
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'meta_query'     => [
                [
                    'key'   => '_dokan_vendor_id',
                    'value' => $vendor_id,
                    'compare' => '=',
                ],
            ],
        ]);

        $products = [];
        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if (!$product) continue;

            $image_id  = $product->get_image_id();
            $image_url = $image_id ? wp_get_attachment_url($image_id) : wc_placeholder_img_src();

            $products[] = [
                'id'              => $product->get_id(),
                'nombre'          => $product->get_name(),
                'descripcion'     => wp_strip_all_tags($product->get_short_description()),
                'tipo'            => $product->get_type(),
                'precio'          => $product->get_regular_price(),
                'precio_oferta'   => $product->get_sale_price() ?: null,
                'moneda'          => get_woocommerce_currency(),
                'imagen'          => $image_url,
                'categorias'      => wp_list_pluck(
                    get_the_terms($post->ID, 'product_cat') ?: [],
                    'name'
                ),
                'etiquetas'       => wp_list_pluck(
                    get_the_terms($post->ID, 'product_tag') ?: [],
                    'name'
                ),
                'url'             => get_permalink($post->ID),
                'fecha_creacion'  => $post->post_date,
            ];
        }

        return rest_ensure_response([
            'vitrina_id'  => $vendor_id,
            'total'       => (int) $query->found_posts,
            'paginas'     => (int) $query->max_num_pages,
            'pagina'      => $page,
            'productos'   => $products,
        ]);
    }

    /* ── FORMATO VITRINA ───────────────────────────────── */
    private static function format_vitrina(\WP_User $user): array {
        $profile     = get_user_meta($user->ID, 'dokan_profile_settings', true) ?: [];
        $store_name  = get_user_meta($user->ID, 'dokan_store_name', true)
                    ?: ($profile['store_name'] ?? $user->display_name);
        $address     = $profile['address'] ?? [];
        $location    = $profile['location'] ?? '';

        // Contar productos publicados
        $product_count = count_user_posts($user->ID, 'product');

        return [
            'id'             => $user->ID,
            'nombre'         => $user->display_name,
            'email'          => $user->user_email,
            'vitrina'        => [
                'nombre'     => $store_name,
                'url'        => function_exists('dokan_get_store_url') ? dokan_get_store_url($user->ID) : '',
                'descripcion'=> wp_strip_all_tags($profile['store_description'] ?? ''),
                'telefono'   => $profile['phone'] ?? get_user_meta($user->ID, 'billing_phone', true),
                'direccion'  => [
                    'calle'      => $address['street_1'] ?? get_user_meta($user->ID, 'billing_address_1', true),
                    'ciudad'     => $address['city']     ?? get_user_meta($user->ID, 'billing_city', true),
                    'estado'     => $address['state']    ?? get_user_meta($user->ID, 'billing_state', true),
                    'pais'       => $address['country']  ?? get_user_meta($user->ID, 'billing_country', true),
                    'codigo_postal' => $address['zip']   ?? get_user_meta($user->ID, 'billing_postcode', true),
                ],
                'coordenadas'=> $location ? array_combine(['lat','lng'], explode(',', $location) + ['','']) : null,
            ],
            'total_productos' => (int) $product_count,
            'activo'          => get_user_meta($user->ID, 'dokan_enable_selling', true) === 'yes',
            'registro'        => $user->user_registered,
        ];
    }

    /* ── ADMIN PAGE ────────────────────────────────────── */
    public static function admin_page(): void {
        add_options_page(
            'Conecta Gestor API',
            'Conecta Gestor API',
            'manage_options',
            'cg-api-settings',
            [self::class, 'render_admin_page']
        );
    }

    public static function handle_key_actions(): void {
        if (!isset($_POST['cg_api_action']) || !current_user_can('manage_options')) return;
        check_admin_referer('cg_api_nonce');

        if ($_POST['cg_api_action'] === 'generate') {
            update_option(self::OPTION_KEY, wp_generate_password(48, false, false));
        } elseif ($_POST['cg_api_action'] === 'revoke') {
            delete_option(self::OPTION_KEY);
        }
        wp_redirect(admin_url('options-general.php?page=cg-api-settings&updated=1'));
        exit;
    }

    public static function render_admin_page(): void {
        $key      = get_option(self::OPTION_KEY, '');
        $base_url = get_rest_url(null, self::NAMESPACE);
        ?>
        <div class="wrap">
          <h1>Conecta Gestor — API de Consulta</h1>
          <?php if (isset($_GET['updated'])): ?><div class="notice notice-success"><p>Guardado.</p></div><?php endif; ?>

          <div style="background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:20px 24px;max-width:700px;margin-top:16px">
            <h2 style="margin-top:0">API Key</h2>
            <?php if ($key): ?>
              <p>Clave activa:</p>
              <code style="display:block;padding:10px;background:#f0f0f0;border-radius:4px;font-size:13px;word-break:break-all"><?php echo esc_html($key); ?></code>
              <p style="color:#d63638;font-size:12px">⚠ Guarda esta clave en un lugar seguro. No se muestra dos veces de forma completa.</p>
              <form method="post" style="margin-top:12px">
                <?php wp_nonce_field('cg_api_nonce'); ?>
                <input type="hidden" name="cg_api_action" value="generate">
                <button class="button">Regenerar clave</button>
              </form>
              <form method="post" style="margin-top:8px">
                <?php wp_nonce_field('cg_api_nonce'); ?>
                <input type="hidden" name="cg_api_action" value="revoke">
                <button class="button button-link-delete">Revocar clave</button>
              </form>
            <?php else: ?>
              <p>No hay clave generada.</p>
              <form method="post">
                <?php wp_nonce_field('cg_api_nonce'); ?>
                <input type="hidden" name="cg_api_action" value="generate">
                <button class="button button-primary">Generar API Key</button>
              </form>
            <?php endif; ?>
          </div>

          <div style="background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:20px 24px;max-width:700px;margin-top:16px">
            <h2 style="margin-top:0">Endpoints disponibles</h2>
            <p>Todos los endpoints requieren el header: <code>X-CG-API-Key: TU_CLAVE</code></p>
            <table class="widefat striped" style="margin-top:12px">
              <thead><tr><th>Método</th><th>URL</th><th>Descripción</th></tr></thead>
              <tbody>
                <tr>
                  <td><code>GET</code></td>
                  <td><code><?php echo esc_html($base_url); ?>/vitrina?email=xxx</code></td>
                  <td>Buscar vitrina por email</td>
                </tr>
                <tr>
                  <td><code>GET</code></td>
                  <td><code><?php echo esc_html($base_url); ?>/vitrina?identificacion=xxx</code></td>
                  <td>Buscar vitrina por cédula/NIT</td>
                </tr>
                <tr>
                  <td><code>GET</code></td>
                  <td><code><?php echo esc_html($base_url); ?>/vitrina/{id}</code></td>
                  <td>Info de vitrina por ID</td>
                </tr>
                <tr>
                  <td><code>GET</code></td>
                  <td><code><?php echo esc_html($base_url); ?>/vitrina/{id}/productos</code></td>
                  <td>Productos de una vitrina (paginado)</td>
                </tr>
              </tbody>
            </table>
            <p style="margin-top:12px;font-size:12px;color:#646970">
              Parámetros opcionales en <code>/productos</code>: <code>per_page</code> (máx. 50, default 20), <code>page</code> (default 1)
            </p>
          </div>
        </div>
        <?php
    }
}
