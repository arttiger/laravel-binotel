<?php

declare(strict_types=1);

namespace Binotel\Laravel\Services;

use Binotel\Laravel\Contracts\BinotelClient;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Cache as CacheFacade;

/**
 * Базовий клас для всіх API-сервісів. Реалізує опціональний кеш-шар: список
 * співробітників, маршрутів, voice-файлів, лейблів зазвичай рідко міняється,
 * тому корисно кешувати на N секунд.
 *
 * Використання:
 *   Binotel::settings()->cached(3600)->employees();  // кеш 1 год
 *   Binotel::settings()->cached()->employees();      // кеш до інвалідації
 */
abstract readonly class BinotelService
{
    public function __construct(
        protected BinotelClient $client,
        protected ?int $cacheTtl = null,
    ) {}

    /**
     * Повертає новий екземпляр сервісу з увімкненим кешем для наступних запитів.
     *
     * @param  int|null $seconds null → forever
     */
    public function cached(?int $seconds = 3600): static
    {
        return new static($this->client, $seconds ?? -1);
    }

    /**
     * @param  array<string,mixed> $params
     * @return array<string,mixed>
     */
    protected function call(string $endpoint, array $params = []): array
    {
        if ($this->cacheTtl === null) {
            return $this->client->post($endpoint, $params);
        }

        $cache = $this->cacheStore();
        $key = $this->cacheKey($endpoint, $params);

        if ($this->cacheTtl < 0) {
            return $cache->rememberForever($key, fn () => $this->client->post($endpoint, $params));
        }

        return $cache->remember($key, $this->cacheTtl, fn () => $this->client->post($endpoint, $params));
    }

    private function cacheStore(): Cache
    {
        return CacheFacade::getFacadeRoot();
    }

    /**
     * @param array<string,mixed> $params
     */
    private function cacheKey(string $endpoint, array $params): string
    {
        return 'binotel:' . md5($endpoint . '|' . serialize($params));
    }
}
