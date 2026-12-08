<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\SupportController as CustomerSupport;
use App\Models\SupportConversation;
use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupportController extends CustomerSupport
{
    public function inbox(Request $request, SupportService $support)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:unread,open,resolved']);
        $query = SupportConversation::with(['user:id,name,email', 'latestSupportMessage']);
        if ($term = $filters['q'] ?? null) {
            $query->where(fn ($rows) => $rows->where('code', 'like', '%'.$term.'%')
                ->orWhereHas('user', fn ($users) => $users->where('email', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%')));
        }
        match ($filters['status'] ?? null) {
            'unread' => $query->whereColumn('last_customer_message_id', '>', 'admin_read_message_id'),
            'open' => $query->whereNull('resolved_at'),
            'resolved' => $query->whereNotNull('resolved_at'),
            default => null,
        };
        $conversations = $query->latest('updated_at')->paginate(20)->withQueryString();
        if ($request->header('X-Support-Refresh') === '1') {
            return response()->view('support.admin-conversations', compact('conversations'))
                ->header('Cache-Control', 'private, no-store');
        }
        $topics = DB::table('support_ai_questions')->selectRaw('topic, result, COUNT(*) AS total, MAX(created_at) AS last_at')
            ->groupBy('topic', 'result')->orderByDesc('total')->get();
        $questions = DB::table('support_ai_questions')->latest('created_at')->paginate(12, pageName: 'ai_page')->withQueryString();

        return view('support.admin', ['conversations' => $conversations,
            'topics' => $topics, 'questions' => $questions]);
    }

    public function show(Request $request, string $code, SupportService $support)
    {
        $conversation = SupportConversation::with('user:id,name,email')->where('code', $code)->firstOrFail();
        return view('support.show', ['conversation' => $conversation, 'asAdmin' => true,
            'messages' => $conversation->messages()->latest('id')->paginate(50)]);
    }

    public function poll(Request $request, string $code, SupportService $support)
    {
        return $this->updates($request, SupportConversation::where('code', $code)->firstOrFail());
    }

    public function reply(Request $request, string $code, SupportService $support)
    {
        $data = $request->validate(['message' => 'required|string|max:1500']);
        $conversation = $support->update($request, $code, true, 'reply', $data['message']);
        if ($request->expectsJson()) {
            return $this->sent($conversation, $conversation->last_admin_message_id);
        }
        return to_route('admin.support.show', $code);
    }

    public function read(Request $request, string $code, SupportService $support)
    {
        $support->update($request, $code, true, 'read');
        return to_route('admin.support.show', $code);
    }

    public function resolve(Request $request, string $code, SupportService $support)
    {
        $support->update($request, $code, true, 'resolve');
        return to_route('admin.support.show', $code);
    }
}
