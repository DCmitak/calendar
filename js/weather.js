const API_KEY = '84ade2ec6be7fe0cd543b4ce3acd7321';
const CURRENT_WEATHER_URL = `https://api.openweathermap.org/data/2.5/weather?q=Sofia&units=metric&lang=bg&appid=${API_KEY}`;
const FORECAST_URL = `https://api.openweathermap.org/data/2.5/forecast?q=Sofia&units=metric&lang=bg&appid=${API_KEY}`;
const AIR_POLLUTION_URL = `https://api.openweathermap.org/data/2.5/air_pollution?lat=42.6977&lon=23.3219&appid=${API_KEY}`; // Sofia coordinates

function getWeatherIcon(weatherCode) {
    const iconMapping = {
        "01d": "day.svg",
        "01n": "night.svg",
        "02d": "cloudy-day-1.svg",
        "02n": "cloudy-night-1.svg",
        "03d": "cloudy.svg",
        "03n": "cloudy.svg",
        "04d": "cloudy.svg",
        "04n": "cloudy.svg",
        "09d": "rainy-5.svg",
        "09n": "rainy-5.svg",
        "10d": "rainy-7.svg",
        "10n": "rainy-7.svg",
        "11d": "thunder.svg",
        "11n": "thunder.svg",
        "13d": "snowy-6.svg",
        "13n": "snowy-6.svg",
        "50d": "cloudy.svg", // Placeholder for daytime mist/fog
        "50n": "cloudy-night-1.svg" // Placeholder for nighttime mist/fog
    };
    return `img/icons/${iconMapping[weatherCode] || "weather.svg"}`;
}


function fetchCurrentWeather() {
    fetch(CURRENT_WEATHER_URL)
        .then(response => response.json())
        .then(data => {
            const date = new Date().toLocaleDateString('bg-BG', { weekday: 'long', day: 'numeric', month: 'short' });
            document.getElementById('weather-location').innerText = `${data.name}, България`;
            document.getElementById('weather-date').innerText = date;
            document.getElementById('current-temp').innerText = `${Math.round(data.main.temp)}°C`;
            document.getElementById('current-desc').innerText = data.weather[0].description;
            document.getElementById('current-icon').innerHTML = `<img src="${getWeatherIcon(data.weather[0].icon)}" alt="Weather Icon">`;
            document.getElementById('feels-like').innerText = `Усеща се като: ${Math.round(data.main.feels_like)}°C`;
            document.getElementById('wind').innerText = `Вятър: ${data.wind.speed} м/с`;
            document.getElementById('humidity').innerText = `Влажност: ${data.main.humidity}%`;

            // Add sunrise and sunset times
            // Combine sunrise and sunset times
            const sunrise = new Date(data.sys.sunrise * 1000).toLocaleTimeString('bg-BG', { hour: '2-digit', minute: '2-digit' });
            const sunset = new Date(data.sys.sunset * 1000).toLocaleTimeString('bg-BG', { hour: '2-digit', minute: '2-digit' });
            document.getElementById('sunrise-sunset').innerText = `Изгрев: ${sunrise} | Залез: ${sunset}`;
        })
        .catch(error => console.error('Грешка при зареждане на данни за времето:', error));
}

function fetchWeatherForecast() {
    fetch(FORECAST_URL)
        .then(response => response.json())
        .then(data => {
            const forecastList = document.getElementById('forecast-list');
            const dailyData = {};

            data.list.forEach(item => {
                const date = new Date(item.dt * 1000).toLocaleDateString('bg-BG', { weekday: 'short', day: 'numeric', month: 'short' });
                if (!dailyData[date]) {
                    dailyData[date] = {
                        temp_max: item.main.temp_max,
                        temp_min: item.main.temp_min,
                        icon: item.weather[0].icon,
                    };
                } else {
                    dailyData[date].temp_max = Math.max(dailyData[date].temp_max, item.main.temp_max);
                    dailyData[date].temp_min = Math.min(dailyData[date].temp_min, item.main.temp_min);
                }
            });

            forecastList.innerHTML = '';
            Object.keys(dailyData).slice(0, 5).forEach(date => {
                const day = dailyData[date];
                const li = document.createElement('li');
                li.className = 'forecast-item';
                li.innerHTML = `
                    <span>${date}</span>
                    <img src="https://openweathermap.org/img/wn/${day.icon}.png" alt="Weather Icon">
                    <span>${Math.round(day.temp_max)}°C / ${Math.round(day.temp_min)}°C</span>
                `;
                forecastList.appendChild(li);
            });
        })
        .catch(error => console.error('Грешка при зареждане на данни за прогнозата:', error));
}

function fetchAirQualityIndex() {
    fetch(AIR_POLLUTION_URL)
        .then(response => response.json())
        .then(data => {
            const aqi = data.list[0].main.aqi;
            let aqiText = '';

            switch (aqi) {
                case 1:
                    aqiText = 'Качество на въздуха: Добро';
                    break;
                case 2:
                    aqiText = 'Качество на въздуха: Нормално';
                    break;
                case 3:
                    aqiText = 'Качество на въздуха: Средно';
                    break;
                case 4:
                    aqiText = 'Качество на въздуха: Лошо';
                    break;
                case 5:
                    aqiText = 'Качество на въздуха: Много лошо';
                    break;
                default:
                    aqiText = 'Качество на въздуха: Няма данни';
            }

            document.getElementById('air-quality').innerText = aqiText;
        })
        .catch(error => console.error('Грешка при зареждане на данни за качеството на въздуха:', error));
}

function fetchWeatherData() {
    fetchCurrentWeather();
    fetchWeatherForecast();
    fetchAirQualityIndex();
}

document.addEventListener('DOMContentLoaded', function () {
    fetchWeatherData();
    setInterval(fetchWeatherData, 600000); // Refresh every 10 minutes
});
