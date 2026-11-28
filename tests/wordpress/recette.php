<?php
/** End-to-end content checks. All records and accounts in this file are synthetic. */
require '/wordpress/wp-load.php';

$checks = [];
function sant_check(bool $condition, string $name): void {
    global $checks;
    if (!$condition) {
        throw new RuntimeException($name);
    }
    $checks[] = $name;
}

function sant_ajax_result(callable $callback, array $post, array $request): string {
    $saved_post = $_POST;
    $saved_request = $_REQUEST;
    $_POST = $post;
    $_REQUEST = $request;
    $die_filter = static function (): Closure {
        return static function ($message): void { throw new RuntimeException('ajax-termination:' . (string) $message); };
    };
    add_filter('wp_die_handler', $die_filter);
    add_filter('wp_die_ajax_handler', $die_filter);
    try {
        $callback();
        return '';
    } catch (RuntimeException $error) {
        return $error->getMessage();
    } finally {
        remove_filter('wp_die_handler', $die_filter);
        remove_filter('wp_die_ajax_handler', $die_filter);
        $_POST = $saved_post;
        $_REQUEST = $saved_request;
    }
}

wp_set_current_user(1);
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$activation = activate_plugin('santinnovation-contenus/santinnovation-contenus.php');
sant_check(!is_wp_error($activation), 'Extension activée');
santinnovation_register_content();
switch_theme('santinnovation');
require_once get_theme_file_path('functions.php');

$example_id = wp_insert_post([
    'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Article de recette fictif',
    'comment_status' => 'open', 'ping_status' => 'open',
], true);
sant_check(!is_wp_error($example_id) && $example_id > 0, 'Article de recette créé');
sant_check(!comments_open($example_id) && !pings_open($example_id), 'Discussions fermées sur un ancien article ouvert');
sant_check(get_default_comment_status('post') === 'closed' && get_default_comment_status('post', 'pingback') === 'closed', 'Discussions fermées pour les nouveaux articles');
wp_set_current_user(0);
$submission = wp_handle_comment_submission([
    'comment_post_ID' => $example_id, 'author' => 'Test fictif',
    'email' => 'test@example.invalid', 'comment' => 'Commentaire de recette fictif.',
]);
sant_check(is_wp_error($submission) && $submission->get_error_code() === 'comment_closed'
    && (int) get_comments(['post_id' => $example_id, 'count' => true, 'status' => 'all']) === 0,
    'Dépôt anonyme refusé sans enregistrement');
wp_set_current_user(1);
wp_update_post(['ID' => $example_id, 'post_status' => 'draft']);

