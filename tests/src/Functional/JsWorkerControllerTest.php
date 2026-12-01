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
   * Tests that the Redirect module's route normalizer leaves both routes alone.
   *
   * A browser refuses to register a service worker whose script is behind a
   * redirect. Behind nginx rules that add ?q=<path> (isle-buildkit's
   * drupal.defaults.conf for .js files), the normalizer redirected
   * /replay/sw.js to a URL with that query, so the player never loaded.
   */
  public function testRoutesOptOutOfRouteNormalizer() {
    $provider = \Drupal::service('router.route_provider');
    foreach (['replaywebpage.sw', 'replaywebpage.index'] as $name) {
      $this->assertTrue($provider->getRouteByName($name)->getDefault('_disable_route_normalizer'), $name);
    }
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
