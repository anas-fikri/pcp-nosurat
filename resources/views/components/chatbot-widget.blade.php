<script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>

{{-- Animated Chatbot Widget --}}
<div id="chatbot-widget" class="chatbot-widget">
    {{-- Floating Button with Robot --}}
    <button class="chatbot-btn" id="chatbot-toggle" aria-label="Open chatbot">
        <div class="robot-container">
            <lottie-player 
                src="{{ asset('animations/robot.json') }}" 
                background="transparent" 
                speed="1" 
                style="width: 140px; height: 140px;" 
                loop 
                autoplay>
            </lottie-player>
        </div>
        <span class="chatbot-badge">💬</span>
    </button>

    {{-- Chat Window --}}
    <div class="chatbot-window" id="chatbot-window">
        <div class="chatbot-header">
            <div class="chatbot-header-info">
                <div class="chatbot-avatar">
                    <lottie-player 
                        src="{{ asset('animations/robot.json') }}" 
                        background="transparent" 
                        speed="1" 
                        style="width: 50px; height: 50px;" 
                        loop 
                        autoplay>
                    </lottie-player>
                </div>
                <div>
                    <h6 class="mb-0">ICT Assistant</h6>
                    <small class="text-light opacity-75">Selalu siap membantu!</small>
                </div>
            </div>
            <button class="chatbot-close" id="chatbot-close">
                <i class="ri-close-line"></i>
            </button>
        </div>
        
        <div class="chatbot-messages" id="chatbot-messages">
            <div class="chat-message bot">
                <div class="message-content">
                    Halo! 👋 Saya ICT Assistant. Ada yang bisa saya bantu hari ini?
                </div>
                <span class="message-time">{{ now()->format('H:i') }}</span>
            </div>
        </div>
        
        <div class="chatbot-suggestions" id="chatbot-suggestions">
            <small class="text-muted mb-2 d-block">Pertanyaan populer:</small>
            <div class="suggestions-list"></div>
        </div>
        
        <div class="chatbot-input">
            <input type="text" id="chatbot-input" placeholder="Ketik pertanyaan Anda..." autocomplete="off">
            <button id="chatbot-send">
                <i class="ri-send-plane-2-fill"></i>
            </button>
        </div>
    </div>
</div>

<style>
/* Chatbot Widget Styles */
.chatbot-widget {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 9999;
    font-family: 'Inter', sans-serif;
    cursor: grab;
    user-select: none;
}
.chatbot-widget.dragging {
    cursor: grabbing;
}

/* Floating Button */
.chatbot-btn {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: transparent;
    border: none;
    cursor: pointer;
    box-shadow: none;
    transition: all 0.3s ease;
    position: relative;
    overflow: visible;
    display: flex;
    align-items: center;
    justify-content: center;
}
.chatbot-btn:hover {
    transform: scale(1.1);
    box-shadow: none;
}

/* Robot Container */
.robot-container {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
}



/* Badge */
.chatbot-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #10b981;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Chat Window */
.chatbot-window {
    position: absolute;
    bottom: 90px;
    right: 0;
    width: 380px;
    height: 520px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
    display: none;
    flex-direction: column;
    overflow: hidden;
    animation: slideUp 0.3s ease;
}
.chatbot-window.active {
    display: flex;
}
@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Header */
.chatbot-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.chatbot-header-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.chatbot-avatar {
    width: 42px;
    height: 42px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}
.chatbot-close {
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}
.chatbot-close:hover {
    background: rgba(255,255,255,0.3);
}

/* Messages */
.chatbot-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.chat-message {
    max-width: 85%;
    display: flex;
    flex-direction: column;
}
.chat-message.bot {
    align-self: flex-start;
}
.chat-message.user {
    align-self: flex-end;
}
.message-content {
    padding: 12px 16px;
    border-radius: 16px;
    font-size: 14px;
    line-height: 1.5;
}
.chat-message.bot .message-content {
    background: #f1f5f9;
    color: #334155;
    border-bottom-left-radius: 4px;
}
.chat-message.user .message-content {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-bottom-right-radius: 4px;
}
.message-time {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 4px;
    padding: 0 4px;
}
.chat-message.user .message-time {
    text-align: right;
}

/* WhatsApp Button in Message */
.whatsapp-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #25d366;
    color: white;
    padding: 8px 16px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 13px;
    margin-top: 10px;
    transition: all 0.2s;
}
.whatsapp-btn:hover {
    background: #128c7e;
    color: white;
    transform: scale(1.02);
}

