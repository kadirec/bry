@extends('admin.layouts.app')

@section('title', 'İletişim Formları')

@section('content')
<div class="adm-head">
  <div>
    <h1>İletişim Formları</h1>
    <div class="meta">
      Toplam {{ $sourceCounts['all'] }} kayıt
      @foreach($sourceCounts as $key => $cnt)
        @if($key !== 'all' && $cnt > 0)
          · {{ $sourceLabels[$key] }}: <strong>{{ $cnt }}</strong>
        @endif
      @endforeach
    </div>
  </div>
</div>

@if(session('status'))
  <div class="adm-flash" style="background:#E7F4EA; color:#1F5A2C; padding:10px 14px; border-radius:8px; margin-bottom:14px;">{{ session('status') }}</div>
@endif

{{-- Kaynak Filtresi --}}
<div style="display: flex; gap: 8px; margin-bottom: 10px; flex-wrap: wrap;">
  @foreach($sourceLabels as $key => $label)
    @php
      $isActive = $source === $key;
      $params = $key === 'all' ? [] : ['source' => $key];
    @endphp
    <a href="{{ route('admin.contact-messages.index', $params) }}"
       class="adm-btn adm-btn--{{ $isActive ? '' : 'ghost' }} adm-btn--sm">
      {{ $label }} ({{ $sourceCounts[$key] ?? 0 }})
    </a>
  @endforeach
</div>

{{-- Durum Filtresi --}}
<div style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;">
  @php
    $statusBaseParams = $source !== 'all' ? ['source' => $source] : [];
  @endphp
  <a href="{{ route('admin.contact-messages.index', $statusBaseParams) }}"
     class="adm-btn adm-btn--{{ empty($activeStatus) ? '' : 'ghost' }} adm-btn--sm">
    Tümü ({{ collect($statusCounts)->sum() }})
  </a>
  @foreach($statuses as $key => $label)
    <a href="{{ route('admin.contact-messages.index', array_merge($statusBaseParams, ['status' => $key])) }}"
       class="adm-btn adm-btn--{{ $activeStatus === $key ? '' : 'ghost' }} adm-btn--sm">
      {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
    </a>
  @endforeach
</div>

{{-- PDF İstatistikleri --}}
@if(!empty($pdfStats) && $pdfStats['total'] > 0 && in_array($source, ['all', 'pdf']))
  <div class="adm-card" style="margin-bottom: 16px; padding: 14px 18px;">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
      <div>
        <div style="font-size:12px; letter-spacing:0.12em; text-transform:uppercase; color:var(--a-ink-mute); margin-bottom:4px;">
          "Bilincinle Tanış" PDF Talepleri
        </div>
        <div style="display:flex; gap:22px; flex-wrap:wrap; font-size:14px;">
          <span><strong>{{ $pdfStats['total'] }}</strong> toplam istek</span>
          <span style="color:#1F5A2C;"><strong>{{ $pdfStats['sent'] }}</strong> gönderildi</span>
          @if($pdfStats['failed'] > 0)
            <span style="color:#7E1F1F;"><strong>{{ $pdfStats['failed'] }}</strong> başarısız</span>
          @endif
          @if($pdfStats['pending'] > 0)
            <span style="color:#7E5C13;"><strong>{{ $pdfStats['pending'] }}</strong> bekliyor</span>
          @endif
          <span>·</span>
          <span><strong>{{ $pdfStats['downloaded'] }}</strong> kişi indirdi</span>
          <span><strong>{{ $pdfStats['downloads'] }}</strong> toplam indirme</span>
        </div>
      </div>
    </div>
  </div>
@endif

{{-- Toplu İşlem Barı --}}
<div id="bulk-bar" style="display:none; position:sticky; top:0; z-index:50; background:#3B2568; color:#fff; padding:10px 18px; border-radius:10px; margin-bottom:12px; align-items:center; gap:14px; flex-wrap:wrap;">
  <span id="bulk-count" style="font-size:14px; font-weight:600;"></span>
  <button type="button" id="bulk-delete-btn" style="background:#DC2626; color:#fff; border:none; padding:7px 18px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer;">
    Secilenleri Sil
  </button>
  <button type="button" id="bulk-cancel-btn" style="background:transparent; color:#fff; border:1px solid rgba(255,255,255,0.3); padding:7px 14px; border-radius:8px; font-size:13px; cursor:pointer;">
    Vazgec
  </button>
</div>

<form id="bulk-form" action="{{ route('admin.contact-messages.bulk-destroy') }}" method="POST">
  @csrf
  <div id="bulk-hidden-inputs"></div>
</form>

{{-- Tablo --}}
@if($source === 'corporate')
  {{-- Kurumsal Teklifler Tablosu --}}
  <table class="adm-table" id="inbox-table">
    <thead>
      <tr>
        <th style="width:36px;"><input type="checkbox" id="select-all" title="Tümünü seç"></th>
        <th>Tarih</th>
        <th>Ad Soyad</th>
        <th>Kurum</th>
        <th>İletişim</th>
        <th>İlgilendiği</th>
        <th>Durum</th>
        <th class="actions">Eylem</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $item)
        <tr>
          <td><input type="checkbox" class="row-cb" value="corporate:{{ $item->id }}"></td>
          <td class="muted" style="white-space: nowrap;">{{ $item->created_at->format('d.m.Y') }}<br><small>{{ $item->created_at->format('H:i') }}</small></td>
          <td><strong>{{ $item->name }}</strong></td>
          <td>{{ $item->company }}</td>
          <td>
            <div><a href="mailto:{{ $item->email }}">{{ $item->email }}</a></div>
            <div><a href="tel:{{ $item->phone }}">{{ $item->phone }}</a></div>
          </td>
          <td>{{ $item->program ?? '—' }}</td>
          <td>
            @php
              $statusStyles = [
                'new'         => ['bg' => '#FBE8E8', 'fg' => '#7E1F1F'],
                'in_progress' => ['bg' => '#F1ECDD', 'fg' => '#7E5C13'],
                'done'        => ['bg' => '#E7F4EA', 'fg' => '#1F5A2C'],
                'archived'    => ['bg' => '#ECECEC', 'fg' => '#444'],
              ];
              $s = $statusStyles[$item->status] ?? $statusStyles['new'];
            @endphp
            <span style="display:inline-block; padding:3px 10px; background:{{ $s['bg'] }}; color:{{ $s['fg'] }}; border-radius:999px; font-size:12px;">{{ $item->statusLabel() }}</span>
          </td>
          <td class="actions">
            <a class="adm-btn adm-btn--ghost adm-btn--sm" href="{{ route('admin.corporate-leads.show', $item) }}">Aç</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="muted">Henüz kurumsal teklif talebi gelmedi.</td></tr>
      @endforelse
    </tbody>
  </table>

