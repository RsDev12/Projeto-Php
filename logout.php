<?php
session_start();
session_destroy(); // Destrói todas as variáveis salvas (desloga o usuário)
header("Location: index-login.html"); // Manda de volta para a tela de login
exit;