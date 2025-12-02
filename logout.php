<?php
session_start();

$_SESSION = [];
session_destroy();

// depois de sair, envia para a página de login
header("Location: login.php");
exit;
