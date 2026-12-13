/* Phone Store : comportements communs (script defer, sans dépendance, aucun inline).
   Sans JavaScript, le menu et les filtres restent utilisables via :target. */
(function () {
  'use strict';

  var racine = document.documentElement;

  /* ----- Panneaux plein écran (menu mobile, tiroir de filtres) -----
     Bouton/lien : data-panneau="id-du-panneau" (ouvre/ferme),
     lien de fermeture : data-panneau-fermer="id-du-panneau". */
  function panneau(id) {
    return id ? document.getElementById(id) : null;
  }

  function reglerPanneau(zone, ouvrir) {
    if (!zone) { return; }
    zone.classList.toggle('est-ouvert', ouvrir);
    document.querySelectorAll('[data-panneau="' + zone.id + '"]').forEach(function (b) {
      b.setAttribute('aria-expanded', ouvrir ? 'true' : 'false');
    });
    racine.classList.toggle('menu-ouvert', document.querySelector('.menu.est-ouvert, .filtres.est-ouvert') !== null);
    if (ouvrir) {
      var premier = zone.querySelector('a[href], button, input, select');
      if (premier) { premier.focus(); }
    }
  }

  document.querySelectorAll('[data-panneau]').forEach(function (declencheur) {
    declencheur.setAttribute('aria-expanded', 'false');
    declencheur.addEventListener('click', function (ev) {
      var zone = panneau(declencheur.getAttribute('data-panneau'));
      if (!zone) { return; }
      ev.preventDefault();
      var ouvert = zone.classList.contains('est-ouvert');
      reglerPanneau(zone, !ouvert);
      if (ouvert) { declencheur.focus(); }
    });
  });

  document.querySelectorAll('[data-panneau-fermer]').forEach(function (lien) {
    lien.addEventListener('click', function (ev) {
      var zone = panneau(lien.getAttribute('data-panneau-fermer'));
      if (!zone) { return; }
      ev.preventDefault();
      reglerPanneau(zone, false);
      var declencheur = document.querySelector('[data-panneau="' + zone.id + '"]');
      if (declencheur) { declencheur.focus(); }
    });
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape') { return; }
    document.querySelectorAll('.menu.est-ouvert, .filtres.est-ouvert').forEach(function (zone) {
      reglerPanneau(zone, false);
    });
  });

  // Un lien du menu qui pointe vers la page courante referme le panneau
  document.querySelectorAll('.menu a[href], .filtres__bas a[href]').forEach(function (a) {
    a.addEventListener('click', function () {
      var zone = a.closest('.menu, .filtres');
      if (zone) { reglerPanneau(zone, false); }
    });
  });

  /* ----- Soumission automatique du tri -----
     data-auto-submit sur le select (ou sur le formulaire). */
  function soumettre(form) {
    if (!form) { return; }
    if (typeof form.requestSubmit === 'function') { form.requestSubmit(); } else { form.submit(); }
  }

  document.querySelectorAll('select[data-auto-submit], select#tri, select[name="tri"]').forEach(function (select) {
    select.addEventListener('change', function () { soumettre(select.form); });
  });
  document.querySelectorAll('form[data-auto-submit]').forEach(function (form) {
    form.addEventListener('change', function () { soumettre(form); });
  });

  /* ----- Boutons « copier » : data-copier="texte" ----- */
  var annonce = null;
  function direCopie(message) {
    if (!annonce) {
      annonce = document.createElement('p');
      annonce.className = 'sr-only';
      annonce.setAttribute('role', 'status');
      document.body.appendChild(annonce);
    }
    annonce.textContent = '';
    window.setTimeout(function () { annonce.textContent = message; }, 50);
  }

  function copierTexte(texte) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(texte);
    }
    return new Promise(function (resolve, reject) {
      var zone = document.createElement('textarea');
      zone.value = texte;
      zone.setAttribute('readonly', '');
      zone.className = 'sr-only';
      document.body.appendChild(zone);
      zone.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(zone);
      if (ok) { resolve(); } else { reject(new Error('copie impossible')); }
    });
  }

  document.querySelectorAll('[data-copier]').forEach(function (bouton) {
    bouton.addEventListener('click', function (ev) {
      ev.preventDefault();
      var texte = bouton.getAttribute('data-copier') || '';
      var libelle = bouton.querySelector('[data-copier-libelle]');
      var original = libelle ? libelle.textContent : '';
      copierTexte(texte).then(function () {
        bouton.classList.add('est-copie');
        if (libelle) { libelle.textContent = bouton.getAttribute('data-copie-ok') || 'Copié'; }
        direCopie('Copié dans le presse-papiers');
        window.setTimeout(function () {
          bouton.classList.remove('est-copie');
          if (libelle) { libelle.textContent = original; }
        }, 2000);
      }).catch(function () {
        direCopie('Copie impossible, sélectionne le texte à la main');
      });
    });
  });

  /* ----- Galerie produit -----
     Vignette : <button data-galerie="URL" data-alt="texte">. Image principale : <img data-galerie-principale>. */
  var principale = document.querySelector('[data-galerie-principale]');
  var vignettes = document.querySelectorAll('[data-galerie]');
  vignettes.forEach(function (vignette) {
    vignette.addEventListener('click', function (ev) {
      if (!principale) { return; }
      ev.preventDefault();
      var source = vignette.getAttribute('data-galerie');
      var image = vignette.querySelector('img');
      if (!source && image) { source = image.getAttribute('src'); }
      if (!source) { return; }
      principale.removeAttribute('srcset');
      principale.setAttribute('src', source);
      principale.setAttribute('alt', vignette.getAttribute('data-alt') || (image ? image.getAttribute('alt') || '' : ''));
      vignettes.forEach(function (autre) {
        autre.setAttribute('aria-current', autre === vignette ? 'true' : 'false');
      });
    });
  });

  /* ----- Confirmation : data-confirm="message" sur un formulaire ou un bouton d'envoi ----- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm') || 'Confirmer ?')) { ev.preventDefault(); }
    });
  });
  document.querySelectorAll('button[data-confirm], input[type="submit"][data-confirm]').forEach(function (bouton) {
    bouton.addEventListener('click', function (ev) {
      if (!window.confirm(bouton.getAttribute('data-confirm') || 'Confirmer ?')) { ev.preventDefault(); }
    });
  });

  /* ----- Anti double envoi : le bouton passe en aria-busy après l'envoi d'un formulaire ----- */
  document.querySelectorAll('form[data-busy]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) { return; }
      var bouton = form.querySelector('button[type="submit"], button:not([type])');
      if (bouton) { bouton.setAttribute('aria-busy', 'true'); }
    });
  });
})();
