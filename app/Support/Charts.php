<?php

namespace App\Support;

/** Small helpers that turn numbers into SVG geometry for the dashboard. */
class Charts
{
    /**
     * Smooth line + closed area path for a series of numbers.
     *
     * @return array{line:string, area:string, points:array<int,array{0:float,1:float}>}
     */
    public static function smooth(array $values, int $width = 560, int $height = 190, int $pad = 12): array
    {
        $n = count($values);
        $max = max(array_merge($values, [1]));
        $points = [];
        foreach (array_values($values) as $i => $v) {
            $x = $pad + ($n > 1 ? $i * (($width - 2 * $pad) / ($n - 1)) : 0);
            $y = $height - $pad - ($v / $max) * ($height - 2 * $pad - 8);
            $points[] = [round($x, 1), round($y, 1)];
        }
        if ($n === 0) {
            return ['line' => '', 'area' => '', 'points' => []];
        }

        $line = 'M'.$points[0][0].' '.$points[0][1];
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $points[max($i - 1, 0)];
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            $p3 = $points[min($i + 2, $n - 1)];
            $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
            $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
            $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
            $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
            $line .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $c1x, $c1y, $c2x, $c2y, $p2[0], $p2[1]);
        }
        $last = end($points);
        $first = $points[0];
        $area = $line.' L'.$last[0].' '.$height.' L'.$first[0].' '.$height.' Z';

        return ['line' => $line, 'area' => $area, 'points' => $points];
    }

    /**
     * Donut segments using pathLength=100 circles.
     *
     * @param  array<string,float>  $values  label => amount
     * @return array<int,array{label:string,value:float,pct:float,offset:float,color:string}>
     */
    public static function donut(array $values, array $palette): array
    {
        $sum = array_sum($values) ?: 1;
        $out = [];
        $offset = 0;
        $i = 0;
        foreach ($values as $label => $value) {
            $pct = round($value / $sum * 100, 2);
            $out[] = [
                'label' => (string) $label,
                'value' => (float) $value,
                'pct' => $pct,
                'offset' => $offset,
                'color' => $palette[$i % count($palette)],
            ];
            $offset += $pct;
            $i++;
        }

        return $out;
    }

    /** Percentage change between two numbers, null when there is no base. */
    public static function change(float $now, float $before): ?float
    {
        if ($before == 0.0) {
            return null;
        }

        return round(($now - $before) / $before * 100, 1);
    }
}
