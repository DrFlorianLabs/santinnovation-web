<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
    the_post();
    $professional = get_post();
    $places = sant_theme_places_for(get_the_ID());
    $domains = (array) sant_theme_meta(get_the_ID(), 'domaines', array());
    $activities = (array) sant_theme_meta(get_the_ID(), 'activites', array());
    $initials = wp_html_excerpt(sant_theme_meta(get_the_ID(), 'prenom'), 1, '') . wp_html_excerpt(sant_theme_meta(get_the_ID(), 'nom'), 1, '');
?>
<section class="relative overflow-hidden border-b border-blue-100">
    <div class="aurora opacity-60" aria-hidden="true"></div>
    <div class="container-site relative py-12 md:py-16">
        <a class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-700 hover:text-teal-600" href="<?php echo esc_url(sant_theme_page_url('equipe', home_url('/#equipe'))); ?>">← Toute l’équipe</a>
        <div class="mt-6 flex flex-wrap items-center gap-6">
            <?php if (has_post_thumbnail()) : ?><figure class="shrink-0"><?php the_post_thumbnail('medium', array('class' => 'h-28 w-28 rounded-2xl object-cover shadow-[var(--shadow-e3)] ring-2 ring-white')); ?><?php if (get_the_post_thumbnail_caption()) : ?><figcaption class="mt-2 max-w-32 text-xs text-ink-500"><?php echo esc_html(get_the_post_thumbnail_caption()); ?></figcaption><?php endif; ?></figure>
            <?php else : ?><span class="flex h-28 w-28 items-center justify-center rounded-2xl bg-gradient-to-b from-sage-100 to-sage-500/30 font-display text-3xl font-semibold text-sage-700 shadow-[var(--shadow-e2)] ring-2 ring-white" aria-hidden="true"><?php echo esc_html(strtoupper($initials)); ?></span><?php endif; ?>
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-teal-600"><?php echo esc_html(sant_theme_meta(get_the_ID(), 'professionLabel')); ?></p>
                <h1 class="mt-1 text-3xl font-semibold sm:text-4xl"><?php the_title(); ?></h1>
                <?php if ($places) : ?><p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-700"><?php foreach ($places as $place) : ?><span class="inline-flex items-center gap-1.5"><span class="text-sage-500"><?php sant_theme_icon('pin'); ?></span><?php echo esc_html(get_the_title($place) . ' — ' . sant_theme_meta($place->ID, 'adresse')); ?></span><?php endforeach; ?></p><?php endif; ?>
            </div>
        </div>
        <div class="mt-7 flex flex-wrap items-center gap-3"><?php sant_theme_booking('Rendez-vous avec ' . get_the_title(), sant_theme_meta(get_the_ID(), 'doctolibUrl'), 'button-primary button-large'); ?>
            <?php if (sant_theme_meta(get_the_ID(), 'accepteNouveauxPatients', false)) : ?><span class="inline-flex items-center gap-1.5 rounded-full bg-sage-100 px-3.5 py-1.5 text-sm font-medium text-sage-700 ring-1 ring-sage-500/30">Accepte de nouveaux patients</span><?php endif; ?>
        </div>
    </div>
</section>
<section class="py-12 md:py-16"><div class="container-site grid grid-cols-1 gap-10 lg:grid-cols-[minmax(0,1fr)_20rem]">
    <article class="max-w-prose text-ink-950 editorial editorial-content"><?php the_content(); ?></article>
    <aside class="space-y-5">
        <?php if ($activities) : ?><div class="surface p-5"><h2 class="text-xl font-semibold">Activités proposées</h2><ul class="mt-3 space-y-2 text-sm"><?php foreach ($activities as $activity) : ?><li class="text-ink-700"><?php echo esc_html($activity); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <div class="surface p-5"><h2 class="text-xl font-semibold">Lieux et horaires</h2>
            <ul class="mt-4 space-y-4 text-sm">
            <?php foreach ($places as $place) : ?>
                <li><a class="font-semibold underline underline-offset-4" href="<?php echo esc_url(get_permalink($place)); ?>"><?php echo esc_html(get_the_title($place)); ?></a><p class="mt-1 text-ink-700"><?php echo esc_html(sant_theme_address($place->ID)); ?></p>
                    <?php $hours = ''; foreach ((array) sant_theme_meta($professional->ID, 'horairesParLieu', array()) as $row) { if (absint($row['lieu'] ?? 0) === $place->ID) { $hours = $row['horaires'] ?? ''; break; } } ?>
                    <p class="mt-2 whitespace-pre-line text-ink-700"><?php echo esc_html($hours ?: 'Horaires à consulter auprès du professionnel.'); ?></p><div class="mt-2"><?php sant_theme_directions($place, 'Itinéraire vers ' . get_the_title($place)); ?></div>
                </li>
            <?php endforeach; ?>
            </ul>
            <div class="mt-4 space-y-3 text-sm"><?php sant_theme_contact_details(get_the_ID()); ?></div>
            <?php if (sant_theme_meta(get_the_ID(), 'email')) : ?><p class="mt-2 text-xs text-ink-700">Contact professionnel uniquement. N’envoyez aucune information médicale par e-mail.</p><?php endif; ?>
        </div>
        <?php if ($domains) : ?><div class="surface p-5"><h2 class="font-display text-sm font-semibold uppercase tracking-wide text-blue-900">Compétences</h2><ul class="mt-3 flex flex-wrap gap-1.5"><?php foreach ($domains as $domain) : ?><li class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-700"><?php echo esc_html($domain); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <div class="surface p-5"><h2 class="font-display text-sm font-semibold uppercase tracking-wide text-blue-900">En pratique</h2><ul class="mt-3 space-y-2 text-sm text-ink-700">
            <?php if (sant_theme_booking_url(sant_theme_meta(get_the_ID(), 'doctolibUrl'))) : ?><li class="flex items-start gap-2"><span class="mt-0.5 text-teal-600"><?php sant_theme_icon('calendar'); ?></span>Rendez-vous en ligne via la fiche Doctolib du professionnel.</li><?php endif; ?>
            <?php if (sant_theme_meta(get_the_ID(), 'soinsADomicile', false)) : ?><li class="flex items-start gap-2"><span class="mt-0.5 text-teal-600"><?php sant_theme_icon('pin'); ?></span>Soins à domicile selon secteur et disponibilités.</li><?php endif; ?>
            <li class="flex items-start gap-2"><span class="mt-0.5 text-warning"><?php sant_theme_icon('alert'); ?></span>En cas d’urgence vitale : 15 ou 112.</li>
        </ul></div>
    </aside>
</div></section>
<?php endwhile; get_footer(); ?>
