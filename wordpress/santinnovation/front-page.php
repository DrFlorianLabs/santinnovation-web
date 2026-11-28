<?php
defined('ABSPATH') || exit;
get_header();
$home = is_page() ? get_queried_object() : sant_theme_page('accueil');
$places = sant_theme_posts('sant_lieu');
$team = sant_theme_page('equipe');
$locations_page = sant_theme_page('lieux');
$project = sant_theme_page('projet-de-sante');
get_template_part('template-parts/decorative-backdrop');
?>
<section id="rendez-vous" tabindex="-1" data-home-section aria-labelledby="accueil-title" class="home-scene home-hero relative">
    <div class="home-scene-content container-site grid items-center gap-12 py-16 md:py-24 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,.75fr)]">
        <div class="min-w-0">
            <p class="home-kicker text-sm font-semibold uppercase tracking-wider text-teal-600">Maison de santé pluriprofessionnelle<?php if (sant_theme_setting('ville')) : ?> · <?php echo esc_html(sant_theme_setting('ville')); ?><?php endif; ?></p>
            <h1 id="accueil-title" class="mt-4 max-w-3xl hyphens-auto text-4xl font-semibold sm:text-5xl"><?php echo esc_html($home ? get_the_title($home) : sant_theme_name()); ?></h1>
            <?php $intro = $home && has_excerpt($home) ? get_the_excerpt($home) : sant_theme_setting('description'); ?>
            <?php if ($intro) : ?><p class="mt-5 max-w-2xl text-lg text-ink-700"><?php echo esc_html($intro); ?></p><?php endif; ?>
            <div class="mt-7 flex flex-wrap items-center gap-3">
                <?php sant_theme_booking('Prendre rendez-vous', null, 'button-primary button-large'); ?>
                <a href="#equipe" class="btn-3d btn-3d-secondary inline-flex items-center gap-2 rounded-xl px-5 py-3.5 font-medium text-blue-900">Trouver un professionnel <?php sant_theme_icon('arrow'); ?></a>
            </div>
            <p class="mt-4 text-sm text-ink-700">Les modalités et disponibilités sont précisées sur la fiche de chaque professionnel.</p>
            <a href="#lieux" class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-teal-600 underline underline-offset-4 lg:hidden"><?php sant_theme_icon('pin'); ?>Adresses, horaires et accès</a>
            <div class="home-editorial mt-5 max-w-prose text-sm"><?php sant_theme_content($home); ?></div>
        </div>
        <aside aria-label="Les lieux de consultation" class="home-visit hidden min-w-0 lg:block">
            <div class="flex items-center gap-4">
                <img src="<?php echo esc_url(get_theme_file_uri('/assets/brand/symbole.svg')); ?>" alt="" width="56" height="47">
                <div class="min-w-0"><p class="font-display text-xl font-semibold text-blue-900"><?php echo esc_html(sant_theme_name()); ?></p><p class="mt-1 text-sm text-ink-700"><?php echo esc_html(sant_theme_setting('baseline')); ?></p></div>
            </div>
            <p class="mt-6 text-sm font-semibold text-blue-900">Préparer votre venue</p>
            <ul class="mt-2 divide-y divide-blue-100">
                <?php foreach ($places as $place) : ?>
                <li><a href="#lieu-<?php echo esc_attr($place->ID); ?>" class="flex items-center gap-3 py-3 text-sm hover:underline">
                    <?php sant_theme_icon('pin'); ?><span class="min-w-0 flex-1"><span class="block font-semibold text-blue-900"><?php echo esc_html(get_the_title($place)); ?></span><span class="block text-ink-700"><?php echo esc_html(sant_theme_meta($place->ID, 'secteur') ?: sant_theme_meta($place->ID, 'ville')); ?></span></span><?php sant_theme_icon('arrow'); ?>
                </a></li>
                <?php endforeach; ?>
            </ul>
            <?php if (!$places) : ?><p class="mt-3 text-sm text-ink-700">Les lieux de consultation seront présentés après validation.</p><?php endif; ?>
            <a href="#lieux" class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-teal-600 underline underline-offset-4">Adresses, horaires et accès <?php sant_theme_icon('arrow'); ?></a>
        </aside>
    </div>
</section>
<section id="equipe" tabindex="-1" data-home-section aria-labelledby="equipe-title" class="home-scene home-section py-12 md:py-16">
    <div class="home-scene-content container-site">
        <div class="home-section-heading max-w-prose">
            <p class="home-kicker text-sm font-semibold uppercase tracking-wider text-teal-600">Votre professionnel</p>
            <h2 id="equipe-title" class="mt-3 text-3xl font-semibold sm:text-4xl">L’équipe</h2>
            <p class="mt-4 text-ink-700"><?php echo esc_html($team && has_excerpt($team) ? get_the_excerpt($team) : 'Retrouvez tous les professionnels, leurs lieux de consultation et leurs modalités de rendez-vous.'); ?></p>
        </div>
        <div class="home-editorial mt-4 max-w-prose"><?php sant_theme_content($team); ?></div>
        <?php get_template_part('template-parts/directory', null, array('home' => true)); ?>
    </div>
</section>
<section id="lieux" tabindex="-1" data-home-section aria-labelledby="lieux-title" class="home-scene home-section home-locations py-12 md:py-16">
    <div class="home-scene-content container-site">
        <div class="home-section-heading max-w-prose">
            <p class="home-kicker text-sm font-semibold uppercase tracking-wider text-teal-600">Préparer votre consultation</p>
            <h2 id="lieux-title" class="mt-3 text-3xl font-semibold sm:text-4xl">Nos lieux de consultation</h2>
            <p class="mt-4 text-ink-700"><?php echo esc_html($locations_page && has_excerpt($locations_page) ? get_the_excerpt($locations_page) : 'Vérifiez le lieu indiqué dans votre rendez-vous.'); ?></p>
        </div>
        <div class="home-editorial mt-4 max-w-prose"><?php sant_theme_content($locations_page); ?></div>
        <div class="home-map mt-8"><?php get_template_part('template-parts/places'); ?></div>
    </div>
</section>
<section id="projet-de-sante" tabindex="-1" data-home-section aria-labelledby="projet-title" class="home-scene home-section home-project py-16 md:py-24">
    <div class="home-scene-content container-site home-editorial-layout">
        <div class="home-section-heading">
            <p class="home-kicker text-sm font-semibold uppercase tracking-wider text-teal-600">Notre organisation collective</p>
            <h2 id="projet-title" class="mt-3 text-3xl font-semibold sm:text-4xl">Le projet de santé</h2>
            <?php if ($project && has_excerpt($project)) : ?><p class="mt-5 text-lg text-ink-700"><?php echo esc_html(get_the_excerpt($project)); ?></p><?php endif; ?>
        </div>
        <div class="home-editorial max-w-prose">
            <?php if ($project) : sant_theme_content($project); else : ?><p>La présentation du projet de santé sera publiée ici après validation par l’équipe.</p><?php endif; ?>
            <?php if ($project && has_post_thumbnail($project)) : ?><figure class="mt-8"><?php echo get_the_post_thumbnail($project, 'large', array('class' => 'aspect-video w-full object-cover', 'loading' => 'lazy')); ?></figure><?php endif; ?>
        </div>
    </div>
</section>
<div class="home-scene-content container-site pb-8"><?php sant_theme_emergency(); ?></div>
<?php get_footer(); ?>
