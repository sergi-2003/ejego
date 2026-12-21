<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Lugar extends Model
{
    protected $table = 'lugares';

    protected $fillable = [
        'nombre', 'alias', 'categoria', 'municipio',
        'lat', 'lng', 'lat_porteria', 'lng_porteria',
        'google_place_id', 'activo',
    ];

    protected $casts = [
        'lat' => 'float', 'lng' => 'float',
        'lat_porteria' => 'float', 'lng_porteria' => 'float',
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Lugar $l) {
            $l->nombre_norm = self::norm($l->nombre);
            $l->alias_norm  = $l->alias ? self::norm($l->alias) : null;
        });
    }

    /** minúsculas, sin tildes, solo letras/números/espacios */
    public static function norm(string $s): string
    {
        return Str::of(Str::ascii($s))
            ->lower()
            ->replaceMatches('/[^a-z0-9\s]/', ' ')
            ->squish()
            ->toString();
    }

    /** Todas las palabras escritas deben aparecer en nombre o alias. Prefijo primero, nombres cortos primero. */
    public function scopeBuscar(Builder $q, string $texto): Builder
    {
        $norm = self::norm($texto);
        $tokens = array_values(array_filter(explode(' ', $norm), fn ($t) => strlen($t) >= 2));

        $q->where('activo', true);

        if (empty($tokens)) {
            return $q->whereRaw('1 = 0');
        }

        foreach ($tokens as $t) {
            $q->where(fn ($w) => $w
                ->where('nombre_norm', 'like', "%{$t}%")
                ->orWhere('alias_norm', 'like', "%{$t}%"));
        }

        // SQL Server usa LEN(); MySQL/Postgres/SQLite usan LENGTH()
        $len = $q->getModel()->getConnection()->getDriverName() === 'sqlsrv' ? 'LEN' : 'LENGTH';

        return $q
            ->orderByRaw('CASE WHEN nombre_norm LIKE ? THEN 0 ELSE 1 END', ["{$norm}%"])
            ->orderByRaw("{$len}(nombre_norm)");
    }

    public function toSugerencia(): array
    {
        return [
            'id'        => "lugar:{$this->id}",
            'fuente'    => 'propio',
            'titulo'    => $this->nombre,
            'subtitulo' => collect([$this->categoria, $this->municipio])->filter()->implode(' · '),
            'categoria' => $this->categoria,
            // si hay portería, el pasajero se recoge/deja ahí
            'lat'       => $this->lat_porteria ?? $this->lat,
            'lng'       => $this->lng_porteria ?? $this->lng,
            'place_id'  => null,
        ];
    }
}