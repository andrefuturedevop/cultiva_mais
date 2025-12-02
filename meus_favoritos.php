<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId   = (int)$_SESSION['usuario_id'];
$usuarioNome = $_SESSION['usuario_nome'] ?? 'Usuário';

// papel do usuário para linkar dashboard correta
$role = $_SESSION['role'] ?? 'CONSUMIDOR';
$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

$sql = "
    SELECT 
        p.*,
        COALESCE(AVG(a.nota), 0) AS media_nota,
        COUNT(a.avaliacao_id)   AS total_avaliacoes
    FROM Favoritos f
    JOIN Produtos p  ON p.produto_id = f.produto_id
    LEFT JOIN Avaliacoes a ON a.produto_id = p.produto_id
    WHERE f.usuario_id = ?
      AND p.ativo = 1
    GROUP BY 
        p.produto_id,
        p.nome,
        p.preco,
        p.estoque,
        p.categoria,
        p.img_principal
    ORDER BY f.data_registro DESC
";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meus favoritos • Cultiva+</title>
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
        <a href="index.html" class="nav-link">Início</a>
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_favoritos.php" class="nav-link">Meus favoritos</a>
    </nav>
    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($usuarioNome); ?></span>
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
        <h1>Meus favoritos</h1>
        <p>Produtos que você marcou com o coração na feira virtual.</p>
    </section>

    <?php if ($result->num_rows === 0): ?>
        <p>Você ainda não adicionou produtos aos favoritos.</p>
    <?php else: ?>
        <section class="feira-grid">
            <?php while ($p = $result->fetch_assoc()): ?>
                <article class="produto-card">
                    <div class="produto-img">
                        <?php if (!empty($p['img_principal'])): ?>
                            <img src="<?php echo htmlspecialchars($p['img_principal']); ?>" alt="Imagem do produto">
                        <?php else: ?>
                            <img src="img/produtos/placeholder.png" alt="Produto sem imagem">
                        <?php endif; ?>
                    </div>

                    <div class="produto-info">
                        <h3><?php echo htmlspecialchars($p['nome']); ?></h3>

                        <div class="produto-rating">
                            <span class="estrelas">
                                ★ <?php echo number_format((float)$p['media_nota'], 1, ',', '.'); ?>
                            </span>
                            <span class="qtd-avaliacoes">
                                (<?php echo (int)$p['total_avaliacoes']; ?> avaliação<?php echo ((int)$p['total_avaliacoes'] == 1 ? '' : 'es'); ?>)
                            </span>
                        </div>

                        <p class="produto-categoria">
                            Categoria: <?php echo htmlspecialchars($p['categoria']); ?>
                        </p>

                        <div class="produto-preco-row">
                            <span class="produto-preco">
                                R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?>
                            </span>
                        </div>

                        <form method="post" action="feira.php" class="produto-carrinho-form">
                            <input type="hidden" name="acao" value="adicionar_carrinho">
                            <input type="hidden" name="produto_id" value="<?php echo (int)$p['produto_id']; ?>">
                            <input type="number" name="qtd" min="1" value="1" class="qtd-input">
                            <button type="submit" class="btn btn-full">
                                Adicionar ao carrinho
                            </button>
                        </form>
                    </div>
                </article>
            <?php endwhile; ?>
        </section>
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
