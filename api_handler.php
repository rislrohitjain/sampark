<?php
// api_handler.php - FINAL VERSION
// Solves: FFmpeg path issues, Unicode crashes, and Path finding

set_time_limit(300); // Allow 5 minutes for AI processing
header("Content-Type: application/json; charset=UTF-8");

// --- CONFIGURATION ---
$db_host = "localhost"; $db_user = "admin"; $db_pass = "Admin@123"; $db_name = "sampark";
$ollama_host = "http://localhost:11434";
$chat_model = "llama3.2:1b";           
$embedding_model = "nomic-embed-text"; 

// --- DATABASE CONNECTION ---
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) { die(json_encode(["status" => "error", "message" => "DB Error: " . $conn->connect_error])); }
$conn->set_charset("utf8mb4");

// =================================================================
// STEP 1: HANDLE INPUT (TEXT OR VOICE)
// =================================================================
$input_text = "";
$is_voice_input = false;
$language_pref = $_POST['lang'] ?? 'hindi';

// CHECK A: Is there an Audio File?
if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
    
    $is_voice_input = true;

    // 1. Setup Folders (Absolute Paths)
    $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $fileName = uniqid() . ".wav"; 
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
    
    if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $targetPath)) {
        die(json_encode(["status" => "error", "message" => "Failed to move uploaded file."]));
    }
    
    // 2. PATH CONFIGURATION (CRITICAL)
    // ---------------------------------------------------------
    // FFmpeg Path: We assume C:\ffmpeg\bin based on your previous input
    $ffmpeg_dir = "C:\\ffmpeg\\bin";
    
    // Python Path: Validated from your debug test
    $python_exe = "C:\\Users\\Admin\\AppData\\Local\\Python\\pythoncore-3.14-64\\python.exe";
    // ---------------------------------------------------------

    // 3. BUILD THE COMMAND
    // A. set PYTHONIOENCODING=utf-8  -> Fixes the 'charmap' crash for Hindi/Special chars
    // B. set PATH=...                -> Forces Windows to find ffmpeg.exe
    // C. cd /d ...                   -> Moves to upload folder to simplify file paths
    // D. python -m whisper           -> Runs whisper module safely
    
    $cmd = "set PYTHONIOENCODING=utf-8 && set PATH=$ffmpeg_dir;%PATH% && cd /d \"$uploadDir\" && \"$python_exe\" -m whisper \"$fileName\" --model base --output_format txt --output_dir . 2>&1";
    
    // 4. EXECUTE
    $output = shell_exec($cmd);
    
    // 5. GET RESULT
    $filenameNoExt = pathinfo($fileName, PATHINFO_FILENAME);
    $txtPath = $uploadDir . DIRECTORY_SEPARATOR . $filenameNoExt . ".txt";

    if (file_exists($txtPath)) {
        $input_text = trim(file_get_contents($txtPath));
    } else {
        // ERROR LOGGING
        die(json_encode([
            "status" => "error", 
            "message" => "Whisper failed to generate text.",
            "command_run" => $cmd,
            "whisper_output" => $output // READ THIS IF IT FAILS
        ]));
    }
}
// B. Fallback to Text Input
else {
    $input_text = $_POST['user_query'] ?? '';
}

$input_text = trim($input_text);
if (empty($input_text)) {
    die(json_encode(["status" => "error", "message" => "No input provided (Voice or Text)."]));
}

// =================================================================
// STEP 2: VECTOR SEARCH (RAG)
// =================================================================
$user_vector = getOllamaEmbedding($input_text, $ollama_host, $embedding_model);
$best_match_context = "No specific data found.";
$max_score = -1;

if ($user_vector) {
    $result = $conn->query("SELECT c.name_en, c.description, e.vector_data FROM sampark_categories c JOIN category_embeddings e ON c.id = e.category_id");
    while ($row = $result->fetch_assoc()) {
        $db_vector = json_decode($row['vector_data']);
        if (!is_array($db_vector)) continue;
        
        $score = cosineSimilarity($user_vector, $db_vector);
        if ($score > $max_score) {
            $max_score = $score;
            $best_match_context = "Scheme: " . $row['name_en'] . ". Rules: " . $row['description'];
        }
    }
}

// =================================================================
// STEP 3: GENERATE AI RESPONSE
// =================================================================
$system_instruction = "You are a Rajasthan 181 Assistant. 
Context: $best_match_context. 
User asked: '$input_text'. 
Reply in $language_pref. Keep it short (max 30 words).";

$final_answer = askLlama3($system_instruction, $ollama_host, $chat_model);

// =================================================================
// STEP 4: GENERATE AUDIO (TTS)
// =================================================================
$audio_url = "";
if (!empty($final_answer)) {
    $out_dir = __DIR__ . DIRECTORY_SEPARATOR . "responses";
    if (!is_dir($out_dir)) mkdir($out_dir, 0777, true);
    
    $out_filename = "out_" . time() . ".mp3";
    $out_path_abs = $out_dir . DIRECTORY_SEPARATOR . $out_filename;
    
    $voice = ($language_pref == 'english') ? "en-US-AriaNeural" : "hi-IN-MadhurNeural";
    
    // Clean text for command line (Remove emojis/weird chars that crash CMD)
    $safe_text = preg_replace('/[^\p{L}\p{N}\s\.,\?]/u', '', $final_answer); 
    
    // TTS COMMAND
    // We reuse the Python executable path and set encoding
    $tts_cmd = "set PYTHONIOENCODING=utf-8 && \"$python_exe\" -m edge_tts --text \"$safe_text\" --write-media \"$out_path_abs\" --voice $voice 2>&1";
    
    shell_exec($tts_cmd);
    
    // Calculate URL
    $baseUrl = "http://" . $_SERVER['HTTP_HOST'] . str_replace(basename($_SERVER['PHP_SELF']), "", $_SERVER['PHP_SELF']);
    $audio_url = $baseUrl . "responses/" . $out_filename;
}

// =================================================================
// FINAL OUTPUT
// =================================================================
echo json_encode([
    "status" => "success",
    "input_type" => $is_voice_input ? "voice" : "text",
    "transcribed_text" => $input_text,
    "response_text" => $final_answer,
    "response_audio_url" => $audio_url,
    "db_score" => round($max_score, 4)
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);


// -----------------------------------------------------------------
// FUNCTIONS
// -----------------------------------------------------------------
function getOllamaEmbedding($text, $host, $model) {
    $ch = curl_init($host . '/api/embeddings');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['model' => $model, 'prompt' => $text]));
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res['embedding'] ?? null;
}

function askLlama3($prompt, $host, $model) {
    $ch = curl_init($host . '/api/generate');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['model' => $model, 'prompt' => $prompt, 'stream' => false]));
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res['response'] ?? "AI Error.";
}

function cosineSimilarity($v1, $v2) {
    if (!is_array($v1) || !is_array($v2)) return 0;
    $dot = 0; $mA = 0; $mB = 0;
    foreach ($v1 as $i => $x) { 
        if (!isset($v2[$i])) continue;
        $dot += $x * $v2[$i]; $mA += $x*$x; $mB += $v2[$i]*$v2[$i]; 
    }
    return ($mA*$mB) == 0 ? 0 : $dot / (sqrt($mA) * sqrt($mB));
}
?>