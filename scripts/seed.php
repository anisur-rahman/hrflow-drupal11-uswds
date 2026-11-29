<?php

use Drupal\block\Entity\Block;
use Drupal\Core\File\FileExists;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\system\Entity\Menu;
use Drupal\user\Entity\Role;
use Drupal\views\Entity\View;
use Drupal\webform\Entity\Webform;

/**
 * Creates a seed field and configures its editor and display plugins.
 */
function hrflow_field(string $entity, string $bundle, string $name, string $type, string $label, string $widget, ?string $formatter, array $storage = [], array $settings = []): void {
  if (!FieldStorageConfig::loadByName($entity, $name)) {
    FieldStorageConfig::create(['entity_type' => $entity, 'field_name' => $name, 'type' => $type] + $storage)->save();
  }
  if (FieldConfig::loadByName($entity, $bundle, $name)) {
    return;
  }
  FieldConfig::create(['entity_type' => $entity, 'bundle' => $bundle, 'field_name' => $name, 'label' => $label, 'settings' => $settings])->save();
  $repository = \Drupal::service('entity_display.repository');
  $repository->getFormDisplay($entity, $bundle)->setComponent($name, ['type' => $widget])->save();
  if ($formatter) {
    $repository->getViewDisplay($entity, $bundle)->setComponent($name, ['type' => $formatter, 'label' => 'hidden'])->save();
  }
}

$bundles = ['landing' => 'Landing Page', 'service' => 'Service', 'solution' => 'Solution', 'project' => 'Project', 'insight' => 'Insight', 'page' => 'Basic Page'];
$paragraphs = [
  'hero_video' => 'Hero Video', 'hero_image' => 'Hero Image', 'text_section' => 'Rich Text',
  'image_text' => 'Image and Text', 'service_grid' => 'Service Card Grid', 'project_showcase' => 'Project Showcase',
  'technology_grid' => 'Technology Logo Grid', 'faq' => 'FAQ Accordion', 'statistics' => 'Statistics',
  'cta' => 'Call to Action', 'process' => 'Process Timeline', 'related_services' => 'Related Services',
  'two_column' => 'Two Column Content', 'video_section' => 'Video Section',
];

$video = MediaType::load('video');
if (!$video) {
  $video = MediaType::create(['id' => 'video', 'label' => 'Video', 'source' => 'video_file']);
  $video->save();
}
$plugin = $video->getSource();
$source = $plugin->getSourceFieldDefinition($video);
if (!$source) {
  $source = $plugin->createSourceField($video);
  $storage = $source->getFieldStorageDefinition();
  if ($storage->isNew()) {
    $storage->save();
  }
  $source->set('label', 'Video file')->setSetting('file_extensions', 'mp4 webm')->save();
  $video->set('source_configuration', ['source_field' => $source->getName()] + $plugin->getConfiguration())->save();
  $repository = \Drupal::service('entity_display.repository');
  $repository->getFormDisplay('media', 'video')->setComponent($source->getName(), ['type' => 'file_generic'])->save();
  $repository->getViewDisplay('media', 'video')->setComponent($source->getName(), ['type' => 'file_video', 'label' => 'hidden'])->save();
}
$extensions = preg_split('/\s+/', trim($source->getSetting('file_extensions')));
if (!in_array('webm', $extensions, TRUE)) {
  $source->setSetting('file_extensions', implode(' ', array_filter([...$extensions, 'webm'])))->save();
}

