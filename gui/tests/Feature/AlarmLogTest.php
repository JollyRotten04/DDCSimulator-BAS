<?php

namespace Tests\Feature;

use App\Support\AlarmLog;
use Tests\TestCase;

class AlarmLogTest extends TestCase
{
    public function test_an_alarm_keeps_its_start_time_and_moves_to_history_when_it_clears(): void
    {
        $this->travelTo('2026-01-01 08:00:00');
        $start = now()->timestamp;
        $this->postJson('/api/ahu/update', ['smokeAlarm' => true])->assertOk();

        $this->travel(5)->minutes();
        $this->postJson('/api/ahu/update', ['smokeAlarm' => true])->assertOk();
        $this->assertSame(['smokeAlarm' => ['raisedAt' => $start, 'acknowledgedAt' => null]], AlarmLog::read()['active']);

        $this->postJson('/api/ahu/update', ['smokeAlarm' => false])->assertOk();
        $log = AlarmLog::read();
        $this->assertSame([], $log['active']);
        $this->assertSame('smokeAlarm', $log['history'][0]['key']);
        $this->assertSame($start + 300, $log['history'][0]['clearedAt']);
    }

    public function test_acknowledging_does_not_clear_an_alarm_and_does_not_carry_over_to_the_next_one(): void
    {
        AlarmLog::sync(['moldAlarm' => true, 'pipeBurst' => true]);
        AlarmLog::acknowledge(['moldAlarm', 'smokeAlarm']);

        $active = AlarmLog::read()['active'];
        $this->assertNotNull($active['moldAlarm']['acknowledgedAt']);
        $this->assertNull($active['pipeBurst']['acknowledgedAt']);
        $this->assertArrayNotHasKey('smokeAlarm', $active);

        AlarmLog::sync([]);
        AlarmLog::sync(['moldAlarm' => true]);
        $this->assertNull(AlarmLog::read()['active']['moldAlarm']['acknowledgedAt']);
    }
}
