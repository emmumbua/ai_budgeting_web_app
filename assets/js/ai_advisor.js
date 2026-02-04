// assets/js/ai_advisor.js
// Simple chat interface for the AI advisor.

async function sendToAdvisor(message) {
    const res = await fetch('/src/api/ai_advisor.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ message }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
        throw new Error(data.message || 'AI advisor error');
    }
    return data.data;
}

function addChatBubble(text, who) {
    const chat = document.getElementById('chat');
    const div = document.createElement('div');
    div.className = 'chat-bubble ' + (who === 'user' ? 'chat-user' : 'chat-ai');
    div.textContent = text;
    chat.appendChild(div);
    chat.scrollTop = chat.scrollHeight;
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('ai-form');
    const input = document.getElementById('message');
    const statusEl = document.getElementById('ai-message');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        addChatBubble(text, 'user');
        input.value = '';
        statusEl.textContent = 'Thinking...';
        statusEl.className = 'form-message';

        try {
            const data = await sendToAdvisor(text);
            const reply = data.text || 'I have reviewed your data and suggestions are ready.';
            addChatBubble(reply, 'ai');
            statusEl.textContent = '';
        } catch (err) {
            console.error(err);
            statusEl.textContent = err.message;
            statusEl.className = 'form-message error';
        }
    });
});

