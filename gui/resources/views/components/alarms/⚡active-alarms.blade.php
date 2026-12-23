<?php

use Livewire\Attributes\Reactive;
use Livewire\Component;

// Top panel of the alarms page. Selecting and acknowledging are handled by the alarms page
new class extends Component {
    #[Reactive]
    public array $alarms;

    // Key of the alarm shown in the diagnosis panel
    #[Reactive]
    public ?string $selected;

    #[Reactive]
    public bool $hasData;

    public const PRIORITY_STYLES = [
        'Critical' => ['dot' => 'bg-red-600', 'edge' => 'border-l-red-600'],
        'High' => ['dot' => 'bg-orange-500', 'edge' => 'border-l-orange-500'],
        'Medium' => ['dot' => 'bg-yellow-500', 'edge' => 'border-l-yellow-500'],
    ];
};
?>

@php
    $unacknowledged = count(array_filter($alarms, fn ($alarm) => !$alarm['acknowledgedAt']));
@endphp

<section class="rounded-lg shadow-lg bg-white/60 dark:bg-white/5 p-4 box-border flex flex-col gap-3 flex-none h-60">
    <div class="flex items-center justify-between gap-4 min-h-7">
        <h2 class="font-semibold text-sm select-none">
            Active: {{ count($alarms) }}
            @if ($unacknowledged)
                <span class="ml-2 font-medium text-xs text-red-700 dark:text-red-300">{{ $unacknowledged }} not acknowledged</span>
            @endif
        </h2>

        @if ($unacknowledged > 1)
            <button type="button" wire:click="$parent.acknowledgeAll()"
                class="cursor-pointer rounded-lg bg-[#C7C7C7] hover:bg-[#B5B5B5] px-3 py-1.5 text-black duration-150!">Acknowledge all</button>
        @endif
    </div>

    @unless ($hasData)
        <p role="status" class="rounded-lg bg-yellow-500/20 px-3 py-2">
            No data from the simulator. {{ $alarms ? 'These are the last known alarms.' : 'Alarms cannot be detected until it is running.' }}
        </p>
    @endunless

    @if ($alarms)
        <div class="flex-1 min-h-0 overflow-auto">
            <table class="w-full text-left">
                <thead class="sticky top-0 bg-stone-200 dark:bg-neutral-700 select-none">
                    <tr>
                        <th scope="col" class="px-3 py-2 font-semibold">Alarm</th>
                        <th scope="col" class="px-3 py-2 font-semibold">Priority</th>
                        <th scope="col" class="px-3 py-2 font-semibold">Date &amp; Time</th>
                        <th scope="col" class="px-3 py-2 font-semibold">Active for</th>
                        <th scope="col" class="px-3 py-2 font-semibold">Status</th>
                        <th scope="col" class="px-3 py-2 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/10 dark:divide-white/10">
                    @foreach ($alarms as $alarm)
                        <tr wire:key="alarm-{{ $alarm['key'] }}-{{ $alarm['raisedAt'] }}"
                            wire:click="$parent.select('{{ $alarm['key'] }}')"
                            class="cursor-pointer duration-150! {{ $selected === $alarm['key'] ? 'bg-black/10 dark:bg-white/10' : 'hover:bg-black/5 dark:hover:bg-white/5' }}">
                            <td class="px-3 py-2 border-l-4 {{ self::PRIORITY_STYLES[$alarm['priority']]['edge'] }}">
                                <button type="button" wire:click.stop="$parent.select('{{ $alarm['key'] }}')"
                                    aria-pressed="{{ $selected === $alarm['key'] ? 'true' : 'false' }}"
                                    class="cursor-pointer text-left {{ $alarm['acknowledgedAt'] ? '' : 'font-semibold' }}">{{ $alarm['name'] }}</button>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="inline-block h-2 w-2 mr-1.5 rounded-full {{ self::PRIORITY_STYLES[$alarm['priority']]['dot'] }}"></span>{{ $alarm['priority'] }}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span wire:ignore x-data
                                    x-text="new Date({{ $alarm['raisedAt'] }} * 1000).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'medium' })"></span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ $alarm['activeFor'] }}</td>
                            <td class="px-3 py-2">{{ $alarm['acknowledgedAt'] ? 'Acknowledged' : 'Not acknowledged' }}</td>
                            <td class="px-3 py-1.5">
                                @if ($alarm['acknowledgedAt'])
                                    <span class="opacity-60">None</span>
                                @else
                                    <button type="button" wire:click.stop="$parent.acknowledge('{{ $alarm['key'] }}')"
                                        class="cursor-pointer rounded-lg bg-[#C7C7C7] hover:bg-[#B5B5B5] px-3 py-1 text-black duration-150!">Acknowledge</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($hasData)
        <div class="flex-1 flex flex-col items-center justify-center gap-1 select-none">
            <p class="flex items-center gap-2 text-sm font-medium"><span class="h-2.5 w-2.5 rounded-full bg-green-500"></span>No active alarms</p>
            <p class="opacity-70">New alarms appear here as soon as the simulator reports them.</p>
        </div>
    @endif
</section>
