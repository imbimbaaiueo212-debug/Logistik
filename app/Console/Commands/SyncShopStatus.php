<?php

namespace App\Console\Commands;

use App\Modules\Import\Services\CasdanaStatusSync;
use Illuminate\Console\Command;

class SyncShopStatus extends Command
{
    protected $signature = 'shop:sync-status';

    protected $description = 'Hitung ulang status_shop, status_kasdana dan status_sync di tabel Jakarta & Logistik (status biMBA Shop dan Kasdana TIDAK diubah)';

    public function handle(CasdanaStatusSync $sync): int
    {
        $r = $sync->sync();

        $this->info("Kasdana sukses: {$r['casdana_sukses']} | status sync tabel Jakarta/Logistik diperbarui: {$r['header_diperbarui']} baris");

        return self::SUCCESS;
    }
}
