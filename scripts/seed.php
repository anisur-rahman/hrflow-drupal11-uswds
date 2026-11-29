<?php

/**
 * @file
 * Provisions the HRFlow content model, configuration and seed content.
 *
 * Run with: ddev drush php:script scripts/seed.php
 *
 * The script is idempotent. Configuration is created when missing and
 * corrected where an earlier version of this script set it differently.
 * Seed content is created when missing and updated only while it is still
 * exactly as this script last saved it; anything an editor has changed is
 * left alone. Nothing is deleted except menu links and empty fields that an
 * earlier version of this script created and this version replaces.
 */

use Drupal\block\Entity\Block;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\File\FileExists;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\image\Entity\ImageStyle;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\path_alias\Entity\PathAlias;
use Drupal\pathauto\Entity\PathautoPattern;
use Drupal\redirect\Entity\Redirect;
use Drupal\system\Entity\Menu;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\user\Entity\Role;
use Drupal\views\Entity\View;
use Drupal\webform\Entity\Webform;

const HRFLOW_SEED_ROOT = DRUPAL_ROOT . '/../seed';
const HRFLOW_THEME = DRUPAL_ROOT . '/themes/custom/hrflow_uswds';

/* ------------------------------------------------------------------------
 * Helpers
 * --------------------------------------------------------------------- */

/**
 * Prints a progress line.
 */
function hrflow_log(string $message): void {
  echo $message . PHP_EOL;
}

/**
 * Creates a field (storage and instance) and places its widget and formatter.
 *
 * @param array $options
 *   Supported keys: storage (storage overrides), settings (field settings),
 *   widget (form widget id), widget_settings, formatter (view formatter id or
 *   NULL to hide), formatter_settings, weight, required, description.
 */
function hrflow_field(string $entity, string $bundle, string $name, string $type, string $label, array $options = []): FieldConfig {
  if (!FieldStorageConfig::loadByName($entity, $name)) {
    FieldStorageConfig::create(['entity_type' => $entity, 'field_name' => $name, 'type' => $type] + ($options['storage'] ?? []))->save();
  }
  $field = FieldConfig::loadByName($entity, $bundle, $name);
  if (!$field) {
    $field = FieldConfig::create([
      'entity_type' => $entity,
      'bundle' => $bundle,
      'field_name' => $name,
      'label' => $label,
      'required' => $options['required'] ?? FALSE,
      'description' => $options['description'] ?? '',
      'settings' => $options['settings'] ?? [],
    ]);
    $field->save();
    $form = \Drupal::service('entity_display.repository')->getFormDisplay($entity, $bundle);
    if (!empty($options['widget'])) {
      $form->setComponent($name, ['type' => $options['widget'], 'weight' => $options['weight'] ?? 10, 'settings' => $options['widget_settings'] ?? []])->save();
    }
  }
  else {
    // Keep labels and help text in step with this script.
    $field->setLabel($label)->setDescription($options['description'] ?? $field->getDescription())->save();
  }
  return $field;
}

/**
 * Sets which components appear on a view display, hiding all others.
 */
function hrflow_view_display(string $entity, string $bundle, string $mode, array $components): void {
  $display = EntityViewDisplay::load("$entity.$bundle.$mode") ?? EntityViewDisplay::create([
    'targetEntityType' => $entity, 'bundle' => $bundle, 'mode' => $mode, 'status' => TRUE,
  ]);
  if ($display->getThirdPartySetting('layout_builder', 'enabled')) {
    return;
  }
  foreach (array_keys($display->getComponents()) as $name) {
    if (!isset($components[$name])) {
      $display->removeComponent($name);
    }
  }
  $weight = 0;
  foreach ($components as $name => $formatter) {
    $display->setComponent($name, ['type' => $formatter, 'label' => 'hidden', 'weight' => $weight++] + ($formatter === 'entity_reference_revisions_entity_view' ? ['settings' => ['view_mode' => 'default']] : []));
  }
  $display->setStatus(TRUE)->save();
}

/**
 * Orders the form display, placing listed components first.
 */
function hrflow_form_order(string $entity, string $bundle, array $order): void {
  $form = EntityFormDisplay::load("$entity.$bundle.default");
  if (!$form) {
    return;
  }
  foreach (array_values($order) as $weight => $name) {
    if ($component = $form->getComponent($name)) {
      $form->setComponent($name, ['weight' => $weight] + $component);
    }
  }
  $form->save();
}

/**
 * Returns a deterministic UUID for a seed key.
 */
function hrflow_uuid(string $key): string {
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(substr(hash('sha256', $key), 0, 32), 4));
}

/**
 * Returns or creates a taxonomy term by name.
 */
function hrflow_term(string $vid, string $name, array $values = []): Term {
  $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vid, 'name' => $name]);
  $term = $terms ? reset($terms) : Term::create(['vid' => $vid, 'name' => $name]);
  $changed = $term->isNew();
  foreach ($values as $field => $value) {
    if ($term->hasField($field) && $term->get($field)->isEmpty()) {
      $term->set($field, $value);
      $changed = TRUE;
    }
  }
  if ($changed) {
    $term->save();
  }
  return $term;
}

/**
 * Returns term IDs for names, creating missing technology terms.
 */
function hrflow_term_ids(string $vid, array $names): array {
  return array_map(static fn(string $name): array => ['target_id' => hrflow_term($vid, $name)->id()], $names);
}

/**
 * Imports a file as a media entity once, keyed by its seed source path.
 */
function hrflow_media(string $source, string $bundle, string $name, string $alt = ''): Media {
  $map = \Drupal::state()->get('hrflow.media', []);
  if (isset($map[$source]) && ($media = Media::load($map[$source]))) {
    return $media;
  }
  $directory = $bundle === 'image' ? 'public://hrflow/images' : 'public://hrflow/video';
  \Drupal::service('file_system')->prepareDirectory($directory, 1);
  $file = \Drupal::service('file.repository')->writeData(file_get_contents($source), "$directory/" . basename($source), FileExists::Replace);
  $file->setPermanent();
  $file->save();
  $field = MediaType::load($bundle)->getSource()->getConfiguration()['source_field'];
  $media = Media::create([
    'bundle' => $bundle, 'uid' => 1, 'name' => $name, 'status' => 1,
    $field => ['target_id' => $file->id()] + ($bundle === 'image' ? ['alt' => $alt] : []),
  ]);
  $media->save();
  $map[$source] = $media->id();
  \Drupal::state()->set('hrflow.media', $map);
  return $media;
}

/**
 * Returns the node with a path alias, if any.
 */
function hrflow_node_by_path(string $path): ?Node {
  $aliases = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['alias' => $path]);
  foreach ($aliases as $alias) {
    if (preg_match('#^/node/(\d+)$#', $alias->getPath(), $match) && ($node = Node::load($match[1]))) {
      return $node;
    }
  }
  return NULL;
}

/**
 * Resolves a seed link URI. "node:/alias" becomes an entity reference URI.
 */
function hrflow_uri(string $uri): string {
  if (str_starts_with($uri, 'node:')) {
    $node = hrflow_node_by_path(substr($uri, 5));
    return $node ? 'entity:node/' . $node->id() : 'internal:' . substr($uri, 5);
  }
  return $uri;
}

/**
 * Converts a [label, uri] pair to a link field value.
 */
function hrflow_link(?array $link): array {
  return $link ? ['uri' => hrflow_uri($link[1]), 'title' => $link[0]] : [];
}

/**
 * Builds the Paragraph entities for a list of seed section definitions.
 */
function hrflow_sections(array $sections, array $images): array {
  $paragraphs = [];
  foreach ($sections as $spec) {
    $type = $spec['type'];
    $values = [
      'field_heading' => $spec['heading'] ?? '',
      'field_kicker' => $spec['kicker'] ?? '',
      'field_section_style' => $spec['style'] ?? 'default',
      'field_anchor' => $spec['anchor'] ?? '',
    ];
    $html = $spec['html'] ?? (isset($spec['text']) ? '<p>' . htmlspecialchars($spec['text']) . '</p>' : '');
    $bundle = match ($type) {
      'features', 'text' => 'text_section',
      'insights' => 'text_section',
      'technology' => 'technology_grid',
      default => $type,
    };
    if ($type === 'features') {
      $html .= '<ul>' . implode('', array_map(static fn(array $item): string => '<li><strong>' . htmlspecialchars($item[0]) . '</strong> ' . htmlspecialchars($item[1]) . '</li>', $spec['items'])) . '</ul>';
    }
    if ($type === 'two_column') {
      $html = $spec['left'];
      $values['field_secondary_text'] = ['value' => $spec['right'], 'format' => 'basic_html'];
    }
    if ($html !== '') {
      $values['field_section_text'] = ['value' => $html, 'format' => 'basic_html'];
    }
    if ($type === 'insights') {
      $values['field_show_insights'] = TRUE;
    }
    foreach (['primary' => 'field_primary_cta', 'secondary' => 'field_secondary_cta'] as $key => $field) {
      if (!empty($spec[$key])) {
        $values[$field] = hrflow_link($spec[$key]);
      }
    }
    if (!empty($spec['image'])) {
      $values['field_hrflow_image'] = $images[$spec['image']]->id();
      $values['field_image_position'] = $spec['position'] ?? 'right';
    }
    if (!empty($spec['items']) && in_array($type, ['service_grid', 'project_showcase', 'related_services'], TRUE)) {
      $values['field_items'] = array_values(array_filter(array_map(static fn(string $path): ?array => ($node = hrflow_node_by_path($path)) ? ['target_id' => $node->id()] : NULL, $spec['items'])));
    }
    if ($type === 'technology' && !empty($spec['terms'])) {
      $values['field_technology_tags'] = hrflow_term_ids('technology', $spec['terms']);
    }
    $children = [
      'process' => ['field_steps', 'process_step', static fn(array $i): array => ['field_heading' => $i[0], 'field_step_text' => $i[1]], 'steps'],
      'faq' => ['field_faq_items', 'faq_item', static fn(array $i): array => ['field_heading' => $i[0], 'field_answer' => ['value' => '<p>' . htmlspecialchars($i[1]) . '</p>', 'format' => 'basic_html']], 'items'],
      'statistics' => ['field_statistic_items', 'statistic', static fn(array $i): array => ['field_statistic_value' => $i[0], 'field_heading' => $i[1]], 'items'],
    ];
    if (isset($children[$type])) {
      [$field, $child_bundle, $map, $key] = $children[$type];
      $values[$field] = array_map(static fn(array $item): Paragraph => Paragraph::create(['type' => $child_bundle] + $map($item)), $spec[$key]);
    }
    $paragraph = Paragraph::create(['type' => $bundle]);
    foreach ($values as $field => $value) {
      if ($paragraph->hasField($field)) {
        $paragraph->set($field, $value);
      }
    }
    $paragraphs[] = $paragraph;
  }
  return $paragraphs;
}

