<?php

declare(strict_types=1);

namespace Drupal\Tests\eic_search\Kernel;

use Drupal\eic_search\Search\DocumentProcessor\ProcessorResource;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the link that a resource card in the search index carries (#39).
 *
 * The link is stored in Solr when the resource is indexed, so it must not hold
 * the host of whatever process did the indexing (Drush has a fixed one): it is
 * root-relative and resolves on the site the visitor is on.
 */
#[Group('eic_search')]
#[RunTestsInSeparateProcesses]
class ProcessorResourceFileUrlTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file'];

  /**
   * {@inheritdoc}
   */
  protected function bootEnvironment(): void {
    parent::bootEnvironment();
    // Set before the container is built, so the private:// wrapper is there.
    $this->setSetting('file_private_path', $this->siteDirectory . '/private');
  }

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
  }

  /**
   * The URL the processor stores for a file.
   */
  protected function urlOf(FileInterface $file): string {
    $processor = new class($this->container->get('file_url_generator')) extends ProcessorResource {

      public function urlOf(FileInterface $file): string {
        return $this->fileUrl($file);
      }

    };

    return $processor->urlOf($file);
  }

  public function testPrivateFileLinksToTheDownloadOnTheCurrentSite(): void {
    $file = File::create(['uri' => 'private://resources/demo-6.pdf', 'filename' => 'demo-6.pdf']);

    $this->assertSame('/system/files/resources/demo-6.pdf', $this->urlOf($file));
  }

  public function testLinkHoldsNoHostName(): void {
    $file = File::create(['uri' => 'private://2026-08/A-Few-More-BRICS-in-The-Wall.pdf', 'filename' => 'A-Few-More-BRICS-in-The-Wall.pdf']);

    $this->assertStringStartsWith('/', $this->urlOf($file));
    $this->assertStringNotContainsString('://', $this->urlOf($file));
  }

}
