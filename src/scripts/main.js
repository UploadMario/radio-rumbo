import '../styles/main.css';
import './navigation.js';
import './motion.js';
import './media.js';
import './player.js';

const bannerCarousel = document.querySelector('[data-banner-carousel]');

if (bannerCarousel) {
  Promise.all([
    import('@splidejs/splide'),
    import('@splidejs/splide/css'),
  ]).then(([splideModule]) => {
    const Splide = splideModule.default;
    new Splide(bannerCarousel.querySelector('.splide'), {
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
}
