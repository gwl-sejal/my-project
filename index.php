<?php
include 'db.php';

// Fetch recent certificates from database
$sql = "SELECT * FROM certificates ORDER BY issued_date DESC LIMIT 10";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Certificate Dashboard</title>
  <link rel="stylesheet" href="style.css">
  <style>
    /* Add styles for delete button */
    .delete-btn {
      color: #ff4444;
      text-decoration: none;
      margin-left: 10px;
    }
    .delete-btn:hover {
      text-decoration: underline;
    }
    .action-buttons {
      display: flex;
      gap: 10px;
    }
  </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="breadcrumb">
                Home / View Certificate
            </div>
            <div class="">
                USER : Vaibhav Jar
            </div>
            
            <div class="page-title">Certificate Dashboard</div>
        </div>

        <div class="dashboard-cards">
            <div class="card create-certificate" onclick="window.location.href='create_certificate.php'">
                <div class="card-icon">📄</div>
                <div class="card-title">Create New Certificate</div>
                <div class="card-description">Generate a new PUC certificate for a vehicle</div>
            </div>
            
            <div class="card recent-certificates" onclick="window.location.href='view_certificate.php'">
                <div class="card-icon">📊</div>
                <div class="card-title">Recent Certificates</div>
                <div class="card-description">View recently created PUC certificates</div>
            </div>
        </div>

        <div class="certificates-table">
            <div class="table-header">
                <div class="section-title">View Certificate Table</div>
                <div class="filters">
                    <input type="text" class="filter-input" placeholder="Type to filter..." id="searchInput">
                    <select class="show-select" id="rowCount">
                        <option value="10">Show: 10</option>
                        <option value="25">Show: 25</option>
                        <option value="50">Show: 50</option>
                        <option value="100">Show: 100</option>
                    </select>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>S.no</th>
                        <th>Invoice No</th>
                        <th>Certificate Serial No</th>
                        <th>Vehicle No</th>
                        <th>Department Copy</th>
                        <th>Created Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="certificatesTable">
                    <?php if ($result->num_rows > 0): ?>
                        <?php $counter = 1; ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $counter; ?></td>
                                <td><?php echo htmlspecialchars($row['invoice_no'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['certificate_serial_no'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['vehicle_number'] ?? ''); ?></td>
                                <td>
                                    <a href="generate_certificate.php?id=<?php echo $row['id'] ?? ''; ?>" class="print-btn" target="_blank">Print</a>
                                </td>
                                <td><?php echo htmlspecialchars($row['created_date'] ?? ''); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_certificate.php?id=<?php echo $row['id'] ?? ''; ?>" class="action-btn">EDIT</a>
                                        <a href="#" class="delete-btn" onclick="deleteCertificate(<?php echo $row['id'] ?? ''; ?>)">🗑️ DELETE</a>
                                    </div>
                                </td>
                            </tr>
                            <?php $counter++; ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="no-data">No certificates found. <a href="create_certificate.php">Create your first certificate</a></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Simple filtering functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#certificatesTable tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });

        // Row count functionality
        document.getElementById('rowCount').addEventListener('change', function() {
            // This would typically reload the page with new limit or use AJAX
            alert('Show ' + this.value + ' rows - This would reload the data');
        });

        // Delete certificate function
        function deleteCertificate(id) {
            if (confirm('Are you sure you want to delete this certificate? This action cannot be undone.')) {
                // Create AJAX request to delete the certificate
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'delete_certificate.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        alert('Certificate deleted successfully!');
                        // Reload the page to reflect changes
                        location.reload();
                    } else {
                        alert('Error deleting certificate. Please try again.');
                    }
                };
                xhr.send('id=' + id);
            }
        }

        // Add click event to the create certificate card
        document.querySelector('.create-certificate').addEventListener('click', function() {
            window.location.href = 'create_certificate.php';
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>