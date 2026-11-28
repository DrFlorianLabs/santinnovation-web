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
// Geographic corners of the local IGN raster, exported in Web Mercator.
$bounds = array(array(47.24520490480734, 6.005507168924237), array(47.27081166898237, 6.055453498721282));
list($south, $west) = $bounds[0];
list($north, $east) = $bounds[1];
$sites = array();
foreach ($places as $index => $place) {
    $coordinates = sant_theme_coordinates($place->ID);
    if (!$coordinates || $coordinates['latitude'] < $south || $coordinates['latitude'] > $north
        || $coordinates['longitude'] < $west || $coordinates['longitude'] > $east) {
        continue;
    }
    $sites[$place->ID] = $coordinates + array(
        'id' => $place->ID, 'numero' => $index + 1, 'nom' => get_the_title($place),
        'adresse' => sant_theme_address($place->ID), 'itineraire' => sant_theme_directions_url($place),
    );
}
?>
<?php if ($places) : ?>
<div class="site-map" data-site-map data-bounds="<?php echo esc_attr(wp_json_encode($bounds)); ?>" data-sites="<?php echo esc_attr(wp_json_encode(array_values($sites))); ?>">
    <div class="map-column"><div class="map-panel">
        <?php if ($sites) :
            $mercator_y = static function ($lat) { return asinh(tan(deg2rad($lat))); };
            $top = $mercator_y($north);
            $height = $top - $mercator_y($south);
        ?>
        <div class="msp-map-frame">
            <div class="msp-static-plan" data-map-static>
                <img src="<?php echo esc_url(get_theme_file_uri('/assets/plan-besancon.webp')); ?>" alt="Plan des lieux de consultation à Besançon" width="2335" height="1764" loading="eager">
                <?php foreach ($sites as $site) :
                    $x = 100 * ($site['longitude'] - $west) / ($east - $west);
                    $y = 100 * ($top - $mercator_y($site['latitude'])) / $height;
                ?>
                <a class="map-pin" href="#lieu-<?php echo esc_attr($site['id']); ?>" style="<?php echo esc_attr(sprintf('left:%.4F%%;top:%.4F%%', $x, $y)); ?>" aria-label="<?php echo esc_attr('Voir l’adresse de ' . $site['nom']); ?>"><?php echo esc_html($site['numero']); ?></a>
                <?php endforeach; ?>
            </div>
            <div class="map-canvas" data-map-canvas hidden role="region" aria-label="Carte interactive des lieux de consultation"></div>
        </div>
        <p class="msp-map-credit"><a href="https://www.data.gouv.fr/datasets/plan-ign">Fond IGN · Plan IGN</a>, extrait du 28 novembre 2026 · <a href="https://www.etalab.gouv.fr/licence-ouverte-open-licence/">Licence Ouverte 2.0</a></p>
        <p class="p-6 text-sm" data-map-error hidden>Le plan est indisponible. Vous trouverez les adresses et les itinéraires dans la liste des lieux.</p>
        <?php else : ?>
        <p class="p-6 text-sm">Les adresses et les itinéraires des cabinets sont disponibles dans la liste des lieux.</p>
        <?php endif; ?>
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
            <?php if (!isset($sites[$place->ID])) : ?><p class="mt-3 text-sm text-ink-700">Ce lieu ne figure pas sur le plan du quartier.</p><?php endif; ?>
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
