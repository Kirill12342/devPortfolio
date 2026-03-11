<?php 

$username = "root";
$password = "";
$servername = "localhost";
$dbname = "devPortal";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if(!$conn){
    die("Нет подключения". mysqli_connect_error());
} else {
     "Успех";
} ?>