/**
 * Decides whether a seed node may be (re)written by this script.
 *
 * A node is seedable when this script last saved it and nobody has changed
 * it since, or when it predates the change log and has a single revision
 * (created by an earlier seed and never edited).
 */
function hrflow_seedable(Node $node, string $path, string $hash): ?bool {
  $log = \Drupal::state()->get('hrflow.seed_log', []);
  if (isset($log[$path])) {
    if ($log[$path]['changed'] !== (int) $node->getChangedTime()) {
      return FALSE;
    }
    // NULL: unchanged by editors and already current.
    return $log[$path]['hash'] === $hash ? NULL : TRUE;
  }
  return count(\Drupal::entityTypeManager()->getStorage('node')->revisionIds($node)) === 1;
}

/**
 * Records that the script saved a node with the given seed hash.
 */
function hrflow_seed_logged(Node $node, string $path, string $hash): void {
  $log = \Drupal::state()->get('hrflow.seed_log', []);
  $log[$path] = ['changed' => (int) $node->getChangedTime(), 'hash' => $hash];
  \Drupal::state()->set('hrflow.seed_log', $log);
}

/**
 * Upserts a menu link with a deterministic UUID.
 */
function hrflow_menu_link(string $menu, string $key, string $title, string $uri, int $weight, string $parent = ''): string {
  $uuid = hrflow_uuid("hrflow2:$menu:$key");
  $storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
  $links = $storage->loadByProperties(['uuid' => $uuid]);
  $link = $links ? reset($links) : MenuLinkContent::create(['uuid' => $uuid, 'menu_name' => $menu]);
  if ($link->isNew()) {
    $link->set('title', $title)->set('link', ['uri' => $uri])->set('weight', $weight)->set('parent', $parent)->set('expanded', TRUE)->save();
  }
  elseif ($link->getParentId() !== $parent) {
    $link->set('parent', $parent)->save();
  }
  return $link->getPluginId();
}

/* ------------------------------------------------------------------------
 * 1. Base configuration: image styles, vocabularies, media.
 * --------------------------------------------------------------------- */

hrflow_log('Configuring image styles, vocabularies and media types');
foreach ([
  'hrflow_hero' => ['Hero (1920 wide)', 'image_scale', ['width' => 1920, 'height' => NULL, 'upscale' => FALSE]],
  'hrflow_wide' => ['Wide (1600 wide)', 'image_scale', ['width' => 1600, 'height' => NULL, 'upscale' => FALSE]],
  'hrflow_card' => ['Card (800×500)', 'image_scale_and_crop', ['width' => 800, 'height' => 500, 'anchor' => 'center-top']],
] as $id => [$label, $effect, $data]) {
  if (!ImageStyle::load($id)) {
    $style = ImageStyle::create(['name' => $id, 'label' => $label]);
    $style->addImageEffect(['id' => $effect, 'weight' => 0, 'data' => $data]);
    $style->save();
  }
}

foreach ([
  'technology' => ['Technologies', 'Platforms, languages and services referenced by services, projects and the technology directory.'],
  'service_area' => ['Service areas', 'Practice areas used to group services in the directory and mega menu.'],
] as $vid => [$label, $description]) {
  if (!Vocabulary::load($vid)) {
    Vocabulary::create(['vid' => $vid, 'name' => $label, 'description' => $description])->save();
  }
}
hrflow_field('taxonomy_term', 'technology', 'field_technology_category', 'list_string', 'Category', [
  'storage' => ['settings' => ['allowed_values' => [
    'platform' => 'Content platforms', 'language' => 'Languages and frameworks', 'cloud' => 'Cloud and infrastructure',
    'ai' => 'AI and data', 'microsoft' => 'Microsoft 365 and Adobe', 'mobile' => 'Mobile', 'quality' => 'Quality and delivery',
  ]]],
  'widget' => 'options_select',
]);

$video = MediaType::load('video');
if (!$video) {
  $video = MediaType::create(['id' => 'video', 'label' => 'Video', 'source' => 'video_file']);
  $video->save();
  $source = $video->getSource()->createSourceField($video);
  $source->getFieldStorageDefinition()->save();
  $source->save();
  $video->set('source_configuration', ['source_field' => $source->getName()])->save();
}
$source = $video->getSource()->getSourceFieldDefinition($video);
$extensions = preg_split('/\s+/', trim((string) $source->getSetting('file_extensions')));
if (array_diff(['mp4', 'webm'], $extensions)) {
  $source->setSetting('file_extensions', implode(' ', array_unique([...array_filter($extensions), 'mp4', 'webm'])))->save();
}

/* ------------------------------------------------------------------------
 * 2. Paragraph types.
 * --------------------------------------------------------------------- */

hrflow_log('Configuring Paragraph types');
$sections = [
  'hero_video' => ['Hero Video', 'Full-bleed background video with headline and actions.'],
  'hero_image' => ['Hero Image', 'Dark page hero with an image.'],
  'text_section' => ['Rich Text', 'Heading and formatted text. Lists render as a two-column feature grid. Can show the latest insights.'],
  'image_text' => ['Image and Text', 'Split layout with an image on the left or right.'],
  'service_grid' => ['Service Card Grid', 'Selected services, or featured services when empty.'],
  'project_showcase' => ['Project Showcase', 'Selected projects, or featured projects when empty.'],
  'technology_grid' => ['Technology Logo Grid', 'Selected technologies, or all technologies when empty.'],
  'faq' => ['FAQ Accordion', 'Questions and answers in a USWDS accordion.'],
  'statistics' => ['Statistics', 'Figures with labels. Use verifiable facts only.'],
  'cta' => ['Call to Action', 'High-contrast band with primary and secondary actions.'],
  'process' => ['Process Timeline', 'Numbered engagement steps.'],
  'related_services' => ['Related Services', 'Selected services, or the page’s related services when empty.'],
  'two_column' => ['Two Column Content', 'Two columns of formatted text.'],
  'video_section' => ['Video Section', 'Video with native controls and an optional transcript.'],
];
$items = [
  'faq_item' => ['FAQ item', 'Question and answer (used inside FAQ Accordion).'],
  'process_step' => ['Process step', 'Step title and description (used inside Process Timeline).'],
  'statistic' => ['Statistic', 'Value and label (used inside Statistics).'],
];
foreach ($sections + $items as $id => [$label, $description]) {
  $type = ParagraphsType::load($id) ?? ParagraphsType::create(['id' => $id]);
  $type->set('label', $label)->set('description', $description)->save();
}

$media_storage = ['settings' => ['target_type' => 'media']];
$image_settings = ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image']]];
$video_settings = ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['video' => 'video']]];
$paragraph_storage = ['cardinality' => -1, 'settings' => ['target_type' => 'paragraph']];
$paragraph_widget = ['title' => 'Item', 'title_plural' => 'Items', 'edit_mode' => 'open', 'add_mode' => 'button', 'form_display_mode' => 'default', 'default_paragraph_type' => '_none'];
$styles = ['default' => 'Default (white)', 'light' => 'Light gray', 'dark' => 'Black', 'ink' => 'Ink'];

