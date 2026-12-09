(() => {
  const editor = document.querySelector('[data-profile-editor]');
  if (!editor) return;

  const tabButtons = [...editor.querySelectorAll('[data-profile-tab]')];
  const panels = [...editor.querySelectorAll('[data-profile-section]')];
  const setSection = (key, moveFocus = false) => {
    tabButtons.forEach((button) => {
      const active = button.dataset.profileTab === key;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', String(active));
      button.tabIndex = active ? 0 : -1;
      if (active && moveFocus) button.focus();
    });
    panels.forEach((panel) => {
      const active = panel.dataset.profileSection === key;
      panel.hidden = !active;
      panel.classList.toggle('is-active', active);
    });
  };
  tabButtons.forEach((button, index) => {
    button.addEventListener('click', () => setSection(button.dataset.profileTab));
    button.addEventListener('keydown', (event) => {
      if (!['ArrowDown', 'ArrowRight', 'ArrowUp', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
      event.preventDefault();
      const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabButtons.length - 1 : (index + (['ArrowDown', 'ArrowRight'].includes(event.key) ? 1 : -1) + tabButtons.length) % tabButtons.length;
      setSection(tabButtons[next].dataset.profileTab, true);
    });
  });
  setSection('general');

  const frame = editor.querySelector('[data-preview-frame]');
  editor.querySelectorAll('[data-preview-mode]').forEach((button) => {
    button.addEventListener('click', () => {
      const mode = button.dataset.previewMode;
      frame.dataset.device = mode;
      editor.querySelectorAll('[data-preview-mode]').forEach((item) => {
        const active = item === button;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-pressed', String(active));
      });
    });
  });

  let isDirty = false;
  let isSubmitting = false;
  const changed = () => {
    isDirty = true;
    const label = document.querySelector('#profile-save-state');
    if (label) label.textContent = label.dataset.unsaved || 'Modifications non enregistrées';
  };
  window.addEventListener('beforeunload', (event) => {
    if (!isDirty || isSubmitting) return;
    event.preventDefault();
    event.returnValue = '';
  });
  editor.addEventListener('input', changed);
  editor.addEventListener('change', changed);

  const nameInput = editor.querySelector('[data-live-name-input]');
  const namePreview = editor.querySelector('[data-live-name]');
  const initialPreview = editor.querySelector('[data-avatar-initial]');
  const handleInput = editor.querySelector('[data-live-slug]');
  nameInput?.addEventListener('input', () => {
    const value = nameInput.value.trim() || nameInput.placeholder || 'Ton nom';
    if (namePreview) namePreview.textContent = value;
    if (initialPreview) initialPreview.textContent = [...value][0] || 'S';
  });
  handleInput?.addEventListener('input', () => {
    const handle = editor.querySelector('.profile-preview-handle');
    if (handle) handle.textContent = `@${handleInput.value.toLowerCase()}`;
  });
  editor.querySelector('[data-live-bio-input]')?.addEventListener('input', (event) => {
    const bio = editor.querySelector('[data-live-bio]');
    if (bio) bio.textContent = event.currentTarget.value;
  });
  editor.querySelectorAll('[data-live-color]').forEach((input) => {
    input.addEventListener('input', () => {
      const vars = { background_color: 'bg', background_end: 'bg-end' };
      frame.style.setProperty(`--profile-${vars[input.dataset.liveColor] || input.dataset.liveColor.replace('_', '-')}`, input.value);
    });
  });
  editor.querySelector('[data-live-alignment]')?.addEventListener('change', (event) => {
    frame.dataset.align = event.currentTarget.checked ? 'left' : 'center';
  });
  editor.querySelectorAll('[data-preview-upload]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file || !file.type.startsWith('image/')) return;
      const objectUrl = URL.createObjectURL(file);
      const removeToggle = editor.querySelector(`[name="remove_${input.dataset.previewUpload}"]`);
      if (removeToggle) removeToggle.checked = false;
      if (input.dataset.previewUpload === 'avatar') {
        const discordChoice = editor.querySelector('[data-discord-image="avatar"]');
        if (discordChoice) discordChoice.checked = false;
        const holder = editor.querySelector('[data-live-avatar]');
        let image = holder.querySelector('[data-avatar-img]');
        if (!image) {
          image = document.createElement('img');
          image.alt = '';
          image.dataset.avatarImg = '';
          holder.replaceChildren(image);
        }
        image.src = objectUrl;
      }
      if (input.dataset.previewUpload === 'banner') {
        const discordChoice = editor.querySelector('[data-discord-image="banner"]');
        if (discordChoice) discordChoice.checked = false;
        const banner = editor.querySelector('[data-live-background="banner"]');
        banner.style.backgroundImage = `url("${objectUrl}")`;
        banner.textContent = '';
      }
      if (input.dataset.previewUpload === 'background_image') {
        frame.style.backgroundImage = `linear-gradient(145deg,rgba(9,9,13,.6),rgba(17,17,22,.82)),url("${objectUrl}")`;
      }
      if (input.dataset.previewUpload === 'music_cover') {
        const image = editor.querySelector('[data-live-music-cover]');
        image.src = objectUrl;
        image.hidden = false;
      }
      if (input.dataset.previewUpload === 'main_image') {
        const image = editor.querySelector('[data-live-main-image]');
        image.src = objectUrl;
        image.hidden = !editor.querySelector('[data-live-main-toggle]')?.checked;
      }
    });
  });
  editor.querySelectorAll('[name^="remove_"]').forEach((toggle) => {
    toggle.addEventListener('change', () => {
      const field = toggle.name.slice('remove_'.length);
      const raw = editor.querySelector(`[data-existing-media="${field}"]`)?.value || '';
      const url = raw ? new URL(`/${raw.replace(/^\/+/, '')}`, document.baseURI).href : '';
      if (field === 'avatar') {
        const holder = editor.querySelector('[data-live-avatar]');
        if (url && !toggle.checked) {
          const image = document.createElement('img'); image.alt = ''; image.dataset.avatarImg = ''; image.src = url; holder.replaceChildren(image);
        } else if (toggle.checked) {
          const fallback = document.createElement('span'); fallback.dataset.avatarInitial = ''; fallback.textContent = [...(nameInput?.value || 'S')][0] || 'S'; holder.replaceChildren(fallback);
        }
      }
      if (field === 'banner') {
        const banner = editor.querySelector('[data-live-background="banner"]');
        banner.style.backgroundImage = url && !toggle.checked ? `url("${url}")` : '';
        banner.textContent = url && !toggle.checked ? '' : 'SPXRX / PROFILE';
      }
      if (field === 'background_image') frame.style.backgroundImage = url && !toggle.checked ? `linear-gradient(145deg,rgba(9,9,13,.6),rgba(17,17,22,.82)),url("${url}")` : '';
      if (field === 'main_image') {
        const image = editor.querySelector('[data-live-main-image]');
        image.src = url && !toggle.checked ? url : '';
        image.hidden = !url || toggle.checked || !editor.querySelector('[data-live-main-toggle]')?.checked;
      }
      if (field === 'music_cover') {
        const image = editor.querySelector('[data-live-music-cover]');
        image.src = url && !toggle.checked ? url : '';
        image.hidden = !url || toggle.checked;
      }
    });
  });
  editor.querySelector('[data-live-main-toggle]')?.addEventListener('change', (event) => {
    const image = editor.querySelector('[data-live-main-image]');
    if (image) image.hidden = !event.currentTarget.checked || !image.getAttribute('src');
  });
  editor.querySelectorAll('[data-discord-image]').forEach((toggle) => {
    toggle.addEventListener('change', () => {
      const kind = toggle.dataset.discordImage;
      const url = toggle.dataset.imageUrl;
      if (toggle.checked) {
        const upload = editor.querySelector(`[data-preview-upload="${kind}"]`);
        const removeToggle = editor.querySelector(`[name="remove_${kind}"]`);
        if (upload) upload.value = '';
        if (removeToggle) removeToggle.checked = false;
      }
      if (kind === 'banner') {
        const banner = editor.querySelector('[data-live-background="banner"]');
        const custom = editor.querySelector('[data-existing-media="banner"]')?.value;
        const imageUrl = toggle.checked ? url : custom ? new URL(`/${custom.replace(/^\/+/, '')}`, document.baseURI).href : '';
        banner.style.backgroundImage = imageUrl ? `url("${imageUrl}")` : '';
        banner.textContent = imageUrl ? '' : 'SPXRX / PROFILE';
      }
      if (kind === 'avatar') {
        const holder = editor.querySelector('[data-live-avatar]');
        const custom = editor.querySelector('[data-existing-media="avatar"]')?.value;
        const imageUrl = toggle.checked ? url : custom ? new URL(`/${custom.replace(/^\/+/, '')}`, document.baseURI).href : '';
        if (imageUrl) {
          const image = document.createElement('img');
          image.alt = '';
          image.dataset.avatarImg = '';
          image.src = imageUrl;
          holder.replaceChildren(image);
        } else {
          const fallback = document.createElement('span');
          fallback.dataset.avatarInitial = '';
          fallback.textContent = [...(nameInput?.value || 'S')][0] || 'S';
          holder.replaceChildren(fallback);
        }
      }
    });
  });

  const list = editor.querySelector('[data-link-list]');
  const template = editor.querySelector('[data-link-template]');
  const renderLinks = () => {
    const target = editor.querySelector('[data-live-links]');
    if (!target) return;
    target.replaceChildren();
    [...list.querySelectorAll('.profile-link-row')].slice(0, 4).forEach((row) => {
      const label = row.querySelector('input[name$="[label]"]')?.value.trim();
      const url = row.querySelector('input[name$="[url]"]')?.value.trim();
      if (!label || !url) return;
      const chip = document.createElement('span');
      chip.textContent = label;
      target.append(chip);
    });
  };
  const renderSocials = () => {
    const target = editor.querySelector('[data-live-socials]');
    if (!target) return;
    const labels = { discord: 'Discord', instagram: 'Instagram', snapchat: 'Snapchat', tiktok: 'TikTok', youtube: 'YouTube', twitch: 'Twitch', spotify: 'Spotify', steam: 'Steam', x: 'X / Twitter', github: 'GitHub', facebook: 'Facebook', reddit: 'Reddit', telegram: 'Telegram', pinterest: 'Pinterest', linkedin: 'LinkedIn' };
    target.replaceChildren();
    editor.querySelectorAll('[name^="socials["]').forEach((input) => {
      const network = input.name.match(/^socials\[([^\]]+)\]/)?.[1];
      if (!network || !input.value.trim()) return;
      const chip = document.createElement('span');
      chip.textContent = labels[network] || network;
      target.append(chip);
    });
  };
  const renderMusic = () => {
    const title = editor.querySelector('[name="music_title"]')?.value.trim();
    const artist = editor.querySelector('[name="music_artist"]')?.value.trim();
    const target = editor.querySelector('[data-live-music]');
    if (target) target.textContent = title ? `${title}${artist ? ` · ${artist}` : ''}` : '';
  };
  const renumber = () => {
    [...list.querySelectorAll('.profile-link-row')].forEach((row, index) => {
      row.querySelectorAll('input,select').forEach((input) => {
        const field = input.dataset.name || input.name.match(/\[([^\]]+)\]$/)?.[1];
        if (field) input.name = `links[${index}][${field}]`;
      });
      row.querySelectorAll('[data-move-up],[data-move-down]').forEach((button) => button.remove());
      const controls = document.createElement('span');
      controls.className = 'profile-link-order';
      const up = document.createElement('button');
      up.type = 'button'; up.dataset.moveUp = ''; up.textContent = '↑'; up.setAttribute('aria-label', list.dataset.moveUpLabel || 'Déplacer le lien vers le haut'); up.disabled = index === 0;
      const down = document.createElement('button');
      down.type = 'button'; down.dataset.moveDown = ''; down.textContent = '↓'; down.setAttribute('aria-label', list.dataset.moveDownLabel || 'Déplacer le lien vers le bas'); down.disabled = index === list.children.length - 1;
      controls.append(up, down);
      row.querySelector('.profile-link-grip')?.after(controls);
    });
  };
  const addRow = () => {
    if (list.children.length >= 30) return;
    const fragment = template.content.cloneNode(true);
    list.append(fragment);
    renumber();
  };
  editor.querySelector('[data-add-link]')?.addEventListener('click', addRow);
  list?.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    const row = button?.closest('.profile-link-row');
    if (!button || !row) return;
    if (button.matches('[data-remove-link]')) {
      if (list.children.length > 1) row.remove();
      else row.querySelectorAll('input').forEach((input) => { input.value = ''; });
    } else if (button.matches('[data-move-up]') && row.previousElementSibling) {
      list.insertBefore(row, row.previousElementSibling);
    } else if (button.matches('[data-move-down]') && row.nextElementSibling) {
      list.insertBefore(row.nextElementSibling, row);
    }
    renumber();
    changed();
  });
  list?.addEventListener('dragstart', (event) => {
    const row = event.target.closest('.profile-link-row');
    if (!row) return;
    row.classList.add('is-dragging');
    event.dataTransfer.effectAllowed = 'move';
  });
  list?.addEventListener('dragend', (event) => {
    event.target.closest('.profile-link-row')?.classList.remove('is-dragging');
    renumber();
  });
  list?.addEventListener('dragover', (event) => {
    event.preventDefault();
    const dragged = list.querySelector('.is-dragging');
    const target = event.target.closest('.profile-link-row');
    if (!dragged || !target || dragged === target) return;
    const box = target.getBoundingClientRect();
    list.insertBefore(dragged, event.clientY < box.top + box.height / 2 ? target : target.nextSibling);
  });
  renumber();
  renderLinks();
  renderSocials();
  renderMusic();
  list?.addEventListener('input', renderLinks);
  editor.querySelectorAll('[name^="socials["]').forEach((input) => input.addEventListener('input', renderSocials));
  editor.querySelectorAll('[name="music_title"],[name="music_artist"]').forEach((input) => input.addEventListener('input', renderMusic));
  editor.querySelector('[name="button_style"]')?.addEventListener('change', (event) => { frame.dataset.buttonStyle = event.currentTarget.value; });
  editor.querySelector('[name="font"]')?.addEventListener('change', (event) => { frame.dataset.font = event.currentTarget.value; });

  editor.addEventListener('submit', () => {
    isSubmitting = true;
    const label = document.querySelector('#profile-save-state');
    if (label) label.textContent = label.dataset.saving || 'Enregistrement…';
  });
  document.querySelector('[data-copy-profile]')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;
    const url = button.dataset.copyProfile;
    const state = document.querySelector('#profile-copy-state');
    if (!url) return;
    try {
      await navigator.clipboard.writeText(url);
      if (state) state.textContent = state.dataset.copySuccess || 'Lien copié';
      else button.textContent = 'Lien copié';
    } catch {
      if (state) state.textContent = url;
    }
  });
})();
