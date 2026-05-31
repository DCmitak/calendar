<?php
header("Content-Type: application/json");

$dataFile = __DIR__ . '/quotes.json';

// Ensure the JSON file exists
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([])); // Initialize the JSON file with an empty array
}

// Handle adding a new quote (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['text'], $input['author'])) {
        $quotes = json_decode(file_get_contents($dataFile), true) ?: [];
        $quotes[] = ['text' => $input['text'], 'author' => $input['author']];
        file_put_contents($dataFile, json_encode($quotes));
        echo json_encode(['success' => true, 'message' => 'Quote added successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Both quote text and author are required.']);
    }
    exit;
}

// Handle fetching quotes (GET request)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (file_exists($dataFile)) {
        echo file_get_contents($dataFile); // Return the list of quotes
    } else {
        echo json_encode([]); // Return an empty array if no data exists
    }
    exit;
}

// Handle deleting a quote (DELETE request)
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['index'])) {
        $quotes = json_decode(file_get_contents($dataFile), true) ?: [];
        if (isset($quotes[$input['index']])) {
            unset($quotes[$input['index']]);
            $quotes = array_values($quotes); // Reindex array
            file_put_contents($dataFile, json_encode($quotes));
            echo json_encode(['success' => true, 'message' => 'Quote deleted successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Quote not found.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No quote specified for deletion.']);
    }
    exit;
}

// Default response for unsupported methods
echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
exit;
