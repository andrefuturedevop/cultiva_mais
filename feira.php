<?php
session_start();
require 'config.php';

/* BLOQUEIO: só acessa a feira se estiver logado */
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = (int)$_SESSION['usuario_id'];
$role      = $_SESSION['role'] ?? 'CONSUMIDOR';

$total_itens_carrinho = 0;
if (!empty($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $item) {
        $total_itens_carrinho += (int)($item['qtd'] ?? 0);
    }
}

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

// adicionar ao carrinho
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['acao'])
    && $_POST['acao'] === 'adicionar_carrinho'
) {
    $produto_id   = (int)($_POST['produto_id'] ?? 0);
    $qtd          = (int)($_POST['qtd'] ?? 1);
    $produto_nome = trim($_POST['produto_nome'] ?? '');

    // Se veio da tela de receitas sem produto_id, tenta localizar pelo nome
    if ($produto_id === 0 && $produto_nome !== '') {
        $stmtBusca = $conexao->prepare(
            "SELECT produto_id FROM Produtos WHERE nome = ? AND ativo = 1 LIMIT 1"
        );
        $stmtBusca->bind_param("s", $produto_nome);
        $stmtBusca->execute();
        $stmtBusca->bind_result($produto_id_encontrado);
        if ($stmtBusca->fetch()) {
            $produto_id = (int)$produto_id_encontrado;
        }
        $stmtBusca->close();
    }

    if ($produto_id > 0 && $qtd > 0) {
        // buscar dados atuais do produto, incluindo a imagem
        $stmt = $conexao->prepare(
            "SELECT nome, preco, img_principal 
             FROM Produtos 
             WHERE produto_id = ? AND ativo = 1"
        );
        $stmt->bind_param("i", $produto_id);
        $stmt->execute();
        $stmt->bind_result($nome, $preco, $img_principal);

        if ($stmt->fetch()) {
            $stmt->close();

            $qtd_atual = $_SESSION['carrinho'][$produto_id]['qtd'] ?? 0;
            $qtd_total = $qtd_atual + $qtd;

            $_SESSION['carrinho'][$produto_id] = [
                'nome'  => $nome,
                'preco' => $preco,
                'qtd'   => $qtd_total,
                'img'   => $img_principal
            ];
        } else {
            $stmt->close();
        }
    }

    header("Location: feira.php");
    exit;
}

/* Filtro vindo das receitas da comunidade */
$termoBusca     = trim($_GET['busca'] ?? '');
$temFiltroBusca = ($termoBusca !== '');

/*
   Agora trazemos também o fornecedor do produto, e a média de avaliação
   do fornecedor (não só do produto).
*/
$sql = "
    SELECT 
        p.*,
        COALESCE(AVG(ap.nota), 0) AS media_nota,
        COUNT(ap.avaliacao_id)    AS total_avaliacoes,
        CASE 
            WHEN f.favorito_id IS NULL THEN 0
            ELSE 1
        END AS is_favorito,
        forn.fornecedor_id,
        forn.nome_fantasia,
        COALESCE(af.media_fornecedor, 0)     AS media_fornecedor,
        COALESCE(af.total_fornecedor, 0)     AS total_avaliacoes_fornecedor
    FROM Produtos p
    LEFT JOIN Avaliacoes ap 
        ON ap.produto_id = p.produto_id
    LEFT JOIN Favoritos f 
        ON f.produto_id = p.produto_id 
       AND f.usuario_id = ?
    LEFT JOIN Fornecedores forn
        ON forn.fornecedor_id = p.fornecedor_id
    LEFT JOIN (
        SELECT 
            fornecedor_id,
            AVG(nota)  AS media_fornecedor,
            COUNT(*)   AS total_fornecedor
        FROM AvaliacoesFornecedor
        GROUP BY fornecedor_id
    ) af ON af.fornecedor_id = forn.fornecedor_id
    WHERE p.ativo = 1
";

if ($temFiltroBusca) {
    $sql .= " AND p.nome LIKE CONCAT('%', ?, '%') ";
}

$sql .= "
    GROUP BY 
        p.produto_id,
        p.nome,
        p.preco,
        p.estoque,
        p.categoria,
        p.img_principal,
        f.favorito_id,
        forn.fornecedor_id,
        forn.nome_fantasia,
        af.media_fornecedor,
        af.total_fornecedor
";

$stmt = $conexao->prepare($sql);

