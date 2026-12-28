function formatRupiah(amount) {
    const rounded = Math.round(Number(amount) || 0);
    const prefix = rounded < 0 ? '-Rp ' : 'Rp ';

    return prefix + Math.abs(rounded).toLocaleString('id-ID');
}

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function recalculateTotals(root) {
    let globalQty = 0;
    let globalEst = 0;

    root.querySelectorAll('[data-supplier-group]').forEach((section) => {
        let supplierQty = 0;
        let supplierEst = 0;

        section.querySelectorAll('[data-belanja-row]').forEach((row) => {
            const input = row.querySelector('[data-qty-input]');
            const subtotalEl = row.querySelector('[data-row-subtotal]');
            const unitPrice = Number(row.dataset.hargaBeli || 0);
            const qty = Math.max(1, Math.floor(Number(input?.value) || 1));
            const subtotal = qty * unitPrice;

            supplierQty += qty;
            supplierEst += subtotal;

            if (subtotalEl) {
                subtotalEl.textContent = formatRupiah(subtotal);
            }
        });

        const supQtyEl = section.querySelector('[data-supplier-total-qty]');
        const supEstEl = section.querySelector('[data-supplier-total-est]');

        if (supQtyEl) {
            supQtyEl.textContent = String(supplierQty);
        }
        if (supEstEl) {
            supEstEl.textContent = formatRupiah(supplierEst);
        }

        globalQty += supplierQty;
        globalEst += supplierEst;
    });

    const globalQtyEl = root.querySelector('[data-global-total-qty]');
    const globalEstEl = root.querySelector('[data-global-total-est]');

    if (globalQtyEl) {
        globalQtyEl.textContent = String(globalQty);
    }
    if (globalEstEl) {
        globalEstEl.textContent = formatRupiah(globalEst);
    }
}

function buildPrintHtml(root, supplierId = 'all') {
    const printedBy = root.dataset.printedBy || 'Petugas';
    const printedAt = root.dataset.printedAt || '';

    const sections = Array.from(root.querySelectorAll('[data-supplier-group]')).filter((section) => {
        if (supplierId === 'all') {
            return true;
        }

        return String(section.dataset.supplierGroup) === String(supplierId);
    });

    let grandItems = 0;
    let grandQty = 0;
    let grandEst = 0;

    const blocksHtml = sections
        .map((section) => {
            const supplierName = section.dataset.supplierName || '-';
            const supplierCode = section.dataset.supplierCode || '-';
            const supplierType = section.dataset.supplierType || '-';
            const supplierContact = section.dataset.supplierContact || '-';

            let supQty = 0;
            let supEst = 0;
            const rows = Array.from(section.querySelectorAll('[data-belanja-row]'));

            const rowsHtml = rows
                .map((row, index) => {
                    const input = row.querySelector('[data-qty-input]');
                    const qty = Math.max(1, Math.floor(Number(input?.value) || 1));
                    const unitPrice = Number(row.dataset.hargaBeli || 0);
                    const subtotal = qty * unitPrice;

                    supQty += qty;
                    supEst += subtotal;
                    grandItems += 1;

                    return `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${escapeHtml(row.dataset.kode)}</td>
                            <td><strong>${escapeHtml(row.dataset.nama)}</strong></td>
                            <td>${escapeHtml(row.dataset.satuan)}</td>
                            <td style="text-align:right;">${escapeHtml(row.dataset.stokAktif)}</td>
                            <td style="text-align:right;">${escapeHtml(row.dataset.stokMin)}</td>
                            <td>${escapeHtml(row.dataset.pemicu)}</td>
                            <td style="text-align:right;">${escapeHtml(row.dataset.usulan)}</td>
                            <td style="text-align:right;"><strong>${qty}</strong></td>
                            <td style="text-align:right;">${formatRupiah(unitPrice)}</td>
                            <td style="text-align:right;"><strong>${formatRupiah(subtotal)}</strong></td>
                        </tr>
                    `;
                })
                .join('');

            grandQty += supQty;
            grandEst += supEst;

            return `
                <div style="margin-top: 14px; page-break-inside: avoid;">
                    <div style="background:#E6F4EA; border:1px solid #86BFA0; padding:6px 10px; font-weight:700; color:#0B6B34;">
                        SUPPLIER: ${escapeHtml(supplierName)} (${escapeHtml(supplierCode)}) — ${escapeHtml(supplierType)} | Kontak: ${escapeHtml(supplierContact)}
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama Obat / Barang</th>
                                <th>Satuan</th>
                                <th style="text-align:right;">Stok</th>
                                <th style="text-align:right;">Min</th>
                                <th>Alasan Pemicu</th>
                                <th style="text-align:right;">Usulan</th>
                                <th style="text-align:right;">Rencana Beli</th>
                                <th style="text-align:right;">Harga Beli</th>
                                <th style="text-align:right;">Est. Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rowsHtml}
                            <tr style="background:#F6FAF7; font-weight:700;">
                                <td colspan="8">Subtotal ${escapeHtml(supplierName)} (${rows.length} item)</td>
                                <td style="text-align:right;">${supQty}</td>
                                <td></td>
                                <td style="text-align:right;">${formatRupiah(supEst)}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            `;
        })
        .join('');

    return `
        <div>
            <div style="border-bottom: 2px solid #0F8A43; padding-bottom: 8px; margin-bottom: 10px;">
                <h2 style="margin:0; font-size:16px; color:#0B6B34;">APOTEK PALEM MARA — DAFTAR BELANJA (DEFEKTA)</h2>
                <div style="font-size:11px; color:#555; margin-top:3px;">
                    Dicetak: ${escapeHtml(printedAt)} &bull; Petugas: ${escapeHtml(printedBy)}
                </div>
            </div>
            ${blocksHtml}
            <div style="margin-top: 14px; padding: 8px 10px; border: 1px solid #0F8A43; background: #D8ECD9; font-weight: 700; display:flex; justify-content:space-between;">
                <span>GRAND TOTAL (${grandItems} item • ${sections.length} supplier • Total Qty: ${grandQty})</span>
                <span>${formatRupiah(grandEst)}</span>
            </div>
        </div>
    `;
}