$media_storage = ['settings' => ['target_type' => 'media']];
$node_storage = ['cardinality' => -1, 'settings' => ['target_type' => 'node']];
$video_settings = ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['video' => 'video']]];
$image_settings = ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image']]];
foreach ($paragraphs as $id => $label) {
  if (!ParagraphsType::load($id)) {
    ParagraphsType::create(['id' => $id, 'label' => $label])->save();
  }
  hrflow_field('paragraph', $id, 'field_heading', 'string', 'Heading', 'string_textfield', 'string');
  hrflow_field('paragraph', $id, 'field_section_text', 'text_long', 'Text', 'text_textarea', 'text_default');
  if (in_array($id, ['hero_image', 'image_text', 'hero_video'], TRUE)) {
    hrflow_field('paragraph', $id, 'field_hrflow_image', 'entity_reference', 'Image', 'media_library_widget', 'entity_reference_entity_view', $media_storage, $image_settings);
  }
  if (in_array($id, ['hero_video', 'video_section'], TRUE)) {
    hrflow_field('paragraph', $id, 'field_hero_video', 'entity_reference', 'Video', 'media_library_widget', 'entity_reference_entity_view', $media_storage, $video_settings);
  }
  $related = ['service_grid' => 'service', 'related_services' => 'service', 'project_showcase' => 'project'];
  if (isset($related[$id])) {
    $target = $related[$id];
    hrflow_field('paragraph', $id, 'field_items', 'entity_reference', 'Items', 'entity_reference_autocomplete', 'entity_reference_entity_view', $node_storage, ['handler_settings' => ['target_bundles' => [$target => $target]]]);
    $display = \Drupal::service('entity_display.repository')->getViewDisplay('paragraph', $id);
    $display->setComponent('field_items', ['type' => 'entity_reference_entity_view', 'label' => 'hidden', 'settings' => ['view_mode' => 'teaser']])->save();
  }
  if (in_array($id, ['hero_video', 'hero_image', 'image_text', 'cta'], TRUE)) {
    hrflow_field('paragraph', $id, 'field_primary_cta', 'link', 'Action', 'link_default', 'link');
  }
  if (in_array($id, ['service_grid', 'image_text'], TRUE)) {
    hrflow_field('paragraph', $id, 'field_anchor', 'string', 'Section anchor', 'string_textfield', NULL);
  }
  if ($id === 'text_section') {
    hrflow_field('paragraph', $id, 'field_show_insights', 'boolean', 'Show the latest insights listing', 'boolean_checkbox', NULL);
  }
  if ($id === 'technology_grid') {
    hrflow_field('paragraph', $id, 'field_platform_logos', 'entity_reference', 'Logos in platform order', 'media_library_widget', NULL, ['cardinality' => -1] + $media_storage, $image_settings);
  }
  if ($id === 'statistics') {
    hrflow_field('paragraph', $id, 'field_statistics', 'string', 'Figures in Label | Value format', 'string_textfield', NULL, ['cardinality' => -1]);
  }
  if ($id === 'hero_video') {
    hrflow_field('paragraph', $id, 'field_hero_webm', 'entity_reference', 'WebM video', 'media_library_widget', NULL, $media_storage, $video_settings);
    hrflow_field('paragraph', $id, 'field_secondary_cta', 'link', 'Secondary action', 'link_default', NULL);
  }
  if ($id === 'two_column') {
    hrflow_field('paragraph', $id, 'field_secondary_text', 'text_long', 'Second column', 'text_textarea', 'text_default');
  }
}

if (NodeType::load('company')) {
  $bundles['company'] = 'Company page';
}
foreach ($bundles as $id => $label) {
  $type = NodeType::load($id);
  if (!$type) {
    $type = NodeType::create(['type' => $id, 'name' => $label]);
    $type->save();
  }
  hrflow_field('node', $id, 'body', 'text_with_summary', 'Body', 'text_textarea_with_summary', 'text_default');
  hrflow_field('node', $id, 'field_sections', 'entity_reference_revisions', 'Sections', 'paragraphs', 'entity_reference_revisions_entity_view', ['cardinality' => -1, 'settings' => ['target_type' => 'paragraph']], ['handler' => 'default:paragraph', 'handler_settings' => ['target_bundles' => array_combine(array_keys($paragraphs), array_keys($paragraphs))]]);
  $sections = FieldConfig::loadByName('node', $id, 'field_sections');
  $handler = $sections->getSetting('handler_settings');
  if (($handler['target_bundles'] ?? []) === ['text_section' => 'text_section']) {
    $handler['target_bundles'] = array_combine(array_keys($paragraphs), array_keys($paragraphs));
    $sections->setSetting('handler_settings', $handler)->save();
  }
  hrflow_field('node', $id, 'field_hrflow_image', 'entity_reference', 'Hero image or poster', 'media_library_widget', 'entity_reference_entity_view', $media_storage, $image_settings);
  hrflow_field('node', $id, 'field_summary', 'string_long', 'Page summary', 'string_textarea', NULL);
  hrflow_field('node', $id, 'field_seo_description', 'string', 'Search description', 'string_textfield', NULL);
  hrflow_field('node', $id, 'field_primary_cta', 'link', 'Primary action', 'link_default', NULL);
  hrflow_field('node', $id, 'field_technologies', 'string', 'Technologies', 'string_textfield', 'string', ['cardinality' => -1]);
  hrflow_field('node', $id, 'field_related_services', 'entity_reference', 'Related services', 'entity_reference_autocomplete', NULL, $node_storage, ['handler_settings' => ['target_bundles' => ['service' => 'service']]]);
  if (in_array($id, ['service', 'solution', 'project'], TRUE)) {
    $display = \Drupal::service('entity_display.repository')->getViewDisplay('node', $id);
    if (!$display->isLayoutBuilderEnabled()) {
      $display->enableLayoutBuilder()->setOverridable(TRUE)->save();
    }
  }
}
$editor = Role::load('content_editor');
if ($editor && !\Drupal::state()->get('hrflow.editor_permissions_seeded')) {
  foreach (array_keys($bundles) as $bundle) {
    foreach (["create $bundle content", "edit any $bundle content"] as $permission) {
      $editor->grantPermission($permission);
    }
  }
  $editor->grantPermission('create video media')->grantPermission('update any video media')->save();
  \Drupal::state()->set('hrflow.editor_permissions_seeded', TRUE);
}

