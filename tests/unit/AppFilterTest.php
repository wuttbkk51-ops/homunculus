<?php

declare(strict_types=1);

use App\Filters\AppFilter;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AppFilterTest extends CIUnitTestCase
{
    /**
     * @dataProvider moduleProvider
     */
    public function testModuleFromPath(string $path, string $method, string $expected): void
    {
        $this->assertSame($expected, AppFilter::moduleFromPath($path, $method));
    }

    public static function moduleProvider(): array
    {
        return [
            'tenant index'   => ['/team', 'GET', 'team'],
            'tenant action'  => ['/team/invite', 'POST', 'team'],
            'platform index' => ['/platform/admins', 'GET', 'admins'],
            'platform action' => ['/platform/admins/invite', 'POST', 'admins'],
            'dashboard'      => ['/dashboard', 'GET', 'dashboard'],
            'admin shortcut' => ['/admin', 'GET', 'dashboard'],
            'new controller' => ['/users', 'POST', 'users'],
        ];
    }
}
