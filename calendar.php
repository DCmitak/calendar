<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Calendar and Weather</title>
    <!-- FullCalendar CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.15/index.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="css/style.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Fugaz+One&family=Mulish:wght@400;700&family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
    <!-- FullCalendar JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.15/index.global.min.js"></script>
    <!-- Swiper.js CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" />
    <!-- Swiper.js JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
    <link rel="icon" type="image/x-icon" href="img/calendar.png">
</head>

<body>
    <!-- Quote Section -->
    <div id="daily-quote" class="quote-container">
        <p id="quote-text"></p>
        <p id="quote-author"></p>
    </div>

    <!-- Clock Section -->
    <div id="digital-clock"></div>

    <!-- Weather Section -->
    <div class="weather-slider-container swiper">
        <div class="swiper-wrapper">
            <!-- Slide 1: Left Column -->
            <div class="swiper-slide">
                <div class="weather-left">
                    <h2 id="weather-location">Sofia, BG</h2>
                    <p id="weather-date">Tue, Dec 24</p>
                    <div class="current-weather">
                        <div id="current-icon" class="weather-icon"></div>
                        <h1 id="current-temp">5°C</h1>
                    </div>
                    <p id="current-desc">Light snow</p>
                    <div class="weather-details">
                        <span id="feels-like">Feels like: -1°C</span>
                        <span id="wind">Wind: 5 m/s</span>
                        <span id="humidity">Humidity: 11%</span>
                    </div>
                    <div id="air-quality"></div> <!-- AQI Section -->
                    <p id="sunrise-sunset"></p>
                </div>
            </div>
            <!-- Slide 2: Right Column -->
            <div class="swiper-slide">
                <div class="weather-right">
                    <h2>5-дневна прогноза</h2>
                    <ul id="forecast-list"></ul>
                </div>
            </div>
            <!-- Slide 3: Moon Phase -->
            <div class="swiper-slide">
                
                <div class="moon-phase">
                    <h2 id="current-moon-phase"></h2>
                    <div id="current-moon-phase-icon"></div>
                    <p id="next-moon-phase"></p>
                </div>
            </div>
        </div>
        <!-- Pagination Dots -->
        <div class="swiper-pagination"></div>
    </div>

    <!-- Calendar Section -->
    <div id="calendar"></div>
    
    <?php
    $snowFile = __DIR__ . "/admin/snow-settings.json";
    $snowEnabled = true;
    
    if (file_exists($snowFile)) {
        $cfg = json_decode(file_get_contents($snowFile), true);
        $snowEnabled = (bool)($cfg["enabled"] ?? true);
    }
    ?>
    
    <canvas id="snow-canvas" aria-hidden="true"></canvas>
    
    <?php if ($snowEnabled): ?>
        <script src="js/snow.js?v=40001"></script>
    <?php endif; ?>



    <script src="js/weather.js"></script>
    <script src="js/calendar-settings.js"></script>
    <script type="module" src="js/quotes-script.js"></script>
    <script src="js/swiper-slider.js"></script>
    <script src="js/clock.js"></script>
    <script src="js/background-rotator.js"></script>
    <script src="js/moon-phases.js"></script>
    
</body>
</html>
