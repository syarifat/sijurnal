<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Indikator extends Model
{
    protected $table = 'indikator_alat_ajar';

    protected $fillable = ['nama'];
}
