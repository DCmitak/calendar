async function fetchMoonPhaseData() {
    const apiUrl = "https://weather.visualcrossing.com/VisualCrossingWebServices/rest/services/timeline/bulgaria%20sofia?unitGroup=metric&key=V54XTDQJTXYHC2JLNE6LZDCCL&contentType=json";

    try {
        // Fetch data from the API
        const response = await fetch(apiUrl);
        if (!response.ok) throw new Error(`Error fetching data: ${response.status} ${response.statusText}`);
        const data = await response.json();

        // Map moon phase names to icons
        const moonPhaseImages = {
            "Новолуние": "img/moon-icons/new-moon.png",
            "Млад месец (растящ)": "img/moon-icons/waxing-crescent.png",
            "Първа четвърт": "img/moon-icons/first-quarter.png",
            "Растяща Луна": "img/moon-icons/waxing-gibbous.png",
            "Пълнолуние": "img/moon-icons/full-moon.png",
            "Намаляваща Луна": "img/moon-icons/waning-gibbous.png",
            "Последна четвърт": "img/moon-icons/last-quarter.png",
            "Стар месец (намаляващ)": "img/moon-icons/waning-crescent.png"
        };

        // Extract moon phases and map human-readable names
        const days = data.days;
        const getMoonPhaseName = (phase) => {
            if (phase === 0) return "Новолуние";
            if (phase > 0 && phase < 0.25) return "Млад месец (растящ)";
            if (phase === 0.25) return "Първа четвърт";
            if (phase > 0.25 && phase < 0.5) return "Растяща Луна";
            if (phase === 0.5) return "Пълнолуние";
            if (phase > 0.5 && phase < 0.75) return "Намаляваща Луна";
            if (phase === 0.75) return "Последна четвърт";
            if (phase > 0.75 && phase < 1) return "Стар месец (намаляващ)";
            return "Неизвестна фаза";
        };

        // Determine current date and phases
        const now = new Date();
        const currentDay = days.find(day => new Date(day.datetime).toDateString() === now.toDateString());
        const currentPhaseName = getMoonPhaseName(currentDay.moonphase);

        // Find the next major phase
        const majorPhases = days.filter(day => {
            const phase = day.moonphase;
            return phase === 0 || phase === 0.25 || phase === 0.5 || phase === 0.75;
        });

        const nextMajorPhase = majorPhases.find(day => new Date(day.datetime) > now);

        // Update HTML for current moon phase
        document.getElementById("current-moon-phase").textContent = `Лунна Фаза: ${currentPhaseName}`;
        document.getElementById("current-moon-phase-icon").innerHTML = `
            <img src="${moonPhaseImages[currentPhaseName] || 'img/moon-icons/default.jpg'}" alt="${currentPhaseName}" />
        `;

        // Update HTML for next phase
        document.getElementById("next-moon-phase").textContent = nextMajorPhase
            ? `Следваща фаза: ${getMoonPhaseName(nextMajorPhase.moonphase)} на ${new Date(nextMajorPhase.datetime).toLocaleDateString("bg-BG")}`
            : "Няма налични следващи фази.";
    } catch (error) {
        console.error("Error fetching moon phase data:", error);
    }
}

// Run the function when the DOM is loaded
document.addEventListener("DOMContentLoaded", fetchMoonPhaseData);
