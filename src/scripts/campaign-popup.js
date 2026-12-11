const popup = document.querySelector('[data-campaign-popup]');

if (popup instanceof HTMLDialogElement) {
  const campaignId = popup.dataset.campaignPopup || '';
  let seen = false;
  try {
    seen = campaignId !== '' && window.sessionStorage.getItem(`radio-rumbo-campaign-${campaignId}`) === '1';
  } catch (error) {
    seen = false;
  }

  if (!seen && typeof popup.showModal === 'function') {
    popup.showModal();
    popup.addEventListener('close', () => {
      try {
        if (campaignId !== '') {
          window.sessionStorage.setItem(`radio-rumbo-campaign-${campaignId}`, '1');
        }
      } catch (error) {
        return;
      }
    }, { once: true });
  }
}
