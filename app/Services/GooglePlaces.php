<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Cliente mínimo de Google Places API (New).
 * - autocompletar(): no devuelve coordenadas (solo sugerencias).
 * - detalle(): devuelve coordenadas y cierra la sesión de facturación.
 * El mismo $session (UUID) debe usarse en ambas llamadas.
 */
class GooglePlaces
{
    private const BASE = 'https://places.googleapis.com/v1';

    private function headers(?string $fieldMask = null): array
    {
        $key = config('services.google_places.key');
        if (!$key) {
            throw new \RuntimeException('GOOGLE_PLACES_KEY no está configurada');
        }

        return array_filter([
            'X-Goog-Api-Key'   => $key,
            'X-Goog-FieldMask' => $fieldMask,
        ]);
    }

    public function autocompletar(string $q, float $lat, float $lng, string $session): array
    {
        $res = Http::withHeaders($this->headers())
            ->timeout(4)
            ->acceptJson()
            ->post(self::BASE . '/places:autocomplete', [
                'input'               => $q,
                'sessionToken'        => $session,
                'languageCode'        => 'es',
                'regionCode'          => 'CO',
                'includedRegionCodes' => ['co'],
                'locationBias'        => ['circle' => [
                    'center'       => ['latitude' => $lat, 'longitude' => $lng],
                    'radiusMeters' => 30000.0,
                ]],
            ]);

        $res->throw();

        return collect($res->json('suggestions', []))
            ->pluck('placePrediction')
            ->filter()
            ->map(fn ($p) => [
                'id'        => 'g:' . $p['placeId'],
                'fuente'    => 'google',
                'titulo'    => $p['structuredFormat']['mainText']['text'] ?? ($p['text']['text'] ?? ''),
                'subtitulo' => $p['structuredFormat']['secondaryText']['text'] ?? null,
                'categoria' => null,
                'lat'       => null,
                'lng'       => null,
                'place_id'  => $p['placeId'],
            ])
            ->values()
            ->all();
    }

    public function detalle(string $placeId, string $session): ?array
    {
        // Pide SOLO estos campos: cada campo extra puede subir el SKU (y el costo).
        $res = Http::withHeaders($this->headers('id,location,formattedAddress'))
            ->timeout(4)
            ->acceptJson()
            ->get(self::BASE . '/places/' . rawurlencode($placeId), [
                'sessionToken' => $session,
                'languageCode' => 'es',
                'regionCode'   => 'CO',
            ]);

        if ($res->status() === 404) {
            return null;
        }
        $res->throw();

        $loc = $res->json('location');
        if (!isset($loc['latitude'], $loc['longitude'])) {
            return null;
        }

        return [
            'direccion' => $res->json('formattedAddress'),
            'lat'       => (float) $loc['latitude'],
            'lng'       => (float) $loc['longitude'],
        ];
    }
}