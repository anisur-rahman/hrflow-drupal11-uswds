# Design system

A minimalist black-and-white enterprise system built on **USWDS 3.14 design tokens** with **Public Sans**. Inspirations: GoFUF (service structure and content organization), FBI.gov (cinematic integrated hero), designsystem.digital.gov (components, tokens, accessibility). Branding, copy, logos and footage are original. No government banner, seals or agency styling cues are used.

## Tokens

Configured in `web/themes/custom/hrflow_uswds/scss/_uswds-theme.scss` and exposed as CSS custom properties in `_hrflow.scss`.

| Role | Hex | USWDS token | CSS variable |
|---|---|---|---|
| Black | `#000000` | `black` | `--hr-black` |
| Dark background | `#080808` | — (custom) | `--hr-dark` |
| Ink (text, primary) | `#1B1B1B` | `gray-90` | `--hr-ink` |
| Gray (secondary text) | `#565C65` | `gray-cool-60` | `--hr-gray` |
| Light gray (surfaces) | `#F0F0F0` | `gray-5` | `--hr-light` |
| White | `#FFFFFF` | `white` | `--hr-white` |
| Focus ring | `#2491FF` | `blue-40v` | `--hr-focus` |

All text/background pairs meet WCAG AA (computed with the WCAG relative-luminance formula):

| Pair | Ratio |
|---|---|
| Ink `#1B1B1B` on white | 17.2:1 |
| Gray `#565C65` on white | 6.7:1 |
| Gray `#565C65` on light gray `#F0F0F0` | 5.9:1 |
| White on dark `#080808` | 20.0:1 |
| Secondary text `#B8BCC2` on dark | 10.5:1 |
| Footer headings `#9FA4AA` on dark | 8.0:1 |

Typography: Public Sans for every role (`$theme-font-role-*: "sans"`). Display headings use weights 800–900 with tight tracking. Body text is 1.0625rem with a 1.7 line height in prose, and line length is capped at about 68 characters.

Spacing: USWDS `units()` for component spacing, and a fluid section rhythm `--hr-section: clamp(4rem, 9vw, 8.5rem)`. The grid container is 87.5rem wide (`widescreen`) with 2–4 unit gutters.

Shape: square corners everywhere (`$theme-button-border-radius: 0`, `$theme-card-border-radius: 0`).

## USWDS packages compiled

`uswds-global`, `uswds-typography`, `uswds-form-controls`, accordion, alert, breadcrumb, button, card, form, layout-grid, pagination, process-list, search, sidenav, skipnav, summary-box, tag. The header, nav and megamenu packages are intentionally excluded (see ARCHITECTURE.md).

## Section styles

Every Paragraph section has an editor-selectable **Background**: Default (white), Light gray, Black (`#080808`) or Ink (`#1B1B1B`). Dark sections invert text, buttons, cards, tags, accordions and timelines automatically.

## Components (Single Directory Components)

| Component | Files | Notes |
|---|---|---|
| `header` | yml, twig, css, js | Brand plus navigation slot. **Sticky** on every page (offset below the admin toolbar). `immersive` makes it fixed and transparent over the hero. After 24px of scrolling it gets `.is-scrolled`: a solid, blurred black background and a compact 4.25rem bar. Anchors and focus land below it through `scroll-padding-top`. |
| `mega-menu` | yml, twig, css, js | Three-level disclosure menu from the Drupal main menu. Escape closes and returns focus, focus leaving a panel closes it, one panel open at a time, collapses behind a Menu toggle below 64em, and works on hover/focus without JavaScript. |
| `hero-video` | yml, twig, css, js | Cinematic hero (see below). |
| `hero-image` | yml, twig, css | Dark interior masthead with eyebrow, summary, meta line and actions. |
| `breadcrumb` | yml, twig, css | USWDS breadcrumb on the dark band. The current page is the final item. |
| `service-card` | yml, twig, css | Whole-card link, inverts on hover, optional numbering via CSS counters. |
| `project-card` | yml, twig, css | Screenshot (grayscale until hover), status tag, technology list. |
| `article-card` | yml, twig, css | Type and date metadata, read-more cue. |
| `faq-accordion` | yml, twig, css, js | USWDS bordered accordion. Answers are visible without JavaScript. |
| `technology-logo` | yml, twig, css | Typographic monogram tile (no third-party logos bundled). An editor-supplied logo is used if present. |
| `call-to-action` | yml, twig, css | Large CTA band with primary and secondary actions. |
| `process-timeline` | yml, twig, css | USWDS process list, horizontal on desktop. |
| `sidebar-navigation` | yml, twig, css | USWDS side nav built from the page's menu section. |
| `footer` | yml, twig, css | USWDS big footer: brand, CTA, four menu columns, legal row, return to top. |

## Cinematic hero

- **Integration:** the header overlays the hero (`position: absolute`, transparent gradient). The hero is `100svh`, full-bleed, with no border or radius. A three-layer shade (left for legibility, top for the navigation, bottom fading to `#080808`) flows into the dark capabilities section, which uses the same background.
- **Media:** the `<img>` poster is always rendered (no layout shift). The `<video>` fades in over it on `playing`. Sources are WebM (VP9), MP4 (H.264, fast-start) and a 540p MP4 for screens ≤ 40em via `<source media>`. `preload="none"` until playback is allowed. The video has a CSS `grayscale(1)` grade.
- **Behavior** (`hero-video.js`):
  - Autoplay starts only when `prefers-reduced-motion` is not set, Save-Data is off, and the visitor has not paused it before (remembered in `localStorage`).
  - Playback pauses while the hero is off screen.
  - A keyboard-accessible button switches between "Pause background video" and "Play background video".
  - The video is muted, looped, `playsinline` and `aria-hidden`, and has no audio track.
- **Editable in Drupal:** Content → Home → Edit has Hero headline, Summary (supporting text), Eyebrow, Primary and Secondary action (label and link), Hero poster image, and Hero video MP4, WebM and mobile MP4.

### Replacing the hero footage

The bundled loop (`videos/hero-loop-*.{mp4,webm}`, `images/hero-poster.jpg`) is **original generated placeholder footage**, rendered by `scripts/hero-footage/render.html` (deterministic canvas animation) and encoded by `scripts/hero-footage/encode.sh` (ffmpeg in Docker). To use professional footage:

1. Export a silent, seamlessly looping clip of 8–15 seconds. Keep the subject on the right and leave space for text on the left.
2. Encode three renditions:
   ```sh
   ffmpeg -i master.mov -an -c:v libx264 -preset slow -crf 26 -pix_fmt yuv420p -movflags +faststart -vf scale=1920:-2 hero-1080.mp4
   ffmpeg -i master.mov -an -c:v libvpx-vp9 -crf 40 -b:v 0 -row-mt 1 -vf scale=1920:-2 hero-1080.webm
   ffmpeg -i master.mov -an -c:v libx264 -preset slow -crf 28 -pix_fmt yuv420p -movflags +faststart -vf scale=960:-2 hero-540.mp4
   ffmpeg -i master.mov -vframes 1 -q:v 3 -vf scale=1600:-2 poster.jpg
   ```
3. In **Media → Add media → Video**, upload each file. Add the poster as **Image** media with empty-equivalent alt text ("Abstract background").
4. Edit **Home** and select the media in Hero video (MP4), (WebM), (small screens) and Hero poster image. The bundled loop is then no longer used.
5. Confirm the poster matches the first frame, that mobile cropping keeps the composition, and that reduced motion leaves the poster visible.

Keep the license for any third-party footage on file. Do not use footage from other organizations' websites.
