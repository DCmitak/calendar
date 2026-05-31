async function fetchQuotes() {
    try {
        const response = await fetch('admin/quotes.json');
        if (!response.ok) {
            throw new Error(`Error fetching quotes: ${response.status} ${response.statusText}`);
        }
        const quotes = await response.json();
        return quotes;
    } catch (error) {
        console.error("Error fetching quotes:", error);
        return [];
    }
}

async function displayRandomQuote() {
    const quotes = await fetchQuotes();

    if (quotes.length === 0) {
        console.warn("No quotes available.");
        return;
    }

    const today = new Date().getDate(); // Get the current day of the month
    const quoteIndex = today % quotes.length; // Rotate quotes daily based on the day
    const quote = quotes[quoteIndex];

    document.getElementById('quote-text').innerText = `"${quote.text}"`;
    document.getElementById('quote-author').innerText = `- ${quote.author}`;
}

document.addEventListener('DOMContentLoaded', displayRandomQuote);
