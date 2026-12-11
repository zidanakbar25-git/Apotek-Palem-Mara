function formatRupiah(amount) {
    const rounded = Math.round(Number(amount) || 0);
    const prefix = rounded < 0 ? '-Rp ' : 'Rp ';

    return prefix + Math.abs(rounded).toLocaleString('id-ID');
}

function formatPercent(value) {
    const num = Number(value) || 0;
    return Number(num.toFixed(2)).toString();
}

function calculatePurchase({ unitPrice, qty, packSize, disc1, disc2, ppn }) {
    const safeUnitPrice = Math.max(0, Number(unitPrice) || 0);
    const safeQty = Math.max(1, Math.floor(Number(qty) || 1));
    const safePackSize = Math.max(1, Math.floor(Number(packSize) || 1));
    const safeDisc1 = Math.min(100, Math.max(0, Number(disc1) || 0));
    const safeDisc2 = Math.min(100, Math.max(0, Number(disc2) || 0));
    const safePpn = Math.min(100, Math.max(0, Number(ppn) || 0));

    const bruto = safeUnitPrice * safeQty;
    const disc1Val = bruto * (safeDisc1 / 100);
    const afterDisc1 = bruto - disc1Val;
    const disc2Val = afterDisc1 * (safeDisc2 / 100);
    const afterDisc = afterDisc1 - disc2Val;
    const ppnVal = afterDisc * (safePpn / 100);
    const afterPpn = afterDisc + ppnVal;
    const totalUnits = safeQty * safePackSize;
    const buyPerUnit = Math.round(afterPpn / totalUnits);

    return {
        unitPrice: safeUnitPrice,
        qty: safeQty,
        packSize: safePackSize,
        disc1: safeDisc1,
        disc2: safeDisc2,
        ppn: safePpn,
        bruto,
        totalDiscVal: disc1Val + disc2Val,
        ppnVal,
        afterPpn,
        totalUnits,
        buyPerUnit,
    };
}

function buildMarginSteps(minMargin, maxMargin, step = 5) {
    const steps = [];
    for (let m = minMargin; m <= maxMargin; m += step) {
        steps.push(Number(m.toFixed(2)));
    }
    const roundedMax = Number(maxMargin.toFixed(2));
    if (!steps.includes(roundedMax)) {
        steps.push(roundedMax);
    }
    return steps;
}

