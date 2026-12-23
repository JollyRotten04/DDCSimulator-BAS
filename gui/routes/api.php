<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use App\Support\AlarmLog;

Route::post('/ahu/update', function (Request $request) {
    $stats = [
        'temp'                   => $request->input('temp', 0),
        'fanSpeed'               => $request->input('fanSpeed', 0),
        'fanRunning'             => $request->input('fanRunning', false),
        'humidifierOn'      => $request->input('humidifierOn', false),
        'dehumidificationMode'   => $request->input('dehumidificationMode', false),
        'outdoorTempF'           => $request->input('outdoorTempF', 0),
        'outdoorDampersPosition' => $request->input('outdoorDampersPosition', 0),
        'damperOn'               => $request->input('damperOn', false),
        'coolingValveOpen'       => $request->input('coolingValveOpen', false),
        'valvePosition'          => $request->input('valvePosition', 0),
        'relativeHumidity'       => $request->input('relativeHumidity', 0),
        'outdoorHumidity'        => $request->input('outdoorHumidity', 0),
        'indoorCO2Levels'        => $request->input('indoorCO2Levels', 0),
        'pipeBurst'        => $request->input('pipeBurst', false),
        'pipeFrozen'        => $request->input('pipeFrozen', false),
        'beltSnapped'        => $request->input('beltSnapped', false),
        'smokeAlarm'         => $request->input('smokeAlarm', false),
        'fanFailureAlarm'    => $request->input('fanFailureAlarm', false),
        'sensorFailureAlarm' => $request->input('sensorFailureAlarm', false),
        'moldAlarm'          => $request->input('moldAlarm', false),
    ];

    Cache::put('ahu_stats', $stats, 60);
    AlarmLog::sync($stats);

    Log::info('AHU Update Received', $stats);

    return response()->json(['status' => 'Data Received']);
});