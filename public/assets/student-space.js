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
          replaceShell(fresh.doc, 'Votre session a expiré. Veuillez vous identifier à nouveau.');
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
    message(notice); steps(); scheduleExpiry();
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
    if (next) {
      replaceShell(doc);
      if (next.dataset.identified === '1') focusSection(shell().querySelector('#documents-title'));
      return;
    }
    if (page === 'verify' || (response.status === 403 && !doc.querySelector('.student-session-form'))) {
      await restoreSpace('Votre session a expiré. Veuillez vous identifier à nouveau.'); return;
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
    if (new URL(response.url).searchParams.get('page') === 'verify') { await restoreSpace('Votre session a expiré. Veuillez vous identifier à nouveau.'); return; }
    if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) throw new Error('Ce document PDF est indisponible.');
    const objectUrl = URL.createObjectURL(await response.blob());
    const link = document.createElement('a'); link.href = objectUrl;
    link.download = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] || 'document.pdf';
    document.body.append(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(objectUrl),30000);
  };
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
    if (url.origin !== location.origin || !['verify','student-depot','student-reclamation','student-logout'].includes(page)) return;
    event.preventDefault(); if (busy) return;
    if (selected && page === 'student-reclamation') url.searchParams.set('type',selected.id);
    const data = new FormData(form);
    run(() => load(url,{method:'POST',body:data}));
  });
  steps(); scheduleExpiry();
})();
