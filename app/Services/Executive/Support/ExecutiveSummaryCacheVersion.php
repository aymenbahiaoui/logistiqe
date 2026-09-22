<?php

namespace App\Services\Executive\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache-busting counter for Agent Exécutif's résumé, per company.
 *
 * ## Why a version counter instead of `Cache::tags(...)`
 *
 * `.env`'s CACHE_STORE is `database` (confirmed), and Laravel's database
 * cache driver does NOT support tags (only array/redis/memcached do — tag
 * calls throw `BadMethodCallException` on an untagged store). Rebuilding the
 * cache key to embed a per-company "version" number achieves the same
 * "invalidate everything for this company at once" effect without tags: bump
 * the version, and every previously-cached key (which embeds the OLD
 * version number) is simply never looked up again — it just ages out
 * naturally via its TTL instead of needing an explicit delete.
 *
 * ## Why a cache counter instead of a `companies.resume_executif_version`
 * column
 *
 * Both were considered. A DB column survives a cache-store flush/reset,
 * which is a real advantage — but it also means every recompute-triggering
 * event (import success, stock recompute, forecast run, alert engine pass)
 * would need a real UPDATE query against `companies`, on top of whatever
 * work it already just did. A pure cache-store counter costs nothing extra
 * to maintain (it lives in the exact same store as the cached result it
 * guards) and the failure mode of a cache-store reset is self-healing and
 * harmless: `version()` defaults to 1 when the key is missing, so a reset
 * simply causes ONE extra recompute per company on next read (the cached
 * result rebuilds under key `...:1` again) — not a correctness bug, just a
 * cold cache. That trade-off favours the counter approach here.
 */
final class ExecutiveSummaryCacheVersion
{
    private function cle(int $companyId): string
    {
        return "resume_executif_version:{$companyId}";
    }

    public function version(int $companyId): int
    {
        return (int) Cache::get($this->cle($companyId), 1);
    }

    /**
     * Bumps this company's version, invalidating every résumé cache entry
     * previously computed for it (see class docblock).
     */
    public function invalider(int $companyId): void
    {
        Cache::forever($this->cle($companyId), $this->version($companyId) + 1);
    }
}
