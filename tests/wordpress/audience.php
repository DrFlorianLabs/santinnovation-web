<?php
/** Run after recette.php in its isolated synthetic WordPress installation. */
require_once '/wordpress/wp-load.php';
if (!function_exists('santinnovation_audience_record') || santinnovation_setting('nomCourt') !== 'MSP fictive') {
    throw new RuntimeException('La base synthétique de recette est requise.');
}

$audience_checks = [];
function sant_audience_check(bool $condition, string $label): void {
    global $audience_checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $audience_checks[] = $label;
}

function sant_audience_request(array $body = ['consent' => true]): WP_REST_Request {
    $request = new WP_REST_Request('POST', '/santinnovation/v1/audience');
    $request->set_header('Content-Type', 'application/json');
    $request->set_header('Origin', home_url('/'));
    $request->set_header('Sec-Fetch-Site', 'same-origin');
    $request->set_header('User-Agent', 'Mozilla/5.0 Synthetic Browser');
    $request->set_body(wp_json_encode($body));
    return $request;
}

function sant_audience_denied(callable $callback): bool {
    $handler = static function (): Closure {
        return static function (): void { throw new RuntimeException('audience-forbidden'); };
    };
    add_filter('wp_die_handler', $handler);
    try {
        $callback();
        return false;
    } catch (RuntimeException $error) {
        return $error->getMessage() === 'audience-forbidden';
    } finally {
        remove_filter('wp_die_handler', $handler);
    }
}

$saved_enabled = get_option('santinnovation_audience_enabled', false);
$saved_public = get_option('blog_public');
$saved_user = get_current_user_id();
$saved_post = $_POST;
$saved_request = $_REQUEST;
$saved_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$saved_query = $GLOBALS['wp_query'];
global $wpdb;
$table = santinnovation_audience_table();

