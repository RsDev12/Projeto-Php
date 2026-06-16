<?php
session_start();
require_once 'config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $nome_projeto = filter_input(INPUT_POST, 'nome_projeto', FILTER_SANITIZE_SPECIAL_CHARS);
    $usuario_id = $_SESSION['usuario_id'];

    if (!empty($nome_projeto)) {
        // Insere usando a sua coluna nome_projeto e amarrando ao usuário logado
        $stmt = $pdo->prepare("INSERT INTO projetos (usuario_id, nome_projeto, xp_atual_projeto, xp_meta_projeto) VALUES (?, ?, 0, 1000)");
        $stmt->execute([$usuario_id, $nome_projeto]);
    }
}
header("Location: dashboard.php");
exit;