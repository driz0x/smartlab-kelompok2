<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pc extends Model
{
    protected $fillable = [
        'kode_pc',
        'nama_perangkat',
        'spesifikasi',
        'lokasi',
        'status',
    ];
}