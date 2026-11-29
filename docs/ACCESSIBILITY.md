# Accessibility

**Target:** WCAG 2.2 Level AA, using the Section 508 (Revised 508 Standards, which incorporate WCAG 2.0 AA) criteria as a reference.

**Status:** automated testing passes on all representative pages at three viewport sizes. **Manual testing with assistive technology has not been done yet**, so the site does **not** claim WCAG 2.2 AA or Section 508 conformance. The public Accessibility Statement is marked as a draft for the same reason.

## What is built in

| Area | Implementation |
|---|---|
| Structure | One `<h1>` per page (tested on all 46 pages), sequential headings, landmarks (`header`, `nav` labelled Primary/Footer/Breadcrumb/section, `main`, `footer`), and labelled `section`s |
| Bypass blocks | "Skip to main content" is the first focusable element; `main` has `tabindex="-1"` |
| Navigation | Mega menu built from disclosure buttons with `aria-expanded`/`aria-controls`. Escape closes and returns focus, focus leaving a panel closes it, and clicking outside closes it. Mobile toggle with the same behavior. Works on hover and focus without JavaScript. Current page marked with `aria-current="page"` in the breadcrumb and side navigation. |
| Focus | 3px `#2491FF` outline with offset on every interactive element. Whole-card links show the focus ring on the card. |
| Color | All text pairs ≥ 4.5:1 (see DESIGN-SYSTEM.md). Information is never conveyed by color alone. |
| Motion | The hero video is muted, has no audio track, and stays paused when `prefers-reduced-motion: reduce` or Save-Data is set. A visible pause/play button is available at all times and the choice is remembered. Reveal animations are disabled for reduced motion. The decorative video is `aria-hidden`. |
| Media | Images use meaningful alt text from the media library; decorative images use `alt=""`. The Video Section paragraph provides native controls and a transcript field. |
| Forms | Visible labels, "(required)" in text, hints linked by `aria-describedby`, server-side validation with inline errors (Inline Form Errors), `aria-invalid` on failing fields, an error summary announced with `role="alert"`, and autocomplete tokens for name, organization, email and phone. Honeypot instead of a CAPTCHA. |
| Responsive | Reflows from 320px without horizontal scrolling (tested at 390px and 834px); text resizes with rem units. |
| Language | `<html lang="en">` |

## Automated results

Run `npm test` in the theme. Latest run (2026-11-28) against the local DDEV site:

| Check | Pages and states | Viewports | Result |
|---|---|---|---|
| axe-core (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`, `section508`, `best-practice`) | 15 representative pages: home, services directory, practice overview, service, solution, portfolio, project, insights, guide, technology stack, approach, about, contact, accessibility statement, search results | desktop 1440, tablet 834, mobile 390 | 0 violations |
| axe-core on the contact form with validation errors displayed | 1 | 3 | 0 violations |
| Keyboard: mega menu, Escape, focus return, mobile menu, skip link, focus visibility | — | per test | pass |
| Hero: reduced-motion pause, keyboard pause and play | — | 3 | pass |

Automated tools find only part of WCAG failures. The issues fixed during development included duplicate `nav` landmarks from Drupal's menu block wrapper, an empty heading, heading-order gaps on listing pages, and the error summary being dropped.

## Manual testing still required before a conformance claim

- [ ] Screen readers: VoiceOver with Safari (macOS, iOS), NVDA with Firefox and Chrome, JAWS with Chrome, TalkBack with Chrome (Android). Cover home, mega menu, a service page, a project page, search and the contact form, including error recovery and confirmation.
- [ ] Zoom and reflow: 200% and 400% browser zoom, and text spacing overrides (WCAG 1.4.12).
- [ ] Windows High Contrast / forced colors mode: check button borders, focus rings and the video control.
- [ ] Voice control (Voice Control on macOS, Dragon): activate the mega menu and form controls by name.
- [ ] Keyboard-only walkthrough of the Drupal editing experience if editors with disabilities will use it.
- [ ] Content review: alt text quality for project screenshots, link text in context, and reading level.
- [ ] PDF and video assets added later need their own review (captions, tagged PDFs).
- [ ] Confirm that third-party embeds added later (analytics, chat) do not introduce barriers.

Record the results, then update the "Known limitations" section and the review date in the Accessibility Statement (Content → Accessibility Statement → Edit).
