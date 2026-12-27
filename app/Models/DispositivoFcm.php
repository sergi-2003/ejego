<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DispositivoFcm extends Model
{
    protected $table = 'dispositivos_fcm';

    protected $fillable = ['usuario_id', 'token', 'plataforma', 'ultima_actividad_en'];

    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return ['ultima_actividad_en' => 'datetime'];
    }

    public static function hashDe(string $token): string
    {
        return hash('sha256', $token);
    }

    // Al asignar el token se calcula su hash.
    protected function token(): Attribute
    {
        return Attribute::set(fn (string $value) => [
            'token' => $value,
            'token_hash' => self::hashDe($value),
        ]);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}