/**
 * @file
 * Accordion disclosure for FAQ components. Panels start open in the markup
 * so content is available without JavaScript; this behavior collapses them.
 */
((Drupal, once) => {
  Drupal.behaviors.hrflowFaq = {
    attach(context) {
      once('hrflow-faq', '[data-faq]', context).forEach((accordion) => {
        accordion.querySelectorAll('.usa-accordion__button').forEach((button, index) => {
          const panel = document.getElementById(button.getAttribute('aria-controls'));
          const set = (open) => {
            button.setAttribute('aria-expanded', String(open));
            panel.hidden = !open;
          };
          set(index === 0);
          button.addEventListener('click', () => set(button.getAttribute('aria-expanded') !== 'true'));
        });
      });
    },
  };
})(Drupal, once);