function initQuarantineModal() {
    const form = document.getElementById('belanjaQuarantineForm');
    const barangEl = document.getElementById('belanjaQuarantineBarang');
    const summaryEl = document.getElementById('belanjaQuarantineBatchSummary');
    const batchSelect = document.getElementById('belanja_quarantine_batch');
    const batchSelectWrap = document.getElementById('belanjaQuarantineBatchSelectWrap');

    if (!form || !batchSelect) {
        return;
    }

    let currentBatches = [];

    const applySelectedBatch = () => {
        const selected = currentBatches.find((b) => String(b.id) === String(batchSelect.value)) || currentBatches[0];
        if (!selected) {
            return;
        }

        form.action = selected.action || '';
        if (summaryEl) {
            summaryEl.textContent = `Batch ${selected.nomor_batch} • ED ${selected.ed_label} • Sisa stok: ${selected.stok} ${selected.satuan}`;
        }
    };

    batchSelect.addEventListener('change', applySelectedBatch);

    document.querySelectorAll('[data-open-quarantine-belanja]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const namaBarang = btn.getAttribute('data-barang') || '-';
            try {
                currentBatches = JSON.parse(btn.getAttribute('data-batches') || '[]');
            } catch {
                currentBatches = [];
            }

            if (currentBatches.length === 0) {
                return;
            }

            if (barangEl) {
                barangEl.textContent = namaBarang;
            }

            batchSelect.innerHTML = currentBatches
                .map(
                    (b) =>
                        `<option value="${escapeHtml(b.id)}">${escapeHtml(b.nomor_batch)} — ED ${escapeHtml(b.ed_label)} (Sisa ${escapeHtml(b.stok)} ${escapeHtml(b.satuan)})</option>`
                )
                .join('');

            if (batchSelectWrap) {
                batchSelectWrap.classList.toggle('hidden', currentBatches.length <= 1);
            }

            applySelectedBatch();
            window.openModal?.('belanjaQuarantineModal');
        });
    });
}

export function initDaftarBelanjaModule() {
    const root = document.getElementById('daftarBelanjaRoot');
    if (!root) {
        return;
    }

    root.querySelectorAll('[data-qty-input]').forEach((input) => {
        input.addEventListener('input', () => recalculateTotals(root));
        input.addEventListener('change', () => {
            if (Number(input.value) < 1 || Number.isNaN(Number(input.value))) {
                input.value = '1';
            }
            recalculateTotals(root);
        });
    });

    root.querySelectorAll('[data-print-daftar-belanja]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-print-daftar-belanja') || 'all';
            const html = buildPrintHtml(root, target);
            window.printContent?.(html, 'report');
        });
    });

    initQuarantineModal();
}
