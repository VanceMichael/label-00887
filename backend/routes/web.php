<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'IM Chat API',
        'version' => '1.0.0',
    ]);
});
