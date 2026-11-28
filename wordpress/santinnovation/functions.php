<?php
/** Presentation helpers for the Sant’Innovation brochure site. */
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
});

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_footer_scripts', '_print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
    wp_dequeue_style('wp-emoji-styles');
}, 0);

add_filter('emoji_svg_url', function ($url) {
    return is_admin() ? $url : false;
});

add_filter('wp_resource_hints', function ($hints, $relation) {
    if (is_admin() || !in_array($relation, array('dns-prefetch', 'preconnect'), true)) {
        return $hints;
    }
    return array_values(array_filter($hints, function ($hint) {
        $url = is_array($hint) ? ($hint['href'] ?? '') : $hint;
        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (!str_contains($url, '://')) {
            $url = 'https://' . $url;
        }
        return strtolower((string) wp_parse_url($url, PHP_URL_HOST)) !== 's.w.org';
    }));
}, 10, 2);

add_action('wp_enqueue_scripts', function () {
    $version = wp_get_theme()->get('Version');
    wp_enqueue_style('santinnovation-leaflet', get_theme_file_uri('/assets/leaflet/leaflet.css'), array(), '1.9.4');
    wp_enqueue_style('santinnovation', get_stylesheet_uri(), array('santinnovation-leaflet'), $version);
    wp_enqueue_style('santinnovation-consent', get_theme_file_uri('/assets/consent.css'), array('santinnovation'), $version);
    wp_enqueue_script('santinnovation-consent', get_theme_file_uri('/assets/consent.js'), array(), $version, true);
    wp_enqueue_script('santinnovation-leaflet', get_theme_file_uri('/assets/leaflet/leaflet.js'), array(), '1.9.4', true);
    wp_enqueue_script('santinnovation', get_theme_file_uri('/assets/site.js'), array('santinnovation-leaflet'), $version, true);
    wp_enqueue_script('santinnovation-interactions', get_theme_file_uri('/assets/vitrine/interactions.js'), array(), $version, true);
});

function sant_theme_setting($key, $default = '') {
    return function_exists('santinnovation_setting') ? santinnovation_setting($key, $default) : $default;
}

function sant_theme_meta($post_id, $field, $default = '') {
    return function_exists('santinnovation_meta') ? santinnovation_meta($post_id, $field, $default) : $default;
}

function sant_theme_name() {
    return (string) sant_theme_setting('nomCourt', get_bloginfo('name'));
}

add_filter('document_title_parts', function ($parts) {
    $parts['site'] = sant_theme_name();
    if (is_front_page()) {
        $page = is_page() ? get_queried_object() : sant_theme_page('accueil');
        $parts['title'] = $page ? get_the_title($page) : sant_theme_name();
        unset($parts['tagline']);
    }
    if (($parts['title'] ?? '') === $parts['site']) {
        unset($parts['site']);
    }
    return $parts;
});

function sant_theme_page($slug) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    return $page && $page->post_status === 'publish' ? $page : null;
}

function sant_theme_page_url($slug, $fallback = '') {
    $page = sant_theme_page($slug);
    return $page ? get_permalink($page) : $fallback;
}

function sant_theme_posts($type) {
    $posts = get_posts(array(
        'post_type' => $type,
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'),
    ));
    return array_values(array_filter($posts, function ($post) {
        return sant_theme_meta($post->ID, 'visible', true) !== false
            && !sant_theme_meta($post->ID, 'archive', false);
    }));
}

function sant_theme_places_for($post_id) {
    $ids = (array) sant_theme_meta($post_id, 'lieux', array());
    return array_values(array_filter(array_map('get_post', array_map('absint', $ids)), function ($post) {
        return $post && $post->post_type === 'sant_lieu' && $post->post_status === 'publish';
    }));
}

function sant_theme_normalize($value) {
    $value = strtolower(remove_accents((string) $value));
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $value));
}

