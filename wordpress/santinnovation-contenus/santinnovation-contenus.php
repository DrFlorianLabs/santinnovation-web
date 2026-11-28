<?php
/**
 * Plugin Name: Sant’Innovation — contenus
 * Description: Équipe, lieux et coordonnées de la maison de santé.
 * Version: 1.0.1
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Text Domain: santinnovation-contenus
 */

defined('ABSPATH') || exit;

// The brochure has no public discussion or pingback service, including on
// articles that WordPress or an earlier theme marked as open.
add_filter('comments_open', '__return_false', PHP_INT_MAX);
add_filter('pings_open', '__return_false', PHP_INT_MAX);
add_filter('get_default_comment_status', static function (): string {
    return 'closed';
});

function santinnovation_fields(string $post_type): array {
    $contact = [
        'telephone' => ['label' => 'Téléphone professionnel', 'kind' => 'text'],
        'email' => ['label' => 'Adresse électronique professionnelle', 'kind' => 'email'],
    ];
    if ($post_type === 'sant_pro') {
        return [
            'prenom' => ['label' => 'Prénom', 'kind' => 'text'],
            'nom' => ['label' => 'Nom', 'kind' => 'text'],
            'titreAffiche' => ['label' => 'Nom complet affiché', 'kind' => 'text'],
            'profession' => ['label' => 'Profession pour l’annuaire', 'kind' => 'profession'],
            'professionLabel' => ['label' => 'Profession et fonction affichées', 'kind' => 'text'],
            'lieux' => ['label' => 'Lieux d’exercice', 'kind' => 'locations'],
            'horairesParLieu' => ['label' => 'Horaires par lieu', 'kind' => 'schedules'],
            'domaines' => ['label' => 'Compétences, une par ligne', 'kind' => 'lines'],
            'activites' => ['label' => 'Activités, une par ligne', 'kind' => 'lines'],
            'doctolibUrl' => ['label' => 'Lien Doctolib individuel', 'kind' => 'doctolib'],
            'soinsADomicile' => ['label' => 'Soins à domicile', 'kind' => 'boolean'],
            'accepteNouveauxPatients' => ['label' => 'Accepte de nouveaux patients', 'kind' => 'boolean'],
        ] + $contact;
    }
    return [
        'adresse' => ['label' => 'Adresse', 'kind' => 'text'],
        'codePostal' => ['label' => 'Code postal', 'kind' => 'text'],
        'ville' => ['label' => 'Ville', 'kind' => 'text'],
        'secteur' => ['label' => 'Quartier', 'kind' => 'text'],
        'horaires' => ['label' => 'Horaires d’ouverture', 'kind' => 'textarea'],
        'accesTransport' => ['label' => 'Transports', 'kind' => 'textarea'],
        'accessibilite' => ['label' => 'Conditions d’accès', 'kind' => 'textarea'],
        'infosPratiques' => ['label' => 'Informations pratiques', 'kind' => 'textarea'],
        'latitude' => ['label' => 'Latitude', 'kind' => 'latitude'],
        'longitude' => ['label' => 'Longitude', 'kind' => 'longitude'],
        'adresseVerifiee' => ['label' => 'Adresse et position relues', 'kind' => 'boolean'],
    ] + $contact;
}

function santinnovation_professions(): array {
    return [
        'medecin-generaliste' => 'Médecin généraliste',
        'infirmier' => 'Infirmier ou infirmière',
        'kinesitherapeute' => 'Kinésithérapeute',
        'pharmacien' => 'Pharmacien ou pharmacienne',
        'coordination' => 'Coordination',
        'autre' => 'Autre profession',
        'a-confirmer' => 'À préciser',
    ];
}

