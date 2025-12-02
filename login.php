<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'config.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Preencha e-mail e senha.';
    } else {
        $stmt = $conexao->prepare("
            SELECT usuario_id, nome, email, senha_hash, role
            FROM Usuarios
            WHERE email = ? AND ativo = 1
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $stmt->bind_result($id, $nome, $email_db, $senha_hash, $role);

        if ($stmt->fetch()) {
            if (password_verify($senha, $senha_hash)) {
                // grava sessão do usuário
                $_SESSION['usuario_id']   = $id;
                $_SESSION['usuario_nome'] = $nome;
                $_SESSION['role']         = $role; // ADMINISTRADOR, FEIRANTE, CONSUMIDOR...

                // redireciona conforme o papel
                if ($role === 'ADMINISTRADOR') {
                    header("Location: dashboard_admin.php");
                } elseif ($role === 'FEIRANTE') {
                    header("Location: dashboard_vendedor.php");
                } else { // CONSUMIDOR ou outro
                    header("Location: dashboard_cliente.php");
                }
                exit;
            } else {
                $erro = 'E-mail ou senha inválidos.';
            }
        } else {
            $erro = 'E-mail ou senha inválidos.';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login • Cultiva+</title>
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
                <h2>Cultiva+</h2>
                <p>Entre para acessar a gestão da horta e a feira virtual.</p>
            </div>

            <form class="login-form" method="post" action="login.php">
                
                <?php if ($erro !== ''): ?>
                    <div class="login-error">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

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

                <button type="submit" class="btn btn-full">Entrar</button>

                <p class="login-links">
                    <a href="cadastro_usuario.php">Criar conta</a> ·
                    <a href="#">Esqueci minha senha</a>
                </p>
            </form>
        </div>
    </div>

</body>
</html>
