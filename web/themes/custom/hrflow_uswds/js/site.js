/**
 * @file
 * Site-wide behaviors: reveal sections as they scroll into view.
 */
((Drupal, once) => {
  Drupal.behaviors.hrflowReveal = {
    attach(context) {
      const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduce || !('IntersectionObserver' in window)) return;
      const targets = once('hrflow-reveal', '.reveal', context);
      if (!targets.length) return;
      document.documentElement.classList.add('js-reveal');
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
      targets.forEach((target) => observer.observe(target));
    },
  };
})(Drupal, once);