@elseif($source === 'all')
  {{-- Birleşik Tablo (Tümü) --}}
  <table class="adm-table" id="inbox-table">
    <thead>
      <tr>
        <th style="width:36px;"><input type="checkbox" id="select-all" title="Tümünü seç"></th>
        <th>Tarih</th>
        <th>Tür</th>
        <th>Ad Soyad</th>
        <th>İletişim</th>
        <th>Detay</th>
        <th>Durum</th>
        <th class="actions">Eylem</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $item)
        @php
          $isCorporate = ($item->_source ?? '') === 'corporate';
          $isPdf = ($item->_source ?? '') === 'pdf';
          $cbValue = $isCorporate ? 'corporate:' . $item->id : 'contact:' . $item->id;

          $typeLabels = [
            'contact'   => ['text' => 'İletişim',  'bg' => '#E8EDFA', 'fg' => '#2D4A8C'],
            'corporate' => ['text' => 'Kurumsal',  'bg' => '#F1ECDD', 'fg' => '#7E5C13'],
            'pdf'       => ['text' => 'PDF',       'bg' => '#EDE7F6', 'fg' => '#5E35B1'],
          ];
          $t = $typeLabels[$item->_source] ?? $typeLabels['contact'];

          $statusStyles = [
            'new'         => ['bg' => '#FBE8E8', 'fg' => '#7E1F1F'],
            'in_progress' => ['bg' => '#F1ECDD', 'fg' => '#7E5C13'],
            'done'        => ['bg' => '#E7F4EA', 'fg' => '#1F5A2C'],
            'archived'    => ['bg' => '#ECECEC', 'fg' => '#444'],
          ];
          $s = $statusStyles[$item->status] ?? $statusStyles['new'];
        @endphp
        <tr>
          <td><input type="checkbox" class="row-cb" value="{{ $cbValue }}"></td>
          <td class="muted" style="white-space: nowrap;">{{ $item->created_at->format('d.m.Y') }}<br><small>{{ $item->created_at->format('H:i') }}</small></td>
          <td>
            <span style="display:inline-block; padding:3px 10px; background:{{ $t['bg'] }}; color:{{ $t['fg'] }}; border-radius:999px; font-size:11px; white-space:nowrap;">{{ $t['text'] }}</span>
          </td>
          <td><strong>{{ $item->name }}</strong></td>
          <td>
            <div><a href="mailto:{{ $item->email }}">{{ $item->email }}</a></div>
            <div><a href="tel:{{ $item->phone }}">{{ $item->phone }}</a></div>
          </td>
          <td style="max-width:260px;">
            @if($isCorporate)
              <div>{{ $item->company }}</div>
              @if($item->program)
                <div style="font-size:12px; color:var(--a-ink-mute); margin-top:3px;">{{ $item->program }}</div>
              @endif
            @else
              <div>{{ $item->subject ?? '—' }}</div>
              @if($item->source_label || $item->source_url)
                <div style="font-size:12px; color:var(--a-ink-mute); margin-top:3px;">{{ $item->sourceDisplay() }}</div>
              @endif
            @endif
          </td>
          <td>
            <span style="display:inline-block; padding:3px 10px; background:{{ $s['bg'] }}; color:{{ $s['fg'] }}; border-radius:999px; font-size:12px;">{{ $item->statusLabel() }}</span>
          </td>
          <td class="actions">
            @if($isCorporate)
              <a class="adm-btn adm-btn--ghost adm-btn--sm" href="{{ route('admin.corporate-leads.show', $item) }}">Aç</a>
            @else
              <a class="adm-btn adm-btn--ghost adm-btn--sm" href="{{ route('admin.contact-messages.show', $item) }}">Aç</a>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="muted">Henüz kayıt yok.</td></tr>
      @endforelse
    </tbody>
  </table>

