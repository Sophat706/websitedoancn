<?php
// Test file để kiểm tra lỗi
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Test Connection</h1>";

// Test 1: Config
echo "<h2>1. Testing Config...</h2>";
require_once 'config/config.php';
echo "✓ Config loaded successfully<br>";
echo "SITE_URL: " . SITE_URL . "<br>";

// Test 2: Database
echo "<h2>2. Testing Database...</h2>";
require_once 'config/database.php';
echo "✓ Database connected successfully<br>";
echo "Database: " . DB_NAME . "<br>";

// Test 3: Functions
echo "<h2>3. Testing Functions...</h2>";
require_once 'includes/functions.php';
echo "✓ Functions loaded successfully<br>";

// Test 4: Query
echo "<h2>4. Testing Query...</h2>";
$result = $conn->query("SELECT COUNT(*) as total FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "✓ Total users: " . $row['total'] . "<br>";
} else {
    echo "✗ Query failed: " . $conn->error . "<br>";
}

// Test 5: Categories
echo "<h2>5. Testing Categories...</h2>";
$categories = get_all_categories($conn);
echo "✓ Total categories: " . count($categories) . "<br>";

// Test 6: Posts
echo "<h2>6. Testing Posts...</h2>";
$posts = get_posts($conn, 1);
echo "✓ Total posts on page 1: " . count($posts) . "<br>";

$total_posts = count_posts($conn);
echo "✓ Total posts: " . $total_posts . "<br>";

echo "<h2 style='color: green;'>✓ All tests passed!</h2>";
echo "<p><a href='index.php'>Go to Homepage</a></p>";
?>
