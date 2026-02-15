<?php
session_start();
$con = mysqli_connect("localhost","root","","alumni");
if(!$con){
    die("DB Connection Error: ".mysqli_connect_error());
}
if(!isset($_SESSION['id']) || empty($_SESSION['id'])){
    $_SESSION['login_error'] = "❌ Invalid Email or Password. Please try again.";
    header("Location: login.html");
    exit();
}
$user_id = $_SESSION['id'];
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: login.html");
    exit();
}
$res = mysqli_query($con,"SELECT * FROM user WHERE id='$user_id'");
if($res && mysqli_num_rows($res) > 0){
    $user = mysqli_fetch_assoc($res);
    $username = $user['name'];
} else {
    session_destroy();
    $_SESSION['login_error'] = "❌ Invalid session. Please log in again.";
    header("Location: login.html");
    exit();
}
if(isset($_POST['new_post'])){
    $content = mysqli_real_escape_string($con,$_POST['content']);
    if(!empty($content)){
        mysqli_query($con,"INSERT INTO posts (user_id, content, created_at) VALUES ('$user_id','$content',NOW())");
    }
}

if(isset($_POST['delete_post'])){
    $pid = $_POST['post_id'];
    mysqli_query($con,"DELETE FROM posts WHERE id='$pid' AND user_id='$user_id'");
    mysqli_query($con,"DELETE FROM comments WHERE post_id='$pid'");
    mysqli_query($con,"DELETE FROM likes WHERE post_id='$pid'");
    mysqli_query($con,"DELETE FROM unlike WHERE post_id='$pid'");
}

if(isset($_POST['delete_comment'])){
    $cid = $_POST['comment_id'];
    mysqli_query($con,"DELETE FROM comments WHERE id='$cid' AND user_id='$user_id'");
}

if(isset($_POST['comment_post'])){
    $pid = $_POST['post_id'];
    $comment = mysqli_real_escape_string($con,$_POST['comment']);
    if(!empty($comment)){
        mysqli_query($con,"INSERT INTO comments (post_id,user_id,comment,created_at) VALUES ('$pid','$user_id','$comment',NOW())");
    }
}

if(isset($_POST['like_post'])){
    $pid = $_POST['post_id'];
    mysqli_query($con,"INSERT IGNORE INTO likes (post_id,user_id) VALUES ('$pid','$user_id')");
    mysqli_query($con,"DELETE FROM unlike WHERE post_id='$pid' AND user_id='$user_id'");
}

if(isset($_POST['unlike_post'])){
    $pid = $_POST['post_id'];
    mysqli_query($con,"INSERT IGNORE INTO unlike (post_id,user_id) VALUES ('$pid','$user_id')");
    mysqli_query($con,"DELETE FROM likes WHERE post_id='$pid' AND user_id='$user_id'");
}

