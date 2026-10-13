<?php
session_start();
require_once 'config/database.php';

// Quick check of system books for intelligent contextual answers
$books = [];
try {
    $stmt =$pdo->query("SELECT title, price, id FROM books LIMIT 5");
    $books =$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Library Assistant - DigitalLibrary</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin-full-page">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg glass-nav px-4 py-3">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="brand-signature" href="index.php">
            <span class="brand-bolt">⚡</span>
            <span class="brand-text-gradient">DigitalLibrary</span>
        </a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-glass btn-sm px-3">← Back to Store</a>
            <a href="user/dashboard.php" class="btn btn-primary-glow btn-sm px-3">My Space</a>
        </div>
    </div>
</nav>

<!-- Chatbot Workspace Container -->
<div class="chat-page-container">
    <div class="chat-terminal-card">
        
        <!-- Header -->
        <div class="chat-header-bar">
            <div class="d-flex align-items-center gap-3">
                <div style="width: 40px; height: 40px; border-radius: 12px; background: linear-gradient(135deg, #a855f7, #6366f1); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #fff;">
                    🤖
                </div>
                <div>
                    <h5 class="fw-bold text-white mb-0">Digital Library Assistant</h5>
                    <small class="text-white-50" style="font-size: 0.75rem;">Powered by Gemini &amp; Knowledge Base</small>
                </div>
            </div>
            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-1">
                ● Online
            </span>
        </div>

        <!-- Chat History Window -->
        <div class="chat-messages-body" id="chatMessages">
            <div class="chat-bubble chat-bubble-ai">
                <strong>Digital Assistant:</strong><br>
                Hello! 👋 I am your Library AI Assistant. Ask me anything about finding books, technical topics, simulated checkout, or reading online with synced progress.
            </div>
        </div>

        <!-- Quick Prompts Strip -->
        <div class="chat-quick-prompts">
            <button class="quick-prompt-btn" onclick="sendQuickPrompt('Suggest top programming books')">💡 Suggest programming books</button>
            <button class="quick-prompt-btn" onclick="sendQuickPrompt('How do I buy and read an e-book?')">💳 How to buy an e-book?</button>
            <button class="quick-prompt-btn" onclick="sendQuickPrompt('Where do I download my invoice?')">🧾 Where is my invoice?</button>
            <button class="quick-prompt-btn" onclick="sendQuickPrompt('What is the refund or access policy?')">🛡️ DRM access details</button>
        </div>

        <!-- Input Bar -->
        <form class="chat-input-bar" id="chatForm" onsubmit="handleChatSubmit(event)">
            <input type="text" id="userInput" class="chat-input-field" placeholder="Type your query (e.g., How do I buy programming books?)..." autocomplete="off" required>
            <button type="submit" class="chat-send-btn" id="sendBtn">
                <span>Send</span> ⚡
            </button>
        </form>

    </div>
</div>

<script>
const sampleBooks = <?= json_encode($books) ?>;

function appendMessage(sender, text, isAi = false) {
    const container = document.getElementById('chatMessages');
    const bubble = document.createElement('div');
    bubble.className = isAi ? 'chat-bubble chat-bubble-ai' : 'chat-bubble chat-bubble-user';
    
    if (isAi) {
        bubble.innerHTML = `<strong>Digital Assistant:</strong><br>${text}`;
    } else {
        bubble.innerHTML = `<strong>You:</strong><br>${text}`;
    }

    container.appendChild(bubble);
    container.scrollTop = container.scrollHeight;
}

function handleChatSubmit(e) {
    e.preventDefault();
    const input = document.getElementById('userInput');
    const query = input.value.trim();
    if (!query) return;

    appendMessage('You', query, false);
    input.value = '';

    // Show Typing indicator
    const container = document.getElementById('chatMessages');
    const typingBubble = document.createElement('div');
    typingBubble.className = 'chat-bubble chat-bubble-ai';
    typingBubble.id = 'aiTypingIndicator';
    typingBubble.innerHTML = `<em>Assistant is thinking... ⚡</em>`;
    container.appendChild(typingBubble);
    container.scrollTop = container.scrollHeight;

    // Send to backend chatbot.php
    fetch('chatbot.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: query })
    })
    .then(res => res.json())
    .then(data => {
        const ind = document.getElementById('aiTypingIndicator');
        if (ind) ind.remove();
        appendMessage('AI', data.reply.replace(/\n/g, '<br>'), true);
    })
    .catch(() => {
        const ind = document.getElementById('aiTypingIndicator');
        if (ind) ind.remove();
        let fallbackReply = getSmartReply(query);
        appendMessage('AI', fallbackReply, true);
    });
}

function sendQuickPrompt(promptText) {
    document.getElementById('userInput').value = promptText;
    document.getElementById('chatForm').dispatchEvent(new Event('submit'));
}

function getSmartReply(q) {
    const lq = q.toLowerCase();

    if (lq.includes('programming') || lq.includes('book') || lq.includes('suggest')) {
        let bookList = sampleBooks.map(b => `• <strong>${b.title}</strong> (₹${b.price})`).join('<br>');
        return `Here are some popular recommendations currently featured in our catalog:<br><br>${bookList || '• Modern JavaScript Deep Dive<br>• Core Java Architecture<br>• Python Programming Guide'}<br><br>You can click on any book from the home catalog to get instant DRM access!`;
    }

    if (lq.includes('buy') || lq.includes('purchase') || lq.includes('payment')) {
        return `Purchasing an e-book is fast and seamless:<br>1. Choose any book from the catalog and click <strong>Instant Buy</strong>.<br>2. Select your test payment mode (UPI, Card, or NetBanking).<br>3. Once verified, the e-book will be immediately unlocked in your <strong>My Library Shelf</strong>!`;
    }

    if (lq.includes('invoice') || lq.includes('bill') || lq.includes('receipt')) {
        return `You receive an official Tax E-Bill immediately after purchase! You can also download or print the PDF at any time by navigating to <strong>My Digital Shelf</strong> and clicking the <strong>🧾 Invoice</strong> button on your purchased book.`;
    }

    if (lq.includes('drm') || lq.includes('policy') || lq.includes('progress')) {
        return `Our digital cloud library provides lifetime licensed access. Whenever you read on our online reader, your page progress is automatically saved to the cloud so you can pick up exactly where you left off across any device.`;
    }

    return `Thanks for asking! I can help you explore technical e-books, assist with the simulated payment process, or explain reading progress tracking. Feel free to ask about specific authors or genres!`;
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>