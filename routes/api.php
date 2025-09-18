<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ForecastController;

Route::post('/forecast', [ForecastController::class, 'show']);
