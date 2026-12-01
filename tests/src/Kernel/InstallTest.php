<?php

namespace Drupal\Tests\replaywebpage\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\MediaType;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module and its configuration.
 *
 * @group replaywebpage
 */
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Uninstalling a module deletes its rows from users_data.
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Tests installing the module with only its declared dependencies.
   */
  public function testInstall() {
    $this->container->get('module_installer')->install(['replaywebpage']);

    $media_type = MediaType::load('web_archive');
    $this->assertNotNull($media_type);
    $this->assertSame('Web Archive', $media_type->label());
    $this->assertSame('file', $media_type->getSource()->getPluginId());
    $this->assertSame('field_media_file', $media_type->getSource()->getConfiguration()['source_field']);

    $file_field = FieldConfig::loadByName('media', 'web_archive', 'field_media_file');
    $this->assertNotNull($file_field);
    $this->assertSame('warc wacz har wbn', $file_field->getSetting('file_extensions'));
    $this->assertTrue($file_field->isRequired());

    $base_url = FieldConfig::loadByName('media', 'web_archive', 'field_base_url');
    $this->assertNotNull($base_url);
    $this->assertSame('link', $base_url->getType());
    // External links only, without a link text.
    $this->assertEquals(16, $base_url->getSetting('link_type'));
    $this->assertEquals(0, $base_url->getSetting('title'));

    $node_field = FieldStorageConfig::loadByName('node', 'field_web_archive');
    $this->assertNotNull($node_field);
    $this->assertSame('media', $node_field->getSetting('target_type'));

    $display = EntityViewDisplay::load('media.web_archive.default');
    $this->assertNotNull($display);
    $this->assertNotNull($display->getComponent('field_media_file'));

    $formatters = $this->container->get('plugin.manager.field.formatter')
      ->getDefinitions();
    $this->assertArrayHasKey('replaywebpage_formatter', $formatters);
    $this->assertContains('file', $formatters['replaywebpage_formatter']['field_types']);
  }

  /**
   * Tests uninstalling the module while a display uses its formatter.
   */
  public function testUninstall() {
    $this->container->get('module_installer')->install(['replaywebpage']);
    EntityViewDisplay::load('media.web_archive.default')
      ->setComponent('field_media_file', [
        'type' => 'replaywebpage_formatter',
        'settings' => ['max_width' => 800, 'max_height' => 400, 'no_sandbox' => TRUE],
      ])
      ->save();

    $this->container->get('module_installer')->uninstall(['replaywebpage']);
    $this->assertFalse($this->container->get('module_handler')->moduleExists('replaywebpage'));
    $display = EntityViewDisplay::load('media.web_archive.default');
    $component = $display ? $display->getComponent('field_media_file') : NULL;
    $this->assertTrue(!$component || $component['type'] !== 'replaywebpage_formatter');
  }

}
