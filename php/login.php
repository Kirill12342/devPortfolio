<?php

require_once('db.php');

session_start();

$login = $_POST['login'] ?? '';
$pass = $_POST['pass'] ?? '';

$sql = "SELECT id, login, pass, email, fullname FROM `users` WHERE login = '$login' AND pass = '$pass' LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows === 1) {
    $user = $result->fetch_assoc();

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_login'] = $user['login'];
    $_SESSION['user_fullname'] = $user['fullname'];
    $_SESSION['user_email'] = $user['email'];

    header('Location: userhome.php');
    exit;
} else {
    echo 'Неверный логин или пароль';
}