if(isset($_POST['remove_unlike'])){
    $pid = $_POST['post_id'];
    mysqli_query($con,"DELETE FROM unlike WHERE post_id='$pid' AND user_id='$user_id'");
}
if(isset($_POST['send_request'])){
    $receiver_id = $_POST['receiver_id'];
    if($receiver_id != $user_id){
        $check = mysqli_query($con,"SELECT * FROM requests 
            WHERE (sender_id='$user_id' AND receiver_id='$receiver_id') 
            OR (sender_id='$receiver_id' AND receiver_id='$user_id')");
        if(mysqli_num_rows($check)==0){
            mysqli_query($con,"INSERT INTO requests (sender_id, receiver_id, status) VALUES ('$user_id','$receiver_id','pending')");
        }
    }
}

if(isset($_POST['accept_request'])){
    $rid = $_POST['request_id'];
    mysqli_query($con,"UPDATE requests SET status='accepted' WHERE id='$rid' AND receiver_id='$user_id'");
}

if(isset($_POST['reject_request'])){
    $rid = $_POST['request_id'];
    mysqli_query($con,"UPDATE requests SET status='rejected' WHERE id='$rid' AND receiver_id='$user_id'");
}
if(isset($_POST['send_message'])){
    $receiver_id = $_POST['receiver_id'];
    $msg = mysqli_real_escape_string($con,$_POST['message']);
    if(!empty($msg) && $receiver_id != $user_id){
        mysqli_query($con,"INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES ('$user_id','$receiver_id','$msg',NOW())");
    }
}
$search_results = [];
if(isset($_POST['search_user'])){
    $keyword = mysqli_real_escape_string($con,$_POST['search_keyword']);
    $res = mysqli_query($con,"SELECT * FROM user WHERE name LIKE '%$keyword%' AND id != '$user_id'");
    if($res && mysqli_num_rows($res)>0){
        while($row=mysqli_fetch_assoc($res)){
            $search_results[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Alumni Dashboard</title>
    <style>
        <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }

    body {
        margin: 0;
        padding: 0;
        background: url('img1.jpg') no-repeat center center fixed;
        background-size: cover;
        color: #333;
    }
    #header {
        background: rgba(0,31,77,0.9);
        color: white;
        padding: 20px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    }

    #header h2 {
        font-size: 28px;
        margin: 0;
        text-shadow: 1px 1px 4px rgba(0,0,0,0.7);
    }

    #header p {
        font-size: 14px;
        color: #f0f0f0;
    }

    #logout-btn {
        color: white;
        background: #e63946;
        padding: 10px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        transition: 0.3s ease;
    }

    #logout-btn:hover {
        background: #d62839;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }
    nav {
        background: rgba(255,255,255,0.95);
        padding: 12px 20px;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        margin-top: 10px;
        border-radius: 10px;
    }

    nav a {
        margin: 5px 12px;
        text-decoration: none;
        font-weight: 600;
        color: #001f4d;
        padding: 6px 12px;
        border-radius: 6px;
        transition: all 0.3s ease;
    }

    nav a:hover {
        background: #001f4d;
        color: white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    }
    #container {
        width: 90%;
        max-width: 1200px;
        margin: 20px auto;
    }
    .card {
        background: rgba(255,255,255,0.95);
        padding: 25px;
        margin: 20px 0;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 35px rgba(0,0,0,0.2);
    }
    .instructions {
        border-left: 5px solid #ffc107;
        background: rgba(255,250,230,0.95);
    }

    .instructions ul {
        margin-left: 20px;
        list-style: disc;
    }
    .post {
        border-bottom: 1px solid #ddd;
        padding-bottom: 12px;
        margin-bottom: 12px;
    }

    .post p {
        margin: 8px 0;
        font-size: 15px;
        line-height: 1.5;
    }

    .comment {
        margin-left: 20px;
        font-size: 14px;
        background: #f5f6fa;
        padding: 8px 10px;
        border-radius: 8px;
        margin-top: 5px;
        word-wrap: break-word;
    }
    input[type="text"], input[type="number"], textarea {
        width: 100%;
        padding: 12px;
        margin: 8px 0;
        border-radius: 10px;
        border: 1px solid #ccc;
        font-size: 14px;
        transition: all 0.3s ease;
    }

    input[type="text"]:focus, input[type="number"]:focus, textarea:focus {
        border-color: #001f4d;
        box-shadow: 0 0 8px rgba(0,31,77,0.3);
        outline: none;
    }

    button {
        padding: 10px 18px;
        margin: 3px 0;
        border: none;
        border-radius: 8px;
        background: #001f4d;
        color: white;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    button:hover {
        background: #003366;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    form.inline {
        display: inline-block;
        margin-right: 5px;
    }
    .chat-box {
        max-height: 250px;
        overflow-y: auto;
        border: 1px solid #ddd;
        padding: 12px;
        border-radius: 12px;
        background: #f8f9fa;
    }

    .chat-box p {
        margin: 6px 0;
        padding: 6px 10px;
        border-radius: 10px;
        max-width: 70%;
    }

    .chat-box p[style*="right"] {
        background: #001f4d;
        color: white;
        margin-left: auto;
    }

    .chat-box p[style*="left"] {
        background: #e0e0e0;
        margin-right: auto;
    }
    @media (max-width: 768px) {
        #header, nav, #container {
            width: 95%;
            margin: 10px auto;
        }
        .chat-box {
            max-height: 200px;
        }
    }

</style>

    </style>
