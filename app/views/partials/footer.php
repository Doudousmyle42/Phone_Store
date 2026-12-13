<?php
/**
 * Pied de page boutique : coordonnées, horaires, liens utiles, mention marques.
 * Le lien vers l'administration n'est volontairement pas affiché.
 */
declare(strict_types=1);
?>
<footer class="pied sur-sombre">
  <div class="conteneur">
    <div class="pied__grille">
      <div>
        <a class="logo" href="<?= e(url('/')) ?>" aria-label="Phone Store, accueil">
          <svg class="logo__picto" aria-hidden="true"><use href="#logo-caddie"/></svg>
          <span class="logo__textes" aria-hidden="true"><span class="logo__nom">Phone Store</span><span class="logo__slogan">Qualité à prix fous</span></span>
        </a>
        <p class="pied__texte">Téléphones, tablettes, TV et accessoires à Libreville.</p>
      </div>
      <div>
        <h2 class="pied__titre">La boutique</h2>
        <address>
          <p><?= e(setting('address')) ?></p>
          <p><?= e(setting('hours_week')) ?></p>
          <p><?= e(setting('hours_sunday')) ?></p>
        </address>
      </div>
      <div>
        <h2 class="pied__titre">Contact</h2>
        <ul>
          <li><a href="<?= e(wa_link('Bonjour Phone Store !')) ?>">WhatsApp <?= e(setting('whatsapp_display')) ?></a></li>
        </ul>
      </div>
      <div>
        <h2 class="pied__titre">Infos</h2>
        <ul>
          <li><a href="<?= e(url('/suivi')) ?>">Suivre ma commande</a></li>
          <li><a href="<?= e(url('/reparations')) ?>">Réparations</a></li>
          <li><a href="<?= e(url('/boutique')) ?>">La boutique</a></li>
          <li><a href="<?= e(url('/mentions-legales')) ?>">Mentions légales</a></li>
          <li><a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a></li>
        </ul>
      </div>
    </div>
    <div class="pied__bas">
      <p>© <?= e(date('Y')) ?> Phone Store</p>
      <p>Noms de marques cités à titre informatif ; Phone Store n'est pas revendeur officiel [À CONFIRMER].</p>
    </div>
  </div>
</footer>
