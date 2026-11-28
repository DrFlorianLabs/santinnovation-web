<?php
defined('ABSPATH') || exit;
$places = $args['places'] ?? sant_theme_posts('sant_lieu');
$places = array_values(array_filter($places, function ($place) {
    return $place instanceof WP_Post && $place->post_type === 'sant_lieu'
        && ($place->post_status === 'publish'
            || (is_preview() && get_queried_object_id() === $place->ID && current_user_can('edit_post', $place->ID)));
}));
$detail = $args['detail'] ?? false;
$heading = ($args['heading'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
$sites = array();
foreach ($places as $index => $place) {
    $latitude = sant_theme_meta($place->ID, 'latitude');
    $longitude = sant_theme_meta($place->ID, 'longitude');
    if (sant_theme_meta($place->ID, 'adresseVerifiee', false)
        && is_numeric($latitude) && is_numeric($longitude)
        && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180) {
        $sites[] = array('id' => $place->ID, 'numero' => $index + 1, 'nom' => get_the_title($place),
            'adresse' => sant_theme_address($place->ID), 'latitude' => (float) $latitude, 'longitude' => (float) $longitude);
    }
}
?>
<?php if ($places) : ?>
<div class="site-map" data-site-map data-sites="<?php echo esc_attr(wp_json_encode($sites)); ?>">
    <div class="map-column"><div class="map-panel" data-map-panel>
        <div class="map-intro flex flex-col justify-center p-6" data-map-intro><span class="mb-3 text-teal-600"><?php sant_theme_icon('pin'); ?></span><p class="font-display text-lg font-semibold text-blue-900">Situer les lieux de consultation</p><p class="mt-3 text-sm text-ink-700"><?php echo $sites ? 'Vous pouvez afficher le fond de carte IGN pour préparer votre trajet.' : 'La carte sera disponible après vérification des coordonnées des lieux.'; ?></p><noscript><p class="mt-3 text-sm text-ink-700">La carte interactive nécessite JavaScript. Les adresses et les liens d’itinéraire restent utilisables.</p></noscript></div>
        <div class="map-canvas w-full" data-map-canvas hidden role="region" aria-label="Carte interactive des lieux de consultation"></div>
        <div class="map-feedback px-5" data-map-feedback hidden><p class="text-sm text-ink-700" data-map-status role="status" aria-live="polite" aria-atomic="true"></p><button type="button" class="mt-3 rounded-lg border border-blue-900/25 px-3 py-2 text-sm font-semibold text-blue-900 underline underline-offset-4" data-map-retry data-map-activate hidden>Afficher la carte IGN</button></div>
        <?php if ($sites) : ?><p class="map-privacy border-t border-blue-900/10 px-5 py-3 text-xs leading-relaxed text-ink-700">Le bouton « Afficher la carte IGN » charge un service externe qui reçoit votre adresse IP.<?php $privacy = sant_theme_page_url('confidentialite'); if ($privacy) : ?> <a class="underline underline-offset-2" href="<?php echo esc_url($privacy); ?>">Confidentialité</a><?php endif; ?></p><?php endif; ?>
    </div></div>
<ul class="map-locations min-w-0">
    <?php foreach ($places as $index => $place) : ?>
    <li id="lieu-<?php echo esc_attr($place->ID); ?>" tabindex="-1" class="map-location py-6 first:pt-0">
        <article>
            <?php if (!$detail) : ?>
            <div class="flex items-start gap-3">
                <span class="map-site-number" aria-hidden="true"><?php echo esc_html($index + 1); ?></span>
                <<?php echo $heading; ?> class="font-display text-xl font-semibold text-blue-900"><a href="<?php echo esc_url(get_permalink($place)); ?>"><?php echo esc_html(get_the_title($place)); ?></a></<?php echo $heading; ?>>
            </div>
            <address class="mt-3 text-sm not-italic text-ink-700"><?php echo esc_html(sant_theme_meta($place->ID, 'adresse')); ?><br><?php echo esc_html(trim(sant_theme_meta($place->ID, 'codePostal') . ' ' . sant_theme_meta($place->ID, 'ville'))); ?></address>
            <?php endif; ?>
            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <?php foreach (array('horaires' => 'Horaires d’ouverture', 'accessibilite' => 'Accessibilité', 'accesTransport' => 'Transports', 'infosPratiques' => 'Informations pratiques') as $field => $label) :
                    $fallbacks = array('horaires' => 'Horaires non renseignés. Consultez les modalités de chaque professionnel.', 'accessibilite' => 'Conditions d’accès non renseignées. Contactez le professionnel avant votre déplacement.');
                    $value = sant_theme_meta($place->ID, $field) ?: ($fallbacks[$field] ?? '');
                    if ($value) : ?><div><dt class="font-semibold text-blue-900"><?php echo esc_html($label); ?></dt><dd class="mt-1 whitespace-pre-line text-ink-700"><?php echo esc_html($value); ?></dd></div><?php endif; endforeach; ?>
            </dl>
            <?php sant_theme_contact_details($place->ID); ?>
            <div class="mt-5 flex flex-wrap items-center gap-4 text-sm"><?php sant_theme_directions($place); ?><?php if (!$detail) : ?><a class="font-medium text-teal-600 underline underline-offset-4" href="<?php echo esc_url(get_permalink($place)); ?>">Détails et professionnels du lieu</a><?php endif; ?></div>
        </article>
    </li>
    <?php endforeach; ?>
</ul>
</div>
<?php else : ?><p>Les lieux de consultation seront disponibles après publication.</p><?php endif; ?>
