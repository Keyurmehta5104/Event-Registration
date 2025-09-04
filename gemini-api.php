<?php
// gemini-api.php

header('Content-Type: application/json');

// Replace with your Gemini API key
$api_key = 'AIzaSyC7OXaE6OfEaz7wsbDDNrrL0ZftKm2S0Ck';

// Get the prompt from request
$data = json_decode(file_get_contents('php://input'), true);
$prompt = $data['prompt'] ?? '';

if (!$prompt) {
    echo json_encode(['reply' => 'No prompt provided.']);
    exit;
}

// Prepare Gemini API request
$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=' . $api_key;

$payload = [
    "contents" => [
        ["parts" => [["text" => $prompt]]]
    ]
];

$options = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => json_encode($payload),
    ]
];

$context = stream_context_create($options);
$response = file_get_contents($url, false, $context);
$json = json_decode($response, true);

// Extract and return response
$reply = $json['candidates'][0]['content']['parts'][0]['text'] ?? 'No response from Gemini.';
echo json_encode(['reply' => $reply]);