</head>
<body>
    <div id="header">
        <div>
            <h2>Welcome, <?php echo htmlspecialchars($username); ?> 🎉</h2>
            <p>User ID: <?php echo $user_id; ?></p>
        </div>
        <div>
            <a id="logout-btn" href="?logout=1">🚪 Logout</a>
        </div>
    </div>

    <div id="container">
        <div class="card instructions">
            <h3>🛈 How to Use Dashboard</h3>
            <ul>
                <li>Search Users: Enter a name in the search box and click "Search". Connect or send a message directly.</li>
                <li>Create Post: Type your post content and click "Post" to share it with everyone.</li>
                <li>Like/Unlike Posts: Click ❤️ Like or 💔 Unlike. Remove unlikes if needed.</li>
                <li>Comment: Write a comment under a post and click "Comment". Delete your own comments using 🗑 Delete.</li>
                <li>Delete Post: You can delete your own posts using 🗑 Delete. This will also remove all comments and likes/unlikes on that post.</li>
                <li>Connection Requests: Accept or Reject incoming requests in "Connections" section.</li>
                <li>Messages: Enter a User ID and type your message to send. Messages appear in the chat box below.</li>
            </ul>
        </div>
        <nav>
            <a href="#search">🔍 Search</a>
            <a href="#posts">📝 Posts</a>
            <a href="#requests">🤝 Connections</a>
            <a href="#messages">💬 Messages</a>
            <a href="profile.php">👤 Profile</a>
             <a href="groups.php">🎓 Groups</a>
             <a href="events.php">🎉 Events</a> 

        </nav>
        <div id="search" class="card">
            <h3>Search Users</h3>
            <form method="POST">
                <input type="text" name="search_keyword" placeholder="Enter name to search..." required>
                <button type="submit" name="search_user">Search</button>
            </form>
            <?php
            if(!empty($search_results)){
                foreach($search_results as $u){
                    echo "<div class='post'>";
                    echo "<strong>".htmlspecialchars($u['name'])."</strong> (ID: ".$u['id'].")<br>";
                    echo "<form method='POST' class='inline'>
                            <input type='hidden' name='receiver_id' value='".$u['id']."'>
                            <button type='submit' name='send_request'>Connect</button>
                          </form>";
                    echo "<form method='POST' class='inline'>
                            <input type='hidden' name='receiver_id' value='".$u['id']."'>
                            <input type='text' name='message' placeholder='Type message...' required>
                            <button type='submit' name='send_message'>Send</button>
                          </form>";
                    echo "</div>";
                }
            } elseif(isset($_POST['search_user'])){
                echo "<p>No users found.</p>";
            }
            ?>
        </div>

        
        <div id="posts" class="card">
            <h3>Create Post</h3>
            <form method="POST">
                <textarea name="content" placeholder="Share something..." required></textarea>
                <button type="submit" name="new_post">Post</button>
            </form>
        </div>

       
        <div class="card">
            <h3>News Feed</h3>
            <?php
            $posts = mysqli_query($con,"SELECT posts.*, user.name FROM posts JOIN user ON posts.user_id=user.id ORDER BY posts.id DESC");
            if($posts && mysqli_num_rows($posts) > 0){
                while($p=mysqli_fetch_assoc($posts)){
                    echo "<div class='post'>";
                    echo "<strong>".htmlspecialchars($p['name'])."</strong> <small>(".$p['created_at'].")</small><br>";
                    echo "<p>".htmlspecialchars($p['content'])."</p>";

                    $like_count = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) as cnt FROM likes WHERE post_id='".$p['id']."'"))['cnt'];
                    $unlike_count = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) as cnt FROM unlike WHERE post_id='".$p['id']."'"))['cnt'];

                    $liked = mysqli_query($con,"SELECT * FROM likes WHERE post_id='".$p['id']."' AND user_id='$user_id'");
                    $unliked = mysqli_query($con,"SELECT * FROM unlike WHERE post_id='".$p['id']."' AND user_id='$user_id'");

                    echo "<form method='POST' class='inline'>
                            <input type='hidden' name='post_id' value='".$p['id']."'>";
                    if(mysqli_num_rows($liked)>0){
                        echo "<button type='submit' name='unlike_post'>💔 Unlike ($like_count)</button>";
                    } else {
                        echo "<button type='submit' name='like_post'>❤️ Like ($like_count)</button>";
                    }
                    echo "</form> ";

                    echo "<form method='POST' class='inline'>
                            <input type='hidden' name='post_id' value='".$p['id']."'>";
                    if(mysqli_num_rows($unliked)>0){
                        echo "<button type='submit' name='remove_unlike'>💖 Remove Unlike ($unlike_count)</button>";
                    } else {
                        echo "<button type='submit' name='unlike_post'>💔 Unlike ($unlike_count)</button>";
                    }
                    echo "</form>";

                    if($p['user_id']==$user_id){
                        echo "<form method='POST' class='inline'>
                                <input type='hidden' name='post_id' value='".$p['id']."'>
                                <button type='submit' name='delete_post'>🗑 Delete Post</button>
                              </form>";
                    }

                    $comments = mysqli_query($con,"SELECT comments.*, user.name FROM comments JOIN user ON comments.user_id=user.id WHERE post_id='".$p['id']."' ORDER BY comments.id ASC");
                    while($c=mysqli_fetch_assoc($comments)){
                        echo "<div class='comment'><b>".htmlspecialchars($c['name']).":</b> ".htmlspecialchars($c['comment']);
                        if($c['user_id']==$user_id){
                            echo "<form method='POST' class='inline'>
                                    <input type='hidden' name='comment_id' value='".$c['id']."'>
                                    <button type='submit' name='delete_comment'>🗑 Delete</button>
                                  </form>";
                        }
                        echo "</div>";
                    }

                    echo "<form method='POST'>
                            <input type='hidden' name='post_id' value='".$p['id']."'>
                            <input type='text' name='comment' placeholder='Write a comment...' required>
                            <button type='submit' name='comment_post'>Comment</button>
                          </form>";
                    echo "</div>";
                }
            } else {
                echo "<p>No posts yet.</p>";
            }
            ?>
        </div>
        <div id="requests" class="card">
            <h3>Connection Requests</h3>
            <?php
            $reqs = mysqli_query($con,"SELECT requests.*, user.name FROM requests JOIN user ON requests.sender_id=user.id WHERE receiver_id='$user_id' AND status='pending'");
            if($reqs && mysqli_num_rows($reqs)>0){
                while($r=mysqli_fetch_assoc($reqs)){
                    echo "<div>";
                    echo "<strong>".htmlspecialchars($r['name'])."</strong> wants to connect.<br>";
                    echo "<form method='POST'>
                            <input type='hidden' name='request_id' value='".$r['id']."'>
                            <button type='submit' name='accept_request'>✅ Accept</button>
                            <button type='submit' name='reject_request'>❌ Reject</button>
                          </form>";
                    echo "</div>";
                }
            } else {
                echo "<p>No new requests.</p>";
            }
            ?>
        </div>
        <div id="messages" class="card">
            <h3>Chat Messages</h3>
            <form method="POST">
                <input type="number" name="receiver_id" placeholder="Enter Receiver ID" required>
                <textarea name="message" placeholder="Type your message..." required></textarea>
                <button type="submit" name="send_message">Send</button>
            </form>
            <br>
            <div class="chat-box">
            <?php
            $msgs = mysqli_query($con,"SELECT messages.*, u1.name as sender_name, u2.name as receiver_name 
                                       FROM messages 
                                       JOIN user u1 ON messages.sender_id=u1.id 
                                       JOIN user u2 ON messages.receiver_id=u2.id 
                                       WHERE (sender_id='$user_id' OR receiver_id='$user_id')
                                       ORDER BY messages.id ASC");
            if($msgs && mysqli_num_rows($msgs)>0){
                while($m=mysqli_fetch_assoc($msgs)){
                    $align = $m['sender_id']==$user_id ? "right" : "left";
                    echo "<p style='text-align:$align'><b>".htmlspecialchars($m['sender_name']).":</b> ".htmlspecialchars($m['message'])."</p>";
                }
            } else {
                echo "<p>No messages yet.</p>";
            }
            ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($con); ?>
