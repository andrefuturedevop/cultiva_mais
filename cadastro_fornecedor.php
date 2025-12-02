<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id']) || ($_SESSION['role'] ?? 'CONSUMIDOR') !== 'FEIRANTE') {
    header("Location: login.php");
    exit;
}

$usuarioId    = (int)$_SESSION['usuario_id'];
$nomeUsuario  = $_SESSION['usuario_nome'] ?? 'Feirante';
$papelUsuario = 'FEIRANTE';

/* 1) Verificar se já existe fornecedor ligado a este usuário */
$stmt = $conexao->prepare("
    SELECT fornecedor_id
    FROM Fornecedores
    WHERE usuario_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$stmt->bind_result($fornecedorId);
$stmt->fetch();
$stmt->close();

if (!$fornecedorId) {
    // se ainda não tem cadastro de fornecedor, manda para tela de cadastro
    header("Location: cadastro_fornecedor.php");
    exit;
}

/* 2) Indicadores principais (focados na feira) */
$totalProdutosAtivos = 0;
$totalPedidos        = 0;
$totalVendas         = 0.0;

if ($conexao->query("SHOW TABLES LIKE 'Produtos'")->num_rows > 0) {
    $stmt = $conexao->prepare("
        SELECT COUNT(*) AS total 
        FROM Produtos 
        WHERE ativo = 1 AND fornecedor_id = ?
    ");
    $stmt->bind_param("i", $fornecedorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $totalProdutosAtivos = (int)$row['total'];
}

/* 3) Pedidos e vendas SOMENTE deste fornecedor, via ItensPedido + Produtos */
if ($conexao->query("SHOW TABLES LIKE 'ItensPedido'")->num_rows > 0 &&
    $conexao->query("SHOW TABLES LIKE 'Produtos'")->num_rows > 0 &&
    $conexao->query("SHOW TABLES LIKE 'Pedidos'")->num_rows > 0) {

    $sql = "
        SELECT 
            COUNT(DISTINCT ped.pedido_id) AS total_pedidos,
            COALESCE(SUM(ped.valor_total), 0) AS soma_vendas
        FROM Pedidos ped
        INNER JOIN ItensPedido i  ON i.pedido_id = ped.pedido_id
        INNER JOIN Produtos   p   ON p.produto_id = i.produto_id
        WHERE p.fornecedor_id = ?
    ";

    $stmt = $conexao->prepare($sql);
    $stmt->bind_param("i", $fornecedorId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $totalPedidos = (int)($res['total_pedidos'] ?? 0);
    $totalVendas  = (float)($res['soma_vendas'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Vendedor • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-icons {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }
        .user-mini {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 14px;
            border-radius: 999px;
            background: rgba(0,0,0,0.35);
            border: 1px solid rgba(255,255,255,0.08);
            font-size: 0.86rem;
            cursor: pointer;
        }
        .user-mini i {
            color: #f5c64a;
            font-size: 1rem;
        }
        .user-menu {
            position: absolute;
            top: 52px;
            right: 0;
            min-width: 170px;
            border-radius: 12px;
            background: rgba(0,0,0,0.92);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 16px 38px rgba(0,0,0,0.7);
            padding: 4px 0;
            display: none;
            z-index: 50;
            overflow: hidden;
        }
        .user-menu-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            font-size: 0.82rem;
            color: #e4f1ea;
            text-decoration: none;
            white-space: nowrap;
            background: transparent;
        }
        .user-menu-item i {
            font-size: 1rem;
            color: #f5c64a;
        }
        .user-menu-item:hover {
            background: rgba(245,198,74,0.10);
        }
        .user-menu-logout {
            margin: 0;
        }
        .user-menu-logout button {
            border: none;
            background: transparent;
            color: inherit;
            font: inherit;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 0;
            width: 100%;
            text-align: left;
        }
    </style>
</head>
<body>

<header class="header">
    <a href="index.html" class="logo">
        <i class='bx bx-leaf'></i>
        <span>Cultiva+</span>
    </a>
    <nav class="navbar">
        <a href="dashboard_vendedor.php" class="nav-link">Início</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_pedidos.php" class="nav-link">Meus pedidos</a>
    </nav>
    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($nomeUsuario); ?></span>
        </button>

        <div class="user-menu" id="userMenu">
            <a href="dashboard_vendedor.php" class="user-menu-item">
                <i class='bx bx-grid-alt'></i>
                Minha dashboard
            </a>
            <form method="post" action="logout.php" class="user-menu-item user-menu-logout">
                <button type="submit">
                    <i class='bx bx-log-out'></i>
                    Sair
                </button>
            </form>
        </div>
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
                <p class="perfil-email">Aqui você acompanha seus produtos e pedidos na feira virtual.</p>
            </div>
        </div>

        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Produtos ativos</h3>
                <p><strong><?php echo $totalProdutosAtivos; ?></strong> disponíveis na feira virtual.</p>
            </div>
            <div class="perfil-info-item">
                <h3>Pedidos registrados</h3>
                <p><strong><?php echo $totalPedidos; ?></strong> pedidos.<br>
                   Total em vendas: <strong>R$ <?php echo number_format($totalVendas, 2, ',', '.'); ?></strong></p>
            </div>
        </div>
    </section>

    <!-- Atalhos principais do vendedor -->
    <section class="dash-grid">
        <a href="feira.php" class="dash-card">
            <i class='bx bx-store-alt'></i>
            <h3>Abrir Feira Virtual</h3>
            <p>Ver como seus produtos aparecem para os clientes.</p>
        </a>

        <a href="meus_produtos.php" class="dash-card">
            <i class='bx bx-package'></i>
            <h3>Meus produtos</h3>
            <p>Cadastrar, editar e inativar produtos.</p>
        </a>

        <a href="meus_pedidos.php" class="dash-card">
            <i class='bx bx-clipboard'></i>
            <h3>Meus pedidos</h3>
            <p>Acompanhar pedidos recebidos na feira.</p>
        </a>

        <a href="perfil_vendedor.php" class="dash-card">
            <i class='bx bx-id-card'></i>
            <h3>Perfil de fornecedor</h3>
            <p>Atualizar informações da sua banca na horta.</p>
        </a>

        <a href="fornecedor.php?id=<?php echo $fornecedorId; ?>" class="dash-card">
            <i class='bx bx-food-menu'></i>
            <h3>Minha vitrine pública</h3>
            <p>Ver como seu perfil aparece para a comunidade.</p>
        </a>
    </section>

</main>

<script>
document.addEventListener('click', function (e) {
    const trigger = document.querySelector('.user-menu-trigger');
    const menu = document.getElementById('userMenu');
    if (!trigger || !menu) return;

    if (trigger.contains(e.target)) {
        menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
        return;
    }

    if (!menu.contains(e.target)) {
        menu.style.display = 'none';
    }
});
</script>

</body>
</html>
