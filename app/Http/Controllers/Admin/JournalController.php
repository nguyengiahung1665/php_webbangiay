<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tab' => 'nullable|in:audit,customer', 'actor' => 'nullable|integer|min:1',
            'action' => 'nullable|string|max:60', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
        ]);
        $tab = $filters['tab'] ?? 'audit';
        $table = $tab === 'audit' ? 'audit_logs' : 'customer_activity';
        $rows = DB::table($table)->leftJoin('users', 'users.id', '=', $table.'.actor_id')
            ->select($table.'.*', 'users.name as actor_name')
            ->when($filters['actor'] ?? null, fn ($query, $actor) => $query->where('actor_id', $actor))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where($table.'.created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where($table.'.created_at', '<=', $to.' 23:59:59'))
            ->orderByDesc($table.'.id')->paginate(25)->withQueryString();
        $actions = DB::table($table)->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.journal', compact('rows', 'tab', 'actions'));
    }
}
