/**
 * @file
 * Disclosure mega menu: one panel open at a time, Escape closes and returns
 * focus, focus leaving a panel closes it, and a toggle collapses the menu on
 * narrow screens.
 */
((Drupal, once) => {
  Drupal.behaviors.hrflowMegaMenu = {
    attach(context) {
      once('hrflow-mega-menu', '[data-site-header]', context).forEach((header) => {
        const nav = header.querySelector('.site-nav');
        const toggle = header.querySelector('[data-mobile-menu]');
        const triggers = Array.from(header.querySelectorAll('[data-menu-trigger]'));
        const compact = window.matchMedia('(max-width: 63.99em)');

        const panelFor = (trigger) => document.getElementById(trigger.getAttribute('aria-controls'));
        const setPanel = (trigger, open) => {
          trigger.setAttribute('aria-expanded', String(open));
          panelFor(trigger).hidden = !open;
        };
        const closeAll = (except) => triggers.forEach((trigger) => trigger !== except && setPanel(trigger, false));
        const setNavigation = (open) => {
          toggle.setAttribute('aria-expanded', String(open));
          nav.hidden = compact.matches && !open;
          if (!open) closeAll();
        };

        triggers.forEach((trigger) => {
          setPanel(trigger, false);
          trigger.addEventListener('click', () => {
            const open = trigger.getAttribute('aria-expanded') !== 'true';
            closeAll(trigger);
            setPanel(trigger, open);
          });
          // Close a desktop panel when keyboard focus moves outside its item.
          trigger.parentElement.addEventListener('focusout', (event) => {
            if (!compact.matches && event.relatedTarget && !trigger.parentElement.contains(event.relatedTarget)) {
              setPanel(trigger, false);
            }
          });
        });

        toggle.hidden = false;
        toggle.addEventListener('click', () => setNavigation(nav.hidden));
        compact.addEventListener('change', () => setNavigation(false));

        header.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape') return;
          const open = triggers.find((trigger) => trigger.getAttribute('aria-expanded') === 'true');
          if (open) {
            setPanel(open, false);
            open.focus();
          }
          else if (compact.matches && !nav.hidden) {
            setNavigation(false);
            toggle.focus();
          }
        });
        document.addEventListener('click', (event) => {
          if (!header.contains(event.target)) {
            closeAll();
            if (compact.matches) setNavigation(false);
          }
        });

        header.classList.add('navigation-ready');
        setNavigation(false);
      });
    },
  };
})(Drupal, once);
