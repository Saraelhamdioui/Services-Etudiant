'use strict';
// Espace Agent : confort de saisie et fenêtre de confirmation. Le serveur revérifie toujours
// le service, le statut et le motif : ce script ne remplace aucun contrôle côté serveur.
const emptyText = value => value.replace(/[\s\u00a0\u200b]+/g, '') === '';
const modal = document.getElementById('agent-modal');
let opener = null;

// Ouvre la fenêtre de confirmation ; appelle onOk() si l'agent confirme.
function ask(form, quote, onOk) {
  const d = form.dataset;
  if (!modal || typeof modal.showModal !== 'function') { if (window.confirm(d.modalText)) onOk(); return; }
  const ok = modal.querySelector('[data-modal-ok]');
  const cancel = modal.querySelector('[data-modal-cancel]');
  const q = modal.querySelector('#agent-modal-quote');
  modal.querySelector('#agent-modal-title').textContent = d.modalTitle;
  modal.querySelector('#agent-modal-text').textContent = d.modalText;
  modal.querySelector('#agent-modal-note').textContent = d.modalNote || '';
  q.textContent = quote || '';
  q.hidden = !quote;
  ok.textContent = d.modalLabel || 'Confirmer';
  ok.className = 'btn ' + (d.modalKind === 'danger' ? 'danger' : 'primary');
  opener = document.activeElement;
  const close = () => { ok.onclick = cancel.onclick = null; modal.close(); if (opener) opener.focus(); };
  ok.onclick = () => { ok.disabled = true; cancel.disabled = true; modal.close(); onOk(); };
  cancel.onclick = close;
  ok.disabled = cancel.disabled = false;
  modal.showModal();
  cancel.focus();
}
if (modal) {
  modal.addEventListener('click', event => { if (event.target === modal) modal.querySelector('[data-modal-cancel]').click(); });
  modal.addEventListener('cancel', event => { event.preventDefault(); modal.querySelector('[data-modal-cancel]').click(); });
}

const send = form => {
  for (const b of form.querySelectorAll('button[type=submit]')) b.disabled = true; // évite le double envoi
  form.submit();
};

for (const form of document.querySelectorAll('.decision-forms form')) {
  const field = form.querySelector('textarea[name="motif"]');
  const slot = form.querySelector('[data-motif-error]');
  const show = message => {
    if (!field) return;
    slot.textContent = message;
    if (message) { slot.setAttribute('role', 'alert'); field.setAttribute('aria-invalid', 'true'); field.setAttribute('aria-describedby', slot.id); }
    else { slot.removeAttribute('role'); field.removeAttribute('aria-invalid'); field.removeAttribute('aria-describedby'); }
  };
  if (field) field.addEventListener('input', () => { if (!emptyText(field.value)) show(''); });
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (field && emptyText(field.value)) { show('Le motif du refus est obligatoire.'); field.focus(); return; }
    ask(form, field ? field.value.trim() : '', () => send(form));
  });
}
window.addEventListener('pageshow', () => { for (const b of document.querySelectorAll('.decision-forms button')) b.disabled = false; });
