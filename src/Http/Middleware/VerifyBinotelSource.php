<?php

declare(strict_types=1);

namespace Binotel\Laravel\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Перевіряє, що webhook-запит надходить з whitelisted IP Binotel.
 *
 * Список IP взято з samples-api-call-settings.php (фактичний whitelist Binotel,
 * актуальний на момент 2025-04). Override через config('binotel.webhooks.allowed_ips').
 */
final class VerifyBinotelSource
{
    /**
     * Дефолтний whitelist IP-адрес Binotel-серверів.
     *
     * @var list<string>
     */
    public const array DEFAULT_ALLOWED_IPS = [
        '194.88.218.116',
        '194.88.218.114',
        '194.88.218.117',
        '194.88.218.118',
        '194.88.218.119',
        '194.88.218.120',
        '194.88.219.67',
        '194.88.219.70',
        '194.88.219.71',
        '194.88.219.72',
        '194.88.219.78',
        '194.88.219.79',
        '194.88.219.80',
        '194.88.219.81',
        '194.88.219.82',
        '194.88.219.83',
        '194.88.219.84',
        '194.88.219.85',
        '194.88.219.86',
        '194.88.219.87',
        '194.88.219.88',
        '194.88.219.89',
        '194.88.219.92',
        '185.100.66.145',
        '185.100.66.146',
        '185.100.66.147',
    ];

    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->config->get('binotel.webhooks.verify_ip', true)) {
            return $next($request);
        }

        $ip = (string) $request->ip();
        $allowed = $this->config->get('binotel.webhooks.allowed_ips') ?: self::DEFAULT_ALLOWED_IPS;

        if (! is_array($allowed) || ! in_array($ip, $allowed, true)) {
            if ($this->config->get('binotel.logging.enabled', true)) {
                $this->logger->warning('[binotel] Webhook from non-whitelisted IP', [
                    'ip'   => $ip,
                    'path' => $request->path(),
                ]);
            }

            return response()->json(['status' => 'error', 'message' => 'Access denied'], 403);
        }

        return $next($request);
    }
}
