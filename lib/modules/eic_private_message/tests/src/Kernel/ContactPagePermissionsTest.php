<?php

declare(strict_types=1);

namespace Drupal\Tests\eic_private_message\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Yaml\Yaml;

/**
 * Tests that no role is given the two contact page permissions.
 *
 * "Access contact user page" and "Access contact group users page" open
 * /user/{user}/contact and /group/{group}/contact. No role is to hold them. The
 * roles are read as they are exported to config/sync, which is what is
 * deployed. (The built-in administrator role passes every check by itself.)
 */
#[Group('eic_private_message')]
#[RunTestsInSeparateProcesses]
class ContactPagePermissionsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system'];

  public function testNoRoleHoldsTheContactPagePermissions(): void {
    $held = [];
    foreach (glob(DRUPAL_ROOT . '/../config/sync/user.role.*.yml') as $file) {
      $role = Yaml::parseFile($file);
      foreach (['access contact user page', 'access contact group users page'] as $permission) {
        if (in_array($permission, $role['permissions'], TRUE)) {
          $held[] = $role['id'] . ': ' . $permission;
        }
      }
    }

    $this->assertSame([], $held);
  }

}
