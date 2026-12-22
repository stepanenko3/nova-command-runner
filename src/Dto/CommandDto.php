<?php

namespace Stepanenko3\NovaCommandRunner\Dto;

use Illuminate\Http\Request;
use InvalidArgumentException;
use Stepanenko3\NovaCommandRunner\CommandService;

class CommandDto
{
    private string $raw_command;

    private array $variables = [];

    private array $flags = [];

    private string $parsed_command;

    private string $type;

    private ?string $group;

    private ?int $output_size;

    private ?int $timeout;

    /**
     * @deprecated Trusts the command, type and options sent by the browser.
     *             Use createFromConfig() or createCustom() instead.
     */
    public static function createFromRequest(
        Request $request,
    ): self {
        $command = new self();
        $command->setRawCommand($request->input('command.command'));
        $command->setParsedCommand($request->input('command.command'));
        $command->setGroup($request->input('command.group'));
        $command->setOutputSize($request->input('command.output_size'));
        $command->setTimeout($request->input('command.timeout'));

        // Build command by replacing variables
        $variables = $request->input('command.variables');
        if (is_array($variables)) {
            foreach ($variables as $variable) {
                if (isset($variable['label'], $variable['value'])) {
                    $value = $variable['value'];
                    if (!empty($value) && (str_contains($value, '"') || str_contains($value, ' '))) {
                        $value = '"' . str_replace('"', '\"', $value) . '"';
                    }

                    if (str_contains($variable['label'], '--')) {
                        $variableName = explode('=', $variable['label'])[0];
                        $command->setParsedCommand(
                            str_replace('{' . $variable['label'] . '}', $variableName . '=' . $value, $command->getParsedCommand())
                        );
                    } else {
                        $command->setParsedCommand(
                            str_replace('{' . $variable['label'] . '}', $value, $command->getParsedCommand())
                        );
                    }
                }
            }
        }

        // Build command by adding optional flags
        $flags = $request->input('command.flags');
        if (is_array($flags)) {
            foreach ($flags as $flag) {
                if (isset($flag['selected'], $flag['flag'])   && $flag['selected']) {
                    $command->setParsedCommand($command->getParsedCommand() . ' ' . $flag['flag']);
                }
            }
        }

        $command->setType($request->input('command.command_type'));

        return $command;
    }

    /**
     * Build a command from its definition in the `commands` config array.
     * Only placeholders and flags that are defined in the config are applied,
     * so the request cannot change what is executed.
     */
    public static function createFromConfig(
        array $config,
        array $variables = [],
        array $flags = [],
    ): self {
        $type = ($config['command_type'] ?? null) === CommandService::$TYPE_BASH
            ? CommandService::$TYPE_BASH
            : CommandService::$TYPE_ARTISAN;

        $command = new self();
        $command->setType($type);
        $command->setRawCommand($config['run']);
        $command->setParsedCommand($config['run']);
        $command->setGroup($config['group'] ?? null);
        $command->setOutputSize(isset($config['output_size']) ? (int) $config['output_size'] : null);
        $command->setTimeout(isset($config['timeout']) ? (int) $config['timeout'] : null);

        $definitions = collect($config['variables'] ?? [])
            ->filter(fn ($variable) => is_array($variable) && isset($variable['label']))
            ->keyBy('label');

        $values = collect($variables)
            ->filter(fn ($variable) => is_array($variable) && isset($variable['label']))
            ->mapWithKeys(fn ($variable) => [(string) $variable['label'] => (string) ($variable['value'] ?? '')]);

        preg_match_all('~(?<={).+?(?=})~', $config['run'], $matches);

        foreach (array_unique($matches[0]) as $label) {
            $value = $values->get($label, '');
            $definition = $definitions->get($label, []);

            if (($definition['field'] ?? null) === 'select' && !empty($definition['options']) && $value !== '') {
                $options = $definition['options'];
                $allowed = array_is_list($options) ? $options : array_keys($options);

                if (!in_array($value, array_map('strval', $allowed), true)) {
                    throw new InvalidArgumentException("Invalid value for variable [{$label}].");
                }
            }

            $value = $type === CommandService::$TYPE_BASH
                ? escapeshellarg($value)
                : self::quoteArtisanValue($value);

            $replacement = str_contains($label, '--')
                ? explode('=', $label)[0] . '=' . $value
                : $value;

            $command->setParsedCommand(
                str_replace('{' . $label . '}', $replacement, $command->getParsedCommand()),
            );
        }

        $allowedFlags = is_array($config['flags'] ?? null)
            ? array_map('strval', array_keys($config['flags']))
            : [];

        foreach ($flags as $flag) {
            if (
                is_array($flag)
                && !empty($flag['selected'])
                && isset($flag['flag'])
                && in_array((string) $flag['flag'], $allowedFlags, true)
            ) {
                $command->setParsedCommand($command->getParsedCommand() . ' ' . $flag['flag']);
            }
        }

        return $command;
    }

    /**
     * Build a free-form command typed by the user in the "custom command" input.
     */
    public static function createCustom(
        string $command,
        string $type,
    ): self {
        $dto = new self();
        $dto->setType($type);
        $dto->setRawCommand($command);
        $dto->setParsedCommand($command);
        $dto->setGroup(null);
        $dto->setOutputSize(null);
        $dto->setTimeout(null);

        return $dto;
    }

    public function getRawCommand(): string
    {
        return $this->raw_command;
    }

    public function setRawCommand(
        string $raw_command,
    ): void {
        $this->raw_command = $raw_command;
    }

    public function getVariables(): array
    {
        return $this->variables;
    }

    public function setVariables(
        array $variables,
    ): void {
        $this->variables = $variables;
    }

    public function getFlags(): array
    {
        return $this->flags;
    }

    public function setFlags(
        array $flags
    ): void {
        $this->flags = $flags;
    }

    public function getParsedCommand(): string
    {
        return $this->parsed_command;
    }

    public function setParsedCommand(
        string $parsed_command,
    ): void {
        $this->parsed_command = $parsed_command;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(
        string $type,
    ): void {
        $this->type = $type;
    }

    public function getOutputSize(): int | bool | null
    {
        return $this->output_size;
    }

    public function setOutputSize(
        ?int $output_size,
    ): void {
        $this->output_size = $output_size ?: false;
    }

    public function getTimeout(): ?int
    {
        return $this->timeout;
    }

    public function setTimeout(
        ?int $timeout,
    ): void {
        $this->timeout = $timeout;
    }

    public function getGroup(): ?string
    {
        return $this->group;
    }

    public function setGroup(
        ?string $group,
    ): void {
        $this->group = $group;
    }

    private static function quoteArtisanValue(
        string $value,
    ): string {
        if ($value !== '' && (str_contains($value, '"') || str_contains($value, ' '))) {
            return '"' . str_replace('"', '\"', $value) . '"';
        }

        return $value;
    }
}
