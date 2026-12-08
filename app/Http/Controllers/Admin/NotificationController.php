<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    private function conversations()
    {
        return SupportConversation::query()->whereNotNull('last_customer_message_id')
            ->where(fn ($q) => $q->whereNull('admin_read_message_id')
                ->orWhereColumn('last_customer_message_id', '>', 'admin_read_message_id'));
    }

    public function index(Request $request)
    {
        $orders = $request->user()->notifications()->where('type', 'store-order');
        $unread = (clone $orders)->whereNull('read_at')->count() + $this->conversations()->count();
        $items = $orders->limit(25)->get()->map(fn ($alert) => [
            'id' => $alert->id,
            'type' => 'order',
            'title' => $alert->data['action'] === 'cancelled' ? 'Khách đã hủy đơn' : 'Có đơn hàng mới',
            'detail' => 'Đơn hàng '.$alert->data['order_code'],
            'date' => $alert->created_at->toIso8601String(),
            'url' => route('admin.orders.show', $alert->data['order_id'], false),
            'unread' => $alert->read_at === null,
        ])->concat($this->conversations()->with('user:id,name')
            ->latest('updated_at')->limit(25)->get()->map(fn ($conversation) => [
                'id' => (string) $conversation->id,
                'type' => 'chat',
                'title' => 'Tin nhắn mới',
                'detail' => $conversation->user?->name ?? 'Khách vãng lai',
                'date' => $conversation->updated_at->toIso8601String(),
                'url' => route('admin.support.show', $conversation->code, false),
                'unread' => true,
            ]))->sortByDesc('date')->take(25)->values();

        return response()->json(['unread' => $unread, 'items' => $items])
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:all,order,chat',
            'id' => 'required_unless:type,all|string|max:36',
        ]);

        if (in_array($data['type'], ['all', 'order'], true)) {
            $query = $request->user()->unreadNotifications()->where('type', 'store-order');
            if ($data['type'] === 'order') {
                $query->whereKey($data['id']);
            }
            $query->update(['read_at' => now()]);
        }

        if (in_array($data['type'], ['all', 'chat'], true)) {
            $query = $this->conversations();
            if ($data['type'] === 'chat') {
                abort_unless(ctype_digit($data['id']), 422);
                $query->whereKey($data['id']);
            }
            $query->toBase()->update(['admin_read_message_id' => DB::raw('last_customer_message_id')]);
        }

        return response()->noContent();
    }
}
