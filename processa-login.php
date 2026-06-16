<?php
// processa_login.php
session_start();

// OBRIGATÓRIO: Importa o arquivo de conexão para que a variável $pdo exista neste escopo
require_once 'config/conexao.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valida se o formato do e-mail digitado é aceitável
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'];

    if ($email && !empty($senha)) {
        try {
            // Prepara a consulta SQL usando a conexão $pdo estabelecida
            $stmt = $pdo->prepare("SELECT usuario_id, nome_usuario, senha, xp_acumulado FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            // Se o usuário existir no banco...
            if ($usuario) {
                // ...verifica se a senha digitada bate com o hash criptografado salvo no banco
                if (password_verify($senha, $usuario['senha'])) {
                    
                    // LOGIN BEM-SUCEDIDO: Registra as variáveis na Sessão do PHP
                    $_SESSION['usuario_id']   = $usuario['usuario_id'];
                    $_SESSION['nome_usuario'] = $usuario['nome_usuario'];
                    $_SESSION['xp_acumulado'] = $usuario['xp_acumulado'];

                    // Redireciona o jogador diretamente para o painel principal
                    header("Location: dashboard.php");
                    exit;
                } else {
                    // Senha incorreta
                    echo "<script>alert('Senha incorreta! Tente novamente.'); window.history.back();</script>";
                    exit;
                }
            } else {
                // E-mail não encontrado no sistema
                echo "<script>alert('Este e-mail não está cadastrado!'); window.history.back();</script>";
                exit;
            }

        } catch (PDOException $e) {
            // Captura falhas internas de comunicação com o SQL
            echo "Erro no processamento do banco de dados: " . $e->getMessage();
            exit;
        }
    } else {
        echo "<script>alert('Por favor, preencha os campos corretamente.'); window.history.back();</script>";
        exit;
    }
} else {
    // Se tentarem acessar este arquivo direto pela URL, chuta de volta para a tela de login
    header("Location: index-login.html");
    exit;
}