foreach (array_keys($sections) as $id) {
  hrflow_field('paragraph', $id, 'field_kicker', 'string', 'Eyebrow', ['widget' => 'string_textfield', 'weight' => 0, 'description' => 'Short label above the heading.']);
  hrflow_field('paragraph', $id, 'field_heading', 'string', 'Heading', ['widget' => 'string_textfield', 'weight' => 1]);
  hrflow_field('paragraph', $id, 'field_section_text', 'text_long', 'Text', ['widget' => 'text_textarea', 'weight' => 2]);
  hrflow_field('paragraph', $id, 'field_section_style', 'list_string', 'Background', [
    'storage' => ['settings' => ['allowed_values' => $styles]], 'widget' => 'options_select', 'weight' => 40,
  ]);
  hrflow_field('paragraph', $id, 'field_anchor', 'string', 'Section anchor', ['widget' => 'string_textfield', 'weight' => 41, 'description' => 'Optional ID for in-page links, such as "capabilities". Lowercase letters, numbers and hyphens.']);
}
foreach (['hero_video', 'hero_image', 'image_text', 'video_section'] as $id) {
  hrflow_field('paragraph', $id, 'field_hrflow_image', 'entity_reference', $id === 'image_text' ? 'Image' : 'Poster or image', ['storage' => $media_storage, 'settings' => $image_settings, 'widget' => 'media_library_widget', 'weight' => 5]);
}
foreach (['hero_video', 'video_section'] as $id) {
  hrflow_field('paragraph', $id, 'field_hero_video', 'entity_reference', 'Video (MP4)', ['storage' => $media_storage, 'settings' => $video_settings, 'widget' => 'media_library_widget', 'weight' => 4]);
}
hrflow_field('paragraph', 'hero_video', 'field_hero_webm', 'entity_reference', 'Video (WebM)', ['storage' => $media_storage, 'settings' => $video_settings, 'widget' => 'media_library_widget', 'weight' => 4]);
foreach (['hero_video', 'hero_image', 'image_text', 'cta', 'service_grid', 'project_showcase', 'related_services', 'text_section'] as $id) {
  hrflow_field('paragraph', $id, 'field_primary_cta', 'link', in_array($id, ['service_grid', 'project_showcase', 'related_services', 'text_section'], TRUE) ? 'Section link' : 'Primary action', ['settings' => ['link_type' => 17, 'title' => 2], 'widget' => 'link_default', 'weight' => 20]);
}
foreach (['hero_video', 'cta'] as $id) {
  hrflow_field('paragraph', $id, 'field_secondary_cta', 'link', 'Secondary action', ['settings' => ['link_type' => 17, 'title' => 2], 'widget' => 'link_default', 'weight' => 21]);
}
hrflow_field('paragraph', 'image_text', 'field_image_position', 'list_string', 'Image position', ['storage' => ['settings' => ['allowed_values' => ['right' => 'Right', 'left' => 'Left']]], 'widget' => 'options_buttons', 'weight' => 6]);
foreach (['service_grid' => 'service', 'project_showcase' => 'project', 'related_services' => 'service'] as $id => $target) {
  hrflow_field('paragraph', $id, 'field_items', 'entity_reference', 'Items', [
    'storage' => ['cardinality' => -1, 'settings' => ['target_type' => 'node']],
    'settings' => ['handler' => 'default:node', 'handler_settings' => ['target_bundles' => [$target => $target], 'sort' => ['field' => 'title', 'direction' => 'ASC']]],
    'widget' => 'entity_reference_autocomplete', 'weight' => 10,
    'description' => 'Leave empty to show the automatic listing.',
  ]);
}
hrflow_field('paragraph', 'text_section', 'field_show_insights', 'boolean', 'Show the latest insights', ['widget' => 'boolean_checkbox', 'weight' => 10]);
hrflow_field('paragraph', 'technology_grid', 'field_technology_tags', 'entity_reference', 'Technologies', [
  'storage' => ['cardinality' => -1, 'settings' => ['target_type' => 'taxonomy_term']],
  'settings' => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['technology' => 'technology'], 'auto_create' => FALSE]],
  'widget' => 'entity_reference_autocomplete_tags', 'weight' => 10, 'description' => 'Leave empty to show every technology.',
]);
hrflow_field('paragraph', 'two_column', 'field_secondary_text', 'text_long', 'Second column', ['widget' => 'text_textarea', 'weight' => 3]);
hrflow_field('paragraph', 'video_section', 'field_secondary_text', 'text_long', 'Transcript or description', ['widget' => 'text_textarea', 'weight' => 6]);
foreach ([
  'faq' => ['field_faq_items', 'Questions', 'faq_item'],
  'process' => ['field_steps', 'Steps', 'process_step'],
  'statistics' => ['field_statistic_items', 'Figures', 'statistic'],
] as $id => [$name, $label, $child]) {
  hrflow_field('paragraph', $id, $name, 'entity_reference_revisions', $label, [
    'storage' => $paragraph_storage,
    'settings' => ['handler' => 'default:paragraph', 'handler_settings' => ['target_bundles' => [$child => $child], 'negate' => 0, 'target_bundles_drag_drop' => [$child => ['enabled' => TRUE, 'weight' => 0]]]],
    'widget' => 'paragraphs', 'widget_settings' => ['default_paragraph_type' => $child] + $paragraph_widget, 'weight' => 10,
  ]);
}
hrflow_field('paragraph', 'faq_item', 'field_heading', 'string', 'Question', ['widget' => 'string_textfield', 'weight' => 0, 'required' => TRUE]);
hrflow_field('paragraph', 'faq_item', 'field_answer', 'text_long', 'Answer', ['widget' => 'text_textarea', 'weight' => 1, 'required' => TRUE]);
hrflow_field('paragraph', 'process_step', 'field_heading', 'string', 'Step', ['widget' => 'string_textfield', 'weight' => 0, 'required' => TRUE]);
hrflow_field('paragraph', 'process_step', 'field_step_text', 'string_long', 'Description', ['widget' => 'string_textarea', 'weight' => 1]);
hrflow_field('paragraph', 'statistic', 'field_statistic_value', 'string', 'Value', ['widget' => 'string_textfield', 'weight' => 0, 'required' => TRUE, 'description' => 'For example "46" or "7". Use verifiable figures only.']);
hrflow_field('paragraph', 'statistic', 'field_heading', 'string', 'Label', ['widget' => 'string_textfield', 'weight' => 1, 'required' => TRUE]);

// Remove the line-based field that nested statistics replace (it never held data).
if ($old = FieldConfig::loadByName('paragraph', 'statistics', 'field_statistics')) {
  $old->delete();
}
if ($old = FieldConfig::loadByName('paragraph', 'technology_grid', 'field_platform_logos')) {
  $old->delete();
}
foreach (array_keys($sections + $items) as $id) {
  hrflow_view_display('paragraph', $id, 'default', []);
}

/* ------------------------------------------------------------------------
 * 3. Content types.
 * --------------------------------------------------------------------- */

hrflow_log('Configuring content types');
$bundles = [
  'landing' => ['Landing Page', 'Full-bleed pages composed of Paragraph sections, such as the home page.'],
  'service' => ['Service', 'A consulting service. Layout Builder is enabled.'],
  'solution' => ['Solution', 'A cross-practice delivery pattern. Layout Builder is enabled.'],
  'project' => ['Project', 'A portfolio project with a structured case study.'],
  'insight' => ['Insight', 'An article, guide or field note.'],
  'page' => ['Basic Page', 'Company, resource and legal pages. Can embed a listing or the consultation form.'],
];
foreach ($bundles as $id => [$label, $description]) {
  $type = NodeType::load($id) ?? NodeType::create(['type' => $id]);
  $type->set('name', $label)->set('description', $description)->save();
}
$paragraph_targets = array_combine(array_keys($sections), array_keys($sections));
foreach (array_keys($bundles) as $id) {
  hrflow_field('node', $id, 'body', 'text_with_summary', 'Body', ['widget' => 'text_textarea_with_summary', 'weight' => 5]);
  hrflow_field('node', $id, 'field_summary', 'string_long', 'Summary', ['widget' => 'string_textarea', 'weight' => 2, 'description' => 'One or two sentences shown in the page hero and on cards.']);
  hrflow_field('node', $id, 'field_kicker', 'string', 'Eyebrow', ['widget' => 'string_textfield', 'weight' => 1, 'description' => 'Optional label above the page title.']);
  hrflow_field('node', $id, 'field_hrflow_image', 'entity_reference', $id === 'landing' ? 'Hero poster image' : 'Hero image', ['storage' => $media_storage, 'settings' => $image_settings, 'widget' => 'media_library_widget', 'weight' => 3]);
  hrflow_field('node', $id, 'field_primary_cta', 'link', 'Primary action', ['settings' => ['link_type' => 17, 'title' => 2], 'widget' => 'link_default', 'weight' => 4]);
  hrflow_field('node', $id, 'field_sections', 'entity_reference_revisions', 'Sections', [
    'storage' => $paragraph_storage,
    'settings' => ['handler' => 'default:paragraph', 'handler_settings' => ['target_bundles' => $paragraph_targets, 'negate' => 0]],
    'widget' => 'paragraphs', 'widget_settings' => ['title' => 'Section', 'title_plural' => 'Sections', 'edit_mode' => 'closed', 'closed_mode' => 'summary', 'autocollapse' => 'none', 'add_mode' => 'modal', 'form_display_mode' => 'default', 'default_paragraph_type' => '_none'],
    'weight' => 6,
  ]);
  $sections_field = FieldConfig::loadByName('node', $id, 'field_sections');
  $handler = $sections_field->getSetting('handler_settings');
  if (($handler['target_bundles'] ?? []) != $paragraph_targets) {
    $sections_field->setSetting('handler_settings', ['target_bundles' => $paragraph_targets, 'negate' => 0])->save();
  }
  hrflow_field('node', $id, 'field_technology_tags', 'entity_reference', 'Technologies', [
    'storage' => ['cardinality' => -1, 'settings' => ['target_type' => 'taxonomy_term']],
    'settings' => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['technology' => 'technology'], 'auto_create' => TRUE, 'auto_create_bundle' => 'technology']],
    'widget' => 'entity_reference_autocomplete_tags', 'weight' => 8,
  ]);
  hrflow_field('node', $id, 'field_related_services', 'entity_reference', 'Related services', [
    'storage' => ['cardinality' => -1, 'settings' => ['target_type' => 'node']],
    'settings' => ['handler' => 'default:node', 'handler_settings' => ['target_bundles' => ['service' => 'service'], 'sort' => ['field' => 'title', 'direction' => 'ASC']]],
    'widget' => 'entity_reference_autocomplete', 'weight' => 9,
  ]);
  hrflow_field('node', $id, 'field_seo_description', 'string', 'Search description', ['widget' => 'string_textfield', 'weight' => 30, 'description' => 'Meta and Open Graph description, up to about 160 characters. The summary is used when empty.']);
  if ($old = FieldConfig::loadByName('node', $id, 'field_technologies')) {
    $old->delete();
  }
}
foreach (['service', 'solution', 'project', 'insight'] as $id) {
  hrflow_field('node', $id, 'field_featured', 'boolean', 'Featured', ['widget' => 'boolean_checkbox', 'weight' => 7, 'description' => 'Featured items appear on the home page.']);
}
hrflow_field('node', 'service', 'field_service_area', 'entity_reference', 'Service area', [
  'settings' => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['service_area' => 'service_area']]],
  'storage' => ['settings' => ['target_type' => 'taxonomy_term']],
  'widget' => 'options_select', 'weight' => 1, 'required' => TRUE,
]);
hrflow_field('node', 'project', 'field_project_status', 'list_string', 'Delivery status', [
  'storage' => ['settings' => ['allowed_values' => [
    'demonstration' => 'Working demonstration',
    'reference' => 'Reference runbook and lab',
    'prototype' => 'Prototype',
    'concept' => 'Proposed concept',
    'production' => 'Production deployment',
  ]]],
  'widget' => 'options_select', 'weight' => 1, 'required' => TRUE,
  'description' => 'State honestly what was built. Use "Production deployment" only for verified live systems.',
]);
hrflow_field('node', 'project', 'field_repository', 'link', 'Repository', ['settings' => ['link_type' => 16, 'title' => 1], 'widget' => 'link_default', 'weight' => 2]);
foreach ([
  'field_problem' => 'Business problem',
  'field_solution' => 'Technical solution',
  'field_architecture' => 'Architecture',
  'field_implementation' => 'Implementation approach',
  'field_lessons' => 'Lessons learned',
] as $name => $label) {
  hrflow_field('node', 'project', $name, 'text_long', $label, ['widget' => 'text_textarea', 'weight' => 10]);
}
hrflow_field('node', 'project', 'field_screenshots', 'entity_reference', 'Screenshots', [
  'storage' => ['cardinality' => -1] + $media_storage, 'settings' => $image_settings, 'widget' => 'media_library_widget', 'weight' => 15,
  'description' => 'The first screenshot is used on the project card.',
]);
hrflow_field('node', 'insight', 'field_article_type', 'list_string', 'Article type', ['storage' => ['settings' => ['allowed_values' => ['article' => 'Article', 'guide' => 'Guide', 'field_note' => 'Field note']]], 'widget' => 'options_select', 'weight' => 1]);
hrflow_field('node', 'page', 'field_embedded_listing', 'list_string', 'Embedded listing or form', [
  'storage' => ['settings' => ['allowed_values' => [
    'portfolio' => 'Portfolio listing', 'insights' => 'Insights listing', 'technology' => 'Technology directory',
    'services' => 'Services directory', 'consultation' => 'Project consultation form',
  ]]],
  'widget' => 'options_select', 'weight' => 7,
]);
hrflow_field('node', 'landing', 'field_hero_headline', 'string', 'Hero headline', ['widget' => 'string_textfield', 'weight' => 1]);
foreach (['field_hero_video' => 'Hero video (MP4)', 'field_hero_webm' => 'Hero video (WebM)', 'field_hero_mobile' => 'Hero video for small screens (MP4)'] as $name => $label) {
  hrflow_field('node', 'landing', $name, 'entity_reference', $label, ['storage' => $media_storage, 'settings' => $video_settings, 'widget' => 'media_library_widget', 'weight' => 3, 'description' => 'Silent, seamlessly looping footage. Leave all three empty to use the generated placeholder loop bundled with the theme.']);
}
hrflow_field('node', 'landing', 'field_secondary_cta', 'link', 'Secondary action', ['settings' => ['link_type' => 17, 'title' => 2], 'widget' => 'link_default', 'weight' => 4]);

