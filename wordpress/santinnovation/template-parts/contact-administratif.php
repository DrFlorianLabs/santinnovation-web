<?php
defined('ABSPATH') || exit;
$email = sant_theme_setting('contact.general');
if (!is_email($email)) {
    return;
}
?>
<aside id="courriel-administratif" class="msp-email-notice" aria-labelledby="courriel-administratif-titre">
    <strong id="courriel-administratif-titre"><?php sant_theme_icon('alert'); ?> Messagerie administrative uniquement</strong>
    <p id="courriel-administratif-avertissement">Cette adresse est réservée aux demandes administratives. N’y envoyez aucune demande de soins, aucun résultat d’examen ni aucune autre donnée médicale. Pour votre suivi, contactez votre professionnel de santé par le canal habituel.</p>
    <a href="mailto:<?php echo esc_attr($email); ?>" aria-describedby="courriel-administratif-avertissement"><?php echo esc_html($email); ?></a>
</aside>
