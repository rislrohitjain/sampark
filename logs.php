<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>System Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container-fluid mt-5">
    <h2><i class="bi bi-journal-text"></i> AI Interaction Logs</h2>
    <div class="table-responsive">
        <table class="table table-hover table-sm bg-white border">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>User Text</th>
                    <th>Input Audio</th>
                    <th>AI Response</th>
                    <th>Output Audio</th>
                    <th>Category</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM interaction_logs ORDER BY id DESC";
                $result = $conn->query($sql);
                while($row = $result->fetch_assoc()) {
                    $inAudio = $row['input_audio_file'] ? "<a href='{$row['input_audio_file']}' target='_blank'>Play</a>" : "-";
                    $outAudio = $row['output_audio_file'] ? "<a href='{$row['output_audio_file']}' target='_blank'>Play</a>" : "-";
                    echo "<tr>
                        <td>{$row['id']}</td>
                        <td>{$row['user_input_text']}</td>
                        <td>$inAudio</td>
                        <td>{$row['ai_response_text']}</td>
                        <td>$outAudio</td>
                        <td>{$row['matched_category']}</td>
                        <td>{$row['created_at']}</td>
                    </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
    <a href="index.php" class="btn btn-secondary">Back to Chat</a>
</div>
</body>
</html>