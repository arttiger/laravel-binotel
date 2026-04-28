<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Webhook;

/**
 * Builder для відповіді на api-call-settings webhook.
 *
 * Формат відповіді — рівно один із трьох ключів верхнього рівня:
 *  - customerData  → показати картку клієнта
 *  - routeData     → перенаправити дзвінок на інший сценарій
 *  - variables     → передати змінні у IVR
 *
 * Об'єкт мутабельний (asymmetric visibility), щоб listener'и могли його заповнювати.
 */
final class CallSettingsResponse
{
    /** @var array<string,mixed>|null */
    public private(set) ?array $customerData = null;

    /** @var array<string,mixed>|null */
    public private(set) ?array $routeData = null;

    /** @var array<string,mixed>|null */
    public private(set) ?array $variables = null;

    public static function customer(
        ?string $name = null,
        ?string $description = null,
        ?string $assignedToEmployeeEmail = null,
        ?string $linkToCrmUrl = null,
        ?string $linkToCrmTitle = null,
        ?string $linkToCrm2Url = null,
        ?string $linkToCrm2Title = null,
    ): self {
        $self = new self();
        $self->customerData = array_filter([
            'name'                    => $name,
            'description'             => $description,
            'assignedToEmployeeEmail' => $assignedToEmployeeEmail,
            'linkToCrmUrl'            => $linkToCrmUrl,
            'linkToCrmTitle'          => $linkToCrmTitle,
            'linkToCrm2Url'           => $linkToCrm2Url,
            'linkToCrm2Title'         => $linkToCrm2Title,
        ], static fn ($v) => $v !== null && $v !== '');

        return $self;
    }

    public static function route(string $id, string $type = 'route'): self
    {
        $self = new self();
        $self->routeData = ['type' => $type, 'id' => $id];

        return $self;
    }

    /**
     * @param array<string,scalar> $variables
     */
    public static function withVariables(array $variables): self
    {
        $self = new self();
        $self->variables = $variables;

        return $self;
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return match (true) {
            $this->customerData !== null => ['customerData' => $this->customerData],
            $this->routeData !== null    => ['routeData' => $this->routeData],
            $this->variables !== null    => ['variables' => $this->variables],
            default                      => [],
        };
    }

    public function isEmpty(): bool
    {
        return $this->customerData === null
            && $this->routeData === null
            && $this->variables === null;
    }
}
