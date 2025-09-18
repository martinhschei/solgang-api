<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use App\Models\WeatherForecast;
use Illuminate\Support\Facades\Log;

class Forecaster
{
    public function __construct()
    {
        $this->siteName = env('SITE_NAME');
        $this->url = env('WEATHER_API_BASE_URL');
    }

    private function client($queryParameters, $lastModifiedAt)
    {
        if (empty($this->url)) {
            throw new \Exception("WEATHER_API_BASE_URL environment variable is not set.");
        }

        if (! str_starts_with($this->url, 'https://')) {
            throw new \Exception('WEATHER_API_BASE_URL must use HTTPS.');
        }

        $baseUri = $this->url;
        $baseUri .= '?' . http_build_query($queryParameters);

        $headers = ['User-Agent' => $this->siteName];
        if ($lastModifiedAt) {
            $headers['If-Modified-Since'] = $lastModifiedAt;
        }

        return new \GuzzleHttp\Client([
            'timeout'  => 10,
            'headers' => $headers,
            'http_errors' => false,
            'base_uri' => $baseUri,
        ]);
    }

    public function getForecast(string $lat, string $lon)
    {
        $forecast = WeatherForecast::forLatLon($lat, $lon)->first();

        Log::debug("Existing forecast: " . ($forecast ? 'found' : 'not found'));

        if (! is_null($forecast) && ! $forecast->hasExpired()) {
            Log::debug("Returning cached forecast.");
            return $forecast;
        }

        if (! is_null($forecast) && $forecast->hasExpired()) {
            Log::debug("Cached forecast has expired, fetching new data.");
        }

        $point = [
            'lat' => $lat,
            'lon' => $lon,
        ];

        $last_modified_at = is_null($forecast) ? null : $forecast->last_modified_at->toRfc7231String();

        $forecastResult = $this->client($point, $last_modified_at)->request('GET', '', []);

        if (in_array($forecastResult->getStatusCode(), [203, 304, 429])) {
            Log::debug("Forecast request returned status code: " . $forecastResult->getStatusCode());
            return $forecast ?? null;
        }

        if ($forecastResult->getStatusCode() !== 200) {
            Log::debug("Forecast request failed with status code: " . $forecastResult->getStatusCode());
            return null;
        }

        $expires_at = $forecastResult->getHeaderLine("Expires");
        $last_modified_at = $forecastResult->getHeaderLine("Last-Modified");

        $responseBody = json_decode($forecastResult->getBody()->getContents(), true);
        return $this->storeForecast($lat, $lon, $responseBody, $expires_at, $last_modified_at);
    }

    private function storeForecast($lat, $lon, $body, $expires_at, $last_modified_at)
    {
        $forecasted_at = Arr::get($body, 'properties.meta.updated_at');
        $timeseries = collect(Arr::get($body, 'properties.timeseries'))->map(function ($item) use ($forecasted_at){
            return [
                'time' => $item['time'],
                'data' => $item['data'],
                'time_caption' => Carbon::parse($item['time'])->setTimezone(config('app.timezone'))->locale('nb')->isoFormat('dddd Do MMMM, [kl.] HH:mm'),
                'forecasted_at_caption' => Carbon::parse($forecasted_at)->setTimezone(config('app.timezone'))->locale('nb')->isoFormat('dddd Do MMMM, [kl.] HH:mm'),
            ];
        })->toArray();

        return WeatherForecast::updateOrCreate(
            [
                'lat' => $lat,
                'lon' => $lon,
            ],
            [
                'properties' => $timeseries,
                'expires_at' => Carbon::parse($expires_at)->setTimezone(config('app.timezone')),
                'forecasted_at' => Carbon::parse($forecasted_at)->setTimezone(config('app.timezone')),
                'last_modified_at' => Carbon::parse($last_modified_at)->setTimezone(config('app.timezone')),
            ]
        );
    }
}
