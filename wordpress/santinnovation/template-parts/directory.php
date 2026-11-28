<?php
defined('ABSPATH') || exit;
$professionals = sant_theme_posts('sant_pro');
$places = sant_theme_posts('sant_lieu');
$roles = array();
foreach ($professionals as $professional) {
    $roles = array_merge($roles, sant_theme_roles($professional->ID));
}
$roles = array_unique($roles);
$labels = sant_theme_profession_labels();
?>
<div data-directory>
    <?php if ($professionals) : ?>
    <form class="<?php echo !empty($args['home']) ? 'home-filters mt-7 grid gap-4 py-5 md:grid-cols-3' : 'surface mb-8 grid gap-4 p-5 md:grid-cols-3'; ?>" data-filters hidden role="search" aria-label="Filtrer les professionnels">
        <div>
            <label for="pro-name" class="block text-sm font-semibold">Nom ou compétence</label>
            <input id="pro-name" class="filter-input" type="search" autocomplete="off" placeholder="Rechercher un professionnel">
        </div>
        <div>
            <label for="pro-profession" class="block text-sm font-semibold">Profession</label>
            <select id="pro-profession" class="filter-input">
                <option value="">Toutes les professions</option>
                <?php foreach ($roles as $role) : ?>
                    <option value="<?php echo esc_attr($role); ?>"><?php echo esc_html($labels[$role] ?? $role); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="pro-lieu" class="block text-sm font-semibold">Lieu de consultation</label>
            <select id="pro-lieu" class="filter-input">
                <option value="">Tous les lieux</option>
                <?php foreach ($places as $place) : ?>
                    <option value="<?php echo esc_attr($place->ID); ?>"><?php echo esc_html(get_the_title($place)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <p class="mb-5 mt-5 text-sm text-ink-700" data-results role="status" aria-live="polite"><?php echo esc_html(count($professionals) . ' professionnel' . (count($professionals) > 1 ? 's' : '')); ?></p>
    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($professionals as $professional) : ?>
        <li data-pro data-name="<?php echo esc_attr(sant_theme_search_text($professional)); ?>" data-professions="<?php echo esc_attr(wp_json_encode(sant_theme_roles($professional->ID))); ?>" data-lieux="<?php echo esc_attr(wp_json_encode(array_map('strval', (array) sant_theme_meta($professional->ID, 'lieux', array())))); ?>">
            <?php get_template_part('template-parts/professional-card', null, array('professional' => $professional, 'heading' => $args['heading'] ?? 'h3', 'plain' => !empty($args['home']))); ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <p data-empty hidden class="py-6">Aucun professionnel ne correspond à ces critères. Essayez une autre recherche.</p>
    <noscript><p class="mt-5 text-sm text-ink-700">Tous les professionnels sont affichés. Les filtres nécessitent JavaScript ; les fiches et les rendez-vous restent accessibles.</p></noscript>
    <?php else : ?><p>Les fiches de l’équipe seront disponibles après publication.</p><?php endif; ?>
</div>
