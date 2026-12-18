/** Atlas curation: reorder dishes and confirm changes before applying. */
(() => {
  'use strict';
  const config = window.vfhAtlasCurator || {};
  const form = document.querySelector('.vfhc-curated-form');
  if (!form) return;

  const MAX = 8;
  const groups = [...form.querySelectorAll('.vfhc-curated-region')];
  const tabs = [...form.querySelectorAll('[role="tab"]')];
  const previewPanel = form.querySelector('.vfhc-curated-preview');
  const create = (tag, cls = '', text = '') => {
    const element = document.createElement(tag);
    if (cls) element.className = cls;
    element.textContent = text;
    return element;
  };
  const rowsOf = group => [...group.querySelectorAll('.vfhc-curated-row')];
  const selectedIds = group => rowsOf(group).map(row => Number(row.dataset.id));
  const state = () => groups.map(group => ({
    region: group.dataset.region,
    ids: selectedIds(group),
    hero: Number(group.querySelector('.vfhc-curated-row input[type="radio"]:checked')?.value || 0)
  }));
  const initial = JSON.stringify(state());
  let submitting = false;
  const hasEdits = () => JSON.stringify(state()) !== initial;

  function switchRegion(region, focus = false) {
    for (const group of groups) group.hidden = group.dataset.region !== region;
    for (const tab of tabs) {
      const active = tab.dataset.tab === region;
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
      if (active && focus) tab.focus();
    }
    const activeGroup = groups.find(group => group.dataset.region === region);
    // Only fetch choices when the editor opens the searchable dropdown.
    closePopovers();
  }
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => switchRegion(tab.dataset.tab));
    tab.addEventListener('keydown', event => {
      const delta = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
      if (!delta) return;
      event.preventDefault();
      switchRegion(tabs[(index + delta + tabs.length) % tabs.length].dataset.tab, true);
    });
  });

  function syncChoices(group) {
    const chosen = selectedIds(group);
    const full = chosen.length >= MAX;
    for (const option of group.querySelectorAll('.vfhc-curated-result')) {
      const already = chosen.includes(Number(option.dataset.id));
      const eligible = option.dataset.eligible === 'true';
      option.setAttribute('aria-selected', String(already));
      option.disabled = !already && (!eligible || full);
      option.classList.toggle('is-selected', already);
      option.classList.toggle('is-unavailable', !eligible);
      const status = option.querySelector('.vfhc-curated-result-state');
      if (status) status.textContent = already ? 'Added' : !eligible ? 'Not ready' : full ? '8/8 selected' : 'Add';
    }
  }

  function closePopover(group, restoreFocus = false) {
    const popover = group.querySelector('.vfhc-curated-popover');
    const query = group.querySelector('.vfhc-curated-query');
    const toggle = group.querySelector('.vfhc-curated-open');
    if (!popover || popover.hidden) return;
    popover.hidden = true;
    query.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-expanded', 'false');
    if (restoreFocus) query.focus();
  }
  function closePopovers(except = null) {
    for (const group of groups) if (group !== except) closePopover(group);
  }
  function openPopover(group) {
    closePopovers(group);
    const popover = group.querySelector('.vfhc-curated-popover');
    popover.hidden = false;
    group.querySelector('.vfhc-curated-query').setAttribute('aria-expanded', 'true');
    group.querySelector('.vfhc-curated-open').setAttribute('aria-expanded', 'true');
    if (group.dataset.loaded !== 'true') search(group);
    else syncChoices(group);
  }
  function focusOption(group, direction = 1, from = null) {
    const options = [...group.querySelectorAll('.vfhc-curated-result:not(:disabled)')];
    if (!options.length) return;
    const current = options.indexOf(from);
    const next = from && current !== -1 ? (current + direction + options.length) % options.length
      : direction === -1 ? options.length - 1 : 0;
    options[next].focus();
  }

  function update(group) {
    const rows = rowsOf(group);
    group.querySelector('.vfhc-curated-count').textContent = `${rows.length} / ${MAX}`;
    const counter = form.querySelector(`[data-tab-count="${group.dataset.region}"]`);
    if (counter) counter.textContent = String(rows.length);
    rows.forEach((row, index) => {
      row.querySelector('.vfhc-curated-up').disabled = index === 0;
      row.querySelector('.vfhc-curated-down').disabled = index === rows.length - 1;
      const handle = row.querySelector('.vfhc-curated-drag');
      if (handle) handle.disabled = rows.length < 2;
    });
    syncChoices(group);
    if (previewPanel) previewPanel.hidden = true;
  }

  function addRow(group, dish) {
    if (!dish.eligible || selectedIds(group).includes(Number(dish.id)) || rowsOf(group).length >= MAX) return false;
    const row = create('li', 'vfhc-curated-row');
    row.dataset.id = String(dish.id);
    const hidden = document.createElement('input');
    hidden.type = 'hidden'; hidden.name = `vfhc_atlas_v2_ids[${group.dataset.region}][]`; hidden.value = String(dish.id);
    row.append(hidden);
    const handle = create('button', 'vfhc-curated-drag');
    handle.type = 'button';
    handle.title = 'Drag to reorder';
    handle.setAttribute('aria-label', `Drag to reorder: ${dish.vi}`);
    handle.setAttribute('aria-describedby', 'vfhc-curated-sort-help');
    handle.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="20" aria-hidden="true" focusable="false" fill="currentColor"><circle cx="8" cy="5" r="1.5"/><circle cx="16" cy="5" r="1.5"/><circle cx="8" cy="12" r="1.5"/><circle cx="16" cy="12" r="1.5"/><circle cx="8" cy="19" r="1.5"/><circle cx="16" cy="19" r="1.5"/></svg>';
    row.append(handle);
    if (dish.image_url) {
      const image = document.createElement('img');
      image.src = dish.image_url; image.alt = ''; image.width = 48; image.height = 48;
      image.loading = 'lazy'; row.append(image);
    } else {
      const thumb = create('span', 'vfhc-curated-thumb-placeholder dashicons dashicons-format-image');
      thumb.setAttribute('aria-hidden', 'true'); row.append(thumb);
    }
    const name = create('span', 'vfhc-curated-name');
    name.append(create('strong', '', dish.vi), create('small', '', dish.en || 'No English translation'));
    row.append(name);
    const heroLabel = create('label', 'vfhc-curated-hero');
    const radio = document.createElement('input');
    radio.type = 'radio'; radio.name = `vfhc_atlas_v2_hero[${group.dataset.region}]`;
    radio.value = String(dish.id);
    radio.checked = !group.querySelector('.vfhc-curated-row input[type="radio"]:checked');
    heroLabel.append(radio, document.createTextNode(' Hero')); row.append(heroLabel);
    const actions = create('div', 'vfhc-curated-actions');
    for (const [suffix, pathData, title] of [
      ['up', 'M12 19V5m-6 6 6-6 6 6', 'Move up'],
      ['down', 'M12 5v14m-6-6 6 6 6-6', 'Move down'],
      ['remove', 'M18 6 6 18M6 6l12 12', 'Remove dish']
    ]) {
      const button = create('button', `vfhc-curated-control vfhc-curated-${suffix}`);
      button.type = 'button'; button.setAttribute('aria-label', `${title}: ${dish.vi}`);
      button.title = title;
      const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      for (const [name, value] of Object.entries({viewBox:'0 0 24 24', width:'19', height:'19',fill:'none',stroke:'currentColor','stroke-width':'2','stroke-linecap':'round','stroke-linejoin':'round','aria-hidden':'true'})) icon.setAttribute(name,value);
      const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', pathData); icon.append(path); button.append(icon);
      actions.append(button);
    }
    row.append(actions);
    group.querySelector('.vfhc-curated-list').append(row);
    update(group);
    return true;
  }
  function removeRow(group, id) {
    const row = rowsOf(group).find(item => Number(item.dataset.id) === Number(id));
    if (!row) return;
    const wasHero = Boolean(row.querySelector('input[type="radio"]:checked'));
    row.remove();
    if (wasHero) {
      const first = group.querySelector('.vfhc-curated-row input[type="radio"]');
      if (first) first.checked = true;
    }
    update(group);
  }

  function showSummary(group, text, isError = false) {
    const summary = group.querySelector('.vfhc-curated-search-status');
    summary.textContent = text;
    summary.classList.toggle('vfhc-curated-warning', isError);
  }

  async function search(group, append = false) {
    const query = group.querySelector('.vfhc-curated-query').value.trim();
    const results = group.querySelector('.vfhc-curated-results');
    const more = group.querySelector('.vfhc-curated-more');
    const page = append ? Number(group.dataset.page || 1) + 1 : 1;
    if (group.searchController) group.searchController.abort();
    const controller = new AbortController();
    group.searchController = controller;
    if (!append) results.replaceChildren();
    group.dataset.loaded = 'true';
    results.setAttribute('aria-busy', 'true');
    more.hidden = true;
    showSummary(group, 'Loading dishes…');

    const payload = new FormData();
    for (const [key, value] of Object.entries({
      action: 'vfhc_atlas_v2_search', nonce: config.nonce || '',
      region: group.dataset.region, query, page: String(page)
    })) payload.set(key, value);

    try {
      const response = await fetch(config.ajaxUrl, {
        method: 'POST', credentials: 'same-origin', body: payload, signal: controller.signal
      });
      const data = await response.json();
      if (!response.ok || !data.success) throw new Error(data.data?.message || 'Could not load dishes.');
      const dishes = data.data.results || [];
      for (const dish of dishes) {
        const option = create('button', 'vfhc-curated-result');
        option.type = 'button';
        option.dataset.id = String(dish.id);
        option.dataset.eligible = String(Boolean(dish.eligible));
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.setAttribute('aria-label', `${dish.vi}${dish.en ? ' / ' + dish.en : ''}`);
        // PHP revalidates IDs, publication status and media on Save and Apply.
        option.dishData = dish;
        option.append(create('span', 'vfhc-curated-check', '✓'));
        if (dish.image_url) {
          const image = document.createElement('img');
          image.src = dish.image_url; image.alt = ''; image.width = 48; image.height = 48;
          image.loading = 'lazy'; option.append(image);
        }
        const info = create('span', 'vfhc-curated-name');
        info.append(create('strong', '', dish.vi), create('small', '', dish.en || 'English translation missing'));
        if (!dish.eligible) info.append(create('small', 'vfhc-curated-warning', dish.reason || 'Not ready to publish'));
        option.append(info, create('span', 'vfhc-curated-result-state', 'Add'));
        results.append(option);
      }
      group.dataset.page = String(page);
      more.hidden = !data.data.has_more;
      if (!results.children.length) {
        results.append(create('p', 'vfhc-curated-empty', query ? 'No matching dishes.' : 'No dishes available in this region.'));
      }
      const shown = results.querySelectorAll('.vfhc-curated-result').length;
      showSummary(group, `${shown} of ${Number(data.data.total || shown)} dishes${query ? ' found' : ' available'}`);
      syncChoices(group);
    } catch (error) {
      if (error.name !== 'AbortError') {
        if (!append) results.replaceChildren();
        results.append(create('p', 'vfhc-curated-warning', 'Unable to load dishes. Please try again.'));
        showSummary(group, 'Search unavailable', true);
        group.dataset.loaded = 'false';
      }
    } finally {
      if (group.searchController === controller) results.removeAttribute('aria-busy');
    }
  }

  for (const group of groups) {
    const list = group.querySelector('.vfhc-curated-list');
    const results = group.querySelector('.vfhc-curated-results');
    const query = group.querySelector('.vfhc-curated-query');
    const toggle = group.querySelector('.vfhc-curated-open');
    const searchArea = group.querySelector('.vfhc-curated-search');
    let debounceTimer = 0;

    // Pointer Events reorder works with mouse, pen, and touch. A dedicated
    // handle prevents scroll gestures elsewhere on the row from moving dishes.
    // The original LI remains in the form, so hidden inputs are submitted in
    // exactly the final visual order. Up/Down buttons remain keyboard fallbacks.
    let drag = null;
    const announce = text => {
      const status = document.getElementById('vfhc-curated-sort-status');
      if (status) status.textContent = text;
    };
    function finishDrag(event, cancelled = false) {
      if (!drag || drag.pointerId !== event.pointerId) return;
      const info = drag;
      drag = null;
      if (info.ghost) info.ghost.remove();
      info.row.classList.remove('is-drag-placeholder');
      list.classList.remove('is-reordering');
      if (cancelled && info.started) {
        if (info.originalNext && info.originalNext.parentElement === list) list.insertBefore(info.row, info.originalNext);
        else list.append(info.row);
      }
      if (info.started) {
        update(group);
        const position = rowsOf(group).indexOf(info.row) + 1;
        announce(cancelled ? 'Reorder cancelled.' : `${info.row.querySelector('strong')?.textContent || 'Dish'} moved to position ${position}.`);
        info.handle.focus({ preventScroll: true });
      }
    }
    list.addEventListener('pointerdown', event => {
      const handle = event.target.closest('.vfhc-curated-drag');
      if (!handle || handle.disabled || drag || (event.pointerType === 'mouse' && event.button !== 0)) return;
      const row = handle.closest('.vfhc-curated-row');
      if (!row) return;
      const rect = row.getBoundingClientRect();
      drag = {
        row, handle, pointerId: event.pointerId, startY: event.clientY,
        originalNext: row.nextElementSibling, rect, started: false, ghost: null
      };
      list.setPointerCapture(event.pointerId);
    });
    list.addEventListener('pointermove', event => {
      if (!drag || drag.pointerId !== event.pointerId) return;
      const delta = event.clientY - drag.startY;
      if (!drag.started) {
        if (Math.abs(delta) < 6) return;
        drag.started = true;
        drag.ghost = drag.row.cloneNode(true);
        drag.ghost.className = 'vfhc-curated-drag-ghost';
        drag.ghost.setAttribute('aria-hidden', 'true');
        drag.ghost.inert = true;
        Object.assign(drag.ghost.style, {
          position: 'fixed', width: `${drag.rect.width}px`, left: `${drag.rect.left}px`,
          top: `${drag.rect.top}px`, zIndex: '100001', pointerEvents: 'none'
        });
        document.body.append(drag.ghost);
        drag.row.classList.add('is-drag-placeholder');
        list.classList.add('is-reordering');
      }
      event.preventDefault();
      drag.ghost.style.top = `${drag.rect.top + delta}px`;
      const siblings = rowsOf(group).filter(row => row !== drag.row);
      const insertBefore = siblings.find(row => {
        const r = row.getBoundingClientRect();
        return event.clientY < r.top + r.height / 2;
      });
      if (insertBefore) {
        if (drag.row.nextElementSibling !== insertBefore) list.insertBefore(drag.row, insertBefore);
      } else if (list.lastElementChild !== drag.row) {
        list.append(drag.row);
      }
      // Keep long lists usable when dragging toward the viewport edge.
      const edge = 65;
      if (event.clientY < edge) window.scrollBy(0, -12);
      else if (event.clientY > window.innerHeight - edge) window.scrollBy(0, 12);
    });
    list.addEventListener('pointerup', event => finishDrag(event));
    list.addEventListener('pointercancel', event => finishDrag(event, true));
    list.addEventListener('click', event => {
      const button = event.target.closest('button');
      if (!button) return;
      const row = button.closest('.vfhc-curated-row');
      if (!row) return;
      if (button.classList.contains('vfhc-curated-remove')) {
        removeRow(group, row.dataset.id);
      } else if (button.classList.contains('vfhc-curated-up') && row.previousElementSibling) {
        list.insertBefore(row, row.previousElementSibling); update(group);
        announce(`${row.querySelector('strong')?.textContent || 'Dish'} moved to position ${rowsOf(group).indexOf(row) + 1}.`);
      } else if (button.classList.contains('vfhc-curated-down') && row.nextElementSibling) {
        list.insertBefore(row.nextElementSibling, row); update(group);
        announce(`${row.querySelector('strong')?.textContent || 'Dish'} moved to position ${rowsOf(group).indexOf(row) + 1}.`);
      }
    });
    list.addEventListener('change', () => update(group));
    results.addEventListener('click', event => {
      const option = event.target.closest('.vfhc-curated-result');
      if (!option || option.disabled) return;
      const exists = selectedIds(group).includes(Number(option.dataset.id));
      if (exists) removeRow(group, option.dataset.id);
      else addRow(group, option.dishData);
      syncChoices(group);
      // Keep the dropdown open so multiple dishes can be selected in sequence.
    });
    results.addEventListener('keydown', event => {
      const option = event.target.closest('.vfhc-curated-result');
      if (!option) return;
      if (event.key === 'Escape') {
        event.preventDefault(); closePopover(group, true);
      } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault(); focusOption(group, event.key === 'ArrowDown' ? 1 : -1, option);
      } else if (event.key === 'Home' || event.key === 'End') {
        event.preventDefault(); focusOption(group, event.key === 'Home' ? 1 : -1);
      }
    });
    query.addEventListener('focus', () => openPopover(group));
    query.addEventListener('click', () => openPopover(group));
    toggle.addEventListener('click', () => {
      const popover = group.querySelector('.vfhc-curated-popover');
      if (popover.hidden) {
        openPopover(group);
        query.focus();
      }
      else closePopover(group);
    });
    query.addEventListener('input', () => {
      // Never show unfiltered choices while a new query is being typed.
      const popup = group.querySelector('.vfhc-curated-popover');
      if (popup.hidden) {
        group.dataset.loaded = 'true';
        openPopover(group);
      }
      if (group.searchController) group.searchController.abort();
      results.replaceChildren();
      group.querySelector('.vfhc-curated-more').hidden = true;
      showSummary(group, 'Searching dish titles…');
      clearTimeout(debounceTimer);
      debounceTimer = window.setTimeout(() => search(group), 260);
    });
    query.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        event.preventDefault();
        closePopover(group, true);
      }
      else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault(); openPopover(group); focusOption(group, event.key === 'ArrowDown' ? 1 : -1);
      } else if (event.key === 'Enter') {
        event.preventDefault(); openPopover(group); focusOption(group);
      }
    });
    group.querySelector('.vfhc-curated-more').addEventListener('click', () => search(group, true));
    searchArea.addEventListener('focusout', () => {
      window.setTimeout(() => {
        if (!searchArea.contains(document.activeElement)) closePopover(group);
      }, 0);
    });
    update(group);
  }
  document.addEventListener('pointerdown', event => {
    if (!event.target.closest('.vfhc-curated-search')) closePopovers();
  });

  function preview() {
    if (!previewPanel) return;
    previewPanel.replaceChildren();
    previewPanel.append(create('h2', '', 'Selection preview'));
    previewPanel.append(create('p', '', 'Hero is displayed first in each region. This is not a live homepage preview.'));
    for (const group of groups) {
      const chosen = rowsOf(group);
      const section = create('section', 'vfhc-curated-preview-region');
      const label = form.querySelector(`[data-tab="${group.dataset.region}"]`)?.textContent.trim() || group.dataset.region;
      section.append(create('h3', '', `${label} · ${chosen.length} dishes`));
      const heroId = Number(group.querySelector('.vfhc-curated-row input[type="radio"]:checked')?.value);
      const sorted = [...chosen].sort((a, b) => Number(Number(b.dataset.id) === heroId) - Number(Number(a.dataset.id) === heroId));
      for (const row of sorted) {
        const card = create('span', 'vfhc-curated-preview-dish');
        const image = row.querySelector('img');
        if (image) card.append(image.cloneNode(true));
        const name = row.querySelector('strong')?.textContent || `Dish #${row.dataset.id}`;
        card.append(create('span', '', name + (Number(row.dataset.id) === heroId ? ' ★ Hero' : '')));
        section.append(card);
      }
      if (!chosen.length) section.append(create('p', 'vfhc-curated-warning', 'Select at least one dish.'));
      previewPanel.append(section);
    }
    previewPanel.hidden = false;
    previewPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
  form.querySelector('.vfhc-curated-preview-button').addEventListener('click', preview);
  const applyButton = form.querySelector('[name="vfhc_atlas_v201_activate"]');
  const confirmValue = form.querySelector('.vfhc-curated-confirm-value');
  const dialog = document.querySelector('.vfhc-curated-apply-dialog');
  const cancelApply = dialog?.querySelector('.vfhc-curated-apply-cancel');
  const confirmApply = dialog?.querySelector('.vfhc-curated-apply-confirm');
  const summary = dialog?.querySelector('.vfhc-curated-apply-summary');

  function validCounts() {
    return groups.every(group => rowsOf(group).length >= 1 && rowsOf(group).length <= MAX
      && group.querySelector('.vfhc-curated-row input[type="radio"]:checked'));
  }
  function showApplyConfirmation() {
    if (summary) {
      summary.replaceChildren();
      for (const group of groups) {
        const label = form.querySelector(`[data-tab="${group.dataset.region}"]`)?.textContent?.replace(/\s*\d+\s*$/, '').trim() || group.dataset.region;
        const row = group.querySelector('.vfhc-curated-row input[type="radio"]:checked')?.closest('.vfhc-curated-row');
        const name = row?.querySelector('strong')?.textContent || '—';
        const line = create('div', 'vfhc-curated-apply-line');
        line.append(create('strong', '', label), create('span', '', `${rowsOf(group).length} dishes · Hero: ${name}`));
        summary.append(line);
      }
    }
    if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    else if (window.confirm('Replace the live homepage dishes with this selection?')) {
      confirmValue.value = '1';
      form.requestSubmit(applyButton);
    }
  }
  cancelApply?.addEventListener('click', () => dialog.close());
  dialog?.addEventListener('close', () => { if (!submitting) confirmValue.value = '0'; });
  confirmApply?.addEventListener('click', () => {
    confirmValue.value = '1';
    dialog.close();
    form.requestSubmit(applyButton);
  });

  form.addEventListener('submit', event => {
    const action = event.submitter?.name || '';
    if (!validCounts()) {
      event.preventDefault();
      if (confirmValue) confirmValue.value = '0';
      window.alert('Select 1–8 dishes and a Hero in each region.'); return;
    }
    if (action === 'vfhc_atlas_v201_activate' && confirmValue.value !== '1') {
      event.preventDefault();
      showApplyConfirmation();
      return;
    }
    submitting = true;
  });
  window.addEventListener('beforeunload', event => {
    if (submitting || !hasEdits()) return;
    event.preventDefault(); event.returnValue = '';
  });
  switchRegion('north');
})();
