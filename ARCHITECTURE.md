# Architecture

## System overview

```mermaid
flowchart LR
  subgraph Browser
    UI[Twig + SDC markup<br/>USWDS CSS<br/>Drupal behaviors]
  end
  subgraph DDEV["DDEV (Docker)"]
    Router[Traefik router<br/>HTTPS] --> Web[nginx + PHP-FPM 8.3<br/>Drupal 11.4]
    Web --> DB[(MariaDB 10.11)]
    Web --> Files[(public files<br/>media, image styles)]
    Web --> Mail[Mailpit<br/>captured email]
  end
  UI <--> Router
  Seed[scripts/seed.php<br/>seed/content/*.json] -->|drush php:script| Web
  Config[config/sync] <-->|drush cex / cim| Web
```

## Drupal layers

```mermaid
flowchart TB
  subgraph Content
    N[Nodes: landing, service, solution, project, insight, page]
    P[Paragraph sections<br/>14 section types + 3 item types]
    T[Taxonomies: technology, service_area]
    M[Media: image, video]
  end
  subgraph Assembly
    LB[Layout Builder<br/>service, solution]
    V[Views: services, solutions, portfolio,<br/>insights, related, technology, search]
    W[Webform: hrflow_consultation]
    Menu[Menus: main 3 levels, footer 2 levels]
  end
  subgraph Theme["hrflow_uswds theme"]
    Pre[Preprocess hooks<br/>entities → props]
    SDC[14 Single Directory Components]
    Tw[Templates: page, node, paragraph, views, forms]
  end
  N --> P
  N --> T
  N --> M
  N --> LB
  N --> V
  Menu --> Pre
  V --> Tw
  LB --> Tw
  P --> Pre --> SDC
  Tw --> SDC
```

## Key decisions

| Decision | Reason |
|---|---|
| Custom theme with `base theme: false` | Full control of markup for accessibility and USWDS classes. The theme supplies its own `html`, `page`, `field`, `block`, form, pager and status-message templates. |
| USWDS compiled from source (`scss/_uswds-theme.scss`) | Applies the black-and-white tokens and Public Sans through official settings, and includes only the packages used (one 220 KiB stylesheet instead of 540 KiB prebuilt CSS plus overrides). |
| USWDS header/nav CSS **not** loaded | Its off-canvas behavior depends on USWDS JavaScript and fights the transparent overlay. The header and mega menu use USWDS tokens with a custom, accessible disclosure pattern (`components/mega-menu/mega-menu.js`). |
| Preprocess → SDC props | Templates stay presentational; entity access and cache metadata are handled in one place (`hrflow_uswds.theme`). |
| Nested paragraphs for FAQ, process and statistics | Editors fill in labelled fields instead of "one per line" text conventions. |
| Seed script plus exported configuration | `scripts/seed.php` makes a new environment reproducible from code. `config/sync` is the reviewable, deployable record of the configuration. |
| Idempotent seed with change detection | Seed content is updated only while it is exactly as the script last saved it (`hrflow.seed_log` in state). Editor changes are never overwritten, and nothing is deleted. |
| Core Search (`search_node`) + Views | No external search service is needed. Results respect node access. Drupal 11.4 moved node search into the `search_node` submodule. |
| Webform + Honeypot + Inline Form Errors | Server-side validation, spam protection, and accessible inline errors with a summary at the top. |

## Request flow: home page

1. `hrflow_uswds_preprocess_page()` sees the front page landing node and builds `hrflow_uswds:hero-video` props from the Home node's fields (headline, summary, CTAs, poster, video media). It falls back to the bundled loop when no video media is selected.
2. `page.html.twig` renders the header component with `immersive: true`, so the header is absolutely positioned and transparent over the hero.
3. `node--landing.html.twig` prints `field_sections`; each paragraph is rendered by `paragraphs/paragraph--{bundle}.html.twig`, which extends the base section template and includes SDC components.
4. Section listings (featured services, featured projects, latest insights) are Views embedded by preprocess when an editor leaves the item references empty.

## Caching

Preprocess helpers attach cache metadata for every entity, media access result, link URL and image style they read. Listings depend on `node_list:*` and `taxonomy_term_list:*` tags through Views. The main menu adds `route.menu_active_trails` contexts.

## Directory map (theme)

```
web/themes/custom/hrflow_uswds/
├── hrflow_uswds.info.yml / .libraries.yml / .theme
├── scss/            _uswds-theme.scss (settings), _hrflow.scss (global), site.scss (entry)
├── components/      14 SDC components: *.component.yml, *.twig, *.css, *.js
├── templates/       layout/, content/, paragraphs/, navigation/, views/, misc/
├── js/site.js       reveal-on-scroll behavior (disabled for reduced motion)
├── videos/ images/  hero loop renditions, poster and section imagery
├── build.mjs        Sass build (npm run build)
└── tests/           Playwright + axe-core specs
```
