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
// The form returns the selected student's modules only. Filter again by year and semester.
function moduleChoices(options, year, semester) {
  return options.filter(o => o.dataset.moduleYear === year && o.dataset.moduleSemester === semester);
}
function syncComplaintObject(select) {
  const wrapper = select.form?.querySelector('[data-custom-complaint-object]');
  if (!wrapper) return;
  const input = wrapper.querySelector('input');
  const custom = select.value === 'AUTRE';
  wrapper.hidden = !custom;
  input.disabled = !custom;
  input.required = custom;
  if (!custom) input.value = '';
}
document.addEventListener('change', event => {
  if (event.target.matches?.('[data-complaint-reason]')) syncComplaintObject(event.target);
});
// Espace étudiant : formulaires de demande dynamiques.
document.documentElement.classList.add('js');
function initRequestForm(root = document) {
  const requestForm = root.querySelector('[data-request-form]');
  if (!requestForm || requestForm.dataset.initialized) return;
  requestForm.dataset.initialized = '1';
  const radios = [...requestForm.querySelectorAll('input[name="type"]')];
  const groups = [...requestForm.querySelectorAll('[data-type-fields]')];
  const note = requestForm.querySelector('[data-service-note]');
  const submit = requestForm.querySelector('[data-submit]');
  const selected = () => radios.find(r => r.checked);
  const setError = (input, message) => {
    const slot = requestForm.querySelector('[data-error-for="' + (input.dataset.errorId || input.name) + '"]');
    if (slot) { slot.textContent = message; message ? slot.setAttribute('role', 'alert') : slot.removeAttribute('role'); }
    if (message) { input.setAttribute('aria-invalid', 'true'); if (slot) input.setAttribute('aria-describedby', slot.id); }
    else { input.removeAttribute('aria-invalid'); input.removeAttribute('aria-describedby'); }
  };
  const moduleSources = new WeakMap();
  const syncModuleFields = group => {
    if (!group || group.dataset.typeCode !== 'NOTES') return;
    const moduleSelect = group.querySelector('[data-module-select]');
    const year = group.querySelector('[data-code="annee_universitaire"]');
    const semester = group.querySelector('[data-code="semestre"]');
    const scope = group.querySelector('[data-code="type_releve"]')?.value;
    if (!moduleSelect || !year || !semester) return;
    if (!moduleSources.has(group)) moduleSources.set(group, {
      modules: [...moduleSelect.options].filter(o => o.value).map(o => o.cloneNode(true)),
      years: [...year.options].filter(o => o.value).map(o => o.cloneNode(true)),
      semesters: [...semester.options].filter(o => o.value).map(o => o.cloneNode(true))
    });
    const source = moduleSources.get(group);
    const inModuleMode = scope === 'MODULE';
    const populate = (select, options, prompt, preserve = true) => {
      const previous = preserve ? select.value : '';
      const blank = document.createElement('option');
      blank.value = ''; blank.textContent = prompt;
      select.replaceChildren(blank, ...options.map(o => o.cloneNode(true)));
      select.value = options.some(o => o.value === previous) ? previous : '';
    };
    const yearOptions = inModuleMode ? source.years.filter(o => source.modules.some(m => m.dataset.moduleYear === o.value)) : source.years;
    populate(year, yearOptions, inModuleMode && !yearOptions.length ? 'Aucune année avec des modules disponibles' : 'Choisir une année universitaire');
    const semesterOptions = inModuleMode ? source.semesters.filter(o => source.modules.some(m => m.dataset.moduleYear === year.value && m.dataset.moduleSemester === o.value)).map(o => {
      const clone = o.cloneNode(true);
      const m = source.modules.find(m => m.dataset.moduleYear === year.value && m.dataset.moduleSemester === o.value);
      clone.textContent = o.value + ' de l’année · ' + m.dataset.moduleProgram + ' S' + m.dataset.moduleCycle;
      return clone;
    }) : source.semesters;
    populate(semester, semesterOptions, inModuleMode && !year.value ? 'Choisir d’abord une année' : 'Choisir un semestre');
    const options = inModuleMode ? moduleChoices(source.modules,year.value,semester.value) : [];
    const key = year.value + '|' + semester.value;
    const preserve = source.lastKey === undefined || source.lastKey === key;
    populate(moduleSelect, options, !year.value || !semester.value ? 'Choisir d’abord l’année et le semestre' : options.length ? 'Choisir un module' : 'Aucun module disponible', preserve);
    source.lastKey = key;
  };
  const updateReleveFields = group => {
    if (!group || group.dataset.typeCode !== 'NOTES') return;
    const select = group.querySelector('[data-code="type_releve"]');
    const choice = select ? select.value : '';
    for (const wrapper of group.querySelectorAll('[data-releve-visible]')) {
      const visible = wrapper.dataset.releveVisible.split(',').includes(choice);
      wrapper.hidden = !visible;
      const field = wrapper.querySelector('input,select,textarea');
      if (field) {
        field.dataset.required = visible ? '1' : '0';
        if (!visible) { field.value = ''; setError(field, ''); }
      }
    }
    syncModuleFields(group);
  };
  const showType = () => {
    const current = selected();
    for (const group of groups) {
      const active = !!current && group.dataset.typeFields === current.value;
      group.classList.toggle('is-active', active);
      if (active) updateReleveFields(group);
    }
    if (note && current) { note.hidden = false; note.querySelector('[data-service-name]').textContent = current.dataset.service; }
    const slot = requestForm.querySelector('[data-error-for="type"]');
    if (current && slot) slot.textContent = '';
  };
  const validDate = v => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v); if (!m) return false; const d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3])); return d.getUTCFullYear() === +m[1] && d.getUTCMonth() === +m[2] - 1 && d.getUTCDate() === +m[3] && +m[1] >= 2000 && +m[1] <= 2100; };
  const fieldError = input => {
    const v = input.value.trim(), label = input.dataset.label;
    if (!v) return input.dataset.required === '1' ? 'Le champ « ' + label + ' » est obligatoire.' : '';
    if (input.dataset.kind === 'DATE') return validDate(v) ? '' : 'Le champ « ' + label + ' » doit être une date valide.';
    if (input.dataset.kind === 'SELECT' || input.dataset.kind === 'AUTO') return '';
    const max = input.dataset.code === 'sujet_stage' ? 2000 : 150;
    if (v.length < 2 || v.length > max) return 'Le champ « ' + label + ' » doit contenir entre 2 et ' + max + ' caractères.';
    if (input.dataset.code === 'email_encadrant' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Veuillez saisir une adresse email valide.';
    if (input.dataset.code === 'telephone_encadrant' && !/^[0-9+() .\-]{8,25}$/.test(v)) return 'Veuillez saisir un numéro de téléphone valide.';
    return /^[\p{L}\p{N}][\p{L}\p{N} .,'’&()\/@+:-]*$/u.test(v) ? '' : 'Le champ « ' + label + ' » contient des caractères non autorisés.';
  };
  const validate = () => {
    const invalid = [];
    const current = selected();
    const typeSlot = requestForm.querySelector('[data-error-for="type"]');
    if (typeSlot) typeSlot.textContent = current ? '' : 'Veuillez choisir le document souhaité.';
    if (!current) invalid.push(radios[0]);
    const active = current ? requestForm.querySelector('[data-type-fields="' + current.value + '"]') : null;
    const dynamic = active ? [...active.querySelectorAll('input[data-kind],select[data-kind],textarea[data-kind]')].filter(el => !el.closest('[hidden]')) : [];
    for (const input of dynamic) { const m = fieldError(input); setError(input, m); if (m) invalid.push(input); }
    const start = dynamic.find(i => i.dataset.code === 'date_debut'), end = dynamic.find(i => i.dataset.code === 'date_fin');
    if (start && end && !invalid.includes(start) && !invalid.includes(end) && start.value && end.value && end.value <= start.value) { setError(end, 'La date de fin doit être postérieure à la date de début.'); invalid.push(end); }
    return invalid;
  };
  for (const radio of radios) radio.addEventListener('change', showType);
  for (const input of requestForm.querySelectorAll('input[data-kind],select[data-kind],textarea[data-kind]')) {
    input.addEventListener('input', () => { if (input.getAttribute('aria-invalid')) setError(input, fieldError(input)); });
    input.addEventListener('change', () => {
      if (input.dataset.code === 'type_releve') updateReleveFields(input.closest('[data-type-fields]'));
      else if (['annee_universitaire','semestre'].includes(input.dataset.code)) syncModuleFields(input.closest('[data-type-fields]'));
      if (input.getAttribute('aria-invalid')) setError(input, fieldError(input));
    });
  }
  requestForm.addEventListener('submit', event => {
    const invalid = validate();
    if (invalid.length) { event.preventDefault(); invalid[0].focus(); return; }
    if (submit) { submit.disabled = true; submit.setAttribute('aria-busy', 'true'); }
  });
  if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); }
  showType();
}

initRequestForm();
window.addEventListener('pageshow', () => {
  const submit = document.querySelector('[data-request-form] [data-submit]');
  if (submit) { submit.disabled = false; submit.removeAttribute('aria-busy'); }
});

// ENSA-BACK-TO-TOP
(() => {
    const button = document.getElementById('back-to-top');
    if (!button) return;

    const update = () => {
        button.hidden = window.scrollY < 400;
    };

    window.addEventListener('scroll', update, { passive: true });

    button.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches
                ? 'instant' : 'smooth'
        });
    });

    update();
})();
