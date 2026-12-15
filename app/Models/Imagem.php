<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Imagem extends Model
{
    use HasUuids;

    protected $table = 'imagens';

    protected $guarded = [];
}
