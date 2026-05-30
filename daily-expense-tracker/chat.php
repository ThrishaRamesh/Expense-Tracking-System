<?php
require_once 'includes/auth.php';
require_once 'includes/header.php';
require_login();
?>

<div class="chat-container-root" style="max-width: 800px; margin: 0 auto; height: 75vh; display: flex; flex-direction: column;">
    
    <div class="glass-card" style="flex: 1; display: flex; flex-direction: column; overflow: hidden; padding: 0;">
        <!-- Chat Header -->
        <div style="padding: 20px; border-bottom: 1px solid var(--glass-border); background: rgba(0,0,0,0.1); display: flex; align-items: center; gap: 15px;">
            <div style="width: 45px; height: 45px; border-radius: 50%; background: var(--accent-color); display: flex; align-items: center; justify-content: center; color: #333; font-weight: bold; font-size: 1.2rem;">
                AI
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.1rem;">Finance Assistant</h3>
                <span style="font-size: 0.8rem; color: var(--success-color);">● Online</span>
            </div>
        </div>

        <!-- Messages Area -->
        <div id="chat-messages" style="flex: 1; overflow-y: auto; padding: 25px; display: flex; flex-direction: column; gap: 15px;">
            
            <!-- Bot Initial Message -->
            <div class="message bot-message">
                <div class="message-bubble bot-bubble">
                    Hello <?php echo $_SESSION['username']; ?>! 👋 I'm your Smart Finance Assistant. I understand **English, Tamil, and Tanglish.** How can I help you today?
                </div>
            </div>

        </div>

        <!-- Quick Suggestions -->
        <div id="quick-suggestions" style="padding: 10px 20px; display: flex; gap: 10px; overflow-x: auto; background: rgba(0,0,0,0.05); border-top: 1px solid var(--glass-border);">
            <button class="suggestion-chip">Financial Status</button>
            <button class="suggestion-chip">Saving Tips</button>
            <button class="suggestion-chip">Top Category</button>
            <button class="suggestion-chip">Tamil-ல பேசு</button>
        </div>

        <!-- Input Area -->
        <div style="padding: 20px; border-top: 1px solid var(--glass-border); background: rgba(0,0,0,0.1);">
            <form id="chat-form" style="display: flex; gap: 15px;">
                <input type="text" id="user-input" placeholder="How to save? / epdi save panrathu?..." 
                style="flex: 1; padding: 12px 20px; border-radius: 25px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.1); color: white; outline: none;" 
                autocomplete="off">
                <button type="submit" class="btn btn-primary" style="width: auto; padding: 0 25px; border-radius: 25px; margin-top: 0;">
                    Send
                </button>
            </form>
        </div>
    </div>

</div>

<style>
/* Chat Specific Styles */
.message { display: flex; width: 100%; }
.user-message { justify-content: flex-end; }
.bot-message { justify-content: flex-start; }

.message-bubble {
    max-width: 75%;
    padding: 12px 18px;
    border-radius: 18px;
    font-size: 0.95rem;
    line-height: 1.5;
    white-space: pre-wrap;
    position: relative;
    animation: fadeIn 0.3s ease;
}

.bot-bubble {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid var(--glass-border);
    color: white;
    border-bottom-left-radius: 5px;
}

.user-bubble {
    background: var(--primary-gradient);
    color: white;
    border-bottom-right-radius: 5px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

/* Typing Animation */
.typing-container {
    display: flex;
    gap: 5px;
    padding: 12px 18px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 18px;
    width: fit-content;
    border-bottom-left-radius: 5px;
    border: 1px solid var(--glass-border);
}

.dot {
    width: 8px;
    height: 8px;
    background: var(--accent-color);
    border-radius: 50%;
    animation: bounce 1.4s infinite ease-in-out both;
    opacity: 0.6;
}

.dot:nth-child(1) { animation-delay: -0.32s; }
.dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes bounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1.0); }
}

/* Suggestion Chips */
.suggestion-chip {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid var(--glass-border);
    color: var(--accent-color);
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 0.85rem;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s;
}

.suggestion-chip:hover {
    background: var(--accent-color);
    color: #333;
    transform: translateY(-2px);
}

#quick-suggestions::-webkit-scrollbar { display: none; }

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

#chat-messages::-webkit-scrollbar { width: 6px; }
#chat-messages::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.1);
    border-radius: 10px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const chatForm = document.getElementById('chat-form');
    const userInput = document.getElementById('user-input');
    const chatMessages = document.getElementById('chat-messages');

    function appendMessage(role, text) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${role}-message`;
        
        const bubble = document.createElement('div');
        bubble.className = `message-bubble ${role}-bubble`;
        bubble.innerHTML = text.replace(/\n/g, '<br>'); // Handle newlines
        
        messageDiv.appendChild(bubble);
        chatMessages.appendChild(messageDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function showTyping() {
        const div = document.createElement('div');
        div.className = 'message bot-message';
        div.id = 'typing-indicator';
        div.innerHTML = `<div class="typing-container"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div>`;
        chatMessages.appendChild(div);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function removeTyping() {
        const el = document.getElementById('typing-indicator');
        if (el) el.remove();
    }

    async function sendMessage(message) {
        if (!message) return;

        appendMessage('user', message);
        showTyping();

        try {
            const response = await fetch('chatbot.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: message })
            });

            const data = await response.json();
            removeTyping();
            
            // Artificial delay for realism
            setTimeout(() => appendMessage('bot', data.reply), 300);

        } catch (error) {
            removeTyping();
            appendMessage('bot', '❌ Error connecting to Assistant.');
        }
    }

    chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const msg = userInput.value.trim();
        userInput.value = '';
        sendMessage(msg);
    });

    // Suggestion Chips Click
    document.querySelectorAll('.suggestion-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            sendMessage(chip.innerText);
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
