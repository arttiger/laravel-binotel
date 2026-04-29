<?php

declare(strict_types=1);

namespace Binotel\Laravel\Services;

use Binotel\Laravel\Data\Employee;
use Binotel\Laravel\Data\Enums\PresenceState;
use Binotel\Laravel\Data\PbxRoute;
use Binotel\Laravel\Data\VoiceFile;

/**
 * Сервіс для категорії settings/* — конфігурація АТС.
 *
 * Для рідкозмінних даних рекомендуємо кешувати:
 *   Binotel::settings()->cached(3600)->employees();
 */
final readonly class SettingsService extends BinotelService
{
    /**
     * @return list<Employee>
     */
    public function employees(): array
    {
        $response = $this->call('settings/list-of-employees', []);
        $list = is_array($response['listOfEmployees'] ?? null) ? $response['listOfEmployees'] : [];

        return array_values(array_map(
            static fn (array $e) => Employee::fromArray($e),
            array_filter($list, is_array(...)),
        ));
    }

    /**
     * @return list<PbxRoute>
     */
    public function routes(): array
    {
        $response = $this->call('settings/list-of-routes', []);
        $list = is_array($response['listOfRoutes'] ?? null) ? $response['listOfRoutes'] : [];

        return array_values(array_map(
            static fn (array $e) => PbxRoute::fromArray($e),
            array_filter($list, is_array(...)),
        ));
    }

    /**
     * @return list<VoiceFile>
     */
    public function voiceFiles(): array
    {
        $response = $this->call('settings/list-of-voice-files', []);
        $list = is_array($response['listOfVoiceFiles'] ?? null) ? $response['listOfVoiceFiles'] : [];

        return array_values(array_map(
            static fn (array $e) => VoiceFile::fromArray($e),
            array_filter($list, is_array(...)),
        ));
    }

    /**
     * Зміна статусу присутності співробітника.
     *
     * @return array<string,mixed>
     */
    public function setPresence(string $employeeId, PresenceState $state): array
    {
        return $this->call('settings/change-employee-presence-state', [
            'employeeID'    => $employeeId,
            'presenceState' => $state->value,
        ]);
    }
}
