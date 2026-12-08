<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use Closure;
use Illuminate\Contracts\Cache\Repository;

/**
 * Caché del menú por usuario (Redis en producción).
 * Usa un número de versión global para invalidar todos los menús en O(1)
 * sin depender de cache tags.
 */
final class MenuCache
{
    private const VERSION_KEY = 'menu:version';

    private const TTL_SECONDS = 3600;

    public function __construct(private readonly Repository $cache) {}

    /**
     * @param  Closure(): array<int, array<string, mixed>>  $callback
     * @return array<int, array<string, mixed>>
     */
    public function remember(int $userId, Closure $callback): array
    {
        return $this->cache->remember($this->key($userId), self::TTL_SECONDS, $callback);
    }

    public function forgetUser(int $userId): void
    {
        $this->cache->forget($this->key($userId));
    }

    /** Invalida el menú de todos los usuarios. */
    public function flush(): void
    {
        $this->cache->forever(self::VERSION_KEY, $this->version() + 1);
    }

    private function version(): int
    {
        return (int) $this->cache->get(self::VERSION_KEY, 1);
    }

    private function key(int $userId): string
    {
        return sprintf('menu:v%d:user:%d', $this->version(), $userId);
    }
}
