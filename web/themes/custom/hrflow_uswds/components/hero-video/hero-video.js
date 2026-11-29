/**
 * @file
 * Cinematic hero playback. Autoplay starts only when motion is allowed and
 * the visitor has not asked to save data or paused the video before. The
 * control is a toggle button; playback also pauses while the hero is off screen.
 */
((Drupal, once) => {
  const KEY = 'hrflow.heroPaused';
  const remembered = () => {
    try { return window.localStorage.getItem(KEY) === '1'; }
    catch (e) { return false; }
  };
  const remember = (paused) => {
    try { window.localStorage.setItem(KEY, paused ? '1' : '0'); }
    catch (e) { /* Storage can be unavailable; the preference is optional. */ }
  };

  Drupal.behaviors.hrflowCinematic = {
    attach(context) {
      once('hrflow-cinematic', '[data-cinematic]', context).forEach((hero) => {
        const video = hero.querySelector('[data-cinematic-video]');
        const control = hero.querySelector('[data-video-control]');
        if (!video || !control) return;
        const label = control.querySelector('[data-video-label]');
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const saveData = navigator.connection && navigator.connection.saveData;
        let userPaused = remembered() || motion.matches || saveData;
        let visible = true;

        const render = () => {
          const paused = video.paused;
          control.dataset.paused = String(paused);
          label.textContent = paused ? Drupal.t('Play background video') : Drupal.t('Pause background video');
        };
        const play = () => {
          if (video.preload === 'none') video.preload = 'auto';
          const attempt = video.play();
          if (attempt) attempt.catch(render);
        };

        video.muted = true;
        video.addEventListener('playing', () => { video.classList.add('is-playing'); render(); });
        video.addEventListener('pause', render);
        // Hide the control only when playback has truly failed. A <source>
        // skipped because its media query does not match also fires "error",
        // so individual source errors are ignored unless no source is left.
        const failed = () => {
          if (video.error || video.networkState === HTMLMediaElement.NETWORK_NO_SOURCE) {
            control.hidden = true;
          }
        };
        video.addEventListener('error', failed);
        const sources = video.querySelectorAll('source');
        if (sources.length) {
          sources[sources.length - 1].addEventListener('error', () => window.setTimeout(failed, 0));
        }
        control.hidden = false;
        control.addEventListener('click', () => {
          userPaused = !video.paused;
          remember(userPaused);
          if (userPaused) video.pause();
          else play();
        });
        motion.addEventListener('change', (event) => {
          if (event.matches) { userPaused = true; video.pause(); }
        });
        if ('IntersectionObserver' in window) {
          new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            if (!visible) video.pause();
            else if (!userPaused) play();
          }, { threshold: 0.1 }).observe(hero);
        }
        if (!userPaused) play();
        render();
      });
    },
  };
})(Drupal, once);
