<?php
session_start();
session_unset();
session_destroy();
header('Location: /jobchat/public/login.php');
exit;
