<?php
header("Content-Type: application/json");

$mediaDir = __DIR__ . '/img/backgrounds/';
$dataFile = __DIR__ . '/backgrounds.json';

function jsonResponse(array $payload): void
{
    echo json_encode($payload);
    exit;
}

function writeMediaJson(string $dataFile, array $media): bool
{
    return file_put_contents(
        $dataFile,
        json_encode($media, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    ) !== false;
}

// Ensure directories and files exist
if (!is_dir($mediaDir) && !mkdir($mediaDir, 0755, true)) {
    jsonResponse(['success' => false, 'message' => 'Could not create media directory.']);
}

if (!file_exists($dataFile)) {
    if (file_put_contents($dataFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
        jsonResponse(['success' => false, 'message' => 'Could not initialize backgrounds JSON file.']);
    }
}

if (!is_writable($mediaDir)) {
    jsonResponse(['success' => false, 'message' => 'Media directory is not writable.']);
}

if (!is_writable($dataFile)) {
    jsonResponse(['success' => false, 'message' => 'backgrounds.json is not writable.']);
}

// Load existing data
$media = json_decode(file_get_contents($dataFile), true) ?: [];

// Log request method and body for debugging
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Request Body: " . file_get_contents('php://input'));

// Handle file upload (POST request with a file)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['media'])) {
        error_log("Processing media upload...");
        $originalName = basename($_FILES['media']['name']);
        if ($originalName === '') {
            jsonResponse(['success' => false, 'message' => 'Invalid file name.']);
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mov', 'webm'];
        if (!in_array($extension, $allowed, true)) {
            jsonResponse(['success' => false, 'message' => 'Unsupported file type.']);
        }

        $nameWithoutExt = pathinfo($originalName, PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '-', $nameWithoutExt) ?: 'upload';
        $filename = $safeBase . '.' . $extension;
        $targetFile = $mediaDir . $filename;
        $counter = 1;

        // If file name already exists on disk or in JSON, create a unique variant
        $existingFiles = array_column($media, 'file');
        while (file_exists($targetFile) || in_array('admin/img/backgrounds/' . $filename, $existingFiles, true)) {
            $filename = $safeBase . '-' . $counter . '.' . $extension;
            $targetFile = $mediaDir . $filename;
            $counter++;
        }

        if ($_FILES['media']['error'] !== UPLOAD_ERR_OK) {
            error_log("Upload error: " . $_FILES['media']['error']);
            jsonResponse(['success' => false, 'message' => 'File upload error: ' . $_FILES['media']['error']]);
        }

        if (move_uploaded_file($_FILES['media']['tmp_name'], $targetFile)) {
            $newMedia = [
                'name' => $filename,
                'file' => 'admin/img/backgrounds/' . $filename,
                'active' => true,
                'type' => ($extension === 'mp4' || $extension === 'mov' || $extension === 'webm') ? 'video' : 'image'
            ];

            $media[] = $newMedia;
            if (!writeMediaJson($dataFile, $media)) {
                @unlink($targetFile);
                jsonResponse(['success' => false, 'message' => 'Uploaded file but failed to write backgrounds.json.']);
            }

            jsonResponse([
                'success' => true,
                'message' => 'Media uploaded successfully!',
                'file' => $newMedia['file']
            ]);
        } else {
            error_log("Failed to move uploaded file.");
            jsonResponse(['success' => false, 'message' => 'Failed to move uploaded file (permissions or temp upload issue).']);
        }
    }

    // Handle saving active/inactive statuses
    $input = json_decode(file_get_contents('php://input'), true);
    error_log("Received statuses payload: " . json_encode($input));

    if (isset($input['statuses'])) {
        foreach ($input['statuses'] as $index => $status) {
            if (isset($media[$index])) {
                $media[$index]['active'] = $status === '1';
            }
        }
        if (!writeMediaJson($dataFile, $media)) {
            jsonResponse(['success' => false, 'message' => 'Failed to save statuses to backgrounds.json.']);
        }
        jsonResponse(['success' => true, 'message' => 'Statuses updated successfully!']);
    } else {
        error_log("No statuses provided in payload.");
        jsonResponse(['success' => false, 'message' => 'No statuses provided.']);
    }
}

// Handle deleting media (DELETE request)
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    error_log("Received delete request payload: " . json_encode($input));

    if (isset($input['image'])) {
        $relativePath = $input['image'];
        $mediaPath = realpath(__DIR__ . '/../' . $relativePath);

        if ($mediaPath && file_exists($mediaPath)) {
            unlink($mediaPath);
            $media = array_filter($media, fn($item) => $item['file'] !== $relativePath);
            if (!writeMediaJson($dataFile, array_values($media))) {
                jsonResponse(['success' => false, 'message' => 'File deleted but backgrounds.json was not updated.']);
            }
            jsonResponse(['success' => true, 'message' => 'Media deleted successfully.']);
        } else {
            jsonResponse(['success' => false, 'message' => 'File not found.']);
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'No media specified.']);
    }
}

// Handle fetching media (GET request)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    jsonResponse($media);
}

// Default response for unsupported methods
jsonResponse(['success' => false, 'message' => 'Invalid request method.']);
