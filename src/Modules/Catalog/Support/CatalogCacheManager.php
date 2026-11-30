<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Support;

use Closure;
use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;

final class CatalogCacheManager
{
    public const string TAG = 'catalog';

    private const string VERSION_KEY = 'catalog:cache_version';

    private const int DEFAULT_TTL_SECONDS = 600;

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @param  list<string>  $extraTags
     * @return TValue
     */
    public function remember(string $key, Closure $callback, array $extraTags = [], int $ttlSeconds = self::DEFAULT_TTL_SECONDS): mixed
    {
        $store = Cache::getStore();

        if ($store instanceof TaggableStore) {
            $tags = array_values(array_unique([self::TAG, ...$extraTags]));

            /** @var TValue $cached */
            $cached = Cache::tags($tags)->remember("catalog:{$key}", $ttlSeconds, $callback);

            return $cached;
        }

        $version = $this->currentVersion();

        /** @var TValue $cached */
        $cached = Cache::remember("catalog:v{$version}:{$key}", $ttlSeconds, $callback);

        return $cached;
    }

    /**
     * Flush all cached catalog queries via Redis/array tags or version bump fallback.
     */
    public function flush(): void
    {
        $store = Cache::getStore();

        if ($store instanceof TaggableStore) {
            Cache::tags([self::TAG])->flush();

            return;
        }

        $nextVersion = $this->currentVersion() + 1;
        Cache::forever(self::VERSION_KEY, $nextVersion);
    }

    private function currentVersion(): int
    {
        $version = Cache::get(self::VERSION_KEY);

        if (! is_int($version)) {
            Cache::forever(self::VERSION_KEY, 1);

            return 1;
        }

        return $version;
    }
}
