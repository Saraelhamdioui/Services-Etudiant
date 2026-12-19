'use strict';
// Same-page navigation: reuse MVC responses without replacing the browser document.
(() => {
  const main = document.getElementById('content');
  if (!main || !main.querySelector('[data-student-shell]')) return;
  let selected = null, busy = false, expiryTimer;
  const shell = () => main.querySelector('[data-student-shell]');
  const panel = () => shell().querySelector('[data-action-panel]');
  const route = (page, type = selected?.id) => {
    const url = new URL('/', location.origin);
    url.searchParams.set('page', page);
    if (type) url.searchParams.set('type', type);
    return url;
  };
  const message = (text = '', error = false) => {
    const box = shell().querySelector('[data-space-message]');
    box.textContent = text; box.className = error ? 'alert error' : 'alert'; box.hidden = !text;
  };
  const steps = () => {
    const identified = shell().dataset.identified === '1';
    const current = !identified ? 'identity' : selected ? 'action' : 'document';
    for (const el of shell().querySelectorAll('[data-step]')) {
      el.classList.toggle('is-current', el.dataset.step === current);
      el.classList.toggle('is-done', identified && (el.dataset.step === 'identity' || (selected && el.dataset.step === 'document')));
      if (el.dataset.step === current) el.setAttribute('aria-current', 'step'); else el.removeAttribute('aria-current');
    }
  };
  const focusSection = el => {
    if (!el) return;
    el.focus({preventScroll:true});
    el.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block:'start'});
  };
  const read = async (url, options = {}) => {
    const response = await fetch(url, {credentials:'same-origin', cache:'no-store', ...options});
    if (response.status >= 500) throw new Error('Service indisponible. Vérifiez le serveur puis réessayez.');
    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    if (!doc.querySelector('#content')) throw new Error('Réponse du serveur inattendue.');
    return {response, doc, page:new URL(response.url).searchParams.get('page')};
  };
  const run = async task => {
    if (busy) return;
    busy = true; main.setAttribute('aria-busy','true'); message();
    try { await task(); }
    catch (err) { message(err instanceof Error ? err.message : 'Une erreur est survenue.', true); }
    finally {
      busy = false; main.setAttribute('aria-busy','false');
      for (const el of main.querySelectorAll('[data-submit]')) { el.disabled = false; el.removeAttribute('aria-busy'); }
    }
  };
  const scheduleExpiry = () => {
    clearTimeout(expiryTimer);
    if (shell().dataset.identified !== '1') return;
    const until = Number(shell().dataset.sessionUntil) * 1000;
    if (!until) return;
    const check = async () => {
      if (busy) { expiryTimer = setTimeout(check,1000); return; }
      await run(async () => {
        const fresh = await read(route('student', null));
        if (fresh.doc.querySelector('[data-student-shell]')?.dataset.identified !== '1') {
          replaceShell(fresh.doc, 'Votre session a expiré. Veuillez renseigner à nouveau vos informations.');
        }
      });
      if (shell().dataset.identified === '1') expiryTimer = setTimeout(check, 5000);
    };
    expiryTimer = setTimeout(check, Math.max(0, until - Date.now()) + 250);
  };
  const replaceShell = (doc, notice = '') => {
    const next = doc.querySelector('[data-student-shell]');
    if (!next) throw new Error('Impossible de charger l’espace étudiant.');
    const header = doc.querySelector('.topbar');
    if (header) document.querySelector('.topbar').replaceWith(document.importNode(header,true));
    main.replaceChildren(document.importNode(next,true)); selected = null;
    message(notice); steps(); scheduleExpiry(); syncIdentityKeys();
  };
  const restoreSpace = async notice => replaceShell((await read(route('student',null))).doc,notice);
  const selectDocument = link => {
    selected = {id:link.dataset.document,label:link.dataset.label};
    for (const card of shell().querySelectorAll('[data-document]')) {
      card.classList.toggle('is-selected', card === link);
      if (card === link) card.setAttribute('aria-current','true'); else card.removeAttribute('aria-current');
    }
    const actions = shell().querySelector('[data-action-section]');
    actions.hidden = false; actions.querySelector('[data-selected-label]').textContent = selected.label;
    for (const btn of actions.querySelectorAll('[data-action]')) btn.setAttribute('aria-pressed','false');
    panel().replaceChildren(); panel().hidden = true; message(); steps(); focusSection(actions.querySelector('h2'));
  };
  const renderResponse = async ({doc,page,response}) => {
    const next = doc.querySelector('[data-student-shell]');
    if (page === 'verify') { replaceShell(doc, 'Votre session a expiré. Veuillez renseigner à nouveau vos informations.'); return; }
    if (next) {
      replaceShell(doc);
      if (next.dataset.identified === '1') focusSection(shell().querySelector('#documents-title'));
      return;
    }
    if (response.status === 403 && !doc.querySelector('.student-session-form')) {
      await restoreSpace('Votre session a expiré. Veuillez renseigner à nouveau vos informations.'); return;
    }
    if (response.status === 403) { await restoreSpace('Votre formulaire a expiré. Sélectionnez à nouveau votre document.'); return; }
    const target = panel();
    if (!target) throw new Error('Impossible de charger cette démarche.');
    target.replaceChildren(...Array.from(doc.querySelector('#content').childNodes, node => document.importNode(node,true)));
    target.hidden = false;
    // Keep the selected document, without presenting the document picker again.
    const form = target.querySelector('[data-request-form]');
    if (form && selected) {
      const radio = Array.from(form.querySelectorAll('input[name="type"]')).find(r => r.value === selected.id);
      if (radio) { radio.checked = true; form.querySelector('.type-grid').hidden = true; }
    }
    if (typeof initRequestForm === 'function') initRequestForm(target);
    const title = target.querySelector('h1,h2');
    if (title) { title.tabIndex = -1; focusSection(title); }
  };
  const load = async (url,options={}) => renderResponse(await read(url,options));
  const download = async url => {
    const response = await fetch(url,{credentials:'same-origin',cache:'no-store'});
    if (new URL(response.url).searchParams.get('page') === 'verify') { await restoreSpace('Votre session a expiré. Veuillez renseigner à nouveau vos informations.'); return; }
    if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) throw new Error('Ce document PDF est indisponible.');
    const objectUrl = URL.createObjectURL(await response.blob());
    const link = document.createElement('a'); link.href = objectUrl;
    link.download = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] || 'document.pdf';
    document.body.append(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(objectUrl),30000);
  };
  // ---- Identification automatique : plus de bouton, les documents apparaissent sous le formulaire ----
  const IDLE_STATUS = 'Vos documents s’afficheront dès que les trois champs seront remplis.';
  let idTimer, okKey = null, failedKey = null;
  const idForm = () => shell().querySelector('[data-identity-form]');
  const keyOf = f => [f.elements.email.value.trim().toLowerCase(), f.elements.apogee.value.trim(), f.elements.cin.value.trim().toUpperCase()].join('|');
  const complete = f => {
    const v = n => f.elements[n].value.trim();
    return v('email').length <= 190 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v('email')) && /^[0-9]{1,20}$/.test(v('apogee')) && /^[A-Za-z0-9]{2,20}$/.test(v('cin'));
  };
  const setStatus = (text, state = '') => {
    const el = shell().querySelector('[data-identity-status]'); if (!el) return;
    el.textContent = text; el.className = 'identity-status' + (state ? ' is-' + state : '');
  };
  const syncIdentityKeys = () => {
    const f = idForm(); okKey = failedKey = null;
    if (f && shell().dataset.identified === '1') okKey = keyOf(f);
  };
  const hideResults = () => {
    const box = shell().querySelector('[data-student-results]');
    if (box && !box.hidden) { box.hidden = true; box.replaceChildren(); }
    shell().dataset.identified = '0'; selected = null; okKey = null; steps();
  };
  const applyIdentity = (doc, key) => {
    const next = doc.querySelector('[data-student-shell]');
    if (!next) throw new Error('Impossible de charger l’espace étudiant.');
    const header = doc.querySelector('.topbar');
    if (header) document.querySelector('.topbar').replaceWith(document.importNode(header,true));
    const s = shell(), f = idForm();
    const token = next.querySelector('[data-identity-form] input[name="csrf"]')?.value;
    if (token) f.querySelector('input[name="csrf"]').value = token;
    const copy = (from, to) => to.replaceChildren(...Array.from(from.childNodes, n => document.importNode(n,true)));
    copy(next.querySelector('[data-identity-feedback]'), s.querySelector('[data-identity-feedback]'));
    const results = s.querySelector('[data-student-results]'), fresh = next.querySelector('[data-student-results]');
    copy(fresh, results); results.hidden = fresh.hidden;
    s.dataset.identified = next.dataset.identified; s.dataset.sessionUntil = next.dataset.sessionUntil;
    selected = null; steps(); scheduleExpiry();
    if (next.dataset.identified === '1') {
      okKey = key; failedKey = null;
      const count = results.querySelectorAll('[data-document]').length;
      setStatus('Identité vérifiée. ' + (count ? count + ' document' + (count > 1 ? 's' : '') + ' disponible' + (count > 1 ? 's' : '') + ' ci-dessous.' : 'Aucun document disponible pour le moment.'), 'ok');
      results.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block:'nearest'});
    } else {
      okKey = null; failedKey = key;
      setStatus('Vérifiez vos informations pour afficher vos documents.', 'error');
    }
  };
  const verifyIdentity = () => run(async () => {
    const f = idForm(); if (!f || !complete(f)) return;
    const key = keyOf(f);
    if (key === okKey) return;
    setStatus('Vérification en cours…', 'busy');
    try {
      const {doc,response} = await read(f.action, {method:'POST', body:new FormData(f)});
      if (response.status === 403) { await restoreSpace('Votre formulaire a expiré. Saisissez à nouveau vos informations.'); return; }
      applyIdentity(doc, key);
    } catch (err) { setStatus('La vérification n’a pas pu aboutir. Modifiez un champ pour réessayer.', 'error'); throw err; }
  });
  const onIdentityInput = (f, immediate) => {
    clearTimeout(idTimer);
    const key = keyOf(f), ok = complete(f);
    if (shell().dataset.identified === '1' && key !== okKey) hideResults();   // les documents restent cohérents avec la saisie
    if (!ok) { setStatus(IDLE_STATUS); return; }
    if (key === okKey || key === failedKey) return;
    setStatus('Vérification en cours…', 'busy');
    const attempt = () => { if (busy) { idTimer = setTimeout(attempt,300); return; } verifyIdentity(); };
    idTimer = setTimeout(attempt, immediate ? 0 : 900);
  };
  main.addEventListener('input', event => { const f = event.target.closest?.('[data-identity-form]'); if (f) onIdentityInput(f,false); });
  main.addEventListener('change', event => { const f = event.target.closest?.('[data-identity-form]'); if (f) onIdentityInput(f,true); });
  main.addEventListener('keydown', event => {
    const f = event.target.closest?.('[data-identity-form]');
    if (f && event.key === 'Enter') { event.preventDefault(); onIdentityInput(f,true); }
  });
  const markAction = page => { for (const btn of shell().querySelectorAll('[data-action]')) btn.setAttribute('aria-pressed',String(btn.dataset.action === page)); };
  main.addEventListener('click',event => {
    const card = event.target.closest('[data-document]'), action = event.target.closest('[data-action]');
    if (card) { event.preventDefault(); if (!busy) selectDocument(card); return; }
    if (action) {
      event.preventDefault(); if (busy || !selected) return;
      markAction(action.dataset.action); panel().replaceChildren(); panel().hidden=false;
      run(() => load(route(action.dataset.action))); return;
    }
    const anchor = event.target.closest('[data-action-panel] a');
    if (!anchor) return;
    const url = new URL(anchor.href), page = url.searchParams.get('page');
    if (url.origin !== location.origin || !['student','student-depot','student-demandes','student-reclamation','student-suivi','student-document'].includes(page)) return;
    event.preventDefault(); if (busy) return;
    if (page === 'student') { panel().replaceChildren(); panel().hidden=true; markAction(''); focusSection(shell().querySelector('#actions-title')); return; }
    if (page === 'student-document') { run(() => download(url)); return; }
    if (selected) url.searchParams.set('type',selected.id);
    markAction(page); run(() => load(url));
  });
  // Delegated submit also handles forms inserted after identification.
  document.addEventListener('submit',event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
    if (!main.contains(form) && !form.matches('.student-session-form')) return;
    const url = new URL(form.action), page = url.searchParams.get('page');
    if (url.origin !== location.origin || !['student-depot','student-reclamation','student-logout'].includes(page)) return;
    event.preventDefault(); if (busy) return;
    if (selected && page === 'student-reclamation') url.searchParams.set('type',selected.id);
    const data = new FormData(form);
    run(() => load(url,{method:'POST',body:data}));
  });
  steps(); scheduleExpiry(); syncIdentityKeys();
})();
