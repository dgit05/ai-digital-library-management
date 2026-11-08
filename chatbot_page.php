<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Library Assistant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body>

<nav class="navbar navbar-expand-lg glass-nav sticky-top px-4 py-3">
    <div class="container-fluid">
        <a class="navbar-brand brand-text" href="index.php">⚡ DigitalLibrary</a>
        <div class="navbar-nav ms-auto">
            <a class="btn btn-sm btn-glass px-3" href="index.php">← Back to Store</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="chat-container-card">
                <div class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom border-secondary border-opacity-25">
                    <div>
                        <span class="brand-badge mb-1">AI ASSISTANT</span>
                        <h4 class="fw-bold mb-0 text-white">Digital Library Assistant</h4>
                    </div>
                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill">● Online</span>
                </div>

                <!-- Chat Messages Scroll Area -->
                <div class="chat-box" id="chatArea">
                    <div class="msg msg-bot">
                        Hello! 👋 I am your Library AI Assistant. Ask me anything about finding books, genres, purchasing, or reading online.
                    </div>
                </div>

                <!-- Chat Input Controls -->
                <div class="chat-input-group">
                    <input type="text" id="userInput" class="form-control" placeholder="Type your query (e.g., How do I buy programming books?)..." onkeydown="handleKeyPress(event)">
                    <button class="btn btn-primary-glow px-4" onclick="sendMessage()">Send</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function handleKeyPress(e) {
    if (e.key === 'Enter') {
        sendMessage();
    }
}

async function sendMessage() {
    const input = document.getElementById('userInput');
    const chatArea = document.getElementById('chatArea');
    const message = input.value.trim();
    if (!message) return;

    // Append user message
    const userDiv = document.createElement('div');
    userDiv.className = 'msg msg-user';
    userDiv.innerText = message;
    chatArea.appendChild(userDiv);
    input.value = '';
    chatArea.scrollTop = chatArea.scrollHeight;

    try {
        const res = await fetch('chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: message })
        });
        const data = await res.json();

        // Append bot reply
        const botDiv = document.createElement('div');
        botDiv.className = 'msg msg-bot';
        botDiv.innerText = data.reply;
        chatArea.appendChild(botDiv);
    } catch (err) {
        const errDiv = document.createElement('div');
        errDiv.className = 'msg msg-bot text-danger';
        errDiv.innerText = "Error: Unable to reach AI service.";
        chatArea.appendChild(errDiv);
    }

    chatArea.scrollTop = chatArea.scrollHeight;
}
</script>

</body>
</html>