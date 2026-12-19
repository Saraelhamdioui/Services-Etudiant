'use strict';
// Same-page navigation: reuse MVC responses without replacing the browser document.
(() => {
  const main = document.getElementById('content');
  if (!main || !main.querySelector('[data-student-shell]')) return;
  let busy = false, expiryTimer;
  const shell = () => main.querySelector('[data-student-shell]');
  const panel = () => shell().querySelector('[data-action-panel]');
  const route = page => {
    const url = new URL('/', location.origin);
    url.searchParams.set('page', page);
    return url;
  };
  const message = (text = '', error = false) => {
    const box = shell().querySelector('[data-space-message]');
    box.textContent = text; box.className = error ? 'alert error' : 'alert'; box.hidden = !text;
  };
  const steps = () => {
    const identified = shell().dataset.identified === '1';
    const current = identified ? 'action' : 'identity';
    for (const el of shell().querySelectorAll('[data-step]')) {
      el.classList.toggle('is-current', el.dataset.step === current);
      el.classList.toggle('is-done', identified && el.dataset.step === 'identity');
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
    for (const choice of main.querySelectorAll('input[data-action], input[data-tracking-action]')) choice.disabled = true;
    try { await task(); }
    catch (err) { message(err instanceof Error ? err.message : 'Une erreur est survenue.', true); }
    finally {
      busy = false; main.setAttribute('aria-busy','false');
      for (const choice of main.querySelectorAll('input[data-action], input[data-tracking-action]')) choice.disabled = false;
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
        const fresh = await read(route('student'));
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
    if (!next) throw new Error('Impossible de charger vos démarches.');
    const header = doc.querySelector('.topbar');
    if (header) document.querySelector('.topbar').replaceWith(document.importNode(header,true));
    main.replaceChildren(document.importNode(next,true));
    message(notice); steps(); scheduleExpiry(); syncIdentityKeys();
  };
  const restoreSpace = async notice => replaceShell((await read(route('student'))).doc,notice);
  const renderResponse = async ({doc,page,response}) => {
    const next = doc.querySelector('[data-student-shell]');
    if (page === 'verify') { replaceShell(doc, 'Votre session a expiré. Veuillez renseigner à nouveau vos informations.'); return; }
    if (next) {
      replaceShell(doc);
      const receipt = shell().querySelector('[data-submission-receipt]');
      if (receipt) focusSection(receipt);
      else if (next.dataset.identified === '1') focusSection(shell().querySelector('#actions-title'));
      return;
    }
    if (response.status === 403 && !doc.querySelector('.student-session-form')) {
      await restoreSpace('Votre session a expiré. Veuillez renseigner à nouveau vos informations.'); return;
    }
    if (response.status === 403) { await restoreSpace('Votre formulaire a expiré. Sélectionnez à nouveau votre démarche.'); return; }
    const target = panel();
    if (!target) throw new Error('Impossible de charger cette démarche.');
    target.replaceChildren(...Array.from(doc.querySelector('#content').childNodes, node => document.importNode(node,true)));
    target.hidden = false;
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
  // ---- Identification automatique : plus de bouton, les 3 démarches apparaissent sous le formulaire ----
  const IDLE_STATUS = 'Les démarches se déverrouillent automatiquement.';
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
    shell().dataset.identified = '0'; okKey = null; steps();
  };
  const applyIdentity = (doc, key) => {
    const next = doc.querySelector('[data-student-shell]');
    if (!next) throw new Error('Impossible de charger vos démarches.');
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
    steps(); scheduleExpiry();
    if (next.dataset.identified === '1') {
      okKey = key; failedKey = null;
      setStatus('Identité vérifiée. Choisissez une démarche ci-dessous.', 'ok');
      results.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block:'nearest'});
    } else {
      okKey = null; failedKey = key;
      setStatus('Vérifiez vos informations pour afficher vos démarches.', 'error');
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
    shell().querySelector('[data-submission-receipt]')?.remove();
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
  const trackingPages = new Set(['student-demandes','student-suivi']);
  const markAction = page => {
    const primary = trackingPages.has(page) ? 'student-followup' : page;
    for (const choice of shell().querySelectorAll('input[data-action]')) {
      choice.checked = choice.dataset.action === primary;
    }
    const tracking = shell().querySelector('[data-tracking-options]');
    if (tracking) tracking.hidden = primary !== 'student-followup';
    for (const choice of shell().querySelectorAll('input[data-tracking-action]')) {
      choice.checked = choice.dataset.trackingAction === page;
    }
  };
  const clearActionPanel = () => {
    const target = panel();
    if (target) { target.replaceChildren(); target.hidden = true; }
  };
  const chooseAction = page => {
    if (busy || shell().dataset.identified !== '1') return;
    markAction(page);
    clearActionPanel();
    if (page === 'student-followup') { message(); return; }
    if (!['student-depot','student-reclamation',...trackingPages].includes(page)) return;
    run(async () => {
      try { await load(route(page)); }
      catch (err) {
        // Permet de sélectionner à nouveau la même démarche après une erreur réseau.
        markAction(trackingPages.has(page) ? 'student-followup' : '');
        clearActionPanel();
        throw err;
      }
    });
  };
  main.addEventListener('change', event => {
    const choice = event.target.closest?.('input[data-action], input[data-tracking-action]');
    if (!choice || !choice.checked) return;
    chooseAction(choice.dataset.action || choice.dataset.trackingAction);
  });
  main.addEventListener('click',event => {
    const anchor = event.target.closest('[data-action-panel] a');
    if (!anchor) return;
    const url = new URL(anchor.href), page = url.searchParams.get('page');
    if (url.origin !== location.origin || !['student','student-depot','student-demandes','student-reclamation','student-suivi','student-document'].includes(page)) return;
    event.preventDefault(); if (busy) return;
    if (page === 'student') { clearActionPanel(); markAction(''); focusSection(shell().querySelector('#actions-title')); return; }
    if (page === 'student-document') { run(() => download(url)); return; }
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
    const data = new FormData(form);
    const options = {method:'POST',body:data};
    if (page === 'student-depot') options.headers = {'X-Requested-With':'fetch'};
    run(() => load(url,options));
  });
  steps(); scheduleExpiry(); syncIdentityKeys();
})();


// Recherche du suivi : fonctionne aussi sur la route de suivi ouverte directement.
(() => {
  const main = document.getElementById('content');
  if (!main) return;
  const pending = new WeakMap();
  const referenceOf = form => form.elements.reference.value.trim().toUpperCase();
  const valid = reference => /^DEM-(?:[0-9]{4}-[0-9]{6,10}|[0-9]{1,10})$/.test(reference);
  const schedule = (form, immediate = false) => {
    const old = pending.get(form);
    if (old) { clearTimeout(old.timer); old.controller.abort(); }
    const reference = referenceOf(form);
    const result = form.querySelector('[data-reference-result]');
    const job = {controller: new AbortController(), timer: null};
    pending.set(form, job);
    result.replaceChildren();
    result.removeAttribute('aria-busy');
    if (!reference) return;
    if (!valid(reference)) {
      result.textContent = 'Saisissez la référence complète (ex. DEM-2026-000010).';
      return;
    }
    const isCurrent = () => main.contains(form) && pending.get(form) === job
      && referenceOf(form) === reference && !job.controller.signal.aborted;
    result.textContent = 'Recherche en cours…';
    result.setAttribute('aria-busy','true');
    job.timer = setTimeout(async () => {
      if (!isCurrent()) return;
      try {
        const url = new URL('/', location.origin);
        url.searchParams.set('page','student-demandes');
        url.searchParams.set('reference',reference);
        const response = await fetch(url,{credentials:'same-origin',cache:'no-store',signal:job.controller.signal});
        if (!isCurrent()) return;
        const finalUrl = new URL(response.url || url.href);
        if (finalUrl.origin !== location.origin) throw new Error('Réponse inattendue.');
        if (finalUrl.searchParams.get('page') === 'verify') {
          location.assign(finalUrl.href);
          return;
        }
        if (!response.ok) throw new Error('Service indisponible.');
        const doc = new DOMParser().parseFromString(await response.text(),'text/html');
        if (!isCurrent()) return;
        const source = doc.querySelector('[data-reference-result]');
        if (!source) throw new Error('Réponse inattendue.');
        result.replaceChildren(...Array.from(source.childNodes,node => document.importNode(node,true)));
      } catch (error) {
        if (isCurrent()) result.textContent = 'La recherche a échoué. Réessayez en modifiant la référence ou en appuyant sur Entrée.';
      } finally {
        if (isCurrent()) result.removeAttribute('aria-busy');
      }
    }, immediate ? 0 : 500);
  };
  main.addEventListener('input',event => {
    const form = event.target.closest?.('[data-reference-form]');
    if (form && event.target.name === 'reference') schedule(form);
  });
  main.addEventListener('submit',event => {
    if (!event.target.matches?.('[data-reference-form]')) return;
    event.preventDefault();
    schedule(event.target,true);
  });
})();
