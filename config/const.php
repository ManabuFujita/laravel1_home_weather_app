<?php

return [

    'home_address' => env('HOME_ADDRESS', '東京都千代田区'),
    'yahoo_client_id' => env('YAHOO_CLIENT_ID', ''),
    'open_weather_key' => env('OPEN_WEATHER_KEY', ''),
    'swbt_token' => env('SWITCHBOT_TOKEN', ''),
    'swbt_secret' => env('SWITCHBOT_SECRET', ''),
    'swbt_device_names' => explode(',', env('SWITCHBOT_DEVICE_NAMES', '温湿度計')),
    'swbt_device_dispnames' => explode(',', env('SWITCHBOT_DEVICE_DISPNAMES', 'リビング')),
    'swbt_device_types' => explode(',', env('SWITCHBOT_DEVICE_TYPES', '0')),

];