$places = [
    ['id' => 'lieu-nord-fictif', 'nom' => 'Lieu nord fictif', 'adresse' => '1 voie de la Démonstration', 'codePostal' => '00000', 'ville' => 'Ville fictive', 'latitude' => 47.25, 'longitude' => 6.02, 'adresseVerifiee' => true],
    ['id' => 'lieu-sud-fictif', 'nom' => 'Lieu sud fictif', 'adresse' => '2 voie de la Démonstration', 'codePostal' => '00000', 'ville' => 'Ville fictive', 'latitude' => 47.26, 'longitude' => 6.03, 'adresseVerifiee' => true],
];
$people = [
    ['id' => 'camille-exemple', 'prenom' => 'Camille', 'nom' => 'Exemple', 'titreAffiche' => 'Camille Exemple', 'profession' => 'infirmier', 'professionLabel' => 'Infirmière et coordinatrice', 'lieux' => ['lieu-nord-fictif'], 'horairesParLieu' => [['lieu' => 'lieu-nord-fictif', 'horaires' => 'Horaires fictifs du lundi']], 'domaines' => ['Éducation thérapeutique'], 'activites' => ['Coordination'], 'bodyHtml' => '<p>Présentation synthétique.</p>'],
    ['id' => 'alex-exemple', 'prenom' => 'Alex', 'nom' => 'Exemple', 'titreAffiche' => 'Alex Exemple', 'profession' => 'kinesitherapeute', 'professionLabel' => 'Kinésithérapeute', 'lieux' => ['lieu-sud-fictif'], 'horairesParLieu' => [], 'domaines' => ['Main'], 'activites' => [], 'bodyHtml' => '<p>Contenu fictif de recette.</p>'],
];
$pages = [];
foreach (['accueil', 'equipe', 'lieux', 'projet-de-sante', 'contact', 'prendre-rendez-vous', 'informations-pratiques', 'mentions-legales', 'confidentialite', 'accessibilite'] as $id) {
    $pages[] = ['id' => $id, 'titre' => $id === 'accueil' ? 'Maison de santé de démonstration' : ucfirst(str_replace('-', ' ', $id)), 'resume' => 'Présentation synthétique pour la recette.', 'bodyHtml' => '<p>Texte fictif, sans donnée de santé.</p>'];
}
$bundle = ['schemaVersion' => 1, 'content' => [
    'professionnels' => $people, 'lieux' => $places, 'pages' => $pages,
    'actualites' => [], 'activites' => [], 'innovations' => [], 'partenaires' => [],
    'site' => ['nom' => 'MSP fictive de recette', 'nomCourt' => 'MSP fictive', 'baseline' => 'Soins coordonnés', 'description' => 'Site de démonstration synthétique.', 'ville' => 'Ville fictive', 'contactsVerifies' => false, 'contact' => ['general' => '', 'secretariat' => '', 'coordination' => ''], 'telephone' => '', 'adresse' => '', 'horaires' => ''],
    'doctolib' => ['etablissement' => 'https://www.doctolib.fr/maison-de-sante/ville-exemple/structure-fictive'],
]];

$result = santinnovation_import_content($bundle);
sant_check($result['created'] === count($pages) + count($people) + count($places), 'Import des fiches en brouillons');
$managed = get_posts(['post_type' => ['sant_pro', 'sant_lieu', 'page'], 'post_status' => 'any', 'posts_per_page' => -1, 'meta_key' => '_santinnovation_source_id']);
sant_check(count(array_filter($managed, static fn($post) => $post->post_status !== 'draft')) === 0, 'Import sans publication implicite');
$camille = get_page_by_path('camille-exemple', OBJECT, 'sant_pro');
$north = get_page_by_path('lieu-nord-fictif', OBJECT, 'sant_lieu');
$south = get_page_by_path('lieu-sud-fictif', OBJECT, 'sant_lieu');
sant_check(santinnovation_meta($camille->ID, 'lieux', []) === [$north->ID], 'Relations résolues vers les fiches WordPress');
sant_check(sant_theme_directions_url($north) === 'https://www.google.com/maps/dir/?api=1&destination=47.25%2C6.02', 'Itinéraire vers le point vérifié du cabinet fictif');
update_post_meta($north->ID, 'santinnovation_adresseVerifiee', false);
sant_check(sant_theme_coordinates($north->ID) === null && str_ends_with(sant_theme_directions_url($north), rawurlencode(sant_theme_address($north->ID))), 'Une adresse non vérifiée conserve un itinéraire textuel');
update_post_meta($north->ID, 'santinnovation_adresseVerifiee', true);

$changed = '<p>Correction conservée lors d’un nouvel import.</p>';
wp_update_post(['ID' => $camille->ID, 'post_content' => $changed]);
$second = santinnovation_import_content($bundle);
sant_check($second['created'] === 0 && $second['existing'] === count($managed), 'Import renouvelable sans doublon');
sant_check(get_post($camille->ID)->post_content === $changed, 'Import préservant les corrections existantes');

wp_update_post(['ID' => $camille->ID, 'post_status' => 'publish']);
sant_check(get_post_status($camille->ID) === 'draft', 'Publication refusée si le lieu est encore en brouillon');
wp_update_post(['ID' => $north->ID, 'post_status' => 'publish']);
wp_update_post(['ID' => $south->ID, 'post_status' => 'publish']);
wp_update_post(['ID' => $camille->ID, 'post_status' => 'publish']);
sant_check(get_post_status($camille->ID) === 'publish', 'Publication possible après publication du lieu');
sant_check(count(santinnovation_professionals_for_location($north->ID)) === 1, 'Liste des professionnels centralisée par lieu');
wp_update_post(['ID' => $north->ID, 'post_status' => 'draft']);
sant_check(get_post_status($north->ID) === 'publish', 'Retrait d’un lieu utilisé bloqué');

