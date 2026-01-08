<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Agent Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2><i class="bi bi-headset"></i> Call Center Agents Status</h2>
    <table class="table table-striped table-bordered bg-white">
        <thead class="table-dark">
            <tr>
                <th>Agent Code</th>
                <th>Name</th>
                <th>Department</th>
                <th>Status</th>
                <th>Contact</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT * FROM call_center_agents";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $badge = ($row['status']=='Available')?'success':(($row['status']=='Busy')?'warning':'secondary');
                    echo "<tr>
                        <td>{$row['agent_code']}</td>
                        <td>{$row['agent_name']}</td>
                        <td>{$row['department']}</td>
                        <td><span class='badge bg-$badge'>{$row['status']}</span></td>
                        <td>{$row['phone_number']}</td>
                    </tr>";
                }
            } else { echo "<tr><td colspan='5'>No agents found</td></tr>"; }
            ?>
        </tbody>
    </table>
    <a href="index.php" class="btn btn-secondary">Back to Chat</a>
</div>
</body>
</html>