# Content model and editor guide

Everything below is provisioned by `scripts/seed.php` and exported to `config/sync`. Editors manage content in the Drupal UI and never need to edit Twig, CSS or PHP.

## Content types

| Type | Machine name | Used for | Layout | Key fields |
|---|---|---|---|---|
| Landing Page | `landing` | Home | Paragraph sections, full-bleed | Hero headline, Summary, Eyebrow, Primary/Secondary action, Hero poster image, Hero video (MP4, WebM, small-screen MP4), Sections |
| Service | `service` | 35 service and practice pages | **Layout Builder** (default layout + per-page overrides) | Service area*, Summary, Body, Sections, Technologies, Related services, Featured, Primary action |
| Solution | `solution` | Cross-practice solutions | **Layout Builder** | Summary, Body, Sections, Technologies, Related services |
| Project | `project` | Portfolio case studies | Structured case-study template | Delivery status*, Repository, Body (overview), Business problem, Technical solution, Architecture, Implementation approach, Lessons learned, Screenshots, Technologies, Related services, Featured |
| Insight | `insight` | Articles, guides, field notes | Article template | Article type, Summary, Body, Sections, Technologies, Related services, Featured |
| Basic Page | `page` | Company, resources, legal | Body + Sections | Embedded listing or form, Summary, Eyebrow |

Fields on every type: Summary (hero and card text), Eyebrow, Hero image, Primary action, Sections, Technologies, Related services, Search description (meta and Open Graph; the summary is used when empty). Fields marked * are required.

**Delivery status** values are Working demonstration, Reference runbook and lab, Prototype, Proposed concept, and Production deployment. Use "Production deployment" only for verified live systems.

**Embedded listing or form** (Basic Page) values are Portfolio listing, Insights listing, Technology directory, Services directory, and Project consultation form. Editors choose what appears below the body; no code changes are needed.

## Taxonomies

| Vocabulary | Fields | Used by |
|---|---|---|
| Technologies (`technology`) | Name, Description, Category (Content platforms, Languages and frameworks, Cloud and infrastructure, AI and data, Microsoft 365 and Adobe, Mobile, Quality and delivery) | Node Technologies field, Technology Logo Grid, technology directory, portfolio filter |
| Service areas (`service_area`) | Name, Description | Service area field, services directory filter, contact form "Service of interest" |

## Paragraph types

Each section type has the shared fields **Eyebrow**, **Heading**, **Text**, **Background** (white, light gray, black, ink) and **Section anchor**.

| Paragraph | Extra fields | Renders as |
|---|---|---|
| Hero Video | Video (MP4), Video (WebM), Poster, Primary and Secondary action | `hero-video` component (h2 variant) |
| Hero Image | Image, Primary action | `hero-image` component |
| Rich Text | Section link, Show the latest insights | Prose; lists become a two-column feature grid |
| Image and Text | Image, Image position (left/right), Primary action | Split layout |
| Service Card Grid | Items (services), Section link | Numbered service cards; **featured services** View when empty |
| Project Showcase | Items (projects), Section link | Project cards; **featured projects** View when empty |
| Technology Logo Grid | Technologies | Technology tiles; all technologies when empty |
| FAQ Accordion | Questions (nested **FAQ item**: Question, Answer) | USWDS accordion |
| Statistics | Figures (nested **Statistic**: Value, Label) | Figure grid. Use verifiable numbers only. |
| Call to Action | Primary and Secondary action | CTA band |
| Process Timeline | Steps (nested **Process step**: Step, Description) | USWDS process list |
| Related Services | Items (services), Section link | Service cards; the page's related services when empty |
| Two Column Content | Second column | Two prose columns |
| Video Section | Video, Poster, Transcript or description | Native `<video controls>` with transcript disclosure |

## Media

| Type | Source | Notes |
|---|---|---|
| Image | `field_media_image` | Alt text is required. Image styles: `hrflow_hero` (1920w), `hrflow_wide` (1600w), `hrflow_card` (800×500 crop). |
| Video | `field_media_video_file` | MP4 and WebM allowed. Upload silent, looping files for heroes. |

## Views

| View | Displays | Features |
|---|---|---|
| `hrflow_services` | Page `/services`; Directory block; Featured block | Exposed practice area and keyword filters, pager (12), sorted by area then title |
| `hrflow_solutions` | Page `/solutions` | Card grid |
| `hrflow_portfolio` | Listing block; Featured block | Exposed status and technology filters, pager (9) |
| `hrflow_insights` | Listing block; Latest block | Exposed type filter, pager (9), newest first |
| `hrflow_related_services` | Block (argument: node ID) | Services referenced by the page (reverse relationship) |
| `hrflow_related_projects` | Block (argument: service ID) | Projects that reference the service |
| `hrflow_technology` | Directory block | Terms grouped by category |
| `hrflow_search` | Page `/search` | Core search index keywords, relevance sort, pager (10) |

## Menus

- **Main navigation**: three levels. A top-level item with children becomes a mega menu panel; second-level items become column headings, and third-level items become the links under them. Services → practice areas → services. Solutions, About Us, Our Work, Insights, Contact and Search are also menu items. Manage them at Structure → Menus → Main navigation.
- **Footer navigation**: two levels. Top-level items are column headings (use `<nolink>`), and children are links.

## Editor tasks

| Task | Where |
|---|---|
| Change the home headline, supporting text, buttons or hero video | Content → Home → Edit |
| Reorder or add home sections | Content → Home → Edit → Sections (drag, or "Add Section") |
| Add a service | Content → Add content → Service; choose a Service area; add a main-menu link under the practice area |
| Adjust the layout of all services | Structure → Content types → Service → Manage display → Manage layout |
| Override one service's layout | The service's **Layout** tab |
| Add a portfolio project | Content → Add content → Project; set Delivery status honestly; add Screenshots |
| Feature items on the home page | Tick **Featured** on services or projects, or select items in the home section |
| Manage technologies | Structure → Taxonomy → Technologies |
| Read consultation submissions | Structure → Webforms → Project consultation → Results |
| Edit form fields or messages | Structure → Webforms → Project consultation → Build / Settings |
| Edit menus | Structure → Menus |
| Meta tags | Configuration → Search and metadata → Metatag (defaults); per page via Search description |
| Redirects | Configuration → Search and metadata → URL redirects |

## Seed content

`seed/content/*.json` holds the initial content: 62 nodes, including the 46 required pages listed in `seed/pages.json`. Running the seed again updates a node only while it is exactly as the seed last saved it (tracked in the `hrflow.seed_log` state). Pages edited in Drupal are never overwritten.
