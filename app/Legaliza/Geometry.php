<?php

namespace App\Legaliza;

use Illuminate\Validation\ValidationException;

final class Geometry
{
    public static function parse(string $value): array
    {
        $data = json_decode($value, true, 32);
        if (($data['type'] ?? null) !== 'Polygon' || !is_array($data['coordinates'] ?? null)
            || !array_is_list($data['coordinates']) || !$data['coordinates']) {
            self::invalid();
        }
        foreach ($data['coordinates'] as $ring) {
            if (!is_array($ring) || !array_is_list($ring) || count($ring) < 4 || $ring[0] !== end($ring)) {
                self::invalid();
            }
            foreach ($ring as $point) {
                if (!is_array($point) || !array_is_list($point) || count($point) !== 2
                    || !(is_int($point[0]) || is_float($point[0]))
                    || !(is_int($point[1]) || is_float($point[1]))
                    || abs($point[0]) > 180 || abs($point[1]) > 90) {
                    self::invalid();
                }
            }
        }
        return ['type' => 'Polygon', 'coordinates' => $data['coordinates']];
    }

    public static function preview(\Illuminate\Support\Collection $records): array
    {
        $points = $records->flatMap(fn ($r) => collect($r->data['geometry']['coordinates'])->collapse());
        if ($points->isEmpty()) {
            return [];
        }
        $minX = $points->min(0);
        $minY = $points->min(1);
        $width = $points->max(0) - $minX;
        $height = $points->max(1) - $minY;
        $scale = min(280 / max($width, 0.0000000001), 180 / max($height, 0.0000000001));
        return $records->map(fn ($r) => [
            'label' => $r->label,
            'type' => $r->type,
            'path' => collect($r->data['geometry']['coordinates'])->map(fn ($ring) =>
                'M'.collect($ring)->map(fn ($p) => round(20 + ($p[0] - $minX) * $scale, 2).','.round(200 - ($p[1] - $minY) * $scale, 2))->join(' L').' Z'
            )->join(' '),
        ])->values()->all();
    }

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['geometry' => 'Envie um Polygon GeoJSON com anéis fechados e coordenadas longitude/latitude válidas.']);
    }
}
