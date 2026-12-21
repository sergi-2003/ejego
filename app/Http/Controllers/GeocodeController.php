<?php

namespace App\Http\Controllers;

use App\Models\Lugar;
use App\Services\GooglePlaces;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GeocodeController extends Controller
{
    public function __construct(private GooglePlaces $google) {}

    public function buscar(Request $r)
    {
        $d = $r->validate([
            'q'       => 'required|string|min:3|max:80',
            'lat'     => 'nullable|numeric|between:-90,90',
            'lng'     => 'nullable|numeric|between:-180,180',
            'session' => 'required|uuid',
        ]);

        $q   = Str::of($d['q'])->squish()->toString();
        // Redondeo (~1 km): Google recibe solo una zona, no la ubicación exacta
        $lat = round((float) ($d['lat'] ?? 4.5339), 2);
        $lng = round((float) ($d['lng'] ?? -75.6811), 2);

        // 1) Tu tabla primero (0 costo)
        $propios = Lugar::buscar($q)->limit(6)->get();
        $items   = $propios->map->toSugerencia()->all();
        $degradado = false;

        // 2) Google solo si tu tabla no alcanza
        if (count($items) < 4) {
            try {
                $idsPropios     = $propios->pluck('google_place_id')->filter()->all();
                $titulosPropios = $propios->pluck('nombre_norm')->all();

                foreach ($this->google->autocompletar($q, $lat, $lng, $d['session']) as $g) {
                    if (in_array($g['place_id'], $idsPropios, true)) continue;
                    if (in_array(Lugar::norm($g['titulo']), $titulosPropios, true)) continue;
                    $items[] = $g;
                }
            } catch (\Throwable $e) {
                report($e);          // que NO falle en silencio
                $degradado = true;   // la app avisa y ofrece el mapa
            }
        }

        // No se registra el texto buscado (dato personal)
        return response()->json([
            'items'     => array_slice($items, 0, 8),
            'degradado' => $degradado,
        ]);
    }

    public function detalle(Request $r)
    {
        $d = $r->validate([
            'place_id' => ['required', 'regex:/^[A-Za-z0-9_-]{10,300}$/'],
            'session'  => 'required|uuid',
        ]);

        try {
            $p = $this->google->detalle($d['place_id'], $d['session']);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'No se pudo obtener el punto'], 502);
        }

        if (!$p) {
            return response()->json(['message' => 'Lugar no encontrado'], 404);
        }

        return response()->json($p);
    }
}