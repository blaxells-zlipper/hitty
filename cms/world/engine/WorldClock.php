<?php
/** One persistent world clock, independent of logins and emulator restarts. */
final class WorldClock {
    public const CYCLE_SECONDS = 3600;
    public const START_HOUR = 6;
    public static function snapshot(?float $now = null): array {
        return ['serverTime'=>$now ?? microtime(true), 'epoch'=>0,
            'cycleSeconds'=>self::CYCLE_SECONDS, 'startHour'=>self::START_HOUR];
    }
}
