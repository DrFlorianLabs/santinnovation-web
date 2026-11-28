<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); $place = get_post();
?>
<section class="relative overflow-hidden border-b border-blue-100">
    <div class="aurora opacity-60" aria-hidden="true"></div>
    <div class="dot-field pointer-events-none absolute inset-0 opacity-25" aria-hidden="true"></div>
    <div class="container-site relative py-12 md:py-16"><p class="text-sm font-semibold uppercase tracking-widest text-teal-600">Lieu de consultation</p><h1 class="mt-2 max-w-3xl text-3xl font-semibold sm:text-4xl lg:text-5xl"><?php the_title(); ?></h1><p class="mt-4 max-w-2xl text-lg text-ink-700"><?php echo esc_html(sant_theme_address(get_the_ID())); ?></p><div class="mt-6 flex flex-wrap gap-4"><?php if (sant_theme_address($place->ID)) : ?><a class="btn-3d btn-3d-primary rounded-xl px-5 py-3 font-medium" href="<?php echo esc_url('https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(sant_theme_address($place->ID))); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr('Itinéraire sur Google Maps vers ' . get_the_title($place) . ' — nouvelle fenêtre'); ?>">Itinéraire sur Google Maps</a><?php endif; ?><a class="btn-3d btn-3d-secondary rounded-xl px-5 py-3 font-medium" href="<?php echo esc_url(sant_theme_page_url('lieux', home_url('/#lieux'))); ?>">Tous les lieux</a></div></div>
</section>
<section class="py-12 md:py-16"><div class="container-site">
    <div class="grid gap-8 md:grid-cols-2">
        <div class="surface p-6"><h2 class="text-2xl font-semibold">Préparer votre venue</h2>
            <?php if (!sant_theme_meta(get_the_ID(), 'adresseVerifiee', false)) : ?><p class="mt-4 text-sm">Adresse à confirmer auprès du professionnel avant votre déplacement.</p><?php endif; ?>
            <dl class="mt-5 space-y-5 text-sm">
                <?php foreach (array('horaires' => 'Horaires d’ouverture', 'accesTransport' => 'Transports', 'accessibilite' => 'Accessibilité du lieu', 'infosPratiques' => 'Informations pratiques') as $field => $label) :
                    $fallbacks = array('horaires' => 'Consultez les modalités de chaque professionnel.', 'accessibilite' => 'Contactez le professionnel pour vérifier les conditions d’accès adaptées à votre situation.');
                    $value = sant_theme_meta(get_the_ID(), $field) ?: ($fallbacks[$field] ?? '');
                    if ($value) : ?><div><dt class="font-semibold"><?php echo esc_html($label); ?></dt><dd class="mt-1 whitespace-pre-line text-ink-700"><?php echo esc_html($value); ?></dd></div><?php endif; endforeach; ?>
            </dl>
            <div class="mt-5 space-y-3 text-sm"><?php sant_theme_contact_details(get_the_ID()); ?></div>
            <?php if (sant_theme_meta(get_the_ID(), 'email')) : ?><p class="mt-2 text-xs text-ink-700">Contact administratif uniquement : aucune information médicale par e-mail.</p><?php endif; ?>
        </div>
        <div><?php if (has_post_thumbnail()) : ?><figure class="mb-5"><?php the_post_thumbnail('large', array('class' => 'w-full rounded-2xl object-cover')); ?><?php if (get_the_post_thumbnail_caption()) : ?><figcaption class="mt-2 text-sm text-ink-500"><?php echo esc_html(get_the_post_thumbnail_caption()); ?></figcaption><?php endif; ?></figure><?php endif; ?><div class="editorial editorial-content"><?php the_content(); ?></div></div>
    </div>
    <?php $professionals = function_exists('santinnovation_professionals_for_location') ? santinnovation_professionals_for_location($place->ID) : array(); ?>
    <h2 class="mt-12 text-2xl font-semibold">Les professionnels de ce lieu</h2><ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3"><?php foreach ($professionals as $professional) : ?><li><?php get_template_part('template-parts/professional-card', null, array('professional' => $professional)); ?></li><?php endforeach; ?></ul>
    <?php if (!$professionals) : ?><p class="mt-5">Consultez l’annuaire pour retrouver les professionnels et leurs lieux de consultation.</p><?php endif; ?>
</div></section>
<?php endwhile; get_footer(); ?>
