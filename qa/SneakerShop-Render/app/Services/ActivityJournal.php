<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActivityJournal
{
    public function audit(?User $actor, string $action, string $resource, int $id, array $metadata = []): void
    {
        $this->record('audit_logs', $actor, $action, $resource, $id, $metadata);
    }

    public function customer(?User $actor, string $action, string $resource, ?int $id = null): void
    {
        $this->record('customer_activity', $actor, $action, $resource, $id, []);
    }

    private function record(string $table, ?User $actor, string $action, string $resource, ?int $id, array $metadata): void
    {
        $request = request();
        $requestId = $request->attributes->get('journal_request_id') ?? (string) Str::uuid();
        $request->attributes->set('journal_request_id', $requestId);
        $guestId = $request->hasSession() ? $request->session()->get('visitor_id') : null;
        DB::table($table)->insert([
            'actor_id' => $actor?->id,
            'guest_id' => $actor ? null : $guestId,
            'actor_role' => $actor ? ($actor->is_admin ? 'admin' : 'customer') : ($table === 'audit_logs' ? 'system' : 'guest'),
            'action' => $action, 'resource_type' => $resource, 'resource_id' => $id,
            'request_id' => $requestId,
            'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
