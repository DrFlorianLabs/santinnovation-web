<?php
defined('ABSPATH') || exit;

function santinnovation_validate_import(array $bundle): array {
    $names = ['professionnels', 'lieux', 'pages', 'actualites', 'activites', 'innovations', 'site', 'doctolib', 'partenaires'];
    if (($bundle['schemaVersion'] ?? null) !== 1 || !isset($bundle['content']) || !is_array($bundle['content']) || count($bundle) !== 2) {
        throw new RuntimeException('Le fichier doit utiliser le format de contenus relus, version 1.');
    }
    $content = $bundle['content'];
    $received = array_keys($content);
    sort($received);
    $expected = $names;
    sort($expected);
    if ($received !== $expected) {
        throw new RuntimeException('Les neuf rubriques attendues doivent être présentes dans le fichier.');
    }
    foreach ($content as $name => $items) {
        if (!is_array($items) || count($items) > 1000) {
            throw new RuntimeException('Une rubrique du fichier est invalide ou trop volumineuse.');
        }
        if (in_array($name, ['site', 'doctolib'], true)) {
            continue;
        }
        if (!array_is_list($items)) {
            throw new RuntimeException('Les fiches de chaque rubrique doivent former une liste.');
        }
        $seen = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new RuntimeException('Une fiche du fichier est invalide.');
            }
            if ($name !== 'partenaires') {
                $id = $item['id'] ?? '';
                if (!is_string($id) || strlen($id) > 120 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id) || isset($seen[$id])) {
                    throw new RuntimeException('Un identifiant de fiche est invalide ou dupliqué.');
                }
                $seen[$id] = true;
            }
        }
    }
    foreach ($content['professionnels'] as $person) {
        foreach (['lieux', 'domaines', 'activites', 'horairesParLieu'] as $field) {
            if (isset($person[$field]) && (!is_array($person[$field]) || !array_is_list($person[$field]))) {
                throw new RuntimeException('Les lieux, compétences, activités et horaires doivent former des listes.');
            }
        }
        foreach (array_merge($person['lieux'] ?? [], $person['domaines'] ?? [], $person['activites'] ?? []) as $value) {
            if (!is_string($value)) {
                throw new RuntimeException('Une valeur de lieu, de compétence ou d’activité est invalide.');
            }
        }
        foreach ($person['lieux'] ?? [] as $id) {
            if (!in_array($id, array_column($content['lieux'], 'id'), true)) {
                throw new RuntimeException('Une fiche professionnelle référence un lieu absent.');
            }
        }
        foreach ($person['horairesParLieu'] ?? [] as $schedule) {
            if (!is_array($schedule) || !in_array($schedule['lieu'] ?? '', $person['lieux'] ?? [], true) || !isset($schedule['horaires']) || !is_string($schedule['horaires'])) {
                throw new RuntimeException('Un horaire référence un lieu d’exercice absent de la fiche.');
            }
        }
    }
    foreach (['professionnels' => ['prenom', 'nom', 'titreAffiche', 'profession', 'professionLabel'], 'lieux' => ['nom', 'adresse', 'codePostal', 'ville'], 'pages' => ['titre']] as $collection => $required) {
        foreach ($content[$collection] as $item) {
            foreach ($required as $field) {
                if (!isset($item[$field]) || !is_string($item[$field]) || trim($item[$field]) === '') {
                    throw new RuntimeException('Une information obligatoire manque dans une fiche.');
                }
            }
            foreach (['bodyHtml', 'resume'] as $field) {
                if (isset($item[$field]) && (!is_string($item[$field]) || strlen($item[$field]) > 50000)) {
                    throw new RuntimeException('Un texte de fiche est invalide ou trop long.');
                }
            }
        }
    }
    return $content;
}

function santinnovation_existing_import(string $type, string $source_id, string $slug): int {
    $statuses = array_values(get_post_stati());
    $found = get_posts([
        'post_type' => $type, 'post_status' => $statuses, 'posts_per_page' => 1,
        'fields' => 'ids', 'meta_key' => '_santinnovation_source_id', 'meta_value' => $source_id,
    ]);
    if ($found) {
        return (int) $found[0];
    }
    $found = get_posts(['post_type' => $type, 'post_status' => $statuses, 'posts_per_page' => 1, 'fields' => 'ids', 'name' => $slug]);
    return $found ? (int) $found[0] : 0;
}

