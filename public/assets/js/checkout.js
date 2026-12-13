/* Tunnel de commande : amélioration progressive (le site fonctionne sans ce fichier). */
(function () {
  'use strict';

  function formatMontant(n) {
    return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0') + '\u00A0FCFA';
  }

  /* Remise : adresse visible seulement pour les livraisons, frais et total à jour. */
  var radios = document.querySelectorAll('input[name="delivery_mode"]');
  var blocAdresse = document.getElementById('bloc-adresse');
  var recap = document.querySelector('[data-sous-total]');
  var fraisEl = document.getElementById('recap-frais');
  var totalEl = document.getElementById('recap-total');

  function majRemise() {
    var choisi = document.querySelector('input[name="delivery_mode"]:checked');
    if (!choisi) { return; }
    if (blocAdresse) { blocAdresse.hidden = choisi.getAttribute('data-adresse') !== '1'; }
    if (recap && fraisEl && totalEl) {
      var frais = parseInt(choisi.getAttribute('data-frais'), 10) || 0;
      var sousTotal = parseInt(recap.getAttribute('data-sous-total'), 10) || 0;
      fraisEl.textContent = frais > 0 ? formatMontant(frais) : 'Gratuit';
      totalEl.textContent = formatMontant(sousTotal + frais);
    }
  }
  for (var i = 0; i < radios.length; i++) {
    radios[i].addEventListener('change', majRemise);
  }
  majRemise();

  /* Boutons « Copier » : cachés sans JS (attribut hidden). */
  var boutons = document.querySelectorAll('[data-copier]');
  function copier(texte) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(texte);
    }
    return new Promise(function (resolve, reject) {
      var champ = document.createElement('textarea');
      champ.value = texte;
      champ.setAttribute('readonly', '');
      champ.className = 'sr-only';
      document.body.appendChild(champ);
      champ.select();
      try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
      document.body.removeChild(champ);
    });
  }
  Array.prototype.forEach.call(boutons, function (bouton) {
    bouton.hidden = false;
    var libelle = bouton.lastChild;
    bouton.addEventListener('click', function () {
      copier(bouton.getAttribute('data-copier')).then(function () {
        var avant = libelle.textContent;
        libelle.textContent = 'Copié';
        setTimeout(function () { libelle.textContent = avant; }, 1800);
      });
    });
  });

  /* Erreurs : le focus va au résumé pour que les lecteurs d'écran l'annoncent. */
  var resume = document.querySelector('.resume-erreurs');
  if (resume) { resume.focus(); }
})();
