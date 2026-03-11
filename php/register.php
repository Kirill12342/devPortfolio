<?php

require_once('db.php');

session_start();

$login = $_POST['login'] ?? '';
$pass = $_POST['pass'] ?? '';
$email = $_POST['email'] ?? '';
$fullname = $_POST['fullname'] ?? '';

$sql = "INSERT INTO `users` (login,pass,email,fullname) VALUES ('$login', '$pass', '$email', '$fullname')";
if ( $conn -> query($sql) === TRUE ){
    $_SESSION['user_id'] = $conn->insert_id;
    $_SESSION['user_login'] = $login;
    $_SESSION['user_fullname'] = $fullname;
    $_SESSION['user_email'] = $email;

    echo "Успешная регистрация";
}
else {
    echo "Ошибка" . $conn->error;
}