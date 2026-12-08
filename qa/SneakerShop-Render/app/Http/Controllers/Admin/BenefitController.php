<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\LoyaltyTier;
use App\Models\Promotion;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class BenefitController extends Controller
{
    public function promotions(Request $request)
    {
        $editing = $request->integer('edit') ? Promotion::findOrFail($request->integer('edit')) : new Promotion;
        $promotions = Promotion::latest()->paginate(15);
        $scopes = [
            'product_ids' => ['Sản phẩm', Product::active()->orderBy('name')->pluck('name', 'id')],
            'category_ids' => ['Danh mục', Category::orderBy('name')->pluck('name', 'id')],
            'brand_ids' => ['Thương hiệu', Brand::orderBy('name')->pluck('name', 'id')],
        ];
        return view('admin.benefits.promotions', compact('promotions', 'editing', 'scopes'));
    }

    public function savePromotion(Request $request, ?Promotion $promotion = null)
    {
        $promotion ??= new Promotion;
        $request->merge(['code' => $request->filled('code') ? strtoupper(trim($request->string('code')->toString())) : null]);
        $data = $request->validate($this->benefitRules($request, minimum: 1) + [
            'name' => 'required|string|max:120', 'description' => 'nullable|string|max:2000',
            'code' => ['nullable','string','max:40','regex:/^[A-Z0-9_-]+$/', Rule::unique('promotions', 'code')->ignore($promotion)],
            'min_order' => 'required|integer|min:0|max:999999999999',
            'usage_limit' => 'nullable|integer|min:1|max:1000000000',
            'customer_limit' => 'nullable|integer|min:1|max:1000000000',
            'audience' => 'required|in:all,new,loyal',
            'product_ids' => 'nullable|array|max:500', 'product_ids.*' => 'integer|distinct|exists:products,id',
            'category_ids' => 'nullable|array|max:500', 'category_ids.*' => 'integer|distinct|exists:categories,id',
            'brand_ids' => 'nullable|array|max:500', 'brand_ids.*' => 'integer|distinct|exists:brands,id',
        ]);
        foreach (['product_ids','category_ids','brand_ids'] as $field) {
            $data[$field] = array_map('intval', $data[$field] ?? []);
        }
        $data = $this->normalizeTimes($data);
        DB::transaction(function () use ($request, $promotion, $data) {
            $record = $promotion->exists ? Promotion::whereKey($promotion->id)->lockForUpdate()->firstOrFail() : $promotion;
            $fields = array_diff(array_keys($data), ['description', 'name', 'code']);
            $before = $record->exists ? $record->only($fields) : null;
            $record->fill($data)->save();
            app(\App\Services\ActivityJournal::class)->audit($request->user(), 'promotion_saved', 'promotion', $record->id,
                ['before' => $before, 'after' => $record->only($fields)]);
        }, 3);

        return to_route('admin.promotions.index')->with('success', 'Đã lưu chương trình.');
    }

    public function loyalty(Request $request)
    {
        $editing = $request->integer('edit') ? LoyaltyTier::findOrFail($request->integer('edit')) : new LoyaltyTier;
        $tiers = LoyaltyTier::orderBy('priority')->get();
        $ledgerTotals = DB::table('loyalty_ledger')->select('user_id')
            ->selectRaw('SUM(orders_delta) AS order_count, SUM(spend_delta) AS spend')->groupBy('user_id');
        $customers = User::where('is_admin', false)->leftJoinSub($ledgerTotals, 'totals', 'users.id', '=', 'totals.user_id')
            ->select('users.id', 'users.name', 'totals.order_count', 'totals.spend')
            ->selectSub(LoyaltyTier::available(now())->select('name')
                ->whereRaw('min_orders <= COALESCE(totals.order_count, 0)')
                ->whereRaw('min_spend <= COALESCE(totals.spend, 0)')->orderByDesc('priority')->limit(1), 'tier_name')
            ->when($request->filled('tier') && is_string($request->query('tier')),
                fn ($query) => $query->havingRaw("COALESCE(tier_name, 'Thành viên') = ?", [$request->query('tier')]))
            ->orderByDesc('totals.spend')->orderBy('users.id')->simplePaginate(15)->withQueryString();
        $history = DB::table('loyalty_ledger')->join('users', 'loyalty_ledger.user_id', '=', 'users.id')
            ->whereColumn('tier_before', '!=', 'tier_after')->latest('loyalty_ledger.id')
            ->select('users.name', 'loyalty_ledger.*')->paginate(10, pageName: 'history')->withQueryString();
        $used = \App\Models\Order::where('pricing_snapshot->source', 'loyalty')->where('discount_total', '>', 0)
            ->with('user:id,name')->latest()->paginate(10, pageName: 'benefits')->withQueryString();

        return view('admin.benefits.loyalty', compact('tiers', 'editing', 'customers', 'history', 'used'));
    }

    public function saveTier(Request $request, ?LoyaltyTier $tier = null)
    {
        $tier ??= new LoyaltyTier;
        $data = $request->validate($this->benefitRules($request, minimum: 0) + [
            'name' => 'required|string|max:60',
            'priority' => ['required', 'integer', 'min:0', 'max:9999', Rule::unique('loyalty_tiers', 'priority')->ignore($tier)],
            'min_orders' => 'required|integer|min:0|max:1000000',
            'min_spend' => 'required|integer|min:0|max:999999999999',
            'is_vip' => \Illuminate\Support\Facades\Schema::hasColumn('loyalty_tiers', 'is_vip') ? 'sometimes|boolean' : 'prohibited',
        ]);
        $data = $this->normalizeTimes($data);
        DB::transaction(function () use ($request, $tier, $data) {
            $record = $tier->exists ? LoyaltyTier::whereKey($tier->id)->lockForUpdate()->firstOrFail() : $tier;
            $fields = array_keys($data);
            $before = $record->exists ? $record->only($fields) : null;
            $record->fill($data)->save();
            app(\App\Services\ActivityJournal::class)->audit($request->user(), 'tier_saved', 'loyalty_tier', $record->id,
                ['before' => $before, 'after' => $record->only($fields)]);
        }, 3);

        return to_route('admin.loyalty.index')->with('success', 'Đã lưu cấp khách hàng.');
    }

    private function normalizeTimes(array $data): array
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = ! empty($data[$field]) ? Carbon::parse($data[$field], 'Asia/Ho_Chi_Minh')->utc() : null;
        }

        return $data;
    }

    private function benefitRules(Request $request, int $minimum): array
    {
        $maxValue = $request->input('discount_type') === 'percent' ? 100 : 999999999999;
        return [
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => "required|integer|min:$minimum|max:$maxValue",
            'max_discount' => 'nullable|integer|min:1|max:999999999999',
            'starts_at' => 'nullable|date',
            'ends_at' => ['nullable', 'date', Rule::when($request->filled('starts_at'), 'after_or_equal:starts_at')],
            'active' => 'required|boolean',
        ];
    }
}
