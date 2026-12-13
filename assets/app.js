(() => {
  'use strict';

  const body = document.body;
  const toggle = document.querySelector('[data-menu-toggle]');
  const closeButtons = document.querySelectorAll('[data-menu-close]');
  const sidebar = document.getElementById('sidebar');

  function closeMenu() {
    body.classList.remove('menu-open');
    toggle?.focus();
  }

  toggle?.addEventListener('click', () => {
    const willOpen = !body.classList.contains('menu-open');
    body.classList.toggle('menu-open', willOpen);
    if (willOpen) sidebar?.querySelector('a')?.focus();
  });
  closeButtons.forEach((button) => button.addEventListener('click', closeMenu));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && body.classList.contains('menu-open')) closeMenu();
  });

  document.querySelectorAll('[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.requestSubmit());
  });

  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const value = button.dataset.copy || '';
      if (!value) return;
      try {
        await navigator.clipboard.writeText(value);
        button.textContent = 'Copiado';
      } catch {
        const temporary = document.createElement('textarea');
        temporary.value = value;
        temporary.setAttribute('readonly', '');
        temporary.style.position = 'fixed';
        temporary.style.opacity = '0';
        document.body.append(temporary);
        temporary.select();
        const copied = document.execCommand('copy');
        temporary.remove();
        button.textContent = copied ? 'Copiado' : 'Selecione o cupom';
      }
      window.setTimeout(() => { button.textContent = 'Copiar cupom'; }, 1800);
    });
  });

  const publicationForm = document.getElementById('publication-form');
  const publicationFormTitle = document.getElementById('publication-form-title');
  const field = (name) => publicationForm?.elements.namedItem(name);
  const setLocalDate = (input, value) => {
    if (!input || !value) return;
    const normalized = value.includes('T') ? value : `${value.replace(' ', 'T')}Z`;
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return;
    const offset = date.getTimezoneOffset() * 60000;
    input.value = new Date(date.getTime() - offset).toISOString().slice(0, 16);
  };

  document.querySelectorAll('[data-edit-publication]').forEach((button) => {
    button.addEventListener('click', () => {
      if (!publicationForm) return;
      let item;
      try {
        item = JSON.parse(button.dataset.editPublication || '{}');
      } catch {
        return;
      }
      field('id').value = item.id || '';
      field('type').value = item.type || 'article';
      field('title').value = item.title || '';
      field('slug').value = item.slug || '';
      field('summary').value = item.summary || '';
      field('body').value = item.body || '';
      field('category').value = item.category || '';
      field('parent_id').value = item.parent_id || '';
      field('status').value = item.status || 'draft';
      setLocalDate(field('publish_at'), item.publish_at || '');
      setLocalDate(field('expires_at'), item.expires_at || '');
      const metadata = item.metadata || {};
      ['partner', 'coupon', 'benefit_url', 'project_status', 'video_url', 'duration'].forEach((key) => {
        const input = field(key);
        if (input) input.value = metadata[key] || '';
      });
      if (publicationFormTitle) publicationFormTitle.textContent = 'Editar publicação';
      publicationForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
      field('title')?.focus();
    });
  });

  document.querySelector('[data-reset-publication]')?.addEventListener('click', () => {
    window.setTimeout(() => {
      if (field('id')) field('id').value = '';
      if (publicationFormTitle) publicationFormTitle.textContent = 'Nova publicação';
    }, 0);
  });

  publicationForm?.addEventListener('submit', (event) => {
    const publish = field('publish_at')?.value;
    const expiration = field('expires_at')?.value;
    if (publish && expiration && new Date(expiration) <= new Date(publish)) {
      event.preventDefault();
      field('expires_at')?.setCustomValidity('A expiração deve ocorrer depois da publicação.');
      field('expires_at')?.reportValidity();
    } else {
      field('expires_at')?.setCustomValidity('');
    }
  });
})();
