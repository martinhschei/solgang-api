<?php

namespace App\Http\Controllers\Api;

use App\Forecaster;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ForecastController extends Controller
{
    public function show()
    {
        request()->validate([
            'lat' => 'required|string',
            'lon' => 'required|string',
        ]);

        $forecastClient = new Forecaster();
        return $forecastClient->getForecast(request('lat'), request('lon'));

        return response()->json($forecast);
    }
}
