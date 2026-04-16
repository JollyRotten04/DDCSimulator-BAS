<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Routing\Route;

Route::post('/ahu/update', function (Request $request) {
    // Collect the data from the Java POST request
    $data = [
        'temp' => $request->input('temp', 72.0),
        'fanSpeed' => $request->input('fanSpeed', 0.0),
    ];

    // Store in Cache for 10 seconds (long enough for the next poll to find it)
    Cache::put('ahu_stats', $data, 10);

    return response()->json(['message' => 'Data cached']);
});