foreach (['field_hero_video' => 'MP4 video', 'field_hero_webm' => 'WebM video'] as $field => $label) {
  hrflow_field('node', 'landing', $field, 'entity_reference', $label, 'media_library_widget', NULL, $media_storage, $video_settings);
}
hrflow_field('node', 'landing', 'field_hero_headline', 'string', 'Hero headline', 'string_textfield', NULL);
hrflow_field('node', 'landing', 'field_secondary_cta', 'link', 'Secondary action', 'link_default', NULL);

foreach (['main' => 'Main navigation', 'footer' => 'Footer navigation'] as $id => $label) {
  if (!Menu::load($id)) {
    Menu::create(['id' => $id, 'label' => $label])->save();
  }
}

/**
 * Creates or finds a seed link using its deterministic UUID.
 */
function hrflow_menu_link(string $menu, string $title, string $uri, int $weight, string $parent = ''): string {
  $storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
  // Identify seed links independently of editable titles and URLs.
  $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(substr(hash('sha256', "hrflow:$menu:$uri"), 0, 32), 4));
  $links = $storage->loadByProperties(['uuid' => $uuid]);
  if (!$links) {
    $link = MenuLinkContent::create([
      'uuid' => $uuid, 'menu_name' => $menu, 'title' => $title, 'link' => ['uri' => $uri],
      'weight' => $weight, 'parent' => $parent, 'expanded' => TRUE,
    ]);
    $link->save();
    return $link->getPluginId();
  }
  return reset($links)->getPluginId();
}

/**
 * Creates a seed page or updates a recognizable starter revision.
 */
function hrflow_seed_node(array $page, string $type, array $values): Node {
  $aliases = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['alias' => $page['path']]);
  $node = $aliases ? Node::load((int) basename(reset($aliases)->getPath())) : NULL;
  if ($node) {
    // Replace only the starter's identifiable generic node revisions.
    $legacy = $node->hasField('field_sections') ? $node->get('field_sections')->entity : NULL;
    $text = $legacy?->get('field_section_text')->value ?? '';
    if ($node->hasField('body') && $node->get('body')->isEmpty() &&
        (str_starts_with($text, 'Our approach to ') || str_ends_with($text, 'Editorial review required before publication.'))) {
      $node->set('title', $page['title'])->set('field_sections', []);
      foreach (array_intersect_key($values, $node->getFieldDefinitions()) as $field => $value) {
        $node->set($field, $value);
      }
      $node->setNewRevision(TRUE);
      $node->save();
    }
    return $node;
  }
  $node = Node::create(['type' => $type, 'title' => $page['title'], 'status' => 1, 'uid' => 1] + $values);
  $node->save();
  PathAlias::create(['path' => '/node/' . $node->id(), 'alias' => $page['path'], 'langcode' => $node->language()->getId()])->save();
  return $node;
}

