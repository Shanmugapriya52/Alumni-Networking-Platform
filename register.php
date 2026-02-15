<?php
$id=$_POST['id'];
$name=$_POST['name'];
$email=$_POST['email'];
$batch=$_POST['batch'];
$department=$_POST['dep'];
$role=$_POST['r1'];
$password=$_POST['pass'];
$company=$_POST['company'];
$con=mysqli_connect("localhost","root","","alumni");
if(!$con)
{
    die("Error Occured".mysqli_connect_error());
}
$check="select*from user where id='$id' or name='$name' or email='$email'";
$result=mysqli_query($con,$check);

if(mysqli_num_rows($result)>0)
{
    echo "The Name or ID or Email is already exists.Please try with another detail ";
}
else
{
    $sql="insert into user values('$id','$name','$email','$batch','$department','$role','$password','$company')";
    $res=mysqli_query($con,$sql);
    if($res)
    header("Location: login.html");
}
mysqli_close($con);
?>
