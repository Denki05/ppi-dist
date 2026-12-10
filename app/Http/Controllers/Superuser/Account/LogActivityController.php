<?php

namespace App\Http\Controllers\Superuser\Account;

use Illuminate\Http\Request;
use App\Entities\Account\LogActivitys;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class LogActivityController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'division' => 'nullable|string|max:100',
            'user_id' => 'nullable|integer',
            'q' => 'nullable|string|max:100',
            'preset' => 'nullable|in:today,7d,30d,all',
        ]);

        list($from, $to, $activePreset) = $this->resolvePeriod($request);

        $base = $this->filteredQuery($request, $from, $to);

        $summary = (clone $base)
            ->selectRaw("IFNULL(u.division, '(tanpa divisi)') AS division_label, COUNT(*) AS total")
            ->groupBy('division_label')
            ->orderByDesc('total')
            ->get();

        $totalAktivitas = (int) $summary->sum('total');
        $totalUsers = (clone $base)->distinct()->count('log_activities.user_id');
        $totalDivisi = $summary->count();

        $logs = $base
            ->select([
                'log_activities.id',
                'log_activities.subject',
                'log_activities.url',
                'log_activities.method',
                'log_activities.ip',
                'log_activities.agent',
                'log_activities.created_at',
                'u.name AS user_name',
                'u.username AS user_username',
                'u.division AS user_division',
            ])
            ->orderByDesc('log_activities.id')
            ->paginate(50)
            ->appends($request->query());

        $divisions = DB::table('superusers')
            ->whereNotNull('division')
            ->where('division', '<>', '')
            ->distinct()
            ->orderBy('division')
            ->pluck('division');

        $users = DB::table('superusers')
            ->select('id', 'name', 'username', 'division')
            ->orderByRaw("IFNULL(division, 'zzz')")
            ->orderBy('name')
            ->get();

        return view('superuser.account.log_activity.index', compact(
            'logs',
            'summary',
            'totalAktivitas',
            'totalUsers',
            'totalDivisi',
            'divisions',
            'users',
            'from',
            'to',
            'activePreset'
        ));
    }

    /**
     * Rentang tanggal: preset (hari ini/7 hari/30 hari/semua) atau input manual.
     * Default 7 hari terakhir supaya halaman langsung menampilkan data terbaru.
     */
    private function resolvePeriod(Request $request)
    {
        $preset = $request->input('preset');
        $from = $request->input('from');
        $to = $request->input('to');

        if ($preset === 'today') {
            $from = $to = now()->toDateString();
        } elseif ($preset === '7d') {
            $from = now()->subDays(6)->toDateString();
            $to = now()->toDateString();
        } elseif ($preset === '30d') {
            $from = now()->subDays(29)->toDateString();
            $to = now()->toDateString();
        } elseif ($preset === 'all') {
            $from = $to = null;
        }

        if (!$preset && !$from && !$to) {
            // Jika form dikirim dengan tanggal sengaja dikosongkan, artinya
            // user ingin semua periode; bukan kembali ke default 7 hari.
            if ($request->has('from') || $request->has('to')) {
                $preset = 'all';
            } else {
                $from = now()->subDays(6)->toDateString();
                $to = now()->toDateString();
                $preset = '7d';
            }
        }

        return [$from ?: null, $to ?: null, $preset];
    }

    private function filteredQuery(Request $request, $from, $to)
    {
        $query = LogActivitys::query()
            ->leftJoin('superusers as u', 'u.id', '=', 'log_activities.user_id');

        if ($request->filled('division')) {
            if ($request->input('division') === '__none__') {
                $query->whereNull('u.division');
            } else {
                $query->where('u.division', $request->input('division'));
            }
        }

        if ($request->filled('user_id')) {
            $query->where('log_activities.user_id', (int) $request->input('user_id'));
        }

        if ($from) {
            $query->whereDate('log_activities.created_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('log_activities.created_at', '<=', $to);
        }

        if ($request->filled('q')) {
            $keyword = trim($request->input('q'));

            if ($keyword !== '') {
                $query->where(function ($w) use ($keyword) {
                    $w->where('log_activities.subject', 'like', '%' . $keyword . '%')
                        ->orWhere('log_activities.url', 'like', '%' . $keyword . '%');
                });
            }
        }

        return $query;
    }
}