$pages = json_decode(file_get_contents(DRUPAL_ROOT . '/../seed/pages.json'), TRUE, 512, JSON_THROW_ON_ERROR);
if (count($pages) !== 46 || count(array_unique(array_column($pages, 'path'))) !== 46) {
  throw new \RuntimeException('The requested page inventory must contain 46 distinct paths.');
}
$nodes = [];
$groups = [];
$extras = [
  '/drupal-migration-guide' => '<h2>Before cutover</h2><ol><li>Inventory bundles, users, translations, file locations and inbound URLs.</li><li>Map source IDs to destination entities and record any intentionally retired records.</li><li>Run a rehearsal against a production-sized copy and reconcile counts and representative records.</li><li>Verify redirects, editorial permissions, search and keyboard access in staging.</li></ol><h2>Cutover and recovery</h2><p>Assign owners for the write freeze, delta import, traffic switch and post-launch acceptance. Agree on the measurable conditions that trigger restoration and who makes the decision.</p>',
  '/our-approach' => '<h2>What you receive at each stage</h2><ul><li>A discovery brief with users, constraints and success measures.</li><li>Architecture decisions and a first-release scope.</li><li>Reviewed increments and release evidence.</li><li>An operating guide, escalation map and handover rehearsal.</li></ul>',
  '/technology-stack' => '<h2>Where the tools fit</h2><ul><li>Publishing and workflows: Drupal, Twig and PHP.</li><li>APIs and data services: Python and PHP.</li><li>Container delivery: Docker, Kubernetes and Amazon EKS.</li><li>Collaboration and forms: SharePoint Online, SPFx and Adobe.</li></ul>',
  '/privacy' => '<h2>Items to confirm before publication</h2><p>Verify which providers receive submissions, who can access them, and when they are deleted. Document how people can request access or correction and how the company will respond.</p>',
  '/terms' => '<h2>Consulting engagements</h2><p>Project descriptions provide context for discussing an engagement. The parties should agree on scope, ownership and acceptance in writing before work begins.</p>',
  '/accessibility' => '<h2>Feedback</h2><p>Describe the outcome you were trying to achieve and, if you would like a response, include a way to contact you. We use these details to investigate the reported barrier.</p><p><a href="/contact">Report an accessibility issue</a></p>',
];
foreach ($pages as $page) {
  ['heading' => $heading, 'summary' => $summary, 'detail' => $detail] = $page;
  $group = $page['group'];
  $type = match (TRUE) {
    $group === 'Home' => 'landing',
    $page['path'] === '/drupal-migration-guide' => 'insight',
    $group === 'Company' => 'page',
    default => 'service',
  };
  $values = [
    'field_summary' => $summary,
    'field_seo_description' => $summary,
    'body' => ['value' => '<h2>' . htmlspecialchars($heading) . '</h2><p>' . htmlspecialchars($detail) . '</p>', 'format' => 'basic_html'],
  ];
  $values['body']['value'] .= $extras[$page['path']] ?? '';
  if ($type === 'service') {
    $values['field_primary_cta'] = ['uri' => 'internal:/contact', 'title' => 'Discuss Your Project'];
  }
  if ($type === 'landing') {
    $values['field_hero_headline'] = 'INNOVATION WITHOUT LIMITS.';
    $values['field_summary'] = 'Transforming enterprises through artificial intelligence, cloud engineering, secure software development, and digital modernization.';
    $values['field_primary_cta'] = ['uri' => 'internal:/#capabilities', 'title' => 'Explore Our Services'];
    $values['field_secondary_cta'] = ['uri' => 'internal:/contact', 'title' => 'Discuss Your Project'];
  }
  $node = hrflow_seed_node($page, $type, $values);
  $nodes[$page['path']] = $node;
  if ($type === 'service') {
    $groups[$group][] = $node;
  }
}
if (!\Drupal::state()->get('hrflow.front_page_seeded')) {
  \Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node/' . $nodes['/home']->id())->save();
  \Drupal::state()->set('hrflow.front_page_seeded', TRUE);
}

if (!\Drupal::state()->get('hrflow.service_links_seeded')) {
  foreach ($groups as $group) {
    foreach ($group as $service) {
      if ($service->get('field_related_services')->isEmpty()) {
        $service->set('field_related_services', array_values(array_map(
          static fn(Node $related): array => ['target_id' => $related->id()],
          array_filter($group, static fn(Node $related): bool => $related->id() !== $service->id())
        )))->save();
      }
    }
  }
  \Drupal::state()->set('hrflow.service_links_seeded', TRUE);
}

