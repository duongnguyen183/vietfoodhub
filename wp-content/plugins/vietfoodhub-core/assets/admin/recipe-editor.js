/**
 * VietFoodHub — Structured Recipe Editor v1.2.0
 * Presentation only: SCF/ACF still owns the post fields and saving.
 * Never infer structured values from existing legacy ingredient text.
 */
(function () {
  'use strict';

  const ROOT = '#acf-group_vfh_recipe';
  const INGREDIENTS = '[data-key="field_vfh_ingredients"]';
  const FIELD_PREFIX = 'field_vfh_ingredient_';
  const watched = new Set(['name', 'quantity', 'unit', 'note']);

  function findInput(row, part) {
    const fieldKey = part === 'note' ? 'field_vfh_recipe_ingredient_note' : FIELD_PREFIX + part;
    const field = row.querySelector('.acf-field[data-key="' + fieldKey + '"]');
    return field ? field.querySelector('input:not([type="hidden"])') : null;
  }

  function trim(value) { return String(value == null ? '' : value).trim(); }

  function compose(values) {
    const name = trim(values.name);
    if (!name) return null;
    const qty = trim(values.quantity);
    if (qty && (!Number.isFinite(Number(qty)) || Number(qty) < 0)) return null;
    const parts = [qty, qty ? trim(values.unit) : '', name].filter(Boolean);
    const note = trim(values.note);
    return parts.join(' ') + (note ? ' (' + note + ')' : '');
  }

  function valuesFor(row) {
    const values = {};
    for (const key of watched) {
      const input = findInput(row, key);
      values[key] = input ? input.value : '';
    }
    return values;
  }

  /**
   * Show a legacy-only saved line as the ordinary Ingredient placeholder.
   * Never auto-convert free text to structured name/qty: that would duplicate
   * values such as "500 g pork" when the editor later adds a quantity.
   * The hidden original field remains submitted on Save/Reload unchanged until
   * an editor explicitly supplies a structured Ingredient name.
   */
  function refreshRow(row, changed) {
    if (!row || row.classList.contains('acf-clone')) return;
    const legacyInput = findInput(row, 'item');
    const nameInput = findInput(row, 'name');
    if (!legacyInput || !nameInput) return;
    if (!row.dataset.vfhLegacyShown) {
      row.dataset.vfhLegacyShown = '1';
      if (!trim(nameInput.value) && trim(legacyInput.value)) {
        nameInput.placeholder = legacyInput.value;
      }
    }
    const values = valuesFor(row);
    const generated = compose(values);
    if (changed && generated !== null && legacyInput.value !== generated) {
      legacyInput.value = generated;
      legacyInput.dispatchEvent(new Event('input', { bubbles: true }));
      legacyInput.dispatchEvent(new Event('change', { bubbles: true }));
    }
    row.classList.toggle('vfhc-recipe-row-with-qty', Boolean(trim(values.name) && trim(values.quantity)));
  }

  function initializeAll() {
    const root = document.querySelector(ROOT);
    if (!root) return;
    root.querySelectorAll(INGREDIENTS + ' .acf-row:not(.acf-clone)').forEach((row) => {
      if (row.closest('.acf-field[data-key="field_vfh_ingredients"]')) refreshRow(row, false);
    });
  }

  document.addEventListener('input', function (event) {
    const field = event.target.closest && event.target.closest('.acf-field[data-key]');
    if (!field) return;
    const row = field.closest('.acf-row:not(.acf-clone)');
    if (!row || !row.closest(INGREDIENTS)) return;
    for (const key of watched) {
      if (field.getAttribute('data-key') === (key === 'note' ? 'field_vfh_recipe_ingredient_note' : FIELD_PREFIX + key)) {
        refreshRow(row, true);
        return;
      }
    }
  }, true);

  // SCF adds/reorders rows dynamically, sometimes after Gutenberg mounts metaboxes.
  let scheduled = false;
  function scheduleScan() {
    if (scheduled) return;
    scheduled = true;
    window.requestAnimationFrame(function () {
      scheduled = false;
      initializeAll();
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeAll, { once: true });
  } else {
    initializeAll();
  }
  if (window.acf && typeof window.acf.addAction === 'function') {
    window.acf.addAction('append', scheduleScan);
    window.acf.addAction('ready', scheduleScan);
  }
  const observer = new MutationObserver(function (records) {
    if (records.some(record => Array.from(record.addedNodes).some(n => n.nodeType === 1 && (
      (n.matches && n.matches(ROOT + ', .acf-row, ' + INGREDIENTS)) ||
      (n.querySelector && n.querySelector(ROOT + ', .acf-row, ' + INGREDIENTS))
    )))) scheduleScan();
  });
  observer.observe(document.body, { childList: true, subtree: true });
})();
