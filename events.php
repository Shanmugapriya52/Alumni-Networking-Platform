<?php
session_start();
$con = mysqli_connect("localhost","root","","alumni");
if(!$con){ die("DB Connection Error: ".mysqli_connect_error()); }

if(!isset($_SESSION['id'])){ header("Location: login.html"); exit(); }
$user_id = $_SESSION['id'];
if(isset($_GET['logout'])){ session_destroy(); header("Location: login.html"); exit(); }
$user = mysqli_fetch_assoc(mysqli_query($con,"SELECT * FROM user WHERE id='$user_id'"));
if(isset($_POST['create_event'])){
    $title = mysqli_real_escape_string($con,$_POST['title']);
    $date = $_POST['event_date'];
    $location = mysqli_real_escape_string($con,$_POST['location']); 
    $desc = mysqli_real_escape_string($con,$_POST['description']);
    mysqli_query($con,"INSERT INTO events (title,event_date,creator_id,description,location) 
                      VALUES ('$title','$date','$user_id','$desc','$location')");
}
if(isset($_POST['attend_event'])){
    $event_id = $_POST['event_id'];
    $joined_at = date('Y-m-d H:i:s');
    mysqli_query($con,"INSERT IGNORE INTO event_attendees (event_id,user_id,joined_at) 
                      VALUES ('$event_id','$user_id','$joined_at')");
}
if(isset($_POST['cancel_attendance'])){
    $event_id = $_POST['event_id'];
    mysqli_query($con,"DELETE FROM event_attendees WHERE event_id='$event_id' AND user_id='$user_id'");
}
$search_keyword = '';
if(isset($_POST['search_event'])){
    $search_keyword = mysqli_real_escape_string($con,$_POST['search_keyword']);
}
$events = mysqli_query($con,"SELECT e.*, u.name as creator_name,
    (SELECT COUNT(*) FROM event_attendees ea WHERE ea.event_id=e.id) as attendees_count
    FROM events e 
    JOIN user u ON e.creator_id=u.id
    WHERE e.title LIKE '%$search_keyword%'
    ORDER BY e.event_date ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Events - <?php echo htmlspecialchars($user['name']); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: url('img1.jpg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            color: #fff;
        }
        body::before {
            content: "";
            position: fixed;
            top:0; left:0; right:0; bottom:0;
            background: rgba(0,0,0,0.6);
            z-index: -1;
        }

      
        #header {
            background: rgba(0,31,77,0.85);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.5);
        }
        #header h2 { font-size: 26px; color: #fff; }
        #logout-btn {
            background: #e63946;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
            color: white;
            transition: 0.3s;
            text-decoration: none;
        }
        #logout-btn:hover { background: #d62839; }

        #container {
            width: 90%;
            max-width: 1000px;
            margin: 30px auto;
        }
        .card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 25px;
            margin: 20px 0;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.4);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(0,0,0,0.6);
        }

        input[type="text"], input[type="date"], textarea {
            width: 95%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            border: none;
            font-size: 14px;
        }
        textarea { resize: vertical; }

        button {
            padding: 10px 22px;
            background: linear-gradient(90deg,#001f4d,#003366);
            color:white;
            border:none;
            border-radius: 8px;
            cursor:pointer;
            font-weight:bold;
            transition: all 0.3s ease;
        }
        button:hover {
            background: linear-gradient(90deg,#003366,#001f4d);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.5);
        }
        .event-item {
            border-bottom: 1px solid rgba(255,255,255,0.3);
            padding: 12px 0;
        }
        .event-title {
            font-size: 20px;
            font-weight: bold;
            color: #ffd700;
        }
        .past-event { color: #aaa; }
        .attending { color: #00ff7f; font-weight: bold; }
        .attendees-list {
            font-size: 14px;
            margin-top: 5px;
            color: #fff;
        }
        @media (max-width:768px){
            #header{flex-direction:column;text-align:center;}
            #container{width:95%;}
        }
    </style>
</head>
<body>
<div id="header">
    <h2>Events - <?php echo htmlspecialchars($user['name']); ?></h2>
    <a id="logout-btn" href="?logout=1">🚪 Logout</a>
</div>

<div id="container">
    <div class="card">
        <h3>Create New Event</h3>
        <form method="POST">
            <input type="text" name="title" placeholder="Event Title" required><br>
            <input type="date" name="event_date" required><br>
            <input type="text" name="location" placeholder="Event Location" required><br>
            <textarea name="description" placeholder="Event Description"></textarea><br>
            <button type="submit" name="create_event">Create Event</button>
        </form>
    </div>


    <div class="card">
        <h3>Search Events</h3>
        <form method="POST">
            <input type="text" name="search_keyword" placeholder="Search by title..." value="<?php echo htmlspecialchars($search_keyword); ?>">
            <button type="submit" name="search_event">Search</button>
        </form>
    </div>

    <div class="card">
        <h3>All Events</h3>
        <?php
        if($events && mysqli_num_rows($events)>0){
            while($e=mysqli_fetch_assoc($events)){
                $today = date('Y-m-d');
                $is_past = $e['event_date'] < $today;
                echo "<div class='event-item'>";
                echo "<div class='event-title".($is_past?' past-event':'')."'>".$e['title']."</div>";
                echo "<small>Date: " . date('d M Y', strtotime($e['event_date'])) . "</small><br>";
                echo "Location: <strong>".$e['location']."</strong><br>";
                echo "Created by: <strong>".$e['creator_name']."</strong><br>";
                echo "Description: ".$e['description']."<br>";
                echo "Attendees: ".$e['attendees_count']."<br>";

                $check = mysqli_query($con,"SELECT * FROM event_attendees WHERE event_id='".$e['id']."' AND user_id='$user_id'");
                if(!$is_past){
                    if(mysqli_num_rows($check)==0){
                        echo "<form method='POST'>
                                <input type='hidden' name='event_id' value='".$e['id']."'>
                                <button type='submit' name='attend_event'>✅ Attend</button>
                              </form>";
                    } else {
                        echo "<span class='attending'>✔ You are attending</span>";
                        echo "<form method='POST'>
                                <input type='hidden' name='event_id' value='".$e['id']."'>
                                <button type='submit' name='cancel_attendance'>❌ Cancel</button>
                              </form>";
                    }
                } else {
                    echo "<span class='past-event'>Event Ended</span>";
                }

                $attendees = mysqli_query($con,"SELECT u.name FROM event_attendees ea JOIN user u ON ea.user_id=u.id WHERE ea.event_id='".$e['id']."'");
                if(mysqli_num_rows($attendees)>0){
                    echo "<div class='attendees-list'><strong>Attendees:</strong> ";
                    $names = [];
                    while($a=mysqli_fetch_assoc($attendees)){
                        $names[] = $a['name'];
                    }
                    echo implode(', ', $names);
                    echo "</div>";
                }
                echo "</div>";
            }
        } else {
            echo "<p>No events found.</p>";
        }
        ?>
    </div>
</div>
</body>
</html>

<?php mysqli_close($con); ?>
