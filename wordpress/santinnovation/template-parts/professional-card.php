<?php
defined('ABSPATH') || exit;
$professional = $args['professional'];
$heading = ($args['heading'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
$plain = !empty($args['plain']);
$places = sant_theme_places_for($professional->ID);
$domains = (array) sant_theme_meta($professional->ID, 'domaines', array());
$initials = wp_html_excerpt(sant_theme_meta($professional->ID, 'prenom'), 1, '') . wp_html_excerpt(sant_theme_meta($professional->ID, 'nom'), 1, '');
?>
<div class="h-full<?php echo $plain ? '' : ' tilt-scene'; ?>">
    <article class="relative flex h-full flex-col <?php echo $plain ? 'home-professional py-6' : 'tilt surface p-5'; ?>">
        <?php if (!$plain) : ?><span class="tilt-glare" aria-hidden="true"></span><?php endif; ?>
        <div class="tilt-pop-sm flex items-center gap-4">
            <?php if (has_post_thumbnail($professional)) : ?>
                <figure class="shrink-0"><?php echo get_the_post_thumbnail($professional, 'thumbnail', array('class' => 'h-16 w-16 rounded-full object-cover shadow-[0_6px_16px_-4px_rgba(18,50,74,0.35)] ring-2 ring-white', 'loading' => 'lazy')); ?><?php $caption = get_the_post_thumbnail_caption($professional); if ($caption) : ?><figcaption class="mt-2 max-w-32 text-xs text-ink-500"><?php echo esc_html($caption); ?></figcaption><?php endif; ?></figure>
            <?php else : ?>
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-gradient-to-b from-sage-100 to-sage-500/30 font-display text-lg font-semibold text-sage-700 shadow-[inset_0_1px_0_rgba(255,255,255,0.8),0_6px_16px_-4px_rgba(30,77,58,0.25)] ring-2 ring-white" aria-hidden="true"><?php echo esc_html(strtoupper($initials)); ?></span>
            <?php endif; ?>
            <div class="min-w-0">
                <<?php echo $heading; ?> class="font-display text-lg font-semibold text-blue-900"><a class="hover:underline" href="<?php echo esc_url(get_permalink($professional)); ?>"><?php echo esc_html(get_the_title($professional)); ?></a></<?php echo $heading; ?>>
                <p class="text-sm font-medium text-teal-600"><?php echo esc_html(sant_theme_meta($professional->ID, 'professionLabel')); ?></p>
            </div>
        </div>
        <?php if (trim($professional->post_content)) : ?><div class="mt-3 text-sm text-ink-700"><?php sant_theme_content($professional); ?></div><?php endif; ?>
        <?php if ($places) : ?>
            <ul class="mt-4 space-y-3 text-sm text-ink-700">
                <?php foreach ($places as $place) : ?><li><p class="flex items-start gap-1.5"><?php sant_theme_icon('pin'); ?><span><?php echo esc_html(sant_theme_meta($place->ID, 'adresse')); ?><br><?php echo esc_html(trim(sant_theme_meta($place->ID, 'codePostal') . ' ' . sant_theme_meta($place->ID, 'ville'))); ?></span></p><div class="mt-2"><?php sant_theme_directions($place); ?></div></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($domains) : ?><ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Compétences"><?php foreach ($domains as $domain) : ?><li class="rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-700 shadow-[inset_0_1px_0_rgba(255,255,255,0.7)]"><?php echo esc_html($domain); ?></li><?php endforeach; ?></ul><?php endif; ?>
        <div class="tilt-pop-sm mt-auto flex flex-wrap items-center gap-3 pt-6">
            <?php sant_theme_booking('Rendez-vous', sant_theme_meta($professional->ID, 'doctolibUrl'), 'button-primary', 'Prendre rendez-vous avec ' . get_the_title($professional) . ' sur Doctolib — nouvelle fenêtre'); ?>
            <a class="text-sm font-medium text-blue-900 hover:text-teal-600" href="<?php echo esc_url(get_permalink($professional)); ?>">Voir la fiche</a>
        </div>
    </article>
</div>
