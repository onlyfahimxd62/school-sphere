<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
{
    public function register(Request $request, TenantContext $context): JsonResponse
    {
        $data = $request->validate([
            'fingerprint' => ['required', 'string', 'max:128'],
            'platform' => ['required', 'string', 'max:32'],
            'os_version' => ['nullable', 'string', 'max:64'],
            'app_version' => ['nullable', 'string', 'max:32'],
            'device_model' => ['nullable', 'string', 'max:128'],
        ]);

        DB::table('user_devices')->updateOrInsert(
            [
                'user_id' => $request->user()->id,
                'fingerprint' => $data['fingerprint'],
            ],
            [
                'tenant_id' => $context->tenantId(),
                'platform' => $data['platform'],
                'os_version' => $data['os_version'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'device_model' => $data['device_model'] ?? null,
                'first_seen_at' => DB::raw('COALESCE(first_seen_at, NOW())'),
                'last_seen_at' => now(),
                'is_trusted' => false,
                'created_at' => DB::raw('COALESCE(created_at, NOW())'),
                'updated_at' => now(),
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function pushToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fingerprint' => ['required', 'string', 'max:128'],
            'push_token' => ['required', 'string', 'max:512'],
            'provider' => ['required', 'string', 'in:fcm,apns'],
        ]);

        DB::table('user_devices')
            ->where('user_id', $request->user()->id)
            ->where('fingerprint', $data['fingerprint'])
            ->update([
                'push_token' => $data['push_token'],
                'push_provider' => $data['provider'],
                'updated_at' => now(),
            ]);

        return response()->json(['ok' => true]);
    }
}
