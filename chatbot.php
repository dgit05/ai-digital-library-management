<?php
header('Content-Type: application/json');
require_once 'database.php';

// User request read
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);
$user_message = trim($data['message'] ?? '');

if (empty($user_message)) {
    echo json_encode(['reply' => "Please write a question or message!"]);
    exit;
}

// 1. Fetch available books & genres from MySQL for context
$books_stmt = $pdo->query("
    SELECT b.title, b.price, a.name AS author, g.name AS genre 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    LIMIT 10
");
$catalog = $books_stmt->fetchAll();

$library_context = "Available books in our library right now:\n";
foreach ($catalog as $item) {
    $library_context .= "- {$item['title']} by {$item['author']} (Genre: {$item['genre']}, Price: ₹{$item['price']})\n";
}

// 2. Setup Gemini API (Replace with your free Gemini API Key from Google AI Studio)
$gemini_api_key = "YOUR_GEMINI_API_KEY_HERE"; 

if (!empty($gemini_api_key) && $gemini_api_key !== "YOUR_GEMINI_API_KEY_HERE") {
    $prompt = "You are a friendly, helpful AI Librarian for 'Digital Library'. 
Answer user queries politely using this real-time library inventory:
$library_context

Rules:
- If user asks for book recommendations, suggest from the list above.
- If user asks how to buy: 'Browse catalogue -> click Buy Now -> pay via Razorpay -> read in My Library'.
- Keep answers crisp, warm, and within 2-3 sentences.

User asked: $user_message";

    $api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $gemini_api_key;

    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ]
    ];

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_status === 200) {
        $json_res = json_decode($result, true);
        $ai_reply = $json_res['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($ai_reply) {
            echo json_encode(['reply' => trim($ai_reply)]);
            exit;
        }
    }
}

// 3. Fallback Engine: Dynamic Database Search (Works 100% offline without API key)
$lower_msg = strtolower($user_message);

// Check if user is asking about specific genre or keyword
$search_query = "%$lower_msg%";
$find_stmt = $pdo->prepare("
    SELECT b.title, b.price, a.name AS author, g.name AS genre 
    FROM books b 
    LEFT JOIN authors a ON b.author_id = a.id 
    LEFT JOIN genres g ON b.genre_id = g.id 
    WHERE LOWER(b.title) LIKE ? OR LOWER(g.name) LIKE ? OR LOWER(a.name) LIKE ? 
    LIMIT 3
");
$find_stmt->execute([$search_query, $search_query, $search_query]);
$matched_books = $find_stmt->fetchAll();

if (count($matched_books) > 0) {
    $reply = "I found matching titles in our collection:\n";
    foreach ($matched_books as $mb) {
        $reply .= "📖 {$mb['title']} by {$mb['author']} for ₹{$mb['price']}\n";
    }
    $reply .= "You can click 'Buy Now' on the homepage to start reading!";
} elseif (str_contains($lower_msg, 'buy') || str_contains($lower_msg, 'purchase') || str_contains($lower_msg, 'pay')) {
    $reply = "To purchase any e-book: go to the Store, click 'Buy Now', complete payment securely via Razorpay, and find it instantly inside 'My Library'.";
} elseif (str_contains($lower_msg, 'read') || str_contains($lower_msg, 'library')) {
    $reply = "After completing a purchase, visit 'My Library' from the top navigation bar and click 'Continue Reading' to open the online reader.";
} elseif (str_contains($lower_msg, 'price') || str_contains($lower_msg, 'cost') || str_contains($lower_msg, 'free')) {
    $reply = "Our e-books start from ₹299.00 with lifetime online access and page bookmarks included!";
} elseif (str_contains($lower_msg, 'hello') || str_contains($lower_msg, 'hi') || str_contains($lower_msg, 'hey')) {
    $reply = "Hello there! 👋 Ask me for book recommendations, author names, or how to buy and read books.";
} else {
    $reply = "I can help you browse books, search authors, or explain how to read your purchased e-books. Try searching for 'Python' or ask 'How to buy?'.";
}

echo json_encode(['reply' => $reply]);
?>