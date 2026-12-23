<?php

use App\Support\AlarmLog;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;

// Owns the alarm data and hands each panel the part it shows
new class extends Component
{
    // Latest simulator update, or null when it is not running. The parent page's timer keeps it current.
    // Do not add wire:poll here: a second timer makes the panels below redraw with old data
    #[Reactive]
    public ?array $stats = null;

    // Alarm shown in the diagnosis panel. Empty means the most urgent one
    public string $selected = '';

    // The responses describe what DDCSimulator.java does while the alarm is on. Keep them in step with it
    private const ALARMS = [
        'smokeAlarm' => [
            'name' => 'Smoke detected',
            'priority' => 'Critical',
            'cause' => 'Smoke has been detected, or the smoke alarm was switched on from the control panel.',
            'response' => 'The supply fan is stopped, the cooling valve is closed and the fan cannot restart. The outdoor damper is not moved.',
            'steps' => ['Follow the building fire procedure first.', 'Check that the supply fan has stopped.', 'Clear the alarm only once the area is confirmed safe.'],
        ],
        'pipeBurst' => [
            'name' => 'Pipe burst',
            'priority' => 'Critical',
            'cause' => 'A water pipe serving the unit has been reported as burst.',
            'response' => 'None. The simulator reports this fault but does not act on it.',
            'steps' => ['Isolate the water supply to the unit.', 'Close the cooling valve from the control panel.', 'Inspect the coil and nearby equipment for water damage.'],
        ],
        'beltSnapped' => [
            'name' => 'Fan belt snapped',
            'priority' => 'Critical',
            'cause' => 'The belt between the motor and the supply fan has been reported as broken.',
            'response' => 'The fan cannot turn. If it is told to run for two cycles, the fan failure alarm follows.',
            'steps' => ['Switch the supply fan off and isolate its power.', 'Replace the belt and check the pulley alignment.', 'Restart the simulator if the fan failure alarm also came on.'],
        ],
        'fanFailureAlarm' => [
            'name' => 'Supply fan failure',
            'priority' => 'High',
            'cause' => 'The fan was told to run but stayed stopped for two cycles, or the alarm was switched on from the control panel.',
            'response' => 'The supply fan is held off, the cooling valve is closed and humidity control stops.',
            'steps' => ['Check whether the fan belt alarm is also active.', 'Check the motor, belt and power supply.', 'If the simulator detected the fault itself, restart it after the repair.'],
        ],
        'sensorFailureAlarm' => [
            'name' => 'Temperature sensor failure',
            'priority' => 'High',
            'cause' => 'The room temperature is outside 40–110°F or is not a valid reading, or the alarm was switched on from the control panel.',
            'response' => 'The supply fan runs at full speed as a precaution, unless it is under manual control or stopped by another alarm.',
            'steps' => ['Compare the reading with a handheld thermometer.', 'Check the sensor wiring and connection.', 'Replace the sensor if the reading is still wrong.'],
        ],
        'pipeFrozen' => [
            'name' => 'Pipe frozen',
            'priority' => 'High',
            'cause' => 'A water pipe serving the unit has been reported as frozen.',
            'response' => 'None. The simulator reports this fault but does not act on it.',
            'steps' => ['Close the outdoor damper to keep cold air out.', 'Thaw the pipe slowly.', 'Watch for leaks as it thaws.'],
        ],
        'moldAlarm' => [
            'name' => 'Mold risk',
            'priority' => 'Medium',
            'cause' => 'The mold alarm was switched on from the control panel. The simulator does not detect this risk itself.',
            'response' => 'None directly. Normal humidity control starts drying the air above 60% RH.',
            'steps' => ['Check the indoor humidity reading.', 'Inspect the coil, drain pan and filters.', 'Clear the alarm once humidity is back to normal.'],
        ],
    ];

    private const PRIORITY_ORDER = ['Critical' => 0, 'High' => 1, 'Medium' => 2];

    #[Computed]
    public function log(): array
    {
        return AlarmLog::read();
    }

    // Unacknowledged first, then by priority, then newest first
    #[Computed]
    public function active(): array
    {
        return collect($this->log['active'])
            ->map(fn ($alarm, $key) => [
                'key' => $key,
                ...$alarm,
                ...self::ALARMS[$key],
                'activeFor' => $this->duration(max(0, now()->timestamp - $alarm['raisedAt'])),
            ])
            ->sortBy(fn ($alarm) => [
                $alarm['acknowledgedAt'] ? 1 : 0,
                self::PRIORITY_ORDER[$alarm['priority']],
                -$alarm['raisedAt'],
            ])
            ->values()
            ->all();
    }

    #[Computed]
    public function current(): ?array
    {
        return collect($this->active)->firstWhere('key', $this->selected) ?? $this->active[0] ?? null;
    }

    // Alarms that have cleared, newest first
    #[Computed]
    public function events(): array
    {
        return array_map(fn ($event) => [
            ...$event,
            'name' => self::ALARMS[$event['key']]['name'] ?? $event['key'],
            'activeFor' => $this->duration($event['clearedAt'] - $event['raisedAt']),
        ], $this->log['history']);
    }

    // Live values that help explain the alarm being shown
    #[Computed]
    public function readings(): array
    {
        if (!$this->stats || !$this->current) {
            return [];
        }

        $stats = $this->stats;
        $temperature = is_numeric($stats['temp']) ? number_format($stats['temp'], 1) . '°F' : 'No valid reading';
        $fan = $stats['fanRunning'] ? 'Running at ' . round($stats['fanSpeed'] * 100) . '%' : 'Stopped';
        $valve = round($stats['valvePosition']) . '% open';
        $damper = round($stats['outdoorDampersPosition']) . '% open';
        $humidity = round($stats['relativeHumidity']) . '% RH';

        return match ($this->current['key']) {
            'smokeAlarm' => ['Supply fan' => $fan, 'Cooling valve' => $valve, 'Outdoor damper' => $damper],
            'pipeBurst' => ['Cooling valve' => $valve, 'Indoor humidity' => $humidity],
            'beltSnapped', 'fanFailureAlarm' => ['Supply fan' => $fan, 'Room temperature' => $temperature],
            'sensorFailureAlarm' => ['Room temperature' => $temperature, 'Supply fan' => $fan],
            'pipeFrozen' => ['Outdoor temperature' => number_format($stats['outdoorTempF'], 1) . '°F', 'Outdoor damper' => $damper],
            'moldAlarm' => ['Indoor humidity' => $humidity, 'Dehumidifier' => $stats['dehumidificationMode'] ? 'On' : 'Off'],
        };
    }

    public function select(string $key): void
    {
        $this->selected = $key;
    }

    public function acknowledge(string $key): void
    {
        AlarmLog::acknowledge([$key]);
        unset($this->log, $this->active, $this->current);
    }

    public function acknowledgeAll(): void
    {
        AlarmLog::acknowledge(array_column($this->active, 'key'));
        unset($this->log, $this->active, $this->current);
    }

    private function duration(int $seconds): string
    {
        return match (true) {
            $seconds < 60 => $seconds . 's',
            $seconds < 3600 => intdiv($seconds, 60) . 'm ' . ($seconds % 60) . 's',
            $seconds < 86400 => intdiv($seconds, 3600) . 'h ' . intdiv($seconds % 3600, 60) . 'm',
            default => intdiv($seconds, 86400) . 'd ' . intdiv($seconds % 86400, 3600) . 'h',
        };
    }
};
?>

<div class="dark:scheme-dark flex flex-col gap-4 h-full w-full min-h-0 text-xs text-black dark:text-white">
    <livewire:alarms.active-alarms wire:key="active-alarms" :alarms="$this->active" :selected="$this->current['key'] ?? null"
        :hasData="$stats !== null" />

    <div class="flex flex-1 gap-4 min-h-0">
        <livewire:alarms.diagnosis wire:key="diagnosis" :alarm="$this->current" :readings="$this->readings" />

        <livewire:alarms.event-logs wire:key="event-logs" :events="$this->events" />
    </div>
</div>
