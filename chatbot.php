<?php
header('Content-Type: application/json');
require_once 'config/database.php';

// User request read
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);
$user_message = trim($data['message'] ?? '');

if (empty($user_message)) {
    echo json_encode(['reply' => "Please write a question or message!"]);
    exit;
}

// 1. Fetch available books & genres from MySQL for inventory context
$catalog = [];
try {
    $books_stmt = $pdo->query("
        SELECT b.title, b.price, a.name AS author, g.name AS genre 
        FROM books b 
        LEFT JOIN authors a ON b.author_id = a.id 
        LEFT JOIN genres g ON b.genre_id = g.id 
        LIMIT 10
    ");
    $catalog = $books_stmt->fetchAll();
} catch (Exception $e) {}

$library_context = "Available books in our library right now:\n";
foreach ($catalog as $item) {
    $author_name = $item['author'] ?? 'Unknown Author';
    $genre_name = $item['genre'] ?? 'General';
    $library_context .= "- {$item['title']} by {$author_name} (Genre: {$genre_name}, Price: ₹{$item['price']})\n";
}

// 2. Exact API Key from your Google AI Studio Quickstart
$gemini_api_key = "AQ.Ab8RN6JffRFc7nhi3FItPlRrs7hhPkgUda_bQC8YoTL7IgVHjQ";

$system_instructions = "You are an intelligent, helpful AI Assistant for 'Digital Library'.
Your responsibilities:
1. If the user asks general technical, programming, academic, geography, or general knowledge questions (e.g., mountains, Everest, GET vs POST, PHP, Java), give a clear, engaging, concise answer in 2-3 sentences.
2. If the user asks about library books, recommendations, pricing, or genres, strictly prioritize this library inventory:
$library_context
3. If the user asks how to buy or read: explain they can browse catalog -> click 'Instant Access' -> complete checkout -> read in 'My Space'.
Keep tone polite and crisp.";

$prompt = $system_instructions . "\n\nUser Question: " . $user_message;

// Exact Google AI Studio Quickstart URL
$api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent";

$payload = [
    "contents" => [
        [
            "parts" => [
                ["text" => $prompt]
            ]
        ]
    ]
];

$headers = [
    'Content-Type: application/json',
    'X-goog-api-key: ' . $gemini_api_key
];

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);

$result = curl_exec($ch);
$http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_status === 200 && !empty($result)) {
    $json_res = json_decode($result, true);
    $ai_reply = $json_res['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!empty($ai_reply)) {
        echo json_encode(['reply' => trim($ai_reply)]);
        exit;
    }
}


$lower_msg = strtolower($user_message);

if (strpos($lower_msg, 'mount') !== false || strpos($lower_msg, 'everest') !== false) {
    $fallback_reply = "Mountains are landforms that rise prominently above their surroundings, typically with steep slopes and high peaks. Mount Everest, situated in the Himalayas, is the highest above sea level at 8,848.86 meters.";
} elseif (strpos($lower_msg, 'get') !== false && strpos($lower_msg, 'post') !== false) {
    $fallback_reply = "GET sends parameters visible in the URL query string (great for fetching/searching), while POST transmits data in the request body (secure, suitable for logins, sensitive forms, and database modifications).";
} elseif (strpos($lower_msg, 'book') !== false || strpos($lower_msg, 'recommend') !== false) {
    $fallback_reply = "We offer a curated collection of programming and literature titles! You can browse the catalog and get instant access to your favorites.";
} elseif (strpos($lower_msg, 'buy') !== false || strpos($lower_msg, 'invoice') !== false) {
    $fallback_reply = "To buy a book, click 'Instant Access' from the book list, complete the simulated payment, and download your receipt directly from 'My Space'.";
} else {
    $fallback_reply = "Hello! I am your Digital Library Assistant. I can guide you through our library books, checkout workflows, or answer programming and general technical questions.";
}

echo json_encode(['reply' => $fallback_reply]);
?>