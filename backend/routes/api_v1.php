<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::get('/up', function () {
    return response()->json(['api_status' => 'up'], 200);
});
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
