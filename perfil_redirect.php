<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioNome = isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Perfil • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="header">
    <a href="index.php" class="logo">
        <i class='bx bx-leaf'></i>
        <span>Cultiva+</span>
    </a>
    <nav class="navbar">
        <a href="index.php" class="nav-link">Início</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="gestao_horta.php" class="nav-link">Gestão da Horta</a>
        <a href="contato.php" class="nav-link">Contato</a>
    </nav>
</header>

<main class="feira-main">
    <section class="perfil-vendedor-card">
        <h1>Perfil do usuário</h1>
        <p>Você já está autenticado<?php echo $usuarioNome ? ", " . htmlspecialchars($usuarioNome) : ""; ?>.</p>

        <p style="margin-top:10px;">
            Deseja mudar de perfil (sair desta conta)?
        </p>

        <div style="display:flex;gap:10px;margin-top:14px;">
            <a href="logout.php" class="btn btn-full">Sim, sair</a>
            <a href="index.html" class="btn">Não, voltar para o início</a>
        </div>

    </section>
</main>

</body>
</html>
