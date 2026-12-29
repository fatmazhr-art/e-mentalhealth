<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AuditService
{
    private const SECRET_KEYS = [
        'password', 'kata_sandi', 'token', 'otp', 'reset_token', 'journal', 'journal_cipher',
    ];

    public function log(Request $request, array $data): void
    {
        try {
            $details = array_diff_key($data['details'] ?? [], array_flip(self::SECRET_KEYS));

            DB::table('audit_trail')->insert([
                'actor_id'    => isset($data['actor_id']) ? (string) $data['actor_id'] : null,
                'actor_type'  => $data['actor_type'] ?? null,
                'event_type'  => $data['event_type'],
                'action'      => $data['action'] ?? null,
                'object_type' => $data['object_type'] ?? null,
                'object_id'   => isset($data['object_id']) ? (string) $data['object_id'] : null,
                'route'       => $request->path(),
                'method'      => $request->method(),
                'result'      => $data['result'],
                'status_code' => $data['status_code'] ?? null,
                'request_id'  => $request->header('X-Request-Id') ?? (string) Str::uuid(),
                'ip_address'  => $request->ip(),
                'details'     => $details ? json_encode($details) : null,
            ]);
        } catch (Throwable $e) {
            // kegagalan audit tidak boleh menggagalkan login
            Log::error('Audit gagal dicatat: ' . $e->getMessage());
        }
    }
}
