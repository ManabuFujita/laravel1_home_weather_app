<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SwitchBotApi
{
    private $api_key;
    private $secret;
    private $devices;

    public function __construct()
    {
        $this->api_key = config('const.swbt_token');
        $this->secret = config('const.swbt_secret');
        $this->devices = self::GetDevices();

        if (!isset($this->devices['body']['deviceList'])) {
            throw new \Exception("SwitchBot APIへの接続に失敗しました。APIトークンまたはシークレットが無効です。");
        }
    }


    public function ShowSwitchBotMeter()
    {
        $list = [];
        try {
            foreach (config('const.swbt_device_names') as $i => $deviceName)
            {
                $displayName = config('const.swbt_device_dispnames')[$i];   // 表示名を取得

                $deviceId = self::SearchDeviceIdByName($deviceName);
                $status = self::GetDeviceStatus($deviceId);

                if (!isset($status['body']['temperature']) || !isset($status['body']['humidity'])) {
                    throw new \Exception("SwitchBot APIの認証エラーまたはレスポンス形式が不正です。APIトークンを確認してください。");
                }

                $temperature = $status['body']['temperature'];
                $humidity = $status['body']['humidity'];

                $list[] = array('name' => $displayName, 
                                'id' => $deviceId, 
                                'temperature' => $temperature, 
                                'temperature_color' => Color::GetTemperatureColor($temperature),
                                'humidity' => $humidity, 
                                'humidity_color' => Color::GetHumidityColor($humidity));
            }
        } catch (\Exception $e) {
            \Log::error('SwitchBot API Error: ' . $e->getMessage());
            // エラー時は空配列を返すか、例外をスローして画面にエラーを表示
            throw new \Exception("SwitchBotからのデータ取得に失敗しました。APIトークンやシークレットが正しいか確認してください。（詳細: " . $e->getMessage() . ")");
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
        $data = json_decode($contents, true);

        if (!isset($data['statusCode']) || $data['statusCode'] !== 100) {
            $msg = $data['message'] ?? '不明なエラー';
            throw new \Exception("SwitchBotデバイスステータス取得エラー (コード: " . ($data['statusCode'] ?? 'なし') . "): " . $msg);
        }

        return $data;
    }
      
    private function SearchDeviceIdByName($name) 
    {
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
        
        $result = @file_get_contents($url, false, $context);
        
        if ($result === false) {
            $error = error_get_last();
            \Log::error('SwitchBot HTTP Error: ' . ($error['message'] ?? 'unknown'));
            throw new \Exception("SwitchBot APIサーバーへの接続に失敗しました（HTTPリクエストエラー）。詳細: " . ($error['message'] ?? ''));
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

        // 署名データの作成 (Token + t + nonce)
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

}