function initStandardCalculator(root) {
    const form = root.querySelector('[data-standard-form]');
    if (!form) {
        return;
    }

    const minMargin = Number(root.dataset.minMargin || 10);
    const maxMargin = Number(root.dataset.maxMargin || 30);
    const satuanJual = root.dataset.satuanJual || 'Satuan';

    const inputs = {
        unit_price: form.querySelector('[data-calc-input="unit_price"]'),
        qty: form.querySelector('[data-calc-input="qty"]'),
        pack_size: form.querySelector('[data-calc-input="pack_size"]'),
        disc1: form.querySelector('[data-calc-input="disc1"]'),
        disc2: form.querySelector('[data-calc-input="disc2"]'),
        ppn: form.querySelector('[data-calc-input="ppn"]'),
        custom_margin: form.querySelector('[data-calc-input="custom_margin"]'),
    };

    const hiddenMargin = form.querySelector('[data-hidden-margin]');
    const hiddenMarginMode = form.querySelector('[data-hidden-margin-mode]');
    const optionsBody = form.querySelector('[data-margin-options-body]');
    const customSellEl = form.querySelector('[data-custom-out="sell_price"]');
    const customProfitEl = form.querySelector('[data-custom-out="profit"]');
    const warningWrap = form.querySelector('[data-custom-warning-wrap]');
    const warningText = form.querySelector('[data-custom-warning-text]');
    const saveCustomBtn = form.querySelector('[data-save-custom-margin]');

    const labels = {
        bruto: form.querySelector('[data-calc-label="bruto"]'),
        disc: form.querySelector('[data-calc-label="disc"]'),
        ppn: form.querySelector('[data-calc-label="ppn"]'),
        buyPerUnit: form.querySelector('[data-calc-label="buy_per_unit"]'),
    };

    const outputs = {
        bruto: form.querySelector('[data-calc-out="bruto"]'),
        disc: form.querySelector('[data-calc-out="disc"]'),
        ppn: form.querySelector('[data-calc-out="ppn"]'),
        afterPpn: form.querySelector('[data-calc-out="after_ppn"]'),
        buyPerUnit: form.querySelector('[data-calc-out="buy_per_unit"]'),
    };

    const renderCalculation = () => {
        const res = calculatePurchase({
            unitPrice: inputs.unit_price?.value,
            qty: inputs.qty?.value,
            packSize: inputs.pack_size?.value,
            disc1: inputs.disc1?.value,
            disc2: inputs.disc2?.value,
            ppn: inputs.ppn?.value,
        });

        if (labels.bruto) {
            labels.bruto.textContent = `Total Bruto (${res.qty} × ${formatRupiah(res.unitPrice)})`;
        }
        if (labels.disc) {
            labels.disc.textContent = `Diskon I (${formatPercent(res.disc1)}%) & II (${formatPercent(res.disc2)}%)`;
        }
        if (labels.ppn) {
            labels.ppn.textContent = `PPN (${formatPercent(res.ppn)}%)`;
        }
        if (labels.buyPerUnit) {
            labels.buyPerUnit.textContent = `Harga Beli / ${satuanJual} (÷ ${res.totalUnits})`;
        }

        if (outputs.bruto) {
            outputs.bruto.textContent = formatRupiah(res.bruto);
        }
        if (outputs.disc) {
            outputs.disc.textContent = `-${formatRupiah(res.totalDiscVal)}`;
        }
        if (outputs.ppn) {
            outputs.ppn.textContent = `+${formatRupiah(res.ppnVal)}`;
        }
        if (outputs.afterPpn) {
            outputs.afterPpn.textContent = formatRupiah(res.afterPpn);
        }
        if (outputs.buyPerUnit) {
            outputs.buyPerUnit.textContent = formatRupiah(res.buyPerUnit);
        }

        if (optionsBody) {
            const margins = buildMarginSteps(minMargin, maxMargin, 5);
            optionsBody.innerHTML = margins
                .map((m) => {
                    const sell = Math.round(res.buyPerUnit * (1 + m / 100));
                    const profit = sell - res.buyPerUnit;

                    return `
                        <tr>
                            <td>
                                <span class="badge badge-success inline-flex items-center rounded-full bg-[#E6F4EA] px-2.5 py-0.5 text-[0.73rem] font-bold text-[#0B6B34]">
                                    ${formatPercent(m)}%
                                </span>
                            </td>
                            <td class="text-right apm-mono"><strong>${formatRupiah(sell)}</strong></td>
                            <td class="text-right apm-mono text-[#0B6B34]">+${formatRupiah(profit)}</td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    class="btn btn-tint btn-xs inline-flex items-center rounded-md bg-[#D8ECD9] px-2.5 py-1 text-[0.75rem] font-semibold text-[#0B6B34] hover:bg-[#C7E4C9]"
                                    data-apply-margin="${m}"
                                >
                                    Terapkan
                                </button>
                            </td>
                        </tr>
                    `;
                })
                .join('');
        }

        const customMargin = Math.max(0, Number(inputs.custom_margin?.value) || 0);
        const customSell = Math.round(res.buyPerUnit * (1 + customMargin / 100));
        const customProfit = customSell - res.buyPerUnit;

        if (customSellEl) {
            customSellEl.textContent = formatRupiah(customSell);
        }
        if (customProfitEl) {
            customProfitEl.textContent = `(+${formatRupiah(customProfit)})`;
        }

        const outOfRange = customMargin < minMargin || customMargin > maxMargin;
        if (warningWrap && warningText) {
            warningWrap.classList.toggle('hidden', !outOfRange);
            if (outOfRange) {
                warningText.textContent = `Margin ${formatPercent(customMargin)}% di luar rentang kategori (${formatPercent(minMargin)}%–${formatPercent(maxMargin)}%). Anda tetap dapat menyimpan.`;
            }
        }
    };

    Object.values(inputs).forEach((el) => {
        if (!el) {
            return;
        }
        el.addEventListener('input', renderCalculation);
        el.addEventListener('change', renderCalculation);
    });

    if (optionsBody) {
        optionsBody.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-apply-margin]');
            if (!btn) {
                return;
            }
            if (hiddenMargin) {
                hiddenMargin.value = btn.getAttribute('data-apply-margin') || '0';
            }
            if (hiddenMarginMode) {
                hiddenMarginMode.value = 'preset';
            }
            form.requestSubmit();
        });
    }

    if (saveCustomBtn) {
        saveCustomBtn.addEventListener('click', () => {
            if (hiddenMargin && inputs.custom_margin) {
                hiddenMargin.value = inputs.custom_margin.value || '0';
            }
            if (hiddenMarginMode) {
                hiddenMarginMode.value = 'custom';
            }
            form.requestSubmit();
        });
    }
}

