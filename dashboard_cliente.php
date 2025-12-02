<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id']) || ($_SESSION['role'] ?? 'CONSUMIDOR') !== 'CONSUMIDOR') {
    header("Location: login.php");
    exit;
}

$nomeUsuario  = $_SESSION['usuario_nome'] ?? 'Cliente';
$papelUsuario = 'CONSUMIDOR';

// Indicadores simples do cliente
$totalPedidos = 0;

$usuarioId = (int)$_SESSION['usuario_id'];

if ($conexao->query("SHOW TABLES LIKE 'Pedidos'")->num_rows > 0) {
    $stmt = $conexao->prepare("
        SELECT COUNT(*) AS total
        FROM Pedidos
        WHERE usuario_id = ?
    ");
    $stmt->bind_param("i", $usuarioId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $totalPedidos = (int)$row['total'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Cliente • Cultiva+</title>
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
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="dashboard_cliente.php" class="nav-link">Minha conta</a>
        <a href="meus_pedidos.php" class="nav-link">Meus pedidos</a>
        <a href="meus_favoritos.php" class="nav-link">Meus favoritos</a>
    </nav>
    <div class="header-icons">
        <span class="perfil-badge">
            <i class='bx bx-user'></i>
            <?php echo htmlspecialchars($nomeUsuario); ?>
        </span>
    </div>
</header>

<main class="dash-main">

    <!-- Cabeçalho com perfil -->
    <section class="perfil-vendedor-card">
        <div class="perfil-header">
            <div class="perfil-avatar">
                <i class='bx bx-user'></i>
            </div>
            <div>
                <h2>Olá, <?php echo htmlspecialchars($nomeUsuario); ?> 👋</h2>
                <p class="perfil-role">Perfil: <?php echo htmlspecialchars($papelUsuario); ?></p>
                <p class="perfil-email">Aqui você acompanha seus pedidos e produtos favoritos na feira virtual.</p>
            </div>
        </div>

        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Pedidos realizados</h3>
                <p><strong><?php echo $totalPedidos; ?></strong> pedido(s) feitos na feira virtual.</p>
            </div>
        </div>
    </section>

    <!-- Atalhos principais do cliente -->
    <section class="dash-grid">
        <a href="feira.php" class="dash-card">
            <i class='bx bx-store-alt'></i>
            <h3>Abrir Feira Virtual</h3>
            <p>Ver produtos disponíveis para compra.</p>
        </a>

        <a href="meus_pedidos.php" class="dash-card">
            <i class='bx bx-clipboard'></i>
            <h3>Meus pedidos</h3>
            <p>Visualizar histórico e status dos seus pedidos.</p>
        </a>

        <a href="meus_favoritos.php" class="dash-card">
            <i class='bx bx-heart'></i>
            <h3>Meus favoritos</h3>
            <p>Acessar rapidamente os produtos que você marcou com coração.</p>
        </a>

        <a href="receitas_comunidade.php" class="dash-card">
            <i class='bx bx-food-menu'></i>
            <h3>Receitas da comunidade</h3>
            <p>Ver ideias de preparo usando produtos da horta.</p>
        </a>
    </section>

</main>

</body>
</html>
