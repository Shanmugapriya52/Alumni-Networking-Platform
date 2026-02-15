<?php
session_start();
$con = mysqli_connect("localhost","root","","alumni");
if(!$con){ die("DB Connection Error: ".mysqli_connect_error()); }
if(!isset($_SESSION['id'])){ header("Location: login.html"); exit(); }
$user_id = $_SESSION['id'];
if(isset($_GET['logout'])){ session_destroy(); header("Location: login.html"); exit(); }
$user = mysqli_fetch_assoc(mysqli_query($con,"SELECT * FROM user WHERE id='$user_id'"));
if(isset($_POST['create_group'])){
    $name = mysqli_real_escape_string($con,$_POST['group_name']);
    mysqli_query($con,"INSERT INTO groups (name, creator_id) VALUES ('$name','$user_id')");
}
if(isset($_POST['join_group'])){
    $group_id = $_POST['group_id'];
    mysqli_query($con,"INSERT IGNORE INTO group_members (group_id,user_id) VALUES ('$group_id','$user_id')");
}
if(isset($_POST['leave_group'])){
    $group_id = $_POST['group_id'];
    mysqli_query($con,"DELETE FROM group_members WHERE group_id='$group_id' AND user_id='$user_id'");
}
if(isset($_POST['group_post'])){
    $group_id = $_POST['group_id'];
    $content = mysqli_real_escape_string($con,$_POST['content']);
    mysqli_query($con,"INSERT INTO posts (user_id, content, group_id, created_at) VALUES ('$user_id','$content','$group_id', NOW())");
}
$all_groups = mysqli_query($con,"SELECT * FROM groups ORDER BY id DESC");
$user_groups = mysqli_query($con,"SELECT g.* FROM groups g JOIN group_members gm ON g.id=gm.group_id WHERE gm.user_id='$user_id'");
$group_posts = [];
while($ug = mysqli_fetch_assoc($user_groups)){
    $gid = $ug['id'];
    $posts_res = mysqli_query($con,"SELECT p.*, u.name FROM posts p JOIN user u ON p.user_id=u.id WHERE p.group_id='$gid' ORDER BY p.created_at DESC");
    $group_posts[$gid] = $posts_res;
}
mysqli_data_seek($user_groups, 0);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Groups - <?php echo htmlspecialchars($user['name']); ?></title>
    <style>
        body{
            font-family:'Segoe UI', sans-serif;
            background:url(img1.jpg);
            background-size:cover;
            margin:0; padding:0;
        }
        #header{
            background:#1a1a2e;
            color:white;
            padding:20px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }
        #logout-btn{
            color:white; background:#e94560; padding:10px 15px;
            border-radius:5px; text-decoration:none;
        }
        #container{ width:90%; max-width:900px; margin:20px auto; }
        .card{ background:white; padding:20px; margin:15px 0; border-radius:10px; box-shadow:0 3px 6px rgba(0,0,0,0.1); }
        h3{margin-top:0;}
        .group, .post{ display:flex; justify-content:space-between; padding:10px; border-bottom:1px solid #ddd; margin-bottom:5px; }
        button{ padding:6px 12px; background:#1a1a2e; color:white; border:none; border-radius:5px; cursor:pointer; }
        button:hover{ background:#162447; }
        input[type="text"], textarea{ padding:8px; width:90%; margin-bottom:10px; border-radius:5px; border:1px solid #ccc; }
        .instructions{ background:#ffe082; padding:15px; border-radius:8px; margin-bottom:15px; font-weight:bold; color:#333; }
        .post-box{ margin-bottom:10px; }
        .comment{margin-left:20px;font-size:14px;background:#f1f1f1;padding:5px;border-radius:5px;margin-top:5px;}
        form.inline{display:inline;}
    </style>
</head>
<body>
<div id="header">
    <h2>Groups - <?php echo htmlspecialchars($user['name']); ?></h2>
    <a id="logout-btn" href="?logout=1">🚪 Logout</a>
</div>

<div id="container">
    <!-- CATCHY INSTRUCTIONS -->
    <div class="card instructions">
        ✨ <strong>Welcome to Alumni Groups!</strong>
        <ul>
            <li>👥 Create or join groups to connect with classmates.</li>
            <li>📝 Post messages, share updates, and discuss in your groups.</li>
            <li>📌 Only group members can see group-specific posts.</li>
            <li>🚀 Stay engaged and expand your alumni network!</li>
        </ul>
    </div>
    <div class="card">
        <h3>Create New Group</h3>
        <form method="POST">
            <input type="text" name="group_name" placeholder="Group Name" required>
            <button type="submit" name="create_group">Create</button>
        </form>
    </div>
    <div class="card">
        <h3>👥 Your Groups</h3>
        <?php
        if($user_groups && mysqli_num_rows($user_groups)>0){
            while($g=mysqli_fetch_assoc($user_groups)){
                $creator_res = mysqli_fetch_assoc(mysqli_query($con,"SELECT name FROM user WHERE id='".$g['creator_id']."'"));
                $creator_name = $creator_res ? $creator_res['name'] : "Unknown";

                echo "<div class='group'>";
                echo "<div><strong>".$g['name']."</strong> <small>by ".$creator_name."</small></div>";
                echo "<form method='POST' class='inline'>
                        <input type='hidden' name='group_id' value='".$g['id']."'>
                        <button type='submit' name='leave_group'>Leave</button>
                      </form>";
                echo "</div>";
                echo "<div class='post-box'>
                        <form method='POST'>
                            <input type='hidden' name='group_id' value='".$g['id']."'>
                            <textarea name='content' placeholder='Post in ".$g['name']."' required></textarea>
                            <button type='submit' name='group_post'>Post</button>
                        </form>
                      </div>";
                if(isset($group_posts[$g['id']]) && mysqli_num_rows($group_posts[$g['id']])>0){
                    while($p = mysqli_fetch_assoc($group_posts[$g['id']])) {
                        $like_count = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) AS c FROM likes WHERE post_id='".$p['id']."'"))['c'];
                        $unlike_count = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) AS c FROM unlike WHERE post_id='".$p['id']."'"))['c'];

                        echo "<div class='post'><div><strong>".$p['name']."</strong>: ".$p['content']."<br><small>Posted on ".$p['created_at']."</small></div>";

                        echo "<form method='POST' class='inline'>
                                <input type='hidden' name='post_id' value='".$p['id']."'>
                                <button type='submit' name='like_post'>❤️ ".$like_count."</button>
                              </form>";
                        echo "<form method='POST' class='inline'>
                                <input type='hidden' name='post_id' value='".$p['id']."'>
                                <button type='submit' name='unlike_post'>💔 ".$unlike_count."</button>
                              </form>";

                        if($p['user_id']==$user_id){
                            echo "<form method='POST' class='inline'>
                                    <input type='hidden' name='post_id' value='".$p['id']."'>
                                    <button type='submit' name='delete_post'>🗑️ Delete</button>
                                  </form>";
                        }

                        $comments_res = mysqli_query($con,"SELECT c.*, u.name FROM comments c JOIN user u ON c.user_id=u.id WHERE c.post_id='".$p['id']."' ORDER BY c.created_at ASC");
                        if(mysqli_num_rows($comments_res)>0){
                            while($c = mysqli_fetch_assoc($comments_res)){
                                echo "<div class='comment'><strong>".$c['name']."</strong>: ".$c['comment']." <small>".$c['created_at']."</small>";
                                if($c['user_id']==$user_id){
                                    echo "<form method='POST' class='inline'>
                                            <input type='hidden' name='comment_id' value='".$c['id']."'>
                                            <button type='submit' name='delete_comment'>🗑️</button>
                                          </form>";
                                }
                                echo "</div>";
                            }
                        }

                        echo "<form method='POST'>
                                <input type='hidden' name='post_id' value='".$p['id']."'>
                                <input type='text' name='comment' placeholder='Add a comment'>
                                <button type='submit' name='comment_post'>Comment</button>
                              </form>";
                        echo "</div>";
                    }
                } else {
                    echo "<p>No posts in this group yet.</p>";
                }
            }
        } else {
            echo "<p>You have not joined any groups yet.</p>";
        }
        ?>
    </div>
    <div class="card">
        <h3>🌐 All Groups</h3>
        <?php
        if($all_groups && mysqli_num_rows($all_groups)>0){
            while($g=mysqli_fetch_assoc($all_groups)){
                $creator_res = mysqli_fetch_assoc(mysqli_query($con,"SELECT name FROM user WHERE id='".$g['creator_id']."'"));
                $creator_name = $creator_res ? $creator_res['name'] : "Unknown";

                echo "<div class='group'>";
                echo "<div><strong>".$g['name']."</strong> <small>by ".$creator_name."</small></div>";
                echo "<form method='POST'>
                        <input type='hidden' name='group_id' value='".$g['id']."'>
                        <button type='submit' name='join_group'>Join</button>
                      </form>";
                echo "</div>";
            }
        } else {
            echo "<p>No groups available.</p>";
        }
        ?>
    </div>
</div>
</body>
</html>
<?php mysqli_close($con); ?>
