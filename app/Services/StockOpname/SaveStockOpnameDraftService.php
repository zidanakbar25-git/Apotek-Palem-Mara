<?php

namespace App\Services\StockOpname;

use App\Models\DetailStockOpname;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaveStockOpnameDraftService
{
    /**
     * Simpan perubahan stok fisik dan alasan selisih pada sesi opname berstatus Draf.
     *
     * @param  array<int|string, array{stok_fisik: int|string, alasan?: ?string}>  $items
     * @return array{stock_opname: StockOpname, updated_count: int}
     */
    public function execute(StockOpname $stockOpname, User $user, array $items): array
    {
        return DB::transaction(function () use ($stockOpname, $user, $items): array {
            /** @var StockOpname $lockedOpname */
            $lockedOpname = StockOpname::query()
                ->whereKey($stockOpname->id_stock_opname)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOpname->status !== 'Draf') {
                throw new InvalidArgumentException('Sesi stock opname sudah berstatus Final dan tidak dapat diubah.');
            }

            $details = DetailStockOpname::query()
                ->where('id_stock_opname', $lockedOpname->id_stock_opname)
                ->get()
                ->keyBy('id_detail_opname');

            $updatedCount = 0;

            foreach ($items as $detailId => $row) {
                $id = (int) $detailId;
                /** @var ?DetailStockOpname $detail */
                $detail = $details->get($id);

                if ($detail === null) {
                    continue;
                }

                $stokFisik = max(0, (int) $row['stok_fisik']);
                $selisih = $stokFisik - (int) $detail->stok_sistem;
                $alasanTrimmed = trim((string) ($row['alasan'] ?? ''));

                $detail->stok_fisik = $stokFisik;
                $detail->selisih = $selisih;
                $detail->alasan = $alasanTrimmed !== '' ? $alasanTrimmed : null;
                $detail->save();

                $updatedCount++;
            }

            if ($updatedCount === 0) {
                throw new InvalidArgumentException('Tidak ada item detail yang cocok dengan sesi stock opname ini.');
            }

            $lockedOpname->id_user_draf = $user->id_user;
            $lockedOpname->touch();
            $lockedOpname->save();

            return [
                'stock_opname' => $lockedOpname->fresh(['userDraf', 'userValidasi']),
                'updated_count' => $updatedCount,
            ];
        });
    }
}
