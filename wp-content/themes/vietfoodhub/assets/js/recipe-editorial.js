/* Recipe serving controls, ingredient checklist and cooking mode. */
(() => {
  'use strict';
  const recipe = document.querySelector('.vfh-recipe');
  if (!recipe) return;
  const locale = recipe.dataset.language === 'en' ? 'en-US' : 'vi-VN';
  const ingredients = [...recipe.querySelectorAll('[data-ingredient-check]')];
  const progress = recipe.querySelector('[data-ingredient-progress]');
  const ingredientTrack = recipe.querySelector('[data-ingredient-track]');
  const key = `vfh:recipe:prepared:${recipe.dataset.language}:${recipe.dataset.recipeId}`;
  // Per-recipe, per-language state includes ingredient names so reordered editorial
  // ingredients never inherit an unrelated checked position.
  const names = ingredients.map(input => {
    const span = input.closest('label')?.querySelector('[data-ingredient-label]');
    return span ? (span.dataset.name || '').trim() : (input.closest('label')?.textContent || '').trim();
  });
  try {
    const saved = JSON.parse(window.localStorage.getItem(key) || 'null');
    if (saved && Array.isArray(saved.names) && Array.isArray(saved.checked)
      && JSON.stringify(saved.names) === JSON.stringify(names) && saved.checked.length === ingredients.length) {
      ingredients.forEach((input, index) => { input.checked = saved.checked[index] === true; });
    }
  } catch (_) { /* Privacy mode / disabled storage: checklist works in memory. */ }
  function updateChecks(save = true) {
    const prepared = ingredients.filter(input => input.checked).length;
    if (progress) progress.textContent = `${prepared} / ${ingredients.length}`;
    if (ingredientTrack && ingredients.length) {
      ingredientTrack.value = prepared;
      ingredientTrack.hidden = false;
    }
    if (save) {
      try { window.localStorage.setItem(key, JSON.stringify({ names, checked: ingredients.map(input => input.checked) })); }
      catch (_) { /* Storage is optional. */ }
    }
  }
  ingredients.forEach(input => input.addEventListener('change', () => updateChecks(true)));
  updateChecks(false);

  function formatQuantity(quantity, unit) {
    // Natural fractional wording for countable whole spices; grams/ml stay numeric.
    const countUnits = /^(pcs?|pieces?|sticks?|cái|quả|củ|thanh|nhánh|trái)$/i;
    if (countUnits.test(unit.trim())) {
      const whole = Math.floor(quantity + 1e-8);
      const fraction = quantity - whole;
      const known = [[0.125, '⅛'], [0.25, '¼'], [1 / 3, '⅓'], [0.375, '⅜'], [0.5, '½'], [0.625, '⅝'], [2 / 3, '⅔'], [0.75, '¾'], [0.875, '⅞']];
      const found = known.find(([value]) => Math.abs(fraction - value) < 1e-6);
      if (found) return whole ? `${whole}${found[1]}` : found[1];
    }
    return new Intl.NumberFormat(locale, { maximumFractionDigits: 4 }).format(quantity);
  }

  const portion = recipe.querySelector('[data-recipe-portion]');
  if (portion) {
    const base = Number(portion.dataset.baseServing);
    const labels = [...recipe.querySelectorAll('[data-ingredient-label]')];
    if (base > 0 && labels.length && labels.every(el => Number.isFinite(Number(el.dataset.quantity)))) {
      let servings = base;
      const output = portion.querySelector('[data-portion-value]');
      const heroOutputs = [...recipe.querySelectorAll('[data-recipe-serving-output]')];
      const minus = portion.querySelector('[data-portion-minus]');
      const plus = portion.querySelector('[data-portion-plus]');
      const render = () => {
        if (output) output.textContent = String(servings);
        heroOutputs.forEach(node => { node.textContent = String(servings); });
        if (minus) minus.disabled = servings <= 1;
        if (plus) plus.disabled = servings >= 24;
        labels.forEach(el => {
          const original = Number(el.dataset.quantity);
          // The non-scalable field must remain constant for every portion.
          const quantity = el.dataset.scalable === '0' ? original : original * servings / base;
          const unit = (el.dataset.unit || '').trim();
          const note = (el.dataset.note || '').trim();
          el.textContent = `${formatQuantity(quantity, unit)}${unit ? ' ' + unit : ''} · ${el.dataset.name || ''}${note ? ` (${note})` : ''}`;
        });
      };
      if (minus && plus) {
        minus.addEventListener('click', () => { servings = Math.max(1, servings - 1); render(); });
        plus.addEventListener('click', () => { servings = Math.min(24, servings + 1); render(); });
        portion.hidden = false;
        render();
      }
    }
  }

  const dialog = recipe.querySelector('[data-recipe-dialog]');
  if (!dialog || typeof dialog.showModal !== 'function') return;
  const stepNodes = [...recipe.querySelectorAll('.vfh-recipe__step-list li')];
  const steps = stepNodes.map(li => li.querySelector('p')?.innerText.trim() || '').filter(Boolean);
  if (!steps.length) return;
  const prev = dialog.querySelector('[data-cook-previous]');
  const next = dialog.querySelector('[data-cook-next]');
  const text = dialog.querySelector('[data-cook-text]');
  const index = dialog.querySelector('[data-cook-index]');
  const close = dialog.querySelector('[data-close-cooking]');
  const track = dialog.querySelector('[data-cook-progress-bar]');
  let current = 0;
  let previousFocus = null;
  function renderStep() {
    if (!index || !text || !prev || !next) return;
    index.textContent = `${recipe.dataset.step} ${current + 1} ${recipe.dataset.of} ${steps.length}`;
    text.textContent = steps[current];
    prev.disabled = current === 0;
    next.textContent = current === steps.length - 1 ? recipe.dataset.finish : recipe.dataset.next;
    if (track) track.style.width = `${(current + 1) / steps.length * 100}%`;
    stepNodes.forEach((li, i) => li.classList.toggle('is-current', i === current));
  }
  const launchers = [...recipe.querySelectorAll('[data-open-cooking]')];
  launchers.forEach(button => {
    button.hidden = false;
    button.addEventListener('click', () => {
      current = 0;
      previousFocus = button;
      renderStep();
      dialog.showModal(); // Native modal handles focus trap, Escape and inert background.
      close?.focus();
    });
  });
  close?.addEventListener('click', () => dialog.close());
  prev?.addEventListener('click', () => { current = Math.max(0, current - 1); renderStep(); });
  next?.addEventListener('click', () => {
    if (current === steps.length - 1) {
      dialog.close();
      return;
    }
    current += 1;
    renderStep();
  });
  dialog.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) return;
    event.preventDefault();
    if (event.key === 'ArrowRight' && current < steps.length - 1) current += 1;
    if (event.key === 'ArrowLeft' && current > 0) current -= 1;
    renderStep();
  });
  dialog.addEventListener('close', () => {
    if (previousFocus?.isConnected) previousFocus.focus();
  });
})();
