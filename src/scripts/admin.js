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
const adminSidebar = document.querySelector('.admin-sidebar');

if (adminNavToggle && adminSidebar) {
  adminNavToggle.addEventListener('click', () => {
    const isOpen = adminSidebar.classList.toggle('is-open');
    adminNavToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });

  adminSidebar.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      adminSidebar.classList.remove('is-open');
      adminNavToggle.setAttribute('aria-expanded', 'false');
    });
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
