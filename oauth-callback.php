<?php
require_once 'vendor/autoload.php';

$client = new Google_Client();
$client->setAuthConfig('client_secret_calendar.json');
$client->setRedirectUri('https://landisher.com/calendar/oauth-callback.php');
$client->addScope(Google_Service_Calendar::CALENDAR_READONLY);
$client->addScope(Google_Service_Tasks::TASKS_READONLY);

$client->setAccessType('offline');

$tokenFile = __DIR__ . '/tokens/calendar_token.json';

// Only force consent the first time (when you need refresh_token)
if (!file_exists($tokenFile)) {
    $client->setPrompt('consent');
}

if (!isset($_GET['code'])) {
    echo "Error: Authorization code not found.";
    exit;
}

$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
if (isset($token['error'])) {
    echo "Error: " . $token['error'];
    exit;
}

if (!is_dir(__DIR__ . '/tokens')) {
    mkdir(__DIR__ . '/tokens', 0700, true);
}

// Preserve old refresh_token if Google doesn't return it again
if (file_exists($tokenFile)) {
    $old = json_decode(file_get_contents($tokenFile), true);
    if (!empty($old['refresh_token']) && empty($token['refresh_token'])) {
        $token['refresh_token'] = $old['refresh_token'];
    }
}

file_put_contents($tokenFile, json_encode($token));

header('Location: index.php');
exit;