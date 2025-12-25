<?php
$conn= new mysqli('localhost','root','','peter');
if(isset($_POST['register'])){
	$username=$_POST['username'];
	$password=$_POST['password'];
	$password= password_hash($_POST['password'], PASSWORD_DEFAULT)
}

?>