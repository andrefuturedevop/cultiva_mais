<?php
session_start();
require 'config.php';

$erro = '';
$ok   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome   = trim($_POST['nome'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $senha  = $_POST['senha'] ?? '';
    $perfil = $_POST['perfil'] ?? '';

    if ($nome === '' || $email === '' || $senha === '' || $perfil === '') {
        $erro = 'Preencha todos os campos.';
    } else {
        // só permite cadastro direto como consumidor ou feirante
        if (!in_array($perfil, ['CONSUMIDOR', 'FEIRANTE'])) {
            $erro = 'Perfil de acesso inválido para cadastro direto.';
        } else {
            // verifica se email já existe
            $stmt = $conexao->prepare("SELECT 1 FROM Usuarios WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $erro = 'Já existe um usuário com este e-mail.';
            } else {
                $stmt->close();
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $ativo = 1;

                $stmt = $conexao->prepare("
                    INSERT INTO Usuarios (nome, email, senha_hash, role, ativo)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("ssssi", $nome, $email, $senha_hash, $perfil, $ativo);
                if ($stmt->execute()) {
                    $ok = 'Cadastro realizado com sucesso. Clique aqui para fazer login.';
                } else {
                    $erro = 'Erro ao cadastrar. Tente novamente.';
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <i class='bx bx-leaf'></i>
            <h2>Criar conta no Cultiva+</h2>
            <p>Escolha seu perfil para usar a feira ou ajudar na gestão da horta.</p>
        </div>

        <form class="login-form" method="post" action="cadastro_usuario.php">

            <?php if ($erro !== ''): ?>
                <div class="login-error">
                    <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <?php if ($ok !== ''): ?>
                <div class="alert-success-box">
                    <p><?php echo htmlspecialchars($ok); ?></p>
                    <a href="login.php" class="btn btn-full btn-success-login">
                        Ir para a tela de login
                    </a>
                </div>
            <?php endif; ?>



            <div class="input-group">
                <label for="nome">Nome completo</label>
                <div class="input-wrapper">
                    <i class='bx bx-user'></i>
                    <input type="text" id="nome" name="nome" required>
                </div>
            </div>

            <div class="input-group">
                <label for="email">E-mail</label>
                <div class="input-wrapper">
                    <i class='bx bx-envelope'></i>
                    <input type="email" id="email" name="email" required>
                </div>
            </div>

            <div class="input-group">
                <label for="senha">Senha</label>
                <div class="input-wrapper">
                    <i class='bx bx-lock-alt'></i>
                    <input type="password" id="senha" name="senha" required>
                </div>
            </div>

            <!-- PERFIL DE ACESSO BONITO -->
            <div class="input-group">
                <label>Perfil de acesso</label>

                <div class="perfil-grid">
                    <label class="perfil-card">
                        <input type="radio" name="perfil" value="CONSUMIDOR" required>
                        <div class="perfil-card-body">
                            <i class='bx bx-basket'></i>
                            <h3>Comprador</h3>
                            <p>Morador que compra na feira virtual e acompanha seus pedidos.</p>
                        </div>
                    </label>

                    <label class="perfil-card">
                        <input type="radio" name="perfil" value="FEIRANTE">
                        <div class="perfil-card-body">
                            <i class='bx bx-store-alt'></i>
                            <h3>Vendedor</h3>
                            <p>Feirante que cadastra produtos e recebe pedidos da comunidade.</p>
                        </div>
                    </label>

                    <a href="solicitar_admin.php" class="perfil-card perfil-card-admin">
                        <div class="perfil-card-body">
                            <i class='bx bx-crown'></i>
                            <h3>Quero ser administrador</h3>
                            <p>Perfil especial, sujeito à aprovação da equipe organizadora.</p>
                            <span class="perfil-admin-tag">Enviar solicitação</span>
                        </div>
                    </a>
                </div>

                <p class="perfil-hint">
                    Perfis de administrador não são criados diretamente no cadastro.
                    Envie uma solicitação e aguarde análise da coordenação da horta.
                </p>
            </div>

            <button type="submit" class="btn btn-full">Cadastrar</button>

            <p class="login-links" style="margin-top:10px;">
                Já tem conta? <a href="login.php">Entrar</a>
            </p>
        </form>
    </div>
</div>

</body>
</html>
