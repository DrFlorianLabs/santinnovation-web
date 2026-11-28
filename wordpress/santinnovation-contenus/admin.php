<?php
defined('ABSPATH') || exit;

add_action('add_meta_boxes', static function (): void {
    foreach (['sant_pro', 'sant_lieu'] as $type) {
        add_meta_box('santinnovation-details', 'Informations de la fiche', 'santinnovation_render_fields', $type, 'normal', 'high');
    }
});

add_action('add_meta_boxes', static function (): void {
    foreach (['sant_pro', 'sant_lieu'] as $type) {
        remove_meta_box('postcustom', $type, 'normal');
    }
}, 99);

function santinnovation_render_fields(WP_Post $post): void {
    wp_nonce_field('santinnovation_meta_' . $post->ID, 'santinnovation_meta_nonce');
    echo '<p>Le titre contient le nom affiché. La présentation et la photographie se modifient dans l’éditeur. Saisir uniquement les coordonnées professionnelles destinées au site.</p>';
    $places = get_posts(['post_type' => 'sant_lieu', 'post_status' => ['publish', 'draft', 'pending', 'private'], 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach (santinnovation_fields($post->post_type) as $field => $definition) {
        if ($field === 'titreAffiche') {
            continue;
        }
        $kind = $definition['kind'];
        $value = santinnovation_meta($post->ID, $field, in_array($kind, ['locations', 'schedules', 'lines'], true) ? [] : '');
        $name = 'santinnovation[' . $field . ']';
        $id = 'santinnovation-' . $field;
        echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($definition['label']) . '</label></th><td>';
        if ($kind === 'boolean') {
            echo '<input id="' . esc_attr($id) . '" type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked((bool) $value, true, false) . '>';
        } elseif ($kind === 'profession') {
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
            foreach (santinnovation_professions() as $key => $label) {
                echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($label) . '</option>';
            }
            echo '</select>';
        } elseif ($kind === 'locations') {
            foreach ($places as $place) {
                echo '<p><label><input type="checkbox" name="' . esc_attr($name) . '[]" value="' . (int) $place->ID . '" ' . checked(in_array($place->ID, $value, true), true, false) . '> ' . esc_html($place->post_title);
                if ($place->post_status !== 'publish') {
                    echo ' — ' . esc_html(get_post_status_object($place->post_status)->label);
                }
                echo '</label></p>';
            }
            if (!$places) {
                echo '<p>Créer une fiche dans Lieux pour pouvoir la sélectionner ici.</p>';
            }
        } elseif ($kind === 'schedules') {
            $hours = [];
            foreach ($value as $schedule) {
                $hours[(int) $schedule['lieu']] = $schedule['horaires'];
            }
            foreach ($places as $index => $place) {
                echo '<p><label>' . esc_html($place->post_title) . '<br><input type="hidden" name="' . esc_attr($name . '[' . $index . '][lieu]') . '" value="' . (int) $place->ID . '">';
                echo '<textarea class="large-text" rows="2" name="' . esc_attr($name . '[' . $index . '][horaires]') . '">' . esc_textarea($hours[$place->ID] ?? '') . '</textarea></label></p>';
            }
        } elseif ($kind === 'textarea' || $kind === 'lines') {
            echo '<textarea class="large-text" rows="3" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($kind === 'lines' ? implode("\n", $value) : $value) . '</textarea>';
        } else {
            $input_type = $kind === 'email' ? 'email' : ($kind === 'doctolib' ? 'url' : 'text');
            echo '<input class="regular-text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" type="' . esc_attr($input_type) . '" value="' . esc_attr($value) . '">';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

function santinnovation_submitted_fields(string $type): ?array {
    if (empty($_POST['santinnovation']) || !is_array($_POST['santinnovation'])) {
        return null;
    }
    $submitted = wp_unslash($_POST['santinnovation']);
    $values = [];
    foreach (santinnovation_fields($type) as $field => $definition) {
        if ($field === 'titreAffiche') {
            continue;
        }
        $values[$field] = santinnovation_clean_field($submitted[$field] ?? '', $definition['kind']);
    }
    return $values;
}

add_filter('wp_insert_post_data', static function (array $data, array $postarr): array {
    // The REST pre-insert hooks check the incoming meta before WordPress saves it.
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return $data;
    }
    $type = $data['post_type'];
    if (!in_array($type, ['sant_pro', 'sant_lieu'], true)) {
        return $data;
    }
    $id = (int) ($postarr['ID'] ?? 0);
    unset($GLOBALS['santinnovation_blocked_meta'][$id]);
    $values = [];
    if (isset($_POST['santinnovation_meta_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['santinnovation_meta_nonce'])), 'santinnovation_meta_' . $id) && current_user_can('edit_post', $id)) {
        $values = santinnovation_submitted_fields($type) ?? [];
    }
    if (isset($postarr['meta_input']) && is_array($postarr['meta_input'])) {
        foreach (santinnovation_fields($type) as $field => $definition) {
            if (array_key_exists('santinnovation_' . $field, $postarr['meta_input'])) {
                $values[$field] = santinnovation_clean_field($postarr['meta_input']['santinnovation_' . $field], $definition['kind']);
            }
        }
    }
    $error = santinnovation_relationship_error($id, $type, $data['post_status'], $values);
    if ($error) {
        $data['post_status'] = get_post_status($id) === 'publish' ? 'publish' : 'draft';
        $GLOBALS['santinnovation_blocked_meta'][$id] = true;
        santinnovation_notice($error);
    }
    return $data;
}, 10, 2);

function santinnovation_save_fields(int $post_id, WP_Post $post): void {
    if (!in_array($post->post_type, ['sant_pro', 'sant_lieu'], true) || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if (!current_user_can('edit_post', $post_id) || empty($_POST['santinnovation_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['santinnovation_meta_nonce'])), 'santinnovation_meta_' . $post_id)) {
        return;
    }
    if (!empty($GLOBALS['santinnovation_blocked_meta'][$post_id])) {
        return;
    }
    $values = santinnovation_submitted_fields($post->post_type);
    if ($values === null) {
        return;
    }
    if ($post->post_type === 'sant_lieu') {
        foreach (['adresse', 'codePostal', 'ville', 'latitude', 'longitude'] as $field) {
            if (($values[$field] ?? '') !== santinnovation_meta($post_id, $field)) {
                $values['adresseVerifiee'] = false;
            }
        }
    }
    foreach ($values as $field => $value) {
        update_post_meta($post_id, 'santinnovation_' . $field, $value);
    }
    update_post_meta($post_id, 'santinnovation_titreAffiche', $post->post_title);
}
add_action('save_post', 'santinnovation_save_fields', 10, 2);

add_action('admin_notices', static function (): void {
    $key = 'santinnovation_notice_' . get_current_user_id();
    $message = get_transient($key);
    if ($message) {
        delete_transient($key);
        echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
    }
});

function santinnovation_settings_fields(): array {
    return [
        'nom' => ['Nom de la structure', 'text'], 'nomCourt' => ['Nom court', 'text'],
        'baseline' => ['Accroche', 'text'], 'description' => ['Présentation courte', 'textarea'],
        'ville' => ['Ville', 'text'], 'adresse' => ['Adresse de contact', 'textarea'],
        'telephone' => ['Téléphone général', 'text'], 'horaires' => ['Horaires généraux', 'textarea'],
        'contact.general' => ['Contact général', 'email'], 'contact.secretariat' => ['Secrétariat', 'email'],
        'contact.coordination' => ['Coordination', 'email'], 'doctolib.etablissement' => ['Lien Doctolib de la maison de santé', 'doctolib'],
    ];
}

add_action('admin_menu', static function (): void {
    add_menu_page('Coordonnées de la maison de santé', 'Coordonnées MSP', 'edit_pages', 'santinnovation-coordonnees', 'santinnovation_settings_page', 'dashicons-id-alt', 22);
    add_management_page('Importer les contenus relus', 'Importer Sant’Innovation', 'manage_options', 'santinnovation-import', 'santinnovation_import_page');
});

add_action('admin_menu', static function (): void {
    if (current_user_can('edit_pages') && !current_user_can('manage_options')) {
        remove_menu_page('edit.php');
        remove_menu_page('edit-comments.php');
    }
}, 99);

function santinnovation_settings_page(): void {
    if (!current_user_can('edit_pages')) {
        wp_die('Accès réservé aux personnes autorisées.');
    }
    $settings = get_option('santinnovation_site', []);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        check_admin_referer('santinnovation_settings');
        $submitted = isset($_POST['santinnovation_site']) && is_array($_POST['santinnovation_site']) ? wp_unslash($_POST['santinnovation_site']) : [];
        foreach (santinnovation_settings_fields() as $key => $definition) {
            $value = santinnovation_clean_field($submitted[$key] ?? '', $definition[1]);
            $parts = explode('.', $key);
            if (count($parts) === 2) {
                $settings[$parts[0]][$parts[1]] = $value;
            } else {
                $settings[$key] = $value;
            }
        }
        $settings['contactsVerifies'] = !empty($submitted['contactsVerifies']);
        update_option('santinnovation_site', $settings, false);
        echo '<div class="notice notice-success"><p>Coordonnées enregistrées.</p></div>';
    }
    echo '<div class="wrap"><h1>Coordonnées de la maison de santé</h1><p>Ces informations alimentent le site. Vérifier les nouvelles boîtes électroniques avant de cocher la confirmation.</p><form method="post">';
    wp_nonce_field('santinnovation_settings');
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach (santinnovation_settings_fields() as $key => [$label, $kind]) {
        $value = $settings;
        foreach (explode('.', $key) as $part) {
            $value = is_array($value) ? ($value[$part] ?? '') : '';
        }
        echo '<tr><th scope="row"><label for="setting-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        $name = 'santinnovation_site[' . $key . ']';
        if ($kind === 'textarea') {
            echo '<textarea class="large-text" rows="3" id="setting-' . esc_attr($key) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
        } else {
            echo '<input class="regular-text" id="setting-' . esc_attr($key) . '" name="' . esc_attr($name) . '" type="' . esc_attr($kind === 'doctolib' ? 'url' : $kind) . '" value="' . esc_attr($value) . '">';
        }
        echo '</td></tr>';
    }
    echo '<tr><th scope="row">Vérification des contacts</th><td><label><input type="checkbox" name="santinnovation_site[contactsVerifies]" value="1" ' . checked(!empty($settings['contactsVerifies']), true, false) . '> J’ai vérifié le téléphone et les adresses électroniques affichés.</label></td></tr></tbody></table>';
    submit_button('Enregistrer les coordonnées');
    echo '</form></div>';
}
