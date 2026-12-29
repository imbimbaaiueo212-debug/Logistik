<?php

namespace App\Modules\OrderManual\Models;

use Illuminate\Database\Eloquent\Model;

class ManualPasifImport extends Model
{
    protected $table = 'manual_pasif_imports';

    protected $guarded = [];

    public const MODUL = 'modul_pasif';
    public const KAOS  = 'kaos_atk_pasif';

    public static function labelJenis(?string $j): string
    {
        return $j === self::KAOS ? 'Kaos & ATK Pasif' : 'Modul Pasif';
    }
}
