<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
    the_post();
    $slug = get_post_field('post_name', get_the_ID());
    $eyebrows = array('equipe' => 'Votre professionnel', 'lieux' => 'Plusieurs lieux, une même coordination', 'projet-de-sante' => 'Notre organisation collective', 'contact' => 'Nous écrire', 'prendre-rendez-vous' => 'En ligne, 24h/24');
    $wide = in_array($slug, array('equipe', 'lieux', 'informations-pratiques', 'prendre-rendez-vous', 'contact'), true);
?>
<section class="relative overflow-hidden border-b border-blue-100">
    <div class="aurora opacity-60" aria-hidden="true"></div>
    <div class="dot-field pointer-events-none absolute inset-0 opacity-25" aria-hidden="true"></div>
    <div class="container-site relative py-12 md:py-16">
        <?php if (isset($eyebrows[$slug])) : ?><p class="text-sm font-semibold uppercase tracking-widest text-teal-600"><?php echo esc_html($eyebrows[$slug]); ?></p><?php endif; ?>
        <h1 class="mt-2 max-w-3xl text-3xl font-semibold sm:text-4xl lg:text-5xl"><?php the_title(); ?></h1>
        <?php if (has_excerpt()) : ?><p class="mt-4 max-w-2xl text-lg text-ink-700"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
        <?php if ($slug === 'prendre-rendez-vous') : ?><div class="mt-6"><?php sant_theme_booking('Ouvrir Doctolib Sant’Innovation', null, 'button-primary button-large'); ?></div><?php endif; ?>
    </div>
</section>
<section class="py-12 md:py-16">
    <div class="container-site<?php echo $wide ? '' : ' max-w-prose'; ?>">
        <?php if (has_post_thumbnail()) : ?><figure class="mb-8"><?php the_post_thumbnail('large', array('class' => 'w-full rounded-2xl')); ?><?php if (get_the_post_thumbnail_caption()) : ?><figcaption><?php echo esc_html(get_the_post_thumbnail_caption()); ?></figcaption><?php endif; ?></figure><?php endif; ?>
        <div class="<?php echo $wide ? 'mb-8 max-w-prose' : ''; ?> editorial editorial-content">
            <?php the_content(); ?>
            <?php if ($slug === 'mentions-legales' && sant_theme_setting('telephone')) : ?>
                <h2>Téléphone de l’éditeur</h2>
                <?php sant_theme_contact_details(0, false); ?>
            <?php endif; ?>
        </div>
        <?php
        if (in_array($slug, array('contact', 'mentions-legales'), true)) {
            get_template_part('template-parts/contact-administratif');
        }
        if ($slug === 'equipe') {
            get_template_part('template-parts/directory', null, array('heading' => 'h2'));
        }
        if (in_array($slug, array('lieux', 'informations-pratiques'), true)) {
            get_template_part('template-parts/places', null, array('heading' => 'h2'));
        }
        ?>
        <?php if ($slug === 'lieux') : ?><div class="surface mt-10 flex items-start gap-3 p-5"><span class="mt-0.5 shrink-0 text-teal-600"><?php sant_theme_icon('pin'); ?></span><p class="text-sm text-ink-700">Les conditions d’accès sont propres à chaque lieu. Consultez sa fiche et contactez votre professionnel si vous avez besoin de précisions avant votre déplacement.</p></div><?php endif; ?>
        <?php if ($slug === 'prendre-rendez-vous') : ?>
            <h2 class="text-2xl font-semibold sm:text-3xl">Directement avec un professionnel</h2>
            <ul class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <?php foreach (sant_theme_posts('sant_pro') as $professional) : ?>
                    <?php if (sant_theme_booking_url(sant_theme_meta($professional->ID, 'doctolibUrl'))) : ?>
                    <li class="surface flex flex-wrap items-center gap-4 p-4">
                        <span class="min-w-0 flex-1"><a class="block font-display font-semibold text-blue-900 hover:underline" href="<?php echo esc_url(get_permalink($professional)); ?>"><?php echo esc_html(get_the_title($professional)); ?></a><span class="block text-sm text-teal-600"><?php echo esc_html(sant_theme_meta($professional->ID, 'professionLabel')); ?></span></span>
                        <?php sant_theme_booking('Rendez-vous', sant_theme_meta($professional->ID, 'doctolibUrl'), 'button-primary', 'Prendre rendez-vous avec ' . get_the_title($professional) . ' sur Doctolib — nouvelle fenêtre'); ?>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <p class="mt-5 text-sm text-ink-500">Seuls les professionnels disposant d’un lien individuel vérifié figurent ici. Vérifiez le professionnel et le lieu avant de réserver. <a class="underline" href="<?php echo esc_url(home_url('/#equipe')); ?>">Consulter toute l’équipe</a>.</p>
        <?php endif; ?>
        <?php if ($slug === 'contact') : ?>
            <?php if (sant_theme_setting('telephone') || sant_theme_setting('adresse') || sant_theme_setting('horaires')) : ?>
            <div class="surface mb-8 p-6"><h2 class="text-xl font-semibold">Coordonnées de la MSP</h2><div class="mt-4 space-y-3 text-sm">
                <?php sant_theme_contact_details(0, false); ?>
                <?php if (sant_theme_setting('adresse')) : ?><p class="whitespace-pre-line"><?php echo esc_html(sant_theme_setting('adresse')); ?></p><?php endif; ?>
                <?php if (sant_theme_setting('horaires')) : ?><p class="whitespace-pre-line"><?php echo esc_html(sant_theme_setting('horaires')); ?></p><?php endif; ?>
            </div></div>
            <?php endif; ?>
            <?php $contacts = array(); foreach (array('secretariat' => array('Secrétariat', 'Questions administratives non urgentes. Pas de demande médicale par e-mail.'), 'coordination' => array('Coordination', 'Professionnels, partenaires et institutions.')) as $key => $details) { $email = sant_theme_setting('contact.' . $key); if (is_email($email)) { $contacts[] = array('email' => $email, 'label' => $details[0], 'description' => $details[1]); } } ?>
            <?php if (!$contacts && !is_email(sant_theme_setting('contact.general'))) : ?><div class="surface mb-6 p-6"><h2 class="text-xl font-semibold">Joindre votre professionnel</h2><p class="mt-3 text-ink-700">Les coordonnées générales de la MSP sont en cours de vérification. Retrouvez les modalités de contact et de rendez-vous auprès de votre professionnel sur Doctolib.</p><div class="mt-5"><?php sant_theme_booking('Consulter Doctolib'); ?></div></div><?php endif; ?>
            <?php if ($contacts) : ?>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <?php foreach ($contacts as $contact) : ?>
                <div class="surface p-6"><h2 class="mt-3 font-display text-lg font-semibold text-blue-900"><?php echo esc_html($contact['label']); ?></h2><a class="mt-1 block break-all font-medium text-teal-600 hover:text-blue-900" href="mailto:<?php echo esc_attr($contact['email']); ?>"><?php echo esc_html($contact['email']); ?></a><p class="mt-2 text-sm text-ink-700"><?php echo esc_html($contact['description']); ?></p></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (in_array($slug, array('contact', 'prendre-rendez-vous', 'informations-pratiques'), true)) : ?><div class="mt-10"><?php sant_theme_emergency(); ?></div><?php endif; ?>
    </div>
</section>
<?php endwhile; get_footer(); ?>
