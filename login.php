<?php
ini_set('display_errors',1);
error_reporting(E_ALL);
session_start();

$con = mysqli_connect("localhost","root","","alumni");

if(!$con){
    die("DB Connection Error : ".mysqli_connect_error());
}

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $sql = "SELECT id FROM user WHERE email='$email' AND password='$password' LIMIT 1";
    $result = mysqli_query($con,$sql);

    if($result && mysqli_num_rows($result) === 1)
    {
        $row = mysqli_fetch_assoc($result);
        $_SESSION['id'] = $row['id'];

        header("Location: dashboard.php");
        exit();
    }
    else
    {
        echo "Invalid Email or Password";
    }
}
?>
