<?php

namespace Stepanenko3\NovaCommandRunner\Tests;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\NovaCommandRunner\Traits\RunsArtisan;

class CommandsControllerTest extends TestCase
{
    private const URL = '/nova-vendor/stepanenko3/nova-command-runner';

    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marker = sys_get_temp_dir() . '/nova-command-runner-' . uniqid() . '.txt';

        Artisan::command('test:echo {word}', function (string $word): void {
            $this->line('echo:' . $word);
        });

        Artisan::command('test:flags {--force} {--evil}', function (): void {
            $this->line('force:' . var_export($this->option('force'), true));
            $this->line('evil:' . var_export($this->option('evil'), true));
        });

        Artisan::command('test:interactive', function (): void {
            $this->line($this->input->isInteractive() ? 'interactive' : 'non-interactive');
        });

        Artisan::command('test:optional {first} {second?}', function (string $first, ?string $second = null): void {
            $this->line('first:' . $first . ' second:' . var_export($second, true));
        });

        Artisan::command('test:lines', function (): void {
            $this->line('<b>first</b>');
            $this->line('second');
        });

        config()->set('nova-command-runner.custom_commands', ['artisan']);
        config()->set('nova-command-runner.commands', [
            'Echo' => ['run' => 'test:echo {word}', 'group' => 'Test'],
            'Flags' => ['run' => 'test:flags', 'flags' => ['--force' => 'Force']],
            'Interactive' => ['run' => 'test:interactive'],
            'Lines' => ['run' => 'test:lines'],
            'Bash echo' => ['run' => 'echo {text}', 'command_type' => 'bash'],
            'Select' => [
                'run' => 'test:echo {key}',
                'variables' => [
                    ['label' => 'key', 'field' => 'select', 'options' => ['blog-cache' => 'Blog', 'app-cache' => 'App']],
                ],
            ],
            'Optional' => [
                'run' => 'test:optional {first} {second}',
                'variables' => [['label' => 'first'], ['label' => 'second', 'required' => false]],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->marker);

        parent::tearDown();
    }

    #[Test]
    public function it_lists_commands_with_required_flags_for_variables(): void
    {
        $response = $this->getJson(self::URL)->assertOk();

        $commands = collect($response->json('commands'))->keyBy('label');

        $this->assertTrue($commands['Echo']['variables']['word']['required']);
        $this->assertTrue($commands['Optional']['variables']['first']['required']);
        $this->assertFalse($commands['Optional']['variables']['second']['required']);
        $this->assertSame(['artisan' => 'Artisan Command'], $response->json('custom_commands'));
    }

    #[Test]
    public function it_runs_a_configured_artisan_command_with_variables(): void
    {
        $this->runCommand([
            'command' => 'test:echo {word}',
            'command_type' => 'artisan',
            'variables' => [['label' => 'word', 'value' => 'hello']],
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('history.0.run', 'test:echo hello')
            ->assertJsonPath('history.0.group', 'Test');
    }

    #[Test]
    public function it_runs_commands_with_an_empty_optional_variable(): void
    {
        $result = $this->runCommand([
            'command' => 'test:optional {first} {second}',
            'command_type' => 'artisan',
            'variables' => [['label' => 'first', 'value' => 'x'], ['label' => 'second', 'value' => '']],
        ])->assertOk()->assertJsonPath('status', 'success')->json('result');

        $this->assertStringContainsString('first:x second:NULL', $result);
    }

    #[Test]
    public function it_returns_plain_text_output_instead_of_html(): void
    {
        $result = $this->runCommand(['command' => 'test:lines', 'command_type' => 'artisan'])
            ->assertOk()
            ->json('result');

        $this->assertStringContainsString("<b>first</b>\nsecond", $result);
        $this->assertStringNotContainsString('<br', $result);
    }

    #[Test]
    public function it_rejects_custom_bash_commands_that_are_not_enabled(): void
    {
        $this->runCommand(['command' => 'touch ' . $this->marker, 'command_type' => 'bash'])
            ->assertForbidden();

        $this->assertFileDoesNotExist($this->marker);
    }

    #[Test]
    public function it_rejects_unknown_command_types(): void
    {
        $this->runCommand(['command' => 'test:echo custom', 'command_type' => 'python'])
            ->assertForbidden();
    }

    #[Test]
    public function it_rejects_all_custom_commands_when_disabled(): void
    {
        config()->set('nova-command-runner.custom_commands', []);

        $this->runCommand(['command' => 'test:echo custom', 'command_type' => 'artisan'])
            ->assertForbidden();
    }

    #[Test]
    public function it_runs_custom_artisan_commands_when_enabled(): void
    {
        $this->runCommand(['command' => 'test:echo custom', 'command_type' => 'artisan'])
            ->assertOk()
            ->assertJsonPath('status', 'success');
    }

    #[Test]
    public function it_uses_the_configured_type_not_the_one_sent_by_the_browser(): void
    {
        $result = $this->runCommand([
            'command' => 'test:echo {word}',
            'command_type' => 'bash',
            'variables' => [['label' => 'word', 'value' => 'x']],
        ])->assertOk()->json('history.0');

        $this->assertSame('artisan', $result['type']);
    }

    #[Test]
    public function it_escapes_variables_of_bash_commands(): void
    {
        $payload = 'hi; touch ' . $this->marker . ' $(touch ' . $this->marker . ')';

        $result = $this->runCommand([
            'command' => 'echo {text}',
            'command_type' => 'bash',
            'variables' => [['label' => 'text', 'value' => $payload]],
        ])->assertOk()->assertJsonPath('status', 'success')->json('result');

        $this->assertFileDoesNotExist($this->marker);
        $this->assertStringContainsString($payload, $result);
    }

    #[Test]
    public function it_only_appends_configured_flags(): void
    {
        $result = $this->runCommand([
            'command' => 'test:flags',
            'command_type' => 'artisan',
            'flags' => [
                ['flag' => '--force', 'selected' => 1],
                ['flag' => '--evil', 'selected' => 1],
            ],
        ])->assertOk()->json('result');

        $this->assertStringContainsString('force:true', $result);
        $this->assertStringContainsString('evil:false', $result);
    }

    #[Test]
    public function it_validates_select_variables_against_their_options(): void
    {
        $this->runCommand([
            'command' => 'test:echo {key}',
            'command_type' => 'artisan',
            'variables' => [['label' => 'key', 'value' => 'something-else']],
        ])->assertStatus(422);

        $this->runCommand([
            'command' => 'test:echo {key}',
            'command_type' => 'artisan',
            'variables' => [['label' => 'key', 'value' => 'blog-cache']],
        ])->assertOk()->assertJsonPath('history.0.run', 'test:echo blog-cache');
    }

    #[Test]
    public function it_runs_artisan_commands_without_interaction(): void
    {
        $this->runCommand(['command' => 'test:interactive', 'command_type' => 'artisan'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('history.0.run', 'test:interactive');

        $this->assertStringContainsString(
            'non-interactive',
            $this->getJson(self::URL)->json('history.0.result'),
        );
    }

    #[Test]
    public function it_can_always_clear_the_history(): void
    {
        config()->set('nova-command-runner.custom_commands', []);

        $this->runCommand(['command' => 'cache:forget nova-command-runner-history', 'command_type' => 'artisan'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'history');
    }

    #[Test]
    public function it_falls_back_to_unknown_when_the_user_has_no_name(): void
    {
        $user = new class () extends User {
            use RunsArtisan;
        };
        $user->forceFill(['id' => 1, 'name' => null]);

        $this->actingAs($user)
            ->runCommand(['command' => 'test:interactive', 'command_type' => 'artisan'])
            ->assertOk()
            ->assertJsonPath('history.0.run_by', 'unknown');
    }

    #[Test]
    public function it_respects_can_see_on_the_tool(): void
    {
        $this->tool->canSee(fn () => false);

        $this->getJson(self::URL)->assertForbidden();
        $this->runCommand(['command' => 'test:interactive', 'command_type' => 'artisan'])->assertForbidden();
    }

    private function runCommand(array $command)
    {
        return $this->postJson(self::URL . '/run', ['command' => $command]);
    }
}
