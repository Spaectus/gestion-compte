<?php

namespace App\Helper;

/**
 * Durations as the application writes them: "3h00", "-1h30".
 */
class Duration
{
    public static function fromMinutes(int $minutes): string
    {
        $formatted = sprintf('%dh%02d', intdiv(abs($minutes), 60), abs($minutes) % 60);

        return $minutes < 0 ? '-' . $formatted : $formatted;
    }
}
