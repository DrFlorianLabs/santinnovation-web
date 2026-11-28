<?php defined('ABSPATH') || exit; ?>
</main>
<footer class="relative mt-24 overflow-hidden bg-blue-950 pb-20 text-white/80 sm:pb-0">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-teal-500/60 to-transparent" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-40 left-1/2 h-80 w-[60rem] -translate-x-1/2 rounded-full bg-teal-500/10 blur-3xl" aria-hidden="true"></div>
    <div class="container-site relative grid grid-cols-1 gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
        <div>
            <a class="flex items-center gap-2.5 text-white" href="<?php echo esc_url(home_url('/')); ?>">
                <img src="<?php echo esc_url(get_theme_file_uri('/assets/brand/symbole-blanc.svg')); ?>" alt="" width="44" height="37">
                <span class="font-display text-lg font-semibold"><?php echo esc_html(sant_theme_name()); ?></span>
            </a>
            <?php if (sant_theme_setting('baseline')) : ?><p class="mt-3 max-w-xs text-sm text-white/70"><?php echo esc_html(sant_theme_setting('baseline')); ?></p><?php endif; ?>
            <?php if (sant_theme_setting('nom')) : ?><p class="mt-4 text-sm text-white/60"><?php echo esc_html(sant_theme_setting('nom')); ?></p><?php endif; ?>
        </div>
        <nav aria-label="Plan du site"><h2 class="font-display text-sm font-semibold uppercase tracking-wide text-white/90">Naviguer</h2><ul class="mt-4 space-y-2 text-sm">
            <li><a href="<?php echo esc_url(sant_theme_page_url('prendre-rendez-vous', home_url('/#rendez-vous'))); ?>">Prendre rendez-vous</a></li>
            <li><a href="<?php echo esc_url(home_url('/#lieux')); ?>">Informations pratiques</a></li>
            <?php sant_theme_nav(); ?>
        </ul></nav>
        <div><h2 class="font-display text-sm font-semibold uppercase tracking-wide text-white/90">Nos lieux</h2><ul class="mt-4 space-y-3 text-sm text-white/70">
            <?php foreach (sant_theme_posts('sant_lieu') as $place) : ?>
                <li class="flex items-start gap-2"><span class="mt-0.5 shrink-0 text-teal-500"><?php sant_theme_icon('pin'); ?></span><span><a href="<?php echo esc_url(get_permalink($place)); ?>"><?php echo esc_html(get_the_title($place)); ?></a><br><span class="text-white/75"><?php echo esc_html(sant_theme_address($place->ID)); ?></span></span></li>
            <?php endforeach; ?>
        </ul></div>
        <div id="contact" tabindex="-1" class="scroll-mt-24"><h2 class="font-display text-sm font-semibold uppercase tracking-wide text-white/90">Contact</h2>
            <?php if (!is_page(array('contact', 'mentions-legales'))) { get_template_part('template-parts/contact-administratif'); } ?>
            <ul class="mt-4 space-y-2 text-sm text-white/70">
                <?php $email = sant_theme_setting('contact.secretariat'); if (is_email($email)) : ?>
                <li><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></li>
                <?php endif; ?>
                <?php $phone = sant_theme_setting('telephone'); if ($phone) : ?><li><a href="tel:<?php echo esc_attr(preg_replace('/[^+0-9]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a></li><?php endif; ?>
                <?php $contact = sant_theme_page_url('contact'); if ($contact) : ?><li><a class="underline underline-offset-4" href="<?php echo esc_url($contact); ?>">Informations de contact</a></li><?php endif; ?>
            </ul>
            <div class="mt-5 flex items-start gap-2 rounded-xl bg-white/5 p-3 text-xs text-white/60 shadow-[inset_0_1px_0_rgba(255,255,255,0.08)] ring-1 ring-white/10"><span class="mt-0.5 shrink-0 text-warning"><?php sant_theme_icon('alert'); ?></span><span>Urgence : appelez le 15 ou le 112. Ce site ne traite pas les urgences médicales.</span></div>
        </div>
    </div>
    <div class="relative border-t border-white/10"><div class="container-site flex flex-col items-center justify-between gap-3 py-5 text-xs text-white/75 sm:flex-row">
        <p>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(sant_theme_name()); ?></p>
        <ul class="flex flex-wrap items-center gap-4"><?php foreach (array('mentions-legales' => 'Mentions légales', 'confidentialite' => 'Confidentialité', 'accessibilite' => 'Accessibilité') as $slug => $label) : $url = sant_theme_page_url($slug); if ($url) : ?>
            <li><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></li>
        <?php endif; endforeach; ?>
            <li><button type="button" class="consent-footer-button" data-consent-open hidden>Mes préférences d’audience</button></li>
            <li><button type="button" class="consent-footer-button" data-consent-withdraw hidden>Retirer mon accord</button></li>
        </ul>
    </div></div>
</footer>
<nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-3 border-t border-blue-100 bg-white/95 backdrop-blur sm:hidden" aria-label="Actions rapides">
    <a class="flex flex-col items-center justify-center gap-0.5 py-2.5 text-xs font-medium text-teal-600" href="<?php echo esc_url(sant_theme_page_url('prendre-rendez-vous', home_url('/#rendez-vous'))); ?>"><?php sant_theme_icon('calendar'); ?>Rendez-vous</a>
    <a class="flex flex-col items-center justify-center gap-0.5 py-2.5 text-xs font-medium text-ink-700" href="<?php echo esc_url(home_url('/#lieux')); ?>"><?php sant_theme_icon('navigation'); ?>Itinéraire</a>
    <a class="flex flex-col items-center justify-center gap-0.5 py-2.5 text-xs font-medium text-ink-700" href="<?php echo esc_url(home_url('/#contact')); ?>"><?php sant_theme_icon('pin'); ?>Contact</a>
</nav>
<?php wp_footer(); ?>
</body>
</html>
