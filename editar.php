<?php
session_start();
require_once 'config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $usuario_id = $_SESSION['usuario_id'];
    $tarefa_id  = (int)$_POST['tarefa_id'];
    $titulo     = filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_SPECIAL_CHARS);
    $xp         = filter_input(INPUT_POST, 'xp', FILTER_VALIDATE_INT);
    $prazo      = !empty($_POST['prazo']) ? $_POST['prazo'] : null;
    $projeto_id = !empty($_POST['projeto_id']) ? (int)$_POST['projeto_id'] : null;

    if ($titulo && $xp) {
        $stmt = $pdo->prepare("UPDATE tarefas SET titulo_tarefa = ?, xp_valor_tarefa = ?, prazo = ?, projeto_id = ? WHERE tarefa_id = ? AND usuario_id = ?");
        $stmt->execute([$titulo, $xp, $prazo, $projeto_id, $tarefa_id, $usuario_id]);
        $_SESSION['mensagem_xp'] = "Tarefa atualizada com sucesso!";
    }
}

header("Location: dashboard.php" . (isset($_GET['projeto_id']) ? '?projeto_id='.(int)$_GET['projeto_id'] : ''));
exit;