$services = hrflow_menu_link('main', 'Services', 'internal:/#capabilities', 0);
foreach (array_values($groups) as $weight => $group) {
  $overview = array_shift($group);
  $parent = hrflow_menu_link('main', $overview->label(), 'entity:node/' . $overview->id(), $weight, $services);
  foreach ($group as $child_weight => $child) {
    hrflow_menu_link('main', $child->label(), 'entity:node/' . $child->id(), $child_weight, $parent);
  }
}
$solutions = hrflow_menu_link('main', 'Solutions', 'internal:/#solutions', 1);
foreach ([
  ['/solutions/content-platform-renewal', 'Content Platform Renewal', 'A staged modernization for teams coordinating editorial workflows, migration and governance.', 'Inventory content, practice delta migration and verify redirects, editor permissions and accessible templates.'],
  ['/solutions/knowledge-workflows', 'Knowledge Workflows', 'Search and question answering grounded in approved organizational material.', 'Index reviewed sources, preserve access boundaries and assess whether cited passages support the answers.'],
  ['/solutions/reliable-delivery', 'Reliable Application Delivery', 'Repeatable releases and a defined recovery process for enterprise applications.', 'Create a release pipeline, define service signals and rehearse rollback with the team on call.'],
] as $weight => [$path, $title, $summary, $detail]) {
  $solution = hrflow_seed_node(['title' => $title, 'path' => $path], 'solution', ['field_summary' => $summary, 'body' => ['value' => '<h2>Delivery priorities</h2><p>' . htmlspecialchars($detail) . '</p>', 'format' => 'basic_html']]);
  hrflow_menu_link('main', $title, 'entity:node/' . $solution->id(), $weight, $solutions);
}
$weight = 2;

foreach (['/portfolio' => 'Our Work', '/insights' => 'Insights', '/about' => 'About Us', '/contact' => 'Contact'] as $path => $label) {

  hrflow_menu_link('main', $label, 'entity:node/' . $nodes[$path]->id(), $weight++);
}
hrflow_menu_link('main', 'Search', 'internal:/search/node', 6);
$weight = 0;
foreach (['/about', '/technology-stack', '/our-approach', '/portfolio', '/insights', '/drupal-migration-guide', '/contact', '/privacy', '/terms', '/accessibility'] as $path) {
  hrflow_menu_link('footer', $nodes[$path]->label(), 'entity:node/' . $nodes[$path]->id(), $weight++);
}

if (!\Drupal::state()->get('hrflow.blocks_seeded')) {
  // Retire stock blocks copied from the standard install's default theme.
  $stock = ['system_branding_block', 'system_menu_block:main', 'system_menu_block:footer',
    'system_menu_block:account', 'search_form_block', 'system_powered_by_block',
    'system_messages_block', 'system_main_block', 'page_title_block',
    'system_breadcrumb_block', 'local_tasks_block', 'help_block'];
  foreach (\Drupal::entityTypeManager()->getStorage('block')->loadByProperties(['theme' => 'hrflow_uswds']) as $block) {
    if (str_starts_with($block->id(), 'hrflow_uswds_') && in_array($block->getPluginId(), $stock, TRUE)) {
      $block->disable()->save();
    }
  }
}

foreach ([
  'hrflow_primary' => ['system_menu_block:main', 'header', ['level' => 1, 'depth' => 3, 'expand_all_items' => TRUE]],
  'hrflow_footer' => ['system_menu_block:footer', 'footer', ['level' => 1, 'depth' => 1]],
  'hrflow_messages' => ['system_messages_block', 'content', []],
  'hrflow_content' => ['system_main_block', 'content', []],
  'hrflow_title' => ['page_title_block', 'title', []],
  'hrflow_breadcrumbs' => ['system_breadcrumb_block', 'breadcrumb', []],
  'hrflow_tasks' => ['local_tasks_block', 'tasks', ['primary' => TRUE, 'secondary' => TRUE]],
] as $id => [$plugin, $region, $settings]) {
  if (!Block::load($id)) {
    Block::create([
      'id' => $id, 'theme' => 'hrflow_uswds', 'region' => $region, 'plugin' => $plugin,
      'weight' => $id === 'hrflow_messages' ? -10 : 0,
      'settings' => ['id' => $plugin, 'label' => '', 'label_display' => FALSE] + $settings,
    ])->save();
  }
}