function initConsignmentCalculator(root) {
    const form = root.querySelector('[data-consignment-form]');
    if (!form) {
        return;
    }

    const buyInput = form.querySelector('[data-kns-input="buy"]');
    const sellInput = form.querySelector('[data-kns-input="sell"]');
    const outBuy = form.querySelector('[data-kns-out="buy"]');
    const outSell = form.querySelector('[data-kns-out="sell"]');
    const outCommission = form.querySelector('[data-kns-out="commission"]');
    const lossWarning = form.querySelector('[data-kns-loss-warning]');

    const renderConsignment = () => {
        const buy = Math.max(0, Math.round(Number(buyInput?.value) || 0));
        const sell = Math.max(0, Math.round(Number(sellInput?.value) || 0));
        const commission = sell - buy;
        const pct = buy > 0 ? ((commission / buy) * 100).toFixed(1) : '0.0';

        if (outBuy) {
            outBuy.textContent = formatRupiah(buy);
        }
        if (outSell) {
            outSell.textContent = formatRupiah(sell);
        }
        if (outCommission) {
            outCommission.textContent = `${formatRupiah(commission)} (${pct}%)`;
        }
        if (lossWarning) {
            lossWarning.classList.toggle('hidden', sell >= buy);
        }
    };

    [buyInput, sellInput].forEach((el) => {
        if (!el) {
            return;
        }
        el.addEventListener('input', renderConsignment);
        el.addEventListener('change', renderConsignment);
    });
}

function initRiwayatHargaFilter() {
    document.querySelectorAll('[data-harga-riwayat]').forEach((container) => {
        const buttons = container.querySelectorAll('[data-riwayat-filter]');
        const rows = container.querySelectorAll('[data-riwayat-row]');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-riwayat-filter') || 'all';

                buttons.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-[#D8ECD9]', active);
                    b.classList.toggle('text-[#0B6B34]', active);
                    b.classList.toggle('bg-white', !active);
                    b.classList.toggle('text-[#5A7067]', !active);
                });

                rows.forEach((row) => {
                    const rowType = row.getAttribute('data-riwayat-row');
                    const visible = filter === 'all' || rowType === filter;
                    row.classList.toggle('hidden', !visible);
                });
            });
        });
    });
}

function initProductSwitcher() {
    document.querySelectorAll('[data-product-switcher]').forEach((select) => {
        select.addEventListener('change', () => {
            if (select.value) {
                window.location.href = select.value;
            }
        });
    });
}

export function initHargaModule() {
    document.querySelectorAll('[data-harga-calculator]').forEach((root) => {
        if (root.dataset.mode === 'consignment') {
            initConsignmentCalculator(root);
        } else {
            initStandardCalculator(root);
        }
    });

    initRiwayatHargaFilter();
    initProductSwitcher();
}
