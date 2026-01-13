<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Finca extends Model
{
    protected $table = 'fincas';
    
    protected $fillable = [
        'id_propietario',
        'nombre',
        'ubicación',
        'extensión',
        'descripción',
        'imágenes',
        'estado'
    ];
}
