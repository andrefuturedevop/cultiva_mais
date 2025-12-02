<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = $_SESSION['usuario_id'];
$roleSess  = $_SESSION['role'] ?? 'CONSUMIDOR';

// Descobre dashboard correta conforme papel logado
$dashboardUrl = 'dashboard_cliente.php';
if ($roleSess === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($roleSess === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

// Busca dados básicos do vendedor
$stmt = $conexao->prepare("
    SELECT nome, email, role
    FROM Usuarios
    WHERE usuario_id = ?
");
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$stmt->bind_result($nome, $email, $roleDb);
$stmt->fetch();
$stmt->close();

// Média e total de avaliações dos produtos deste vendedor
$sqlRep = "
    SELECT 
        COALESCE(AVG(a.nota), 0) AS media_geral,
        COUNT(a.avaliacao_id)   AS total_avaliacoes
    FROM Avaliacoes a
    INNER JOIN Produtos p ON p.produto_id = a.produto_id
    WHERE p.usuario_id = ?
";
$stmtRep = $conexao->prepare($sqlRep);
$stmtRep->bind_param("i", $usuarioId);
$stmtRep->execute();
$stmtRep->bind_result($mediaGeral, $totalAval);
$stmtRep->fetch();
$stmtRep->close();

// Top 5 produtos mais vendidos deste vendedor
$sqlTop = "
    SELECT p.nome,
           p.preco,
           p.img_principal,
           SUM(i.quantidade) AS total_vendido
    FROM ItensPedido i
    INNER JOIN Produtos p   ON p.produto_id = i.produto_id
    INNER JOIN Pedidos  ped ON ped.pedido_id = i.pedido_id
    WHERE p.usuario_id = ?
      AND ped.status <> 'CANCELADO'
    GROUP BY p.produto_id, p.nome, p.preco, p.img_principal
    ORDER BY total_vendido DESC
    LIMIT 5
";
$stmtTop = $conexao->prepare($sqlTop);
$stmtTop->bind_param("i", $usuarioId);
$stmtTop->execute();
$topResult = $stmtTop->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Perfil do vendedor • Cultiva+</title>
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
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Início</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_produtos.php" class="nav-link">Meus produtos</a>
    </nav>

    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($nome); ?></span>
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
        <h1>Perfil do vendedor</h1>
        <p>Informações básicas sobre o feirante no Cultiva+.</p>
    </section>

    <section class="perfil-vendedor-card">
        <div class="perfil-header">
            <div class="perfil-avatar">
                <i class='bx bx-user'></i>
            </div>
            <div>
                <h2><?php echo htmlspecialchars($nome); ?></h2>
                <p class="perfil-role">
                    Perfil: <?php echo htmlspecialchars($roleDb ?? $roleSess ?? 'DESCONHECIDO'); ?>
                </p>
                <p class="perfil-email">
                    E-mail: <?php echo htmlspecialchars($email); ?>
                </p>
            </div>
        </div>

        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Média de avaliações</h3>
                <p>
                    ★ <?php echo number_format($mediaGeral ?? 0, 1, ',', '.'); ?>
                </p>
            </div>

            <div class="perfil-info-item">
                <h3>Total de avaliações</h3>
                <p>
                    <?php echo (int)($totalAval ?? 0); ?> avaliação<?php echo ($totalAval == 1 ? '' : 'es'); ?>
                </p>
            </div>

            <div class="perfil-info-item">
                <h3>Resumo</h3>
                <p>
                    Reputação baseada nas notas dos produtos avaliados na feira virtual.
                </p>
            </div>
        </div>

        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Local de atuação</h3>
                <p>A definir (ex.: Feira da praça central, Bairro X).</p>
            </div>

            <div class="perfil-info-item">
                <h3>Dias de atuação</h3>
                <p>A definir (ex.: terças e sábados, 7h às 11h).</p>
            </div>

            <div class="perfil-info-item">
                <h3>Descrição</h3>
                <p>Adicione aqui um resumo do seu trabalho na horta comunitária e na feira.</p>
            </div>
        </div>
    </section>

    <section class="perfil-top-produtos">
        <h2>Top 5 produtos mais vendidos</h2>

        <?php if ($topResult->num_rows === 0): ?>
            <p>Você ainda não tem vendas registradas.</p>
        <?php else: ?>
            <ol class="top-produtos-lista">
                <?php while ($row = $topResult->fetch_assoc()): ?>
                    <li class="top-produto-item">
                        <div class="top-produto-esq">
                            <?php if (!empty($row['img_principal'])): ?>
                                <img src="<?php echo htmlspecialchars($row['img_principal']); ?>" alt="Imagem do produto">
                            <?php endif; ?>
                            <div>
                                <span class="top-produto-nome">
                                    <?php echo htmlspecialchars($row['nome']); ?>
                                </span>
                                <span class="top-produto-preco">
                                    R$ <?php echo number_format($row['preco'], 2, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                        <span class="top-produto-qtd">
                            <?php echo (int)$row['total_vendido']; ?> unidades vendidas
                        </span>
                    </li>
                <?php endwhile; ?>
            </ol>
        <?php endif; ?>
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
