@extends('superuser.app')

@section('content')
<nav class="breadcrumb bg-white push">
  <span class="breadcrumb-item">Account</span>
  <span class="breadcrumb-item active">Aktivitas Log</span>
</nav>

@php
    $divBadges = [
        'Marketing' => ['#EAF2FF', '#1D4ED8'],
        'Management' => ['#F3E8FF', '#7E22CE'],
        'Warehouse' => ['#FFF4E5', '#B45309'],
        'Developer' => ['#E8F7F0', '#047857'],
        'Finance' => ['#E7F6F8', '#0E7490'],
        'Admin' => ['#EEF2F6', '#334155'],
        'Marketing Communication' => ['#FDE8F1', '#BE185D'],
        'IT' => ['#EDEBFF', '#4338CA'],
        'Sales' => ['#FFF1F0', '#B91C1C'],
    ];
    $badge = function ($division) use ($divBadges) {
        $colors = $divBadges[$division] ?? ['#F2F4F7', '#475467'];
        return $colors;
    };

    $routeName = 'superuser.account.log_activity.index';
    $periodLabel = ($from || $to)
        ? (($from ? \Carbon\Carbon::parse($from)->format('d/m/Y') : '...') . ' – ' . ($to ? \Carbon\Carbon::parse($to)->format('d/m/Y') : '...'))
        : 'Semua periode';
    $activeDivision = request('division');
@endphp

