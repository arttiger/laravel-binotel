<?php

declare(strict_types=1);

namespace Binotel\Laravel\Http\Controllers;

use Binotel\Laravel\Data\Webhook\CallAnsweredPayload;
use Binotel\Laravel\Data\Webhook\CallCompletedPayload;
use Binotel\Laravel\Data\Webhook\CallHungUpPayload;
use Binotel\Laravel\Data\Webhook\CallReceivedPayload;
use Binotel\Laravel\Data\Webhook\CallSettingsPayload;
use Binotel\Laravel\Data\Webhook\CallTransferredPayload;
use Binotel\Laravel\Events\CallAnswered;
use Binotel\Laravel\Events\CallCompleted;
use Binotel\Laravel\Events\CallHungUp;
use Binotel\Laravel\Events\CallReceived;
use Binotel\Laravel\Events\CallTransferred;
use Binotel\Laravel\Events\IncomingCall;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;

/**
 * Універсальний обробник webhook'ів Binotel.
 *
 * Один endpoint POST /binotel/webhooks, маршрутизує по `requestType`:
 *   - apiCallSettings    → IncomingCall   (синхронний — повертає customerData/routeData/variables)
 *   - apiCallCompleted   → CallCompleted  (з ретраями Binotel до 7 разів)
 *   - receivedTheCall    → CallReceived   (RINGING — real-time)
 *   - answeredTheCall    → CallAnswered   (взяли слухавку)
 *   - hangupTheCall      → CallHungUp     (швидкий завершення)
 *   - transferredTheCall → CallTransferred (переадресація)
 */
final class WebhookController
{
    public function __construct(
        private readonly Dispatcher $events,
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $requestType = (string) $request->input('requestType', '');

        if ($requestType === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Missing requestType'], 400);
        }

        $data = $request->all();

        return match ($requestType) {
            'apiCallSettings'    => $this->handleCallSettings($data),
            'apiCallCompleted'   => $this->dispatchAndAck(new CallCompleted(CallCompletedPayload::fromArray($data))),
            'receivedTheCall'    => $this->dispatchAndAck(new CallReceived(CallReceivedPayload::fromArray($data))),
            'answeredTheCall'    => $this->dispatchAndAck(new CallAnswered(CallAnsweredPayload::fromArray($data))),
            'hangupTheCall'      => $this->dispatchAndAck(new CallHungUp(CallHungUpPayload::fromArray($data))),
            'transferredTheCall' => $this->dispatchAndAck(new CallTransferred(CallTransferredPayload::fromArray($data))),
            default              => $this->handleUnknown($requestType, $data),
        };
    }

    /**
     * @param array<string,mixed> $data
     */
    private function handleCallSettings(array $data): JsonResponse
    {
        $event = new IncomingCall(CallSettingsPayload::fromArray($data));
        $this->events->dispatch($event);

        $body = $event->response->isEmpty() ? new \stdClass() : $event->response->toArray();

        return new JsonResponse($body);
    }

    private function dispatchAndAck(object $event): JsonResponse
    {
        $this->events->dispatch($event);

        return new JsonResponse(['status' => 'success']);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function handleUnknown(string $requestType, array $data): JsonResponse
    {
        if ($this->config->get('binotel.logging.enabled', true)) {
            $this->logger->info('[binotel] Unknown webhook requestType', [
                'requestType' => $requestType,
                'keys'        => array_keys($data),
            ]);
        }

        // Повертаємо success щоб Binotel не ретраїв невідомий тип.
        return new JsonResponse(['status' => 'success']);
    }
}
