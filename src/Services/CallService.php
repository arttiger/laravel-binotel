<?php

declare(strict_types=1);

namespace Binotel\Laravel\Services;

use Binotel\Laravel\Events\OutboundCallInitiated;

/**
 * Сервіс для категорії calls/* — ініціювання та керування дзвінками.
 *
 * Параметри звірені з http://developers.binotel.ua/#rest-api-calls (doc.html).
 */
final readonly class CallService extends BinotelService
{
    /**
     * Двосторонній дзвінок: внутрішня лінія -> зовнішній номер.
     */
    public function internalToExternal(
        string $internalNumber,
        string $externalNumber,
        ?string $pbxNumber = null,
        ?int $limitCallTime = null,
        ?int $callTimeToExt = null,
    ): string {
        $params = [
            'internalNumber' => $internalNumber,
            'externalNumber' => $externalNumber,
        ];

        if ($pbxNumber !== null) {
            $params['pbxNumber'] = $pbxNumber;
        }
        if ($limitCallTime !== null) {
            $params['limitCallTime'] = (string) $limitCallTime;
        }
        if ($callTimeToExt !== null) {
            $params['callTimeToExt'] = (string) $callTimeToExt;
        }

        return $this->initiate('calls/internal-number-to-external-number', $params);
    }

    /**
     * Двосторонній дзвінок між двома зовнішніми номерами.
     *
     * Binotel ВИМАГАЄ $pbxNumber — це один з ваших PBX-номерів (розділ "Линии"
     * у кабінеті), через який обидва дзвінки будуть здійснені.
     */
    public function externalToExternal(
        string $externalNumber1,
        string $externalNumber2,
        string $pbxNumber,
        ?int $limitCallTime = null,
        ?bool $playbackWaiting = null,
    ): string {
        $params = [
            'externalNumber1' => $externalNumber1,
            'externalNumber2' => $externalNumber2,
            'pbxNumber'       => $pbxNumber,
        ];

        if ($limitCallTime !== null) {
            $params['limitCallTime'] = (string) $limitCallTime;
        }
        if ($playbackWaiting !== null) {
            $params['playbackWaiting'] = $playbackWaiting ? 'TRUE' : 'FALSE';
        }

        return $this->initiate('calls/external-number-to-external-number', $params);
    }

    /**
     * Запуск вхідного дзвінка на PBX-номер: Binotel дзвонить $externalNumber
     * і коли той бере слухавку — пускає його у вхідний сценарій $pbxNumber.
     */
    public function externalToIncomingCall(
        string $externalNumber,
        string $pbxNumber,
        ?string $pbxNumberInExternalCall = null,
    ): string {
        $params = [
            'externalNumber' => $externalNumber,
            'pbxNumber'      => $pbxNumber,
        ];

        if ($pbxNumberInExternalCall !== null) {
            $params['pbxNumberInExternalCall'] = $pbxNumberInExternalCall;
        }

        return $this->initiate('calls/external-number-to-incoming-call', $params);
    }

    /**
     * Переведення активного дзвінка з участю на іншу внутрішню лінію.
     *
     * @return array<string,mixed>
     */
    public function attendedTransfer(string $generalCallId, string $externalNumber): array
    {
        return $this->call('calls/attended-call-transfer', [
            'generalCallID'  => $generalCallId,
            'externalNumber' => $externalNumber,
        ]);
    }

    /**
     * Завершення активного дзвінка.
     *
     * @return array<string,mixed>
     */
    public function hangup(string $generalCallId): array
    {
        return $this->call('calls/hangup-call', [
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
    public function callWithIvr(
        string $externalNumber,
        string $ivrName,
        ?string $rewriteInternalNumber = null,
    ): string {
        $params = [
            'externalNumber' => $externalNumber,
            'ivrName'        => $ivrName,
        ];

        if ($rewriteInternalNumber !== null) {
            $params['rewriteInternalNumber'] = $rewriteInternalNumber;
        }

        return $this->initiate('calls/call-with-interactive-voice-response', $params);
    }

    /**
     * @param array<string,mixed> $params
     */
    private function initiate(string $endpoint, array $params): string
    {
        $response = $this->call($endpoint, $params);
        $generalCallId = (string) ($response['generalCallID'] ?? '');

        if ($generalCallId !== '') {
            OutboundCallInitiated::dispatch($generalCallId, $endpoint, $params);
        }

        return $generalCallId;
    }
}
