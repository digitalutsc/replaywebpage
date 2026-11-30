<?php

namespace Drupal\Tests\replaywebpage\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the /replay/sw.js and /replay/index.html routes.
 *
 * @group replaywebpage
 */
#[RunTestsInSeparateProcesses]
class JsWorkerControllerTest extends ReplayWebPageTestBase {

  /**
   * Tests the service worker script.
   */
  public function testServiceWorker() {
    $this->drupalGet('replay/sw.js');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderContains('Content-Type', 'text/javascript');
    $this->assertSame(
      'importScripts("https://cdn.jsdelivr.net/npm/replaywebpage@1.8.13/sw.js");',
      $this->getSession()->getPage()->getContent()
    );
  }

  /**
   * Tests the player page served while the service worker starts.
   */
  public function testIndex() {
    $this->drupalGet('replay/index.html');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseHeaderContains('Content-Type', 'text/html');
    $this->assertSession()->titleEquals('ReplayWeb.page');
    $this->assertSession()->elementExists('css', 'body > replay-app-main');
    $this->assertSession()->elementExists('css', 'head > script[src="./ui.js"]');
  }

  /**
   * Tests that both routes need the "access content" permission.
   */
  public function testAccess() {
    $this->revokeAnonymous(['access content']);
    $this->drupalGet('replay/sw.js');
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalGet('replay/index.html');
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalLogin($this->drupalCreateUser(['access content']));
    $this->drupalGet('replay/sw.js');
    $this->assertSession()->statusCodeEquals(200);
    $this->drupalGet('replay/index.html');
    $this->assertSession()->statusCodeEquals(200);
  }

}