function santinnovation_clean_field($value, string $kind) {
    if ($kind === 'boolean') {
        return (bool) filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
    if ($kind === 'locations') {
        return array_values(array_unique(array_filter(array_map('absint', (array) $value))));
    }
    if ($kind === 'schedules') {
        $rows = [];
        foreach ((array) $value as $row) {
            if (!is_array($row)) {
                continue;
            }
            $place = absint($row['lieu'] ?? 0);
            $hours = sanitize_textarea_field($row['horaires'] ?? '');
            if ($place && $hours !== '') {
                $rows[] = ['lieu' => $place, 'horaires' => $hours];
            }
        }
        return $rows;
    }
    if ($kind === 'lines') {
        $lines = is_array($value) ? $value : preg_split('/\R/u', (string) $value);
        return array_values(array_unique(array_filter(array_map('sanitize_text_field', $lines), 'strlen')));
    }
    if ($kind === 'email') {
        return sanitize_email(is_scalar($value) ? $value : '');
    }
    if ($kind === 'doctolib') {
        $url = esc_url_raw(is_scalar($value) ? $value : '', ['https']);
        $parsed = wp_parse_url($url);
        return is_array($parsed) && empty($parsed['user']) && empty($parsed['pass']) && in_array(strtolower($parsed['host'] ?? ''), ['www.doctolib.fr', 'doctolib.fr'], true) ? $url : '';
    }
    if ($kind === 'profession') {
        return is_string($value) && array_key_exists($value, santinnovation_professions()) ? $value : 'a-confirmer';
    }
    if (in_array($kind, ['latitude', 'longitude'], true)) {
        $limit = $kind === 'latitude' ? 90 : 180;
        return is_numeric($value) && abs((float) $value) <= $limit ? (string) (float) $value : '';
    }
    return $kind === 'textarea' ? sanitize_textarea_field(is_scalar($value) ? $value : '') : sanitize_text_field(is_scalar($value) ? $value : '');
}

function santinnovation_register_content(): void {
    foreach ([
        'sant_pro' => ['plural' => 'Équipe', 'singular' => 'Professionnel', 'route' => 'equipe', 'icon' => 'dashicons-groups'],
        'sant_lieu' => ['plural' => 'Lieux', 'singular' => 'Lieu de consultation', 'route' => 'lieux', 'icon' => 'dashicons-location'],
    ] as $type => $labels) {
        register_post_type($type, [
            'labels' => [
                'name' => $labels['plural'], 'singular_name' => $labels['singular'],
                'add_new_item' => 'Ajouter une fiche', 'edit_item' => 'Modifier la fiche',
                'new_item' => 'Nouvelle fiche', 'view_item' => 'Voir la fiche',
                'all_items' => $type === 'sant_pro' ? 'Tous les professionnels' : 'Tous les lieux',
                'search_items' => $type === 'sant_pro' ? 'Rechercher un professionnel' : 'Rechercher un lieu',
                'not_found' => $type === 'sant_pro' ? 'Aucun professionnel trouvé.' : 'Aucun lieu trouvé.',
                'not_found_in_trash' => $type === 'sant_pro' ? 'Aucune fiche professionnelle dans la corbeille.' : 'Aucune fiche de lieu dans la corbeille.',
                'items_list' => $type === 'sant_pro' ? 'Liste des professionnels' : 'Liste des lieux',
                'items_list_navigation' => $type === 'sant_pro' ? 'Navigation dans la liste des professionnels' : 'Navigation dans la liste des lieux',
                'filter_items_list' => $type === 'sant_pro' ? 'Filtrer la liste des professionnels' : 'Filtrer la liste des lieux',
            ],
            'public' => true, 'show_in_rest' => true, 'has_archive' => false,
            'rewrite' => ['slug' => $labels['route'], 'with_front' => false],
            'capability_type' => 'page', 'map_meta_cap' => true,
            'menu_icon' => $labels['icon'], 'menu_position' => $type === 'sant_pro' ? 20 : 21,
            'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields', 'page-attributes'],
        ]);
        foreach (santinnovation_fields($type) as $field => $definition) {
            $kind = $definition['kind'];
            $array = in_array($kind, ['lines', 'locations', 'schedules'], true);
            $schema = ['type' => $kind === 'boolean' ? 'boolean' : ($array ? 'array' : 'string')];
            if ($kind === 'lines' || $kind === 'locations') {
                $schema['items'] = ['type' => $kind === 'locations' ? 'integer' : 'string'];
            }
            if ($kind === 'schedules') {
                $schema['items'] = ['type' => 'object', 'additionalProperties' => false, 'properties' => [
                    'lieu' => ['type' => 'integer'], 'horaires' => ['type' => 'string'],
                ], 'required' => ['lieu', 'horaires']];
            }
            register_post_meta($type, 'santinnovation_' . $field, [
                'type' => $schema['type'], 'single' => true, 'show_in_rest' => ['schema' => $schema],
                'default' => $kind === 'boolean' ? false : ($array ? [] : ''),
                'revisions_enabled' => true,
                'sanitize_callback' => static fn($value) => santinnovation_clean_field($value, $kind),
                'auth_callback' => static fn($allowed, $key, $post_id) => current_user_can('edit_post', $post_id),
            ]);
        }
    }
    add_post_type_support('page', 'excerpt');
}
add_action('init', 'santinnovation_register_content');

add_filter('is_protected_meta', static function (bool $protected, string $meta_key, string $meta_type): bool {
    if (($meta_type === 'post' || $meta_type === '') && str_starts_with(strtolower($meta_key), 'santinnovation_')) {
        return true;
    }
    return $protected;
}, 10, 3);

add_filter('use_block_editor_for_post_type', static function (bool $enabled, string $post_type): bool {
    return in_array($post_type, ['sant_pro', 'sant_lieu'], true) ? false : $enabled;
}, 10, 2);

function santinnovation_activate(): void {
    santinnovation_register_content();
    santinnovation_audience_install();
    flush_rewrite_rules(false);
}
register_activation_hook(__FILE__, 'santinnovation_activate');
register_deactivation_hook(__FILE__, 'santinnovation_audience_deactivate');

function santinnovation_meta(int $post_id, string $field, $default = '') {
    if ($field === 'titreAffiche' && get_post_type($post_id) === 'sant_pro') {
        return get_the_title($post_id);
    }
    $key = 'santinnovation_' . $field;
    if (!metadata_exists('post', $post_id, $key)) {
        return $default;
    }
    $value = get_post_meta($post_id, $key, true);
    $fields = santinnovation_fields(get_post_type($post_id) ?: '');
    return isset($fields[$field]) ? santinnovation_clean_field($value, $fields[$field]['kind']) : $value;
}

