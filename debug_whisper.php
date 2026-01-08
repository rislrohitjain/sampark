<?php
// debug_whisper.php
header("Content-Type: text/html");
ini_set('display_errors', 1);

echo "<h2>🕵️ Rajasthan AI - Debug Console</h2>";

// 1. DEFINE PATHS (As we think they are)
// ----------------------------------------------------------------
$ffmpeg_dir  = "C:\\ffmpeg\\bin";
$python_exe  = "C:\\Users\\Admin\\AppData\\Local\\Python\\pythoncore-3.14-64\\python.exe";
$whisper_exe = "C:\\Users\\Admin\\AppData\\Local\\Python\\pythoncore-3.14-64\\Scripts\\whisper.exe";
// ----------------------------------------------------------------

// FUNCTION TO TEST A COMMAND
function run_test($name, $cmd) {
    echo "<h3>Testing: $name</h3>";
    echo "<strong>Command:</strong> <code>$cmd</code><br><br>";
    
    // Run command and capture BOTH Output (1) and Errors (2)
    $output = shell_exec("$cmd 2>&1");
    
    if ($output) {
        echo "<pre style='background:#f0f0f0; padding:10px; border:1px solid #ccc;'>" . htmlspecialchars($output) . "</pre>";
    } else {
        echo "<div style='color:red; font-weight:bold;'>❌ No Output (Command Failed completely or Path is wrong)</div>";
    }
    echo "<hr>";
}

// TEST 1: Can PHP see FFmpeg?
// We set the path manually in the command to be safe
run_test("FFmpeg Version", "set PATH=%PATH%;$ffmpeg_dir && ffmpeg -version");

// TEST 2: Can PHP see Python?
run_test("Python Version", "\"$python_exe\" --version");

// TEST 3: Can Python see the Whisper module?
// We use 'python -m whisper' which is safer than using the exe directly
run_test("Whisper Help (via Python Module)", "set PATH=%PATH%;$ffmpeg_dir && \"$python_exe\" -m whisper --help");

?>