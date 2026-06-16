<?php
session_start();
require_once 'config/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index-login.html");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// Dados do usuário
$stmt = $pdo->prepare("SELECT nome_usuario, email, xp_acumulado, criado_em FROM usuarios WHERE usuario_id = ?");
$stmt->execute([$usuario_id]);
$usuario = $stmt->fetch();

$xp_atual       = $usuario['xp_acumulado'];
$nivel           = floor($xp_atual / 100) + 1;
$xp_resto        = $xp_atual % 100;
$inicial         = mb_substr($usuario['nome_usuario'], 0, 1, 'UTF-8');
$membro_desde    = date('d/m/Y', strtotime($usuario['criado_em']));

function getTitulo($nivel) {
    if ($nivel <= 2)  return ['Iniciante', '#71717a'];
    if ($nivel <= 5)  return ['Aprendiz', '#378ADD'];
    if ($nivel <= 10) return ['Experiente', '#1D9E75'];
    if ($nivel <= 20) return ['Veterano', '#EF9F27'];
    return ['Lenda', '#E24B4A'];
}
[$titulo, $cor_titulo] = getTitulo($nivel);

// Estatísticas gerais
$stmtStats = $pdo->prepare("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status_tarefa = 'concluido' THEN 1 ELSE 0 END) as concluidas,
        SUM(CASE WHEN status_tarefa != 'concluido' THEN 1 ELSE 0 END) as pendentes,
        SUM(CASE WHEN status_tarefa = 'concluido' THEN xp_valor_tarefa ELSE 0 END) as xp_ganho
    FROM tarefas WHERE usuario_id = ?
");
$stmtStats->execute([$usuario_id]);
$stats = $stmtStats->fetch();

// Total de projetos
$stmtProj = $pdo->prepare("SELECT COUNT(*) as total FROM projetos WHERE usuario_id = ?");
$stmtProj->execute([$usuario_id]);
$total_projetos = $stmtProj->fetch()['total'];

// Últimas 10 tarefas concluídas
$stmtHistorico = $pdo->prepare("
    SELECT t.titulo_tarefa, t.xp_valor_tarefa, t.prazo, p.nome_projeto
    FROM tarefas t
    LEFT JOIN projetos p ON t.projeto_id = p.projeto_id
    WHERE t.usuario_id = ? AND t.status_tarefa = 'concluido'
    ORDER BY t.criado_em DESC
    LIMIT 10
");
$stmtHistorico->execute([$usuario_id]);
$historico = $stmtHistorico->fetchAll();

// Taxa de conclusão
$taxa = $stats['total'] > 0 ? round(($stats['concluidas'] / $stats['total']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - <?php echo htmlspecialchars($usuario['nome_usuario']); ?></title>
    <link rel="stylesheet" href="script/style.css">
</head>
<body>

<!-- HEADER -->
<header class="cabecalho-sistema">
    <div class="titulo-sistema">
        <h1>🎮 Gestão Gamificada</h1>
    </div>
    <div class="usuario-acoes-header">
        <a href="dashboard.php" class="btn-secundario">← Voltar ao Painel</a>
        <a href="logout.php" class="btn-secundario">Sair</a>
    </div>
</header>

<main class="conteudo-principal dashboard">
    <div style="width:100%;max-width:900px;margin:0 auto;">

        <!-- CARD DE PERFIL -->
        <div style="background:#09090b;border:1px solid #27272a;border-radius:12px;padding:28px;display:flex;gap:24px;align-items:center;margin-bottom:24px;flex-wrap:wrap;">
            <div class="avatar-usuario" style="width:72px;height:72px;font-size:1.8rem;flex-shrink:0;">
                <?php echo htmlspecialchars($inicial); ?>
            </div>
            <div style="flex:1;min-width:200px;">
                <h2 style="font-size:1.4rem;font-weight:600;margin-bottom:4px;"><?php echo htmlspecialchars($usuario['nome_usuario']); ?></h2>
                <span style="font-size:0.85rem;color:#71717a;"><?php echo htmlspecialchars($usuario['email']); ?> · Membro desde <?php echo $membro_desde; ?></span>
                <div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
                    <span style="font-size:1rem;font-weight:700;color:<?php echo $cor_titulo; ?>;"><?php echo $titulo; ?></span>
                    <span style="background:#27272a;color:#e4e4e7;font-size:0.75rem;font-weight:700;padding:3px 10px;border-radius:99px;">LVL <?php echo $nivel; ?></span>
                </div>
            </div>
            <div style="text-align:right;min-width:160px;">
                <div style="font-size:0.75rem;color:#a1a1aa;margin-bottom:4px;">Progresso do nível · <?php echo $xp_resto; ?>/100 XP</div>
                <div style="height:8px;background:#27272a;border-radius:99px;overflow:hidden;">
                    <div style="height:100%;width:<?php echo $xp_resto; ?>%;background:#e4e4e7;border-radius:99px;"></div>
                </div>
                <div style="font-size:0.85rem;color:#a1a1aa;margin-top:6px;">Total: <strong style="color:#f4f4f5;"><?php echo $xp_atual; ?> XP</strong></div>
            </div>
        </div>

        <!-- ESTATÍSTICAS -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:24px;">
            <div class="stat-card">
                <div class="stat-val"><?php echo $total_projetos; ?></div>
                <div class="stat-label">Projetos</div>
            </div>
            <div class="stat-card">
                <div class="stat-val"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Tarefas criadas</div>
            </div>
            <div class="stat-card">
                <div class="stat-val" style="color:#1D9E75;"><?php echo $stats['concluidas']; ?></div>
                <div class="stat-label">Concluídas</div>
            </div>
            <div class="stat-card">
                <div class="stat-val" style="color:#EF9F27;"><?php echo $stats['pendentes']; ?></div>
                <div class="stat-label">Pendentes</div>
            </div>
            <div class="stat-card">
                <div class="stat-val" style="color:#378ADD;"><?php echo $taxa; ?>%</div>
                <div class="stat-label">Taxa de conclusão</div>
            </div>
            <div class="stat-card">
                <div class="stat-val" style="color:#1D9E75;"><?php echo $stats['xp_ganho'] ?? 0; ?></div>
                <div class="stat-label">XP conquistado</div>
            </div>
        </div>

        <!-- HISTÓRICO -->
        <div style="background:#09090b;border:1px solid #27272a;border-radius:12px;padding:20px;">
            <h3 style="color:#a1a1aa;font-size:0.9rem;text-transform:uppercase;margin-bottom:16px;">🏆 Últimas Tarefas Concluídas</h3>

            <?php if (empty($historico)): ?>
                <p style="color:#52525b;font-size:0.875rem;text-align:center;padding:20px 0;">Nenhuma tarefa concluída ainda. Vá lá concluir algumas! 🚀</p>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <?php foreach ($historico as $item): ?>
                        <div style="display:flex;align-items:center;gap:12px;background:#18181b;border:1px solid #27272a;border-radius:8px;padding:10px 14px;">
                            <span style="font-size:1rem;">✅</span>
                            <div style="flex:1;">
                                <div style="font-size:0.875rem;font-weight:500;"><?php echo htmlspecialchars($item['titulo_tarefa']); ?></div>
                                <?php if ($item['nome_projeto']): ?>
                                    <div style="font-size:0.75rem;color:#71717a;">📁 <?php echo htmlspecialchars($item['nome_projeto']); ?></div>
                                <?php endif; ?>
                            </div>
                            <span style="font-size:0.85rem;font-weight:700;color:#1D9E75;">+<?php echo $item['xp_valor_tarefa']; ?> XP</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

</body>
</html>