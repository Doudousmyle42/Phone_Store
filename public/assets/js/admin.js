/* Back-office Phone Store : confirmations, aperçu des photos, interrupteurs, mot de passe. Aucun script inline. */
(function () {
  'use strict';

  // Confirmation avant envoi : data-confirm="message" ; data-confirm-if="champ=valeur" la rend conditionnelle.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
      return;
    }
    var condition = form.getAttribute('data-confirm-if');
    if (condition) {
      var parts = condition.split('=');
      var field = form.elements.namedItem(parts[0]);
      if (!field || field.value !== parts[1]) {
        return;
      }
    }
    if (!window.confirm(form.getAttribute('data-confirm'))) {
      event.preventDefault();
    }
  });

  // Interrupteur « En vente » : envoi automatique au changement.
  document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
    form.addEventListener('change', function () {
      form.submit();
    });
  });

  // Afficher / masquer le mot de passe.
  document.querySelectorAll('[data-afficher-mdp]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.querySelector(button.getAttribute('data-afficher-mdp'));
      if (!input) {
        return;
      }
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Masquer' : 'Afficher';
      button.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  // Aperçu des photos choisies (miniatures ajoutées dans la grille).
  document.querySelectorAll('[data-apercu-input]').forEach(function (input) {
    var grid = input.closest('[data-apercu]');
    if (!grid) {
      return;
    }
    input.addEventListener('change', function () {
      grid.querySelectorAll('.photo[data-nouvelle]').forEach(function (node) {
        if (node.firstChild && node.firstChild.src) {
          URL.revokeObjectURL(node.firstChild.src);
        }
        node.remove();
      });
      Array.prototype.forEach.call(input.files || [], function (file) {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
          return;
        }
        var box = document.createElement('div');
        box.className = 'photo';
        box.setAttribute('data-nouvelle', '');
        var img = document.createElement('img');
        img.alt = 'Aperçu : ' + file.name;
        img.src = URL.createObjectURL(file);
        box.appendChild(img);
        grid.appendChild(box);
      });
    });
  });
})();
