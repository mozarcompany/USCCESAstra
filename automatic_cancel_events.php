<?php
// Function to mark events as cancelled after 10 days of date_end
function markEventsCancelled($conn) {
    // Calculate the date 10 days ago
    $tenDaysAgo = date('Y-m-d', strtotime('-10 days'));

    // Update events where date_end is at least 10 days ago and isCancelled is still 0
    $sql = "UPDATE tblevent SET IsCancelled = 1 WHERE date_end <= ? AND IsCancelled = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $tenDaysAgo);

    // Execute the update query
    if ($stmt->execute()) {
        return true; // Successfully marked events as cancelled
    } else {
        return false; // Failed to mark events as cancelled
    }
}
?>
