<?php
session_start();
require 'config.php';

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

$carrinho    = $_SESSION['carrinho'];
$total_geral = 0;

/* 1) Atualizar quantidades / remover itens */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'atualizar_carrinho') {

    if (!empty($_POST['qtd']) && is_array($_POST['qtd'])) {
        foreach ($_POST['qtd'] as $produtoId => $qtd) {
            $produtoId = (int)$produtoId;
            $qtd       = (int)$qtd;

            if ($qtd <= 0) {
                unset($_SESSION['carrinho'][$produtoId]);
            } else {
                if (isset($_SESSION['carrinho'][$produtoId])) {
                    $_SESSION['carrinho'][$produtoId]['qtd'] = $qtd;
                }
            }
        }
    }

    $carrinho = $_SESSION['carrinho'];
}

/* 2) Confirmar pedido (salvar no banco) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'confirmar_pedido') {

    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit;
    }

    if (empty($carrinho)) {
        header("Location: carrinho.php");
        exit;
    }

    $usuarioId   = (int)$_SESSION['usuario_id'];
    $totalPedido = 0;

    foreach ($carrinho as $item) {
        $qtd   = (int)($item['qtd'] ?? 0);
        $preco = (float)($item['preco'] ?? 0);
        $totalPedido += $qtd * $preco;
    }

    $stmt = $conexao->prepare(
        "INSERT INTO Pedidos (usuario_id, data_pedido, status, valor_total)
         VALUES (?, NOW(), 'PENDENTE', ?)"
    );
    $stmt->bind_param("id", $usuarioId, $totalPedido);
    $stmt->execute();
    $pedidoId = $stmt->insert_id;
    $stmt->close();

    $stmtItem = $conexao->prepare(
        "INSERT INTO ItensPedido (pedido_id, produto_id, quantidade, preco_unitario, subtotal)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($carrinho as $produtoId => $item) {
        $qtd   = (int)($item['qtd'] ?? 0);
        $preco = (float)($item['preco'] ?? 0);
        $sub   = $qtd * $preco;

        $stmtItem->bind_param("iiidd", $pedidoId, $produtoId, $qtd, $preco, $sub);
        $stmtItem->execute();
    }

    $stmtItem->close();

    $_SESSION['carrinho'] = [];
    $carrinho = [];

    header("Location: carrinho.php?sucesso=1");
    exit;
}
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
        <a href="carrinho.php" class="cart-icon" style="text-decoration:none;">
            <i class='bx bx-cart'></i>
        </a>
    </div>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Seu carrinho</h1>
        <p>Itens selecionados para compra.</p>
    </section>

    <?php if (empty($carrinho)): ?>
        <p>Seu carrinho ainda está vazio.</p>
    <?php else: ?>

        <!-- Form para atualizar quantidades / remover itens -->
        <form method="post" action="carrinho.php">
            <input type="hidden" name="acao" value="atualizar_carrinho">

            <section class="lista-pedidos">
                <?php foreach ($carrinho as $id => $item): ?>
                    <?php
                        $qtd      = (int)($item['qtd'] ?? 0);
                        $preco    = (float)($item['preco'] ?? 0);
                        $subtotal = $qtd * $preco;
                        $total_geral += $subtotal;

                        $img = $item['img'] ?? '';
                        if (empty($img)) {
                            $img = 'img/produtos/placeholder.png';
                        }
                    ?>
                    <article class="pedido-item">
                        <div class="produto-img" style="width:80px;height:80px;flex-shrink:0;">
                            <img src="<?php echo htmlspecialchars($img); ?>" alt="Imagem do produto">
                        </div>

                        <div>
                            <strong><?php echo htmlspecialchars($item['nome']); ?></strong><br>
                            <span style="display:inline-flex;align-items:center;gap:6px;margin-top:4px;">
                                Quantidade:
                                <input
                                    type="number"
                                    name="qtd[<?php echo (int)$id; ?>]"
                                    min="1"
                                    value="<?php echo $qtd; ?>"
                                    class="carrinho-qtd"
                                    style="width:56px;text-align:center;"
                                >
                            </span><br>
                            <span>Preço unitário: R$
                                <?php echo number_format($preco, 2, ',', '.'); ?>
                            </span>
                        </div>

                        <div class="pedido-valor">
                            R$ <?php echo number_format($subtotal, 2, ',', '.'); ?><br>
                            <button
                                type="submit"
                                name="qtd[<?php echo (int)$id; ?>]"
                                value="0"
                                class="btn"
                                style="margin-top:8px;padding:6px 14px;font-size:12px;"
                            >
                                Remover
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="cart-total">
                <h2>Total</h2>
                <p>R$ <?php echo number_format($total_geral, 2, ',', '.'); ?></p>

                <button class="btn" type="submit">
                    Atualizar carrinho
                </button>
        </form>

                <form method="post" action="carrinho.php" style="margin-top:10px;">
                    <input type="hidden" name="acao" value="confirmar_pedido">
                    <button class="btn btn-full" type="submit">
                        Confirmar pedido
                    </button>
                </form>
            </section>

    <?php endif; ?>
</main>

</body>
</html>
