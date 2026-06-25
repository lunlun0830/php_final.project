<?php
session_start();
session_destroy(); 
header("Location: gamelogin.php"); 
?>