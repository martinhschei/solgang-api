<?php

class ForecastClient
{
    public function __construct()
    {
        $this->siteName = env('SITE_NAME');
    }

    public function getForecast(float $lat, float $lon): array
    {
        $url = env('WEATHER_API_BASE_URL') . "lat={$lat}&lon={$lon}";

        $client = new \GuzzleHttp\Client();
        $response = $client->request('GET', $url, [
            'headers' => [
                'User-Agent' => $this->siteName,
            ],
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \Exception("Failed to fetch weather data");
        }

        $data = json_decode($response->getBody()->getContents(), true);

        return $data;
    }
}
