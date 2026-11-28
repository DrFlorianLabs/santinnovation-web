<?php
/** Consented page views, aggregated by day without a visitor or page dimension. */
defined('ABSPATH') || exit;

function santinnovation_audience_table(): string {
    global $wpdb;
    return $wpdb->prefix . 'santinnovation_audience';
}

function santinnovation_audience_install(): void {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = santinnovation_audience_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$table} (
        day date NOT NULL,
        views bigint(20) unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (day)
    ) {$charset};");
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
        return;
    }
    add_option('santinnovation_audience_enabled', false, '', false);
    update_option('santinnovation_audience_schema', '1', false);
    if (!wp_next_scheduled('santinnovation_audience_cleanup')) {
        wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', 'santinnovation_audience_cleanup');
    }
}

function santinnovation_audience_deactivate(): void {
    wp_clear_scheduled_hook('santinnovation_audience_cleanup');
}

add_action('admin_init', static function (): void {
    if (current_user_can('manage_options') && get_option('santinnovation_audience_schema') !== '1') {
        santinnovation_audience_install();
    }
});

function santinnovation_audience_enabled(): bool {
    return (bool) get_option('santinnovation_audience_enabled', false)
        && get_option('santinnovation_audience_schema') === '1'
        && wp_get_environment_type() === 'production'
        && (string) get_option('blog_public') === '1';
}

function santinnovation_audience_cleanup(): void {
    if (get_option('santinnovation_audience_schema') !== '1') {
        return;
    }
    global $wpdb;
    $cutoff = current_datetime()->modify('-89 days')->format('Y-m-d');
    $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE day < %s', santinnovation_audience_table(), $cutoff));
}
add_action('santinnovation_audience_cleanup', 'santinnovation_audience_cleanup');

function santinnovation_audience_origin(string $url): string {
    $parts = wp_parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
        || !empty($parts['user']) || !empty($parts['pass'])
        || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return '';
    }
    $port = isset($parts['port']) ? (int) $parts['port'] : (strtolower($parts['scheme']) === 'https' ? 443 : 80);
    return strtolower($parts['scheme'] . '://' . $parts['host']) . ':' . $port;
}

function santinnovation_audience_record(WP_REST_Request $request) {
    if (!santinnovation_audience_enabled() || is_user_logged_in()) {
        return new WP_Error('santinnovation_audience_inactive', 'Mesure indisponible.', ['status' => 403]);
    }
    $origin = santinnovation_audience_origin($request->get_header('origin') ?? '');
    $fetch_site = $request->get_header('sec_fetch_site') ?? '';
    if ($origin === '' || $origin !== santinnovation_audience_origin(home_url('/'))
        || ($fetch_site !== '' && $fetch_site !== 'same-origin')) {
        return new WP_Error('santinnovation_audience_origin', 'Origine de requête refusée.', ['status' => 403]);
    }
    $content_type = strtolower(trim(explode(';', $request->get_header('content_type') ?? '')[0]));
    if ($content_type !== 'application/json' || strlen($request->get_body()) > 64
        || array_diff(array_keys($request->get_query_params()), ['rest_route'])) {
        return new WP_Error('santinnovation_audience_request', 'Requête invalide.', ['status' => 400]);
    }
    $body = $request->get_json_params();
    if (!is_array($body) || count($body) !== 1 || ($body['consent'] ?? null) !== true) {
        return new WP_Error('santinnovation_audience_consent', 'Accord explicite requis.', ['status' => 400]);
    }
    $agent = $request->get_header('user_agent') ?? '';
    if ($agent === '' || preg_match('/bot\b|crawler|spider|headless|slurp|lighthouse|curl|wget|python|selenium|playwright/i', $agent)) {
        return new WP_Error('santinnovation_audience_robot', 'Requête automatisée exclue.', ['status' => 403]);
    }

    global $wpdb;
    santinnovation_audience_cleanup();
    $result = $wpdb->query($wpdb->prepare(
        'INSERT INTO %i (day, views) VALUES (%s, 1) ON DUPLICATE KEY UPDATE views = views + 1',
        santinnovation_audience_table(), current_datetime()->format('Y-m-d')
    ));
    if ($result === false) {
        return new WP_Error('santinnovation_audience_storage', 'Mesure momentanément indisponible.', ['status' => 503]);
    }
    $response = new WP_REST_Response(null, 204);
    $response->header('Cache-Control', 'no-store');
    return $response;
}