// Editors pick section types from a modal; existing form displays are corrected too.
foreach (array_keys($bundles) as $id) {
  $form_display = EntityFormDisplay::load("node.$id.default");
  $component = $form_display->getComponent('field_sections') ?? [];
  $form_display->setComponent('field_sections', ['type' => 'paragraphs', 'weight' => $component['weight'] ?? 6, 'settings' => ['title' => 'Section', 'title_plural' => 'Sections', 'edit_mode' => 'closed', 'closed_mode' => 'summary', 'autocollapse' => 'none', 'closed_mode_threshold' => 0, 'add_mode' => 'modal', 'form_display_mode' => 'default', 'default_paragraph_type' => '_none', 'features' => ['duplicate' => 'duplicate', 'collapse_edit_all' => 'collapse_edit_all']]])->save();
}

// The core search index renders this view mode; include every text field.
foreach (array_keys($bundles) as $id) {
  $components = ['field_summary' => 'basic_string', 'body' => 'text_default', 'field_sections' => 'entity_reference_revisions_entity_view'];
  if ($id === 'project') {
    $components += ['field_problem' => 'text_default', 'field_solution' => 'text_default', 'field_architecture' => 'text_default', 'field_implementation' => 'text_default', 'field_lessons' => 'text_default'];
  }
  hrflow_view_display('node', $id, 'search_index', $components + ['field_technology_tags' => 'entity_reference_label']);
}

// Full displays: fields render through templates; only body and sections print as fields.
foreach (array_keys($bundles) as $id) {
  hrflow_view_display('node', $id, 'default', ['body' => 'text_default', 'field_sections' => 'entity_reference_revisions_entity_view']);
  hrflow_view_display('node', $id, 'teaser', []);
  hrflow_form_order('node', $id, ['title', 'field_kicker', 'field_hero_headline', 'field_service_area', 'field_project_status', 'field_article_type', 'field_summary', 'field_hrflow_image', 'field_hero_video', 'field_hero_webm', 'field_hero_mobile', 'field_primary_cta', 'field_secondary_cta', 'field_repository', 'body', 'field_problem', 'field_solution', 'field_architecture', 'field_implementation', 'field_lessons', 'field_screenshots', 'field_sections', 'field_embedded_listing', 'field_featured', 'field_technology_tags', 'field_related_services', 'field_seo_description']);
}

// Layout Builder: services and solutions get an editable default layout and
// per-page overrides. The default layout places the body and sections.
\Drupal::service('plugin.manager.block')->clearCachedDefinitions();
\Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();
foreach (['service', 'solution'] as $id) {
  $display = EntityViewDisplay::load("node.$id.default");
  if (!$display->isLayoutBuilderEnabled() || \Drupal::state()->get("hrflow.layout.$id") !== 2) {
    // Enabling Layout Builder converts existing field components into a
    // section on save, so enable first and replace the sections afterwards.
    if (!$display->isLayoutBuilderEnabled()) {
      $display->enableLayoutBuilder()->setOverridable(TRUE)->save();
    }
    $display->removeAllSections();
    $section = new Section('layout_onecol', ['label' => 'Content']);
    foreach (['body' => 'text_default', 'field_sections' => 'entity_reference_revisions_entity_view'] as $field => $formatter) {
      $section->appendComponent(new SectionComponent(hrflow_uuid("lb:$id:$field"), 'content', [
        'id' => "field_block:node:$id:$field",
        'label' => $field,
        'label_display' => '0',
        'provider' => 'layout_builder',
        'context_mapping' => ['entity' => 'layout_builder.entity', 'view_mode' => 'view_mode'],
        'formatter' => ['label' => 'hidden', 'type' => $formatter, 'settings' => $formatter === 'entity_reference_revisions_entity_view' ? ['view_mode' => 'default'] : [], 'third_party_settings' => []],
      ]));
    }
    $display->appendSection($section)->save();
    \Drupal::state()->set("hrflow.layout.$id", 2);
  }
}
$project_display = EntityViewDisplay::load('node.project.default');
if ($project_display->isLayoutBuilderEnabled()) {
  // Projects use a structured case-study template instead.
  $project_display->disableLayoutBuilder()->save();
  hrflow_view_display('node', 'project', 'default', ['body' => 'text_default', 'field_sections' => 'entity_reference_revisions_entity_view']);
}

/* ------------------------------------------------------------------------
 * 4. Roles.
 * --------------------------------------------------------------------- */

if ($editor = Role::load('content_editor')) {
  $permissions = [
    'access media overview', 'create image media', 'edit own image media', 'create video media', 'edit own video media',
    'edit any image media', 'edit any video media', 'view all media revisions',
    'create terms in technology', 'edit terms in technology',
    'configure editable service node layout overrides', 'configure editable solution node layout overrides',
    'access contextual links', 'view the administration theme', 'use text format basic_html',
    'view webform submissions any webform', 'administer menu',
  ];
  foreach (array_keys($bundles) as $bundle) {
    array_push($permissions, "create $bundle content", "edit any $bundle content", "delete own $bundle content", "view $bundle revisions", "revert $bundle revisions");
  }
  $available = \Drupal::service('user.permissions')->getPermissions();
  foreach ($permissions as $permission) {
    if (isset($available[$permission])) {
      $editor->grantPermission($permission);
    }
  }
  $editor->save();
}
foreach (['anonymous', 'authenticated'] as $rid) {
  Role::load($rid)?->grantPermission('search content')->save();
}

/* ------------------------------------------------------------------------
 * 5. Taxonomy and media content.
 * --------------------------------------------------------------------- */

hrflow_log('Seeding taxonomy and media');
$taxonomy = json_decode(file_get_contents(HRFLOW_SEED_ROOT . '/content/taxonomy.json'), TRUE, 512, JSON_THROW_ON_ERROR);
foreach ($taxonomy['service_area'] as $weight => [$name, $description]) {
  hrflow_term('service_area', $name, ['description' => $description, 'weight' => $weight]);
}
foreach ($taxonomy['technology'] as $weight => [$name, $category, $description]) {
  hrflow_term('technology', $name, ['field_technology_category' => $category, 'description' => $description, 'weight' => $weight]);
}

$images = [];
foreach ([
  'hero-poster' => [HRFLOW_THEME . '/images/hero-poster.jpg', 'Hero poster: generated network loop (first frame)', 'Abstract monochrome network of connected points receding toward a bright vanishing point'],
  'data-center' => [HRFLOW_THEME . '/images/data-center.jpg', 'Data center aisle', 'Monochrome data center aisle with server racks receding into the distance'],
  'network-panel' => [HRFLOW_THEME . '/images/network-panel.jpg', 'Network patch panel', 'Network cables connected in orderly rows on a patch panel'],
  'ai-network' => [HRFLOW_THEME . '/images/ai-network.jpg', 'AI network abstract', 'Abstract constellation of connected nodes on a black background'],
] as $key => [$path, $name, $alt]) {
  $images[$key] = hrflow_media($path, 'image', $name, $alt);
}

/* ------------------------------------------------------------------------
 * 6. Nodes.
 * --------------------------------------------------------------------- */

