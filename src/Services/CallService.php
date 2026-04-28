<?php

declare(strict_types=1);

namespace Binotel\Laravel\Services;

use Binotel\Laravel\Contracts\BinotelClient;
use Binotel\Laravel\Events\OutboundCallInitiated;

/**
 * Сервіс для категорії calls/* — ініціювання та керування дзвінками.
 *
 * @see https://api.binotel.com/api/4.0/calls/
 */
final readonly class CallService
{
    public function __construct(private BinotelClient $client) {}

    /**
     * Двосторонній дзвінок: внутрішня лінія -> зовнішній номер.
     */
    public function internalToExternal(string $internalNumber, string $externalNumber): string
    {
        return $this->initiate('calls/internal-number-to-external-number', [
            'internalNumber' => $internalNumber,
            'externalNumber' => $externalNumber,
        ]);
    }

    /**
     * Двосторонній дзвінок між двома зовнішніми номерами.
     *
     * @param  string|null $phoneNumber номер, який буде відображатися як caller-id
     * @param  int|null $limitCallTime ліміт у секундах
     */
    public function externalToExternal(
        string $externalNumber1,
        string $externalNumber2,
        ?string $phoneNumber = null,
        ?int $limitCallTime = null,
    ): string {
        $params = array_filter([
            'externalNumber1' => $externalNumber1,
            'externalNumber2' => $externalNumber2,
            'phoneNumber'     => $phoneNumber,
            'limitCallTime'   => $limitCallTime !== null ? (string) $limitCallTime : null,
        ], static fn ($v) => $v !== null);

        return $this->initiate('calls/external-number-to-external-number', $params);
    }

    /**
     * Прив'язати зовнішній номер до конкретного вхідного дзвінка
     * (продовження сценарію вхідного дзвінка зовнішнім абонентом).
     */
    public function externalToIncomingCall(string $generalCallId, string $externalNumber): string
    {
        return $this->initiate('calls/external-number-to-incoming-call', [
            'generalCallID'  => $generalCallId,
            'externalNumber' => $externalNumber,
        ]);
    }

    /**
     * Переведення активного дзвінка з участю на іншу внутрішню лінію.
     */
    public function attendedTransfer(string $generalCallId, string $externalNumber): array
    {
        return $this->client->post('calls/attended-call-transfer', [
            'generalCallID'  => $generalCallId,
            'externalNumber' => $externalNumber,
        ]);
    }

    /**
     * Завершення активного дзвінка.
     */
    public function hangup(string $generalCallId): array
    {
        return $this->client->post('calls/hangup-call', [
            'generalCallID' => $generalCallId,
        ]);
    }

    /**
     * Дзвінок з відтворенням голосового повідомлення на зовнішній номер.
     */
    public function callWithAnnouncement(string $externalNumber, string $voiceFileId): string
    {
        return $this->initiate('calls/call-with-announcement', [
            'externalNumber' => $externalNumber,
            'voiceFileID'    => $voiceFileId,
        ]);
    }

    /**
     * Дзвінок з IVR-сценарієм (голосове меню).
     */
    public function callWithIvr(string $externalNumber, string $ivrName): string
    {
        return $this->initiate('calls/call-with-interactive-voice-response', [
            'externalNumber' => $externalNumber,
            'ivrName'        => $ivrName,
        ]);
    }

    /**
     * @param array<string,mixed> $params
     */
    private function initiate(string $endpoint, array $params): string
    {
        $response = $this->client->post($endpoint, $params);
        $generalCallId = (string) ($response['generalCallID'] ?? '');

        if ($generalCallId !== '') {
            OutboundCallInitiated::dispatch($generalCallId, $endpoint, $params);
        }

        return $generalCallId;
    }
}
