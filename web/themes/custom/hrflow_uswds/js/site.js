(function (Drupal, once) {
  Drupal.behaviors.hrflowNavigation = {
    attach(context) {
      once('hrflow-navigation', '[data-site-header]', context).forEach((header) => {
        const nav = header.querySelector('.site-nav');
        const toggle = header.querySelector('[data-mobile-menu]');
        const triggers = Array.from(nav.querySelectorAll('[data-menu-trigger]'));
        const compact = matchMedia('(max-width: 63.99em)');

        function setPanel(trigger, open) {
          const panel = document.getElementById(trigger.getAttribute('aria-controls'));
          panel.hidden = !open;
          trigger.setAttribute('aria-expanded', String(open));
        }

        function setNavigation(open) {
          toggle.setAttribute('aria-expanded', String(open));
          nav.hidden = compact.matches && !open;
          if (!open) triggers.forEach((trigger) => setPanel(trigger, false));
        }

        triggers.forEach((trigger) => {
          setPanel(trigger, false);
          trigger.addEventListener('click', () => {
            const open = trigger.getAttribute('aria-expanded') === 'false';
            triggers.forEach((other) => setPanel(other, other === trigger && open));
          });
        });

        toggle.addEventListener('click', () => setNavigation(nav.hidden));
        compact.addEventListener('change', () => {
          setNavigation(false);
          if (nav.hidden && nav.contains(document.activeElement)) toggle.focus();
        });
        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape') return;
          const open = triggers.find((trigger) => trigger.getAttribute('aria-expanded') === 'true');
          if (open && header.contains(document.activeElement)) {
            setPanel(open, false);
            open.focus();
          }
          else if (compact.matches && !nav.hidden && header.contains(document.activeElement)) {
            setNavigation(false);
            toggle.focus();
          }
        });
        document.addEventListener('click', (event) => {
          if (!header.contains(event.target)) setNavigation(false);
        });
        header.classList.add('navigation-ready');
        setNavigation(false);
      });
    },
  };
})(Drupal, once);
