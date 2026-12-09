/*
 * Light formatting toolbar + live preview for <textarea data-format>.
 * Markers: **bold**, *italic*, __underline__, ~~strike~~, "- " bullet lines.
 * formatText() must stay in sync with format_text() in modules/config.php.
 */
(function () {
  'use strict';

  function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function formatInline(escaped) {
    return escaped
      .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
      .replace(/__(.+?)__/g, '<u>$1</u>')
      .replace(/~~(.+?)~~/g, '<s>$1</s>')
      .replace(/(^|[^\w*])\*([^\s*](?:[^*]*[^\s*])?)\*(?![\w*])/g, '$1<em>$2</em>');
  }

  /** Text -> safe HTML (escaped first, then only the markers become tags). */
  function formatText(text) {
    const lines = String(text ?? '').replace(/\r\n/g, '\n').split('\n');
    let out = '', inList = false, first = true;
    for (const line of lines) {
      const m = line.match(/^\s*[-•]\s+(.*)$/);
      if (m) {
        if (!inList) { out += '<ul>'; inList = true; }
        out += '<li>' + formatInline(escapeHtml(m[1])) + '</li>';
        continue;
      }
      if (inList) { out += '</ul>'; inList = false; }
      else if (!first) out += '<br>';
      out += formatInline(escapeHtml(line));
      first = false;
    }
    if (inList) out += '</ul>';
    return out;
  }

  /** Replace the textarea's selection, keeping the browser's undo history when possible. */
  function replaceRange(ta, start, end, text) {
    ta.focus();
    ta.setSelectionRange(start, end);
    let ok = false;
    try { ok = document.execCommand('insertText', false, text); } catch (e) { ok = false; }
    if (!ok) ta.setRangeText(text, start, end, 'end');
  }

  /** Wraps the selection in a marker, or removes the marker if it is already there. */
  function toggleWrap(ta, mark) {
    const v = ta.value;
    let s = ta.selectionStart, e = ta.selectionEnd;
    const m = mark.length;

    // Already wrapped (markers just outside the selection): unwrap.
    if (v.slice(s - m, s) === mark && v.slice(e, e + m) === mark) {
      const inner = v.slice(s, e);
      replaceRange(ta, s - m, e + m, inner);
      ta.setSelectionRange(s - m, s - m + inner.length);
      return;
    }
    const selected = v.slice(s, e);
    // Selection includes the markers: unwrap.
    if (selected.length >= 2 * m && selected.startsWith(mark) && selected.endsWith(mark)) {
      const inner = selected.slice(m, selected.length - m);
      replaceRange(ta, s, e, inner);
      ta.setSelectionRange(s, s + inner.length);
      return;
    }
    // Keep surrounding spaces outside the markers ("**word** " not "**word **").
    const lead = selected.match(/^\s*/)[0].length;
    const trail = selected.match(/\s*$/)[0].length;
    const core = selected.slice(lead, selected.length - trail) || 'texto';
    replaceRange(ta, s + lead, e - trail, mark + core + mark);
    const from = s + lead + m;
    ta.setSelectionRange(from, from + core.length);
  }

  /** Turns the selected lines into a bullet list, or back into plain lines. */
  function toggleList(ta) {
    const v = ta.value;
    const start = v.lastIndexOf('\n', ta.selectionStart - 1) + 1;
    let end = v.indexOf('\n', ta.selectionEnd);
    if (end === -1) end = v.length;
    const lines = v.slice(start, end).split('\n');
    const isList = lines.every(function (l) { return /^\s*[-•]\s+/.test(l) || l.trim() === ''; });
    const changed = lines.map(function (l) {
      if (isList) return l.replace(/^\s*[-•]\s+/, '');
      return l.trim() === '' ? l : '- ' + l;
    }).join('\n');
    replaceRange(ta, start, end, changed);
    ta.setSelectionRange(start, start + changed.length);
  }

  const BUTTONS = [
    { html: '<b>B</b>', title: 'Negrita (Ctrl+B)',   key: 'b', run: function (ta) { toggleWrap(ta, '**'); } },
    { html: '<i>I</i>', title: 'Cursiva (Ctrl+I)',   key: 'i', run: function (ta) { toggleWrap(ta, '*'); } },
    { html: '<u>U</u>', title: 'Subrayado (Ctrl+U)', key: 'u', run: function (ta) { toggleWrap(ta, '__'); } },
    { html: '<s>S</s>', title: 'Tachado',                      run: function (ta) { toggleWrap(ta, '~~'); } },
    { html: '• Lista',  title: 'Lista con viñetas',            run: function (ta) { toggleList(ta); } },
  ];

  // Emoji picker for <textarea data-emoji>
  const EMOJI_GROUPS = [
    { name: 'Navidad', list: ['🎄', '🎅', '🤶', '🎁', '❄️', '⛄', '🦌', '🛷', '🔔', '⭐', '🌟', '✨', '🕯️', '🧦', '🧣', '🎀'] },
    { name: 'Fiesta',  list: ['🎉', '🎊', '🥂', '🍾', '🍷', '🍪', '🥛', '🍰', '🍗', '🥘', '🎶', '💃', '🕺', '🪅', '🎈', '🍫'] },
    { name: 'Datos',   list: ['📅', '🕗', '📍', '🏠', '💰', '💸', '🎯', '📝', '📞', '🚗', '👕', '⏰'] },
    { name: 'Caras',   list: ['😊', '😄', '😂', '😍', '🥰', '😉', '🤫', '🤭', '🙏', '❤️', '👍', '🙌', '🤩', '😎', '🥳', '😇'] },
  ];

  function addEmojiPicker(ta, bar, update) {
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'fmt-btn';
    toggle.textContent = '😊';
    toggle.title = 'Insertar emoji';
    toggle.setAttribute('aria-label', 'Insertar emoji');
    toggle.setAttribute('aria-haspopup', 'true');
    toggle.setAttribute('aria-expanded', 'false');

    const pop = document.createElement('div');
    pop.className = 'fmt-emoji hide';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', 'Emojis');

    EMOJI_GROUPS.forEach(function (group) {
      const label = document.createElement('div');
      label.className = 'fmt-emoji-label';
      label.textContent = group.name;
      const grid = document.createElement('div');
      grid.className = 'fmt-emoji-grid';
      group.list.forEach(function (em) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = em;
        b.setAttribute('aria-label', em);
        b.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the cursor
        b.addEventListener('click', function () {
          if (ta.disabled) return;
          replaceRange(ta, ta.selectionStart, ta.selectionEnd, em);
          update();
        });
        grid.appendChild(b);
      });
      pop.appendChild(label);
      pop.appendChild(grid);
    });

    function setOpen(open) {
      pop.classList.toggle('hide', !open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    toggle.addEventListener('mousedown', function (e) { e.preventDefault(); });
    toggle.addEventListener('click', function () {
      if (!ta.disabled) setOpen(pop.classList.contains('hide'));
    });
    document.addEventListener('click', function (e) {
      if (!bar.contains(e.target)) setOpen(false);
    });
    [ta, pop].forEach(function (el) {
      el.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
    });

    bar.appendChild(toggle);
    bar.appendChild(pop);
  }

  function enhance(ta) {
    if (ta.dataset.formatReady) return;
    ta.dataset.formatReady = '1';

    const bar = document.createElement('div');
    bar.className = 'fmt-bar';
    bar.setAttribute('role', 'toolbar');
    bar.setAttribute('aria-label', 'Formato de texto');

    const preview = document.createElement('div');
    preview.className = 'fmt-preview';
    preview.setAttribute('aria-live', 'polite');

    function update() {
      const has = ta.value.trim() !== '';
      preview.innerHTML = has ? '<span class="fmt-preview-label">Vista previa</span>' + formatText(ta.value) : '';
      preview.classList.toggle('hide', !has);
    }

    BUTTONS.forEach(function (b) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fmt-btn';
      btn.innerHTML = b.html;
      btn.title = b.title;
      btn.setAttribute('aria-label', b.title);
      // mousedown + preventDefault keeps the textarea's selection
      btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
      btn.addEventListener('click', function () {
        if (ta.disabled) return;
        b.run(ta);
        update();
      });
      bar.appendChild(btn);
    });

    ta.addEventListener('keydown', function (e) {
      if (!(e.ctrlKey || e.metaKey) || e.altKey) return;
      const b = BUTTONS.find(function (x) { return x.key && x.key === e.key.toLowerCase(); });
      if (!b) return;
      e.preventDefault();
      b.run(ta);
      update();
    });
    ta.addEventListener('input', update);
    if (ta.hasAttribute('data-emoji')) addEmojiPicker(ta, bar, update);

    ta.parentNode.insertBefore(bar, ta);
    ta.insertAdjacentElement('afterend', preview);
    ta.classList.add('fmt-textarea');
    update();

    // Pages that set the value from script can call this to refresh the preview.
    ta.refreshPreview = update;
  }

  window.formatText = formatText;
  window.enhanceTextarea = enhance;
  document.querySelectorAll('textarea[data-format]').forEach(enhance);
})();
