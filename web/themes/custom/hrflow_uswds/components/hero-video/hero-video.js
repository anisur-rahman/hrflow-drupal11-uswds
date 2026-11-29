(function (Drupal, once) {
  Drupal.behaviors.hrflowCinematic = {
    attach(context) {
      once('hrflow-cinematic', '[data-cinematic]', context).forEach((hero) => {
        const video = hero.querySelector('video');
        const control = hero.querySelector('[data-video-control]');
        if (!video || !control) return;

        const preference = matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => {
          control.textContent = video.paused ? Drupal.t('Play background video') : Drupal.t('Pause background video');
        };
        const play = () => video.play().catch(update);
        video.muted = true;
        control.hidden = false;
        video.addEventListener('play', update);
        video.addEventListener('pause', update);
        video.addEventListener('error', () => {
          control.disabled = true;
          control.textContent = Drupal.t('Background video unavailable');
        });
        control.addEventListener('click', () => {
          if (video.paused) play();
          else video.pause();
        });
        preference.addEventListener('change', (event) => {
          if (event.matches) video.pause();
        });
        if (!preference.matches) play();
      });
    },
  };
})(Drupal, once);