add_action('rest_api_init', static function (): void {
    register_rest_route('santinnovation/v1', '/audience', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'santinnovation_audience_record',
    ]);
});

add_action('wp_enqueue_scripts', static function (): void {
    if (!santinnovation_audience_enabled() || is_user_logged_in() || is_admin()
        || is_preview() || is_404() || !(is_front_page() || is_singular(['page', 'sant_pro', 'sant_lieu']))) {
        return;
    }
    wp_enqueue_script('santinnovation-audience', plugins_url('assets/audience.js', __FILE__), ['santinnovation-consent'], '1.0.0', true);
    wp_add_inline_script('santinnovation-audience', 'window.santinnovationAudience = ' . wp_json_encode([
        'endpoint' => esc_url_raw(rest_url('santinnovation/v1/audience')),
    ]) . ';', 'before');
});

add_action('admin_menu', static function (): void {
    add_menu_page('Audience du site', 'Audience', 'edit_pages', 'santinnovation-audience', 'santinnovation_audience_page', 'dashicons-chart-bar', 23);
});

function santinnovation_audience_page(): void {
    if (!current_user_can('edit_pages')) {
        wp_die('Accès réservé aux personnes autorisées.', '', ['response' => 403]);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!current_user_can('manage_options')) {
            wp_die('Réglage réservé à l’administrateur.', '', ['response' => 403]);
        }
        check_admin_referer('santinnovation_audience_settings');
        update_option('santinnovation_audience_enabled', isset($_POST['santinnovation_audience_enabled']), false);
    }
    santinnovation_audience_cleanup();
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        'SELECT day, views FROM %i ORDER BY day DESC LIMIT 90', santinnovation_audience_table()
    ));
    if ($rows === null) {
        echo '<div class="wrap"><h1>Audience du site</h1><p>Les compteurs sont momentanément indisponibles.</p></div>';
        return;
    }
    $daily = [];
    foreach ($rows as $row) {
        $daily[$row->day] = (int) $row->views;
    }
    $today = current_datetime();
    $total = 0;
    for ($offset = 0; $offset < 30; $offset++) {
        $total += $daily[$today->modify('-' . $offset . ' days')->format('Y-m-d')] ?? 0;
    }
    echo '<div class="wrap"><h1>Audience du site</h1>';
    echo '<p>' . esc_html(santinnovation_audience_enabled() ? 'Mesure active pour les visiteurs qui l’acceptent.' : 'Mesure en pause.') . '</p>';
    echo '<h2>' . esc_html(number_format_i18n($total)) . ' vues consenties sur les 30 derniers jours</h2>';
    echo '<p>Les rechargements comptent séparément. Les visites refusant la mesure et les robots détectés sont exclus de ces totaux.</p>';
    echo '<table class="widefat striped"><thead><tr><th scope="col">Jour</th><th scope="col">Vues consenties</th></tr></thead><tbody>';
    for ($offset = 0; $offset < 30; $offset++) {
        $date = $today->modify('-' . $offset . ' days');
        echo '<tr><th scope="row">' . esc_html($date->format('d/m/Y')) . '</th><td>' . esc_html(number_format_i18n($daily[$date->format('Y-m-d')] ?? 0)) . '</td></tr>';
    }
    echo '</tbody></table><p>Les compteurs quotidiens sont conservés pendant 90 jours. La purge s’exécute chaque jour via WordPress et lors de l’utilisation de la mesure.</p>';
    if (current_user_can('manage_options')) {
        echo '<form method="post"><h2>Activation</h2>';
        wp_nonce_field('santinnovation_audience_settings');
        echo '<p><label><input type="checkbox" name="santinnovation_audience_enabled" value="1" ' . checked((bool) get_option('santinnovation_audience_enabled', false), true, false) . '> Activer la mesure des vues consenties</label></p>';
        echo '<p>La mesure reste en pause sur un environnement de préparation ou lorsque l’indexation du site est désactivée.</p>';
        submit_button('Enregistrer');
        echo '</form>';
    }
    echo '</div>';
}