try {
    santinnovation_audience_install();
    $columns = $wpdb->get_col($wpdb->prepare('DESCRIBE %i', $table));
    sant_audience_check($columns === ['day', 'views'], 'Stockage limité au jour et au compteur');
    update_option('santinnovation_audience_enabled', false);
    wp_set_current_user(0);
    sant_audience_check(is_wp_error(santinnovation_audience_record(sant_audience_request())), 'Mesure désactivée par défaut');
    update_option('santinnovation_audience_enabled', true);
    update_option('blog_public', 0);
    sant_audience_check(!santinnovation_audience_enabled(), 'Site non indexable silencieux');
    update_option('blog_public', 1);
    sant_audience_check(santinnovation_audience_enabled(), 'Activation explicite en production');

    $home = get_page_by_path('accueil', OBJECT, 'page');
    $GLOBALS['wp_query'] = new WP_Query(['page_id' => $home->ID]);
    do_action('wp_enqueue_scripts');
    sant_audience_check(wp_script_is('santinnovation-audience', 'enqueued'), 'Collecteur chargé sur une page publique active');
    wp_dequeue_script('santinnovation-audience');
    wp_set_current_user(1);
    do_action('wp_enqueue_scripts');
    sant_audience_check(!wp_script_is('santinnovation-audience', 'enqueued'), 'Collecteur absent pour une personne connectée');
    wp_set_current_user(0);
    $GLOBALS['wp_query'] = new WP_Query(['page_id' => $home->ID, 'preview' => true]);
    do_action('wp_enqueue_scripts');
    sant_audience_check(!wp_script_is('santinnovation-audience', 'enqueued'), 'Collecteur absent des aperçus');
    $GLOBALS['wp_query'] = $saved_query;

    wp_set_current_user(1);
    sant_audience_check(is_wp_error(santinnovation_audience_record(sant_audience_request())), 'Trafic authentifié exclu');
    wp_set_current_user(0);
    sant_audience_check(is_wp_error(santinnovation_audience_record(sant_audience_request(['consent' => false]))), 'Refus sans comptage');
    sant_audience_check(is_wp_error(santinnovation_audience_record(sant_audience_request([]))), 'Accord absent refusé');
    sant_audience_check(is_wp_error(santinnovation_audience_record(sant_audience_request(['consent' => true, 'page' => 'synthetic-extra']))), 'Charge utile supplémentaire refusée');

    $request = sant_audience_request();
    $request->set_header('Origin', 'https://external.example.invalid');
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Origine extérieure refusée');
    $header_checks_before = (int) $wpdb->get_var($wpdb->prepare('SELECT SUM(views) FROM %i', $table));
    $request = sant_audience_request();
    $request->set_header('Origin', '');
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Origine vide refusée');
    $request = sant_audience_request();
    $request->remove_header('Origin');
    $response = santinnovation_audience_record($request);
    sant_audience_check($request->get_header('Origin') === null && is_wp_error($response)
        && $response->get_error_code() === 'santinnovation_audience_origin'
        && $response->get_error_data()['status'] === 403, 'Origine absente refusée sans erreur PHP');
    $request = sant_audience_request();
    $request->set_header('Sec-Fetch-Site', 'cross-site');
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Contexte intersites refusé');
    $request = sant_audience_request();
    $request->set_header('User-Agent', 'Synthetic crawler');
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Robot détectable exclu');
    $request = sant_audience_request();
    $request->remove_header('User-Agent');
    $response = santinnovation_audience_record($request);
    sant_audience_check($request->get_header('User-Agent') === null && is_wp_error($response)
        && $response->get_error_code() === 'santinnovation_audience_robot'
        && $response->get_error_data()['status'] === 403, 'Agent utilisateur absent exclu');
    $request = sant_audience_request();
    $request->set_header('User-Agent', '');
    $response = santinnovation_audience_record($request);
    sant_audience_check(is_wp_error($response) && $response->get_error_code() === 'santinnovation_audience_robot', 'Agent utilisateur vide exclu');
    $request = sant_audience_request();
    $request->set_query_params(['synthetic' => 'extra']);
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Paramètres de requête supplémentaires refusés');
    $request = sant_audience_request();
    $request->set_body(str_repeat(' ', 65));
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Taille de requête bornée');
    $request = sant_audience_request();
    $request->set_header('Content-Type', 'text/plain');
    sant_audience_check(is_wp_error(santinnovation_audience_record($request)), 'Format JSON obligatoire');
    $request = sant_audience_request();
    $request->remove_header('Content-Type');
    $response = santinnovation_audience_record($request);
    sant_audience_check($request->get_header('Content-Type') === null && is_wp_error($response)
        && $response->get_error_code() === 'santinnovation_audience_request'
        && $response->get_error_data()['status'] === 400, 'Type de contenu absent refusé sans erreur PHP');
    sant_audience_check((int) $wpdb->get_var($wpdb->prepare('SELECT SUM(views) FROM %i', $table)) === $header_checks_before, 'Requêtes refusées sans modifier les compteurs');

    $today = current_datetime()->format('Y-m-d');
    $before = (int) $wpdb->get_var($wpdb->prepare('SELECT views FROM %i WHERE day = %s', $table, $today));
    $response = santinnovation_audience_record(sant_audience_request());
    $after = (int) $wpdb->get_var($wpdb->prepare('SELECT views FROM %i WHERE day = %s', $table, $today));
    sant_audience_check($response instanceof WP_REST_Response && $response->get_status() === 204 && $after === $before + 1, 'Vue consentie agrégée atomiquement');
    santinnovation_audience_record(sant_audience_request());
    $again = (int) $wpdb->get_var($wpdb->prepare('SELECT views FROM %i WHERE day = %s', $table, $today));
    sant_audience_check($again === $after + 1, 'Deux vues conservées dans le même compteur');
    $request = sant_audience_request();
    $request->remove_header('Sec-Fetch-Site');
    $response = santinnovation_audience_record($request);
    $without_fetch_site = (int) $wpdb->get_var($wpdb->prepare('SELECT views FROM %i WHERE day = %s', $table, $today));
    sant_audience_check($request->get_header('Sec-Fetch-Site') === null && $response instanceof WP_REST_Response
        && $response->get_status() === 204 && $without_fetch_site === $again + 1, 'Même origine acceptée sans en-tête Sec-Fetch-Site optionnel');
    $get = rest_do_request(new WP_REST_Request('GET', '/santinnovation/v1/audience'));
    sant_audience_check($get->get_status() === 404, 'Lecture publique des compteurs absente');

    $expired = current_datetime()->modify('-90 days')->format('Y-m-d');
    $boundary = current_datetime()->modify('-89 days')->format('Y-m-d');
    $wpdb->query($wpdb->prepare('INSERT INTO %i (day, views) VALUES (%s, 1), (%s, 1)', $table, $expired, $boundary));
    santinnovation_audience_cleanup();
    sant_audience_check(!$wpdb->get_var($wpdb->prepare('SELECT day FROM %i WHERE day = %s', $table, $expired)), 'Purge au-delà de 90 jours');
    sant_audience_check($wpdb->get_var($wpdb->prepare('SELECT day FROM %i WHERE day = %s', $table, $boundary)) === $boundary, 'Borne de conservation conservée');

    $editor = get_user_by('login', 'coordination-recette');
    wp_set_current_user($editor->ID);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    ob_start();
    santinnovation_audience_page();
    $page = ob_get_clean();
    sant_audience_check(str_contains($page, 'vues consenties') && !str_contains($page, 'name="santinnovation_audience_enabled"'), 'Consultation simple autorisée à la coordination');
    $_SERVER['REQUEST_METHOD'] = 'POST';
    sant_audience_check(sant_audience_denied('santinnovation_audience_page'), 'Activation réservée à l’administrateur');
    wp_set_current_user(0);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    sant_audience_check(sant_audience_denied('santinnovation_audience_page'), 'Consultation publique interdite');
} finally {
    update_option('santinnovation_audience_enabled', $saved_enabled);
    update_option('blog_public', $saved_public);
    wp_set_current_user($saved_user);
    $_POST = $saved_post;
    $_REQUEST = $saved_request;
    $_SERVER['REQUEST_METHOD'] = $saved_method;
    $GLOBALS['wp_query'] = $saved_query;
}
file_put_contents('/qa/audience-resultats.json', wp_json_encode(['checks' => count($audience_checks), 'passed' => $audience_checks], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
