async function fetchBackgroundMedia() {
    try {
        const response = await fetch('./admin/backgrounds.json');

        if (!response.ok) {
            throw new Error(`Error fetching media: ${response.status} ${response.statusText}`);
        }

        const data = await response.json();
        console.log("Fetched response:", data);

        if (!Array.isArray(data)) {
            throw new Error("Invalid JSON format: Expected an array.");
        }

        const activeMedia = data.filter(item => item.active && item.file);
        console.log("Active media:", activeMedia);

        return activeMedia;
    } catch (error) {
        console.error("Error fetching media:", error);
        return [];
    }
}

document.addEventListener('DOMContentLoaded', async function () {
    let media = await fetchBackgroundMedia();

    if (!media.length) {
        console.warn("No media found. Please upload some through the admin dashboard.");
        document.body.style.backgroundColor = "#000"; // Prevent white background
        return;
    }

    let currentIndex = parseInt(localStorage.getItem('backgroundIndex')) || 0;
    if (currentIndex >= media.length) {
        currentIndex = 0;
    }

    function clearMedia() {
        document.body.style.backgroundImage = '';
        const existingVideo = document.getElementById('background-video');
        if (existingVideo) {
            existingVideo.remove();
        }
    }

    function updateBackground() {
        if (!media.length) return;

        clearMedia();
        const currentMedia = media[currentIndex];
        localStorage.setItem('backgroundIndex', currentIndex);

        if (currentMedia.file.endsWith('.mp4')) {
            const videoElement = document.createElement('video');
            videoElement.id = 'background-video';
            videoElement.src = currentMedia.file;
            videoElement.autoplay = true;
            videoElement.loop = false;
            videoElement.muted = true;
            videoElement.style.position = 'fixed';
            videoElement.style.top = '0';
            videoElement.style.left = '0';
            videoElement.style.width = '100%';
            videoElement.style.height = '100%';
            videoElement.style.objectFit = 'cover';
            videoElement.style.zIndex = '-1';

            videoElement.addEventListener('error', () => {
                console.error("Failed to load video:", currentMedia.file);
            });

            videoElement.addEventListener('ended', () => {
                currentIndex = (currentIndex + 1) % media.length;
                localStorage.setItem('backgroundIndex', currentIndex);
                updateBackground();
            });

            document.body.appendChild(videoElement);
        } else {
            const img = new Image();
            img.src = currentMedia.file;
            img.onload = function () {
                document.body.style.backgroundImage = `url('${currentMedia.file}')`;
                document.body.style.backgroundSize = 'cover';
                document.body.style.backgroundPosition = 'center';
            };
            img.onerror = function () {
                console.error("Failed to load image:", currentMedia.file);
            };

            setTimeout(() => {
                currentIndex = (currentIndex + 1) % media.length;
                localStorage.setItem('backgroundIndex', currentIndex);
                updateBackground();
            }, 1500000); // Change after 25 minutes
        }
    }

    updateBackground();

    setInterval(async () => {
        console.log("Refreshing media list...");
        const newMedia = await fetchBackgroundMedia();
        if (JSON.stringify(newMedia) !== JSON.stringify(media)) {
            console.log("Detected media changes, reloading...");
            media = newMedia;
            currentIndex = 0;
            updateBackground();
        }
    }, 1800000); // 30 minutes
});