\Drupal::state()->set('hrflow.blocks_seeded', TRUE);

if (!Webform::load('hrflow_consultation')) {
  $form = Webform::create([
    'id' => 'hrflow_consultation', 'title' => 'Project consultation', 'status' => 'open',
    'settings' => ['confirmation_type' => 'inline', 'confirmation_message' => 'Your project inquiry was submitted.'],
    'access' => ['create' => ['roles' => ['anonymous', 'authenticated'], 'users' => [], 'permissions' => []]],
  ]);
  $form->setElements([
    'name' => ['#type' => 'textfield', '#title' => 'Name', '#required' => TRUE, '#autocomplete' => 'name'],
    'email' => ['#type' => 'email', '#title' => 'Work email', '#required' => TRUE, '#autocomplete' => 'email'],
    'organization' => ['#type' => 'textfield', '#title' => 'Organization', '#autocomplete' => 'organization'],
    'project' => ['#type' => 'textarea', '#title' => 'Project overview', '#required' => TRUE, '#maxlength' => 4000],
  ]);
  $form->save();
}

foreach ([
  ['/portfolio/publishing-platform', 'Publishing Platform Renewal', 'Illustrative project: retiring a legacy CMS while preserving an editorial team’s publishing calendar.', 'Map archival rules and redirects, rehearse media imports and roll out publishing workflows in stages.'],
  ['/portfolio/cloud-delivery', 'Cloud Delivery Foundation', 'Illustrative project: creating a repeatable release process for several application teams.', 'Define shared pipeline templates and environment responsibilities, then rehearse recovery from a bad release.'],
  ['/insights/pipeline-promotion', 'Promote the Same Build Across Environments', 'Rebuilding for every environment introduces differences that complicate release verification.', 'Package once and apply environment settings at startup. Record the artifact digest during approval and preserve the last known good artifact for rollback.'],
  ['/insights/retrieval-evaluation', 'Evaluate Retrieval Before Tuning Generation', 'A grounded answer depends on retrieving useful, authorized evidence.', 'Create a small test set of answerable, ambiguous and out-of-scope questions. Score passage relevance and permission handling before comparing model prompts.'],
] as [$path, $title, $summary, $detail]) {
  hrflow_seed_node(['title' => $title, 'path' => $path], str_starts_with($path, '/portfolio') ? 'project' : 'insight', [
    'field_summary' => $summary,
    'body' => ['value' => '<h2>Engineering considerations</h2><p>' . htmlspecialchars($detail) . '</p>', 'format' => 'basic_html'],
  ]);
}

