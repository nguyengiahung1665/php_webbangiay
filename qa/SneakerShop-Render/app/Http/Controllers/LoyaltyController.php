<?php

namespace App\Http\Controllers;

use App\Services\LoyaltyService;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function index(Request $request, LoyaltyService $loyalty)
    {
        $user = $request->user();
        $stats = $loyalty->stats($user);
        $tier = $loyalty->tierFor($stats);
        $next = $loyalty->nextTier($tier);
        $benefits = $user->orders()->where('discount_total', '>', 0)
            ->where('pricing_snapshot->source', 'loyalty')->latest()->paginate(15);

        return view('profile.loyalty', compact('stats', 'tier', 'next', 'benefits'));
    }
}
