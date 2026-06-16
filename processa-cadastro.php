<?php
require_once 'config/conexao.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'];

    if ($nome && $email && !empty($senha)) {
        
        // --- NOVA VALIDAÇÃO DE SEGURANÇA NO PHP ---
        $tamanhoOk   = strlen($senha) >= 8;
        $maiusculaOk = preg_match('/[A-Z]/', $senha);
        $minusculaOk = preg_match('/[a-z]/', $senha);
        $numeroOk    = preg_match('/[0-9]/', $senha);

        if (!$tamanhoOk || !$maiusculaOk || !$minusculaOk || !$numeroOk) {
            echo "<script>alert('Erro: A senha precisa ter pelo menos 8 caracteres, misturando maiúsculas, minúsculas e números.'); window.history.back();</script>";
            exit; // Interrompe o script para não salvar no banco
        }
        // ------------------------------------------

        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $stmtCheck = $pdo->prepare("SELECT usuario_id FROM usuarios WHERE email = ?");
            $stmtCheck->execute([$email]);
            
            if ($stmtCheck->rowCount() > 0) {
                echo "<script>alert('Este e-mail já está cadastrado!'); window.history.back();</script>";
            } else {
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome_usuario, email, senha, xp_acumulado) VALUES (?, ?, ?, 0)");
                $stmt->execute([$nome, $email, $senha_hash]);
                
                echo "<script>alert('Cadastro realizado com sucesso!'); window.location.href='index-login.html';</script>";
            }
        } catch (PDOException $e) {
            echo "Erro ao cadastrar: " . $e->getMessage();
        }
    } else {
        echo "<script>alert('Preencha os campos corretamente.'); window.history.back();</script>";
    }
} else {
    header("Location: cadastro.html");
    exit;
}