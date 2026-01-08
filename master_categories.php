<?php 
include 'db.php'; 

// Handle Insert
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_cat'])){
    $en = $_POST['name_en']; $hi = $_POST['name_hi']; $desc = $_POST['description'];
    $stmt = $conn->prepare("INSERT INTO sampark_categories (name_en, name_hi, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $en, $hi, $desc);
    $stmt->execute();
    header("Location: master_categories.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Master Categories</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="bi bi-database"></i> Master Categories</h2>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">Add New</button>
    </div>
    
    <table class="table table-bordered bg-white">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name (English)</th>
                <th>Name (Hindi)</th>
                <th>Description</th>
                <th>Embedding</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT * FROM sampark_categories ORDER BY id DESC";
            $res = $conn->query($sql);
            while($row = $res->fetch_assoc()){
                $status = ($row['embedding_status'] == 'pending') ? '<span class="badge bg-warning">Pending</span>' : '<span class="badge bg-success">Active</span>';
                echo "<tr>
                    <td>{$row['id']}</td>
                    <td>{$row['name_en']}</td>
                    <td>{$row['name_hi']}</td>
                    <td>{$row['description']}</td>
                    <td>$status</td>
                </tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title">Add Category</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="text" name="name_en" class="form-control mb-2" placeholder="Name (English)" required>
        <input type="text" name="name_hi" class="form-control mb-2" placeholder="Name (Hindi)" required>
        <textarea name="description" class="form-control" placeholder="Description / Rules" required></textarea>
      </div>
      <div class="modal-footer">
        <button type="submit" name="add_cat" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>