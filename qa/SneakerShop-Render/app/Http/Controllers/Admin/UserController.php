<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120', 'role' => 'nullable|in:admin,customer', 'state' => 'nullable|in:active,locked',
        ]);
        $users = User::query()->withCount('orders')
            ->withSum(['orders as confirmed_total' => fn ($orders) => $orders->confirmedCompletion()], 'total_price')
            ->when($filters['q'] ?? null, fn ($rows, $term) => $rows->where(fn ($query) => $query
                ->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')))
            ->when($filters['role'] ?? null, fn ($rows, $role) => $rows->where('is_admin', $role === 'admin'))
            ->when(($filters['state'] ?? null) === 'active', fn ($rows) => $rows->whereNull('locked_at'))
            ->when(($filters['state'] ?? null) === 'locked', fn ($rows) => $rows->whereNotNull('locked_at'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->loadCount('orders')->loadSum(['orders as confirmed_total' => fn ($orders) => $orders->confirmedCompletion()], 'total_price');
        $orders = $user->orders()->latest()->paginate(15);

        $loyalty = app(\App\Services\LoyaltyService::class);
        $tier = $loyalty->tierFor($loyalty->stats($user));
        return view('admin.users.show', compact('user', 'orders', 'tier'));
    }

    public function lock(Request $request, User $user)
    {
        $data = $request->validate(['locked' => 'required|boolean']);
        DB::transaction(function () use ($request, $user, $data) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($target->is_admin, 403, 'Chỉ có thể khóa tài khoản khách hàng.');
            $locked = (bool) $data['locked'];
            if ((bool) $target->locked_at === $locked) {
                return;
            }
            $target->forceFill(['locked_at' => $locked ? now() : null, 'remember_token' => null])->save();
            app(\App\Services\ActivityJournal::class)->audit($request->user(), $locked ? 'account_locked' : 'account_unlocked', 'user', $target->id, ['before' => ! $locked, 'after' => $locked]);
            if ($locked) {
                $target->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
                }
            }
        }, 3);

        return back()->with('success', 'Đã cập nhật trạng thái tài khoản.');
    }
}
