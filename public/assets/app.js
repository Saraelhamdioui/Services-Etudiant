'use strict';
const toggle = document.querySelector('[data-password]');
if (toggle) toggle.addEventListener('click', () => {
  const field = document.getElementById('password');
  const visible = field.type === 'password';
  field.type = visible ? 'text' : 'password';
  toggle.setAttribute('aria-pressed', String(visible));
  toggle.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
});
for (const form of document.querySelectorAll('form[data-confirm]')) {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
}
