<?php

use Livewire\Attributes\Reactive;
use Livewire\Component;

// Alarms that have cleared, newest first
new class extends Component {
    #[Reactive]
    public array $events;
};
?>

<section class="rounded-lg shadow-lg bg-white/60 dark:bg-white/5 p-4 box-border flex flex-col gap-3 w-1/3 flex-none">
    <h2 class="font-semibold text-sm select-none">Event Logs</h2>

    <ul class="flex-1 min-h-0 overflow-y-auto divide-y divide-black/10 dark:divide-white/10">
        @forelse ($events as $event)
            <li wire:key="event-{{ $event['key'] }}-{{ $event['raisedAt'] }}-{{ $event['clearedAt'] }}" class="py-2">
                <p class="font-medium">{{ $event['name'] }}</p>
                <p class="opacity-70">
                    <span wire:ignore x-data
                        x-text="new Date({{ $event['clearedAt'] }} * 1000).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' })"></span>,
                    active for {{ $event['activeFor'] }}{{ $event['acknowledgedAt'] ? '' : ', never acknowledged' }}
                </p>
            </li>
        @empty
            <li class="opacity-70">Logs for events appear here</li>
        @endforelse
    </ul>
</section>
