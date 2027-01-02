var chartVal = []; // グラフデータ（描画するデータ）

var date = [];
var temperature_for = [];
var temperature_cur = [];
var feels_like_for = []; // 追加
var feels_like_cur = []; // 追加

var rain_for = [];
var rain_cur = [];

var pressure_for = [];
var pressure_cur = [];

var pressure_for_diff_small = [];
var pressure_for_diff_large = [];
var pressure_cur_diff_small = [];
var pressure_cur_diff_large = [];

var cloud_for = [];
var sun_for = [];

var gridline_color = [];
var gridline_width = [];

// ページ読み込み時にグラフを描画
setData();
drawChart1(); // グラフ描画処理を呼び出す
drawChart2(); // グラフ描画処理を呼び出す

// 追加：X軸の定義を共通化するために xAxes をここで計算・定義する
function getXAxes() {
    var minDate = new Date();
    minDate.setDate(minDate.getDate() - 1);
    minDate.setHours(0, 0, 0, 0);

    var maxDate = new Date();
    maxDate.setDate(maxDate.getDate() + 5); 
    maxDate.setHours(0, 0, 0, 0);

    return [{
        type: 'time',
        time: {
            min: minDate,
            max: maxDate,
            unit: 'day',
            displayFormats: {
                day: 'M/D'
            }
        },
        ticks: {
            padding: 3,
            maxRotation: 0,
            autoSkip: true
        },
        gridLines: {
            color: 'lightgray',
            lineWidth: 1
        }
    }];
}

var xAxes = getXAxes();


// functions ------------------------------------------------------------

function drawChart1() {
    var ctx = document.getElementById("chart1");
    window.myChart1 = new Chart(ctx, {
        // グラフの種類：折れ線グラフを指定
        type: 'line',
        data: {
            // x軸の各メモリ
            labels: date,
            datasets: [
                {
                    label: '実際の気温',
                    data: temperature_cur,
                    borderColor: "#FF3366",
                    fill: false,
                    backgroundColor: "#FF3366",
                    yAxisID: "temp"
                },
                {
                    label: '実際の体感温度',
                    data: feels_like_cur,
                    borderColor: "#FF99AA",
                    borderDash: [5, 5],
                    fill: false,
                    backgroundColor: "#FF99AA",
                    yAxisID: "temp"
                },
                {
                    label: '予想気温',
                    data: temperature_for,
                    borderColor: "#FFBBBB",
                    backgroundColor: "#00000000",
                    pointRadius: 0,
                    yAxisID: "temp"
                },
                {
                    label: '予想体感温度',
                    data: feels_like_for,
                    borderColor: "#FFDDDD",
                    borderDash: [5, 5],
                    backgroundColor: "#00000000",
                    pointRadius: 0,
                    yAxisID: "temp"
                },
                {
                    label: '実際の降水量',
                    data: rain_cur,
                    borderColor: "#0099FF",
                    backgroundColor: "#0099FF",
                    // fill: true,
                    pointRadius: 0,
                    yAxisID: "rain",
                    borderWidth: 1,
                    // showLine: false
                },
                {
                    label: '予想降水量',
                    data: rain_for,
                    borderColor: "#99FFFF",
                    backgroundColor: "#99FFFF",
                    // fill: true,
                    pointRadius: 0,
                    yAxisID: "rain",
                    borderWidth: 1,
                    // showLine: false
                },
                {
                    label: '快晴%',
                    data: sun_for,
                    borderColor: 'rgba(255, 204, 153, 0.2)',
                    backgroundColor: 'rgba(255, 204, 153, 0.2)',
                    // fill: true,
                    pointRadius: 0,
                    yAxisID: "cloud",
                    borderWidth: 1,
                    // showLine: false
                },
                {
                    label: '雲%',
                    data: cloud_for,
                    borderColor: 'rgba(225, 225, 225, 0.2)',
                    backgroundColor: 'rgba(225, 225, 225, 0.2)',
                    // fill: true,
                    pointRadius: 0,
                    yAxisID: "cloud",
                    borderWidth: 1,
                    // showLine: false
                },
            ],
        },
        options: {
            title: {
                display: false,
                text: '気温'
            },
            legend: {
                display: false
            },
            scales: {
                xAxes: xAxes,
                yAxes: [
                    {
                        id: 'temp',
                        position: 'left',
                        ticks: {
                    suggestedMax: getMax(temperature_for),
                    suggestedMin: getMin(temperature_for),
                            stepSize: 10,  // 縦メモリのステップ数
                            callback: function(value, index, values){
                                return  '     ' + value + '\u{00B0}C'  // 各メモリのステップごとの表記（valueは各ステップの値）
                            }
                        },
                        // grace: '10%'
                    },
                    {
                        id: 'rain',
                        position: 'right',
                        ticks: {
                            Max: 0,
                            suggestedMin: -20,
                            stepSize: 10,  // 縦メモリのステップ数
                            callback: function(value, index, values){
                                return  '     ' + -1 * value + 'mm'  // 各メモリのステップごとの表記（valueは各ステップの値）
                            }
                        },
                        // grace: '10%'
                    },
                    {
                        id: 'cloud',
                        position: 'right',
                        display: false,
                        ticks: {
                            suggestedMax: 100,
                            suggestedMin: 0,
                            stepSize: 10,  // 縦メモリのステップ数
                            callback: function(value, index, values){
                                return  '     ' + value + '%'  // 各メモリのステップごとの表記（valueは各ステップの値）
                            }
                        },
                        // grace: '10%'
                    },
                ]
            },
            responsive: true,
            maintainAspectRatio: false,
        }
    });
}

