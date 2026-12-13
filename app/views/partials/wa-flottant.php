<?php
/**
 * Bouton WhatsApp flottant (boutique publique, pas dans le tunnel).
 */
declare(strict_types=1);
?>
<a class="wa-flottant" href="<?= e(wa_link('Bonjour Phone Store, j\'ai une question.')) ?>" aria-label="Écrire à Phone Store sur WhatsApp">
  <svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>WhatsApp
</a>