function sant_theme_profession_labels() {
    return array(
        'medecin-generaliste' => 'Médecin généraliste',
        'infirmier' => 'Infirmière',
        'kinesitherapeute' => 'Kinésithérapeute',
        'pharmacien' => 'Pharmacien',
        'coordination' => 'Coordinatrice',
        'autre' => 'Autre profession',
        'a-confirmer' => 'À confirmer',
    );
}

function sant_theme_roles($post_id) {
    $roles = array((string) sant_theme_meta($post_id, 'profession'));
    foreach ((array) sant_theme_meta($post_id, 'activites', array()) as $activity) {
        if (in_array(sant_theme_normalize($activity), array('coordination', 'coordinatrice', 'coordinateur'), true)) {
            $roles[] = 'coordination';
        }
    }
    return array_values(array_unique(array_filter($roles)));
}

function sant_theme_search_text($post) {
    $labels = sant_theme_profession_labels();
    $roles = array_map(function ($role) use ($labels) { return $labels[$role] ?? $role; }, sant_theme_roles($post->ID));
    return implode(' ', array_merge(
        array(get_the_title($post), sant_theme_meta($post->ID, 'professionLabel')),
        (array) sant_theme_meta($post->ID, 'domaines', array()),
        (array) sant_theme_meta($post->ID, 'activites', array()),
        $roles
    ));
}

function sant_theme_booking_url($url = null) {
    $url = $url === null ? sant_theme_setting('doctolib.etablissement') : $url;
    $parts = wp_parse_url((string) $url);
    return $parts && ($parts['scheme'] ?? '') === 'https'
        && in_array(strtolower($parts['host'] ?? ''), array('doctolib.fr', 'www.doctolib.fr'), true)
        && !isset($parts['user']) && !isset($parts['pass']) ? (string) $url : '';
}

function sant_theme_booking($label = 'Prendre rendez-vous', $url = null, $class = 'button-primary', $aria = '') {
    $url = sant_theme_booking_url($url);
    if (!$url) {
        return;
    }
    $tokens = explode(' ', $class);
    $appearance = in_array('button-secondary', $tokens, true) ? 'btn-3d-secondary' : 'btn-3d-primary';
    $size = in_array('button-large', $tokens, true) ? 'px-7 py-3.5 text-lg' : 'px-5 py-2.5 text-base';
    $classes = 'button btn-3d inline-flex max-w-full items-center justify-center gap-2 rounded-xl text-center font-medium ' . $appearance . ' ' . $size . ' ' . $class;
    echo '<a class="' . esc_attr($classes) . '" href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($aria ?: $label . ' sur Doctolib — nouvelle fenêtre') . '">';
    sant_theme_icon('calendar');
    echo esc_html($label) . '</a>';
}

function sant_theme_address($post_id) {
    return trim(implode(', ', array_filter(array(
        sant_theme_meta($post_id, 'adresse'),
        trim(sant_theme_meta($post_id, 'codePostal') . ' ' . sant_theme_meta($post_id, 'ville')),
    ))));
}

function sant_theme_coordinates($post_id) {
    if (!sant_theme_meta($post_id, 'adresseVerifiee', false)) {
        return null;
    }
    $latitude = sant_theme_meta($post_id, 'latitude');
    $longitude = sant_theme_meta($post_id, 'longitude');
    if (!is_numeric($latitude) || !is_numeric($longitude)
        || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
        return null;
    }
    return array('latitude' => (float) $latitude, 'longitude' => (float) $longitude);
}

function sant_theme_directions_url($place) {
    $point = sant_theme_coordinates($place->ID);
    $destination = $point ? $point['latitude'] . ',' . $point['longitude'] : sant_theme_address($place->ID);
    return $destination === '' ? '' : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination);
}

function sant_theme_directions($place, $label = 'Itinéraire') {
    $url = sant_theme_directions_url($place);
    if (!$url) {
        return;
    }
    $visible_label = $label . ' sur Google Maps';
    $accessible_label = $visible_label . ($label === 'Itinéraire' ? ' vers ' . get_the_title($place) : '') . ' — nouvelle fenêtre';
    echo '<a class="text-link" href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($accessible_label) . '">';
    sant_theme_icon('navigation');
    echo esc_html($visible_label) . '</a>';
}

