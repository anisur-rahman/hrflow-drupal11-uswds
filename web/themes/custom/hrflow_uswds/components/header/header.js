/**
 * @file
 * Sticky header: adds .is-scrolled once the page leaves the top, so the
 * transparent hero header becomes solid and every header compacts.
 */
((Drupal, once) => {
  Drupal.behaviors.hrflowStickyHeader = {
    attach(context) {
      once('hrflow-sticky-header', '[data-site-header]', context).forEach((header) => {
        let queued = false;
        const update = () => {
          queued = false;
          header.classList.toggle('is-scrolled', window.scrollY > 24);
        };
        window.addEventListener('scroll', () => {
          if (!queued) {
            queued = true;
            window.requestAnimationFrame(update);
          }
        }, { passive: true });
        update();
      });
    },
  };
})(Drupal, once);
