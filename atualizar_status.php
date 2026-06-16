<?php
session_start();
require_once 'config/conexao.php';

if (isset($_GET['id']) && isset($_GET['novo_status']) && isset($_SESSION['usuario_id'])) {
    $tarefa_id = (int)$_GET['id'];
    $novo_status = $_GET['novo_status'];
    $usuario_id = $_SESSION['usuario_id'];

    // Busca os dados da meta
    $stmtTarefa = $pdo->prepare("SELECT xp_valor_tarefa, status_tarefa, projeto_id FROM tarefas WHERE tarefa_id = ? AND usuario_id = ?");
    $stmtTarefa->execute([$tarefa_id, $usuario_id]);
    $tarefa = $stmtTarefa->fetch();

    if ($tarefa && $tarefa['status_tarefa'] !== 'concluido') {
        
        // 1. Altera o status no banco de dados
        $stmtUpdate = $pdo->prepare("UPDATE tarefas SET status_tarefa = ? WHERE tarefa_id = ?");
        $stmtUpdate->execute([$novo_status, $tarefa_id]);

        // 2. Se a ação foi "Concluir"
        if ($novo_status === 'concluido') {
            $xp_ganho = $tarefa['xp_valor_tarefa'];
            $projeto_id = $tarefa['projeto_id'];

            // Soma o XP na conta geral do Usuário
            $stmtXPUser = $pdo->prepare("UPDATE usuarios SET xp_acumulado = xp_acumulado + ? WHERE usuario_id = ?");
            $stmtXPUser->execute([$xp_ganho, $usuario_id]);

            // Soma o XP na barra interna do projeto correspondente
            if ($projeto_id) {
                $stmtXPProj = $pdo->prepare("UPDATE projetos SET xp_atual_projeto = xp_atual_projeto + ? WHERE projeto_id = ?");
                $stmtXPProj->execute([$xp_ganho, $projeto_id]);
            }

            // SALVA A MENSAGEM DO PROMPT NA SESSÃO PARA A DASHBOARD EXIBIR
            $_SESSION['mensagem_xp'] = "Parabéns! Você ganhou " . $xp_ganho . " XP";
        }
    }
}

// Retorna para a dashboard mantendo os filtros de projeto ativos na URL se houverem
if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: dashboard.php");
}
exit;