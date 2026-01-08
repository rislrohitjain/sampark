<?php
// api_handler_with_callcener
// Increase execution time for Whisper/Llama processing
set_time_limit(300);
header("Content-Type: application/json; charset=UTF-8");

// --- CONFIGURATION ---
$db_host = "localhost"; $db_user = "admin"; $db_pass = "Admin@123"; $db_name = "sampark";
$ollama_host = "http://localhost:11434";
$chat_model = "llama3.2:1b";            
$embedding_model = "nomic-embed-text"; 

// --- PATHS (Adjust to your actual paths) ---
// Note: Ensure these paths match your local system exactly
$whisper_script = "C:\\Users\\Admin\\AppData\\Local\\Python\\pythoncore-3.14-64\\Scripts\\whisper.exe";
$edge_tts_script = "C:\\Users\\Admin\\AppData\\Local\\Python\\pythoncore-3.14-64\\Scripts\\edge-tts.exe";

// --- DATABASE CONNECTION ---
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
$conn->set_charset("utf8mb4");

// =================================================================
// STEP 1: HANDLE INPUT (TEXT OR VOICE)
// =================================================================
$input_text = "";
$is_voice_input = false;
$user_audio_db_path = NULL; // Path to save in DB
$language_pref = $_POST['lang'] ?? 'hindi';

// 2. PATH CONFIGURATION (CRITICAL)
// ---------------------------------------------------------
// FFmpeg Path: We assume C:\ffmpeg\bin based on your previous input
$ffmpeg_dir = "C:\\ffmpeg\\bin";

// Python Path: Validated from your debug test
$python_exe = "C:\\Users\\Admin\\AppData\\Local\\Python\\pythoncore-3.14-64\\python.exe";
// ---------------------------------------------------------


$uploadDir = __DIR__ . "/uploads/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

// Check if Audio File was uploaded
if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
    $is_voice_input = true;
    $fileName = uniqid("in_") . ".wav"; 
    $targetPath = $uploadDir . $fileName;
    $user_audio_db_path = "uploads/" . $fileName; // Save relative path

	
	
    if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $targetPath)) {
        // Run Whisper STT
        // $command = "\"$whisper_script\" \"$targetPath\" --model base --output_format txt --output_dir \"$uploadDir\" 2>&1";
		$command = "set PYTHONIOENCODING=utf-8 && set PATH=$ffmpeg_dir;%PATH% && cd /d \"$uploadDir\" && \"$python_exe\" -m whisper \"$fileName\" --model base --output_format txt --output_dir . 2>&1";
    
        shell_exec($command);
        
        $txtPath = $uploadDir . pathinfo($fileName, PATHINFO_FILENAME) . ".txt";
		// print_r($txtPath);die;
        if (file_exists($txtPath)) {
            $input_text = trim(file_get_contents($txtPath));
        }
    }
} else {
    $input_text = $_POST['user_query'] ?? '';
}

$input_text = trim($input_text);
if (empty($input_text)) {
    die(json_encode(["status" => "error", "message" => "No input provided."]));
}

// =================================================================
// STEP 2: VECTOR SEARCH (FIND CONTEXT & CATEGORY)
// =================================================================
$user_vector = getOllamaEmbedding($input_text, $ollama_host, $embedding_model);
$best_match_context = "General Inquiry";
$detected_category_name = "General"; // Default category
$max_score = -1;

if ($user_vector) {
    // We select name_en to help find the department for the agent
    $result = $conn->query("SELECT c.name_en, c.description, e.vector_data FROM sampark_categories c JOIN category_embeddings e ON c.id = e.category_id");
    while ($row = $result->fetch_assoc()) {
        $db_vector = json_decode($row['vector_data']);
        if (!is_array($db_vector)) continue;
        
        $score = cosineSimilarity($user_vector, $db_vector);
        if ($score > $max_score) {
            $max_score = $score;
            $best_match_context = $row['description'];
            // Simplify category name for matching (e.g., "Police & Law" -> "Police")
            $detected_category_name = explode(" ", $row['name_en'])[0]; 
        }
    }
}

