<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?php get_template_part('template-parts/consent'); ?>
<header data-elevate-on-scroll class="glass sticky top-0 z-40 border-b border-white/50 transition-shadow duration-300 data-[elevated=true]:shadow-[var(--shadow-e3)]">
    <div class="mx-auto flex h-16 w-full max-w-[90rem] items-center justify-between gap-3 px-4 md:px-6">
        <a href="<?php echo esc_url(home_url('/#rendez-vous')); ?>" class="flex shrink-0 items-center gap-2.5" aria-label="<?php echo esc_attr(sant_theme_name() . ' — accueil'); ?>">
            <img src="<?php echo esc_url(get_theme_file_uri('/assets/brand/symbole.svg')); ?>" alt="" width="42" height="36">
            <span class="whitespace-nowrap font-display text-lg font-semibold leading-none text-blue-900">
                <?php if (in_array(sant_theme_name(), array("Sant'Innovation", 'Sant’Innovation'), true)) : ?>Sant’<span class="text-brand-gradient">Innovation</span><?php else : echo esc_html(sant_theme_name()); endif; ?>
            </span>
        </a>
        <nav aria-label="Navigation principale" class="hidden min-w-0 xl:block">
            <ul class="flex items-center justify-center"><?php sant_theme_nav('desktop'); ?></ul>
        </nav>
        <div class="flex shrink-0 items-center gap-2.5">
            <div class="hidden sm:block"><?php sant_theme_booking('Rendez-vous', null, 'button-primary button-header'); ?></div>
            <details class="relative xl:hidden" data-mobile-menu>
                <summary class="btn-3d btn-3d-secondary flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-xl text-blue-900" aria-label="Menu de navigation"><?php sant_theme_icon('menu'); ?></summary>
                <div class="surface surface-raised absolute right-0 mt-2 max-h-[70dvh] w-64 max-w-[calc(100vw-2rem)] overflow-y-auto p-2">
                    <ul>
                        <?php sant_theme_nav('mobile'); ?>
                        <li><a class="block rounded-lg px-3 py-2.5 text-ink-950 hover:bg-blue-100" href="<?php echo esc_url(home_url('/#rendez-vous')); ?>">Prendre rendez-vous</a></li>
                    </ul>
                </div>
            </details>
        </div>
    </div>
</header>
<main id="contenu" class="sant-main pb-20 sm:pb-0">