function sant_theme_icon($name) {
    $paths = array(
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'pin' => '<path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
        'navigation' => '<path d="m3 11 18-8-8 18-2-8-8-2Z"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'alert' => '<path d="m12 3 10 18H2L12 3Zm0 6v5m0 3v.1"/>',
    );
    if (isset($paths[$name])) {
        echo '<svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
    }
}

function sant_theme_content($post) {
    if ($post && trim($post->post_content)) {
        echo '<div class="editorial editorial-content">' . apply_filters('the_content', $post->post_content) . '</div>';
    }
}

function sant_theme_emergency() {
    echo '<aside class="rounded-2xl border border-warning/30 bg-warning/10 p-5 sm:p-6" role="note" aria-label="Information urgences">';
    echo '<div class="flex items-start gap-3"><span class="mt-0.5 shrink-0 text-warning">';
    sant_theme_icon('alert');
    echo '</span><div class="text-sm text-ink-950 sm:text-base">';
    echo '<p class="font-display font-semibold text-blue-900">En cas d’urgence vitale, appelez le 15 ou le 112.</p>';
    echo '<p class="mt-1 text-ink-700">Douleur thoracique, gêne respiratoire importante, malaise sévère, déficit neurologique brutal, saignement important, détresse psychique aiguë. Ce site ne permet pas de traiter les urgences médicales.</p>';
    echo '</div></div></aside>';
}

function sant_theme_contact_details($post_id = 0, $show_email = true) {
    $telephone = $post_id ? sant_theme_meta($post_id, 'telephone') : sant_theme_setting('telephone');
    $email = $post_id ? sant_theme_meta($post_id, 'email') : sant_theme_setting('contact.general');
    if ($telephone) {
        echo '<p><a class="text-link" href="tel:' . esc_attr(preg_replace('/[^+0-9]/', '', $telephone)) . '">' . esc_html($telephone) . '</a></p>';
    }
    if ($show_email && is_email($email)) {
        echo '<p><a class="text-link" href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a></p>';
    }
}

function sant_theme_nav($variant = '') {
    $items = array(
        'L’équipe' => home_url('/#equipe'),
        'Les lieux' => home_url('/#lieux'),
    );
    if (sant_theme_page('projet-de-sante')) {
        $items['Projet de santé'] = home_url('/#projet-de-sante');
    }
    $contact = sant_theme_page_url('contact');
    if ($contact) {
        $items['Contact'] = $contact;
    }
    $classes = array(
        'desktop' => 'relative flex h-10 items-center whitespace-nowrap rounded-lg px-2.5 text-sm font-medium leading-none text-ink-700 transition-colors duration-200 hover:bg-blue-100/60 hover:text-blue-900 aria-[current=location]:bg-blue-100 aria-[current=location]:text-blue-900 xl:px-3 xl:text-[0.92rem]',
        'mobile' => 'block rounded-lg px-3 py-2.5 text-ink-950 hover:bg-blue-100 aria-[current=location]:bg-blue-100',
    );
    foreach ($items as $label => $url) {
        echo '<li><a href="' . esc_url($url) . '"';
        if (isset($classes[$variant])) {
            echo ' class="' . esc_attr($classes[$variant]) . '" data-section-link';
        }
        echo '>' . esc_html($label) . '</a></li>';
    }
}

add_action('wp_head', function () {
    if (is_singular()) {
        $post = get_queried_object();
        $description = has_excerpt($post) ? get_the_excerpt($post) : sant_theme_setting('description');
    } else {
        $description = sant_theme_setting('description');
    }
    if ($description) {
        echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($description)) . '">' . "\n";
    }
    echo '<meta name="theme-color" content="#023250">' . "\n";
});
