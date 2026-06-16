<?php
session_start();
require_once 'config/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index-login.html");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// 1. Dados do Usuário
$stmtUser = $pdo->prepare("SELECT nome_usuario, xp_acumulado FROM usuarios WHERE usuario_id = ?");
$stmtUser->execute([$usuario_id]);
$dadosUser = $stmtUser->fetch();
$nome_jogador = $dadosUser['nome_usuario'];
$xp_atual = $dadosUser['xp_acumulado'];
$inicial_usuario = mb_substr($nome_jogador, 0, 1, 'UTF-8');

// Cálculo de Nível
$nivel_calculado  = floor($xp_atual / 100) + 1;
$xp_resto_nivel   = $xp_atual % 100;

// Título do nível
function getTituloNivel($nivel) {
    if ($nivel <= 2)  return 'Iniciante';
    if ($nivel <= 5)  return 'Aprendiz';
    if ($nivel <= 10) return 'Experiente';
    if ($nivel <= 20) return 'Veterano';
    return 'Lenda';
}
$titulo_nivel = getTituloNivel($nivel_calculado);

// 2. Projetos do Usuário
$stmtProjetos = $pdo->prepare("SELECT * FROM projetos WHERE usuario_id = ? ORDER BY criado_em DESC");
$stmtProjetos->execute([$usuario_id]);
$meus_projetos = $stmtProjetos->fetchAll();

// 3. Filtro de Projeto
$projeto_filtrado = isset($_GET['projeto_id']) && $_GET['projeto_id'] !== '' ? (int)$_GET['projeto_id'] : null;

// 4. Busca tarefas com prazo
if ($projeto_filtrado) {
    $stmtTarefas = $pdo->prepare("SELECT * FROM tarefas WHERE usuario_id = ? AND projeto_id = ? ORDER BY prazo ASC, criado_em DESC");
    $stmtTarefas->execute([$usuario_id, $projeto_filtrado]);
} else {
    $stmtTarefas = $pdo->prepare("SELECT * FROM tarefas WHERE usuario_id = ? ORDER BY prazo ASC, criado_em DESC");
    $stmtTarefas->execute([$usuario_id]);
}
$todas_tarefas = $stmtTarefas->fetchAll();

// 5. Separação das colunas Kanban
$a_fazer = $em_progresso = $revisao = $concluido = [];
$hoje = date('Y-m-d');

foreach ($todas_tarefas as $tarefa) {
    if ($tarefa['status_tarefa'] === 'a_fazer')      $a_fazer[]      = $tarefa;
    if ($tarefa['status_tarefa'] === 'em_progresso') $em_progresso[] = $tarefa;
    if ($tarefa['status_tarefa'] === 'revisao')      $revisao[]      = $tarefa;
    if ($tarefa['status_tarefa'] === 'concluido')    $concluido[]    = $tarefa;
}

// 6. Contagem de tarefas vencidas (alerta)
$vencidas = 0;
foreach (array_merge($a_fazer, $em_progresso, $revisao) as $t) {
    if (!empty($t['prazo']) && $t['prazo'] < $hoje) $vencidas++;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel - Gestão Gamificada</title>
    <link rel="stylesheet" href="script/style.css">
</head>
<body>

<?php if (isset($_SESSION['mensagem_xp'])): ?>
    <div class="alerta-xp-sucesso" id="alertaXp">
        <span>💎</span>
        <span><?php echo $_SESSION['mensagem_xp']; ?></span>
    </div>
    <script>
        setTimeout(() => {
            const a = document.getElementById('alertaXp');
            if (a) { a.style.transition='opacity 0.5s'; a.style.opacity='0'; setTimeout(()=>a.remove(),500); }
        }, 4000);
    </script>
    <?php unset($_SESSION['mensagem_xp']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['mensagem_erro'])): ?>
    <div class="alerta-erro" id="alertaErro">
        <span>⚠️</span>
        <span><?php echo $_SESSION['mensagem_erro']; ?></span>
    </div>
    <script>
        setTimeout(() => {
            const a = document.getElementById('alertaErro');
            if (a) { a.style.transition='opacity 0.5s'; a.style.opacity='0'; setTimeout(()=>a.remove(),500); }
        }, 4000);
    </script>
    <?php unset($_SESSION['mensagem_erro']); ?>
