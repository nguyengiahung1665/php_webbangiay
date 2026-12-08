<?php

namespace App\Http\Controllers;

use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

class SupportController extends Controller
{
    public function index()
    {
        return view('support.index');
    }

    public function inbox(Request $request, SupportService $support)
    {
        $conversations = $support->owned($request)->latest('updated_at')->paginate(15);
        return view('support.inbox', compact('conversations'));
    }

    public function start(Request $request, SupportService $support)
    {
        $data = $request->validate(['message' => 'required|string|max:1500']);
        $conversation = $support->start($request, $data['message']);
        return to_route('support.show', $conversation->code);
    }

    public function show(Request $request, string $code, SupportService $support)
    {
        $conversation = $support->owned($request)->where('code', $code)->firstOrFail();
        return view('support.show', ['conversation' => $conversation, 'asAdmin' => false,
            'messages' => $conversation->messages()->latest('id')->paginate(50)]);
    }

    public function poll(Request $request, string $code, SupportService $support)
    {
        $conversation = $support->owned($request)->where('code', $code)->firstOrFail();
        return $this->updates($request, $conversation);
    }

    public function reply(Request $request, string $code, SupportService $support)
    {
        $data = $request->validate(['message' => 'required|string|max:1500']);
        $conversation = $support->update($request, $code, false, 'reply', $data['message']);
        if ($request->expectsJson()) {
            return $this->sent($conversation, $conversation->last_customer_message_id);
        }
        return to_route('support.show', $code);
    }

    public function read(Request $request, string $code, SupportService $support)
    {
        $support->update($request, $code, false, 'read');
        return to_route('support.show', $code);
    }

    public function socketAuth(Request $request, SupportService $support)
    {
        $data = $request->validate([
            'socket_id' => ['required', 'string', 'max:40', 'regex:/^\d+\.\d+$/D'],
            'channel_name' => 'required|string|max:64',
        ]);

        if ($data['channel_name'] === 'private-support.inbox') {
            abort_unless($request->user()?->is_admin, 403);
        } else {
            abort_unless(preg_match('/^private-support\.([a-f0-9-]{36})$/D', $data['channel_name'], $match), 403);
            $query = $request->user()?->is_admin
                ? \App\Models\SupportConversation::query()
                : $support->owned($request);
            abort_unless($query->where('code', $match[1])->exists(), 403);
        }

        return response(
            Broadcast::connection('support-reverb')->getPusher()->authorizeChannel($data['channel_name'], $data['socket_id']),
            200, ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store']
        );
    }

    protected function sent($conversation, $messageId)
    {
        $message = $conversation->messages()->whereKey($messageId)->firstOrFail(['id', 'role', 'body', 'created_at']);

        return response()->json(['message' => $message, 'resolved' => (bool) $conversation->resolved_at], 201)
            ->header('Cache-Control', 'private, no-store');
    }

    protected function updates(Request $request, $conversation)
    {
        $data = $request->validate(['after' => 'nullable|integer|min:0']);
        $messages = $conversation->messages()->where('id', '>', $data['after'] ?? 0)
            ->orderBy('id')->limit(50)->get(['id', 'role', 'body', 'created_at']);
        return response()->json(['messages' => $messages, 'resolved' => (bool) $conversation->resolved_at])
            ->header('Cache-Control', 'private, no-store');
    }
}
