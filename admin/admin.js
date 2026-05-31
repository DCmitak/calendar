const quotesApi = 'quotes-manager.php';
const backgroundsApi = 'background-manager.php';

// Fetch and display quotes
async function fetchQuotes() {
    const response = await fetch(quotesApi);
    const quotes = await response.json();
    const quotesTable = document.getElementById('quotesTable').querySelector('tbody');
    quotesTable.innerHTML = '';
    quotes.forEach((quote, index) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${quote.text}</td>
            <td>${quote.author}</td>
            <td>${quote.tag || ''}</td>
            <td>
                <button data-id="${index}" class="editQuote">Edit</button>
                <button data-id="${index}" class="deleteQuote">Delete</button>
            </td>`;
        quotesTable.appendChild(row);
    });
}

// Fetch and display backgrounds
async function fetchBackgrounds() {
    const response = await fetch(backgroundsApi);
    const backgrounds = await response.json();
    const backgroundList = document.getElementById('backgroundList');
    backgroundList.innerHTML = '';
    backgrounds.forEach((background) => {
        const item = document.createElement('li');
        item.innerHTML = `
            <img src="../${background}" alt="Background">
            <button data-path="${background}" class="deleteBackground">Delete</button>`;
        backgroundList.appendChild(item);
    });
}

// Handle quote form submission
document.getElementById('quoteForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const response = await fetch(quotesApi, {
        method: 'POST',
        body: formData,
    });
    const result = await response.json();
    alert(result.message);
    fetchQuotes();
});

// Handle background form submission
document.getElementById('backgroundForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const response = await fetch(backgroundsApi, {
        method: 'POST',
        body: formData,
    });
    const result = await response.json();
    alert(result.message);
    fetchBackgrounds();
});

// Delete quotes and backgrounds
document.body.addEventListener('click', async (e) => {
    if (e.target.classList.contains('deleteQuote')) {
        const id = e.target.dataset.id;
        const response = await fetch(quotesApi, {
            method: 'DELETE',
            body: JSON.stringify({ id }),
        });
        const result = await response.json();
        alert(result.message);
        fetchQuotes();
    } else if (e.target.classList.contains('deleteBackground')) {
        const path = e.target.dataset.path;
        const response = await fetch(backgroundsApi, {
            method: 'DELETE',
            body: JSON.stringify({ image: path }),
        });
        const result = await response.json();
        alert(result.message);
        fetchBackgrounds();
    }
});

// Initial fetch
fetchQuotes();
fetchBackgrounds();
