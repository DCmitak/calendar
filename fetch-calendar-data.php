<?php
require_once 'vendor/autoload.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    $client = new Google_Client();
    $client->setAuthConfig('client_secret_calendar.json');
    $client->setRedirectUri('https://landisher.com/calendar/oauth-callback.php');
    $client->addScope(Google_Service_Calendar::CALENDAR_READONLY);
    $client->addScope(Google_Service_Tasks::TASKS_READONLY);

    // Needed to obtain/keep refresh tokens
    $client->setAccessType('offline');

    // Token file (server-side)
    $tokenFile = __DIR__ . '/tokens/calendar_token.json';

    // If token file doesn't exist, ask user to authenticate
    if (!file_exists($tokenFile)) {
        $client->setPrompt('consent');
        header('Content-Type: application/json');
        echo json_encode(['authUrl' => $client->createAuthUrl()]);
        exit;
    }

    // Load token from file
    $token = json_decode(file_get_contents($tokenFile), true);
    if (!is_array($token)) {
        // Corrupted token file -> force re-auth
        $client->setPrompt('consent');
        header('Content-Type: application/json');
        echo json_encode(['authUrl' => $client->createAuthUrl()]);
        exit;
    }

    $client->setAccessToken($token);

    // If token expired -> refresh it silently
    if ($client->isAccessTokenExpired()) {
        $refreshToken = $token['refresh_token'] ?? null;

        if (!$refreshToken) {
            // No refresh token saved -> force re-auth
            $client->setPrompt('consent');
            header('Content-Type: application/json');
            echo json_encode(['authUrl' => $client->createAuthUrl()]);
            exit;
        }

        $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);

        if (isset($newToken['error'])) {
            // Refresh failed -> force re-auth
            error_log("Token refresh failed: " . ($newToken['error'] ?? 'unknown'));
            $client->setPrompt('consent');
            header('Content-Type: application/json');
            echo json_encode(['authUrl' => $client->createAuthUrl()]);
            exit;
        }

        // Google often doesn't return refresh_token again -> keep it
        if (empty($newToken['refresh_token'])) {
            $newToken['refresh_token'] = $refreshToken;
        }

        file_put_contents($tokenFile, json_encode($newToken));
        $client->setAccessToken($newToken);
    }

    // ==== YOUR EXISTING LOGIC BELOW (unchanged) ====

    $calendarService = new Google_Service_Calendar($client);

    // Bulgaria Holidays calendar id
    $holidayCalendarId = 'bg.bulgarian#holiday@group.v.calendar.google.com';

    // Hide specific holidays by EVENT ID (BEST)
    $hiddenHolidayIds = [
        '20250201_h6fhhitunub0f2fjb7ru7l9t74',
        '20260201_lm6bdreiufgb90hg3lfbgfi8ig',
    ];

    // Fallback hide by Title|YYYY-MM-DD
    $hiddenHolidayTitleDates = [
        'Ден, да си спомня жертвите на комунистическия режим|2026-02-01',
    ];

    // Turn on only when you need to collect IDs in logs
    $logHolidayIds = false;

    // Custom overrides for Google colorId -> your colors
    $customColorMap = [
        '4' => '#a0c6e5',
        '6' => '#33b67c',
    ];

    $calendarList = $calendarService->calendarList->listCalendarList();
    $calendarColors = $calendarService->colors->get()->getEvent();

    $eventsData = [];

    foreach ($calendarList->getItems() as $calendar) {
        $calendarId = $calendar->getId();
        $calendarDefaultColor = $calendar->getBackgroundColor();

        $events = $calendarService->events->listEvents($calendarId, [
            'orderBy' => 'startTime',
            'singleEvents' => true,
            'timeMin' => date('c', strtotime('-1 year')),
            'timeMax' => date('c', strtotime('+1 year')),
        ]);

        foreach ($events->getItems() as $event) {

            // Skip cancelled events always
            if ($event->getStatus() === 'cancelled') {
                continue;
            }

            $summary = $event->getSummary() ?: '(No Title)';
            $eventId = $event->getId();

            // Extract start date as YYYY-MM-DD
            $startObj = $event->getStart();
            $startDate = '';
            if ($startObj) {
                $startDate = $startObj->getDate();
                if (!$startDate) {
                    $dt = $startObj->getDateTime();
                    if ($dt) {
                        $startDate = substr((string)$dt, 0, 10);
                    }
                }
            }

            $isHoliday = ($calendarId === $holidayCalendarId);

            // Holiday: log + hide rules
            if ($isHoliday) {
                if ($logHolidayIds) {
                }

                // 1) Keyword-based hide (works for every year)
                if (stripos($summary, 'жертвите на комунистическия режим') !== false) {
                    continue;
                }

                // 2) Hide by event ID
                if ($eventId && in_array($eventId, $hiddenHolidayIds, true)) {
                    continue;
                }

                // 3) Hide by Title|YYYY-MM-DD
                if ($summary && $startDate) {
                    $key = $summary . '|' . $startDate;
                    if (in_array($key, $hiddenHolidayTitleDates, true)) {
                        continue;
                    }
                }
            }

            // Base color: event colorId -> palette, else calendar default
            $colorId = $event->getColorId();

            $backgroundColor = ($colorId && isset($calendarColors[$colorId]))
                ? $calendarColors[$colorId]->getBackground()
                : $calendarDefaultColor;

            // Override specific color IDs
            if ($colorId && isset($customColorMap[$colorId])) {
                $backgroundColor = $customColorMap[$colorId];
            }

            // Holiday color override
            if ($isHoliday) {
                $backgroundColor = '#fe8880';
            }

            $eventsData[] = [
                'title' => $summary,
                'start' => $event->getStart()->getDateTime() ?: $event->getStart()->getDate(),
                'end'   => $event->getEnd()->getDateTime() ?: $event->getEnd()->getDate(),
                'allDay' => !$event->getStart()->getDateTime(),
                'color' => $backgroundColor,
                'isTask' => false,
                'status' => $event->getStatus(),
                'isHoliday' => $isHoliday,

                // DEBUG FIELDS (remove later if you want)
                'calendarId' => $calendarId,
                'eventId' => $eventId,
            ];
        }
    }

    // Tasks
    $tasksService = new Google_Service_Tasks($client);
    $tasklists = $tasksService->tasklists->listTasklists();
    $tasksData = [];

    foreach ($tasklists->getItems() as $tasklist) {
        $tasks = $tasksService->tasks->listTasks($tasklist->getId(), [
            'showCompleted' => true,
            'showHidden' => true,
            'maxResults' => 100,
        ]);

        foreach ($tasks->getItems() as $task) {
            $tasksData[] = [
                'title' => $task->getTitle(),
                'start' => $task->getDue() ?: $task->getUpdated(),
                'end' => $task->getDue() ?: $task->getUpdated(),
                'allDay' => !$task->getDue(),
                'color' => $task->getStatus() === 'completed' ? '#00FF00' : '#0000FF',
                'isTask' => true,
                'status' => $task->getStatus(),
                'completedDate' => $task->getCompleted() ?: null,
            ];
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['events' => $eventsData, 'tasks' => $tasksData]);

} catch (Exception $e) {
    header('Content-Type: application/json', true, 500);
    error_log('Error: ' . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}