$home = $nodes['/home'];
if ($home->get('field_sections')->isEmpty() && !\Drupal::state()->get('hrflow.home_sections_seeded')) {
  $file = \Drupal::service('file.repository')->writeData(
    file_get_contents(DRUPAL_ROOT . '/themes/custom/hrflow_uswds/images/network-panel.jpg'),
    'public://hrflow-network-panel.jpg',
    FileExists::Replace,
  );
  $file->setPermanent();
  $file->save();
  $images = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['bundle' => 'image', 'field_media_image' => $file->id()]);
  $network_image = $images ? reset($images) : Media::create([
    'bundle' => 'image', 'uid' => 1, 'name' => 'Network patch panel', 'status' => 1,
    'field_media_image' => ['target_id' => $file->id(), 'alt' => 'Network cables connected in rows on a patch panel'],
  ]);
  if ($network_image->isNew()) {
    $network_image->save();
  }
  $sections = [
    ['service_grid', 'Our capabilities', 'From publishing platforms to production infrastructure, find engineering support for the systems your teams rely on.', array_map(static fn(array $group): Node => $group[0], array_values($groups))],
    ['image_text', 'Drupal modernization services', 'Migrate legacy content, streamline publishing and give editors an accessible platform they can maintain. Start with an inventory, a dependency review and a migration rehearsal.', []],
    ['image_text', 'AI engineering and intelligent automation', 'Use governance and evaluation to turn promising AI experiments into repeatable workflows with a defined review path.', []],
    ['image_text', 'Cloud and DevOps solutions', 'Build repeatable environments, promote reviewed artifacts and practice recovery before the next release depends on it.', []],
    ['project_showcase', 'Featured portfolio projects', 'Explore illustrative briefs for teams renewing a content platform or improving release reliability.', []],
    ['technology_grid', 'Technologies and platforms', 'Drupal · PHP · Python · AWS · Kubernetes · Docker · Microsoft 365', []],
    ['process', 'Our engineering approach', "Discover the constraints and agree on outcomes.\nDesign the architecture and test the largest risks.\nDeliver in reviewed increments.\nTransfer ownership with documentation and rehearsal.", []],
    ['text_section', 'Why work with us', 'We connect delivery and operations from the first planning session. Accessibility, handover and recovery criteria are part of the work each team reviews before release.', []],
    ['text_section', 'Latest insights and technical articles', 'Read field guides for migration, release engineering and evidence-based AI evaluation.', []],
    ['cta', 'Discuss your project', 'Bring us the workflow, deadline or platform decision you need to work through.', []],
  ];
  foreach ($sections as $index => [$type, $heading, $text, $items]) {
    $paragraph = Paragraph::create([
      'type' => $type, 'field_heading' => $heading,
      'field_section_text' => ['value' => $text, 'format' => 'plain_text'],
    ]);
    if ($index === 0 || $index === 1) {
      $paragraph->set('field_anchor', $index === 0 ? 'capabilities' : 'solutions');
    }
    if ($index === 3) {
      $paragraph->set('field_hrflow_image', $network_image->id());
    }
    if ($index === 8) {
      $paragraph->set('field_show_insights', TRUE);
    }
    if ($items) {
      $paragraph->set('field_items', array_map(static fn(Node $node): array => ['target_id' => $node->id()], $items));
    }
    if ($type === 'image_text') {
      $path = [1 => '/services/drupal', 2 => '/services/ai-engineering', 3 => '/services/cloud-devops'][$index];
      $paragraph->set('field_primary_cta', ['uri' => 'entity:node/' . $nodes[$path]->id(), 'title' => 'Explore ' . $nodes[$path]->label()]);
    }
    if ($type === 'cta') {
      $paragraph->set('field_primary_cta', ['uri' => 'entity:node/' . $nodes['/contact']->id(), 'title' => 'Discuss Your Project']);
    }
    $home->get('field_sections')->appendItem(['entity' => $paragraph]);
  }
  $home->save();
  \Drupal::state()->set('hrflow.home_sections_seeded', TRUE);
}

foreach (['project' => 'Portfolio projects', 'insight' => 'Technical insights'] as $type => $label) {
  $id = 'hrflow_' . $type;
  if (View::load($id)) {
    continue;
  }
  View::create([
    'id' => $id, 'label' => $label, 'status' => TRUE, 'base_table' => 'node_field_data', 'base_field' => 'nid',
    'display' => [
      'default' => [
        'id' => 'default', 'display_title' => 'Default', 'display_plugin' => 'default', 'position' => 0,
        'display_options' => [
          'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
          'cache' => ['type' => 'tag'],
          'query' => ['type' => 'views_query'],
          'style' => ['type' => 'html_list', 'options' => ['class' => 'hr-grid', 'type' => 'ul']],
          'row' => ['type' => 'entity:node', 'options' => ['view_mode' => 'teaser']],
          'pager' => ['type' => 'none'],
          'filters' => [
            'status' => ['id' => 'status', 'table' => 'node_field_data', 'field' => 'status', 'plugin_id' => 'boolean', 'value' => '1'],
            'type' => ['id' => 'type', 'table' => 'node_field_data', 'field' => 'type', 'plugin_id' => 'bundle', 'value' => [$type => $type]],
          ],
          'sorts' => ['created' => ['id' => 'created', 'table' => 'node_field_data', 'field' => 'created', 'plugin_id' => 'date', 'order' => 'DESC']],
        ],
      ],
      'block_1' => ['id' => 'block_1', 'display_title' => 'Listing', 'display_plugin' => 'block', 'position' => 1, 'display_options' => []],
    ],
  ])->save();
}