@else
  {{-- İletişim Formları / PDF Tablosu --}}
  <table class="adm-table" id="inbox-table">
    <thead>
      <tr>
        <th style="width:36px;"><input type="checkbox" id="select-all" title="Tümünü seç"></th>
        <th>Tarih</th>
        <th>Ad Soyad</th>
        <th>İletişim</th>
        <th>Konu / Kaynak</th>
        <th>Mail</th>
        @if($source === 'pdf')
          <th>PDF İndirme</th>
        @endif
        <th>Durum</th>
        <th class="actions">Eylem</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $msg)
        <tr>
          <td><input type="checkbox" class="row-cb" value="contact:{{ $msg->id }}"></td>
          <td class="muted" style="white-space: nowrap;">{{ $msg->created_at->format('d.m.Y') }}<br><small>{{ $msg->created_at->format('H:i') }}</small></td>
          <td><strong>{{ $msg->name }}</strong></td>
          <td>
            <div><a href="mailto:{{ $msg->email }}">{{ $msg->email }}</a></div>
            <div><a href="tel:{{ $msg->phone }}">{{ $msg->phone }}</a></div>
          </td>
          <td style="max-width:260px;">
            <div>{{ $msg->subject ?? '—' }}</div>
            @if($msg->source_url || $msg->source_label)
              <div style="font-size:12px; margin-top:3px;">
                <a href="{{ $msg->source_url ?: '#' }}" target="_blank" rel="noopener" style="color:var(--a-ink-mute);">{{ $msg->sourceDisplay() }}</a>
              </div>
            @endif
          </td>
          <td style="white-space: nowrap;">
            @php
              $mailStyles = [
                'sent'    => ['bg' => '#E7F4EA', 'fg' => '#1F5A2C', 'icon' => '✓'],
                'failed'  => ['bg' => '#FBE8E8', 'fg' => '#7E1F1F', 'icon' => '⚠'],
                'pending' => ['bg' => '#F1ECDD', 'fg' => '#7E5C13', 'icon' => '⏳'],
                'skipped' => ['bg' => '#ECECEC', 'fg' => '#666',    'icon' => '—'],
              ];
              $ms = $mailStyles[$msg->mail_status] ?? $mailStyles['pending'];
            @endphp
            <span title="{{ $msg->mail_last_error }}" style="display:inline-block; padding:3px 9px; background:{{ $ms['bg'] }}; color:{{ $ms['fg'] }}; border-radius:999px; font-size:11.5px;">
              {{ $ms['icon'] }} {{ $msg->mailStatusLabel() }}
            </span>
            @if($msg->mail_sent_at)
              <div style="font-size:11px; color:var(--a-ink-mute); margin-top:2px;">{{ $msg->mail_sent_at->format('d.m H:i') }}</div>
            @endif
          </td>
          @if($source === 'pdf')
            <td style="white-space: nowrap;">
              @if($msg->isPdfRequest())
                @if($msg->pdf_download_count > 0)
                  <strong style="color:#1F5A2C;">{{ $msg->pdf_download_count }}×</strong>
                  <div style="font-size:11px; color:var(--a-ink-mute); margin-top:2px;">
                    {{ optional($msg->pdf_last_downloaded_at)->format('d.m H:i') }}
                  </div>
                @else
                  <span class="muted">henüz indirilmedi</span>
                @endif
              @else
                <span class="muted">—</span>
              @endif
            </td>
          @endif
          <td>
            @php
              $statusStyles = [
                'new'         => ['bg' => '#FBE8E8', 'fg' => '#7E1F1F'],
                'in_progress' => ['bg' => '#F1ECDD', 'fg' => '#7E5C13'],
                'done'        => ['bg' => '#E7F4EA', 'fg' => '#1F5A2C'],
                'archived'    => ['bg' => '#ECECEC', 'fg' => '#444'],
              ];
              $s = $statusStyles[$msg->status] ?? $statusStyles['new'];
            @endphp
            <span style="display:inline-block; padding:3px 10px; background:{{ $s['bg'] }}; color:{{ $s['fg'] }}; border-radius:999px; font-size:12px;">{{ $msg->statusLabel() }}</span>
          </td>
          <td class="actions">
            <a class="adm-btn adm-btn--ghost adm-btn--sm" href="{{ route('admin.contact-messages.show', $msg) }}">Aç</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="{{ $source === 'pdf' ? 9 : 8 }}" class="muted">Henüz mesaj yok.</td></tr>
      @endforelse
    </tbody>
  </table>
