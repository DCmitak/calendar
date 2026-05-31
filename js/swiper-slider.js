document.addEventListener('DOMContentLoaded', function () {
    const swiper = new Swiper('.weather-slider-container', {
        loop: true, // Enable looping
        autoplay: {
            delay: 20000, // 20 seconds per slide
            disableOnInteraction: false, // Keep autoplay after interaction
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        slidesPerView: 1, // Ensure only one slide is visible
        centeredSlides: true, // Center the active slide
        spaceBetween: 0, // Remove any space between slides
    });

    // Fetch weather data after initializing Swiper
    fetchWeatherData();
});