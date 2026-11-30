@extends('superuser.app')

@section('content')
<div class="enrich-wrap">
  <div class="enrich-head">
    <h5>Hasil &amp; Verifikasi</h5>
    <small>Periksa versi kandidat dan sumber sebelum menyetujui. Referensi aktif tidak berubah saat kandidat dibuat atau ditolak.</small>
  </div>

  @include('superuser.enrichment._tabs', ['activeTab' => 'hasil'])

  <div class="enrich-card">
    <div class="enrich-toolbar">
      <div class="enrich-pills">
        <a class="enrich-pill {{ !request('filter') ? 'active' : '' }}" href="{{ route('superuser.enrichment.results') }}">
          Semua <span class="count">{{ $counts['all'] ?? 0 }}</span>
        </a>
        <a class="enrich-pill {{ request('filter') == 'needs_review' ? 'active' : '' }}" href="{{ route('superuser.enrichment.results', ['filter' => 'needs_review']) }}">
          Perlu Review <span class="count">{{ $counts['needs_review'] ?? 0 }}</span>
        </a>
        <a class="enrich-pill {{ request('filter') == 'pending' ? 'active' : '' }}" href="{{ route('superuser.enrichment.results', ['filter' => 'pending']) }}">
          Pending <span class="count">{{ $counts['pending'] ?? 0 }}</span>
        </a>
        <a class="enrich-pill {{ request('filter') == 'verified' ? 'active' : '' }}" href="{{ route('superuser.enrichment.results', ['filter' => 'verified']) }}">
          Verified <span class="count">{{ $counts['verified'] ?? 0 }}</span>
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover enrich-table results-table">
        <colgroup>
          <col style="width:30%">
          <col style="width:9%">
          <col style="width:7%">
          <col style="width:9%">
          <col style="width:11%">
          <col style="width:10%">
          <col style="width:16%">
        </colgroup>
        <thead>
          <tr>
            <th>Parfum Acuan</th>
            <th class="col-mid">Match</th>
            <th class="col-mid">Tahun</th>
            <th class="col-mid">Confidence</th>
            <th class="col-mid">Cross-check</th>
            <th class="col-mid">Status</th>
            <th class="col-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($references as $reference)
          <tr>
            <td>
              <div class="enrich-name">{{ $reference->brand }}</div>
              <div class="enrich-sub">{{ $reference->searah }}</div>
            </td>
            @php
              $latestCandidate = $reference->candidates->first();
              $candidateMatch = $latestCandidate ? ($latestCandidate->payload['match']['status'] ?? null) : null;
            @endphp
            <td class="col-mid">
              @if ($reference->match_status === 'found')
                <span class="badge-soft green">found</span>
              @elseif ($reference->match_status === 'ambiguous')
                <span class="badge-soft amber">ambiguous</span>
              @elseif ($reference->match_status === 'not_found')
                <span class="badge-soft gray">not_found</span>
              @else
                <span class="badge-soft red">?</span>
              @endif
              @if ($latestCandidate)
                <div class="small text-muted">kandidat: {{ $candidateMatch ?: '-' }}</div>
              @endif
            </td>
            <td class="col-mid">{{ $reference->release_year ?: '-' }}</td>
            <td class="col-mid">{{ $reference->confidence ?: '-' }}</td>
            <td class="col-mid">{{ $reference->reference_notes_status ?: '-' }}</td>
            <td class="col-mid">
              @if ($reference->status === \App\Entities\Enrichment\FragranceReference::STATUS['VERIFIED'])
                <span class="badge-soft green">verified</span>
              @elseif ($reference->status === \App\Entities\Enrichment\FragranceReference::STATUS['REJECTED'])
                <span class="badge-soft red">ditolak</span>
              @else
                <span class="badge-soft amber">pending</span>
              @endif
              @if ($reference->needs_review || $reference->candidates->where('status', 'pending')->count())
                <span class="badge-soft amber" title="Ada kandidat perlu review"><i class="fas fa-exclamation"></i> kandidat</span>
              @endif
            </td>
            <td class="col-end text-nowrap">
              <button type="button" class="btn btn-sm btn-outline-success btn-action" data-id="{{ $reference->id }}" data-url="{{ route('superuser.enrichment.verify') }}" title="Verifikasi referensi aktif lama" aria-label="Verifikasi referensi aktif {{ $reference->brand }} {{ $reference->searah }}">
                <i class="fas fa-check"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-danger btn-action" data-id="{{ $reference->id }}" data-url="{{ route('superuser.enrichment.reject') }}" title="Tolak" aria-label="Tolak {{ $reference->brand }} {{ $reference->searah }}">
                <i class="fas fa-times"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary btn-detail" data-target="#detail-{{ $reference->id }}" title="Detail" aria-label="Detail {{ $reference->brand }} {{ $reference->searah }}">
                <i class="fas fa-eye"></i>
              </button>
            </td>
          </tr>
          <tr class="detail-row d-none" id="detail-{{ $reference->id }}">
            <td colspan="7" class="bg-light">
              <div class="detail-wrap">
                <div>
                  @if (!empty($provenance[$reference->id]))
                  @php $prov = $provenance[$reference->id]; @endphp
                  <p class="mb-10"><strong>Sumber data:</strong> {{ isset($driverLabels[$prov->driver]) ? $driverLabels[$prov->driver] : $prov->driver }} &middot; <span class="text-muted">{{ $prov->model }}</span> &middot; {{ $prov->created_at->format('d/m/Y H:i') }}</p>
                  @endif
                  <p class="mb-10"><strong>Matched:</strong> {{ $reference->matched_brand }} &mdash; {{ $reference->matched_name }} ({{ $reference->concentration }})</p>
                  @if ($reference->match_note)
                  <p class="mb-10"><strong>Match note:</strong> {{ $reference->match_note }}</p>
                  @endif
                  <p class="mb-10"><strong>Gender:</strong> {{ $reference->gender_target ?: '-' }} &nbsp; <strong>Family:</strong> {{ $reference->scent_family ?: '-' }}</p>
                  @if ($reference->perfumers && count($reference->perfumers))
                  <p class="mb-10"><strong>Perfumers:</strong> {{ implode(', ', $reference->perfumers) }}</p>
                  @endif
                  <p class="mb-10"><strong>Deskripsi (ID):</strong> {{ $reference->description_id ?: '-' }}</p>
                  <p class="mb-10"><strong>Tags:</strong><br>
                    <span class="text-muted">mood:</span> {{ $reference->tags_mood ? implode(', ', $reference->tags_mood) : '-' }}<br>
                    <span class="text-muted">season:</span> {{ $reference->tags_season ? implode(', ', $reference->tags_season) : '-' }}<br>
                    <span class="text-muted">time:</span> {{ $reference->tags_time_of_day ? implode(', ', $reference->tags_time_of_day) : '-' }}
                  </p>
                </div>
                <div>
                  <p class="mb-10"><strong>Accords:</strong>
                    @if ($reference->accords && count($reference->accords))
                      {{ $reference->accords->sortBy('pivot.prominence')->pluck('name')->implode(', ') }}
                    @else
                      -
                    @endif
                  </p>
                  <p class="mb-10"><strong>Notes top:</strong> {{ $reference->notes_top ? implode(', ', $reference->notes_top) : '-' }}</p>
                  <p class="mb-10"><strong>Notes middle:</strong> {{ $reference->notes_middle ? implode(', ', $reference->notes_middle) : '-' }}</p>
                  <p class="mb-10"><strong>Notes base:</strong> {{ $reference->notes_base ? implode(', ', $reference->notes_base) : '-' }}</p>
                  <p class="mb-10"><strong>Sources:</strong>
                    @if ($reference->sources && count($reference->sources))
                    <ul class="pl-20 mb-0">
                      @foreach ($reference->sources as $source)
                      @if (isset($source['url']) && is_string($source['url']) && filter_var($source['url'], FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($source['url'], PHP_URL_SCHEME)), ['http', 'https'], true))
                      <li><a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ isset($source['title']) ? \Illuminate\Support\Str::limit($source['title'], 60) : $source['url'] }}</a></li>
                      @else
                      <li>Sumber tidak valid</li>
                      @endif
                      @endforeach
                    </ul>
                    @else
                      -
                    @endif
                  </p>
                  @if ($reference->notes_differences && count($reference->notes_differences))
                  <p class="mb-10"><strong>Perbedaan dengan notes internal:</strong><br>{{ implode('<br>', array_map('e', $reference->notes_differences)) }}</p>
                  @endif
                  @if ($reference->review_reasons && count($reference->review_reasons))
                  <p class="mb-10 text-warning"><strong>Alasan review:</strong><br>{{ implode('<br>', array_map('e', $reference->review_reasons)) }}</p>
                  @endif
                </div>
              </div>
              <hr>
              <h6>Riwayat kandidat</h6>
              @forelse ($reference->candidates as $candidate)
              <div class="border rounded p-10 mb-10 candidate" data-id="{{ $candidate->id }}">
                <strong>Kandidat #{{ $candidate->id }}</strong> &middot; {{ $candidate->status }} &middot; {{ $candidate->created_at->format('d/m/Y H:i') }}
                &middot; Dasar revisi {{ $candidate->base_revision }} / aktif {{ $reference->revision }}
                @if ($candidate->log)
                &middot; {{ $candidate->log->driver }} / {{ $candidate->log->model }}
                @endif
                @if ($candidate->reviewed_at)
                &middot; Ditinjau {{ $candidate->reviewed_at->format('d/m/Y H:i') }} oleh ID {{ $candidate->reviewed_by ?: '-' }}
                @endif
                @if ($candidate->status === 'pending' && $candidate->base_revision !== $reference->revision)
                <span class="text-danger">Kedaluwarsa; jalankan ulang.</span>
                @endif
                <details class="mt-10"><summary>Data kandidat dan validasi</summary>
                  <pre style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ json_encode(['hasil' => $candidate->payload, 'validasi' => $candidate->validation, 'produk' => $candidate->products, 'sumber_ditinjau' => $candidate->reviewed_sources], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
                @if ($candidate->previous_snapshot)
                <details><summary>Snapshot referensi sebelum persetujuan</summary>
                  <pre style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ json_encode($candidate->previous_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </details>
                @endif
                @if ($candidate->status === 'pending')
                <p class="small mt-10 mb-0">Periksa data dan masukkan dua URL sumber berbeda yang relevan. Persetujuan akan mengganti referensi aktif.</p>
                <input type="url" class="form-control form-control-sm candidate-source mt-10" placeholder="URL sumber pertama" value="{{ $candidate->payload['verification']['sources'][0]['url'] ?? '' }}">
                <input type="url" class="form-control form-control-sm candidate-source mt-10" placeholder="URL sumber kedua" value="{{ $candidate->payload['verification']['sources'][1]['url'] ?? '' }}">
                <button type="button" class="btn btn-sm btn-success mt-10 btn-candidate-approve" data-url="{{ route('superuser.enrichment.candidate.approve') }}">Setujui dan terapkan</button>
                <button type="button" class="btn btn-sm btn-outline-danger mt-10 btn-candidate-reject" data-url="{{ route('superuser.enrichment.candidate.reject') }}">Tolak kandidat</button>
                @endif
              </div>
              @empty
              <p class="text-muted">Belum ada kandidat baru.</p>
              @endforelse
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="7">
              <div class="enrich-empty">
                <i class="fa fa-clipboard"></i>
                Belum ada hasil. Jalankan produk dari tab <strong>Jalankan</strong>.
              </div>
            </td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($references->hasPages())
    <div class="px-15 py-10 border-top">
      {{ $references->links() }}
    </div>
    @endif
  </div>
</div>
@endsection

@push('styles')
<style>
  .results-table { table-layout: fixed; }
  .results-table th, .results-table td { overflow-wrap: anywhere; }
  .detail-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 28px; font-size: .82rem; }
  .detail-wrap p { margin-bottom: 4px; }
  .detail-wrap ul { margin-bottom: 0; }
  .btn-action, .btn-detail { min-height: 30px; min-width: 34px; }
  @media (max-width: 991.98px) {
    .detail-wrap { grid-template-columns: 1fr; }
    .results-table { min-width: 880px; }
  }
</style>
@endpush

@push('scripts')
<script>
  $('.btn-detail').on('click', function () {
    $($(this).data('target')).toggleClass('d-none');
  });

  $('.btn-candidate-approve, .btn-candidate-reject').on('click', function () {
    var btn = $(this);
    var candidate = btn.closest('.candidate');
    var approve = btn.hasClass('btn-candidate-approve');
    if (approve && !confirm('Pastikan data dan sumber telah diperiksa. Terapkan kandidat ini sebagai referensi aktif?')) {
      return;
    }
    var data = { id: candidate.data('id') };
    if (approve) {
      data.sources = candidate.find('.candidate-source').map(function () { return $(this).val().trim(); }).get();
    }
    btn.prop('disabled', true);
    $.ajax({ url: btn.data('url'), method: 'POST', data: data, dataType: 'JSON' })
      .done(function () { window.location.reload(); })
      .fail(function (xhr) {
        btn.prop('disabled', false);
        var notification = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.notification;
        alert(notification ? notification.content : 'Request gagal (HTTP ' + xhr.status + ')');
      });
  });

  $('.btn-action').on('click', function () {
    var btn = $(this);
    btn.prop('disabled', true);
    $.ajax({
      url: btn.data('url'),
      method: 'POST',
      data: { id: btn.data('id') },
      dataType: 'JSON'
    }).done(function () {
      window.location.reload();
    }).fail(function (xhr) {
      btn.prop('disabled', false);
      var message = 'Request gagal (HTTP ' + xhr.status + ')';
      if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.notification) {
        message = xhr.responseJSON.data.notification.content;
      }
      alert(message);
    });
  });
</script>
@endpush
