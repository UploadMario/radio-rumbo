import '../styles/admin.css';
import './navigation.js';

const mediaInput = document.querySelector('[data-media-image], [data-banner-image]');

if (mediaInput instanceof HTMLInputElement) {
  Promise.all([
    import('filepond'),
    import('filepond-plugin-file-validate-type'),
    import('filepond-plugin-file-validate-size'),
    import('filepond-plugin-image-preview'),
    import('filepond/dist/filepond.min.css'),
    import('filepond-plugin-image-preview/dist/filepond-plugin-image-preview.css'),
  ]).then(([filePond, validateType, validateSize, imagePreview]) => {
    const FilePond = filePond.default || filePond;
    FilePond.registerPlugin(
      validateType.default,
      validateSize.default,
      imagePreview.default,
    );
    const area = mediaInput.dataset.mediaArea || 'banners';
    FilePond.create(mediaInput, {
      allowProcess: false,
      allowMultiple: false,
      storeAsFile: true,
      credits: false,
      acceptedFileTypes: ['image/jpeg', 'image/png', 'image/webp'],
      maxFileSize: '5MB',
      labelIdle: 'Arrastra una imagen o <span class="filepond--label-action">selecciónala</span>',
      labelFileTypeNotAllowed: 'Formato no permitido. Usa JPG, PNG o WebP.',
      fileValidateTypeLabelExpectedTypes: 'JPG, PNG o WebP',
      labelMaxFileSizeExceeded: 'La imagen supera el tamaño máximo.',
      labelMaxFileSize: 'El máximo permitido es 5 MB.',
      labelTapToCancel: 'pulsa para cancelar',
      labelTapToUndo: 'pulsa para deshacer',
      labelButtonRemoveItem: 'Eliminar imagen',
      labelButtonAbortItemLoad: 'Cancelar carga',
      styleButtonRemoveItemPosition: 'button',
      ariaLabel: area === 'team' ? 'Seleccionar foto del integrante' : 'Seleccionar imagen del banner',
    });
  });
}

const adminNavToggle = document.querySelector('[data-admin-nav-toggle]');
const adminSidebar = document.querySelector('[data-admin-sidebar]');
let lastAdminNavFocus = null;

if (adminNavToggle && adminSidebar) {
  const closeAdminNav = ({ restoreFocus = false } = {}) => {
    adminSidebar.classList.remove('is-open');
    adminNavToggle.setAttribute('aria-expanded', 'false');
    if (restoreFocus && lastAdminNavFocus instanceof HTMLElement) {
      lastAdminNavFocus.focus({ preventScroll: true });
    }
  };

  adminNavToggle.addEventListener('click', () => {
    lastAdminNavFocus = document.activeElement;
    const isOpen = adminSidebar.classList.toggle('is-open');
    adminNavToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    if (isOpen) {
      adminSidebar.querySelector('a')?.focus({ preventScroll: true });
    }
  });

  adminSidebar.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => closeAdminNav());
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && adminSidebar.classList.contains('is-open')) {
      event.preventDefault();
      closeAdminNav({ restoreFocus: true });
    }
  });
}

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
  toggle.addEventListener('click', () => {
    const input = document.getElementById(toggle.getAttribute('aria-controls') || '');
    if (!input) return;
    const isPassword = input.getAttribute('type') === 'password';
    input.setAttribute('type', isPassword ? 'text' : 'password');
    toggle.textContent = isPassword ? 'Ocultar' : 'Mostrar';
    toggle.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
  });
});

document.querySelectorAll('[data-admin-filter]').forEach((filter) => {
  if (!(filter instanceof HTMLInputElement)) return;
  const tableId = filter.getAttribute('aria-controls');
  const table = tableId ? document.getElementById(tableId) : null;
  if (!table) return;
  const rows = [...table.querySelectorAll('[data-admin-row]')];
  const count = document.querySelector(`[data-admin-count="${tableId}"]`);
  const selectFilters = [...document.querySelectorAll(`[data-admin-filter-select][aria-controls="${tableId}"]`)]
    .filter((select) => select instanceof HTMLSelectElement);
  const update = () => {
    const query = filter.value.trim().toLocaleLowerCase();
    const selected = Object.fromEntries(selectFilters.map((select) => [select.dataset.adminFilterSelect || '', select.value]));
    let visible = 0;
    rows.forEach((row) => {
      const matchesQuery = query === '' || (row.getAttribute('data-search-text') || row.textContent || '').toLocaleLowerCase().includes(query);
      const matchesSelects = Object.entries(selected).every(([key, value]) => value === '' || row.getAttribute(`data-filter-${key}`) === value);
      const matches = matchesQuery && matchesSelects;
      row.setAttribute('data-filter-hidden', matches ? 'false' : 'true');
      if (matches) visible += 1;
    });
    if (count) count.textContent = `${visible} ${visible === 1 ? 'resultado' : 'resultados'}`;
  };
  filter.addEventListener('input', update);
  selectFilters.forEach((select) => select.addEventListener('change', update));
  update();
});