hrflow_log('Seeding content');
$content = [];
foreach (glob(HRFLOW_SEED_ROOT . '/content/[0-9]*.json') as $file) {
  foreach (json_decode(file_get_contents($file), TRUE, 512, JSON_THROW_ON_ERROR) as $item) {
    $content[$item['path']] = $item;
  }
}
$inventory = json_decode(file_get_contents(HRFLOW_SEED_ROOT . '/pages.json'), TRUE, 512, JSON_THROW_ON_ERROR);
$missing = array_diff(array_column($inventory, 'path'), array_keys($content));
if (count($inventory) !== 46 || $missing) {
  throw new \RuntimeException('Seed content is missing required pages: ' . implode(', ', $missing));
}

// Pass 1: create or update each node's own fields.
$writable = [];
foreach ($content as $path => $item) {
  $hash = hash('sha256', json_encode($item));
  $node = hrflow_node_by_path($path);
  if ($node) {
    $seedable = hrflow_seedable($node, $path, $hash);
    if ($seedable !== TRUE) {
      if ($seedable === FALSE) {
        hrflow_log("  kept editor changes: $path");
      }
      continue;
    }
    if ($node->bundle() !== $item['type']) {
      hrflow_log("  skipped $path: existing node is a {$node->bundle()}, seed expects {$item['type']}");
      continue;
    }
  }
  else {
    $node = Node::create(['type' => $item['type'], 'uid' => 1, 'status' => 1, 'path' => ['alias' => $path, 'pathauto' => 0]]);
  }
  $node->set('title', $item['title']);
  $values = [
    'field_summary' => $item['summary'] ?? '',
    'field_seo_description' => $item['seo'] ?? mb_strimwidth($item['summary'] ?? '', 0, 160, '…'),
    'field_kicker' => $item['kicker'] ?? '',
    'body' => isset($item['body']) ? ['value' => $item['body'], 'format' => str_contains($item['body'], '<div') ? 'full_html' : 'basic_html', 'summary' => ''] : [],
    'field_primary_cta' => hrflow_link($item['primary'] ?? ($item['type'] === 'service' || $item['type'] === 'solution' ? ['Discuss your project', 'internal:/contact'] : NULL)),
    'field_featured' => !empty($item['featured']),
    'field_technology_tags' => hrflow_term_ids('technology', $item['technologies'] ?? []),
    'field_hrflow_image' => isset($item['image']) ? $images[$item['image']]->id() : NULL,
    'field_embedded_listing' => $item['listing'] ?? NULL,
    'field_article_type' => $item['article_type'] ?? NULL,
    'field_hero_headline' => $item['headline'] ?? NULL,
    'field_secondary_cta' => hrflow_link($item['secondary'] ?? NULL),
    'field_project_status' => $item['status'] ?? NULL,
    'field_repository' => isset($item['repository']) ? ['uri' => $item['repository'], 'title' => preg_replace('#^https://#', '', $item['repository'])] : NULL,
  ];
  if (isset($item['area'])) {
    $values['field_service_area'] = hrflow_term('service_area', $item['area'])->id();
  }
  foreach (['problem', 'solution', 'architecture', 'implementation', 'lessons'] as $key) {
    if (isset($item[$key])) {
      $values["field_$key"] = ['value' => $item[$key], 'format' => 'basic_html'];
    }
  }
  if (!empty($item['screenshots'])) {
    $values['field_screenshots'] = array_map(static fn(array $shot): array => [
      'target_id' => hrflow_media(HRFLOW_SEED_ROOT . "/media/projects/{$shot[0]}.jpg", 'image', $item['title'] . ': ' . $shot[1], $shot[1])->id(),
    ], $item['screenshots']);
  }
  foreach ($values as $field => $value) {
    if ($node->hasField($field)) {
      $node->set($field, $value);
    }
  }
  if (isset($item['created'])) {
    $node->setCreatedTime(strtotime($item['created']));
  }
  $node->setPublished();
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Seeded by scripts/seed.php');
  $node->save();
  $writable[$path] = [$node, $hash];
}

// Pass 2: references and sections, which may point at other seed nodes.
foreach ($writable as $path => [$node, $hash]) {
  $item = $content[$path];
  $node->set('field_related_services', array_values(array_filter(array_map(
    static fn(string $related): ?array => ($target = hrflow_node_by_path($related)) ? ['target_id' => $target->id()] : NULL,
    $item['related'] ?? [],
  ))));
  $node->set('field_sections', hrflow_sections($item['sections'] ?? [], $images));
  $node->setNewRevision(FALSE);
  $node->save();
  hrflow_seed_logged($node, $path, $hash);
  hrflow_log("  seeded $path");
}

// Retire the starter's invented "illustrative" projects without deleting them.
foreach (['/portfolio/publishing-platform', '/portfolio/cloud-delivery'] as $path) {
  $node = hrflow_node_by_path($path);
  if ($node && $node->isPublished() && !isset($content[$path])) {
    $node->setUnpublished()->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Unpublished: illustrative starter project not based on real work.');
    $node->save();
    hrflow_log("  unpublished starter project $path");
  }
}

$home = hrflow_node_by_path('/home');
\Drupal::configFactory()->getEditable('system.site')
  ->set('page.front', '/node/' . $home->id())
  ->set('name', 'HRFlow Technologies')
  ->set('slogan', 'Enterprise engineering for AI, cloud, Drupal and digital modernization')
  ->set('mail', 'website@hrflow.example')
  ->save();

/* ------------------------------------------------------------------------
 * 7. Menus.
 * --------------------------------------------------------------------- */

hrflow_log('Building menus');
foreach (['main' => 'Main navigation', 'footer' => 'Footer navigation'] as $id => $label) {
  if (!Menu::load($id)) {
    Menu::create(['id' => $id, 'label' => $label])->save();
  }
}
// Remove links created by the earlier seed (UUIDs derived from link URIs).
$storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
$legacy = [];
$uris = ['internal:/#capabilities', 'internal:/#solutions', 'internal:/search/node'];
foreach (\Drupal::entityQuery('node')->accessCheck(FALSE)->execute() as $nid) {
  $uris[] = "entity:node/$nid";
}
foreach (['main', 'footer'] as $menu) {
  foreach ($uris as $uri) {
    $legacy[] = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(substr(hash('sha256', "hrflow:$menu:$uri"), 0, 32), 4));
  }
}
foreach (array_chunk($legacy, 200) as $chunk) {
  $storage->delete($storage->loadByProperties(['uuid' => $chunk]));
}
// The Standard profile's "Home" link duplicates the brand link.
$menu_links = \Drupal::service('plugin.manager.menu.link');
if ($menu_links->hasDefinition('standard.front_page')) {
  $menu_links->updateDefinition('standard.front_page', ['enabled' => FALSE]);
}

$nid = static fn(string $path): string => 'entity:node/' . hrflow_node_by_path($path)->id();
$services = hrflow_menu_link('main', 'services', 'Services', 'internal:/services', 0);
$areas = [];
foreach ($content as $path => $item) {
  if ($item['type'] === 'service') {
    $areas[$item['area']][] = $path;
  }
}
$weight = 0;
foreach ($areas as $area => $paths) {
  $overview = array_shift($paths);
  $group = hrflow_menu_link('main', "area:$area", $content[$overview]['menu_title'] ?? $content[$overview]['title'], $nid($overview), $weight++, $services);
  foreach ($paths as $child_weight => $path) {
    hrflow_menu_link('main', "service:$path", $content[$path]['title'], $nid($path), $child_weight, $group);
  }
}
$solutions = hrflow_menu_link('main', 'solutions', 'Solutions', 'internal:/solutions', 1);
$weight = 0;
foreach ($content as $path => $item) {
  if ($item['type'] === 'solution') {
    hrflow_menu_link('main', "solution:$path", $item['title'], $nid($path), $weight++, $solutions);
  }
}
hrflow_menu_link('main', 'work', 'Our Work', $nid('/portfolio'), 2);
hrflow_menu_link('main', 'insights', 'Insights', $nid('/insights'), 3);
$about = hrflow_menu_link('main', 'about', 'About Us', $nid('/about'), 4);
$weight = 0;
foreach (['/about' => 'About HRFlow', '/our-approach' => 'Our Approach', '/technology-stack' => 'Technology Stack', '/accessibility' => 'Accessibility'] as $path => $title) {
  hrflow_menu_link('main', "about:$path", $title, $nid($path), $weight++, $about);
}
hrflow_menu_link('main', 'contact', 'Contact', $nid('/contact'), 5);
hrflow_menu_link('main', 'search', 'Search', 'internal:/search', 6);

$columns = [
  'Services' => ['/services/drupal', '/services/ai-engineering', '/services/cloud-devops', '/services/software-development', '/services/sharepoint-eforms', '/services/mobile-development', '/services/hosting-support'],
  'Company' => ['/about', '/our-approach', '/technology-stack', '/portfolio', '/contact'],
  'Resources' => ['/insights', '/drupal-migration-guide', '/solutions/content-platform-renewal', '/solutions/knowledge-workflows', '/solutions/reliable-delivery'],
  'Legal' => ['/privacy', '/terms', '/accessibility'],
];
$weight = 0;
foreach ($columns as $column => $paths) {
  $parent = hrflow_menu_link('footer', "column:$column", $column, 'route:<nolink>', $weight++);
  foreach ($paths as $child_weight => $path) {
    if (hrflow_node_by_path($path)) {
      hrflow_menu_link('footer', "link:$path", $content[$path]['menu_title'] ?? $content[$path]['title'], $nid($path), $child_weight, $parent);
    }
  }
}

/* ------------------------------------------------------------------------
 * 8. Blocks.
 * --------------------------------------------------------------------- */

