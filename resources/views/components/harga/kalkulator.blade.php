@php
    $rp = static function (float|int $amount): string {
        $rounded = (int) round($amount);

        return ($rounded < 0 ? '-Rp ' : 'Rp ').number_format(abs($rounded), 0, ',', '.');
    };

    $fmtPct = static function (float $pct): string {
        $str = number_format($pct, 2, '.', '');

        return rtrim(rtrim($str, '0'), '.');
    };

    $uid = 'harga-calc-'.$barang->id_barang;
@endphp

@pushOnce('styles')
    <style>
        .apm-harga-wrap {
            --apm-primary: var(--color-primary, #0F8A43);
            --apm-primary-btn: var(--color-primary-btn, #0B7A3B);
            --apm-primary-hover: var(--color-primary-hover, #0B6B34);
            --apm-primary-ink: var(--color-primary-ink, #0B6B34);
            --apm-tint: var(--color-tint, #D8ECD9);
            --apm-bg: var(--color-bg, #F6FAF7);
            --apm-surface: var(--color-surface, #FFFFFF);
            --apm-border: var(--color-border, #D8E4DD);
            --apm-text: var(--color-text-primary, #162921);
            --apm-muted: var(--color-text-muted, #5A7067);
            --apm-warning: var(--color-warning, #92400E);
            --apm-warning-bg: var(--color-warning-bg, #FEF3C7);
            --apm-danger: var(--color-danger, #B91C1C);
            --apm-danger-bg: var(--color-danger-bg, #FEE2E2);
            --apm-success: var(--color-success, #0B6B34);
            --apm-success-bg: var(--color-success-bg, #E6F4EA);
        }

        .apm-harga-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            align-items: start;
        }

        .apm-harga-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .apm-calc-steps {
            display: flex;
            flex-direction: column;
            gap: 0.42rem;
            background: var(--apm-bg);
            border: 1px solid var(--apm-border);
            border-radius: 8px;
            padding: 0.85rem 1rem;
            font-size: 0.83rem;
            color: var(--apm-text);
        }

        .apm-calc-step-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            padding: 0.18rem 0;
        }

        .apm-calc-step-row.highlight {
            border-top: 1px dashed var(--apm-border);
            margin-top: 0.25rem;
            padding-top: 0.55rem;
            font-weight: 800;
            color: var(--apm-primary-ink);
            font-size: 0.94rem;
        }

        .apm-calc-custom-box {
            padding: 0.85rem;
            background: var(--apm-bg);
            border: 1px solid var(--apm-border);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }

        .apm-calc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.83rem;
        }

        .apm-calc-table th {
            text-align: left;
            padding: 0.62rem 0.75rem;
            font-size: 0.71rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--apm-muted);
            background-color: var(--apm-bg);
            border-bottom: 1px solid var(--apm-border);
            white-space: nowrap;
        }

        .apm-calc-table td {
            padding: 0.62rem 0.75rem;
            border-bottom: 1px solid var(--apm-border);
            vertical-align: middle;
        }

        .apm-calc-table tbody tr:hover {
            background-color: rgba(216, 236, 217, 0.24);
        }

        .apm-mono {
            font-variant-numeric: tabular-nums;
        }

        @media (max-width: 960px) {
            .apm-harga-grid-2,
            .apm-harga-grid-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endPushOnce

<div
    id="{{ $uid }}"
    class="apm-harga-wrap"
    data-harga-calculator
    data-mode="{{ $isConsignment ? 'consignment' : 'standard' }}"
    data-min-margin="{{ $minMargin }}"
    data-max-margin="{{ $maxMargin }}"
    data-satuan-jual="{{ $satuanJual }}"
    data-satuan-beli="{{ $satuanBeli }}"
    data-calculate-url="{{ route('barang.harga.calculate', $barang) }}"
>
    @if ($errors->any())
        <div class="mb-4">
            <x-alert variant="danger" icon="alert">
                <strong>Validasi gagal:</strong>
                <ul class="mt-1 list-disc pl-5 text-[0.8rem]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        </div>
    @endif

    @if ($isConsignment)
        <form
            method="POST"
            action="{{ route('barang.harga.update', $barang) }}"
            class="flex flex-col gap-4"
            data-consignment-form
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="referensi" value="{{ $referensi }}" />

            <x-alert variant="info" icon="handshake">
                <strong>Barang Konsinyasi (Input Harga Sendiri):</strong>
                Sesuai kesepakatan penitip/supplier konsinyasi, harga setor dan harga jual dimasukkan langsung tanpa
                terikat rumus diskon/PPN maupun margin kategori.
            </x-alert>

            <div class="apm-harga-grid-2">
                <div class="form-group flex flex-col gap-1.5">
                    <label for="{{ $uid }}-kns-buy" class="text-[0.78rem] font-bold text-[#162921]">
                        Harga Beli / Setor ke Penitip (Rp per {{ $satuanJual }})
                    </label>
                    <input
                        type="number"
                        id="{{ $uid }}-kns-buy"
                        name="harga_beli"
                        class="input-field apm-mono rounded-lg border border-[#D8E4DD] bg-white px-3 py-2 text-[0.85rem] text-[#162921]"
                        min="0"
                        step="1"
                        required
                        value="{{ $initialConsignment['buy_price'] }}"
                        data-kns-input="buy"
                    />
                </div>

                <div class="form-group flex flex-col gap-1.5">
                    <label for="{{ $uid }}-kns-sell" class="text-[0.78rem] font-bold text-[#162921]">
                        Harga Jual ke Pembeli (Rp per {{ $satuanJual }})
                    </label>
                    <input
                        type="number"
                        id="{{ $uid }}-kns-sell"
                        name="harga_jual"
                        class="input-field apm-mono rounded-lg border border-[#D8E4DD] bg-white px-3 py-2 text-[0.85rem] text-[#162921]"
                        min="1"
                        step="1"
                        required
                        value="{{ $initialConsignment['sell_price'] }}"
                        data-kns-input="sell"
                    />
                </div>
            </div>

            <div class="apm-calc-steps" data-kns-preview>
                <div class="apm-calc-step-row">
                    <span>Harga Setor Konsinyasi</span>
                    <strong class="apm-mono" data-kns-out="buy">{{ $rp($initialConsignment['buy_price']) }}</strong>
                </div>
                <div class="apm-calc-step-row">
                    <span>Harga Jual</span>
                    <strong class="apm-mono" data-kns-out="sell">{{ $rp($initialConsignment['sell_price']) }}</strong>
                </div>
                <div class="apm-calc-step-row highlight">
                    <span>Estimasi Komisi / Laba Apotek</span>
                    <span class="apm-mono" data-kns-out="commission">
                        {{ $rp($initialConsignment['commission']) }} ({{ number_format($initialConsignment['commission_percent'], 1, '.', '') }}%)
                    </span>
                </div>
            </div>

            <div
                class="{{ $initialConsignment['is_loss'] ? '' : 'hidden' }}"
                data-kns-loss-warning
                aria-live="polite"
            >
                <x-alert variant="warning" icon="alert">
                    Harga jual lebih rendah dari harga setor konsinyasi. Pastikan kesepakatan harga sebelum menyimpan.
                </x-alert>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    class="btn btn-primary inline-flex items-center gap-2 rounded-lg bg-[#0B7A3B] px-4 py-2 text-[0.84rem] font-semibold text-white hover:bg-[#0B6B34]"
                >
                    <x-icon name="check" :size="15" />
                    Simpan Harga Konsinyasi
                </button>
            </div>
        </form>
    @else
        <form
            method="POST"
            action="{{ route('barang.harga.update', $barang) }}"
            class="apm-harga-grid-2"
            data-standard-form
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="margin" value="{{ $initialCustomMargin['margin_percent'] }}" data-hidden-margin />
            <input type="hidden" name="margin_mode" value="custom" data-hidden-margin-mode />
            <input type="hidden" name="referensi" value="{{ $referensi }}" />

            {{-- KOLOM 1: HITUNG HARGA BELI PER SATUAN JUAL --}}
            <div class="flex flex-col gap-3.5">
                <div class="text-[0.88rem] font-extrabold text-[#162921]">
                    1. Hitung Harga Beli per {{ $satuanJual }} (Kalkulator)
                </div>

                <div class="apm-harga-grid-3">
                    <div class="form-group flex flex-col gap-1">
                        <label for="{{ $uid }}-unit-price" class="text-[0.78rem] font-bold text-[#162921]">
                            Harga Beli / {{ $satuanBeli }}
                        </label>
                        <input
                            type="number"
                            id="{{ $uid }}-unit-price"
                            name="unit_price"
                            class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                            min="0"
                            step="any"
                            required
                            value="{{ (float) $initialPurchase['unit_price'] }}"
                            data-calc-input="unit_price"
                        />
                    </div>

                    <div class="form-group flex flex-col gap-1">
                        <label for="{{ $uid }}-qty" class="text-[0.78rem] font-bold text-[#162921]">
                            Qty {{ $satuanBeli }}
                        </label>
                        <input
                            type="number"
                            id="{{ $uid }}-qty"
                            name="qty"
                            class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                            min="1"
                            step="1"
                            required
                            value="{{ $initialPurchase['qty'] }}"
                            data-calc-input="qty"
                        />
                    </div>

                    <div class="form-group flex flex-col gap-1">
                        <label for="{{ $uid }}-pack-size" class="text-[0.78rem] font-bold text-[#162921]">
                            Isi / {{ $satuanBeli }}
                        </label>
                        <input
                            type="number"
                            id="{{ $uid }}-pack-size"
                            name="pack_size"
                            class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                            min="1"
                            step="1"
                            required
                            value="{{ $initialPurchase['pack_size'] }}"
                            data-calc-input="pack_size"
                        />
                    </div>
                </div>

                <div class="apm-harga-grid-3">
                    <div class="form-group flex flex-col gap-1">
                        <label for="{{ $uid }}-disc1" class="text-[0.78rem] font-bold text-[#162921]">
                            Diskon I (%)
                        </label>
                        <input
                            type="number"
                            id="{{ $uid }}-disc1"
                            name="disc1"
                            class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                            min="0"
                            max="100"
                            step="0.5"
                            value="{{ $initialPurchase['disc1'] }}"
                            data-calc-input="disc1"
                        />
                    </div>

                    <div class="form-group flex flex-col gap-1">
                        <label for="{{ $uid }}-disc2" class="text-[0.78rem] font-bold text-[#162921]">
                            Diskon II (%)
                        </label>
                        <input
                            type="number"
                            id="{{ $uid }}-disc2"
                            name="disc2"
                            class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                            min="0"
                            max="100"
                            step="0.5"
                            value="{{ $initialPurchase['disc2'] }}"
                            data-calc-input="disc2"
                        />
                    </div>

                    <div class="form-group flex flex-col gap-1">
                        <label for="{{ $uid }}-ppn" class="text-[0.78rem] font-bold text-[#162921]">
                            PPN (%)
                        </label>
                        <input
                            type="number"
                            id="{{ $uid }}-ppn"
                            name="ppn"
                            class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                            min="0"
                            max="100"
                            step="0.5"
                            value="{{ $initialPurchase['ppn'] }}"
                            data-calc-input="ppn"
                        />
                    </div>
                </div>

                <div class="apm-calc-steps">
                    <div class="apm-calc-step-row">
                        <span data-calc-label="bruto">
                            Total Bruto ({{ $initialPurchase['qty'] }} &times; {{ $rp($initialPurchase['unit_price']) }})
                        </span>
                        <strong class="apm-mono" data-calc-out="bruto">{{ $rp($initialPurchase['bruto']) }}</strong>
                    </div>
                    <div class="apm-calc-step-row">
                        <span data-calc-label="disc">
                            Diskon I ({{ $fmtPct($initialPurchase['disc1']) }}%) &amp; II ({{ $fmtPct($initialPurchase['disc2']) }}%)
                        </span>
                        <span class="apm-mono" data-calc-out="disc">-{{ $rp($initialPurchase['total_disc_val']) }}</span>
                    </div>
                    <div class="apm-calc-step-row">
                        <span data-calc-label="ppn">
                            PPN ({{ $fmtPct($initialPurchase['ppn']) }}%)
                        </span>
                        <span class="apm-mono" data-calc-out="ppn">+{{ $rp($initialPurchase['ppn_val']) }}</span>
                    </div>
                    <div class="apm-calc-step-row">
                        <span>Total Setelah PPN</span>
                        <strong class="apm-mono" data-calc-out="after_ppn">{{ $rp($initialPurchase['after_ppn']) }}</strong>
                    </div>
                    <div class="apm-calc-step-row highlight">
                        <span data-calc-label="buy_per_unit">
                            Harga Beli / {{ $satuanJual }} (&divide; {{ $initialPurchase['total_units'] }})
                        </span>
                        <span class="apm-mono" data-calc-out="buy_per_unit">{{ $rp($initialPurchase['buy_per_unit']) }}</span>
                    </div>
                </div>
            </div>

            {{-- KOLOM 2: PILIH MARGIN & TERAPKAN HARGA JUAL --}}
            <div class="flex flex-col gap-3.5">
                <div>
                    <div class="text-[0.88rem] font-extrabold text-[#162921]">
                        2. Pilih Margin &amp; Terapkan Harga Jual
                    </div>
                    <div class="text-[0.75rem] text-[#5A7067]">
                        Kategori <strong>{{ $kategoriNama }}</strong>:
                        rentang anjuran {{ $fmtPct($minMargin) }}% s.d. {{ $fmtPct($maxMargin) }}%
                    </div>
                </div>

                <div class="table-wrap overflow-x-auto rounded-lg border border-[#D8E4DD] bg-white">
                    <table class="apm-calc-table">
                        <thead>
                            <tr>
                                <th>Margin</th>
                                <th class="text-right">Harga Jual</th>
                                <th class="text-right">Laba</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody data-margin-options-body>
                            @foreach ($marginOptions as $opt)
                                <tr>
                                    <td>
                                        <span class="badge badge-success inline-flex items-center rounded-full bg-[#E6F4EA] px-2.5 py-0.5 text-[0.73rem] font-bold text-[#0B6B34]">
                                            {{ $fmtPct($opt['margin_percent']) }}%
                                        </span>
                                    </td>
                                    <td class="text-right apm-mono">
                                        <strong>{{ $rp($opt['sell_price']) }}</strong>
                                    </td>
                                    <td class="text-right apm-mono text-[#0B6B34]">
                                        +{{ $rp($opt['profit_per_unit']) }}
                                    </td>
                                    <td class="text-right">
                                        <button
                                            type="button"
                                            class="btn btn-tint btn-xs inline-flex items-center rounded-md bg-[#D8ECD9] px-2.5 py-1 text-[0.75rem] font-semibold text-[#0B6B34] hover:bg-[#C7E4C9]"
                                            data-apply-margin="{{ $opt['margin_percent'] }}"
                                        >
                                            Terapkan
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="apm-calc-custom-box">
                    <div class="flex flex-wrap items-end gap-2.5">
                        <div class="form-group flex flex-1 min-w-[120px] flex-col gap-1">
                            <label for="{{ $uid }}-custom-margin" class="text-[0.78rem] font-bold text-[#162921]">
                                Margin Kustom (%)
                            </label>
                            <input
                                type="number"
                                id="{{ $uid }}-custom-margin"
                                class="input-field input-sm apm-mono rounded-lg border border-[#D8E4DD] bg-white px-2.5 py-1.5 text-[0.82rem] text-[#162921]"
                                min="0"
                                max="1000"
                                step="0.5"
                                value="{{ $initialCustomMargin['margin_percent'] }}"
                                data-calc-input="custom_margin"
                            />
                        </div>

                        <div class="flex-1 min-w-[150px]">
                            <div class="text-[0.72rem] text-[#5A7067]">Hasil Harga Jual</div>
                            <div class="flex flex-wrap items-baseline gap-1.5">
                                <strong class="apm-mono text-[0.94rem] text-[#162921]" data-custom-out="sell_price">
                                    {{ $rp($initialCustomMargin['sell_price']) }}
                                </strong>
                                <small class="apm-mono font-semibold text-[#0B6B34]" data-custom-out="profit">
                                    (+{{ $rp($initialCustomMargin['profit_per_unit']) }})
                                </small>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-primary btn-sm inline-flex items-center gap-1.5 rounded-lg bg-[#0B7A3B] px-3.5 py-2 text-[0.78rem] font-semibold text-white hover:bg-[#0B6B34]"
                            data-save-custom-margin
                        >
                            Simpan
                        </button>
                    </div>

                    <div
                        class="{{ $initialCustomMargin['is_out_of_range'] ? '' : 'hidden' }}"
                        data-custom-warning-wrap
                        aria-live="polite"
                    >
                        <div class="alert-banner alert-warning flex items-start gap-2 rounded-lg border border-amber-700/20 bg-[#FEF3C7] px-3 py-2 text-[0.76rem] font-semibold text-[#92400E]" role="alert">
                            <x-icon name="alert" :size="15" class="mt-0.5 shrink-0" />
                            <span data-custom-warning-text>
                                {{ $initialCustomMargin['warning_message'] ?? '' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>
