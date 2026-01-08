<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rohit's AI Model</title>
	<link rel="icon" type="image/png" href="https://cdn-icons-png.flaticon.com/512/3703/3703377.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #e65100; /* Rajasthan Orange */
            --primary-gradient: linear-gradient(135deg, #ff6f00, #d84315);
            --bg-color: #f4f6f9;
            --chat-bg: #ffffff;
            --user-bubble: #e65100;
            --ai-bubble: #f8f9fa;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Poppins', sans-serif;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* --- Navbar --- */
        .navbar {
            background: var(--primary-gradient);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .navbar-brand { font-weight: 600; font-size: 1.2rem; }

        /* --- Chat Container --- */
        .main-container {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 20px 10px;
            overflow: hidden;
        }

        .chat-card {
            width: 100%;
            max-width: 600px;
            background: var(--chat-bg);
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        /* --- Header --- */
        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .chat-header h5 { margin: 0; color: #333; font-weight: 600; font-size: 1rem; }
        .status-dot {
            height: 10px; width: 10px;
            background-color: #2ecc71;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        /* --- Chat Box --- */
        .chat-box {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background-image: radial-gradient(#e0e0e0 1px, transparent 1px);
            background-size: 20px 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            scroll-behavior: smooth;
        }

        .message {
            display: flex;
            flex-direction: column;
            max-width: 85%;
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.user { align-self: flex-end; align-items: flex-end; }
        .message.ai { align-self: flex-start; align-items: flex-start; }

        .bubble {
            padding: 12px 18px;
            border-radius: 18px;
            font-size: 0.95rem;
            line-height: 1.5;
            position: relative;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .user .bubble { background: var(--user-bubble); color: white; border-bottom-right-radius: 4px; }
        .ai .bubble { background: var(--ai-bubble); color: #333; border-bottom-left-radius: 4px; border: 1px solid #eee; }

        .timestamp { font-size: 0.7rem; color: #999; margin-top: 4px; padding: 0 5px; }

        /* --- CUSTOM AUDIO PLAYER STYLES --- */
        .custom-player {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #fff;
            padding: 6px 12px;
            border-radius: 30px;
            margin-top: 8px;
            border: 1px solid #ddd;
            width: fit-content;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .player-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-play-pause {
            background-color: var(--primary-color);
            color: white;
        }
        .btn-play-pause:hover { background-color: #d84315; transform: scale(1.05); }
        
        .btn-stop {
            background-color: #f1f3f4;
            color: #555;
        }
        .btn-stop:hover { background-color: #e0e0e0; color: #333; }

        .player-text {
            font-size: 0.75rem;
            color: #666;
            font-weight: 500;
            min-width: 60px;
        }

        /* --- Input Area --- */
        .input-area { padding: 15px; background: white; border-top: 1px solid #eee; }
        .input-wrapper {
            display: flex; align-items: center; gap: 10px; background: #f8f9fa;
            padding: 8px; border-radius: 30px; border: 1px solid #e0e0e0;
            transition: border-color 0.2s;
        }
        .input-wrapper:focus-within { border-color: var(--primary-color); background: #fff; box-shadow: 0 0 0 3px rgba(230, 81, 0, 0.1); }
        #textInput { border: none; background: transparent; flex: 1; padding: 8px 15px; outline: none; }

        .btn-mic {
            width: 45px; height: 45px; border-radius: 50%; border: none; background: #fff;
            color: #555; box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: all 0.2s;
            display: flex; align-items: center; justify-content: center;
        }
        .btn-mic:hover { background: #f1f1f1; }
        .btn-mic.recording { background: #ff3b30; color: white; animation: pulse-red 1.5s infinite; }
        
        @keyframes pulse-red {
            0% { box-shadow: 0 0 0 0 rgba(255, 59, 48, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(255, 59, 48, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 59, 48, 0); }
        }

        .btn-send {
            width: 45px; height: 45px; border-radius: 50%; border: none;
            background: var(--primary-gradient); color: white;
            display: flex; align-items: center; justify-content: center;
            transition: transform 0.1s;
        }
        .btn-send:active { transform: scale(0.95); }

        /* --- Recording Overlay --- */
        .recording-overlay {
            position: absolute; bottom: 80px; left: 50%; transform: translateX(-50%);
            background: rgba(0,0,0,0.8); color: white; padding: 8px 20px;
            border-radius: 20px; font-size: 0.85rem; display: none; align-items: center; gap: 10px; z-index: 100;
        }
        .wave { display: inline-block; width: 3px; height: 15px; background: white; animation: wave 1s infinite; }
        .wave:nth-child(2) { animation-delay: 0.1s; }
        .wave:nth-child(3) { animation-delay: 0.2s; }
        @keyframes wave { 0%, 100% { height: 5px; } 50% { height: 15px; } }

    </style>
</head>
<body>

<nav class="navbar navbar-dark">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="#">
       <i class="bi bi-bank2"></i> Rajasthan Sampark 181
    </a>
    <div class="">
		<select class="btn btn-sm btn-outline-light dropdown-toggle">
			<option value="Hindi" class="dropdown-item active-lang" selected>Hindi</option>
			<option class="dropdown-item"  value="English">English</option>
			<option class="dropdown-item"  value="Marwari">Marwari</option>
		</select>
        
        <input type="hidden" id="langSelect" value="hindi">
    </div>
  </div>
</nav>

<div class="main-container">
    <div class="chat-card">
        
        <div class="chat-header">
            <div>
                <h5>Virtual Sahayak (Rohit's AI Agent)</h5>
                <small class="text-muted"><span class="status-dot"></span>Online</small>
            </div>
            <button class="btn btn-sm btn-light text-muted" onclick="location.reload()"><i class="bi bi-arrow-clockwise"></i> Clear</button>
        </div>

        <div class="chat-box" id="chatBox">
            <div class="message ai">
				<div class="bubble">
					<strong>नमस्ते! 🙏</strong><br>
					राजस्थान संपर्क 181 में आपका स्वागत है। <br>
					आप सरकारी योजनाओं (जैसे जन आधार), पानी, बिजली की समस्याओं या पुलिस सहायता के बारे में पूछ सकते हैं।
				</div>
				<div class="timestamp">अभी</div>
			</div>
		</div>
        
        <div class="recording-overlay" id="recordingOverlay">
            <span class="wave"></span><span class="wave"></span><span class="wave"></span>
            Listening...
        </div>

        <div class="input-area">
            <div class="d-flex align-items-center gap-2">
                <button id="recordBtn" class="btn-mic" title="Click to Speak">
                    <i class="bi bi-mic-fill fs-5"></i>
                </button>
                
                <div class="input-wrapper flex-grow-1">
                    <input type="text" id="textInput" placeholder="Type your query..." autocomplete="off">
                </div>

                <button id="sendBtn" class="btn-send">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
            <div class="text-center mt-2">
                <small class="text-muted" style="font-size: 0.7rem;">Powered by Rohit's AI Model : Double Check</small>
            </div>
        </div>
    </div>
</div>

<script>
    const chatBox = document.getElementById('chatBox');
    const textInput = document.getElementById('textInput');
    const sendBtn = document.getElementById('sendBtn');
    const recordBtn = document.getElementById('recordBtn');
    const recordingOverlay = document.getElementById('recordingOverlay');
    
    // Global Audio State
    let currentAudio = null;
    let currentPlayBtn = null;
    
    // --- Language Selection ---
    document.querySelectorAll('.dropdown-item').forEach(item => {
        item.addEventListener('click', (e) => {
            e.preventDefault();
            document.getElementById('langSelect').value = e.target.getAttribute('data-val');
            document.querySelectorAll('.dropdown-item').forEach(l => l.classList.remove('active', 'bg-light'));
            e.target.classList.add('active', 'bg-light');
        });
    });

    // --- 1. Send Text ---
    sendBtn.addEventListener('click', () => {
        const text = textInput.value.trim();
        if(!text) return;
        addMessage('user', text);
        textInput.value = '';
        sendDataToBackend({ user_query: text });
    });

    textInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendBtn.click();
    });

    // --- 2. Voice Recording ---
    let mediaRecorder;
    let audioChunks = [];
    let isRecording = false;

    recordBtn.addEventListener('click', async () => {
        if (!isRecording) {
            startRecording();
        } else {
            stopRecording();
        }
    });

    async function startRecording() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            let options = { mimeType: 'audio/webm' };
            if (!MediaRecorder.isTypeSupported('audio/webm')) options = { mimeType: 'audio/mp4' };

            mediaRecorder = new MediaRecorder(stream, options);
            mediaRecorder.start();
            
            isRecording = true;
            recordBtn.classList.add('recording');
            recordingOverlay.style.display = 'flex';
            audioChunks = [];

            mediaRecorder.addEventListener("dataavailable", event => {
                if(event.data.size > 0) audioChunks.push(event.data);
            });

            mediaRecorder.addEventListener("stop", () => {
                const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                const file = new File([audioBlob], "voice_input.webm", { type: "audio/webm" });
                
                // Show "Transcribing..." bubble
                const tempId = addMessage('user', '<em><span class="spinner-border spinner-border-sm"></span> Transcribing & Processing audio...</em>');
                
                const formData = new FormData();
                formData.append("audio_file", file);
                sendDataToBackend(formData, true, tempId);
                stream.getTracks().forEach(track => track.stop());
            });

        } catch (err) {
            alert("Microphone Access Denied.");
        }
    }

    function stopRecording() {
        if(mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
        isRecording = false;
        recordBtn.classList.remove('recording');
        recordingOverlay.style.display = 'none';
    }

    // --- 3. Backend Communication ---
    async function sendDataToBackend(data, isFile = false, tempMessageId = null) {
        let loadingId = null;
        if(!tempMessageId) loadingId = addMessage('ai', '<span class="spinner-grow spinner-grow-sm"></span> Thinking...');

        const formData = isFile ? data : new FormData();
        if(!isFile) formData.append('user_query', data.user_query);
        formData.append('lang', document.getElementById('langSelect').value);

        try {
            const response = await fetch('api_handler_with_callcener.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if(tempMessageId && result.status === 'success' && result.input_type === 'voice') {
                const tempBubble = document.getElementById(tempMessageId);
                if(tempBubble) tempBubble.innerHTML = "🎤 " + result.transcribed_text;
            } else if (tempMessageId) {
                 const tempBubble = document.getElementById(tempMessageId);
                 if(tempBubble) tempBubble.innerHTML = "❌ Audio Failed";
            }

            if(loadingId) {
                const loader = document.getElementById(loadingId);
                if(loader) loader.closest('.message').remove();
            }

            if (result.status === 'success') {
				// return false;
                addMessage('ai', result.response_text, result.audio_url);
				if(result.agent_details.agent_code) {
                    addMessage('ai', ("Call Center Agent Details : " + result.agent_details.agent_code + " " +  " " + result.agent_details.agent_name + " " + result.agent_details.department));
                }
                // Auto-play the audio response
                if(result.audio_url) {
                    const uniqueId = 'btn-play-' + (Date.now()); 
                    // Small delay to ensure DOM is ready
                    setTimeout(() => {
                        // We find the last added play button and trigger it
                         // Implementation optional: toggleAudio(result.audio_url, uniqueId);
                    }, 500);
                }
				
				
            } else {
                addMessage('ai', "⚠️ Error: " + result.message);
            }

        } catch (error) {
            if(loadingId) document.getElementById(loadingId).innerText = "Server Error";
        }
    }

    // --- 4. CUSTOM AUDIO CONTROLLER ---
    function toggleAudio(url, btnId) {
        const btn = document.getElementById(btnId);
        const icon = btn.querySelector('i');
        const textSpan = btn.parentElement.querySelector('.player-text');

        // Case 1: Clicked Play on a NEW audio while another is playing
        if (currentAudio && currentPlayBtn !== btn) {
            currentAudio.pause();
            currentAudio.currentTime = 0; // Reset previous
            resetBtnIcon(currentPlayBtn); // Reset previous icon
        }

        // Case 2: Toggle Play/Pause on SAME audio
        if (currentAudio && currentPlayBtn === btn) {
            if (currentAudio.paused) {
                currentAudio.play();
                icon.className = 'bi bi-pause-fill';
                textSpan.innerText = 'Playing';
            } else {
                currentAudio.pause();
                icon.className = 'bi bi-play-fill';
                textSpan.innerText = 'Paused';
            }
            return;
        }

        // Case 3: Start NEW Audio
        // Add timestamp to prevent caching
        const safeUrl = url + "?t=" + new Date().getTime();
        currentAudio = new Audio(safeUrl);
        currentPlayBtn = btn;
        
        currentAudio.play();
        icon.className = 'bi bi-pause-fill';
        textSpan.innerText = 'Playing';

        // When audio ends
        currentAudio.onended = function() {
            resetBtnIcon(btn);
            currentAudio = null;
            currentPlayBtn = null;
        };
    }

    function stopCurrentAudio(btnId) {
        // Only stop if this specific player is active or we want global stop
        if (currentAudio) {
            currentAudio.pause();
            currentAudio.currentTime = 0;
            if(currentPlayBtn) resetBtnIcon(currentPlayBtn);
            currentAudio = null;
            currentPlayBtn = null;
        }
    }

    function resetBtnIcon(btn) {
        if(btn) {
            const icon = btn.querySelector('i');
            icon.className = 'bi bi-play-fill';
            const textSpan = btn.parentElement.querySelector('.player-text');
            if(textSpan) textSpan.innerText = 'Listen';
        }
    }

    // --- UI Helpers ---
    function addMessage(sender, text, audioUrl = null) {
        const div = document.createElement('div');
        div.className = `message ${sender}`;
        const bubbleId = 'msg-' + Date.now();
        const btnId = 'btn-play-' + Date.now();
        
        let content = `<div class="bubble" id="${bubbleId}">${text}</div>`;
        
        // CUSTOM AUDIO PLAYER HTML
        if (audioUrl) {
            content += `
            <div class="custom-player">
                <button id="${btnId}" class="player-btn btn-play-pause" onclick="toggleAudio('${audioUrl}', '${btnId}')">
                    <i class="bi bi-play-fill fs-5"></i>
                </button>
                <button class="player-btn btn-stop" onclick="stopCurrentAudio('${btnId}')">
                    <i class="bi bi-stop-fill fs-5"></i>
                </button>
                <span class="player-text">Listen</span>
            </div>`;
        }
        
        const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        content += `<div class="timestamp">${time}</div>`;

        div.innerHTML = content;
        chatBox.appendChild(div);
        setTimeout(() => { chatBox.scrollTop = chatBox.scrollHeight; }, 100);

        return bubbleId;
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>