function drawChart2() {
    var ctx = document.getElementById("chart2");
    window.myChart2 = new Chart(ctx, {
        // グラフの種類：折れ線グラフを指定
        type: 'line',
        data: {
            // x軸の各メモリ
            labels: date,
            datasets: [
                {
                    label: '実際の気圧',
                    data: pressure_cur,
                    borderColor: "dimgray",
                    fill: false,
                    backgroundColor: "dimgray",
                },
                {
                    label: '気圧差大（予想）',
                    data: pressure_for_diff_large,
                    borderColor: "lightgray",
                    backgroundColor: "#FFCC66",
                    pointRadius: 0,
                    spanGaps: false // データがない点は途切れる
                },
                {
                    label: '気圧差中（予想）',
                    data: pressure_for_diff_small,
                    borderColor: "lightgray",
                    backgroundColor: "#FFFFCC",
                    pointRadius: 0,
                    spanGaps: false // データがない点は途切れる
                },
                {
                    label: '気圧差大（実際）',
                    data: pressure_cur_diff_large,
                    borderColor: "lightgray",
                    backgroundColor: "#FFCC66",
                    fill: true,
                    pointRadius: 0,
                    spanGaps: false // データがない点は途切れる
                },
                {
                    label: '気圧差中（実際）',
                    data: pressure_cur_diff_small,
                    borderColor: "lightgray",
                    backgroundColor: "#FFFFCC",
                    pointRadius: 0,
                    spanGaps: false // データがない点は途切れる
                },
                {
                    label: '予想気圧',
                    data: pressure_for,
                    borderColor: "lightgray",
                    backgroundColor: "#00000000",
                    pointRadius: 0
                },
            ],
        },
        options: {
            title: {
                display: false,
                text: '気圧'
            },
            legend: {
                display: false
            },
            scales: {
                xAxes: xAxes,
                yAxes: [
                    {
                        id: 'pressure',
                        position: 'left',
                        ticks: {
                            suggestedMax: getMax(pressure_for),
                            suggestedMin: getMin(pressure_for),
                            stepSize: 10,  // 縦メモリのステップ数
                            callback: function(value, index, values){
                                return  value +  'hPa'  // 各メモリのステップごとの表記（valueは各ステップの値）
                            }
                        }
                    },
                    {
                        id: 'none',
                        position: 'right',
                        ticks: {
                            suggestedMax: getMax(pressure_for),
                            suggestedMin: getMin(pressure_for),
                            stepSize: 10,
                            callback: function(value, index, values){
                                return  value +  'hPa'
                            }
                        }
                    },
                ]
            },
            responsive: true,
            maintainAspectRatio: false,
        }
    });
}





