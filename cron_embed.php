<?php
// DB Connection
$conn = new mysqli("localhost", "admin", "Admin@123", "sampark");

// Fetch pending items from queue
$result = $conn->query("SELECT q.id as queue_id, c.id as cat_id, c.name_en, c.description 
                        FROM embedding_queue q 
                        JOIN sampark_categories c ON q.category_id = c.id 
                        LIMIT 50000");
while ($row = $result->fetch_assoc()) {
    $textToEmbed = "Category: " . $row['name_en'] . ". Details: " . $row['description'];
    
    // Call Ollama API for Embeddings (nomic-embed-text or llama3)
    $vector = getOllamaEmbedding($textToEmbed);
	// print_r($vector);die;
    
    if ($vector) {
        // Save to Embedding Table
        $stmt = $conn->prepare("REPLACE INTO category_embeddings (category_id, vector_data) VALUES (?, ?)");
        $jsonVector = json_encode($vector);
        $stmt->bind_param("is", $row['cat_id'], $jsonVector);
        $stmt->execute();
        
        // Remove from Queue
        $conn->query("DELETE FROM embedding_queue WHERE id = " . $row['queue_id']);
        echo "Processed Category ID: " . $row['cat_id'] . "\n";
    }
}

function getOllamaEmbedding($text) {
    $url = 'http://localhost:11434/api/embeddings';
    $data = ['model' => 'nomic-embed-text', 'prompt' => $text]; // Or use 'nomic-embed-text' model for better results
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    $response = curl_exec($ch);
    curl_close($ch);
    
    $json = json_decode($response, true);
    return $json['embedding'] ?? null;
}
?>