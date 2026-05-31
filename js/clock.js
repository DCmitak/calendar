function updateClock() {
    const now = new Date();
    const hours = now.getHours().toString().padStart(2, '0'); // Ensure 2 digits
    const minutes = now.getMinutes().toString().padStart(2, '0'); // Ensure 2 digits
    const timeString = `${hours}:${minutes}`; // Format time in HH:MM
    document.getElementById('digital-clock').textContent = timeString; // Update clock
}

// Initialize the clock and update it every second
updateClock();
setInterval(updateClock, 1000);