if ($temFiltroBusca) {
    $stmt->bind_param("is", $usuarioId, $termoBusca);
} else {
    $stmt->bind_param("i", $usuarioId);
}
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// URL da dashboard correta conforme papel
$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Feira Virtual • Cultiva+</title>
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
            right: 54px;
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
    <a href="index.php" class="logo">
        <i class='bx bx-leaf'></i>
        <span>Cultiva+</span>
    </a>

    <nav class="navbar">
        <a href="index.php" class="nav-link">Início</a>
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_favoritos.php" class="nav-link">Meus favoritos</a>
    </nav>

    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span>
                <?php
                    echo isset($_SESSION['usuario_nome'])
                        ? htmlspecialchars($_SESSION['usuario_nome'])
                        : 'Visitante';
                ?>
            </span>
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

        <a href="carrinho.php" class="cart-icon" style="text-decoration:none;">
            <i class='bx bx-cart'></i>
            <?php if ($total_itens_carrinho > 0): ?>
                <span class="cart-badge"><?php echo $total_itens_carrinho; ?></span>
            <?php endif; ?>
        </a>
    </div>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Feira Virtual</h1>
        <?php if ($temFiltroBusca): ?>
            <p>Mostrando produtos relacionados a: <strong><?php echo htmlspecialchars($termoBusca); ?></strong></p>
        <?php else: ?>
            <p>Veja os produtos disponíveis na horta comunitária.</p>
        <?php endif; ?>
    </section>

    <section class="feira-grid">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($p = $result->fetch_assoc()): ?>
                <article class="produto-card">
                    <div class="produto-img">
                        <?php if (!empty($p['img_principal'])): ?>
                            <img src="<?php echo htmlspecialchars($p['img_principal']); ?>" alt="Imagem do produto">
                        <?php else: ?>
                            <img src="img/produtos/placeholder.png" alt="Produto sem imagem">
                        <?php endif; ?>
                    </div>

                    <div class="produto-rating">
                        <?php
                            $media = (float)$p['media_nota'];
                            $total = (int)$p['total_avaliacoes'];
                        ?>
                        <span class="estrelas">
                            ★ <?php echo number_format($media, 1, ',', '.'); ?>
                        </span>
                        <span class="qtd-avaliacoes">
                            (<?php echo $total; ?> avaliação<?php echo $total == 1 ? '' : 'es'; ?>)
                        </span>
                    </div>

                    <div class="produto-info">
                        <?php $favorito = (int)$p['is_favorito'] === 1; ?>

                        <div class="produto-header-row">
                            <h3><?php echo htmlspecialchars($p['nome']); ?></h3>

                            <?php if (isset($_SESSION['usuario_id'])): ?>
                                <a href="toggle_favorito.php?produto_id=<?php echo (int)$p['produto_id']; ?>"
                                   class="btn-favorito <?php echo $favorito ? 'ativo' : ''; ?>"
                                   title="<?php echo $favorito ? 'Remover dos favoritos' : 'Adicionar aos favoritos'; ?>">
                                    <i class='bx <?php echo $favorito ? 'bxs-heart' : 'bx-heart'; ?>'></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php
                            $bemAvaliado = ($media >= 4.0 && $total >= 5);
                        ?>
                        <?php if ($bemAvaliado): ?>
                            <span class="badge-bem-avaliado">Bem avaliado</span>
                        <?php endif; ?>

                        <p class="produto-cat">
                            Categoria: <?php echo htmlspecialchars($p['categoria'] ?? '—'); ?>
                        </p>

                        <!-- Bloco de fornecedor -->
                        <?php if (!empty($p['fornecedor_id'])): ?>
                            <p class="produto-cat" style="margin-top:4px;">
                                Fornecedor:
                                <a href="fornecedor.php?id=<?php echo (int)$p['fornecedor_id']; ?>" class="nav-link">
                                    <?php echo htmlspecialchars($p['nome_fantasia'] ?? 'Fornecedor'); ?>
                                </a>
                                <?php
                                    $mf = (float)$p['media_fornecedor'];
                                    $tf = (int)$p['total_avaliacoes_fornecedor'];
                                ?>
                                <?php if ($tf > 0): ?>
                                    • ★ <?php echo number_format($mf, 1, ',', '.'); ?>
                                    (<?php echo $tf; ?> avaliação<?php echo $tf == 1 ? '' : 'es'; ?>)
                                <?php else: ?>
                                    • ainda sem avaliações
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <p class="produto-cat" style="margin-top:4px;">
                                Fornecedor: Horta comunitária
                            </p>
                        <?php endif; ?>

                        <div class="produto-meta">
                            <span class="produto-preco">
                                R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?>
                            </span>
                            <span class="produto-estoque">
                                Estoque: <?php echo (int)$p['estoque']; ?>
                            </span>
                        </div>

                        <form method="post" action="feira.php" class="form-carrinho">
                            <input type="hidden" name="acao" value="adicionar_carrinho">
                            <input type="hidden" name="produto_id" value="<?php echo (int)$p['produto_id']; ?>">

                            <div class="carrinho-row">
                                <input
                                    type="number"
                                    name="qtd"
                                    value="1"
                                    min="1"
                                    class="carrinho-qtd"
                                >
                                <button type="submit" class="btn btn-full">
                                    Adicionar ao carrinho
                                </button>
                            </div>
                        </form>

                        <p style="margin-top: 8px;">
                            <a href="avaliar_produto.php?produto_id=<?php echo (int)$p['produto_id']; ?>" class="nav-link">
                                Avaliar este produto
                            </a>
                        </p>
                        <p style="margin-top: 4px;">
                            <a href="receitas_comunidade.php" class="nav-link">
                                Receitas da comunidade
                            </a>
                        </p>
                    </div>
                </article>
            <?php endwhile; ?>

        <?php else: ?>
            <p>Não há produtos cadastrados na feira no momento.</p>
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
