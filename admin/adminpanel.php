<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['logged_in'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link href="css/admin-styles.css" rel="stylesheet">
</head>
<body>
    <h1>Admin Panel</h1>
<a href="index.php?logout=true" style="float: right; margin-top: -50px;">Logout</a>

    <hr>

    <!-- Quotes Manager -->
    <section>
        <h2>Quotes Manager</h2>
        <form id="quoteForm">
            <label for="quoteText">Enter quote text:</label>
            <textarea id="quoteText" name="quoteText" rows="4" cols="50" required></textarea>

            <label for="quoteAuthor">Enter author name:</label>
            <input type="text" id="quoteAuthor" name="quoteAuthor" required>

            <button type="submit">Save Quote</button>
        </form>

        <div id="quoteMessage"></div>
        <h3>Current Quotes</h3>
        <ul id="quoteList"></ul>
    </section>

    <hr>

    <section>
    <h2>Snow</h2>
    <button id="toggleSnowBtn">Loading...</button>
    <p id="snowStatus" style="margin-top:10px;"></p>
    </section>

    <script>
    const snowApiUrl = './snow-manager.php';

    async function loadSnowSetting() {
        const res = await fetch(snowApiUrl);
        const data = await res.json();

        if (!data.success) {
        document.getElementById('snowStatus').textContent = 'Failed to load snow setting.';
        return;
        }

        window.__snowEnabled = data.enabled;
        document.getElementById('toggleSnowBtn').textContent = data.enabled ? 'Turn OFF Snow' : 'Turn ON Snow';
        document.getElementById('snowStatus').textContent = data.enabled ? 'Snow is ON ✅' : 'Snow is OFF ❌';
    }

    document.getElementById('toggleSnowBtn').addEventListener('click', async () => {
        const next = !window.__snowEnabled;

        const res = await fetch(snowApiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ enabled: next })
        });

        const data = await res.json();
        if (data.success) {
        window.__snowEnabled = data.enabled;
        await loadSnowSetting();
        } else {
        document.getElementById('snowStatus').textContent = 'Failed to update snow setting.';
        }
    });

    loadSnowSetting();
    </script>


    <hr>

    <!-- Background Manager -->
    <section>
        <h2>Background Manager</h2>
        <form id="uploadForm">
            <label for="mediaUpload">Upload Media (Image/Video):</label>
            <input type="file" id="mediaUpload" name="media" accept="image/*,video/*" required>
            <button type="submit">Upload</button>
        </form>

        <div id="backgroundMessage"></div>
        <h3>Current Background Media</h3>
        <ul id="imageList"></ul>
        <button id="saveChangesButton">Save Changes</button>
    </section>

    <script>
        const quotesApiUrl = './quotes-manager.php';
        const backgroundsApiUrl = './background-manager.php';

        // --------- Quotes Manager ---------
        async function fetchQuotes() {
            try {
                const response = await fetch(quotesApiUrl);
                const quotes = await response.json();

                const quoteList = document.getElementById('quoteList');
                quoteList.innerHTML = '';

                if (!quotes.length) {
                    quoteList.innerHTML = '<p>No quotes available. Add some!</p>';
                } else {
                    quotes.forEach((quote, index) => {
                        const li = document.createElement('li');
                        li.innerHTML = `
                            "${quote.text}" - ${quote.author}
                            <button data-index="${index}" class="deleteQuoteButton">Delete</button>
                        `;
                        quoteList.appendChild(li);
                    });
                }
            } catch (error) {
                console.error("Error fetching quotes:", error);
                document.getElementById('quoteMessage').innerHTML = `<p class="error">Failed to load quotes.</p>`;
            }
        }

        document.getElementById('quoteForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const quoteText = document.getElementById('quoteText').value;
            const quoteAuthor = document.getElementById('quoteAuthor').value;

            try {
                const response = await fetch(quotesApiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ text: quoteText, author: quoteAuthor })
                });

                const result = await response.json();
                if (result.success) {
                    document.getElementById('quoteMessage').innerHTML = `<p class="message">${result.message}</p>`;
                    fetchQuotes();
                } else {
                    document.getElementById('quoteMessage').innerHTML = `<p class="error">${result.message}</p>`;
                }
            } catch (error) {
                console.error("Error saving quote:", error);
                document.getElementById('quoteMessage').innerHTML = `<p class="error">Failed to save quote.</p>`;
            }
        });

        document.getElementById('quoteList').addEventListener('click', async (e) => {
            if (e.target.classList.contains('deleteQuoteButton')) {
                const index = e.target.getAttribute('data-index');
                try {
                    const response = await fetch(quotesApiUrl, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ index })
                    });

                    const result = await response.json();
                    if (result.success) {
                        document.getElementById('quoteMessage').innerHTML = `<p class="message">${result.message}</p>`;
                        fetchQuotes();
                    } else {
                        document.getElementById('quoteMessage').innerHTML = `<p class="error">${result.message}</p>`;
                    }
                } catch (error) {
                    console.error("Error deleting quote:", error);
                    document.getElementById('quoteMessage').innerHTML = `<p class="error">Failed to delete quote.</p>`;
                }
            }
        });

        fetchQuotes();

        // --------- Background Manager ---------
        async function fetchBackgroundMedia() {
            try {
                const response = await fetch(backgroundsApiUrl);
                const media = await response.json();
                return media;
            } catch (error) {
                console.error("Error fetching media:", error);
                document.getElementById('backgroundMessage').innerHTML = `<p class="error">Failed to load media.</p>`;
                return [];
            }
        }

        document.getElementById('uploadForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(e.target);
            try {
                const response = await fetch(backgroundsApiUrl, {
                    method: 'POST',
                    body: formData,
                });

                const result = await response.json();
                if (result.success) {
                    document.getElementById('backgroundMessage').innerHTML = `<p class="message">${result.message}</p>`;
                    loadBackgroundMedia();
                } else {
                    document.getElementById('backgroundMessage').innerHTML = `<p class="error">${result.message}</p>`;
                }
            } catch (error) {
                console.error("Error uploading media:", error);
                document.getElementById('backgroundMessage').innerHTML = `<p class="error">Failed to upload media.</p>`;
            }
        });

        document.getElementById('saveChangesButton').addEventListener('click', async () => {
            const statuses = {};
            const radios = document.querySelectorAll('#imageList input[type="radio"]:checked');

            radios.forEach((radio) => {
                const index = radio.name.match(/\d+/)[0];
                statuses[index] = radio.value;
            });

            try {
                const response = await fetch(backgroundsApiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ statuses }),
                });

                const result = await response.json();
                if (result.success) {
                    document.getElementById('backgroundMessage').innerHTML = `<p class="message">${result.message}</p>`;
                    loadBackgroundMedia();
                } else {
                    document.getElementById('backgroundMessage').innerHTML = `<p class="error">${result.message}</p>`;
                }
            } catch (error) {
                console.error("Error saving changes:", error);
                document.getElementById('backgroundMessage').innerHTML = `<p class="error">Failed to save changes.</p>`;
            }
        });

