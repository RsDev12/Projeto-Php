<?php
session_start();
require_once 'config/conexao.php';

if (isset($_GET['id']) && isset($_SESSION['usuario_id'])) {
    $tarefa_id  = (int)$_GET['id'];
    $usuario_id = $_SESSION['usuario_id'];

    // Garante que só exclui tarefas do próprio usuário
    $stmt = $pdo->prepare("DELETE FROM tarefas WHERE tarefa_id = ? AND usuario_id = ?");
    $stmt->execute([$tarefa_id, $usuario_id]);

    $_SESSION['mensagem_xp'] = "Tarefa excluída.";
}

if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: dashboard.php");
}
exit;