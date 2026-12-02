<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

class DemoRouteArchitectureTest extends TestCase
{
    public function test_no_demo_named_routes_or_placeholder_form_actions_remain(): void
    {
        foreach (array_keys($this->app['router']->getRoutes()->getRoutesByName()) as $name) {
            self::assertFalse(str_starts_with($name, 'demo.'), "Demo route [{$name}] must be replaced by an application route.");
        }

        $files = app(Filesystem::class)->allFiles(resource_path('views'));
        foreach ($files as $file) {
            $source = file_get_contents($file->getPathname());
            self::assertDoesNotMatchRegularExpression('/<form\\b[^>]*\\baction\\s*=\\s*["\\\']\\s*#/i', $source, $file->getRelativePathname());
            self::assertStringNotContainsString("config('demo.", $source, $file->getRelativePathname());
        }

        self::assertFileDoesNotExist(config_path('demo.php'));
    }
}
