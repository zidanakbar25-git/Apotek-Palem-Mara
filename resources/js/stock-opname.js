function formatRupiah(amount) {
    const num = Math.round(Number(amount) || 0);
    const prefix = num < 0 ? '-Rp ' : 'Rp ';
    return prefix + Math.abs(num).toLocaleString('id-ID');
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[char]));
}

const BULAN_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function formatShortIndoDate(isoDate) {
    if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) {
        return '';
    }
    const [y, m, d] = isoDate.split('-').map(Number);
    return `${d} ${BULAN_SHORT[(m || 1) - 1]} ${y}`;
}

function buildRangeLabel(startIso, endIso) {
    const startText = formatShortIndoDate(startIso);
    const endText = formatShortIndoDate(endIso);
    if (!startText || !endText) {
        return '';
    }
    return startIso === endIso ? `Opname ${startText}` : `Opname ${startText} – ${endText}`;
}

function addMonthsMinusOneDay(isoDate, months) {
    if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) {
        return '';
    }
    const [y, m, d] = isoDate.split('-').map(Number);
    const target = new Date(Date.UTC(y, m - 1 + Number(months), d));
    target.setUTCDate(target.getUTCDate() - 1);
    return target.toISOString().slice(0, 10);
}

export function initStockOpnameModule() {
    const root = document.getElementById('stockOpnameApp');
    if (!root) {
        return;
    }

    const isDraftEditable = root.dataset.isDraft === '1' && Boolean(root.querySelector('[data-opname-phys]'));

    if (root.dataset.openNewModal === '1' && typeof window.openModal === 'function') {
        window.openModal('newOpnameModal');
    }

    // 1. Pemilih tampilan tabel di bagian atas (hanya 1 tabel tampil dalam 1 waktu)
    const viewButtons = Array.from(root.querySelectorAll('[data-opname-view]'));
    const viewPanels = Array.from(root.querySelectorAll('[data-opname-panel]'));
    let activeView = 'batch';

    const switchView = (targetView) => {
        activeView = targetView;
        viewButtons.forEach((btn) => {
            const isActive = btn.getAttribute('data-opname-view') === targetView;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', String(isActive));
        });
        viewPanels.forEach((panel) => {
            panel.hidden = panel.getAttribute('data-opname-panel') !== targetView;
        });
    };

    viewButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-opname-view') || 'batch';
            switchView(target);
        });
    });

    // 2. Auto-update label periode & tombol pintas durasi pada modal Buat Sesi Baru
    const startDateInput = document.getElementById('newOpnameStartDate');
    const endDateInput = document.getElementById('newOpnameEndDate');
    const labelInput = document.getElementById('newOpnameLabel');
    const rangePresetButtons = Array.from(document.querySelectorAll('[data-opname-range-months]'));
    let labelManuallyEdited = false;

    if (labelInput) {
        labelInput.addEventListener('input', () => {
            labelManuallyEdited = true;
        });
    }

    const syncPeriodLabel = () => {
        if (!startDateInput || !endDateInput || !labelInput) {
            return;
        }
        if (startDateInput.value) {
            endDateInput.min = startDateInput.value;
        }
        if (labelManuallyEdited) {
            return;
        }
        const generated = buildRangeLabel(startDateInput.value, endDateInput.value);
        if (generated) {
            labelInput.value = generated;
        }
    };

    if (startDateInput) {
        startDateInput.addEventListener('change', syncPeriodLabel);
        startDateInput.addEventListener('input', syncPeriodLabel);
    }
    if (endDateInput) {
        endDateInput.addEventListener('change', syncPeriodLabel);
        endDateInput.addEventListener('input', syncPeriodLabel);
    }

    rangePresetButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!startDateInput || !endDateInput) {
                return;
            }
            const months = Number(btn.getAttribute('data-opname-range-months') || 3);
            if (!startDateInput.value) {
                startDateInput.value = new Date().toISOString().slice(0, 10);
            }
            const computedEnd = addMonthsMinusOneDay(startDateInput.value, months);
            if (computedEnd) {
                endDateInput.value = computedEnd;
                labelManuallyEdited = false;
                syncPeriodLabel();
            }
        });
    });

    // 3. Cetak Lembar Hitung
    const printBtn = document.getElementById('printOpnameBtn');
    const printTemplate = document.getElementById('opnamePrintTemplate');
    if (printBtn && printTemplate) {
        printBtn.addEventListener('click', () => {
            if (typeof window.printContent === 'function') {
                window.printContent(printTemplate.innerHTML, 'report');
            }
        });
    }

    // 4. Perhitungan Live Selisih, Nilai Rupiah, Sinkronisasi Tab Daftar Selisih & Rekap per Barang
    const rows = Array.from(root.querySelectorAll('[data-opname-row]'));
    const filterButtons = Array.from(root.querySelectorAll('[data-opname-filter]'));
    const selisihFilterButtons = Array.from(root.querySelectorAll('[data-selisih-filter]'));
    const searchInput = document.getElementById('opnameSearchInput');
    const emptyFilterRow = document.getElementById('opnameEmptyFilterRow');

    const kurangMetaEl = document.getElementById('summaryKurangMeta');
    const kurangValEl = document.getElementById('summaryKurangVal');
    const lebihMetaEl = document.getElementById('summaryLebihMeta');
    const lebihValEl = document.getElementById('summaryLebihVal');
    const netValEl = document.getElementById('summaryNetVal');
    const dirtyBadge = document.getElementById('opnameDirtyBadge');
    const missingReasonBadge = document.getElementById('opnameMissingReasonBadge');
    const missingReasonCountEl = document.getElementById('opnameMissingReasonCount');

    const countAllEl = document.getElementById('filterCountAll');
    const countDiscEl = document.getElementById('filterCountDiscrepancy');
    const countKurangEl = document.getElementById('filterCountKurang');
    const countLebihEl = document.getElementById('filterCountLebih');
    const countSesuaiEl = document.getElementById('filterCountSesuai');

    const viewTabSelisihCountEl = document.getElementById('viewTabSelisihCount');
    const selisihTabAllCountEl = document.getElementById('selisihTabAllCount');
    const selisihTabKurangCountEl = document.getElementById('selisihTabKurangCount');
    const selisihTabLebihCountEl = document.getElementById('selisihTabLebihCount');
    const selisihTabNetValEl = document.getElementById('selisihTabNetVal');
    const selisihTableBody = document.getElementById('opnameSelisihTableBody');

    const rekapNetUnitBadge = document.getElementById('rekapNetUnitBadge');
    const rekapNetValBadge = document.getElementById('rekapNetValBadge');
    const rekapRows = Array.from(root.querySelectorAll('[data-rekap-barang-id]'));

    let activeFilter = 'all';
    let activeSelisihFilter = 'all';
    let lastDiscrepancyItems = [];

    const renderSelisihTable = () => {
        if (!selisihTableBody) {
            return;
        }

        const filtered = lastDiscrepancyItems.filter((item) => {
            if (activeSelisihFilter === 'kurang') return item.diff < 0;
            if (activeSelisihFilter === 'lebih') return item.diff > 0;
            return true;
        });

        const colSpan = isDraftEditable ? 8 : 7;

        if (filtered.length === 0) {
            selisihTableBody.innerHTML = `
                <tr>
                    <td colspan="${colSpan}">
                        <div class="empty-state">Tidak ada item yang berselisih pada filter ini.</div>
                    </td>
                </tr>
            `;
            return;
        }

        selisihTableBody.innerHTML = filtered.map((item) => {
            const isKurang = item.diff < 0;
            const color = isKurang ? 'var(--color-danger)' : 'var(--color-success)';
            const diffStr = item.diff > 0 ? `+${item.diff}` : String(item.diff);
            const valStr = item.val > 0 ? `+${formatRupiah(item.val)}` : formatRupiah(item.val);
            const alasanHtml = item.reason !== ''
                ? `<span>${escapeHtml(item.reason)}</span>`
                : '<span class="badge badge-danger">Alasan belum diisi</span>';

            const actionCol = isDraftEditable
                ? `<td class="text-right"><button type="button" class="btn btn-outline btn-xs" data-jump-detail="${escapeHtml(item.detailId)}">Ubah</button></td>`
                : '';

            return `
                <tr>
                    <td>
                        <div class="font-bold">${escapeHtml(item.barangName)}</div>
                        <div class="text-[0.72rem] text-pharmacy-muted mono">${escapeHtml(item.barangCode)} • Batch ${escapeHtml(item.batchNo)} • ED ${escapeHtml(item.edLabel)}</div>
                    </td>
                    <td>
                        <span class="badge ${isKurang ? 'badge-danger' : 'badge-success'}">${isKurang ? 'Kurang' : 'Lebih'}</span>
                    </td>
                    <td class="text-right mono">${item.sysStock}</td>
                    <td class="text-right mono"><strong>${item.physStock}</strong></td>
                    <td class="text-right mono font-extrabold" style="color: ${color};">${diffStr}</td>
                    <td class="text-right mono font-bold" style="color: ${color};">${valStr}</td>
                    <td>${alasanHtml}</td>
                    ${actionCol}
                </tr>
            `;
        }).join('');
    };

    const evaluateRows = () => {
        let kurangBatch = 0;
        let kurangUnit = 0;
        let kurangVal = 0;
        const kurangBarangIds = new Set();

        let lebihBatch = 0;
        let lebihUnit = 0;
        let lebihVal = 0;
        const lebihBarangIds = new Set();

        let sesuaiCount = 0;
        const missingReasons = [];
        const discrepancyItems = [];
        const barangTotals = new Map();

        rows.forEach((tr) => {
            const detailId = tr.dataset.detailId || '';
            const sysStock = Number(tr.dataset.sysStock || 0);
            const buyPrice = Number(tr.dataset.buyPrice || 0);
            const barangId = tr.dataset.barangId || '';
            const barangCode = tr.dataset.barangCode || '-';
            const barangName = tr.dataset.barangName || '-';
            const batchNo = tr.dataset.batchNo || '-';
            const edLabel = tr.dataset.edLabel || '-';

            const physInput = tr.querySelector('[data-opname-phys]');
            const reasonInput = tr.querySelector('[data-opname-reason]');
            const diffCell = tr.querySelector('[data-opname-diff]');
            const valCell = tr.querySelector('[data-opname-val]');

            const physStock = physInput
                ? Math.max(0, parseInt(physInput.value || '0', 10) || 0)
                : Number(tr.dataset.initialPhys || sysStock);
            const diff = physInput ? physStock - sysStock : Number(tr.dataset.initialDiff || 0);
            const val = diff * buyPrice;
            const reasonText = reasonInput
                ? reasonInput.value.trim()
                : String(tr.dataset.initialReason || '').trim();

            const status = diff < 0 ? 'kurang' : diff > 0 ? 'lebih' : 'sesuai';
            tr.dataset.status = status;

            if (physInput && diffCell && valCell) {
                diffCell.textContent = diff > 0 ? `+${diff}` : String(diff);
                diffCell.style.color = diff < 0
                    ? 'var(--color-danger)'
                    : diff > 0
                        ? 'var(--color-success)'
                        : 'var(--color-text-muted)';

                if (diff === 0) {
                    valCell.innerHTML = '<span class="text-pharmacy-muted">-</span>';
                } else {
                    const color = diff < 0 ? 'var(--color-danger)' : 'var(--color-success)';
                    const formatted = val > 0 ? `+${formatRupiah(val)}` : formatRupiah(val);
                    valCell.innerHTML = `<span style="color: ${color}; font-weight: 700;">${formatted}</span>`;
                }
            }

            if (reasonInput) {
                const needsReason = diff !== 0 && reasonText === '';
                reasonInput.placeholder = diff !== 0 ? 'Wajib isi alasan selisih...' : 'Tidak berselisih';
                reasonInput.style.borderColor = needsReason ? 'var(--color-danger)' : '';
                reasonInput.style.backgroundColor = needsReason ? '#FFFBFB' : '';

                if (needsReason) {
                    missingReasons.push({
                        tr,
                        input: reasonInput,
                        label: `${barangName} (${batchNo})`,
                    });
                }
            }

            if (barangId) {
                const agg = barangTotals.get(barangId) || { sys: 0, phys: 0, diff: 0, val: 0 };
                agg.sys += sysStock;
                agg.phys += physStock;
                agg.diff += diff;
                agg.val += val;
                barangTotals.set(barangId, agg);
            }

            if (status === 'kurang') {
                kurangBatch++;
                kurangUnit += Math.abs(diff);
                kurangVal += Math.abs(val);
                if (barangId) kurangBarangIds.add(barangId);
                discrepancyItems.push({ detailId, barangCode, barangName, batchNo, edLabel, sysStock, physStock, diff, val, reason: reasonText });
            } else if (status === 'lebih') {
                lebihBatch++;
                lebihUnit += diff;
                lebihVal += val;
                if (barangId) lebihBarangIds.add(barangId);
                discrepancyItems.push({ detailId, barangCode, barangName, batchNo, edLabel, sysStock, physStock, diff, val, reason: reasonText });
            } else {
                sesuaiCount++;
            }
        });

        const totalDiscrepancy = kurangBatch + lebihBatch;
        const netUnit = lebihUnit - kurangUnit;
        const netVal = lebihVal - kurangVal;
        const netValStr = netVal > 0 ? `+${formatRupiah(netVal)}` : formatRupiah(netVal);

        if (kurangMetaEl) {
            kurangMetaEl.textContent = `${kurangBarangIds.size} jenis barang (${kurangBatch} batch • ${kurangUnit} unit)`;
        }
        if (kurangValEl) {
            kurangValEl.textContent = kurangVal > 0 ? `-${formatRupiah(kurangVal)}` : 'Rp 0';
        }
        if (lebihMetaEl) {
            lebihMetaEl.textContent = `${lebihBarangIds.size} jenis barang (${lebihBatch} batch • ${lebihUnit} unit)`;
        }
        if (lebihValEl) {
            lebihValEl.textContent = lebihVal > 0 ? `+${formatRupiah(lebihVal)}` : 'Rp 0';
        }
        if (netValEl) {
            netValEl.textContent = netValStr;
        }

        if (countAllEl) countAllEl.textContent = String(rows.length);
        if (countDiscEl) countDiscEl.textContent = String(totalDiscrepancy);
        if (countKurangEl) countKurangEl.textContent = String(kurangBatch);
        if (countLebihEl) countLebihEl.textContent = String(lebihBatch);
        if (countSesuaiEl) countSesuaiEl.textContent = String(sesuaiCount);

        if (viewTabSelisihCountEl) {
            viewTabSelisihCountEl.textContent = String(totalDiscrepancy);
            viewTabSelisihCountEl.className = `badge ${totalDiscrepancy > 0 ? 'badge-warning' : 'badge-muted'}`;
        }
        if (selisihTabAllCountEl) selisihTabAllCountEl.textContent = String(totalDiscrepancy);
        if (selisihTabKurangCountEl) selisihTabKurangCountEl.textContent = String(kurangBatch);
        if (selisihTabLebihCountEl) selisihTabLebihCountEl.textContent = String(lebihBatch);
        if (selisihTabNetValEl) selisihTabNetValEl.textContent = netValStr;

        if (rekapNetUnitBadge) {
            rekapNetUnitBadge.textContent = `Selisih Neto: ${netUnit > 0 ? `+${netUnit}` : netUnit} unit`;
        }
        if (rekapNetValBadge) {
            rekapNetValBadge.textContent = netValStr;
            rekapNetValBadge.className = `badge ${netVal < 0 ? 'badge-danger' : (netVal > 0 ? 'badge-success' : 'badge-secondary')}`;
        }

        // Update tabel Rekap per Barang secara live
        rekapRows.forEach((rekapTr) => {
            const bId = rekapTr.getAttribute('data-rekap-barang-id') || '';
            const agg = barangTotals.get(bId);
            if (!agg) {
                return;
            }
            const physEl = rekapTr.querySelector('[data-rekap-phys]');
            const diffEl = rekapTr.querySelector('[data-rekap-diff]');
            const valEl = rekapTr.querySelector('[data-rekap-val]');

            if (physEl) physEl.textContent = String(agg.phys);
            if (diffEl) {
                diffEl.textContent = agg.diff > 0 ? `+${agg.diff}` : String(agg.diff);
                diffEl.style.color = agg.diff < 0
                    ? 'var(--color-danger)'
                    : agg.diff > 0
                        ? 'var(--color-success)'
                        : 'var(--color-text-muted)';
            }
            if (valEl) {
                if (agg.diff === 0) {
                    valEl.innerHTML = '<span class="text-pharmacy-muted">-</span>';
                } else {
                    const color = agg.diff < 0 ? 'var(--color-danger)' : 'var(--color-success)';
                    const formatted = agg.val > 0 ? `+${formatRupiah(agg.val)}` : formatRupiah(agg.val);
                    valEl.innerHTML = `<strong style="color: ${color};">${formatted}</strong>`;
                }
            }
        });

        lastDiscrepancyItems = discrepancyItems;
        renderSelisihTable();

        if (missingReasonBadge && missingReasonCountEl) {
            missingReasonCountEl.textContent = String(missingReasons.length);
            missingReasonBadge.hidden = missingReasons.length === 0;
        }

        return {
            kurangBarangCount: kurangBarangIds.size,
            kurangBatch,
            kurangUnit,
            kurangVal,
            lebihBarangCount: lebihBarangIds.size,
            lebihBatch,
            lebihUnit,
            lebihVal,
            netVal,
            missingReasons,
        };
    };

    const applyFilterAndSearch = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((tr) => {
            const status = tr.dataset.status || 'sesuai';
            const haystack = tr.dataset.search || '';

            const matchFilter = activeFilter === 'all'
                || (activeFilter === 'discrepancy' && status !== 'sesuai')
                || activeFilter === status;

            const matchSearch = keyword === '' || haystack.includes(keyword);
            const show = matchFilter && matchSearch;

            tr.hidden = !show;
            if (show) {
                visibleCount++;
            }
        });

        if (emptyFilterRow) {
            emptyFilterRow.hidden = visibleCount > 0 || rows.length === 0;
        }
    };

    rows.forEach((tr) => {
        const physInput = tr.querySelector('[data-opname-phys]');
        const reasonInput = tr.querySelector('[data-opname-reason]');

        const handleEdit = () => {
            if (dirtyBadge) {
                dirtyBadge.hidden = false;
            }
            evaluateRows();
            applyFilterAndSearch();
        };

        if (physInput) {
            physInput.addEventListener('input', handleEdit);
            physInput.addEventListener('change', handleEdit);
        }
        if (reasonInput) {
            reasonInput.addEventListener('input', handleEdit);
        }
    });

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeFilter = btn.getAttribute('data-opname-filter') || 'all';
            filterButtons.forEach((other) => other.classList.toggle('active', other === btn));
            applyFilterAndSearch();
        });
    });

    selisihFilterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeSelisihFilter = btn.getAttribute('data-selisih-filter') || 'all';
            selisihFilterButtons.forEach((other) => other.classList.toggle('active', other === btn));
            renderSelisihTable();
        });
    });

    if (selisihTableBody) {
        selisihTableBody.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-jump-detail]');
            if (!btn) {
                return;
            }
            const detailId = btn.getAttribute('data-jump-detail');
            const targetRow = rows.find((tr) => tr.dataset.detailId === detailId);
            if (!targetRow) {
                return;
            }

            switchView('batch');
            activeFilter = 'all';
            filterButtons.forEach((other) => other.classList.toggle('active', other.getAttribute('data-opname-filter') === 'all'));
            if (searchInput) searchInput.value = '';
            applyFilterAndSearch();

            const reasonInput = targetRow.querySelector('[data-opname-reason]');
            const physInput = targetRow.querySelector('[data-opname-phys]');
            const focusEl = reasonInput && reasonInput.value.trim() === '' ? reasonInput : (physInput || reasonInput);
            if (focusEl) {
                focusEl.focus();
                focusEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilterAndSearch);
    }

    // 5. Konfirmasi Validasi Final (Apoteker)
    const draftForm = document.getElementById('opnameDraftForm');
    const formMethodInput = document.getElementById('opnameFormMethod');
    const openConfirmBtn = document.getElementById('openConfirmOpnameBtn');
    const submitConfirmBtn = document.getElementById('submitConfirmOpnameBtn');
    const saveDraftBtn = document.getElementById('saveOpnameDraftBtn');

    if (saveDraftBtn && draftForm && formMethodInput) {
        saveDraftBtn.addEventListener('click', () => {
            formMethodInput.value = 'PUT';
            if (draftForm.dataset.draftAction) {
                draftForm.action = draftForm.dataset.draftAction;
            }
        });
    }

    if (openConfirmBtn && draftForm) {
        openConfirmBtn.addEventListener('click', () => {
            const metrics = evaluateRows();

            if (metrics.missingReasons.length > 0) {
                const firstMissing = metrics.missingReasons[0];
                if (activeView !== 'batch') {
                    switchView('batch');
                }
                activeFilter = 'all';
                filterButtons.forEach((btn) => btn.classList.toggle('active', btn.getAttribute('data-opname-filter') === 'all'));
                if (searchInput) searchInput.value = '';
                applyFilterAndSearch();

                firstMissing.input.focus();
                firstMissing.input.scrollIntoView({ behavior: 'smooth', block: 'center' });

                if (typeof window.showToast === 'function') {
                    window.showToast(
                        `Alasan selisih untuk ${firstMissing.label} wajib diisi sebelum validasi final.`,
                        'error'
                    );
                }
                return;
            }

            const modalKurang = document.getElementById('modalKurangSummary');
            const modalLebih = document.getElementById('modalLebihSummary');
            const modalNet = document.getElementById('modalNetSummary');

            if (modalKurang) {
                modalKurang.textContent = `${metrics.kurangBatch} batch (${metrics.kurangUnit} unit) • ${metrics.kurangVal > 0 ? `-${formatRupiah(metrics.kurangVal)}` : 'Rp 0'}`;
            }
            if (modalLebih) {
                modalLebih.textContent = `${metrics.lebihBatch} batch (${metrics.lebihUnit} unit) • ${metrics.lebihVal > 0 ? `+${formatRupiah(metrics.lebihVal)}` : 'Rp 0'}`;
            }
            if (modalNet) {
                modalNet.textContent = metrics.netVal > 0 ? `+${formatRupiah(metrics.netVal)}` : formatRupiah(metrics.netVal);
            }

            if (typeof window.openModal === 'function') {
                window.openModal('confirmOpnameModal');
            }
        });
    }

    if (submitConfirmBtn && draftForm && formMethodInput) {
        submitConfirmBtn.addEventListener('click', () => {
            const confirmAction = draftForm.dataset.confirmAction;
            if (!confirmAction) {
                return;
            }
            submitConfirmBtn.disabled = true;
            formMethodInput.value = 'POST';
            draftForm.action = confirmAction;
            draftForm.submit();
        });
    }

    evaluateRows();
    applyFilterAndSearch();
}
