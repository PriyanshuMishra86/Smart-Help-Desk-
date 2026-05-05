<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Helpdesk - Smart Campus</title>
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <style>
        /* Chat specific styles */
        .chat-container {
            display: flex;
            flex-direction: column;
            height: calc(100vh - 140px);
            /* Adjust based on navbar/padding */
            max-width: 900px;
            margin: 0 auto;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            scroll-behavior: smooth;
        }

        .message {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            max-width: 80%;
            animation: popIn 0.3s ease-out forwards;
            opacity: 0;
            transform: scale(0.9);
        }

        @keyframes popIn {
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .message.bot {
            align-self: flex-start;
        }

        .message.user {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .bot .message-avatar {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .user .message-avatar {
            background: #e5e7eb;
            color: var(--text-muted);
        }

        .message-content {
            padding: 1rem 1.25rem;
            border-radius: 1.25rem;
            font-size: 0.95rem;
            line-height: 1.5;
            position: relative;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .bot .message-content {
            background: var(--bg-glass-card);
            border: 1px solid var(--border-glass);
            border-top-left-radius: 0.25rem;
            color: var(--text-main);
        }

        .user .message-content {
            background: var(--primary);
            color: white;
            border-top-right-radius: 0.25rem;
        }

        .chat-input-area {
            margin-top: 1rem;
            padding: 1rem;
            border-radius: 1rem;
            background: var(--bg-glass-card);
            border: 1px solid var(--border-glass);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .chat-input {
            flex: 1;
            background: transparent;
            border: none;
            padding: 0.5rem;
            color: var(--text-main);
            font-family: inherit;
            font-size: 1rem;
            outline: none;
        }

        .chat-input::placeholder {
            color: var(--text-muted);
        }

        .typing-indicator span {
            display: inline-block;
            width: 6px;
            height: 6px;
            background-color: var(--text-muted);
            border-radius: 50%;
            animation: bounce 1.4s infinite ease-in-out both;
            margin: 0 2px;
        }

        .typing-indicator span:nth-child(1) {
            animation-delay: -0.32s;
        }

        .typing-indicator span:nth-child(2) {
            animation-delay: -0.16s;
        }

        @keyframes bounce {

            0%,
            80%,
            100% {
                transform: scale(0);
            }

            40% {
                transform: scale(1);
            }
        }

        /* Markdown-like styling for bot response */
        .message-content ul {
            padding-left: 1.2rem;
            margin: 0.5rem 0;
        }

        .message-content p {
            margin-bottom: 0.5rem;
        }

        .message-content p:last-child {
            margin-bottom: 0;
        }
    </style>
</head>

<body>

    <div class="app-container">
        <!-- Sidebar -->
        <?php include './partials/sidebar.php'; ?>

        <main class="main-content">
            <nav class="top-navbar">
                <div class="mobile-toggle-wrapper" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn menu-toggle"><i class="fas fa-bars"></i></button>
                    <div class="page-title">
                        <h2 class="animate-fade-in">AI Assistant</h2>
                        <p class="animate-fade-in-delay-1">Powered by Google Gemini</p>
                    </div>
                </div>
                <div class="nav-actions animate-fade-in-delay-1">
                    <button class="icon-btn" id="theme-toggle"><i class="fas fa-moon"></i></button>
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4f46e5&color=fff" class="avatar">
                    </div>
                </div>
            </nav> 

            <div class="chat-container">
                <div class="glass chat-messages" id="chat-box">
                    <!-- Welcome Message -->
                    <div class="message bot">
                        <div class="message-avatar"><i class="fas fa-robot"></i></div>
                        <div class="message-content">
                            Hello! 👋 I'm your Smart Campus Assistant. <br>
                            I can help you with:
                            <ul>
                                <li>Checking exam timetables</li>
                                <li>Reporting campus issues</li>
                                <li>Library opening hours</li>
                                <li>Staff contact info</li>
                            </ul>
                            How can I help you today?
                        </div>
                    </div>
                </div>

                <div class="chat-input-area glass-card">
                    <button class="icon-btn" title="Voice Input (Demo)" style="width: 35px; height: 35px;">
                        <i class="fas fa-microphone"></i>
                    </button>
                    <input type="text" id="user-input" class="chat-input" placeholder="Type your question here...">
                    <button class="btn-primary" id="send-btn" style="padding: 0.5rem 1rem; border-radius: 0.5rem;"
                        onclick="handleChat()">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
            <footer class="footer">
                <div class="footer-content">
                    <span class="footer-brand">&copy; 2024 Smart Campus Helpdesk</span>
                    <div class="footer-links">
                        <a href="#" class="footer-link">Privacy Policy</a>
                        <a href="#" class="footer-link">Terms</a>
                        <a href="#" class="footer-link">Support</a>
                    </div>
                </div>
            </footer>

        </main>
    </div>

    <script src="js/script.js"></script>
    <!-- Adding generic markdown parser for better bot responses if needed, or simple text replacement -->
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
</body>

</html>