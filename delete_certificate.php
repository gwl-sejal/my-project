<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    
    // Delete the certificate
    $sql = "DELETE FROM certificates WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        echo "Certificate deleted successfully";
    } else {
        echo "Error deleting certificate: " . $conn->error;
    }
} else {
    echo "Invalid request";
}

$conn->close();
?>