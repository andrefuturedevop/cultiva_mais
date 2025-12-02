<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId    = (int)$_SESSION['usuario_id'];
$role         = $_SESSION['role'] ?? 'CONSUMIDOR';
$statusFiltro = $_GET['status'] ?? 'TODOS';

// decide dashboard correta
$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

$condStatus = "";
if ($statusFiltro !== 'TODOS') {
    $condStatus = " AND status = ? ";
}

$sql = "
    SELECT 
        pedido_id,
        data_pedido,
        status,
        valor_total
    FROM Pedidos
    WHERE usuario_id = ?
    $condStatus
    ORDER BY data_pedido DESC
";

$stmt = $conexao->prepare($sql);

if ($statusFiltro !== 'TODOS') {
    $stmt->bind_param("is", $usuarioId, $statusFiltro);
} else {
    $stmt->bind_param("i", $usuarioId);
}

$stmt->execute();
$pedidos = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meus pedidos • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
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
        .header-icons {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }
        .user-menu {
            position: absolute;
            top: 52px;
            right: 0;
            min-width: 150px;
            border-radius: 12px;
            background: rgba(0,0,0,0.92);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 16px 38px rgba(0,0,0,0.7);
            padding: 4px 0;
            display: none;
            z-index: 50;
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
        <a href="index.html" class="nav-link">Início</a>
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_favoritos.php" class="nav-link">Meus favoritos</a>
    </nav>

    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário'); ?></span>
        </button>

        <div class="user-menu" id="userMenu">
            <a href="<?php echo $dashboardUrl; ?>" class="user-menu-item">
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

<main class="feira-main">
    <section class="feira-hero">
        <h1>Meus pedidos</h1>
        <p>Histórico de pedidos realizados na feira virtual.</p>
    </section>

    <section class="filtros-pedidos">
        <a href="meus_pedidos.php?status=TODOS"
           class="filtro-pill <?php echo $statusFiltro === 'TODOS' ? 'ativo' : ''; ?>">
            Todos
        </a>
        <a href="meus_pedidos.php?status=PENDENTE"
           class="filtro-pill <?php echo $statusFiltro === 'PENDENTE' ? 'ativo' : ''; ?>">
            Pendentes
        </a>
        <a href="meus_pedidos.php?status=ENTREGUE"
           class="filtro-pill <?php echo $statusFiltro === 'ENTREGUE' ? 'ativo' : ''; ?>">
            Entregues
        </a>
    </section>

    <?php if ($pedidos->num_rows === 0): ?>
        <p>Você ainda não fez nenhum pedido.</p>
    <?php else: ?>
        <ul class="lista-pedidos">
            <?php while ($ped = $pedidos->fetch_assoc()): ?>
                <li class="pedido-item">
                    <div>
                        <strong>Pedido #<?php echo (int)$ped['pedido_id']; ?></strong><br>
                        <span>Data: <?php echo date('d/m/Y H:i', strtotime($ped['data_pedido'])); ?></span><br>
                        <span>Status: <?php echo htmlspecialchars($ped['status']); ?></span>
                    </div>
                    <div class="pedido-valor">
                        R$ <?php echo number_format($ped['valor_total'], 2, ',', '.'); ?><br>
                        <a href="detalhe_pedido.php?pedido_id=<?php echo (int)$ped['pedido_id']; ?>" class="nav-link" style="font-size: 12px;">
                            Ver detalhes
                        </a>
                    </div>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php endif; ?>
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
