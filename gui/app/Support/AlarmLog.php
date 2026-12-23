<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Remembers when each alarm started, whether someone acknowledged it, and which alarms cleared recently.
 * The simulator only reports which alarms are on right now.
 */
class AlarmLog
{
    /** Alarm flags the simulator reports */
    public const KEYS = ['smokeAlarm', 'pipeBurst', 'beltSnapped', 'fanFailureAlarm', 'sensorFailureAlarm', 'pipeFrozen', 'moldAlarm'];

    private const CACHE_KEY = 'alarm_log';
    private const HISTORY_LIMIT = 50;

    /** @return array{active: array<string, array{raisedAt: int, acknowledgedAt: ?int}>, history: array<int, array{key: string, raisedAt: int, acknowledgedAt: ?int, clearedAt: int}>} */
    public static function read(): array
    {
        return Cache::get(self::CACHE_KEY, ['active' => [], 'history' => []]);
    }

    /** Record alarms that started or cleared since the last simulator update */
    public static function sync(array $stats): void
    {
        $on = array_values(array_filter(self::KEYS, fn ($key) => filter_var($stats[$key] ?? false, FILTER_VALIDATE_BOOLEAN)));
        $known = array_keys(self::read()['active']);

        // Updates arrive every second or so, and most of them change nothing
        if (!array_diff($on, $known) && !array_diff($known, $on)) {
            return;
        }

        self::change(function (array $log) use ($on) {
            $now = now()->timestamp;

            foreach (array_diff(array_keys($log['active']), $on) as $key) {
                array_unshift($log['history'], ['key' => $key, ...$log['active'][$key], 'clearedAt' => $now]);
                unset($log['active'][$key]);
            }

            foreach ($on as $key) {
                $log['active'][$key] ??= ['raisedAt' => $now, 'acknowledgedAt' => null];
            }

            $log['history'] = array_slice($log['history'], 0, self::HISTORY_LIMIT);

            return $log;
        });
    }

    /** Mark active alarms as seen. This does not clear them */
    public static function acknowledge(array $keys): void
    {
        self::change(function (array $log) use ($keys) {
            foreach ($keys as $key) {
                if (isset($log['active'][$key])) {
                    $log['active'][$key]['acknowledgedAt'] ??= now()->timestamp;
                }
            }

            return $log;
        });
    }

    // The lock stops a simulator update and an acknowledgement from overwriting each other
    private static function change(callable $callback): void
    {
        Cache::lock(self::CACHE_KEY . '_lock', 5)->block(3, function () use ($callback) {
            Cache::forever(self::CACHE_KEY, $callback(self::read()));
        });
    }
}
