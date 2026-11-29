<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\AuthGroups;
use Config\Rbac;

/**
 * @internal
 */
final class RbacConfigTest extends CIUnitTestCase
{
    public function testGuideUsesModuleActionScope(): void
    {
        $permissions = config(Rbac::class)->permissions;

        $this->assertNotSame([], $permissions);

        foreach ($permissions as $permission) {
            $this->assertSame(3, count(explode('.', $permission)), $permission);
        }
    }

    public function testTemplateCoversEveryRole(): void
    {
        $this->assertSame(array_keys(config(AuthGroups::class)->groups), array_keys(config(Rbac::class)->matrix));
    }
}