function setData() {
    const weather = Laravel.weather;
    // console.log(weather);

    now = new Date();

    date_prev = '';
    var pressure_prev = 0;
    weather.forEach(function(element) {

        // 軸や色の設定
        // forecast と currentで同時刻でデータが重複するため、forecastで処理する
        if (element['mode'] == 'forecast') {
            from = new Date(element['datetime']['date']);
            to = new Date(element['datetime']['date']);
            to.setHours(to.getHours() + 3);

            // 日時の相対比較 (日付文字列から日付オブジェクトを生成)
            var targetDate = new Date(element['datetime']['date']);
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            
            var diffDays = Math.round((targetDate - today) / (1000 * 60 * 60 * 24));
            
            var label = element['date_j'] + '日';
            if (diffDays === -1) {
                label = '昨日';
            } else if (diffDays === 0) {
                label = '今日';
            } else if (diffDays === 1) {
                label = '明日';
            } else if (diffDays > 1) {
                label = diffDays + '日後';
            }
    
            if (date_prev != element['date_j']) {
                date.push(label);
                gridline_color.push('#222222');
                gridline_width.push(1);
            } else {
                date.push('');
                if (from <= now && now < to) {
                    gridline_color.push('teal');
                    gridline_width.push(3);
                } else {
                    if (element['hour']%6 == 0) {
                        gridline_color.push('lightgray');
                        gridline_width.push(1);
                    } else {
                        gridline_color.push('#ffffff');
                        gridline_width.push(1);
                    }
                }
            }
            
            date_prev = element['date_j'];                  
        }

        // 気圧差初期化
        if (pressure_prev == 0) {
            pressure_prev = element['pressure'];
        }


        // グラフ値の設定
        var time = element['datetime']['date']; 
        if (element['mode'] == 'forecast') {
            temperature_for.push({x: time, y: element['temp']});
            feels_like_for.push({x: time, y: element['feels_like']});
            rain_for.push({x: time, y: - element['rain']});
            pressure_for.push({x: time, y: element['pressure']});

            cloud_for.push({x: time, y: 100});
            sun_for.push({x: time, y: 100-element['cloud']});

            // 気圧差
            if (Math.abs(pressure_prev - element['pressure']) > 1) {
                pressure_for_diff_large.push({x: time, y: element['pressure']});
            } else {
                pressure_for_diff_large.push({x: time, y: null});
            }

            if (Math.abs(pressure_prev - element['pressure']) >= 1) {
                pressure_for_diff_small.push({x: time, y: element['pressure']});
            } else {
                pressure_for_diff_small.push({x: time, y: null});
            }

        }
        if (element['mode'] == 'current') {
            temperature_cur.push({x: time, y: element['temp']});
            feels_like_cur.push({x: time, y: element['feels_like']});
            rain_cur.push({x: time, y: - element['rain'] * 3});
            pressure_cur.push({x: time, y: element['pressure']});  

            // 気圧差
            if (Math.abs(pressure_prev - element['pressure']) > 1) {
                pressure_cur_diff_large.push({x: time, y: element['pressure']});
            } else {
                pressure_cur_diff_large.push({x: time, y: null});
            }

            if (Math.abs(pressure_prev - element['pressure']) >= 1) {
                pressure_cur_diff_small.push({x: time, y: element['pressure']});
            } else {
                pressure_cur_diff_small.push({x: time, y: null});
            }

        }
        pressure_prev = element['pressure'];

    });

    setAxes();
}
// 追加: グラフのX軸にtimeスケールを適用するためのヘルパー（Chart.js 2.x用）
// 本来であればCDN等でmoment.jsを読み込む必要がありますが、ここでは最低限の修正を試みます。


function setAxes() {
    xAxes = getXAxes();
}

function getMax(array) {
    var values = array.map(p => p.y).filter(y => y !== null);
    return values.length > 0 ? Math.max(...values) : 0;
}

function getMin(array) {
    var values = array.map(p => p.y).filter(y => y !== null);
    return values.length > 0 ? Math.min(...values) : 0;
}