<?php endif; ?>

<!-- MODAL EDITAR TAREFA -->
<div class="modal-overlay" id="modalEditar" style="display:none;">
    <div class="modal-box">
        <div class="modal-header">
            <h3>✏️ Editar Tarefa</h3>
            <button onclick="fecharModal()" class="modal-fechar">✕</button>
        </div>
        <form method="POST" action="editar_tarefa.php">
            <input type="hidden" name="tarefa_id" id="edit_id">
            <div class="grupo-campo">
                <label>Título</label>
                <input type="text" name="titulo" id="edit_titulo" required>
            </div>
            <div class="grupo-campo">
                <label>XP da Tarefa</label>
                <input type="number" name="xp" id="edit_xp" min="1" max="500" required>
            </div>
            <div class="grupo-campo">
                <label>Prazo</label>
                <input type="date" name="prazo" id="edit_prazo">
            </div>
            <div class="grupo-campo">
                <label>Projeto</label>
                <select name="projeto_id" id="edit_projeto">
                    <option value="">Sem projeto</option>
                    <?php foreach ($meus_projetos as $proj): ?>
                        <option value="<?php echo $proj['projeto_id']; ?>">
                            <?php echo htmlspecialchars($proj['nome_projeto']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-principal" style="margin-top:8px;">Salvar Alterações</button>
        </form>
    </div>
</div>

<!-- HEADER -->
<header class="cabecalho-sistema">
    <div class="titulo-sistema">
        <h1>🎮 Painel do Projeto</h1>
    </div>

    <div class="status-xp-header">
        <div class="info-xp-topo">
            <span><?php echo $titulo_nivel; ?> · <strong><?php echo $xp_resto_nivel; ?>/100 XP</strong></span>
            <span class="badge-nivel-header">LVL <?php echo $nivel_calculado; ?></span>
        </div>
        <div class="barra-xp-container-header">
            <div class="barra-xp-preenchimento-header" style="width:<?php echo $xp_resto_nivel; ?>%"></div>
        </div>
    </div>

    <div class="usuario-acoes-header">
        <?php if ($vencidas > 0): ?>
            <span class="badge-alerta">⚠️ <?php echo $vencidas; ?> vencida<?php echo $vencidas > 1 ? 's' : ''; ?></span>
        <?php endif; ?>
        <a href="perfil.php" class="btn-secundario">👤 Perfil</a>
        <div class="perfil-cabecalho">
            <span style="font-size:0.85rem;color:#d4d4d8;font-weight:600;"><?php echo htmlspecialchars($nome_jogador); ?></span>
            <div class="avatar-usuario"><?php echo htmlspecialchars($inicial_usuario); ?></div>
        </div>
        <a href="logout.php" class="btn-secundario">Sair</a>
    </div>
</header>

<!-- CONTEÚDO -->
<main class="conteudo-principal dashboard">
    <div class="layout-dashboard">

        <!-- SIDEBAR -->
        <aside class="barra-lateral-projetos">
            <h3 style="color:#a1a1aa;font-size:0.85rem;text-transform:uppercase;margin-bottom:12px;">📂 Meus Projetos</h3>

            <form method="POST" action="criar_projeto.php" style="display:flex;flex-direction:column;gap:8px;margin-bottom:20px;">
                <input type="text" name="nome_projeto" placeholder="Nome do novo projeto" required
                    style="background:#18181b;border:1px solid #3f3f46;padding:7px 10px;color:#fff;border-radius:6px;font-size:0.85rem;">
                <button type="submit" class="btn-principal" style="margin:0;padding:7px;font-size:0.85rem;">+ Criar Projeto</button>
            </form>

            <ul class="lista-projetos">
                <li class="item-projeto" style="background:<?php echo $projeto_filtrado === null ? '#27272a' : '#18181b'; ?>;">
                    <a href="dashboard.php">🌟 Todas as Tarefas</a>
                </li>
                <?php foreach ($meus_projetos as $proj):
                    $prog = ($proj['xp_meta_projeto'] > 0) ? ($proj['xp_atual_projeto'] / $proj['xp_meta_projeto']) * 100 : 0;
                    $ativo = $projeto_filtrado === (int)$proj['projeto_id'];
                ?>
                    <li class="item-projeto" style="background:<?php echo $ativo ? '#27272a' : '#18181b'; ?>;padding:12px 10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <a href="dashboard.php?projeto_id=<?php echo $proj['projeto_id']; ?>" style="flex:1;">
                                📁 <?php echo htmlspecialchars($proj['nome_projeto']); ?>
                            </a>
                            <a href="excluir_projeto.php?id=<?php echo $proj['projeto_id']; ?>"
                               onclick="return confirm('Excluir projeto e todas as suas tarefas?')"
                               style="color:#52525b;font-size:0.75rem;text-decoration:none;margin-left:6px;" title="Excluir projeto">🗑</a>
                        </div>
                        <div style="font-size:0.7rem;color:#71717a;margin:4px 0 2px;">
                            <?php echo $proj['xp_atual_projeto']; ?> / <?php echo $proj['xp_meta_projeto']; ?> XP
                            <?php if ($prog >= 100): ?>
                                <span style="color:#1D9E75;font-weight:700;"> ✔ Meta atingida!</span>
                            <?php endif; ?>
                        </div>
                        <div class="barra-xp-container">
                            <div class="barra-xp-preenchimento" style="width:<?php echo min($prog,100); ?>%;background:#e4e4e7;"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <!-- ÁREA PRINCIPAL -->
        <section class="area-kanban-principal">

            <!-- FORMULÁRIO NOVA TAREFA -->
            <div class="form-nova-tarefa">
                <h3 style="color:#a1a1aa;margin-bottom:12px;font-size:0.95rem;">+ Adicionar Nova Tarefa</h3>
                <form method="POST" action="criar_tarefa.php" style="display:flex;gap:10px;flex-wrap:wrap;">
                    <input type="text" name="titulo" placeholder="Título da tarefa" required
                        style="flex:2;min-width:180px;background:#18181b;border:1px solid #3f3f46;padding:8px 10px;color:#fff;border-radius:6px;font-size:0.875rem;">

                    <select name="projeto_id" required
                        style="flex:1;min-width:150px;background:#18181b;border:1px solid #3f3f46;padding:8px 10px;color:#fff;border-radius:6px;font-size:0.875rem;">
                        <option value="">Vincular ao Projeto...</option>
                        <?php foreach ($meus_projetos as $proj): ?>
                            <option value="<?php echo $proj['projeto_id']; ?>"
                                <?php echo $projeto_filtrado === (int)$proj['projeto_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($proj['nome_projeto']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <input type="number" name="xp" placeholder="XP (ex: 50)" min="1" max="500" required
                        style="width:120px;background:#18181b;border:1px solid #3f3f46;padding:8px 10px;color:#fff;border-radius:6px;font-size:0.875rem;">

                    <input type="date" name="prazo" min="<?php echo $hoje; ?>"
                        style="background:#18181b;border:1px solid #3f3f46;padding:8px 10px;color:#fff;border-radius:6px;font-size:0.875rem;">

                    <button type="submit" class="btn-principal" style="margin:0;padding:8px 20px;width:auto;">Criar Tarefa</button>
                </form>
            </div>

            <!-- KANBAN -->
            <div class="colunas-kanban">

                <!-- A FAZER -->
                <div class="coluna-kanban">
                    <div class="cabecalho-coluna">
                        <h3>⬜ A Fazer</h3>
                        <span class="contador-coluna"><?php echo count($a_fazer); ?></span>
                    </div>
                    <?php if (empty($a_fazer)): ?>
                        <p class="coluna-vazia">Nenhuma tarefa</p>
                    <?php endif; ?>
                    <?php foreach ($a_fazer as $t):
                        $vencida = !empty($t['prazo']) && $t['prazo'] < $hoje;
                        $hoje_flag = !empty($t['prazo']) && $t['prazo'] === $hoje;
                    ?>
                        <div class="card-tarefa <?php echo $vencida ? 'card-vencido' : ($hoje_flag ? 'card-hoje' : ''); ?>">
                            <span class="titulo-tarefa"><?php echo htmlspecialchars($t['titulo_tarefa']); ?></span>
                            <?php if (!empty($t['prazo'])): ?>
                                <span class="prazo-tarefa <?php echo $vencida ? 'prazo-vencido' : ($hoje_flag ? 'prazo-hoje' : ''); ?>">
                                    📅 <?php echo date('d/m/Y', strtotime($t['prazo'])); ?>
                                    <?php echo $vencida ? ' · VENCIDA' : ($hoje_flag ? ' · HOJE' : ''); ?>
                                </span>
                            <?php endif; ?>
                            <span class="xp-tarefa">+<?php echo $t['xp_valor_tarefa']; ?> XP</span>
                            <div class="acoes-tarefa">
                                <a class="btn-acao" href="atualizar_status.php?id=<?php echo $t['tarefa_id']; ?>&novo_status=em_progresso">▶ Iniciar</a>
                                <button class="btn-acao btn-editar" onclick="abrirModal(<?php echo $t['tarefa_id']; ?>,'<?php echo addslashes($t['titulo_tarefa']); ?>',<?php echo $t['xp_valor_tarefa']; ?>,'<?php echo $t['prazo'] ?? ''; ?>',<?php echo $t['projeto_id'] ?? 'null'; ?>)">✏️</button>
                                <a class="btn-acao btn-excluir" href="excluir_tarefa.php?id=<?php echo $t['tarefa_id']; ?>" onclick="return confirm('Excluir esta tarefa?')">🗑</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- EM PROGRESSO -->
                <div class="coluna-kanban">
                    <div class="cabecalho-coluna">
                        <h3>🔵 Em Progresso</h3>
                        <span class="contador-coluna"><?php echo count($em_progresso); ?></span>
                    </div>
                    <?php if (empty($em_progresso)): ?>
                        <p class="coluna-vazia">Nenhuma tarefa</p>
                    <?php endif; ?>
                    <?php foreach ($em_progresso as $t):
                        $vencida = !empty($t['prazo']) && $t['prazo'] < $hoje;
                        $hoje_flag = !empty($t['prazo']) && $t['prazo'] === $hoje;
                    ?>
                        <div class="card-tarefa <?php echo $vencida ? 'card-vencido' : ($hoje_flag ? 'card-hoje' : ''); ?>">
                            <span class="titulo-tarefa"><?php echo htmlspecialchars($t['titulo_tarefa']); ?></span>
                            <?php if (!empty($t['prazo'])): ?>
                                <span class="prazo-tarefa <?php echo $vencida ? 'prazo-vencido' : ($hoje_flag ? 'prazo-hoje' : ''); ?>">
                                    📅 <?php echo date('d/m/Y', strtotime($t['prazo'])); ?>
                                    <?php echo $vencida ? ' · VENCIDA' : ($hoje_flag ? ' · HOJE' : ''); ?>
                                </span>
                            <?php endif; ?>
                            <span class="xp-tarefa">+<?php echo $t['xp_valor_tarefa']; ?> XP</span>
                            <div class="acoes-tarefa">
                                <a class="btn-acao" href="atualizar_status.php?id=<?php echo $t['tarefa_id']; ?>&novo_status=a_fazer">◀ Voltar</a>
                                <a class="btn-acao" href="atualizar_status.php?id=<?php echo $t['tarefa_id']; ?>&novo_status=revisao">👁 Revisão</a>
                                <button class="btn-acao btn-editar" onclick="abrirModal(<?php echo $t['tarefa_id']; ?>,'<?php echo addslashes($t['titulo_tarefa']); ?>',<?php echo $t['xp_valor_tarefa']; ?>,'<?php echo $t['prazo'] ?? ''; ?>',<?php echo $t['projeto_id'] ?? 'null'; ?>)">✏️</button>
                                <a class="btn-acao btn-excluir" href="excluir_tarefa.php?id=<?php echo $t['tarefa_id']; ?>" onclick="return confirm('Excluir esta tarefa?')">🗑</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- REVISÃO -->
                <div class="coluna-kanban">
                    <div class="cabecalho-coluna">
                        <h3>🟡 Em Revisão</h3>
                        <span class="contador-coluna"><?php echo count($revisao); ?></span>
                    </div>
                    <?php if (empty($revisao)): ?>
                        <p class="coluna-vazia">Nenhuma tarefa</p>
                    <?php endif; ?>
                    <?php foreach ($revisao as $t):
                        $vencida = !empty($t['prazo']) && $t['prazo'] < $hoje;
                        $hoje_flag = !empty($t['prazo']) && $t['prazo'] === $hoje;
                    ?>
                        <div class="card-tarefa <?php echo $vencida ? 'card-vencido' : ($hoje_flag ? 'card-hoje' : ''); ?>">
                            <span class="titulo-tarefa"><?php echo htmlspecialchars($t['titulo_tarefa']); ?></span>
                            <?php if (!empty($t['prazo'])): ?>
                                <span class="prazo-tarefa <?php echo $vencida ? 'prazo-vencido' : ($hoje_flag ? 'prazo-hoje' : ''); ?>">
                                    📅 <?php echo date('d/m/Y', strtotime($t['prazo'])); ?>
                                    <?php echo $vencida ? ' · VENCIDA' : ($hoje_flag ? ' · HOJE' : ''); ?>
                                </span>
                            <?php endif; ?>
                            <span class="xp-tarefa">+<?php echo $t['xp_valor_tarefa']; ?> XP</span>
                            <div class="acoes-tarefa">
                                <a class="btn-acao" href="atualizar_status.php?id=<?php echo $t['tarefa_id']; ?>&novo_status=em_progresso">◀ Voltar</a>
                                <a class="btn-acao concluir" href="atualizar_status.php?id=<?php echo $t['tarefa_id']; ?>&novo_status=concluido">✔ Concluir</a>
                                <button class="btn-acao btn-editar" onclick="abrirModal(<?php echo $t['tarefa_id']; ?>,'<?php echo addslashes($t['titulo_tarefa']); ?>',<?php echo $t['xp_valor_tarefa']; ?>,'<?php echo $t['prazo'] ?? ''; ?>',<?php echo $t['projeto_id'] ?? 'null'; ?>)">✏️</button>
                                <a class="btn-acao btn-excluir" href="excluir_tarefa.php?id=<?php echo $t['tarefa_id']; ?>" onclick="return confirm('Excluir esta tarefa?')">🗑</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- CONCLUÍDO -->
                <div class="coluna-kanban">
                    <div class="cabecalho-coluna">
                        <h3>🟢 Concluído</h3>
                        <span class="contador-coluna"><?php echo count($concluido); ?></span>
                    </div>
                    <?php if (empty($concluido)): ?>
                        <p class="coluna-vazia">Nenhuma tarefa</p>
                    <?php endif; ?>
                    <?php foreach ($concluido as $t): ?>
                        <div class="card-tarefa card-concluido">
                            <span class="titulo-tarefa" style="text-decoration:line-through;opacity:0.6;"><?php echo htmlspecialchars($t['titulo_tarefa']); ?></span>
                            <span class="xp-tarefa">✔ +<?php echo $t['xp_valor_tarefa']; ?> XP ganhos</span>
                            <div class="acoes-tarefa">
                                <a class="btn-acao btn-excluir" href="excluir_tarefa.php?id=<?php echo $t['tarefa_id']; ?>" onclick="return confirm('Excluir esta tarefa?')">🗑</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div><!-- fim .colunas-kanban -->
        </section>
    </div>
</main>

<script>
function abrirModal(id, titulo, xp, prazo, projetoId) {
    document.getElementById('edit_id').value      = id;
    document.getElementById('edit_titulo').value  = titulo;
    document.getElementById('edit_xp').value      = xp;
    document.getElementById('edit_prazo').value   = prazo;
    const sel = document.getElementById('edit_projeto');
    for (let o of sel.options) o.selected = (o.value == projetoId);
    document.getElementById('modalEditar').style.display = 'flex';
}
function fecharModal() {
    document.getElementById('modalEditar').style.display = 'none';
}
document.getElementById('modalEditar').addEventListener('click', function(e) {
    if (e.target === this) fecharModal();
});
</script>

</body>
</html>