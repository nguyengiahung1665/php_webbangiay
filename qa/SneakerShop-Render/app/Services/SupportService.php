<?php

namespace App\Services;

use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;

class SupportService
{
    public const RETENTION_DAYS = 90;

    public function claimGuest(Request $request, User $user): void
    {
        if ($key = $request->session()->get('support_guest_key')) {
            SupportConversation::where('guest_key', $key)->whereNull('user_id')
                ->update(['user_id' => $user->id, 'guest_key' => null]);
            $request->session()->forget('support_guest_key');
        }
    }

    public function owned(Request $request)
    {
        if ($user = $request->user()) {
            return SupportConversation::where('user_id', $user->id);
        }
        $key = $request->session()->get('support_guest_key');

        return SupportConversation::whereNull('user_id')->whereNotNull('guest_key')->where('guest_key', $key);
    }

    public function start(Request $request, string $message): SupportConversation
    {
        if (! $request->user() && ! $request->session()->has('support_guest_key')) {
            $request->session()->put('support_guest_key', (string) Str::uuid());
        }

        return DB::transaction(function () use ($request, $message) {
            $user = $request->user();
            if ($user) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            }
            $conversation = $this->owned($request)->latest('id')->lockForUpdate()->first()
                ?? SupportConversation::create([
                    'code' => (string) Str::uuid(),
                    'user_id' => $user?->id,
                    'guest_key' => $user ? null : $request->session()->get('support_guest_key'),
                ]);
            $this->append($conversation, $user, 'customer', $message);

            return $conversation;
        }, 3);
    }

    public function update(Request $request, string $code, bool $asAdmin, string $action, ?string $body = null): SupportConversation
    {
        $actor = $request->user();
        abort_if($asAdmin && ! $actor?->is_admin, 403);

        return DB::transaction(function () use ($request, $code, $asAdmin, $action, $body, $actor) {
            $query = $asAdmin ? SupportConversation::query() : $this->owned($request);
            $conversation = $query->where('code', $code)->lockForUpdate()->firstOrFail();
            if ($action === 'reply') {
                $this->append($conversation, $actor, $asAdmin ? 'admin' : 'customer', (string) $body);
            } elseif ($action === 'read') {
                $reader = $asAdmin ? 'admin_read_message_id' : 'customer_read_message_id';
                $last = $asAdmin ? $conversation->last_customer_message_id : $conversation->last_admin_message_id;
                $conversation->timestamps = false;
                $conversation->forceFill([$reader => $last])->save();
                $this->notifyLive($conversation->code);
            } elseif ($asAdmin && $action === 'resolve') {
                $conversation->forceFill(['resolved_at' => $conversation->resolved_at ?? now()])->save();
                $this->notifyLive($conversation->code);
            }

            return $conversation;
        }, 3);
    }

    private function append(SupportConversation $conversation, ?User $sender, string $role, string $body): void
    {
        $message = $conversation->messages()->create([
            'sender_id' => $sender?->id, 'role' => $role, 'body' => app(SupportMessagePrivacy::class)->redact($body),
        ]);
        if ($role === 'customer') {
            app(ActivityJournal::class)->customer($sender, 'support_message', 'support_conversation', $conversation->id);
        }
        $conversation->forceFill([
            'last_'.$role.'_message_id' => $message->id,
            'resolved_at' => $role === 'customer' ? null : $conversation->resolved_at,
            'updated_at' => now(),
        ])->save();
        $this->notifyLive($conversation->code);
    }

    public function notifyLive(?string $code = null): void
    {
        if (! config('broadcasting.connections.support-reverb.key')) {
            return;
        }
        DB::afterCommit(static function () use ($code) {
            try {
                Broadcast::connection('support-reverb')->broadcast(
                    $code ? ['private-support.'.$code, 'private-support.inbox'] : ['private-support.inbox'],
                    'support.updated',
                    []
                );
            } catch (\Throwable) {
                // Chat remains usable through the authenticated refresh endpoint.
            }
        });
    }
}
