<?php
session_start();
$con = mysqli_connect("localhost","root","","alumni");
if(!$con){
    die("DB Connection Error: ".mysqli_connect_error());
}

// ---------------- LOGIN CHECK ---------------- //
if(!isset($_SESSION['id']) || empty($_SESSION['id'])){
    $_SESSION['login_error'] = "❌ Please log in first.";
    header("Location: login.html");
    exit();
}
$user_id = $_SESSION['id'];

// ---------------- LOGOUT ---------------- //
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: login.html");
    exit();
}

// ---------------- FETCH USER ---------------- //
$res = mysqli_query($con,"SELECT * FROM user WHERE id='$user_id'");
if($res && mysqli_num_rows($res) > 0){
    $user = mysqli_fetch_assoc($res);
    $username = $user['name'] ?? '';
    $email = $user['email'] ?? '';
    $role = $user['role'] ?? '';
    $batch = $user['batch'] ?? '';
} else {
    session_destroy();
    $_SESSION['login_error'] = "❌ Invalid session. Please log in again.";
    header("Location: login.html");
    exit();
}

// ---------------- UPDATE PROFILE ---------------- //
if(isset($_POST['update_profile'])){
    $new_name = mysqli_real_escape_string($con,$_POST['name']);
    $new_email = mysqli_real_escape_string($con,$_POST['email']);
    $new_role = mysqli_real_escape_string($con,$_POST['role']);
    $new_batch = mysqli_real_escape_string($con,$_POST['batch']);

    mysqli_query($con,"UPDATE user SET name='$new_name', email='$new_email', role='$new_role', batch='$new_batch' WHERE id='$user_id'");
    header("Location: profile.php"); // refresh page
    exit();
}

// ---------------- POSTS ---------------- //
// Delete Post
if(isset($_POST['delete_post'])){
    $pid = $_POST['post_id'];
    mysqli_query($con,"DELETE FROM posts WHERE id='$pid' AND user_id='$user_id'");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($username); ?>'s Profile</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background:url(img1.jpg);
            margin: 0;
            padding: 0;
        }
        #header {
            background: linear-gradient(90deg, #1a1a2e, #162447);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        #header h2 { margin: 0; }
        #logout-btn {
            color: white;
            background: #e94560;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }
        #logout-btn:hover { background: #d6344a; }
        #container { width: 85%; max-width: 1000px; margin: 30px auto; }
        .card {
            background: white;
            padding: 25px;
            margin: 20px 0;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .card:hover { transform: translateY(-5px); }

        h3 { margin-top: 0; color: #162447; }

        input, button {
            font-size: 16px;
            border-radius: 8px;
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
        }
        button {
            padding: 12px 20px;
            background: #162447;
            color: white;
            border: none;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover { background: #1a1a2e; }

        /* Posts */
        .post {
            border-bottom: 1px solid #ddd;
            margin-bottom: 15px;
            padding-bottom: 10px;
        }
        .instructions li {
            margin-bottom: 12px;
            padding: 10px;
            background: #f7f9fc;
            border-left: 5px solid #162447;
            border-radius: 6px;
            transition: 0.2s;
        }
        .instructions li:hover { background: #e3e8f1; }
        .instructions a { color: #1a1a2e; font-weight: bold; text-decoration: underline; }
        .profile-info p {
            margin: 6px 0;
            color: #333;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div id="header">
        <div>
            <h2><?php echo htmlspecialchars($username); ?>'s Profile</h2>
        </div>
        <div>
            <a id="logout-btn" href="?logout=1">🚪 Logout</a>
        </div>
    </div>

    <div id="container">
        <div class="card">
            <h3>👤 Profile Information</h3>
            <div class="profile-info">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($username); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
                <p><strong>Role:</strong> <?php echo htmlspecialchars($role); ?></p>
                <p><strong>Batch:</strong> <?php echo htmlspecialchars($batch); ?></p>
            </div>
        </div>
        <div class="card">
            <h3>✏️ Update Profile</h3>
            <form method="POST">
                <input type="text" name="name" value="<?php echo htmlspecialchars($username); ?>" placeholder="Name" required>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="Email" required>
                <input type="text" name="role" value="<?php echo htmlspecialchars($role); ?>" placeholder="Role (e.g., Student/Alumni)" required>
                <input type="text" name="batch" value="<?php echo htmlspecialchars($batch); ?>" placeholder="Batch (e.g., 2021-2025)" required>
                <button type="submit" name="update_profile">Update Profile</button>
            </form>
        </div>
        <div class="card">
            <h3>📝 Your Posts</h3>
            <?php
            $posts = mysqli_query($con,"SELECT * FROM posts WHERE user_id='$user_id' ORDER BY id DESC");
            if($posts && mysqli_num_rows($posts) > 0){
                while($p=mysqli_fetch_assoc($posts)){
                    echo "<div class='post'>";
                    echo "<p>".htmlspecialchars($p['content'])."</p>";
                    echo "<small>Posted on: ".$p['created_at']."</small><br>";
                    echo "<form method='POST' style='margin-top:5px;'>
                            <input type='hidden' name='post_id' value='".$p['id']."'>
                            <button type='submit' name='delete_post'>🗑 Delete</button>
                          </form>";
                    echo "</div>";
                }
            } else {
                echo "<p>No posts yet.</p>";
            }
            ?>
        </div>
        <div class="card">
            <h3>💡 Quick Tips & Instructions</h3>
            <ul class="instructions">
                <li>🖊️ <strong>Update Your Profile:</strong> Edit <strong>Name</strong>, <strong>Email</strong>, <strong>Role</strong>, and <strong>Batch</strong> above and click <em>Update Profile</em> to save instantly.</li>
                <li>🗑️ <strong>Delete Posts:</strong> Click the <em>🗑 Delete</em> button under any post you want to remove. Deleted posts cannot be recovered!</li>
                <li>📌 <strong>Immediate Updates:</strong> All changes are applied instantly and reflected across your profile.</li>
                <li>🏠 <strong>Back to Dashboard:</strong> Click <a href="dashboard.php">Dashboard</a> to access posts, connections, messages, and notifications.</li>
                <li>💬 <strong>Engage:</strong> Keep your info updated, post interesting content, and connect with your alumni network for better opportunities.</li>
            </ul>
        </div>
    </div>

</body>
</html>
<?php mysqli_close($con); ?>
