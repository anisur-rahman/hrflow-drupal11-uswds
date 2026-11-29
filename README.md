# HRFlow Technologies

Native Drupal 11 site for an independent IT consulting practice. It uses DDEV with PHP 8.3 and MariaDB 10.11, Composer and Drush, Webform 6.3, Paragraphs, Layout Builder, Views, Media Library, and a USWDS 3 theme built with Sass and Drupal Single Directory Components.

## Local installation

Start Docker Desktop and use these commands from the project root.

```sh
bash scripts/install.sh --new
ddev launch
ddev drush uli
```

Use `--new` for an empty local database only. To configure an existing starter installation, take a database backup first and run `bash scripts/install.sh --refresh`. Refresh imports missing seed items and replaces the identifiable generic content shipped with the starter. It preserves existing authored body content and hero settings. It also installs modules, switches to the HRFlow theme, and provisions its navigation and block regions.

The source inventory is [seed/pages.json](seed/pages.json). The 46 requested pages are supplemented by illustrative Project and Solution entries and two additional Insights. Drupal editors manage site content after installation. Seed files provide initial content.

## Editorial controls

- Edit **Home** under **Content** to change the headline, page summary, primary and secondary actions, MP4, WebM and hero poster. Manage the homepage sections on the same edit form.
- Manage **Main navigation** and **Footer navigation** in **Structure → Menus**. Primary links with descendants become disclosure menus. Under Services, the second level becomes the column list and the third level supplies the links.
- Use **Manage display → Manage layout** on Service, Solution and Project to configure the bundle layout. Use the node’s **Layout** tab for individual overrides.
- Edit the Project and Insight listings in **Structure → Views**. Only published entries are included. The home sections use the corresponding listing whenever no featured project references are selected or **Show the latest insights listing** is enabled.
- Manage consultation submissions and settings in **Structure → Webforms → Project consultation**. The seed stores submissions in Drupal. Configure delivery, spam controls and retention for the actual operating environment before enabling production intake.
- In Paragraphs, the process timeline uses one step per line. The FAQ uses one `Question | Answer` pair per line. The technology grid accepts names separated by ` · `. Section anchors can be changed with the corresponding CTA destinations.

## Hero footage and image assets

The bundled abstract MP4 is inherited demo footage. The homepage labels it **Placeholder footage** until a Drupal Video item is selected. Use **Media Library → Video** to upload approved silent MP4 and WebM files, then select both formats on Home. Supply a matching landscape poster from **Media Library → Image**. Export a short seamless loop, strip the audio track, and use H.264 with fast-start metadata for MP4 and an equivalent WebM encode. Verify the first frame matches the poster, mobile cropping preserves the composition, and playback degrades cleanly with reduced motion or blocked autoplay.

The [hero poster](web/themes/custom/hrflow_uswds/images/data-center.jpg) and [Cloud and DevOps photograph](web/themes/custom/hrflow_uswds/images/network-panel.jpg) were created using built-in image generation. The hero prompt requested a dark, low-angle monochrome data center aisle with the vanishing point on the right and clear space for headline copy on the left. The Cloud and DevOps prompt requested a close monochrome editorial photograph of orderly network patch cables. Both prompts excluded logos, text and watermarks.

## Verification and deployment

```sh
cd web/themes/custom/hrflow_uswds
npm install
npm run build
npx playwright install chromium
npm test
```

Set `HRFLOW_BASE_URL` to test another running environment. The GitHub Actions workflow provisions a fresh DDEV site, reruns the refresh, checks PHP syntax and runs Playwright with axe. Automated checks cover representative pages and interactions. Manual screen reader, zoom, keyboard and browser checks are required before making a Section 508 conformance claim.

Generate and commit dependency lockfiles from a working environment. Export the verified Drupal configuration using `ddev drush config:export` for the target site workflow. A configuration export does not include node content, custom menu link entities, files or submissions. Use a database and files migration or an approved content deployment workflow to move those entities. Configure production trusted hosts, HTTPS, backups, scheduled cron, restricted editor access, mail delivery and appropriate retention in the deployment environment. Review the draft Privacy Policy, Terms of Use and Accessibility Statement before public release.
