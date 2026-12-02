<?php

namespace App\Support;

class Duration
{
    /**
     * Durée lisible : « 45 min », « 1 h », « 1 h 25 min », « 2 h 05 min ».
     */
    public static function format(?int $seconds): ?string
    {
        if (! $seconds || $seconds <= 0) {
            return null;
        }

        $minutes = intdiv($seconds, 60);

        if ($minutes < 60) {
            return max(1, $minutes).' min';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0
            ? $hours.' h'
            : $hours.' h '.str_pad((string) $rest, 2, '0', STR_PAD_LEFT).' min';
    }
}
