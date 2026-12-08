<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WishlistService
{
    private const SESSION_KEY = 'guest_wishlist_ids';

    public function ids(Request $request): array
    {
        return $request->user()
            ? $request->user()->wishlists()->latest()->pluck('product_id')->all()
            : $request->session()->get(self::SESSION_KEY, []);
    }

    public function toggleGuest(Request $request, int $productId): bool
    {
        Product::active()->findOrFail($productId);
        $ids = $this->ids($request);
        $wished = ! in_array($productId, $ids, true);
        if ($wished && count($ids) >= 100) {
            throw ValidationException::withMessages(['wishlist' => 'Danh sách yêu thích đã đạt 100 sản phẩm.']);
        }
        $request->session()->put(self::SESSION_KEY, $wished
            ? [$productId, ...$ids]
            : array_values(array_diff($ids, [$productId])));

        app(ActivityJournal::class)->customer(null, $wished ? 'wishlist_added' : 'wishlist_removed', 'product', $productId);
        return $wished;
    }

    public function mergeGuest(Request $request, User $user): void
    {
        $ids = array_slice(array_filter($request->session()->get(self::SESSION_KEY, []), fn ($id) => is_int($id) && $id > 0), 0, 100);
        if ($ids === []) {
            return;
        }
        DB::transaction(function () use ($ids, $user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $valid = Product::active()->whereIn('id', $ids)->pluck('id');
            foreach ($valid as $productId) {
                $user->wishlists()->firstOrCreate(['product_id' => $productId]);
            }
        }, 3);
        $request->session()->forget(self::SESSION_KEY);
    }

    public function toggle(User $user, int $productId): bool
    {
        return DB::transaction(function () use ($user, $productId): bool {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            Product::active()->findOrFail($productId);

            $existing = $user->wishlists()->where('product_id', $productId)->first();
            if ($existing) {
                $existing->delete();
                app(ActivityJournal::class)->customer($user, 'wishlist_removed', 'product', $productId);

                return false;
            }

            $user->wishlists()->create(['product_id' => $productId]);
            app(ActivityJournal::class)->customer($user, 'wishlist_added', 'product', $productId);

            return true;
        }, 3);
    }
}