/* Suggestions */
.chatbot-suggestions {
    padding: 12px 20px;
    border-top: 1px solid #f1f5f9;
    background: #fafbfc;
}
.suggestions-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.suggestion-chip {
    background: #e2e8f0;
    color: #475569;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}
.suggestion-chip:hover {
    background: #667eea;
    color: white;
}

/* Input */
.chatbot-input {
    padding: 16px 20px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    gap: 12px;
}
.chatbot-input input {
    flex: 1;
    border: 2px solid #e2e8f0;
    border-radius: 25px;
    padding: 12px 20px;
    font-size: 14px;
    outline: none;
    transition: all 0.2s;
}
.chatbot-input input:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
.chatbot-input button {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    transition: all 0.2s;
}
.chatbot-input button:hover {
    transform: scale(1.05);
}

/* Typing Indicator */
.typing-indicator {
    display: flex;
    gap: 4px;
    padding: 12px 16px;
    background: #f1f5f9;
    border-radius: 16px;
    width: fit-content;
}
.typing-indicator span {
    width: 8px;
    height: 8px;
    background: #94a3b8;
    border-radius: 50%;
    animation: typing 1.4s infinite ease-in-out;
}
.typing-indicator span:nth-child(1) { animation-delay: 0s; }
.typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
.typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
@keyframes typing {
    0%, 60%, 100% { transform: translateY(0); }
    30% { transform: translateY(-4px); }
}

/* Mobile Responsive */
@media (max-width: 480px) {
    .chatbot-window {
        width: calc(100vw - 40px);
        height: calc(100vh - 120px);
        bottom: 80px;
        right: -4px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('chatbot-toggle');
    const window = document.getElementById('chatbot-window');
    const close = document.getElementById('chatbot-close');
    const input = document.getElementById('chatbot-input');
    const send = document.getElementById('chatbot-send');
    const messages = document.getElementById('chatbot-messages');
    const suggestions = document.getElementById('chatbot-suggestions');

    // Toggle chat window
    toggle.addEventListener('click', () => {
        window.classList.toggle('active');
        if (window.classList.contains('active')) {
            input.focus();
            loadSuggestions();
        }
    });

    close.addEventListener('click', () => {
        window.classList.remove('active');
    });

    // Send message
    function sendMessage() {
        const text = input.value.trim();
        if (!text) return;

        addMessage(text, 'user');
        input.value = '';
        suggestions.style.display = 'none';

        // Show typing indicator
        const typingHtml = `<div class="chat-message bot typing-msg"><div class="typing-indicator"><span></span><span></span><span></span></div></div>`;
        messages.insertAdjacentHTML('beforeend', typingHtml);
        messages.scrollTop = messages.scrollHeight;

        // Send to API
        fetch('/api/chatbot/chat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ message: text })
        })
        .then(res => res.json())
        .then(data => {
            // Remove typing indicator
            document.querySelector('.typing-msg')?.remove();
            
            let responseHtml = data.message;
            
            // Add WhatsApp buttons if needed (multiple admins)
            if (data.show_whatsapp && data.admins) {
                responseHtml += '<div class="whatsapp-admins mt-2">';
                data.admins.forEach(admin => {
                    const waLink = `https://wa.me/${admin.number}?text=${encodeURIComponent(data.whatsapp_message || 'Halo Admin')}`;
                    responseHtml += `<a href="${waLink}" target="_blank" class="whatsapp-btn me-1 mb-1"><i class="ri-whatsapp-line"></i> ${admin.name}</a>`;
                });
                responseHtml += '</div>';
            }
            
            addMessage(responseHtml, 'bot', data.timestamp);
        })
        .catch(err => {
            document.querySelector('.typing-msg')?.remove();
            addMessage('Maaf, terjadi kesalahan. Silakan coba lagi.', 'bot');
        });
    }

    send.addEventListener('click', sendMessage);
    input.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });

    // Add message to chat
    function addMessage(content, type, time = null) {
        if (!time) {
            const now = new Date();
            time = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
        }
        
        const html = `
            <div class="chat-message ${type}">
                <div class="message-content">${content}</div>
                <span class="message-time">${time}</span>
            </div>
        `;
        messages.insertAdjacentHTML('beforeend', html);
        messages.scrollTop = messages.scrollHeight;
    }

    // Load suggestions
    function loadSuggestions() {
        fetch('/api/chatbot/suggestions')
            .then(res => res.json())
            .then(data => {
                if (data.suggestions && data.suggestions.length > 0) {
                    const list = suggestions.querySelector('.suggestions-list');
                    list.innerHTML = data.suggestions.map(s => 
                        `<button class="suggestion-chip" onclick="useSuggestion(this)">${s}</button>`
                    ).join('');
                    suggestions.style.display = 'block';
                }
            });
    }
});

