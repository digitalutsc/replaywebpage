<?php

namespace Drupal\Tests\replaywebpage\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the ReplayWebPage formatter settings on the Manage display form.
 *
 * @group replaywebpage
 */
#[RunTestsInSeparateProcesses]
class ReplayWebPageSettingsFormTest extends ReplayWebPageTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['field_ui'];

  /**
   * The Manage display form of the web archive media type.
   */
  const DISPLAY_PATH = 'admin/structure/media/manage/web_archive/display/default';

  /**
   * The name prefix of the formatter settings form elements.
   */
  const SETTINGS = 'fields[field_media_file][settings_edit_form][settings]';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalLogin($this->drupalCreateUser([
      'administer media display',
      'administer media types',
    ]));
  }

  /**
   * Tests the settings form with the default settings.
   */
  public function testDefaultSettings() {
    $this->openSettings();
    $this->assertSession()->fieldValueEquals(self::SETTINGS . '[max_width]', '0');
    $this->assertSession()->fieldValueEquals(self::SETTINGS . '[max_height]', '600');
    $this->assertSession()->checkboxNotChecked(self::SETTINGS . '[no_sandbox]');
  }

  /**
   * Tests that the form shows the saved settings.
   */
  public function testFormShowsSavedSettings() {
    $this->setFormatterSettings([
      'max_width' => 800,
      'max_height' => 400,
      'no_sandbox' => TRUE,
    ]);
    $this->openSettings();
    $this->assertSession()->fieldValueEquals(self::SETTINGS . '[max_width]', '800');
    $this->assertSession()->fieldValueEquals(self::SETTINGS . '[max_height]', '400');
    $this->assertSession()->checkboxChecked(self::SETTINGS . '[no_sandbox]');
  }

  /**
   * Tests saving the settings through the form.
   */
  public function testSaveSettings() {
    $this->openSettings();
    $this->submitForm([
      self::SETTINGS . '[max_width]' => '1024',
      self::SETTINGS . '[max_height]' => '768',
      self::SETTINGS . '[no_sandbox]' => TRUE,
    ], 'Update');
    $this->submitForm([], 'Save');
    $this->assertSession()->pageTextContains('Your settings have been saved.');

    $component = $this->container->get('entity_display.repository')
      ->getViewDisplay('media', 'web_archive')
      ->getComponent('field_media_file');
    $this->assertSame('replaywebpage_formatter', $component['type']);
    $this->assertEquals(1024, $component['settings']['max_width']);
    $this->assertEquals(768, $component['settings']['max_height']);
    $this->assertTrue((bool) $component['settings']['no_sandbox']);

    // Editing another setting keeps "No sandbox".
    $this->openSettings();
    $this->assertSession()->checkboxChecked(self::SETTINGS . '[no_sandbox]');
    $this->submitForm([self::SETTINGS . '[max_height]' => '500'], 'Update');
    $this->submitForm([], 'Save');
    $component = $this->container->get('entity_display.repository')
      ->getViewDisplay('media', 'web_archive')
      ->getComponent('field_media_file');
    $this->assertEquals(500, $component['settings']['max_height']);
    $this->assertTrue((bool) $component['settings']['no_sandbox']);
  }

  /**
   * Tests that the formatter settings reject negative sizes.
   */
  public function testNegativeSizeRejected() {
    $this->openSettings();
    $this->submitForm([self::SETTINGS . '[max_height]' => '-5'], 'Update');
    $this->assertSession()->pageTextContains('Maximum height must be higher than or equal to 0.');
  }

  /**
   * Opens the formatter settings of the web archive file field.
   */
  protected function openSettings(): void {
    $this->drupalGet(self::DISPLAY_PATH);
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([], 'field_media_file_settings_edit');
    $this->assertSession()->fieldExists(self::SETTINGS . '[max_width]');
  }

}