update_post_meta($north->ID, 'santinnovation_adresse', '3 voie fictive corrigée');
sant_check(sant_theme_address($north->ID) === '3 voie fictive corrigée, 00000 Ville fictive', 'Adresse corrigée utilisée directement par le thème');
sant_check(sant_theme_roles($camille->ID) === ['infirmier', 'coordination'], 'Profession et fonction de coordination conservées');
sant_check(sant_theme_normalize('Éducation thérapeutique') === 'education therapeutique', 'Recherche indépendante des accents');
sant_check(sant_theme_booking_url('https://identifiant:exemple@www.doctolib.fr/test') === '', 'URL avec identifiants rejetée');
sant_check(sant_theme_booking_url('https://example.invalid/test') === '', 'Rendez-vous limité à Doctolib');

$settings = get_option('santinnovation_site', []);
$settings['contact']['general'] = 'contact@example.invalid';
$settings['contactsVerifies'] = false;
update_option('santinnovation_site', $settings);
sant_check(santinnovation_setting('contact.general') === '', 'Contact non confirmé masqué');
$settings['contactsVerifies'] = true;
update_option('santinnovation_site', $settings);
sant_check(santinnovation_setting('contact.general') === 'contact@example.invalid', 'Contact confirmé affichable');

$editor_id = wp_insert_user(['user_login' => 'coordination-recette', 'user_pass' => wp_generate_password(32, true, true), 'user_email' => 'coordination@example.invalid', 'role' => 'editor']);
sant_check(!is_wp_error($editor_id), 'Compte de coordination synthétique créé');
wp_set_current_user($editor_id);
sant_check(current_user_can('edit_post', $camille->ID) && current_user_can('publish_pages'), 'Coordination autorisée à modifier et publier');
sant_check(!current_user_can('manage_options') && !current_user_can('create_users'), 'Gestion des comptes réservée à l’administrateur');
$denied = false;
try {
    santinnovation_import_content($bundle);
} catch (RuntimeException $error) {
    $denied = true;
}
sant_check($denied, 'Import réservé à l’administrateur');

// The native Custom Fields Ajax endpoint must not bypass the métier form.
require_once ABSPATH . 'wp-admin/includes/post.php';
require_once ABSPATH . 'wp-admin/includes/ajax-actions.php';
global $wpdb;
$meta_id = (int) $wpdb->get_var($wpdb->prepare("SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1", $camille->ID, 'santinnovation_lieux'));
sant_check(is_protected_meta('santinnovation_lieux', 'post') && !is_protected_meta('champ_fictif', 'post'), 'Champs métiers protégés du formulaire natif');
$ajax = sant_ajax_result('wp_ajax_add_meta', ['post_id' => $camille->ID, 'meta' => [$meta_id => ['key' => 'santinnovation_lieux', 'value' => serialize([$south->ID])]]], ['_ajax_nonce-add-meta' => wp_create_nonce('add-meta')]);
sant_check($ajax === 'ajax-termination:-1' && santinnovation_meta($camille->ID, 'lieux', []) === [$north->ID], 'Écriture Ajax native bloquée sans modifier les lieux');
$ajax = sant_ajax_result('wp_ajax_add_meta', ['post_id' => $camille->ID, 'metakeyinput' => 'SANTINNOVATION_champ_fictif', 'metavalue' => 'Valeur synthétique'], ['_ajax_nonce-add-meta' => wp_create_nonce('add-meta')]);
sant_check(str_starts_with($ajax, 'ajax-termination:') && !metadata_exists('post', $camille->ID, 'SANTINNOVATION_champ_fictif'), 'Ajout Ajax natif bloqué, y compris variante de casse');
$ajax = sant_ajax_result('wp_ajax_delete_meta', ['id' => $meta_id], ['_ajax_nonce' => wp_create_nonce('delete-meta_' . $meta_id)]);
sant_check($ajax === 'ajax-termination:-1' && santinnovation_meta($camille->ID, 'lieux', []) === [$north->ID], 'Suppression Ajax native bloquée sans modifier les lieux');