hrflow_log('Placing blocks');
$managed = [
  'hrflow_primary' => ['system_menu_block:main', 'header', ['level' => 1, 'depth' => 3, 'expand_all_items' => TRUE]],
  'hrflow_footer' => ['system_menu_block:footer', 'footer', ['level' => 1, 'depth' => 2, 'expand_all_items' => TRUE]],
  'hrflow_messages' => ['system_messages_block', 'highlighted', []],
  'hrflow_content' => ['system_main_block', 'content', []],
  'hrflow_title' => ['page_title_block', 'title', []],
  'hrflow_breadcrumbs' => ['system_breadcrumb_block', 'breadcrumb', []],
  'hrflow_tasks' => ['local_tasks_block', 'tasks', ['primary' => TRUE, 'secondary' => TRUE]],
  'hrflow_actions' => ['local_actions_block', 'tasks', []],
];
// Installing the theme copies the previous default theme's blocks (ids such
// as hrflow_uswds_main_menu). Disable every block this script does not manage.
foreach (\Drupal::entityTypeManager()->getStorage('block')->loadByProperties(['theme' => 'hrflow_uswds']) as $block) {
  if (!isset($managed[$block->id()]) && $block->status()) {
    $block->disable()->save();
  }
}
foreach ($managed as $id => [$plugin, $region, $settings]) {
  $block = Block::load($id) ?? Block::create(['id' => $id, 'theme' => 'hrflow_uswds', 'plugin' => $plugin]);
  $block->setRegion($region);
  $block->set('settings', ['id' => $plugin, 'label' => '', 'label_display' => FALSE, 'provider' => str_starts_with($plugin, 'system_') ? 'system' : 'core'] + $settings);
  $block->setStatus(TRUE);
  $block->save();
}

/* ------------------------------------------------------------------------
 * 9. Views.
 * --------------------------------------------------------------------- */

hrflow_log('Configuring Views');

/**
 * Returns a Views filter definition.
 */
function hrflow_vf(string $id, string $table, string $field, string $plugin, $value, array $extra = []): array {
  return $extra + [
    'id' => $id, 'table' => $table, 'field' => $field, 'relationship' => 'none', 'group_type' => 'group',
    'admin_label' => '', 'plugin_id' => $plugin, 'operator' => is_array($value) ? 'in' : '=',
    'value' => $value, 'group' => 1, 'exposed' => FALSE, 'is_grouped' => FALSE,
  ];
}

/**
 * Returns the "expose" settings for a Views filter.
 */
function hrflow_vexpose(string $id, string $identifier, string $label): array {
  return [
    'exposed' => TRUE,
    'expose' => [
      'operator_id' => "{$id}_op", 'label' => $label, 'description' => '', 'use_operator' => FALSE,
      'operator' => "{$id}_op", 'operator_limit_selection' => FALSE, 'operator_list' => [],
      'identifier' => $identifier, 'required' => FALSE, 'remember' => FALSE, 'multiple' => FALSE,
      'remember_roles' => ['authenticated' => 'authenticated'], 'reduce' => FALSE,
    ],
  ];
}

/**
 * Creates or replaces a View owned by this script.
 */
function hrflow_save_view(string $id, string $label, string $description, string $base_table, string $base_field, array $default, array $displays): void {
  $view = View::load($id);
  $version = 5;
  if ($view && ($view->getThirdPartySetting('hrflow', 'seed_version') ?? 0) >= $version) {
    return;
  }
  if ($view) {
    $view->delete();
  }
  $all = ['default' => ['id' => 'default', 'display_title' => 'Default', 'display_plugin' => 'default', 'position' => 0, 'display_options' => $default]];
  $position = 1;
  foreach ($displays as $display_id => [$plugin, $title, $options]) {
    $all[$display_id] = ['id' => $display_id, 'display_title' => $title, 'display_plugin' => $plugin, 'position' => $position++, 'display_options' => $options];
  }
  $view = View::create([
    'id' => $id, 'label' => $label, 'description' => $description, 'module' => 'views', 'status' => TRUE,
    'base_table' => $base_table, 'base_field' => $base_field, 'display' => $all, 'tag' => 'hrflow',
  ]);
  $view->setThirdPartySetting('hrflow', 'seed_version', $version);
  $view->save();
}

$published = hrflow_vf('status', 'node_field_data', 'status', 'boolean', '1');
$bundle = static fn(array $bundles): array => hrflow_vf('type', 'node_field_data', 'type', 'bundle', array_combine($bundles, $bundles));
$featured = hrflow_vf('field_featured_value', 'node__field_featured', 'field_featured_value', 'boolean', '1');
$cards = [
  'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
  'cache' => ['type' => 'tag', 'options' => []],
  'query' => ['type' => 'views_query', 'options' => ['distinct' => TRUE]],
  'exposed_form' => ['type' => 'basic', 'options' => ['submit_button' => 'Apply filters', 'reset_button' => TRUE, 'reset_button_label' => 'Reset', 'exposed_sorts_label' => 'Sort by', 'expose_sort_order' => FALSE]],
  'style' => ['type' => 'html_list', 'options' => ['type' => 'ul', 'class' => 'card-grid', 'wrapper_class' => '', 'row_class' => '', 'grouping' => []]],
  'row' => ['type' => 'entity:node', 'options' => ['view_mode' => 'teaser']],
  'empty' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => 'Nothing matches these filters. Try removing a filter or searching for a broader term.', 'tokenize' => FALSE]],
];
$title_sort = ['title' => ['id' => 'title', 'table' => 'node_field_data', 'field' => 'title', 'plugin_id' => 'standard', 'order' => 'ASC']];
$created_sort = ['created' => ['id' => 'created', 'table' => 'node_field_data', 'field' => 'created', 'plugin_id' => 'date', 'order' => 'DESC', 'granularity' => 'second']];
$keyword = hrflow_vf('title', 'node_field_data', 'title', 'string', '', ['operator' => 'contains'] + hrflow_vexpose('title', 'keyword', 'Keyword'));
$override_filters = ['filters' => FALSE, 'filter_groups' => FALSE];
$override_pager = ['pager' => FALSE];
$block_pager = static fn(int $items): array => ['type' => 'some', 'options' => ['items_per_page' => $items, 'offset' => 0]];

hrflow_save_view('hrflow_services', 'Services', 'Services directory (page and embeddable block) and featured services.', 'node_field_data', 'nid', $cards + [
  'title' => 'Services',
  'filters' => [
    'status' => $published,
    'type' => $bundle(['service']),
    'field_service_area_target_id' => hrflow_vf('field_service_area_target_id', 'node__field_service_area', 'field_service_area_target_id', 'taxonomy_index_tid', [], ['operator' => 'or', 'type' => 'select', 'limit' => TRUE, 'vid' => 'service_area', 'hierarchy' => FALSE, 'error_message' => TRUE] + hrflow_vexpose('field_service_area_target_id', 'area', 'Practice area')),
    'title' => $keyword,
  ],
  'sorts' => [
    'field_service_area_target_id' => ['id' => 'field_service_area_target_id', 'table' => 'node__field_service_area', 'field' => 'field_service_area_target_id', 'plugin_id' => 'standard', 'order' => 'ASC'],
  ] + $title_sort,
  'pager' => ['type' => 'full', 'options' => ['items_per_page' => 12, 'offset' => 0, 'quantity' => 5]],
], [
  'page_directory' => ['page', 'Directory page', ['path' => 'services', 'menu' => ['type' => 'none'], 'defaults' => ['header' => FALSE], 'header' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => '<h2 class="listing-heading">Browse all services</h2>', 'tokenize' => FALSE]]]],
  'block_directory' => ['block', 'Directory block', ['block_description' => 'Services directory']],
  'block_featured' => ['block', 'Featured services', ['block_description' => 'Featured services', 'defaults' => $override_filters + $override_pager + ['sorts' => FALSE], 'filters' => ['status' => $published, 'type' => $bundle(['service']), 'field_featured_value' => $featured], 'sorts' => ['field_service_area_target_id' => ['id' => 'field_service_area_target_id', 'table' => 'node__field_service_area', 'field' => 'field_service_area_target_id', 'plugin_id' => 'standard', 'order' => 'ASC']], 'pager' => $block_pager(8)]],
]);

hrflow_save_view('hrflow_solutions', 'Solutions', 'Solutions listing page.', 'node_field_data', 'nid', $cards + [
  'title' => 'Solutions',
  'filters' => ['status' => $published, 'type' => $bundle(['solution'])],
  'sorts' => $title_sort,
  'pager' => ['type' => 'none', 'options' => ['offset' => 0]],
], [
  'page_listing' => ['page', 'Listing page', ['path' => 'solutions', 'menu' => ['type' => 'none']]],
]);

hrflow_save_view('hrflow_portfolio', 'Portfolio', 'Portfolio listing with status and technology filters, and featured projects.', 'node_field_data', 'nid', $cards + [
  'title' => 'Portfolio',
  'filters' => [
    'status' => $published,
    'type' => $bundle(['project']),
    'field_project_status_value' => hrflow_vf('field_project_status_value', 'node__field_project_status', 'field_project_status_value', 'list_field', [], ['operator' => 'or', 'reduce_duplicates' => TRUE] + hrflow_vexpose('field_project_status_value', 'status', 'Status')),
    'field_technology_tags_target_id' => hrflow_vf('field_technology_tags_target_id', 'node__field_technology_tags', 'field_technology_tags_target_id', 'taxonomy_index_tid', [], ['operator' => 'or', 'type' => 'select', 'limit' => TRUE, 'vid' => 'technology', 'hierarchy' => FALSE, 'error_message' => TRUE, 'reduce_duplicates' => TRUE] + hrflow_vexpose('field_technology_tags_target_id', 'technology', 'Technology')),
  ],
  'sorts' => ['sticky' => ['id' => 'sticky', 'table' => 'node_field_data', 'field' => 'sticky', 'plugin_id' => 'boolean', 'order' => 'DESC']] + $created_sort,
  'pager' => ['type' => 'full', 'options' => ['items_per_page' => 9, 'offset' => 0, 'quantity' => 5]],
], [
  'block_listing' => ['block', 'Listing', ['block_description' => 'Portfolio listing']],
  'block_featured' => ['block', 'Featured projects', ['block_description' => 'Featured projects', 'defaults' => $override_filters + $override_pager, 'filters' => ['status' => $published, 'type' => $bundle(['project']), 'field_featured_value' => $featured], 'pager' => $block_pager(3), 'style' => ['type' => 'html_list', 'options' => ['type' => 'ul', 'class' => 'card-grid card-grid--3', 'wrapper_class' => '', 'row_class' => '', 'grouping' => []]]]],
]);

