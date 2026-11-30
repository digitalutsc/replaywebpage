<?php

namespace Drupal\Tests\replaywebpage\Functional;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;

/**
 * Shared setup for the ReplayWebPage browser tests.
 *
 * Sets up the way the README describes: the Web Archive media type's file
 * field uses the ReplayWebPage formatter, and an "archive" content type
 * shows its web archive media with the rendered entity formatter.
 */
abstract class ReplayWebPageTestBase extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'replaywebpage',
    'media',
    'file',
    'field',
    'link',
    'node',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->setFormatterSettings([]);

    NodeType::create(['type' => 'archive', 'name' => 'Archive'])->save();
    FieldConfig::create([
      'field_name' => 'field_web_archive',
      'entity_type' => 'node',
      'bundle' => 'archive',
      'label' => 'Web archive',
      'settings' => [
        'handler' => 'default:media',
        'handler_settings' => ['target_bundles' => ['web_archive' => 'web_archive']],
      ],
    ])->save();
    $this->container->get('entity_display.repository')
      ->getViewDisplay('node', 'archive')
      ->setComponent('field_web_archive', ['type' => 'entity_reference_entity_view'])
      ->save();

    $this->grantAnonymous(['view media']);
  }

  /**
   * Uses the ReplayWebPage formatter on the web archive file field.
   *
   * @param array $settings
   *   The formatter settings; missing ones get their defaults.
   */
  protected function setFormatterSettings(array $settings): void {
    $this->container->get('entity_display.repository')
      ->getViewDisplay('media', 'web_archive')
      ->setComponent('field_media_file', [
        'type' => 'replaywebpage_formatter',
        'settings' => $settings,
      ])
      ->save();
  }

  /**
   * Grants permissions to anonymous users.
   *
   * @param string[] $permissions
   *   The permissions.
   */
  protected function grantAnonymous(array $permissions): void {
    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    foreach ($permissions as $permission) {
      $role->grantPermission($permission);
    }
    $role->save();
  }

  /**
   * Revokes permissions from anonymous users.
   *
   * @param string[] $permissions
   *   The permissions.
   */
  protected function revokeAnonymous(array $permissions): void {
    $role = Role::load(RoleInterface::ANONYMOUS_ID);
    foreach ($permissions as $permission) {
      $role->revokePermission($permission);
    }
    $role->save();
  }

  /**
   * Creates a web archive file in public:// and its file entity.
   *
   * @param string $filename
   *   The file name.
   *
   * @return \Drupal\file\FileInterface
   *   The saved, permanent file entity.
   */
  protected function createArchiveFile(string $filename = 'wikipedia.wacz'): FileInterface {
    $source = $this->container->get('extension.list.module')
      ->getPath('replaywebpage') . '/tests/files/wikipedia.wacz';
    $file_system = $this->container->get('file_system');
    copy($source, $file_system->realpath('public://') . '/' . $filename);
    $file = File::create([
      'uri' => 'public://' . $filename,
      'filename' => $filename,
    ]);
    $file->setPermanent();
    $file->save();
    return $file;
  }

  /**
   * Creates a published web archive media entity.
   *
   * @param \Drupal\file\FileInterface|null $file
   *   The archive file, or NULL for none.
   * @param string|null $base_url
   *   The base URL, or NULL for none.
   * @param string $name
   *   The media name.
   *
   * @return \Drupal\media\MediaInterface
   *   The saved media entity.
   */
  protected function createWebArchive(?FileInterface $file, ?string $base_url = NULL, string $name = 'Archive'): MediaInterface {
    $values = [
      'bundle' => 'web_archive',
      'name' => $name,
      'status' => 1,
    ];
    if ($file) {
      $values['field_media_file'] = ['target_id' => $file->id()];
    }
    if ($base_url !== NULL) {
      $values['field_base_url'] = ['uri' => $base_url];
    }
    $media = Media::create($values);
    $media->save();
    return $media;
  }

  /**
   * Creates a published archive node referencing web archive media.
   *
   * @param \Drupal\media\MediaInterface[] $media
   *   The media entities, in field order.
   * @param string $field_name
   *   The media reference field.
   *
   * @return \Drupal\node\NodeInterface
   *   The saved node.
   */
  protected function createArchiveNode(array $media, string $field_name = 'field_web_archive'): NodeInterface {
    $items = [];
    foreach ($media as $item) {
      $items[] = ['target_id' => $item->id()];
    }
    $node = Node::create([
      'type' => 'archive',
      'title' => 'Archive page',
      'status' => NodeInterface::PUBLISHED,
      $field_name => $items,
    ]);
    $node->save();
    return $node;
  }

  /**
   * Adds a multi-value web archive media reference field to archive nodes.
   *
   * @param string $field_name
   *   The field name.
   */
  protected function addMultipleArchiveField(string $field_name): void {
    FieldStorageConfig::create([
      'field_name' => $field_name,
      'entity_type' => 'node',
      'type' => 'entity_reference',
      'cardinality' => -1,
      'settings' => ['target_type' => 'media'],
    ])->save();
    FieldConfig::create([
      'field_name' => $field_name,
      'entity_type' => 'node',
      'bundle' => 'archive',
      'label' => 'Web archives',
      'settings' => [
        'handler' => 'default:media',
        'handler_settings' => ['target_bundles' => ['web_archive' => 'web_archive']],
      ],
    ])->save();
    $this->container->get('entity_display.repository')
      ->getViewDisplay('node', 'archive')
      ->setComponent($field_name, ['type' => 'entity_reference_entity_view'])
      ->save();
  }

}