$saved_post = $_POST;
$form = [];
foreach (santinnovation_fields('sant_pro') as $field => $definition) {
    if ($field !== 'titreAffiche') {
        $form[$field] = santinnovation_meta($camille->ID, $field, in_array($definition['kind'], ['locations', 'schedules', 'lines'], true) ? [] : '');
    }
}
$form['domaines'] = "Compétence fictive depuis le formulaire";
$_POST = ['santinnovation_meta_nonce' => wp_create_nonce('santinnovation_meta_' . $camille->ID), 'santinnovation' => wp_slash($form)];
wp_update_post(['ID' => $camille->ID, 'post_title' => 'Camille Exemple — formulaire']);
$_POST = $saved_post;
sant_check(santinnovation_meta($camille->ID, 'domaines', []) === ['Compétence fictive depuis le formulaire'] && santinnovation_meta($camille->ID, 'titreAffiche') === 'Camille Exemple — formulaire', 'Formulaire métier autorisé et titre synchronisé');

$request = new WP_REST_Request('POST', '/wp/v2/sant_pro/' . $camille->ID);
$request->set_param('title', 'Camille Exemple — correction de recette');
$request->set_param('meta', ['santinnovation_domaines' => ['Compétence fictive corrigée']]);
$response = rest_do_request($request);
sant_check($response->get_status() === 200, 'Correction publiée par le compte de coordination');
sant_check(get_the_title($camille->ID) === 'Camille Exemple — correction de recette', 'Correction visible depuis les données du site');
sant_check(santinnovation_meta($camille->ID, 'domaines', []) === ['Compétence fictive corrigée'], 'Champs métiers modifiables via l’éditeur');

$revisions = wp_get_post_revisions($camille->ID, ['posts_per_page' => 1]);
sant_check(count($revisions) === 1, 'Version de la fiche conservée');
$revision = reset($revisions);
sant_check(get_post_meta($revision->ID, 'santinnovation_domaines', true) === ['Compétence fictive corrigée'], 'Champs métiers inclus dans les versions');
$request->set_param('title', 'Titre provisoire de recette');
$request->set_param('meta', ['santinnovation_domaines' => ['Valeur provisoire de recette']]);
sant_check(rest_do_request($request)->get_status() === 200, 'Deuxième modification de recette enregistrée');
wp_restore_post_revision($revision->ID);
sant_check(get_the_title($camille->ID) === 'Camille Exemple — correction de recette', 'Titre restauré depuis une version');
sant_check(santinnovation_meta($camille->ID, 'domaines', []) === ['Compétence fictive corrigée'], 'Champs métiers restaurés depuis une version');

wp_set_current_user(0);
$private_request = new WP_REST_Request('GET', '/wp/v2/sant_pro');
$private_request->set_param('status', 'draft');
$anonymous = rest_do_request($private_request);
sant_check($anonymous->get_status() >= 400, 'Brouillons inaccessibles aux anonymes');

wp_set_current_user(1);
foreach ($managed as $post) {
    if (get_post_type($post->ID) === 'page') {
        wp_update_post(['ID' => $post->ID, 'post_status' => 'publish']);
    }
}
foreach (get_posts(['post_type' => 'sant_pro', 'post_status' => 'draft', 'posts_per_page' => -1]) as $person) {
    wp_update_post(['ID' => $person->ID, 'post_status' => 'publish']);
}
$home = get_page_by_path('accueil', OBJECT, 'page');
update_option('show_on_front', 'page');
update_option('page_on_front', $home->ID);
update_option('permalink_structure', '/%postname%/');
update_option('blog_public', 0);
flush_rewrite_rules(false);
file_put_contents('/qa/resultats.json', wp_json_encode(['checks' => $checks, 'passed' => count($checks), 'data' => 'synthetic'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
