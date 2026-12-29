<?php

namespace App\Modules\Souvenir\Models;

use Illuminate\Database\Eloquent\Model;

class SouvenirPeriode extends Model
{
    protected $table = 'souvenir_periodes';

    protected $fillable = ['nama', 'edisi', 'tanggal_input', 'keterangan', 'created_by'];

    protected $casts = ['tanggal_input' => 'date'];

    public function items()
    {
        return $this->hasMany(SouvenirItem::class, 'periode_id');
    }

    public function serahTerimas()
    {
        return $this->hasMany(SouvenirSerahTerima::class, 'periode_id');
    }
}