@endif

<div style="margin-top: 16px;">
  {{ $items->links() }}
</div>

<script>
(function() {
  const selectAll = document.getElementById('select-all');
  const bulkBar   = document.getElementById('bulk-bar');
  const bulkCount = document.getElementById('bulk-count');
  const bulkForm  = document.getElementById('bulk-form');
  const bulkInputs = document.getElementById('bulk-hidden-inputs');

  if (!selectAll) return;

  function getCheckboxes() {
    return document.querySelectorAll('.row-cb');
  }

  function getChecked() {
    return document.querySelectorAll('.row-cb:checked');
  }

  function updateBar() {
    const checked = getChecked();
    const count = checked.length;
    if (count > 0) {
      bulkBar.style.display = 'flex';
      bulkCount.textContent = count + ' kayıt seçildi';
    } else {
      bulkBar.style.display = 'none';
    }
    // Update select-all state
    const all = getCheckboxes();
    selectAll.checked = all.length > 0 && checked.length === all.length;
    selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
  }

  selectAll.addEventListener('change', function() {
    getCheckboxes().forEach(function(cb) { cb.checked = selectAll.checked; });
    updateBar();
  });

  document.getElementById('inbox-table').addEventListener('change', function(e) {
    if (e.target.classList.contains('row-cb')) updateBar();
  });

  document.getElementById('bulk-cancel-btn').addEventListener('click', function() {
    selectAll.checked = false;
    getCheckboxes().forEach(function(cb) { cb.checked = false; });
    updateBar();
  });

  document.getElementById('bulk-delete-btn').addEventListener('click', function() {
    const checked = getChecked();
    if (checked.length === 0) return;
    if (!confirm(checked.length + ' kayıt silinecek. Emin misiniz?')) return;

    bulkInputs.innerHTML = '';
    checked.forEach(function(cb) {
      var input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'ids[]';
      input.value = cb.value;
      bulkInputs.appendChild(input);
    });
    bulkForm.submit();
  });
})();
</script>
@endsection
