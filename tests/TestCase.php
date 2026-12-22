<?php

namespace Stepanenko3\NovaCommandRunner\Tests;

use Laravel\Nova\Nova;
use Orchestra\Testbench\TestCase as Orchestra;
use Stepanenko3\NovaCommandRunner\CommandRunnerTool;
use Stepanenko3\NovaCommandRunner\ToolServiceProvider;

abstract class TestCase extends Orchestra
{
    protected CommandRunnerTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        Nova::flush();
        Nova::tools([$this->tool = new CommandRunnerTool()]);
    }

    protected function getPackageProviders($app): array
    {
        return [ToolServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // Laravel Nova is not installed in tests: tests/Fixtures/nova-stub stands in
        // for the few Nova classes this package uses. Its "nova" middleware group is empty.
        $app['router']->middlewareGroup('nova', []);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
    }
}