async function loadBackgroundMedia() {
    const media = await fetchBackgroundMedia();

    const imageList = document.getElementById('imageList');
    imageList.innerHTML = '';

    if (!media.length) {
        imageList.innerHTML = '<p>No media available. Please upload some!</p>';
        return;
    }

    media.forEach((item, index) => {
        const li = document.createElement('li');
        const isVideo = item.type === 'video';
        li.innerHTML = `
            ${
                isVideo
                     ? `<video width="100" height="auto" controls>
                      <source src="../${item.file}" type="video/mp4">
                      Your browser does not support the video tag.
                      </video>`
                    : `<img src="../${item.file}" alt="${item.name}">`
            }
            <div class="content">
                <div class="img-name"><strong>${item.name}</strong></div>
                <div class="labels">
                    <label>
                        <input type="radio" name="status[${index}]" value="1" ${item.active ? 'checked' : ''}>
                        Active
                    </label>
                    <label>
                        <input type="radio" name="status[${index}]" value="0" ${!item.active ? 'checked' : ''}>
                        Inactive
                    </label>
                </div>
                <button data-image="${item.file}" class="deleteButton">Delete</button>
            </div>
        `;
        imageList.appendChild(li);
    });
}


        document.getElementById('imageList').addEventListener('click', async (e) => {
            if (e.target.classList.contains('deleteButton')) {
                const image = e.target.getAttribute('data-image');

                try {
                    const response = await fetch(backgroundsApiUrl, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ image }),
                    });

                    const result = await response.json();
                    if (result.success) {
                        document.getElementById('backgroundMessage').innerHTML = `<p class="message">${result.message}</p>`;
                        loadBackgroundMedia();
                    } else {
                        document.getElementById('backgroundMessage').innerHTML = `<p class="error">${result.message}</p>`;
                    }
                } catch (error) {
                    console.error("Error deleting media:", error);
                    document.getElementById('backgroundMessage').innerHTML = `<p class="error">Failed to delete media.</p>`;
                }
            }
        });

        loadBackgroundMedia();
    </script>
</body>
</html>
