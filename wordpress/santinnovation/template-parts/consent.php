<?php defined('ABSPATH') || exit; ?>
<section class="consent-panel" data-consent-panel hidden aria-labelledby="audience-consent-title">
  <h2 id="audience-consent-title" data-consent-title tabindex="-1">Mesure d’audience</h2>
  <p id="audience-consent-purpose">Avec votre accord, nous comptons les consultations du site pour en connaître la fréquentation.</p>
  <p class="consent-current" data-consent-current></p>
  <div class="consent-controls" role="group" aria-labelledby="audience-consent-title" aria-describedby="audience-consent-purpose">
    <button type="button" class="consent-choice" data-consent-refuse>Refuser</button>
    <button type="button" class="consent-choice" data-consent-accept>Accepter</button>
  </div>
  <p>Choix conservé 180 jours dans ce navigateur. Modification ou retrait depuis le pied de page. <a href="<?php echo esc_url(sant_theme_page_url('confidentialite', home_url('/confidentialite/'))); ?>">Confidentialité</a></p>
  <button type="button" class="consent-close" data-consent-close hidden>Fermer les préférences</button>
</section>
<p class="consent-announcement" data-consent-announcement role="status" aria-live="polite" aria-atomic="true"></p>
