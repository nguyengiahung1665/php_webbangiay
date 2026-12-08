<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Services\ActivityJournal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class TrackStoreVisit
{
    private const ROUTES = ['home', 'products.index', 'products.show', 'category.products', 'brand.products'];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $agent = $request->userAgent() ?? '';
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || ! in_array($request->route()?->getName(), self::ROUTES, true)
            || $request->user()?->is_admin || $request->cookie('visit_opt_out') === '1'
            || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1'
            || $agent === '' || preg_match('/bot|crawler|spider|preview|curl|headless/i', $agent)) {
            return $response;
        }

        try {
            $this->track($request, $agent);
        } catch (Throwable $error) {
            // Statistics are independent of rendering, and exception bindings can contain visitor IDs.
            logger()->warning('Visitor tracking could not be recorded.', ['exception' => $error::class]);
        }

        return $response;
    }

    private function track(Request $request, string $agent): void
    {
        $visitor = $request->session()->get('visitor_id') ?? $request->cookie('shop_visitor');
        if (! is_string($visitor) || ! Str::isUuid($visitor)) {
            $visitor = (string) Str::uuid();
        }
        if ($request->cookie('shop_visitor') !== $visitor) {
            Cookie::queue('shop_visitor', $visitor, 60 * 24 * 90, sameSite: 'lax');
        }
        $request->session()->put('visitor_id', $visitor);
        $now = now();
        $userId = $request->user()?->id;
        $visit = $request->session()->get('shop_visit');
        $lastSeen = $request->session()->get('shop_visit_timestamp', 0);

        if (! $visit || $now->timestamp - $lastSeen >= 1800) {
            $visit = (string) Str::uuid();
            DB::table('visitor_sessions')->insert([
                'id' => $visit, 'visitor_id' => $visitor, 'user_id' => $userId,
                'device' => preg_match('/tablet|ipad/i', $agent) ? 'tablet' : (preg_match('/mobile|android/i', $agent) ? 'mobile' : 'desktop'),
                'started_at' => $now, 'last_seen_at' => $now,
            ]);
            $request->session()->put('shop_visit', $visit);
        } else {
            $update = ['last_seen_at' => $now];
            if ($userId) {
                $update['user_id'] = $userId;
            }
            DB::table('visitor_sessions')->where('id', $visit)->update($update);
        }
        $request->session()->put('shop_visit_timestamp', $now->timestamp);

        $isProduct = $request->routeIs('products.show');
        $productId = $isProduct ? Product::active()->where('slug', $request->route('slug'))->value('id') : null;
        $path = $isProduct && $productId === null ? '/san-pham' : Str::limit('/'.ltrim($request->path(), '/'), 255, '');
        $inserted = DB::table('visitor_page_views')->insertOrIgnore([
            'visit_id' => $visit, 'user_id' => $userId, 'product_id' => $productId, 'path' => $path,
            'path_hash' => sha1($path), 'time_bucket' => intdiv($now->timestamp, 10), 'created_at' => $now,
        ]);
        if ($inserted && ($isProduct || ($request->routeIs('products.index') && count(array_diff(array_keys($request->query()), ['page']))))) {
            app(ActivityJournal::class)->customer($request->user(), $isProduct ? 'product_viewed' : 'catalog_filtered',
                $isProduct ? 'product' : 'catalog', $productId);
        }
    }
}