// =================================================================
// STEP 3: CHECK IF USER WANTS AN AGENT OR AI ANSWER
// =================================================================
// Simple keyword detection for "Agent Handoff"
$agent_keywords = ["agent", "call center", "customer care", "talk to person", "insan", "baat karwani", "connect me"];
$is_agent_requested = false;
foreach ($agent_keywords as $kw) {
    if (stripos($input_text, $kw) !== false) {
        $is_agent_requested = true;
        break;
    }
}

$final_response = "";
$agent_info = null;

if ($is_agent_requested) {
    // --- STRATEGY: FIND AGENT IN DETECTED CATEGORY ---
    // If context was "Police", find a Police agent. Else find General.
    $stmt = $conn->prepare("SELECT agent_code, agent_name, department FROM call_center_agents WHERE (department LIKE ? OR department = 'General') AND status='Available' ORDER BY department DESC, RAND() LIMIT 1");
    $search_term = "%" . $detected_category_name . "%";
    $stmt->bind_param("s", $search_term);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $agent_info = $row;
        $final_response = "I am connecting you to " . $row['agent_name'] . " from the " . $row['department'] . " department. Their agent code is " . $row['agent_code'] . ". Please hold the line.";
    } else {
        $final_response = "All our agents are currently busy. Please leave a voice note or try again later.";
    }
} else {
    // --- STRATEGY: ASK LLAMA 3 (AI MODE) ---
    $system_instruction = "You are a Rajasthan 181 Assistant. 
    Context: $best_match_context. 
    User Question: '$input_text'. 
    Reply in $language_pref. Keep it very short (max 2 sentences).";
    
    $final_response = askLlama3($system_instruction, $ollama_host, $chat_model);
}

// =================================================================
// STEP 4: GENERATE AUDIO OUTPUT (TTS)
// =================================================================
$audio_url = "";
$output_audio_db_path = NULL;

if (!empty($final_response)) {
    $out_dir = __DIR__ . "/responses/";
    if (!is_dir($out_dir)) mkdir($out_dir, 0777, true);
    
    $out_filename = "out_" . time() . ".mp3";
    $out_path = $out_dir . $out_filename;
    $output_audio_db_path = "responses/" . $out_filename;

    // Use Edge-TTS
    // $voice = "hi-IN-MadhurNeural"; // Hindi Voice
	$voice = ($language_pref == 'english') ? "en-US-AriaNeural" : "hi-IN-MadhurNeural";
	
    $safe_text = escapeshellarg($final_response);
    $tts_cmd = "\"$edge_tts_script\" --text $safe_text --write-media \"$out_path\" --voice $voice";
    shell_exec($tts_cmd);
    
    $audio_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/" . $output_audio_db_path;
}

// =================================================================
// STEP 5: LOGGING (RECORD EVERYTHING TO DB)
// =================================================================
$log_stmt = $conn->prepare("INSERT INTO interaction_logs (user_input_text, input_audio_file, ai_response_text, output_audio_file, matched_category, assigned_agent_code) VALUES (?, ?, ?, ?, ?, ?)");
$agent_code_val = $agent_info ? $agent_info['agent_code'] : NULL;
$log_stmt->bind_param("ssssss", $input_text, $user_audio_db_path, $final_response, $output_audio_db_path, $detected_category_name, $agent_code_val);
$log_stmt->execute();

// =================================================================
// FINAL OUTPUT
// =================================================================
echo json_encode([
    "status" => "success",
    "input_text" => $input_text,
    "detected_category" => $detected_category_name,
    "response_text" => $final_response,
    "agent_details" => $agent_info, // Will be null if no agent requested
    "audio_url" => $audio_url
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
    curl_setopt($ch, CURLOPT_POSTFIELDS, 
	json_encode(
			[
			'model' => $model, 
			'prompt' => $prompt, 
			'stream' => false
			]
		)
	);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $res['response'] ?? "AI Error";
}

function cosineSimilarity($v1, $v2) {
    $dot = 0; $mA = 0; $mB = 0;
    foreach ($v1 as $i => $x) { $dot += $x * $v2[$i]; $mA += $x*$x; $mB += $v2[$i]*$v2[$i]; }
    return ($mA*$mB) == 0 ? 0 : $dot / (sqrt($mA) * sqrt($mB));
}
?>