// Use suggestion
function useSuggestion(btn) {
    document.getElementById('chatbot-input').value = btn.textContent;
    document.getElementById('chatbot-send').click();
}

// Draggable Widget
(function() {
    const widget = document.getElementById('chatbot-widget');
    let isDragging = false;
    let startX, startY, startLeft, startTop;
    
    // Get initial position from localStorage or use default
    const savedPos = localStorage.getItem('chatbot-position');
    if (savedPos) {
        const pos = JSON.parse(savedPos);
        widget.style.left = pos.left + 'px';
        widget.style.top = pos.top + 'px';
        widget.style.right = 'auto';
        widget.style.bottom = 'auto';
    }
    
    const toggleBtn = document.getElementById('chatbot-toggle');
    let dragThreshold = 5; // pixels to move before considering it a drag
    let hasDragged = false;
    
    toggleBtn.addEventListener('mousedown', function(e) {
        // Don't start drag if chat window is open
        if (document.getElementById('chatbot-window').classList.contains('active')) {
            return;
        }
        isDragging = true;
        hasDragged = false;
        widget.classList.add('dragging');
        startX = e.clientX;
        startY = e.clientY;
        const rect = widget.getBoundingClientRect();
        startLeft = rect.left;
        startTop = rect.top;
        e.preventDefault();
    });
    
    document.addEventListener('mousemove', function(e) {
        if (!isDragging) return;
        const deltaX = e.clientX - startX;
        const deltaY = e.clientY - startY;
        
        // Check if moved beyond threshold
        if (Math.abs(deltaX) > dragThreshold || Math.abs(deltaY) > dragThreshold) {
            hasDragged = true;
        }
        
        if (!hasDragged) return;
        
        let newLeft = startLeft + deltaX;
        let newTop = startTop + deltaY;
        
        // Keep within viewport
        newLeft = Math.max(0, Math.min(newLeft, window.innerWidth - 120));
        newTop = Math.max(0, Math.min(newTop, window.innerHeight - 120));
        
        widget.style.left = newLeft + 'px';
        widget.style.top = newTop + 'px';
        widget.style.right = 'auto';
        widget.style.bottom = 'auto';
    });
    
    document.addEventListener('mouseup', function() {
        if (isDragging) {
            isDragging = false;
            widget.classList.remove('dragging');
            
            if (hasDragged) {
                // Save position to localStorage
                localStorage.setItem('chatbot-position', JSON.stringify({
                    left: parseInt(widget.style.left),
                    top: parseInt(widget.style.top)
                }));
            } else {
                // Just a click, toggle chat window
                document.getElementById('chatbot-window').classList.toggle('active');
            }
        }
    });
    
    // Touch support for mobile
    toggleBtn.addEventListener('touchstart', function(e) {
        if (document.getElementById('chatbot-window').classList.contains('active')) {
            return;
        }
        isDragging = true;
        hasDragged = false;
        widget.classList.add('dragging');
        startX = e.touches[0].clientX; 
        startY = e.touches[0].clientY;
        const rect = widget.getBoundingClientRect();
        startLeft = rect.left;
        startTop = rect.top;
    }, { passive: true });
    
    document.addEventListener('touchmove', function(e) {
        if (!isDragging) return;
        const deltaX = e.touches[0].clientX - startX;
        const deltaY = e.touches[0].clientY - startY;
        
        if (Math.abs(deltaX) > dragThreshold || Math.abs(deltaY) > dragThreshold) {
            hasDragged = true;
        }
        
        if (!hasDragged) return;
        
        let newLeft = startLeft + deltaX;
        let newTop = startTop + deltaY;
        
        newLeft = Math.max(0, Math.min(newLeft, window.innerWidth - 120));
        newTop = Math.max(0, Math.min(newTop, window.innerHeight - 120));
        
        widget.style.left = newLeft + 'px';
        widget.style.top = newTop + 'px';
        widget.style.right = 'auto';
        widget.style.bottom = 'auto';
    }, { passive: true });
    
    document.addEventListener('touchend', function() {
        if (isDragging) {
            isDragging = false;
            widget.classList.remove('dragging');
            if (hasDragged) {
                localStorage.setItem('chatbot-position', JSON.stringify({
                    left: parseInt(widget.style.left),
                    top: parseInt(widget.style.top)
                }));
            } else {
                document.getElementById('chatbot-window').classList.toggle('active');
            }
        }
    });
})();
</script>
