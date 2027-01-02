<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;

use App\Models\Location;//追記
use App\Models\Coordinate;//追記
use App\Models\Weather;
use App\Models\Rain;


use DateTime;
use DateTimeZone;
use DateInterval;
 
class Test1Controller extends Controller
{
    private $location;

    private $weather_rain;
    private $swbt_lists;
    private $weather_forecast;
    private $weather_from_today;

    // public function index(Request $request)
    // {
    //     $lists = Test1::all();

    //     return view('test1.index')->with('lists', $lists);
    // }


    public function index2(Request $request)
    {
        self::getAllData();

        $swbt_lists = $this->swbt_lists;
        $weather_rain = $this->weather_rain;
        $weather_forecast = $this->weather_forecast;
        $weather_from_today = $this->weather_from_today;

        return view('test1.index', compact('swbt_lists', 'weather_rain', 'weather_forecast', 'weather_from_today'));
    }

    public function getTemp(Request $request) 
    {
        self::getSwitchbotData();

        return json_encode($this->swbt_lists);
    }

    private function getAllData() 
    {
        // 位置情報 -----------------------------------------------------------
        self::getLocationData();

        // yahoo 雨雲-------------------------------------------------------------
        self::getRainData();

        // switch bot --------------------------------------------------------
        self::getSwitchbotData();

        // openWeather ------------------------------------------------------
        self::getWeatherData();
    }

    private function getLocationData() 
    {
        $lc = new LocationController;
        $this->location = $lc->GetLocation();
        // $lat = $lc->GetLat();
        // $lon = $lc->GetLon();        
    }

    private function getRainData() 
    {
        $yahoo_weather = new YahooWeatherApi;

        // 実測値および降水量を取得
        $all_rain = $yahoo_weather->GetRainNowAndForecast();

        $list = [];
        foreach ($all_rain as $i => $w)
        {
            $list[] = array('datetime' => $w['date'], 'rainfall' => $w['rainfall'], 'type' => $w['type']);
        }

        // DB登録 (SetDataを修正する必要がある場合もありますが、まずはこのまま進めます)
        $db_rain = new Rain($this->location);
        $db_rain->SetData($list);

        // 表示用データ作成
        $now = new DateTime();

        $this->weather_rain = [];
        
        // 実測値("observation")と予報("forecast")を含めて作成
        foreach ($all_rain as $r)
        {
            $db_datetime = DateTime::createFromFormat('YmdHi', $r['date']); // 形式を確認して修正
            
            $time_label = ($r['type'] == 'observation') ? '現在' : $now->diff($db_datetime, true)->format('%i 分後');

            $this->weather_rain[] = array(
                'time_mm' => $time_label, 
                'rainfall' => $r['rainfall'],
                'rainfall_color' => Color::GetRainfallColor($r['rainfall'])
            );
        }
    }

    private function getSwitchbotData() 
    {
        try {
            $swbt = new SwitchBotApi;
            $this->swbt_lists = $swbt->ShowSwitchBotMeter();
            
            // 天気に基づく補正体感温度を取得して追加
            $wc = new WeatherController;
            $weatherInfo = $wc->GetCurrentWeatherForFeelsLike();
            
            if ($weatherInfo) {
                $correctionSign = $weatherInfo['correction'] >= 0 ? '+' : '';
                $correctionStr = $correctionSign . number_format($weatherInfo['correction'], 1);
                
                $feelsLikeExt = $weatherInfo['feels_like'];
                $dataStr = sprintf("気温: %d℃, 風速: %dm/s, 雲量: %d%%", 
                    $weatherInfo['data']['temp'], $weatherInfo['data']['wind'], $weatherInfo['data']['cloud']);

                foreach ($this->swbt_lists as &$item) {
                    $item['feels_like_ext'] = $feelsLikeExt;
                    $item['correction_str'] = $correctionStr;
                    $item['weather_data_str'] = $dataStr;
                }
            }

        } catch (\Exception $e) {
            \Log::error("Test1Controller getSwitchbotData Error: " . $e->getMessage());
            $this->swbt_lists = [];
        }
    }

    private function getWeatherData() 
    {
        $wc = new WeatherController;

        // 3時間天気予報用
        $this->weather_forecast = $wc->Get3hForecastData();

        // グラフ用
        // $weather_from_today = $wc->Get3hForecastDataFromToday();
        $this->weather_from_today = $wc->Get3hForecastDataFrom('-1 days');
    }


}

