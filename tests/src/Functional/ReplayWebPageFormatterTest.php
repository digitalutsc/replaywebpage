<?php

namespace Drupal\Tests\replaywebpage\Functional;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\FileInterface;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the markup of the ReplayWebPage field formatter.
 *
 * @group replaywebpage
 */
#[RunTestsInSeparateProcesses]
class ReplayWebPageFormatterTest extends ReplayWebPageTestBase {

  /**
   * Tests the player element and its attributes with default settings.
   */
  public function testPlayerMarkup() {
    $file = $this->createArchiveFile();
    $media = $this->createWebArchive($file, 'https://en.wikipedia.org/wiki/Pok%C3%A9mon');
    $node = $this->createArchiveNode([$media]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementsCount('css', 'replay-web-page', 1);
    $player = $this->assertSession()->elementExists('css', 'replay-web-page');
    $this->assertSame($this->fileUrl($file), $player->getAttribute('source'));
    $this->assertSame($this->baseUrl . '/replay/', $player->getAttribute('replaybase'));
    $this->assertSame('https://en.wikipedia.org/wiki/Pok%C3%A9mon', $player->getAttribute('url'));
    $this->assertSame('false', $player->getAttribute('nosandbox'));
    // Defaults: full width, 600 pixels high.
    $wrapper = $this->assertSession()->elementExists('css', 'div.wrapper-class');
    $this->assertSame('height: 600px; width: 100%;', $this->normalizeStyle($wrapper->getAttribute('style')));
    $this->assertSession()->elementExists('css', 'div.wrapper-class > replay-web-page');
    $this->assertSession()->responseContains('https://cdn.jsdelivr.net/npm/replaywebpage@1.8.14/ui.js');
  }

  /**
   * Tests that the formatter settings reach the markup.
   */
  public function testSettingsInMarkup() {
    $this->setFormatterSettings([
      'max_width' => 640,
      'max_height' => 0,
      'no_sandbox' => TRUE,
    ]);
    $node = $this->createArchiveNode([
      $this->createWebArchive($this->createArchiveFile(), 'https://example.com/'),
    ]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $wrapper = $this->assertSession()->elementExists('css', 'div.wrapper-class');
    $this->assertSame('height: 100%; width: 640px;', $this->normalizeStyle($wrapper->getAttribute('style')));
    $player = $this->assertSession()->elementExists('css', 'replay-web-page');
    $this->assertSame('true', $player->getAttribute('nosandbox'));

    $this->setFormatterSettings(['max_width' => 0, 'max_height' => 450]);
    $this->drupalGet($node->toUrl());
    $wrapper = $this->assertSession()->elementExists('css', 'div.wrapper-class');
    $this->assertSame('height: 450px; width: 100%;', $this->normalizeStyle($wrapper->getAttribute('style')));
    $player = $this->assertSession()->elementExists('css', 'replay-web-page');
    $this->assertSame('false', $player->getAttribute('nosandbox'));
  }

  /**
   * Tests a web archive without a base URL: the player gets an empty URL.
   */
  public function testWithoutBaseUrl() {
    $file = $this->createArchiveFile();
    $node = $this->createArchiveNode([$this->createWebArchive($file)]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $player = $this->assertSession()->elementExists('css', 'replay-web-page');
    $this->assertSame($this->fileUrl($file), $player->getAttribute('source'));
    $this->assertSame('', $player->getAttribute('url'));
  }

  /**
   * Tests several web archives on one page: one player each.
   */
  public function testMultipleArchives() {
    $this->addMultipleArchiveField('field_web_archives');
    $first = $this->createArchiveFile('first.wacz');
    $second = $this->createArchiveFile('second.wacz');
    $node = $this->createArchiveNode([
      $this->createWebArchive($first, 'https://example.com/first', 'First'),
      $this->createWebArchive($second, 'https://example.com/second', 'Second'),
    ], 'field_web_archives');

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $players = $this->getSession()->getPage()->findAll('css', 'replay-web-page');
    $this->assertCount(2, $players);
    $this->assertSame($this->fileUrl($first), $players[0]->getAttribute('source'));
    $this->assertSame('https://example.com/first', $players[0]->getAttribute('url'));
    $this->assertSame($this->fileUrl($second), $players[1]->getAttribute('source'));
    $this->assertSame('https://example.com/second', $players[1]->getAttribute('url'));
  }

  /**
   * Tests that the base URL and file name are output as attribute values.
   *
   * Editors set the base URL and upload the file, so neither may close the
   * attribute and add markup to the page.
   */
  public function testValuesAreEscaped() {
    $base_url = 'https://example.com/?q="><script>alert(document.domain)</script>';
    $file = $this->createArchiveFile('a"b<i>c\'d.wacz');
    $node = $this->createArchiveNode([$this->createWebArchive($file, $base_url)]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseNotContains('<script>alert(document.domain)</script>');
    $this->assertSession()->elementNotExists('css', 'div.wrapper-class script');
    $this->assertSession()->elementNotExists('css', 'div.wrapper-class i');
    $player = $this->assertSession()->elementExists('css', 'replay-web-page');
    $this->assertSame($base_url, $player->getAttribute('url'));
    $this->assertSame($this->fileUrl($file), $player->getAttribute('source'));
  }

  /**
   * Tests a web archive whose file is missing on disk: the player still shows.
   */
  public function testFileMissingOnDisk() {
    $file = $this->createArchiveFile();
    unlink($this->container->get('file_system')->realpath($file->getFileUri()));
    $node = $this->createArchiveNode([$this->createWebArchive($file)]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $player = $this->assertSession()->elementExists('css', 'replay-web-page');
    $this->assertSame($this->fileUrl($file), $player->getAttribute('source'));
  }

  /**
   * Tests a web archive whose file entity was deleted: no player, no error.
   */
  public function testDeletedFile() {
    $file = $this->createArchiveFile();
    $media = $this->createWebArchive($file, 'https://example.com/');
    $file->delete();
    $node = $this->createArchiveNode([$media]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Archive page');
    $this->assertSession()->elementNotExists('css', 'replay-web-page');
  }

  /**
   * Tests a web archive without a file: no player, no error.
   */
  public function testEmptyFileField() {
    $media = $this->createWebArchive(NULL, 'https://example.com/');
    $node = $this->createArchiveNode([$media]);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Archive page');
    $this->assertSession()->elementNotExists('css', 'replay-web-page');
  }

  /**
   * Tests the formatter on a file field of content that is not media.
   *
   * The formatter is offered for every file field. Content with fields named
   * like the web archive media type's must not break the page.
   */
  public function testNonMediaEntity() {
    NodeType::create(['type' => 'document', 'name' => 'Document'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_media_file',
      'entity_type' => 'node',
      'type' => 'file',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_media_file',
      'entity_type' => 'node',
      'bundle' => 'document',
      'label' => 'File',
      'settings' => ['file_extensions' => 'wacz'],
    ])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_base_url',
      'entity_type' => 'node',
      'type' => 'link',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_base_url',
      'entity_type' => 'node',
      'bundle' => 'document',
      'label' => 'Base URL',
    ])->save();
    $this->container->get('entity_display.repository')
      ->getViewDisplay('node', 'document')
      ->setComponent('field_media_file', ['type' => 'replaywebpage_formatter'])
      ->save();
    $file = $this->createArchiveFile();
    $node = Node::create([
      'type' => 'document',
      'title' => 'Document page',
      'status' => NodeInterface::PUBLISHED,
      'field_media_file' => ['target_id' => $file->id(), 'display' => 1],
      'field_base_url' => ['uri' => 'https://example.com/'],
    ]);
    $node->save();

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Document page');
    $this->assertSession()->elementNotExists('css', 'replay-web-page');
  }

  /**
   * Returns the absolute URL the formatter gives the player for a file.
   *
   * @param \Drupal\file\FileInterface $file
   *   The file.
   *
   * @return string
   *   The URL.
   */
  protected function fileUrl(FileInterface $file): string {
    return $this->container->get('file_url_generator')
      ->generateAbsoluteString($file->getFileUri());
  }

  /**
   * Collapses the whitespace in a style attribute.
   *
   * @param string|null $style
   *   The style attribute.
   *
   * @return string
   *   The style with single spaces and no leading or trailing space.
   */
  protected function normalizeStyle(?string $style): string {
    return trim(preg_replace('/\s+/', ' ', (string) $style));
  }

}
