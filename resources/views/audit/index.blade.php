@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $pageSubtitle)

@section('content')
    @php
        $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag;
        $hasRangeFilter = ($filters['tanggal_dari'] ?? '') !== '' || ($filters['tanggal_sampai'] ?? '') !== '';
    @endphp

    @if ($viewErrors->any())
        <x-alert variant="danger" icon="alert">
            {{ $viewErrors->first() }}
        </x-alert>
    @endif

    <div class="card">
        <div class="panel-header">
            <div>
                <div class="panel-title">Riwayat Perubahan / Audit Log</div>
                <div class="panel-sub">Catatan kronologis aktivitas perubahan data sistem yang tersimpan permanen.</div>
            </div>

            <x-badge variant="info">
                <x-icon name="lock" :size="13" />
                <span>Terkunci</span>
            </x-badge>
        </div>

        <div class="toolbar">
            <form
                method="GET"
                action="{{ route('audit.index') }}"
                id="auditFilterForm"
                class="flex flex-wrap items-center gap-2 flex-1"
            >
                <input
                    type="date"
                    name="tanggal"
                    id="auditTanggalInput"
                    aria-label="Filter tanggal audit"
                    class="input-field input-sm"
                    style="max-width: 165px;"
                    value="{{ $filters['tanggal'] }}"
                />

                <select
                    name="jenis"
                    id="auditJenisSelect"
                    aria-label="Filter jenis perubahan"
                    class="select-field input-sm"
                    style="max-width: 215px;"
                >
                    <option value="">Semua Jenis Perubahan</option>
                    @foreach ($jenisOptions as $jenisOption)
                        <option value="{{ $jenisOption }}" @selected($filters['jenis'] === $jenisOption)>
                            {{ $jenisOption }}
                        </option>
                    @endforeach
                </select>

                <input
                    type="text"
                    name="pelaku"
                    id="audActorInput"
                    aria-label="Filter nama pelaku"
                    class="input-field input-sm"
                    style="max-width: 230px;"
                    placeholder="Filter nama pelaku..."
                    value="{{ $filters['pelaku'] }}"
                />

                <button
                    type="button"
                    id="toggleAuditRangeBtn"
                    class="btn btn-xs {{ $hasRangeFilter ? 'btn-tint' : 'btn-outline' }}"
                    aria-expanded="{{ $hasRangeFilter ? 'true' : 'false' }}"
                    aria-controls="auditDateRangeBox"
                    title="Filter menggunakan rentang tanggal mulai dan selesai"
                >
                    Rentang Tanggal
                </button>

                @if ($hasActiveFilter)
                    <a href="{{ route('audit.index') }}" class="btn btn-outline btn-sm">
                        Reset
                    </a>
                @endif

                <div
                    id="auditDateRangeBox"
                    class="{{ $hasRangeFilter ? 'flex' : 'hidden' }} flex-wrap items-center gap-2 w-full pt-1"
                >
                    <span class="text-[0.75rem] font-semibold text-pharmacy-muted">Periode:</span>
                    <input
                        type="date"
                        name="tanggal_dari"
                        id="auditTanggalDariInput"
                        aria-label="Filter tanggal mulai"
                        class="input-field input-sm"
                        style="max-width: 165px;"
                        value="{{ $filters['tanggal_dari'] }}"
                    />
                    <span class="text-[0.75rem] text-pharmacy-muted">s.d.</span>
                    <input
                        type="date"
                        name="tanggal_sampai"
                        id="auditTanggalSampaiInput"
                        aria-label="Filter tanggal selesai"
                        class="input-field input-sm"
                        style="max-width: 165px;"
                        value="{{ $filters['tanggal_sampai'] }}"
                    />
                    <button type="submit" class="btn btn-tint btn-xs">
                        Terapkan Rentang
                    </button>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table-apm">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pelaku</th>
                        <th>Jenis Perubahan</th>
                        <th>Referensi</th>
                        <th>Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="mono" style="width: 108px;">
                                {{ $log->formattedWaktu() }}
                            </td>
                            <td>
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    <strong>{{ $log->namaPelaku() }}</strong>
                                    <x-badge variant="muted">{{ $log->role_snapshot }}</x-badge>
                                </div>
                            </td>
                            <td>
                                <x-badge :variant="$log->badgeVariant()">
                                    {{ $log->aktivitas }}
                                </x-badge>
                            </td>
                            <td class="mono" style="width: 130px;">
                                <strong>{{ $log->referensi }}</strong>
                            </td>
                            <td class="text-[0.81rem]">
                                {{ $log->formattedKeterangan() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div>Tidak ada catatan audit untuk filter terpilih.</div>
                                    @if ($hasActiveFilter)
                                        <a href="{{ route('audit.index') }}" class="btn btn-outline btn-xs">
                                            Reset Filter
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $logs->hasPages())
            <div class="px-4 py-3 border-t border-pharmacy-border flex flex-wrap items-center justify-between gap-2 text-[0.78rem] text-pharmacy-muted">
                <div>
                    Menampilkan <strong class="text-pharmacy-text">{{ $logs->firstItem() }}–{{ $logs->lastItem() }}</strong>
                    dari <strong class="text-pharmacy-text">{{ $logs->total() }}</strong> catatan perubahan
                </div>
                <div class="flex items-center gap-1.5">
                    @if ($logs->onFirstPage())
                        <span class="btn btn-outline btn-xs opacity-50 pointer-events-none">Sebelumnya</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}" class="btn btn-outline btn-xs">Sebelumnya</a>
                    @endif

                    <span class="px-2 font-semibold text-pharmacy-text mono">
                        Hal. {{ $logs->currentPage() }} / {{ $logs->lastPage() }}
                    </span>

                    @if ($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" class="btn btn-outline btn-xs">Berikutnya</a>
                    @else
                        <span class="btn btn-outline btn-xs opacity-50 pointer-events-none">Berikutnya</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('auditFilterForm');
            const tanggalInp = document.getElementById('auditTanggalInput');
            const jenisSel = document.getElementById('auditJenisSelect');
            const actorInp = document.getElementById('audActorInput');
            const rangeBtn = document.getElementById('toggleAuditRangeBtn');
            const rangeBox = document.getElementById('auditDateRangeBox');
            const dariInp = document.getElementById('auditTanggalDariInput');
            const sampaiInp = document.getElementById('auditTanggalSampaiInput');

            if (!form) {
                return;
            }

            const submitForm = () => {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            };

            tanggalInp?.addEventListener('change', () => {
                if (tanggalInp.value !== '') {
                    if (dariInp) {
                        dariInp.value = '';
                    }
                    if (sampaiInp) {
                        sampaiInp.value = '';
                    }
                }
                submitForm();
            });

            jenisSel?.addEventListener('change', submitForm);

            let actorDebounce = null;
            actorInp?.addEventListener('input', () => {
                window.clearTimeout(actorDebounce);
                actorDebounce = window.setTimeout(() => {
                    try {
                        window.sessionStorage.setItem('apm_focus_audit_actor', '1');
                    } catch {
                        // Abaikan pembatasan storage
                    }
                    submitForm();
                }, 420);
            });

            try {
                if (window.sessionStorage.getItem('apm_focus_audit_actor') === '1' && actorInp) {
                    window.sessionStorage.removeItem('apm_focus_audit_actor');
                    actorInp.focus({ preventScroll: true });
                    const len = actorInp.value.length;
                    actorInp.setSelectionRange(len, len);
                }
            } catch {
                // Abaikan pembatasan storage
            }

            rangeBtn?.addEventListener('click', () => {
                if (!rangeBox) {
                    return;
                }
                const willShow = rangeBox.classList.contains('hidden');
                rangeBox.classList.toggle('hidden', !willShow);
                rangeBox.classList.toggle('flex', willShow);
                rangeBtn.setAttribute('aria-expanded', String(willShow));
                if (willShow && dariInp) {
                    dariInp.focus();
                }
            });
        });
    </script>
@endpush
