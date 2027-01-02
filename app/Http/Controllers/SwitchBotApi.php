<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class SwitchBotApi
{
    private $api_key;
    private $secret;
    private $devices;

    public function __construct()
    {
        $this->api_key = config('const.swbt_token');
        $this->secret = config('const.swbt_secret');
        
        // トークンやシークレットが未設定、またはAPI初期化で失敗した場合でも、キャッシュがあればそれを強制利用するかダミー生成する
        if (empty($this->api_key) || empty($this->secret)) {
            \Log::warning("SwitchBot API Token or Secret is not configured.");
            $this->devices = Cache::get('switchbot_devices', []);
            return;
        }

        try {
            $this->devices = self::GetDevices();
            if (!isset($this->devices['body']['deviceList'])) {
                $this->devices = Cache::get('switchbot_devices', []);
            } else {
                Cache::put('switchbot_devices', $this->devices, now()->addDay());
            }
        } catch (\Exception $e) {
            \Log::error("SwitchBot API Initialization Error: " . $e->getMessage());
            $this->devices = Cache::get('switchbot_devices', []);
        }
    }


    public function ShowSwitchBotMeter()
    {
        $list = [];
        $device_names = config('const.swbt_device_names');
        $device_dispnames = config('const.swbt_device_dispnames');
        $device_types = config('const.swbt_device_types');

        if (empty($device_names)) {
            return $list;
        }

        try {
            foreach ($device_names as $i => $deviceName)
            {
                $displayName = $device_dispnames[$i] ?? $deviceName;   // 表示名を取得
                $type = $device_types[$i] ?? 0;
                $cacheKey = 'switchbot_status_' . md5($deviceName);

                $deviceId = self::SearchDeviceIdByName($deviceName);
                if (!$deviceId) {
                    $cachedData = Cache::get($cacheKey);
                    if ($cachedData) {
                        $cachedData['name'] = $displayName;
                        $cachedData['type'] = $type;
                        $cachedData['has_error'] = true;
                        $list[] = $cachedData;
                    } else {
                        $list[] = [
                            'name' => $displayName,
                            'type' => $type,
                            'id' => 'unknown_' . $i,
                            'temperature' => 0,
                            'temperature_color' => 'cccccc',
                            'humidity' => 0,
                            'humidity_color' => 'cccccc',
                            'has_error' => true
                        ];
                    }
                    continue;
                }
                
                try {
                    $status = self::GetDeviceStatus($deviceId);
                    
                    // statusCodeが100以外または温度・湿度が取得できない場合は例外とする
                    if (!isset($status['statusCode']) || $status['statusCode'] !== 100 || !isset($status['body']['temperature']) || !isset($status['body']['humidity'])) {
                        throw new \Exception("Invalid status response or API error");
                    }

                    $temperature = $status['body']['temperature'];
                    $humidity = $status['body']['humidity'];

                    $item = array(
                        'name' => $displayName, 
                        'type' => $type,
                        'id' => $deviceId, 
                        'temperature' => $temperature, 
                        'temperature_color' => Color::GetTemperatureColor($temperature),
                        'humidity' => $humidity, 
                        'humidity_color' => Color::GetHumidityColor($humidity),
                        'feels_like' => self::CalculateFeelsLike($temperature, $humidity),
                        'has_error' => false
                    );

                    Cache::put($cacheKey, $item, now()->addDay());
                    $list[] = $item;

                } catch (\Exception $ex) {
                    \Log::error("SwitchBot GetDeviceStatus Error for {$deviceName}: " . $ex->getMessage());
                    
                    $cachedData = Cache::get($cacheKey);
                    if ($cachedData) {
                        $cachedData['name'] = $displayName;
                        $cachedData['type'] = $type;
                        $cachedData['has_error'] = true;
                        $list[] = $cachedData;
                    } else {
                        $list[] = [
                            'name' => $displayName,
                            'type' => $type,
                            'id' => $deviceId,
                            'temperature' => 0,
                            'temperature_color' => 'cccccc',
                            'humidity' => 0,
                            'humidity_color' => 'cccccc',
                            'feels_like' => 0,
                            'has_error' => true
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error("SwitchBot ShowSwitchBotMeter Error: " . $e->getMessage());
            
            // 全体的な例外発生時もデバイスごとのフォールバック/エラー表示を構築
            foreach ($device_names as $i => $deviceName) {
                $displayName = $device_dispnames[$i] ?? $deviceName;
                $cacheKey = 'switchbot_status_' . md5($deviceName);
                $cachedData = Cache::get($cacheKey);
                if ($cachedData) {
                    $cachedData['name'] = $displayName;
                    $cachedData['has_error'] = true;
                    $list[] = $cachedData;
                } else {
                    $list[] = [
                        'name' => $displayName,
                        'id' => 'error_' . $i,
                        'temperature' => 0,
                        'temperature_color' => 'cccccc',
                        'humidity' => 0,
                        'humidity_color' => 'cccccc',
                        'has_error' => true
                    ];
                }
            }
        }

        return $list;
    }

    private function GetDevices() 
    {     
        $url = 'https://api.switch-bot.com/v1.1/devices';
        $contents = self::GetContentsFrom($url);
        $data = json_decode($contents, true);

        if (!isset($data['statusCode']) || $data['statusCode'] !== 100) {
            $msg = $data['message'] ?? '不明なエラー';
            throw new \Exception("SwitchBot APIエラー (コード: " . ($data['statusCode'] ?? 'なし') . "): " . $msg);
        }

        return $data;
    }

    private function GetDeviceStatus($deviceId) 
    {
        $url = 'https://api.switch-bot.com/v1.1/devices/' . $deviceId . '/status';
        $contents = self::GetContentsFrom($url);

        return json_decode($contents, true);
    }
      
    private function SearchDeviceIdByName($name) 
    {
        if (empty($this->devices) || !isset($this->devices['body']['deviceList'])) {
            return null;
        }
        foreach($this->devices['body']['deviceList'] as $d) {
            if ($d['deviceName'] == $name) {
                return $d['deviceId'];
            }
        }
        return null;
    }

    private function GetContentsFrom($url)
    {
        $context = stream_context_create(self::GetOptions());
        
        $prev_use_errors = libxml_use_internal_errors(true);
        $result = @file_get_contents($url, false, $context);

        if ($result === false) {
            $error = error_get_last();
            $error_message = $error['message'] ?? 'unknown';
            
            $response_headers = $http_response_header ?? [];
            $status_line = $response_headers[0] ?? 'No HTTP Response';
            
            \Log::error('SwitchBot HTTP Error: ' . $error_message . ' | Status: ' . $status_line);
            throw new \Exception("SwitchBot APIへの接続に失敗しました。Status: " . $status_line . " / Error: " . $error_message);
        }

        return $result;
    }

    private function GetOptions()
    {
        $headers = self::GetHeaders();
        return array(
                'http' => array(
                            'method'=> 'GET',
                            'header'=> implode("\r\n", $headers),
                        )
                );
    }

    private function GetHeaders()
    {
        $token = $this->api_key;
        $secret = $this->secret;
        
        // タイムスタンプ（ミリ秒）
        $t = round(microtime(true) * 1000);
        // ランダムなNonce（UUID）
        $nonce = Str::uuid()->toString();

        // 署名データのToken + t + nonce
        $data = $token . $t . $nonce;
        
        // HMAC-SHA256署名を生成してBase64エンコード
        $sign = base64_encode(hash_hmac('sha256', $data, $secret, true));

        return [
            'Content-Type: application/json; charset=utf-8',
            'Authorization: ' . $token,
            'sign: ' . $sign,
            't: ' . $t,
            'nonce: ' . $nonce,
        ];
    }
    private function CalculateFeelsLike($temp, $humidity)
    {
        // ミスナールの式: 体感温度 = T - 0.55 * (1 - 0.01 * H) * (T - 14.5)
        return round($temp - 0.55 * (1 - 0.01 * $humidity) * ($temp - 14.5), 1);
    }


}