<div class="al-wrap">
    {{-- HEADER + RINGKASAN --}}
    <div class="al-head">
        <div class="al-head-title">
            <h2>Aktivitas Log</h2>
            <p>Jejak aktivitas pengguna per divisi. Klik baris untuk melihat detail teknis.</p>
        </div>
        <div class="al-stats">
            <div class="al-stat">
                <span class="al-stat-label">Total Aktivitas</span>
                <span class="al-stat-value">{{ number_format($totalAktivitas, 0, ',', '.') }}</span>
            </div>
            <div class="al-stat">
                <span class="al-stat-label">User Aktif</span>
                <span class="al-stat-value">{{ number_format($totalUsers, 0, ',', '.') }}</span>
            </div>
            <div class="al-stat">
                <span class="al-stat-label">Divisi Terlibat</span>
                <span class="al-stat-value">{{ number_format($totalDivisi, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    {{-- FILTER --}}
    <form method="GET" action="{{ route($routeName) }}" class="al-filter">
        <div class="al-filter-presets">
            <span class="al-label">Periode</span>
            <a href="{{ route($routeName, array_merge(request()->except(['preset', 'from', 'to', 'page']), ['preset' => 'today'])) }}"
               class="al-preset {{ $activePreset === 'today' ? 'is-active' : '' }}">Hari ini</a>
            <a href="{{ route($routeName, array_merge(request()->except(['preset', 'from', 'to', 'page']), ['preset' => '7d'])) }}"
               class="al-preset {{ $activePreset === '7d' ? 'is-active' : '' }}">7 hari</a>
            <a href="{{ route($routeName, array_merge(request()->except(['preset', 'from', 'to', 'page']), ['preset' => '30d'])) }}"
               class="al-preset {{ $activePreset === '30d' ? 'is-active' : '' }}">30 hari</a>
            <a href="{{ route($routeName, array_merge(request()->except(['preset', 'from', 'to', 'page']), ['preset' => 'all'])) }}"
               class="al-preset {{ $activePreset === 'all' ? 'is-active' : '' }}">Semua</a>
            <span class="al-period">{{ $periodLabel }}</span>
        </div>

        <div class="al-filter-row">
            <div class="al-field">
                <label>Divisi</label>
                <select name="division" class="al-input">
                    <option value="">Semua divisi</option>
                    @foreach($divisions as $division)
                        <option value="{{ $division }}" {{ $activeDivision === $division ? 'selected' : '' }}>{{ $division }}</option>
                    @endforeach
                    <option value="__none__" {{ $activeDivision === '__none__' ? 'selected' : '' }}>(tanpa divisi)</option>
                </select>
            </div>

            <div class="al-field">
                <label>User</label>
                <select name="user_id" class="al-input">
                    <option value="">Semua user</option>
                    @foreach($users->groupBy(function ($u) { return $u->division ?: '(tanpa divisi)'; }) as $group => $groupUsers)
                        <optgroup label="{{ $group }}">
                            @foreach($groupUsers as $u)
                                <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->name ?: $u->username }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div class="al-field">
                <label>Dari</label>
                <input type="date" name="from" value="{{ $from }}" class="al-input">
            </div>

            <div class="al-field">
                <label>Sampai</label>
                <input type="date" name="to" value="{{ $to }}" class="al-input">
            </div>

            <div class="al-field al-field-grow">
                <label>Cari aktivitas / URL</label>
                <input type="text" name="q" value="{{ request('q') }}" class="al-input" placeholder="Contoh: Payable, SETTLE, 6K021...">
            </div>

            <div class="al-field al-field-action">
                <button type="submit" class="al-btn al-btn-primary"><i class="fa fa-filter"></i> Terapkan</button>
                <a href="{{ route($routeName) }}" class="al-btn al-btn-ghost">Reset</a>
            </div>
        </div>
    </form>

    {{-- RINGKASAN PER DIVISI --}}
    @if($summary->count())
    <div class="al-chips">
        <span class="al-label">Per divisi</span>
        @foreach($summary as $row)
            @php
                $isNone = $row->division_label === '(tanpa divisi)';
                $chipValue = $isNone ? '__none__' : $row->division_label;
                $chipColors = $badge($isNone ? null : $row->division_label);
                $isActive = $activeDivision === $chipValue;
            @endphp
            <a href="{{ route($routeName, array_merge(request()->except(['division', 'page']), ['division' => $chipValue])) }}"
               class="al-chip {{ $isActive ? 'is-active' : '' }}"
               style="{{ $isActive ? '' : 'background: '.$chipColors[0].'; color: '.$chipColors[1].';' }}">
                {{ $row->division_label }}
                <b>{{ number_format($row->total, 0, ',', '.') }}</b>
            </a>
        @endforeach
    </div>
    @endif

    {{-- TABEL --}}
    <div class="al-card">
        <div class="al-card-head">
            <div>
                <h3>Daftar Aktivitas</h3>
                <span class="al-muted">
                    Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}
                    dari {{ number_format($logs->total(), 0, ',', '.') }} aktivitas
                </span>
            </div>
        </div>

        <div class="al-table-wrap">
            <table class="al-table">
                <thead>
                    <tr>
                        <th style="width: 130px;">Waktu</th>
                        <th style="width: 170px;">Divisi</th>
                        <th style="width: 190px;">User</th>
                        <th>Aktivitas</th>
                        <th class="al-hide-sm" style="width: 130px;">IP</th>
                        <th style="width: 40px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $division = $log->user_division;
                            $colors = $badge($division);
                            $created = $log->created_at ? \Carbon\Carbon::parse($log->created_at) : null;
                        @endphp
                        <tr class="al-row">
                            <td>
                                <div class="al-time">{{ $created ? $created->format('H:i') : '-' }}</div>
                                <div class="al-date">{{ $created ? $created->format('d/m/Y') : '-' }}</div>
                            </td>
                            <td>
                                <span class="al-divbadge" style="background: {{ $colors[0] }}; color: {{ $colors[1] }};">
                                    {{ $division ?: 'tanpa divisi' }}
                                </span>
                            </td>
                            <td>
                                <div class="al-user">{{ $log->user_name ?: $log->user_username ?: 'User #'.$log->user_id }}</div>
                                @if($log->user_username)
                                    <div class="al-user-sub">{{ '@'.$log->user_username }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="al-subject" title="{{ $log->subject }}">
                                    {{ \Illuminate\Support\Str::limit($log->subject, 110) }}
                                </div>
                            </td>
                            <td class="al-hide-sm">
                                <span class="al-ip">{{ $log->ip ?: '-' }}</span>
                            </td>
                            <td class="text-right">
                                <button type="button" class="al-expand" data-target="al-detail-{{ $log->id }}" aria-expanded="false" title="Lihat detail">
                                    <i class="fa fa-chevron-down"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="al-detail-row" id="al-detail-{{ $log->id }}" hidden>
                            <td colspan="6">
                                <div class="al-detail">
                                    <div class="al-detail-item al-detail-full">
                                        <span class="al-detail-label">Aktivitas</span>
                                        <div>{{ $log->subject }}</div>
                                    </div>
                                    <div class="al-detail-item al-detail-full">
                                        <span class="al-detail-label">URL</span>
                                        <code>{{ $log->url }}</code>
                                    </div>
                                    <div class="al-detail-item">
                                        <span class="al-detail-label">Method</span>
                                        <span class="al-pill">{{ $log->method ?: '-' }}</span>
                                    </div>
                                    <div class="al-detail-item">
                                        <span class="al-detail-label">IP</span>
                                        <span>{{ $log->ip ?: '-' }}</span>
                                    </div>
                                    <div class="al-detail-item al-detail-full">
                                        <span class="al-detail-label">User Agent</span>
                                        <div class="al-detail-agent">{{ $log->agent ?: '-' }}</div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="al-empty">
                                    <i class="fa fa-inbox"></i>
                                    <strong>Tidak ada aktivitas pada filter ini.</strong>
                                    <span>Coba ubah periode, divisi, atau kata kunci.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="al-pagination">
                {{ $logs->onEachSide(1)->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<style>
    .al-wrap { --al-border: #E9ECF2; --al-muted: #667085; --al-text: #1D2939; --al-bg: #F8FAFC; }
    .al-wrap * { box-sizing: border-box; }

    .al-head {
        display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; justify-content: space-between;
        margin-bottom: 16px;
    }
    .al-head-title h2 { margin: 0; font-size: 20px; font-weight: 700; color: var(--al-text); letter-spacing: -0.01em; }
    .al-head-title p { margin: 4px 0 0; font-size: 12.5px; color: var(--al-muted); }

    .al-stats { display: grid; grid-template-columns: repeat(3, minmax(110px, 1fr)); gap: 10px; }
    .al-stat {
        background: #fff; border: 1px solid var(--al-border); border-radius: 10px;
        padding: 10px 14px; min-width: 110px;
    }
    .al-stat-label { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--al-muted); font-weight: 600; }
    .al-stat-value { display: block; margin-top: 2px; font-size: 18px; font-weight: 700; color: var(--al-text); }

    .al-label { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--al-muted); font-weight: 600; }

    .al-filter {
        background: #fff; border: 1px solid var(--al-border); border-radius: 12px;
        padding: 12px 14px; margin-bottom: 12px; box-shadow: 0 1px 2px rgba(16,24,40,.04);
    }
    .al-filter-presets { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 10px; }
    .al-preset {
        font-size: 12px; padding: 4px 12px; border-radius: 999px; border: 1px solid var(--al-border);
        color: #344054; background: #fff; text-decoration: none; transition: all .15s ease;
    }
    .al-preset:hover { border-color: #C7D2FE; color: #1D4ED8; text-decoration: none; }
    .al-preset.is-active { background: #111827; border-color: #111827; color: #fff; }
    .al-period { margin-left: auto; font-size: 12px; color: var(--al-muted); }

    .al-filter-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
    .al-field { display: flex; flex-direction: column; gap: 4px; min-width: 140px; }
    .al-field-grow { flex: 1 1 220px; }
    .al-field label { margin: 0; font-size: 11px; font-weight: 600; color: var(--al-muted); }
    .al-input {
        height: 34px; border: 1px solid var(--al-border); border-radius: 8px; padding: 0 10px;
        font-size: 13px; color: var(--al-text); background: #fff; outline: none;
    }
    .al-input:focus { border-color: #A5B4FC; box-shadow: 0 0 0 3px rgba(99,102,241,.12); }
    .al-field-action { flex-direction: row; gap: 8px; }
    .al-btn {
        height: 34px; padding: 0 14px; border-radius: 8px; font-size: 13px; font-weight: 600;
        display: inline-flex; align-items: center; gap: 6px; text-decoration: none; border: 1px solid transparent;
    }
    .al-btn-primary { background: #1D4ED8; color: #fff; }
    .al-btn-primary:hover { background: #1E40AF; color: #fff; text-decoration: none; }
    .al-btn-ghost { background: #fff; border-color: var(--al-border); color: #344054; }
    .al-btn-ghost:hover { background: var(--al-bg); color: #111827; text-decoration: none; }

    .al-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 12px; }
    .al-chips .al-label { margin-right: 4px; }
    .al-chip {
        font-size: 12px; padding: 4px 10px; border-radius: 999px; text-decoration: none;
        display: inline-flex; align-items: center; gap: 6px; border: 1px solid transparent; transition: all .15s ease;
    }
    .al-chip:hover { filter: brightness(.97); text-decoration: none; }
    .al-chip b { font-weight: 700; }
    .al-chip.is-active { background: #111827; color: #fff; }

    .al-card { background: #fff; border: 1px solid var(--al-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(16,24,40,.04); overflow: hidden; }
    .al-card-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--al-border); }
    .al-card-head h3 { margin: 0; font-size: 14px; font-weight: 700; color: var(--al-text); }
    .al-muted { font-size: 12px; color: var(--al-muted); }

    .al-table-wrap { overflow-x: auto; }
    .al-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .al-table thead th {
        font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--al-muted);
        font-weight: 600; text-align: left; padding: 10px 16px; background: #FCFCFD; border-bottom: 1px solid var(--al-border);
        white-space: nowrap;
    }
    .al-table tbody td { padding: 9px 16px; border-bottom: 1px solid #F2F4F7; font-size: 13px; color: var(--al-text); vertical-align: middle; }
    .al-row:hover { background: #FAFBFF; }

    .al-time { font-size: 13px; font-weight: 600; color: var(--al-text); }
    .al-date { font-size: 11px; color: var(--al-muted); }

    .al-divbadge { display: inline-block; font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 999px; white-space: nowrap; }

    .al-user { font-size: 13px; font-weight: 600; color: var(--al-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .al-user-sub { font-size: 11px; color: var(--al-muted); }

    .al-subject { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .al-ip { font-size: 11.5px; color: var(--al-muted); font-family: Menlo, Consolas, monospace; }

    .al-expand {
        width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--al-border);
        background: #fff; color: #475467; display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; transition: all .15s ease;
    }
    .al-expand:hover { background: var(--al-bg); }
    .al-expand i { font-size: 11px; transition: transform .15s ease; }
    .al-expand.is-open i { transform: rotate(180deg); }

    .al-detail-row td { background: #F9FAFB; }
    .al-detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 24px; padding: 4px 2px; }
    .al-detail-full { grid-column: 1 / -1; }
    .al-detail-label { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .06em; color: var(--al-muted); font-weight: 600; margin-bottom: 3px; }
    .al-detail code, .al-detail-agent { font-size: 12px; color: #344054; word-break: break-all; white-space: pre-wrap; }
    .al-pill { font-size: 11px; font-weight: 600; background: #EEF2F6; color: #334155; border-radius: 6px; padding: 2px 8px; }

    .al-empty { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 40px 16px; color: var(--al-muted); text-align: center; }
    .al-empty i { font-size: 22px; margin-bottom: 6px; color: #98A2B3; }
    .al-empty strong { font-size: 13px; color: #344054; }
    .al-empty span { font-size: 12px; }

    .al-pagination { padding: 12px 16px; border-top: 1px solid var(--al-border); background: #FCFCFD; }
    .al-pagination .pagination { margin: 0; }
    .al-pagination .page-link { font-size: 12.5px; color: #344054; border-color: var(--al-border); }
    .al-pagination .page-item.active .page-link { background: #1D4ED8; border-color: #1D4ED8; color: #fff; }

    @media (max-width: 767.98px) {
        .al-hide-sm { display: none !important; }
        .al-stats { width: 100%; }
        .al-period { width: 100%; margin-left: 0; }
        .al-detail { grid-template-columns: 1fr; }
        .al-table { min-width: 720px; }
    }
</style>
<script type="text/javascript">
    $(document).on('click', '.al-expand', function () {
        var target = document.getElementById($(this).data('target'));
        if (!target) return;
        var open = target.hidden;
        target.hidden = !open;
        $(this).toggleClass('is-open', open).attr('aria-expanded', open ? 'true' : 'false');
    });
</script>
@endpush