function santinnovation_import_post(string $type, array $source, string $collection, array &$result): int {
    $source_id = $collection . ':' . $source['id'];
    $existing = santinnovation_existing_import($type, $source_id, $source['id']);
    if ($existing) {
        $result['existing']++;
        return $existing;
    }
    $title = $source['titreAffiche'] ?? $source['titre'] ?? $source['nom'];
    $meta = ['_santinnovation_source_id' => $source_id];
    if ($type !== 'page') {
        foreach (santinnovation_fields($type) as $field => $definition) {
            if (array_key_exists($field, $source)) {
                $meta['santinnovation_' . $field] = santinnovation_clean_field($source[$field], $definition['kind']);
            }
        }
    }
    $post_id = wp_insert_post(wp_slash([
        'post_type' => $type, 'post_status' => 'draft', 'post_name' => $source['id'],
        'post_title' => sanitize_text_field($title),
        'post_content' => wp_kses_post($source['bodyHtml'] ?? ''),
        'post_excerpt' => sanitize_textarea_field($source['resume'] ?? ''),
        'menu_order' => (int) ($source['ordre'] ?? 99),
        'comment_status' => 'closed', 'ping_status' => 'closed', 'meta_input' => $meta,
    ]), true);
    if (is_wp_error($post_id)) {
        throw new RuntimeException('Une fiche n’a pas pu être créée. Relancer l’import conservera les fiches déjà présentes.');
    }
    $result['created']++;
    return (int) $post_id;
}

function santinnovation_missing_settings(array $existing, array $new): array {
    foreach ($new as $key => $value) {
        if (!array_key_exists($key, $existing)) {
            $existing[$key] = $value;
        } elseif (is_array($value) && is_array($existing[$key]) && !array_is_list($value)) {
            $existing[$key] = santinnovation_missing_settings($existing[$key], $value);
        }
    }
    return $existing;
}

function santinnovation_import_content(array $bundle): array {
    if (!current_user_can('manage_options')) {
        throw new RuntimeException('L’import exige un compte administrateur.');
    }
    $content = santinnovation_validate_import($bundle);
    $token = wp_generate_uuid4();
    if (!add_option('santinnovation_import_lock', $token, '', false)) {
        throw new RuntimeException('Un import est déjà en cours. Attendre sa fin avant de relancer.');
    }
    $release = static function () use ($token): void {
        if (get_option('santinnovation_import_lock') === $token) {
            delete_option('santinnovation_import_lock');
        }
    };
    register_shutdown_function($release);
    $result = ['created' => 0, 'existing' => 0];
    try {
        $place_ids = [];
        foreach ($content['lieux'] as $place) {
            $place_ids[$place['id']] = santinnovation_import_post('sant_lieu', $place, 'lieux', $result);
            if (get_post_status($place_ids[$place['id']]) === 'trash') {
                throw new RuntimeException('Un lieu correspondant est dans la corbeille. Le restaurer ou vérifier son remplacement avant de relancer l’import.');
            }
        }
        foreach ($content['professionnels'] as $person) {
            $person['lieux'] = array_map(static fn($id) => $place_ids[$id], $person['lieux'] ?? []);
            $person['horairesParLieu'] = array_map(static fn($row) => ['lieu' => $place_ids[$row['lieu']], 'horaires' => $row['horaires']], $person['horairesParLieu'] ?? []);
            santinnovation_import_post('sant_pro', $person, 'professionnels', $result);
        }
        foreach ($content['pages'] as $page) {
            santinnovation_import_post('page', $page, 'pages', $result);
        }
        $required_pages = [
            'accueil' => 'Accueil', 'equipe' => 'L’équipe', 'lieux' => 'Les lieux',
            'projet-de-sante' => 'Projet de santé', 'contact' => 'Contact',
            'prendre-rendez-vous' => 'Prendre rendez-vous', 'informations-pratiques' => 'Informations pratiques',
            'mentions-legales' => 'Mentions légales', 'confidentialite' => 'Confidentialité', 'accessibilite' => 'Accessibilité',
        ];
        $provided_pages = array_column($content['pages'], 'id');
        foreach ($required_pages as $slug => $title) {
            if (!in_array($slug, $provided_pages, true)) {
                santinnovation_import_post('page', ['id' => $slug, 'titre' => $title, 'bodyHtml' => ''], 'pages', $result);
            }
        }
        $new_settings = [];
        foreach (santinnovation_settings_fields() as $key => $definition) {
            $parts = explode('.', $key);
            $value = $parts[0] === 'doctolib' ? ($content['doctolib'][$parts[1]] ?? '') : ($content['site'][$parts[0]] ?? '');
            if ($parts[0] === 'contact') {
                $value = $content['site']['contact'][$parts[1]] ?? '';
            }
            $value = santinnovation_clean_field($value, $definition[1]);
            if (count($parts) === 2) {
                $new_settings[$parts[0]][$parts[1]] = $value;
            } else {
                $new_settings[$key] = $value;
            }
        }
        $new_settings['contactsVerifies'] = false;
        $new_settings['partenaires'] = array_map(static function ($partner): array {
            return [
                'nom' => sanitize_text_field($partner['nom'] ?? ''),
                'description' => sanitize_textarea_field($partner['description'] ?? ''),
                'url' => esc_url_raw($partner['url'] ?? '', ['https']),
                'logo' => '', 'logoAlt' => sanitize_text_field($partner['logoAlt'] ?? ''),
            ];
        }, $content['partenaires']);
        update_option('santinnovation_site', santinnovation_missing_settings(get_option('santinnovation_site', []), $new_settings), false);
        return $result;
    } finally {
        $release();
    }
}

