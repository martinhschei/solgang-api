<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeatherForecast extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'properties' => 'array',
        'updated_at' => 'datetime:Y-m-d H:i:s',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'expires_at' => 'datetime:Y-m-d H:i:s',
        'forecasted_at' => 'datetime:Y-m-d H:i:s',
        'last_modified_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function scopeforLatLon($query, $lat, $lon)
    {
        return $query->where('lat', $lat)->where('lon', $lon);
    }

    public function hasExpired()
    {
        return $this->expires_at < now();
    }
}
