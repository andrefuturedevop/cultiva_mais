<?php
session_start();
$carrinho = $_SESSION['carrinho'] ?? [];
$total_geral = 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Carrinho • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="header">
    <a href="index.html" class="logo">
        <i class='bx bx-leaf'></i>
        <span>Cultiva+</span>
    </a>

    <nav class="navbar">
        <a href="index.html" class="nav-link">Site público</a>
        <a href="dashboard.php" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_favoritos.php" class="nav-link">Meus favoritos</a>
    </nav>

    <div class="header-icons">
        <span class="user-mini">
            <i class='bx bx-user'></i>
            <span>
                <?php echo isset($_SESSION['nome']) ? htmlspecialchars($_SESSION['nome']) : 'Visitante'; ?>
            </span>
        </span>
        <span class="cart-icon">
            <i class='bx bx-cart'></i>
        </span>
    </div>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Seu carrinho (visual)</h1>
        <p>Itens selecionados para compra.</p>
    </section>

    <?php if (empty($carrinho)): ?>
        <p>Seu carrinho ainda está vazio.</p>
    <?php else: ?>
        <section class="lista-pedidos">
            <?php foreach ($carrinho as $id => $item): ?>
                <?php
                    $qtd      = (int)($item['qtd'] ?? 0);
                    $preco    = (float)($item['preco'] ?? 0);
                    $subtotal = $qtd * $preco;
                    $total_geral += $subtotal;
                ?>
                <article class="pedido-item">
                    <div>
                        <strong><?php echo htmlspecialchars($item['nome']); ?></strong><br>
                        <span>Quantidade: <?php echo $qtd; ?></span><br>
                        <span>Preço unitário: R$
                            <?php echo number_format($preco, 2, ',', '.'); ?>
                        </span>
                    </div>
                    <div class="pedido-valor">
                        R$ <?php echo number_format($subtotal, 2, ',', '.'); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="cart-total">
            <h2>Total</h2>
            <p>R$ <?php echo number_format($total_geral, 2, ',', '.'); ?></p>
        </section>
    <?php endif; ?>
</main>

</body>
</html>
