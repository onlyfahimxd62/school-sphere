<?php

declare(strict_types=1);

namespace App\Support\Identifiers;

use Illuminate\Support\Facades\DB;

/**
 * Generates human-readable identifiers (admission numbers, receipt numbers,
 * invoice numbers, etc.) using a tenant-aware sequence with a configurable
 * prefix and zero-padded counter.
 *
 * Sequences are persisted in the `tenant_settings` table under the
 * "sequences" group so we don't add a separate table. Uses SELECT ... FOR
 * UPDATE inside a transaction to avoid duplicate numbers under load.
 */
final class IdentifierGenerator
{
    public function __construct(
        private readonly int $padding = 6,
    ) {
    }

    public function next(int $tenantId, string $key, string $prefix = '', ?string $year = null): string
    {
        $sequenceKey = $year !== null ? "{$key}:{$year}" : $key;

        return DB::transaction(function () use ($tenantId, $sequenceKey, $prefix) {
            $row = DB::table('tenant_settings')
                ->where('tenant_id', $tenantId)
                ->where('group', 'sequences')
                ->where('key', $sequenceKey)
                ->lockForUpdate()
                ->first();

            $current = $row ? (int) $row->value : 0;
            $next = $current + 1;

            if ($row) {
                DB::table('tenant_settings')
                    ->where('id', $row->id)
                    ->update([
                        'value' => (string) $next,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('tenant_settings')->insert([
                    'tenant_id' => $tenantId,
                    'group' => 'sequences',
                    'key' => $sequenceKey,
                    'value' => (string) $next,
                    'type' => 'int',
                    'is_public' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $prefix . str_pad((string) $next, $this->padding, '0', STR_PAD_LEFT);
        });
    }
}
