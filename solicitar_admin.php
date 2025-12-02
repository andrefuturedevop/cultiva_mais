<?php
session_start();
require 'config.php';

$erro = '';
$ok   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome        = trim($_POST['nome'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $telefone    = trim($_POST['telefone'] ?? '');
    $motivo      = trim($_POST['motivo'] ?? '');
    $experiencia = trim($_POST['experiencia'] ?? '');
    $envolvimento= trim($_POST['envolvimento'] ?? '');

    if ($nome === '' || $email === '' || $motivo === '') {
        $erro = 'Preencha pelo menos nome, e-mail e motivo do pedido.';
    } else {
        $stmt = $conexao->prepare("
            INSERT INTO SolicitarAdmin (nome, email, telefone, motivo, experiencia, envolvimento)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssssss", $nome, $email, $telefone, $motivo, $experiencia, $envolvimento);
        if ($stmt->execute()) {
            $ok = 'Sua solicitação foi enviada. A equipe organizadora analisará o pedido e você será contatado por e-mail.';
        } else {
            $erro = 'Erro ao enviar solicitação. Tente novamente.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Solicitar acesso administrador • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <i class='bx bx-crown'></i>
            <h2>Solicitar acesso administrador</h2>
            <p>Preencha as informações abaixo. A equipe organizadora analisará sua solicitação.</p>
        </div>

        <form class="login-form" method="post" action="solicitar_admin.php">
            <?php if ($erro !== ''): ?>
                <div class="login-error">
                    <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <?php if ($ok !== ''): ?>
                <div class="login-error" style="background:#145c43;">
                    <?php echo htmlspecialchars($ok); ?>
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
                <label for="telefone">Telefone / WhatsApp (opcional)</label>
                <div class="input-wrapper">
                    <i class='bx bx-phone'></i>
                    <input type="text" id="telefone" name="telefone">
                </div>
            </div>

            <div class="input-group">
                <label for="envolvimento">Como você se envolve com a horta?</label>
                <textarea id="envolvimento" name="envolvimento" rows="2" placeholder="Ex.: membro da associação, voluntário, morador do condomínio..."></textarea>
            </div>

            <div class="input-group">
                <label for="experiencia">Experiência com gestão ou tecnologia (opcional)</label>
                <textarea id="experiencia" name="experiencia" rows="2" placeholder="Conte se já ajudou a organizar feiras, hortas, sistemas, etc."></textarea>
            </div>

            <div class="input-group">
                <label for="motivo">Por que você precisa de acesso administrador?</label>
                <textarea id="motivo" name="motivo" rows="3" required placeholder="Descreva o que pretende fazer como administrador no Cultiva+."></textarea>
            </div>

            <button type="submit" class="btn btn-full">Enviar solicitação</button>

            <p class="login-links" style="margin-top:10px;">
                Já tem conta comum? <a href="login.php">Entrar</a>
            </p>
        </form>
    </div>
</div>

</body>
</html>
