import '../styles/main.css';
import './navigation.js';
import './motion.js';
import './media.js';
import './player.js';
import './campaign-popup.js';

const bannerCarousels = document.querySelectorAll('[data-banner-carousel]');

if (bannerCarousels.length > 0) {
  Promise.all([
    import('@splidejs/splide'),
    import('@splidejs/splide/css'),
  ]).then(([splideModule]) => {
    const Splide = splideModule.default;
    bannerCarousels.forEach((bannerCarousel) => {
      const root = bannerCarousel.querySelector('.splide');
      if (!(root instanceof HTMLElement)) {
        return;
      }

      new Splide(root, {
        type: 'slide',
        perPage: 1,
        arrows: true,
        pagination: true,
        autoplay: false,
        rewind: true,
        keyboard: 'global',
        pauseOnHover: true,
        pauseOnFocus: true,
        reducedMotion: { speed: 0, rewindSpeed: 0, autoplay: false },
      }).mount();
    });
  });
}