function santinnovation_setting(string $key, $default = '') {
    $settings = get_option('santinnovation_site', []);
    if (($key === 'telephone' || str_starts_with($key, 'contact.')) && empty($settings['contactsVerifies'])) {
        return $default;
    }
    $value = $settings;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function santinnovation_professionals_for_location(int $location_id): array {
    $people = get_posts(['post_type' => 'sant_pro', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]);
    return array_values(array_filter($people, static function ($person) use ($location_id) {
        return in_array($location_id, santinnovation_meta($person->ID, 'lieux', []), true);
    }));
}

function santinnovation_relationship_error(int $post_id, string $type, string $status, array $values = []): string {
    if ($type === 'sant_lieu' && get_post_status($post_id) === 'publish' && $status !== 'publish' && santinnovation_professionals_for_location($post_id)) {
        return 'Ce lieu est utilisé par une fiche publiée. Modifier d’abord les lieux d’exercice de cette fiche ou la remettre en brouillon.';
    }
    if ($type !== 'sant_pro' || $status !== 'publish') {
        return '';
    }
    $places = $values['lieux'] ?? santinnovation_meta($post_id, 'lieux', []);
    foreach ($places as $place) {
        if (get_post_type((int) $place) !== 'sant_lieu' || get_post_status((int) $place) !== 'publish') {
            return 'Publier les lieux sélectionnés avant de publier cette fiche professionnelle.';
        }
    }
    $schedules = $values['horairesParLieu'] ?? santinnovation_meta($post_id, 'horairesParLieu', []);
    foreach ($schedules as $schedule) {
        if (!in_array((int) $schedule['lieu'], array_map('intval', $places), true)) {
            return 'Chaque horaire doit correspondre à un lieu d’exercice sélectionné.';
        }
    }
    return '';
}

function santinnovation_notice(string $message): void {
    set_transient('santinnovation_notice_' . get_current_user_id(), $message, 120);
}

function santinnovation_guard_rest($prepared, WP_REST_Request $request) {
    if (is_wp_error($prepared)) {
        return $prepared;
    }
    $id = (int) ($prepared->ID ?? 0);
    $type = $request->get_route() && str_contains($request->get_route(), 'sant_lieu') ? 'sant_lieu' : 'sant_pro';
    $meta = $request->get_param('meta') ?: [];
    $values = [];
    foreach (santinnovation_fields($type) as $field => $definition) {
        if (array_key_exists('santinnovation_' . $field, $meta)) {
            $values[$field] = santinnovation_clean_field($meta['santinnovation_' . $field], $definition['kind']);
        }
    }
    if ($type === 'sant_lieu' && $id) {
        foreach (['adresse', 'codePostal', 'ville', 'latitude', 'longitude'] as $field) {
            if (array_key_exists($field, $values) && $values[$field] !== santinnovation_meta($id, $field)) {
                $meta['santinnovation_adresseVerifiee'] = false;
                $request->set_param('meta', $meta);
            }
        }
    }
    $message = santinnovation_relationship_error($id, $type, $prepared->post_status ?? get_post_status($id), $values);
    return $message ? new WP_Error('santinnovation_relation', $message, ['status' => 400]) : $prepared;
}
add_filter('rest_pre_insert_sant_pro', 'santinnovation_guard_rest', 10, 2);
add_filter('rest_pre_insert_sant_lieu', 'santinnovation_guard_rest', 10, 2);

function santinnovation_guard_place_removal($override, WP_Post $post) {
    if ($post->post_type === 'sant_lieu' && santinnovation_professionals_for_location($post->ID)) {
        santinnovation_notice('Ce lieu est utilisé par une fiche publiée. Modifier d’abord le rattachement de cette fiche.');
        return false;
    }
    return $override;
}
add_filter('pre_trash_post', 'santinnovation_guard_place_removal', 10, 2);
add_filter('pre_delete_post', 'santinnovation_guard_place_removal', 10, 2);

add_action('wp_after_insert_post', static function (int $post_id, WP_Post $post): void {
    // Run after meta is saved, including imports and scheduled publication.
    if ($post->post_type !== 'sant_pro' || get_post_status($post_id) !== 'publish') {
        return;
    }
    $message = santinnovation_relationship_error($post_id, 'sant_pro', 'publish');
    if ($message) {
        wp_update_post(['ID' => $post_id, 'post_status' => 'draft']);
        santinnovation_notice($message . ' La fiche a été conservée en brouillon.');
    }
}, 20, 2);

add_action('wp_restore_post_revision', static function (int $post_id): void {
    $post = get_post($post_id);
    if ($post && $post->post_type === 'sant_pro' && santinnovation_relationship_error($post_id, 'sant_pro', $post->post_status)) {
        wp_update_post(['ID' => $post_id, 'post_status' => 'draft']);
        santinnovation_notice('La version restaurée utilise un lieu actuellement indisponible. La fiche a été remise en brouillon pour permettre sa vérification.');
    }
});

require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/import.php';
require_once __DIR__ . '/audience.php';