function santinnovation_import_page(): void {
    if (!current_user_can('manage_options')) {
        wp_die('Accès réservé aux administrateurs.');
    }
    echo '<div class="wrap"><h1>Importer les contenus relus</h1><p>Les nouvelles fiches et pages seront ajoutées comme brouillons. Les fiches déjà présentes seront conservées. Les pages réglementaires se relisent et se publient ensuite dans Pages.</p>';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        check_admin_referer('santinnovation_import');
        try {
            $bundled = ($_POST['source'] ?? '') === 'bundled';
            $path = __DIR__ . '/contenus-approuves.json';
            if (!$bundled) {
                $file = $_FILES['contenus'] ?? [];
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
                    throw new RuntimeException('Choisir un fichier JSON de contenus relus.');
                }
                $path = $file['tmp_name'];
            }
            if (!is_readable($path) || filesize($path) > 2000000) {
                throw new RuntimeException('Le fichier est absent, illisible ou dépasse 2 Mo.');
            }
            $bundle = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($bundle)) {
                throw new RuntimeException('Le fichier JSON doit contenir un objet de contenus relus.');
            }
            $result = santinnovation_import_content($bundle);
            echo '<div class="notice notice-success"><p>' . (int) $result['created'] . ' brouillon(s) ajouté(s), ' . (int) $result['existing'] . ' fiche(s) existante(s) conservée(s).</p></div>';
        } catch (Throwable $error) {
            $message = $error instanceof JsonException ? 'Le fichier JSON est invalide.' : $error->getMessage();
            echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
        }
    }
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('santinnovation_import');
    if (is_readable(__DIR__ . '/contenus-approuves.json')) {
        echo '<p><label><input type="radio" name="source" value="bundled" checked> Contenus relus inclus dans le dossier préparé</label></p>';
        echo '<p><label><input type="radio" name="source" value="upload"> Choisir un autre fichier JSON relu</label></p>';
    } else {
        echo '<input type="hidden" name="source" value="upload">';
    }
    echo '<p><label for="santinnovation-import-file">Fichier de contenus relus</label><br><input id="santinnovation-import-file" type="file" name="contenus" accept=".json,application/json"></p>';
    submit_button('Importer en brouillons');
    echo '</form></div>';
}
