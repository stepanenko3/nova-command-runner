# Release Notes

## [5.0.0](#)
- Requires PHP 8.1+, supports Laravel Nova 4 and 5 on Laravel 12 and 13
- Security: the server only runs commands from the `commands` config, or custom commands of the types in `custom_commands`
- Security: `custom_commands` defaults to `['artisan']`; custom shell commands must be enabled explicitly
- Security: variables of bash commands are shell-escaped; select variables must match an option; only configured flags are added
- Security: command output is shown as text, not HTML
- Artisan commands run with `--no-interaction` (fixes `tinker` / psysh "Undefined constant STDIN")
- Optional variables (`'required' => false`)
- Select variables send the option key, not its label
- `run_by` falls back to "unknown" when the user has no name
- Dark mode follows Nova's theme instead of the OS setting
- Toolbar and empty-state icons render on Nova 5 (Heroicons v2 via `laravel-nova-ui`); Nova 4 keeps its own `Icon`
- Removed the `stepanenko3/laravel-helpers` dependency

## [4.4.0](#)
- Added `Stepanenko3\NovaCommandRunner\Traits\RunsArtisan`
- Update `run_by` assignment to use the `getArtisanRunByName` method

## [4.1.0](#)
- `Stepanenko3\NovaCommandRunner\CommandRunner` migrate to `Stepanenko3\NovaCommandRunner\CommandRunnerTool`

## [4.0.0](#)

- Compatible with Nova 4.0
- Drop compability with Nova 3
- Dark mode compatibility
- Responsive
- Use Nova Vue components
- Migrate to Vue 3 and Tailwind 3
- Bug fixes