hrflow_save_view('hrflow_related_projects', 'Related projects', 'Projects that reference the service given as the argument.', 'node_field_data', 'nid', $cards + [
  'title' => 'Related projects',
  'filters' => ['status' => $published, 'type' => $bundle(['project'])],
  'arguments' => ['field_related_services_target_id' => [
    'id' => 'field_related_services_target_id', 'table' => 'node__field_related_services', 'field' => 'field_related_services_target_id',
    'relationship' => 'none', 'plugin_id' => 'numeric', 'default_action' => 'empty', 'break_phrase' => FALSE, 'not' => FALSE,
  ]],
  'sorts' => $created_sort,
  'pager' => $block_pager(3),
  'empty' => [],
  'header' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => FALSE, 'content' => '<h2>Related projects</h2>', 'tokenize' => FALSE]],
], [
  'block_related' => ['block', 'Related projects', ['block_description' => 'Related projects']],
]);

hrflow_save_view('hrflow_related_services', 'Related services', 'Services referenced by the node given as the argument.', 'node_field_data', 'nid', $cards + [
  'title' => 'Related services',
  'relationships' => ['reverse__node__field_related_services' => [
    'id' => 'reverse__node__field_related_services', 'table' => 'node_field_data', 'field' => 'reverse__node__field_related_services',
    'relationship' => 'none', 'group_type' => 'group', 'admin_label' => 'Referencing content', 'required' => TRUE, 'entity_type' => 'node', 'plugin_id' => 'entity_reverse',
  ]],
  'arguments' => ['nid' => [
    'id' => 'nid', 'table' => 'node_field_data', 'field' => 'nid', 'relationship' => 'reverse__node__field_related_services',
    'plugin_id' => 'node_nid', 'default_action' => 'empty', 'break_phrase' => FALSE, 'not' => FALSE,
  ]],
  'filters' => ['status' => $published, 'type' => $bundle(['service'])],
  'sorts' => $title_sort,
  'pager' => $block_pager(6),
  'empty' => [],
  'header' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => FALSE, 'content' => '<h2>Related services</h2>', 'tokenize' => FALSE]],
], [
  'block_related' => ['block', 'Related services', ['block_description' => 'Related services']],
]);

hrflow_save_view('hrflow_insights', 'Insights', 'Insights listing and latest articles.', 'node_field_data', 'nid', $cards + [
  'title' => 'Insights',
  'filters' => [
    'status' => $published,
    'type' => $bundle(['insight']),
    'field_article_type_value' => hrflow_vf('field_article_type_value', 'node__field_article_type', 'field_article_type_value', 'list_field', [], ['operator' => 'or', 'reduce_duplicates' => TRUE] + hrflow_vexpose('field_article_type_value', 'type', 'Type')),
  ],
  'sorts' => $created_sort,
  'pager' => ['type' => 'full', 'options' => ['items_per_page' => 9, 'offset' => 0, 'quantity' => 5]],
  'style' => ['type' => 'html_list', 'options' => ['type' => 'ul', 'class' => 'card-grid card-grid--3', 'wrapper_class' => '', 'row_class' => '', 'grouping' => []]],
], [
  'block_listing' => ['block', 'Listing', ['block_description' => 'Insights listing']],
  'block_latest' => ['block', 'Latest articles', ['block_description' => 'Latest insights', 'defaults' => $override_filters + $override_pager, 'filters' => ['status' => $published, 'type' => $bundle(['insight'])], 'pager' => $block_pager(3)]],
]);

$category_table = 'taxonomy_term__field_technology_category';
hrflow_save_view('hrflow_technology', 'Technology directory', 'Technologies grouped by category.', 'taxonomy_term_field_data', 'tid', [
  'title' => 'Technology directory',
  'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
  'cache' => ['type' => 'tag', 'options' => []],
  'query' => ['type' => 'views_query', 'options' => []],
  'style' => ['type' => 'html_list', 'options' => ['type' => 'ul', 'class' => '', 'wrapper_class' => 'technology-group', 'row_class' => '', 'grouping' => [['field' => 'field_technology_category', 'rendered' => TRUE, 'rendered_strip' => TRUE]]]],
  'row' => ['type' => 'fields', 'options' => ['default_field_elements' => FALSE, 'inline' => [], 'separator' => '', 'hide_empty' => TRUE]],
  'fields' => [
    'field_technology_category' => ['id' => 'field_technology_category', 'table' => $category_table, 'field' => 'field_technology_category', 'plugin_id' => 'field', 'label' => '', 'exclude' => TRUE, 'type' => 'list_default', 'settings' => [], 'element_label_colon' => FALSE],
    'name' => ['id' => 'name', 'table' => 'taxonomy_term_field_data', 'field' => 'name', 'plugin_id' => 'field', 'label' => '', 'type' => 'string', 'settings' => ['link_to_entity' => FALSE], 'element_label_colon' => FALSE],
    'description__value' => ['id' => 'description__value', 'table' => 'taxonomy_term_field_data', 'field' => 'description__value', 'plugin_id' => 'field', 'label' => '', 'type' => 'text_default', 'settings' => [], 'element_label_colon' => FALSE, 'alter' => ['strip_tags' => TRUE, 'alter_text' => FALSE]],
  ],
  'filters' => [
    'status' => hrflow_vf('status', 'taxonomy_term_field_data', 'status', 'boolean', '1'),
    'vid' => hrflow_vf('vid', 'taxonomy_term_field_data', 'vid', 'bundle', ['technology' => 'technology']),
  ],
  'sorts' => [
    'field_technology_category_value' => ['id' => 'field_technology_category_value', 'table' => $category_table, 'field' => 'field_technology_category_value', 'plugin_id' => 'standard', 'order' => 'ASC'],
    'weight' => ['id' => 'weight', 'table' => 'taxonomy_term_field_data', 'field' => 'weight', 'plugin_id' => 'standard', 'order' => 'ASC'],
  ],
  'pager' => ['type' => 'none', 'options' => ['offset' => 0]],
], [
  'block_directory' => ['block', 'Directory', ['block_description' => 'Technology directory']],
]);

