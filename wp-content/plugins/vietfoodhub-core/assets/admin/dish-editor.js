/* Dish ingredient editor accordion and editor controls. */
(function () {
  'use strict';
  var config = window.vfhcDishEditor || {};
  var rootSelector = '#acf-group_vfh_dish';
  var parentItems = config.translation && Array.isArray(config.translation.items) ? config.translation.items : [];
  var locale = config.language === 'vi' ? 'vi' : 'en';
  var copy = locale === 'vi' ? {
    heading: 'Nguyên liệu đặc trưng',
    description: 'Chọn 3–5 nguyên liệu tạo nên nét riêng của món ăn. Giải thích hương vị, mùi thơm, màu sắc hoặc kết cấu; không nhập định lượng hay các bước nấu.',
    expand: 'Mở tất cả', collapse: 'Thu gọn tất cả',
    ingredient: 'Tên nguyên liệu', role: 'Vai trò trong món ăn', image: 'Ảnh minh họa (không bắt buộc)',
    ingredientHelp: 'Tên nguyên liệu nổi bật, không phải toàn bộ danh sách đi chợ.',
    roleHelp: 'Giải thích nguyên liệu đóng góp gì cho món ăn; không ghi cách chế biến.',
    matchHelp: 'Ghép với nguyên liệu tương ứng ở bản dịch. Không tự dịch nội dung.',
    match: 'Nguyên liệu tương ứng trong tiếng Anh', empty: 'Chưa đặt tên',
    noMatch: 'Chưa ghép bản dịch', noPartner: 'Chưa có nguyên liệu ở bản dịch',
    changeConfirm: 'Đổi nguyên liệu ghép bản dịch?\nID liên kết sẽ thay đổi khi bạn lưu Dish.',
    unlinkConfirm: 'Bỏ ghép nguyên liệu này với bản dịch?\nMột ID mới sẽ được tạo và lưu khi bạn nhấn Save/Update.',
    duplicate: 'Nguyên liệu khác đã ghép với bản dịch này.',
    ariaEdit: 'Mở để chỉnh sửa', ariaClose: 'Thu gọn', imageReady: 'Có ảnh'
  } : {
    heading: 'Key ingredients — what makes this dish special',
    description: 'Choose 3–5 defining ingredients. Explain flavour, aroma, colour or texture — not recipe quantities or cooking steps.',
    expand: 'Expand all', collapse: 'Collapse all',
    ingredient: 'Ingredient name', role: 'Role in this dish', image: 'Ingredient image (optional)',
    ingredientHelp: 'A defining ingredient, not the entire shopping list.',
    roleHelp: 'Describe what it contributes to flavour, aroma, colour or texture, rather than a cooking step.',
    matchHelp: 'Connect this to its counterpart in the translated Dish. This does not translate any text.',
    match: 'Matching ingredient in Vietnamese', empty: 'New ingredient',
    noMatch: 'Not matched', noPartner: 'No ingredients in translated Dish yet',
    changeConfirm: 'Change this ingredient translation match?\nThe pairing ID will change only when you Save/Update the Dish.',
    unlinkConfirm: 'Unlink this ingredient translation?\nA new ID will be saved only when you click WordPress Save/Update.',
    duplicate: 'Another ingredient is already linked to that translation.',
    ariaEdit: 'Expand to edit', ariaClose: 'Collapse', imageReady: 'Image'
  };


  function activeRows(root) {
    var field = root.querySelector('[data-key="field_vfh_ingredient_stories"]');
    if (!field) return [];
    var repeater = field.querySelector('.acf-repeater');
    if (!repeater) return [];
    return Array.prototype.filter.call(repeater.querySelectorAll('.acf-row'), function (row) {
      return !row.classList.contains('acf-clone') && !row.classList.contains('acf-row-add') &&
        row.closest('.acf-repeater') === repeater;
    });
  }
  function fieldInput(row, key) {
    var item = row.querySelector('[data-key="' + key + '"]');
    return item ? item.querySelector('input,textarea') : null;
  }
  function labelField(row, key, value, hint) {
    var field = Array.prototype.find.call(row.querySelectorAll('[data-key="' + key + '"]'), function (el) {
      return el.closest('.acf-row') === row;
    });
    if (!field) return;
    var label = field.querySelector(':scope > .acf-label label, :scope > .acf-label > label');
    if (label) {
      var textNode = Array.prototype.find.call(label.childNodes, function (node) { return node.nodeType === 3; });
      if (textNode) textNode.nodeValue = value + ' ';
      else label.insertBefore(document.createTextNode(value + ' '), label.firstChild);
    }
    if (hint) {
      var area = field.querySelector(':scope > .acf-label');
      if (area && !area.querySelector('.vfhc-dish-field-hint')) {
        var help = document.createElement('p'); help.className = 'vfhc-dish-field-hint';
        help.textContent = hint; area.appendChild(help);
      }
    }
  }
  function setCardExpanded(row, expanded) {
    row.classList.toggle('vfhc-dish-row-collapsed', !expanded);
    var button = row.querySelector(':scope > .acf-fields > .vfhc-dish-card-bar button, :scope > td.acf-fields > .vfhc-dish-card-bar button');
    if (button) {
      button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      var icon = button.querySelector('.vfhc-dish-card-chevron');
      if (icon) icon.textContent = expanded ? '⌃' : '⌄';
      var name = row.querySelector('.vfhc-dish-card-name');
      button.setAttribute('aria-label', (expanded ? copy.ariaClose : copy.ariaEdit) + ': ' + (name ? name.textContent : copy.empty));
    }
  }
  function makeID() {
    var crypto = window.crypto;
    if (!crypto || typeof crypto.getRandomValues !== 'function') return '';
    var bytes = new Uint8Array(8);
    crypto.getRandomValues(bytes);
    return 'ing_' + Array.prototype.map.call(bytes, function (n) { return n.toString(16).padStart(2, '0'); }).join('');
  }
  function setFieldValue(input, value) {
    if (!input || input.value === value) return;
    input.value = value;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function ensureKey(row) {
    var label = fieldInput(row, 'field_vfh_ingredient_label');
    var key = fieldInput(row, 'field_vfh_ingredient_key');
    if (label && label.value.trim() && key && !key.value.trim()) {
      var id = makeID();
      if (id) setFieldValue(key, id);
    }
  }
  // Use the CURRENT repeater row's own cell. Never select a descendant field
  // container from another row or a hidden accordion panel.
  function rowCell(row) {
    return row.querySelector(':scope > td.acf-fields, :scope > .acf-fields') || row.querySelector('.acf-fields');
  }
  function ensureTranslationSelect(row) {
    if (!parentItems.length) return;
    var fields = rowCell(row);
    if (!fields) return;
    var group = Array.prototype.find.call(fields.querySelectorAll('.vfhc-dish-match'), function (el) {
      return el.closest('.acf-row') === row;
    });
    if (!group) {
      group = document.createElement('div');
      group.className = 'vfhc-dish-match';
      var label = document.createElement('label');
      label.textContent = copy.match;
      var select = document.createElement('select');
      select.className = 'vfhc-dish-match-select';
      var id = 'vfhc-dish-match-' + (row.dataset.vfhMatchUid || (row.dataset.vfhMatchUid = makeID() || String(Math.random()).slice(2)));
      select.id = id;
      label.setAttribute('for', id);
      select.setAttribute('aria-label', label.textContent);
      var empty = document.createElement('option');
      empty.value = ''; empty.textContent = copy.noMatch; select.appendChild(empty);
      parentItems.forEach(function (item) {
        var option = document.createElement('option');
        option.value = item.key;
        option.textContent = item.label;
        select.appendChild(option);
      });
      var help = document.createElement('small'); help.className = 'vfhc-dish-match-help';
      help.textContent = copy.matchHelp;
      group.appendChild(label); group.appendChild(select); group.appendChild(help);
    }
    // SCF accordion / cloned rows may have placed the control inside a hidden
    // panel. Rehome it immediately before the technical ID accordion, NEVER
    // after the endpoint. This does not move or mutate SCF inputs.
    var anchor = Array.prototype.find.call(fields.querySelectorAll('[data-key="field_vfh_ui_dish_ingredient_advanced"]'), function (el) {
      return el.closest('.acf-row') === row && el.parentNode === fields;
    });
    if (anchor && (group.parentNode !== fields || group.nextSibling !== anchor)) {
      fields.insertBefore(group, anchor);
    } else if (!anchor && group.parentNode !== fields) {
      fields.appendChild(group);
    } else if (!anchor && group.parentNode === fields && group !== fields.lastElementChild) {
      fields.appendChild(group);
    }
  }
  function updateTranslationSelect(row) {
    var fields = rowCell(row);
    var select = fields && fields.querySelector('.vfhc-dish-match-select');
    if (!select) return;
    var key = fieldInput(row, 'field_vfh_ingredient_key');
    var found = parentItems.some(function (item) { return item.key === (key && key.value); });
    // A blank state is informative, not an action that silently unlinks data.
    select.value = found ? key.value : '';
  }
  function changeTranslationMatch(root, select) {
    var row = select.closest('.acf-row');
    if (!row || activeRows(root).indexOf(row) === -1) return;
    var keyInput = fieldInput(row, 'field_vfh_ingredient_key');
    if (!keyInput) {
      updateTranslationSelect(row);
      return;
    }
    var value = select.value;
    if (value === keyInput.value) return;
    if (!value) {
      // Never clear a stable matching ID to an empty string on save.
      var wasLinked = parentItems.some(function (item) { return item.key === keyInput.value; });
      if (!wasLinked || !window.confirm(copy.unlinkConfirm)) {
        updateTranslationSelect(row);
        return;
      }
      var fresh = makeID();
      if (!fresh) {
        updateTranslationSelect(row);
        return;
      }
      setFieldValue(keyInput, fresh);
      updateIngredients(root);
      return;
    }
    if (!parentItems.some(function (item) { return item.key === value; })) {
      updateTranslationSelect(row); return;
    }
    var duplicate = activeRows(root).some(function (other) {
      return other !== row && (fieldInput(other, 'field_vfh_ingredient_key') || {}).value === value;
    });
    if (duplicate) {
      window.alert(copy.duplicate);
      updateTranslationSelect(row);
      return;
    }
    if (!window.confirm(copy.changeConfirm)) {
      updateTranslationSelect(row);
      return;
    }
    setFieldValue(keyInput, value);
    updateIngredients(root);
  }
  // This helper was missing from Core v0.1.11.17. The first row then threw
  // ReferenceError: rowImage is not defined, aborting the whole row loop and
  // leaving translation selectors missing from rows 02–08.
  function rowImage(row) {
    var field = row.querySelector('[data-key="field_vfh_ingredient_image"]');
    if (!field || field.closest('.acf-row') !== row) return '';
    var image = field.querySelector('.acf-image-uploader .show-if-value img[src], .acf-image-uploader img[src]');
    return image ? (image.getAttribute('src') || '') : '';
  }
  function rowHeader(row, index) {
    var fields = rowCell(row);
    if (!fields) return;
    var header = fields.querySelector(':scope > .vfhc-dish-card-bar');
    var label = fieldInput(row, 'field_vfh_ingredient_label');
    var note = fieldInput(row, 'field_vfh_ingredient_note');
    if (!header) {
      header = document.createElement('div'); header.className = 'vfhc-dish-card-bar';
      var button = document.createElement('button'); button.type = 'button';
      button.className = 'vfhc-dish-card-toggle';
      var number = document.createElement('span'); number.className = 'vfhc-dish-card-number';
      var thumb = document.createElement('span'); thumb.className = 'vfhc-dish-card-thumb'; thumb.setAttribute('aria-hidden', 'true');
      var meta = document.createElement('span'); meta.className = 'vfhc-dish-card-meta';
      var title = document.createElement('strong'); title.className = 'vfhc-dish-card-name';
      var summary = document.createElement('span'); summary.className = 'vfhc-dish-card-note';
      meta.appendChild(title); meta.appendChild(summary);
      var tags = document.createElement('span'); tags.className = 'vfhc-dish-card-tags';
      var matched = document.createElement('span'); matched.className = 'vfhc-dish-card-translation';
      var imageStatus = document.createElement('span'); imageStatus.className = 'vfhc-dish-card-image-state';
      tags.appendChild(matched); tags.appendChild(imageStatus);
      var chevron = document.createElement('span'); chevron.className = 'vfhc-dish-card-chevron'; chevron.setAttribute('aria-hidden','true');
      button.appendChild(number); button.appendChild(thumb); button.appendChild(meta); button.appendChild(tags); button.appendChild(chevron);
      button.addEventListener('click', function () {
        setCardExpanded(row, row.classList.contains('vfhc-dish-row-collapsed'));
      });
      header.appendChild(button);
      fields.insertBefore(header, fields.firstChild);
    }
    var img = header.querySelector('.vfhc-dish-card-thumb');
    var src = rowImage(row);
    if (src) {
      var el = img.querySelector('img');
      if (!el) {
        el = document.createElement('img');
        el.alt = '';
        img.replaceChildren(el);
      }
      if (el.getAttribute('src') !== src) el.src = src;
    } else if (img.querySelector('img')) img.replaceChildren();

    var ingredientName = label && label.value.trim() ? label.value.trim() : copy.empty;
    header.querySelector('.vfhc-dish-card-number').textContent = String(index + 1).padStart(2,'0');
    header.querySelector('.vfhc-dish-card-name').textContent = ingredientName;
    header.querySelector('.vfhc-dish-card-note').textContent = note ? note.value.trim() : '';
    var matching = header.querySelector('.vfhc-dish-card-translation');
    var keyInput = fieldInput(row, 'field_vfh_ingredient_key');
    var partner = parentItems.find(function(item){return item.key === (keyInput && keyInput.value);});
    var languageTag = locale === 'vi' ? 'EN' : 'VI';
    matching.textContent = languageTag + ' · ' + (partner ? partner.label : (parentItems.length ? copy.noMatch : copy.noPartner));
    matching.classList.toggle('is-matched', !!partner);
    header.querySelector('.vfhc-dish-card-image-state').textContent = src ? copy.imageReady : '';
    if (!row.dataset.vfhDishRowInit) {
      row.dataset.vfhDishRowInit = '1';
      // Existing rows: open the first row only; fresh incomplete rows open for editing.
      var filled = !!(label && label.value.trim() && note && note.value.trim());
      setCardExpanded(row, index === 0 || !filled || row.dataset.vfhDishOpenNew === '1');
      delete row.dataset.vfhDishOpenNew;
    } else setCardExpanded(row, !row.classList.contains('vfhc-dish-row-collapsed'));
    var button = header.querySelector('button');
    button.setAttribute('aria-label', (row.classList.contains('vfhc-dish-row-collapsed') ? copy.ariaEdit : copy.ariaClose) + ': ' + ingredientName);
    labelField(row, 'field_vfh_ingredient_label', copy.ingredient, copy.ingredientHelp);
    labelField(row, 'field_vfh_ingredient_note', copy.role, copy.roleHelp);
    labelField(row, 'field_vfh_ingredient_image', copy.image, '');
  }
  function checkList(root, rows) {
    var check = root.querySelector('.vfhc-dish-content-check');
    if (!check) return;
    var issues = [];
    var regions = Array.isArray(config.postRegions) ? config.postRegions : [];
    if (!regions.length) issues.push(['Choose a Region in the WordPress sidebar.', '']);
    var artwork = root.querySelector('[data-key="field_vfh_atlas_artwork"]');
    if (artwork && !config.artworkFromTranslation && !artwork.querySelector('input[type="hidden"][value]:not([value=""]), .acf-image-uploader.has-value')) {
      issues.push(['Choose an Atlas artwork image.', 'field_vfh_atlas_artwork']);
    }
    if (rows.length > 8) issues.push(['Only the first 8 ingredient stories appear on the website.', 'field_vfh_ingredient_stories']);
    var used = {};
    rows.forEach(function (row) {
      var keyField = fieldInput(row, 'field_vfh_ingredient_key');
      var key = keyField ? keyField.value : '';
      if (key) used[key] = (used[key] || 0) + 1;
    });
    if (Object.keys(used).some(function (key) { return used[key] > 1; })) {
      issues.push(['Two ingredients share an ID. Review translation matching.', 'field_vfh_ingredient_stories']);
    }
    if (parentItems.length) {
      var linkedKeys = parentItems.map(function (item) { return item.key; });
      var unmatched = rows.filter(function (row) {
        var name = fieldInput(row, 'field_vfh_ingredient_label');
        var key = fieldInput(row, 'field_vfh_ingredient_key');
        return name && name.value.trim() && key && linkedKeys.indexOf(key.value) === -1;
      });
      if (unmatched.length) issues.push([unmatched.length + ' ingredient(s) not matched with the translated Dish.', 'field_vfh_ingredient_stories']);
    }
    var list = check.querySelector('.vfhc-dish-check-list');
    var ok = check.querySelector('.vfhc-dish-check-ok');
    if (!list || !ok) return;
    list.replaceChildren();
    issues.forEach(function (issue) {
      var li = document.createElement('li');
      if (issue[1]) {
        var button = document.createElement('button');
        button.type = 'button'; button.className = 'vfhc-dish-check-link';
        button.textContent = issue[0]; button.dataset.target = issue[1];
        button.addEventListener('click', function () {
          var target = root.querySelector('[data-key="' + button.dataset.target + '"]');
          if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            var focus = target.querySelector('input,select,textarea,button');
            if (focus) focus.focus({ preventScroll: true });
          }
        });
        li.appendChild(button);
      } else li.textContent = issue[0];
      list.appendChild(li);
    });
    ok.hidden = !!issues.length;
  }
  function updateIngredients(root) {
    if (!root) return;
    var field = root.querySelector('[data-key="field_vfh_ingredient_stories"]');
    if (!field) return;
    var repeater = field.querySelector('.acf-repeater');
    if (!repeater) return;
    var rows = activeRows(root);
    var guide = field.querySelector('.vfhc-dish-guide');
    if (!guide) {
      guide = document.createElement('div'); guide.className = 'vfhc-dish-guide';
      var intro = document.createElement('div'); intro.className = 'vfhc-dish-guide-text';
      var title = document.createElement('strong'); title.textContent = copy.heading;
      var description = document.createElement('p'); description.textContent = copy.description;
      intro.appendChild(title); intro.appendChild(description);
      var actions = document.createElement('div'); actions.className = 'vfhc-dish-guide-actions';
      var expand = document.createElement('button'); expand.type = 'button'; expand.textContent = copy.expand;
      expand.addEventListener('click', function () {
        activeRows(root).forEach(function (r) {setCardExpanded(r,true);});
      });
      var collapse = document.createElement('button'); collapse.type = 'button'; collapse.textContent = copy.collapse;
      collapse.addEventListener('click', function () {
        activeRows(root).forEach(function (r) {setCardExpanded(r,false);});
      });
      actions.appendChild(expand); actions.appendChild(collapse);
      guide.appendChild(intro); guide.appendChild(actions);
      var input = field.querySelector(':scope > .acf-input') || repeater.parentNode;
      input.insertBefore(guide, repeater);
    }
    field.querySelectorAll('[data-event="add-row"],.acf-actions .acf-button').forEach(function (button) {
      var disabled = rows.length >= 8;
      button.classList.toggle('vfhc-dish-add-disabled', disabled);
      button.setAttribute('aria-disabled', disabled ? 'true' : 'false');
      if (disabled) button.setAttribute('title', 'Maximum 8 ingredients shown on the website');
      else button.removeAttribute('title');
    });
    rows.forEach(function (row, index) {
      // SCF Duplicate Row may clone the generated header, match selector, and
      // data-* attributes but never their event listeners. Rebuild ONLY that
      // decorative UI on a newly cloned DOM node; original SCF inputs remain.
      if (!row.__vfhUnifiedRowInitialized) {
        var clonedHeader = rowCell(row) && rowCell(row).querySelector(':scope > .vfhc-dish-card-bar');
        if (clonedHeader) {
          clonedHeader.remove();
          var clonedMatch = rowCell(row).querySelector(':scope > .vfhc-dish-match');
          if (clonedMatch) clonedMatch.remove();
          delete row.dataset.vfhDishRowInit;
          delete row.dataset.vfhMatchUid;
          row.dataset.vfhDishOpenNew = '1';
        }
      }
      ensureKey(row);
      ensureTranslationSelect(row);
      updateTranslationSelect(row);
      rowHeader(row, index);
      row.__vfhUnifiedRowInitialized = true;
    });
    checkList(root, rows);
  }
  function init() {
    var root = document.querySelector(rootSelector);
    if (!root) return;
    updateIngredients(root);
    if (root.dataset.vfhDishBound) return;
    root.dataset.vfhDishBound = '1';
    // The Gutenberg metabox may hydrate SCF rows after document/ACF ready.
    // Only react to structural repeater row additions/removals, not every
    // text edit or the matching UI's own DOM insertion.
    var repeater = root.querySelector('[data-key="field_vfh_ingredient_stories"] .acf-repeater');
    if (repeater && typeof MutationObserver === 'function') {
      var scheduled = false;
      var observer = new MutationObserver(function (records) {
        var structural = records.some(function (record) {
          return Array.prototype.some.call(record.addedNodes, function (node) {
            return node.nodeType === 1 && (node.matches('.acf-row') || node.querySelector('.acf-row'));
          }) || Array.prototype.some.call(record.removedNodes, function (node) {
            return node.nodeType === 1 && (node.matches('.acf-row') || node.querySelector('.acf-row'));
          });
        });
        if (!structural || scheduled) return;
        scheduled = true;
        window.requestAnimationFrame(function () { scheduled = false; updateIngredients(root); });
      });
      observer.observe(repeater, { childList: true, subtree: true });
    }
    root.addEventListener('click', function (event) {
      var action = event.target.closest('[data-event="add-row"], [data-event="duplicate-row"], .acf-actions .acf-button');
      if (action && action.closest('[data-key="field_vfh_ingredient_stories"]') && activeRows(root).length >= 8) {
        event.preventDefault(); event.stopImmediatePropagation();
      }
    }, true);
    root.addEventListener('change', function (event) {
      if (event.target.matches('.vfhc-dish-match-select')) {
        changeTranslationMatch(root, event.target);
        return;
      }
      if (event.target.closest('.acf-repeater')) updateIngredients(root);
      checkList(root, activeRows(root));
    });
    // Reveal native required fields when SCF validation marks them invalid.
    root.addEventListener('invalid', function(event) {
      var row = event.target.closest('.acf-row');
      if (row) setCardExpanded(row, true);
    }, true);
    root.addEventListener('input', function (event) {
      // A select emits input before change; never reset the pending translation choice.
      if (event.target.closest('.vfhc-dish-match-select')) return;
      if (event.target.closest('.acf-repeater')) updateIngredients(root);
      if (event.target.closest('[data-key="field_vfh_atlas_artwork"]')) checkList(root, activeRows(root));
    });
    if (window.wp && wp.data && typeof wp.data.subscribe === 'function') {
      var lastStory = '';
      wp.data.subscribe(function () {
        try {
          var editor = wp.data.select('core/editor');
          if (!editor || typeof editor.getEditedPostContent !== 'function') return;
          var content = String(editor.getEditedPostContent() || '');
          if (content !== lastStory) {
            lastStory = content;
            checkList(root, activeRows(root));
          }
        } catch (e) { /* WordPress editor state may be temporarily unavailable. */ }
      });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
  if (window.acf && typeof window.acf.addAction === 'function') {
    window.acf.addAction('ready', init);
    window.acf.addAction('append', init);
    window.acf.addAction('remove', init);
    window.acf.addAction('sortstop', function () { var root = document.querySelector(rootSelector); if (root) updateIngredients(root); });
    window.acf.addAction('invalid_field', function (field) {
      var el = field && field.$el && field.$el[0];
      var row = el && el.closest('.acf-row');
      if (row) setCardExpanded(row, true);
    });
  }
  // R9.1: submit an independent POST. Gutenberg and Classic editors own their
  // enclosing <form>, so nesting a second form inside a metabox is invalid.
  document.addEventListener('click', function (event) {
    var button = event.target.closest && event.target.closest('[data-vfhc-create-recipe="1"]');
    if (!button || button.disabled) return;
    event.preventDefault();
    button.disabled = true;
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = button.dataset.endpoint;
    form.hidden = true;
    [['action', 'vfhc_create_recipe_from_dish'], ['dish_id', button.dataset.dishId], ['_wpnonce', button.dataset.nonce]].forEach(function (item) {
      var input = document.createElement('input');
      input.type = 'hidden'; input.name = item[0]; input.value = item[1];
      form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
  });

})();
