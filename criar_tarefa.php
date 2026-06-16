<?php
session_start();
require_once 'config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $titulo = filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_SPECIAL_CHARS);
    $xp = filter_input(INPUT_POST, 'xp', FILTER_VALIDATE_INT);
    $usuario_id = $_SESSION['usuario_id'];

    if ($titulo && $xp !== false) {
        // Inserindo com os nomes exatos das suas colunas
        $stmt = $pdo->prepare("INSERT INTO tarefas (usuario_id, titulo_tarefa, xp_valor_tarefa, status_tarefa) VALUES (?, ?, ?, 'a_fazer')");
        $stmt->execute([$usuario_id, $titulo, $xp]);
    }
}
header("Location: dashboard.php");
exit;