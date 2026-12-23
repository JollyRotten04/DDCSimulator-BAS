<?php

use Livewire\Attributes\Reactive;
use Livewire\Component;

// Explains the alarm selected on the alarms page
new class extends Component {
    #[Reactive]
    public ?array $alarm;

    // Live values related to the alarm, as label => text
    #[Reactive]
    public array $readings;
};
?>

<section class="rounded-lg shadow-lg bg-white/60 dark:bg-white/5 p-4 box-border flex flex-col gap-4 flex-1 min-w-0 overflow-y-auto">
    <h2 class="font-semibold text-sm select-none">Diagnosis{{ $alarm ? ': ' . $alarm['name'] : '' }}
    </h2>

    @if ($alarm)
        @if ($readings)
            <dl class="flex flex-wrap gap-x-8 gap-y-3 pb-4 border-b border-black/10 dark:border-white/10">
                @foreach ($readings as $label => $value)
                    <div>
                        <dt class="opacity-70">{{ $label }}</dt>
                        <dd class="text-base font-medium tabular-nums">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-x-8 gap-y-4 leading-relaxed">
            <div class="flex flex-col gap-4">
                <div>
                    <h3 class="font-semibold">Possible cause</h3>
                    <p>{{ $alarm['cause'] }}</p>
                </div>
                <div>
                    <h3 class="font-semibold">Automatic response</h3>
                    <p>{{ $alarm['response'] }}</p>
                </div>
            </div>
            <div>
                <h3 class="font-semibold">Suggested checks</h3>
                <ol class="list-decimal pl-4 flex flex-col gap-1">
                    @foreach ($alarm['steps'] as $step)
                        <li>{{ $step }}</li>
                    @endforeach
                </ol>
            </div>
        </div>
    @else
        <p class="opacity-70">When an alarm is active, its possible cause and suggested checks appear here.</p>
    @endif
</section>