hrflow_save_view('hrflow_search', 'Site search', 'Keyword search over published content using the core search index.', 'node_field_data', 'nid', [
  'title' => 'Search',
  'access' => ['type' => 'perm', 'options' => ['perm' => 'search content']],
  'cache' => ['type' => 'none', 'options' => []],
  'query' => ['type' => 'views_query', 'options' => ['distinct' => TRUE]],
  'exposed_form' => ['type' => 'input_required', 'options' => ['submit_button' => 'Search', 'reset_button' => FALSE, 'text_input_required' => 'Enter one or more keywords to search services, solutions, projects and insights.', 'text_input_required_format' => 'basic_html', 'expose_sort_order' => FALSE]],
  'style' => ['type' => 'html_list', 'options' => ['type' => 'ol', 'class' => 'search-results', 'wrapper_class' => '', 'row_class' => 'search-result', 'grouping' => []]],
  'row' => ['type' => 'fields', 'options' => ['default_field_elements' => FALSE, 'inline' => [], 'separator' => '', 'hide_empty' => TRUE]],
  'fields' => [
    'type' => ['id' => 'type', 'table' => 'node_field_data', 'field' => 'type', 'plugin_id' => 'field', 'label' => '', 'type' => 'entity_reference_label', 'settings' => ['link' => FALSE], 'element_label_colon' => FALSE],
    'title' => ['id' => 'title', 'table' => 'node_field_data', 'field' => 'title', 'plugin_id' => 'field', 'label' => '', 'type' => 'string', 'settings' => ['link_to_entity' => TRUE], 'element_label_colon' => FALSE],
    'field_summary' => ['id' => 'field_summary', 'table' => 'node__field_summary', 'field' => 'field_summary', 'plugin_id' => 'field', 'label' => '', 'type' => 'basic_string', 'settings' => [], 'element_label_colon' => FALSE],
  ],
  'filters' => [
    'status' => $published,
    'keys' => ['id' => 'keys', 'table' => 'node_search_index', 'field' => 'keys', 'relationship' => 'none', 'group_type' => 'group', 'plugin_id' => 'search_keywords', 'operator' => 'optional', 'value' => '', 'group' => 1, 'is_grouped' => FALSE] + hrflow_vexpose('keys', 'keys', 'Search the site'),
  ],
  'sorts' => ['score' => ['id' => 'score', 'table' => 'node_search_index', 'field' => 'score', 'plugin_id' => 'search_score', 'order' => 'DESC']],
  'pager' => ['type' => 'full', 'options' => ['items_per_page' => 10, 'offset' => 0, 'quantity' => 5]],
  'empty' => ['area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => 'No pages match your search. Try fewer or different keywords, or browse the services directory.', 'tokenize' => FALSE]],
  'header' => [
    'area_text_custom' => ['id' => 'area_text_custom', 'table' => 'views', 'field' => 'area_text_custom', 'plugin_id' => 'text_custom', 'empty' => TRUE, 'content' => '<h2 class="listing-heading">Search results</h2>', 'tokenize' => FALSE],
    'result' => ['id' => 'result', 'table' => 'views', 'field' => 'result', 'plugin_id' => 'result', 'empty' => FALSE, 'content' => 'Showing @start–@end of @total results'],
  ],
], [
  'page_results' => ['page', 'Results page', ['path' => 'search', 'menu' => ['type' => 'none']]],
]);

// Retire the earlier seed's two listing Views now replaced above.
foreach (['hrflow_project', 'hrflow_insight'] as $old) {
  View::load($old)?->delete();
}

/* ------------------------------------------------------------------------
 * 10. Consultation Webform.
 * --------------------------------------------------------------------- */

hrflow_log('Configuring the consultation form');
$form = Webform::load('hrflow_consultation') ?? Webform::create(['id' => 'hrflow_consultation']);
if (($form->getThirdPartySetting('hrflow', 'seed_version') ?? 0) < 2) {
  $form->set('title', 'Project consultation');
  $form->set('description', 'Project inquiry form embedded on the Contact Us page.');
  $form->set('status', 'open');
  $form->setElements([
    'contact' => [
      '#type' => 'webform_section',
      '#title' => 'Your details',
      '#title_tag' => 'h3',
      'full_name' => ['#type' => 'textfield', '#title' => 'Full name', '#required' => TRUE, '#autocomplete' => 'name', '#maxlength' => 120, '#required_error' => 'Enter your full name.'],
      'company' => ['#type' => 'textfield', '#title' => 'Company name', '#autocomplete' => 'organization', '#maxlength' => 160],
      'email' => ['#type' => 'email', '#title' => 'Email', '#required' => TRUE, '#autocomplete' => 'email', '#required_error' => 'Enter an email address, such as name@example.com.'],
      'phone' => ['#type' => 'tel', '#title' => 'Phone', '#autocomplete' => 'tel', '#description' => 'Optional. Include the country code if you are outside the United States.', '#pattern' => '^[0-9+()\\-.\\s]{7,25}$', '#pattern_error' => 'Enter a phone number using digits, spaces and + ( ) - only.'],
    ],
    'project' => [
      '#type' => 'webform_section',
      '#title' => 'Your project',
      '#title_tag' => 'h3',
      'service_of_interest' => ['#type' => 'webform_term_select', '#title' => 'Service of interest', '#vocabulary' => 'service_area', '#breadcrumb' => FALSE, '#required' => TRUE, '#empty_option' => '- Select a service area -', '#required_error' => 'Select the service area closest to your project.'],
      'budget' => ['#type' => 'select', '#title' => 'Estimated project budget', '#required' => TRUE, '#empty_option' => '- Select a range -', '#options' => [
        'under_25k' => 'Under $25,000', '25k_75k' => '$25,000 – $75,000', '75k_150k' => '$75,000 – $150,000',
        'over_150k' => 'More than $150,000', 'undetermined' => 'Not yet determined',
      ], '#required_error' => 'Select an estimated budget, or "Not yet determined".'],
      'description' => ['#type' => 'textarea', '#title' => 'Project description', '#required' => TRUE, '#rows' => 7, '#description' => 'Describe the goal, timeline and any constraints. Do not include passwords or confidential personal data.', '#counter_type' => 'character', '#counter_minimum' => 30, '#counter_maximum' => 4000, '#counter_minimum_message' => 'Use at least 30 characters.', '#required_error' => 'Describe your project.'],
    ],
    'consent' => ['#type' => 'checkbox', '#title' => 'I agree that HRFlow Technologies may store these details to respond to my inquiry, as described in the <a href="/privacy">Privacy Policy</a>.', '#required' => TRUE, '#required_error' => 'Confirm that we may store your details to respond.'],
    'actions' => ['#type' => 'webform_actions', '#submit__label' => 'Send project inquiry'],
  ]);
  $form->setSettings([
    'confirmation_type' => 'inline',
    'confirmation_title' => 'Thank you',
    'confirmation_message' => '<p><strong>Your project inquiry was received.</strong></p><p>We review every inquiry and reply by email, normally within two business days. A copy of your submission is not sent to you.</p>',
    'form_submit_once' => TRUE,
    'form_disable_autocomplete' => FALSE,
    'form_novalidate' => TRUE,
    'form_inline_errors' => TRUE,
    'form_required' => FALSE,
    'submission_log' => FALSE,
    'purge' => 'all',
    'purge_days' => 365,
    'limit_total_message' => '',
  ] + $form->getSettings());
  $form->set('access', ['create' => ['roles' => ['anonymous', 'authenticated'], 'users' => [], 'permissions' => []]] + ($form->get('access') ?? []));
  $form->setThirdPartySetting('honeypot', 'honeypot', TRUE);
  $form->setThirdPartySetting('honeypot', 'time_restriction', TRUE);
  $form->setThirdPartySetting('hrflow', 'seed_version', 2);
  $form->save();
  $handlers = $form->getHandlers();
  if (!$handlers->has('notification')) {
    $handler = \Drupal::service('plugin.manager.webform.handler')->createInstance('email', [
      'id' => 'email', 'handler_id' => 'notification', 'label' => 'Notify the consulting team', 'status' => TRUE, 'weight' => 0,
      'settings' => [
        'to_mail' => '[site:mail]', 'from_mail' => '[site:mail]', 'from_name' => '[site:name]',
        'reply_to' => '[webform_submission:values:email:raw]',
        'subject' => 'Project inquiry: [webform_submission:values:full_name]',
        'body' => '_default', 'html' => FALSE,
      ],
    ]);
    $form->addWebformHandler($handler);
  }
}
\Drupal::configFactory()->getEditable('honeypot.settings')->set('time_limit', 3)->set('log', FALSE)->save();

/* ------------------------------------------------------------------------
 * 11. SEO: Metatag, Schema.org, Pathauto, Redirect, Simple XML Sitemap.
 * --------------------------------------------------------------------- */

hrflow_log('Configuring SEO');
$og_image = '[site:url]themes/custom/hrflow_uswds/images/hero-poster.jpg';
$metatags = [
  'global' => [
    'title' => '[current-page:title] | [site:name]',
    'description' => '[site:slogan]',
    'canonical_url' => '[current-page:url]',
    'og_site_name' => '[site:name]',
    'og_type' => 'website',
    'og_url' => '[current-page:url]',
    'og_title' => '[current-page:title]',
    'og_image' => $og_image,
    'twitter_cards_type' => 'summary_large_image',
  ],
  'front' => [
    'title' => '[site:name] | AI, Cloud and Drupal Engineering',
    'description' => 'HRFlow Technologies helps enterprises modernize with AI engineering, cloud and DevOps, Drupal and secure software development.',
    'canonical_url' => '[site:url]',
    'og_url' => '[site:url]',
    'og_title' => '[site:name]',
    'og_description' => 'Enterprise engineering for AI, cloud, Drupal and digital modernization.',
    'schema_organization_type' => 'Organization',
    'schema_organization_name' => '[site:name]',
    'schema_organization_url' => '[site:url]',
    'schema_organization_description' => '[site:slogan]',
    'schema_organization_same_as' => 'https://github.com/anisur-rahman',
    'schema_organization_logo' => '',
  ],
  'node' => [
    'title' => '[node:title] | [site:name]',
    'description' => '[node:field_seo_description]',
    'canonical_url' => '[node:url]',
    'og_type' => 'website',
    'og_url' => '[node:url]',
    'og_title' => '[node:title]',
    'og_description' => '[node:field_seo_description]',
    'og_updated_time' => '[node:changed:html_datetime]',
    'schema_web_page_type' => 'WebPage',
    'schema_web_page_name' => '[node:title]',
    'schema_web_page_description' => '[node:field_seo_description]',
    'schema_web_page_url' => '[node:url]',
  ],
  'node__insight' => [
    'og_type' => 'article',
    'article_published_time' => '[node:created:html_datetime]',
    'article_modified_time' => '[node:changed:html_datetime]',
    'schema_article_type' => 'Article',
    'schema_article_headline' => '[node:title]',
    'schema_article_description' => '[node:field_seo_description]',
    'schema_article_date_published' => '[node:created:html_datetime]',
    'schema_article_date_modified' => '[node:changed:html_datetime]',
    'schema_article_main_entity_of_page' => '[node:url]',
  ],
];
foreach ($metatags as $id => $tags) {
  $config = \Drupal::configFactory()->getEditable("metatag.metatag_defaults.$id");
  if ($config->isNew()) {
    $config->setData(['langcode' => 'en', 'status' => TRUE, 'dependencies' => [], 'id' => $id, 'label' => $id === 'node__insight' ? 'Content: Insight' : ucfirst($id), 'tags' => []]);
  }
  $config->set('tags', array_filter($tags) + ($config->get('tags') ?? []))->save();
}

foreach ([
  'hrflow_project' => ['Portfolio projects', 'project', '/portfolio/[node:title]'],
  'hrflow_insight' => ['Insights', 'insight', '/insights/[node:title]'],
  'hrflow_solution' => ['Solutions', 'solution', '/solutions/[node:title]'],
  'hrflow_service' => ['Services', 'service', '/services/[node:field_service_area:entity:name]/[node:title]'],
  'hrflow_page' => ['Pages', 'page', '/[node:title]'],
] as $id => [$label, $node_bundle, $pattern]) {
  if (!PathautoPattern::load($id)) {
    $entity = PathautoPattern::create(['id' => $id, 'label' => $label, 'type' => 'canonical_entities:node', 'pattern' => $pattern, 'weight' => 0]);
    $entity->addSelectionCondition(['id' => 'entity_bundle:node', 'bundles' => [$node_bundle => $node_bundle], 'negate' => FALSE, 'context_mapping' => ['node' => 'node']]);
    $entity->save();
  }
}

if (!\Drupal::entityTypeManager()->getStorage('redirect')->loadByProperties(['redirect_source__path' => 'home'])) {
  Redirect::create(['redirect_source' => 'home', 'redirect_redirect' => 'internal:/', 'status_code' => 301, 'language' => 'und'])->save();
}

$sitemap = \Drupal::service('simple_sitemap.entity_manager')->setVariants(['default']);
foreach (['landing' => 1.0, 'service' => 0.8, 'solution' => 0.7, 'project' => 0.7, 'insight' => 0.6, 'page' => 0.5] as $node_bundle => $priority) {
  $sitemap->setBundleSettings('node', $node_bundle, ['index' => TRUE, 'priority' => number_format($priority, 1), 'changefreq' => 'monthly', 'include_images' => FALSE]);
}
// Views pages are not entities, so they are listed as custom links.
\Drupal::service('router.builder')->rebuild();
\Drupal::service('simple_sitemap.custom_link_manager')->setVariants(['default'])->remove()->add('/', ['priority' => '1.0', 'changefreq' => 'weekly'])->add('/services', ['priority' => '0.8', 'changefreq' => 'monthly'])->add('/solutions', ['priority' => '0.6', 'changefreq' => 'monthly']);

hrflow_log('Seed complete');
