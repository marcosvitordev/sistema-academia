<?php
require 'config.php';
session_destroy();
header("Location: aluno_login.php");
exit;
