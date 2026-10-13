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

// 2. Setup Gemini API Key
$gemini_api_key = "AQ.Ab8RN6JffRFc7nhi3FltPIRrs7hhPkgUda_bQC8YoTL7IgVHjQ";

if (!empty($gemini_api_key)) {
    $system_instructions = "You are an intelligent, helpful AI Assistant for 'Digital Library'.
Your responsibilities:
1. If the user asks general technical, programming, academic, travel, or general knowledge questions (e.g., PHP, JavaScript, Darjeeling, history, science), give a clear, engaging, and concise answer in 2-4 sentences.
2. If the user asks about library books, recommendations, pricing, or genres, strictly use this library catalog:
$library_context
3. If the user asks how to buy or read: explain they can browse catalog -> click 'Instant Access' -> complete checkout -> read in 'My Space' reader.
Keep your tone polite, natural, and helpful.";

    $prompt = $system_instructions . "\n\nUser Question: " . $user_message;

    // Standard Gemini v1beta endpoint with URL query key
    $api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($gemini_api_key);

    $payload = [
        "contents" => [
            [
                "role" => "user",
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.7,
            "maxOutputTokens" => 300
        ]
    ];

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    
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
}

// 3. Fallback Smart Library Reply
$lower_msg = strtolower($user_message);
if (strpos($lower_msg, 'darjeeling') !== false) {
    $fallback_reply = "Darjeeling is a scenic hill town in West Bengal, India, renowned worldwide for its black tea, the UNESCO Himalayan Railway, and stunning views of Mount Kanchenjunga.";
} elseif (strpos($lower_msg, 'book') !== false || strpos($lower_msg, 'romance') !== false || strpos($lower_msg, 'recommend') !== false) {
    $fallback_reply = "We currently have great books in our catalog like 'Can We Be Strangers Again?' by Shrijeet Shandilya. You can check them out directly in our catalog!";
} elseif (strpos($lower_msg, 'buy') !== false || strpos($lower_msg, 'order') !== false || strpos($lower_msg, 'invoice') !== false) {
    $fallback_reply = "To purchase any e-book, click 'Instant Access' on the book card, complete checkout, and read immediately with an official tax invoice.";
} else {
    $fallback_reply = "I am your Digital Library Assistant. I can help guide you through our digital catalog, technical questions, and book recommendations!";
}

echo json_encode(['reply' => $fallback_reply]);
?>