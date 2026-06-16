<?php
session_start();
require_once 'config/conexao.php';

if (isset($_GET['id']) && isset($_SESSION['usuario_id'])) {
    $projeto_id = (int)$_GET['id'];
    $usuario_id = $_SESSION['usuario_id'];

    // Exclui as tarefas do projeto primeiro
    $stmt = $pdo->prepare("DELETE FROM tarefas WHERE projeto_id = ? AND usuario_id = ?");
    $stmt->execute([$projeto_id, $usuario_id]);

    // Depois exclui o projeto
    $stmt = $pdo->prepare("DELETE FROM projetos WHERE projeto_id = ? AND usuario_id = ?");
    $stmt->execute([$projeto_id, $usuario_id]);

    $_SESSION['mensagem_xp'] = "Projeto excluído com sucesso.";
}

header("Location: dashboard.php");
exit;