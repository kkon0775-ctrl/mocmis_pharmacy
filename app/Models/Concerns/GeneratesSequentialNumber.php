<?php

namespace App\Models\Concerns;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

trait GeneratesSequentialNumber
{
    /**
     * Generate the next daily sequential document number (PREFIX-YYYYMMDD-NNNN)
     * with row-level locking when executed inside an active transaction.
     */
    public static function generateNextDocumentNumber(string $column, string $prefixBase, int $offset = 0, int $padLength = 4): string
    {
        $prefix = $prefixBase . '-' . date('Ymd') . '-';

        $query = self::query()
            ->where($column, 'like', $prefix . '%')
            ->orderByDesc($column);

        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $latest = $query->value($column);
        $seq = ($latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1) + max(0, $offset);

        while (self::query()->where($column, $prefix . str_pad((string) $seq, $padLength, '0', STR_PAD_LEFT))->exists()) {
            $seq++;
        }

        return $prefix . str_pad((string) $seq, $padLength, '0', STR_PAD_LEFT);
    }

    /**
     * Execute a transactional creation flow under a short cache mutex and retry cleanly
     * with full DB rollback if a concurrent unique constraint collision occurs.
     *
     * @template T
     * @param  callable(int): T  $callback
     * @return T
     */
    public static function executeWithDocumentLock(string $lockScope, callable $callback, int $maxAttempts = 5): mixed
    {
        $run = static function () use ($callback, $maxAttempts) {
            for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
                try {
                    return DB::transaction(fn () => $callback($attempt));
                } catch (QueryException $e) {
                    if (!self::isUniqueNumberViolation($e) || $attempt >= $maxAttempts - 1) {
                        throw $e;
                    }
                }
            }

            throw new \RuntimeException("Unable to allocate unique document number for {$lockScope}.");
        };

        $lockKey = 'omcmis_doc_seq_' . $lockScope . '_' . date('Ymd');

        try {
            return Cache::lock($lockKey, 5)->block(3, $run);
        } catch (LockTimeoutException) {
            return $run();
        }
    }

    protected static function isUniqueNumberViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $message = strtolower($e->getMessage());

        // MySQL 1062 (Duplicate entry) or SQLite/ANSI 23000 UNIQUE failure (excluding FK errors)
        return $driverCode === 1062
            || ($sqlState === '23000' && (str_contains($message, 'unique') || str_contains($message, 'duplicate')));
    }
}
