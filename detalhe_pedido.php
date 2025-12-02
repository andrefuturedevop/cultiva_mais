<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = $_SESSION['usuario_id'];
$pedidoId  = (int)($_GET['pedido_id'] ?? 0);

/* Refazer pedido: jogar itens no carrinho */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'refazer_pedido') {
    // Garante que o pedido é do usuário logado
    $sqlCheck = "
        SELECT pedido_id
        FROM Pedidos
        WHERE pedido_id = ? AND usuario_id = ?
    ";
    $stmt = $conexao->prepare($sqlCheck);
    $stmt->bind_param("ii", $pedidoId, $usuarioId);
    $stmt->execute();
    $ok = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($ok) {
        // Busca itens do pedido incluindo dados atuais do produto
        $sqlItensRefazer = "
            SELECT 
                i.produto_id,
                i.quantidade,
                p.nome,
                p.preco,
                p.img_principal
            FROM ItensPedido i
            JOIN Produtos p ON p.produto_id = i.produto_id
            WHERE i.pedido_id = ?
        ";
        $stmt = $conexao->prepare($sqlItensRefazer);
        $stmt->bind_param("i", $pedidoId);
        $stmt->execute();
        $itensRes = $stmt->get_result();
        $stmt->close();

        if (!isset($_SESSION['carrinho'])) {
            $_SESSION['carrinho'] = [];
        }

        while ($it = $itensRes->fetch_assoc()) {
            $prodId = (int)$it['produto_id'];
            $qtd    = (int)$it['quantidade'];

            $nome  = $it['nome'];
            $preco = (float)$it['preco'];
            $img   = $it['img_principal'];

            $qtd_atual = $_SESSION['carrinho'][$prodId]['qtd'] ?? 0;
            $qtd_total = $qtd_atual + $qtd;

            $_SESSION['carrinho'][$prodId] = [
                'nome'  => $nome,
                'preco' => $preco,
                'qtd'   => $qtd_total,
                'img'   => $img
            ];
        }

        header("Location: carrinho.php");
        exit;
    }
}

/* Confere se o pedido é do usuário logado */
$sql = "
    SELECT pedido_id, data_pedido, status, valor_total
    FROM Pedidos
    WHERE pedido_id = ? AND usuario_id = ?
";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("ii", $pedidoId, $usuarioId);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pedido) {
    echo "Pedido não encontrado.";
    exit;
}

/* Buscar itens para exibição, incluindo a imagem */
$sqlItens = "
    SELECT 
        i.quantidade,
        i.preco_unitario,
        (i.quantidade * i.preco_unitario) AS subtotal,
        p.nome,
        p.img_principal
    FROM ItensPedido i
    JOIN Produtos p ON p.produto_id = i.produto_id
    WHERE i.pedido_id = ?
";
$stmt = $conexao->prepare($sqlItens);
$stmt->bind_param("i", $pedidoId);
$stmt->execute();
$itensResult = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Detalhes do pedido #<?php echo $pedidoId; ?> • Cultiva+</title>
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
        <a href="meus_pedidos.php" class="nav-link">Meus pedidos</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
    </nav>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Pedido #<?php echo (int)$pedido['pedido_id']; ?></h1>
        <p>
            Data: <?php echo date('d/m/Y H:i', strtotime($pedido['data_pedido'])); ?> •
            Status: <?php echo htmlspecialchars($pedido['status']); ?> •
            Total: R$ <?php echo number_format($pedido['valor_total'], 2, ',', '.'); ?>
        </p>
    </section>

    <form method="post" action="detalhe_pedido.php?pedido_id=<?php echo (int)$pedidoId; ?>" style="margin-top: 12px;">
        <input type="hidden" name="acao" value="refazer_pedido">
        <button type="submit" class="btn btn-full">
            Refazer este pedido
        </button>
    </form>

    <section class="perfil-vendedor-card" style="margin-top:16px;">
        <?php if (!$itensResult || $itensResult->num_rows === 0): ?>
            <p>Este pedido não possui itens cadastrados.</p>
        <?php else: ?>
            <ul class="lista-pedidos">
                <?php while ($item = $itensResult->fetch_assoc()): ?>
                    <?php
                        $img = $item['img_principal'] ?? '';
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
                            <span>Quantidade: <?php echo (int)$item['quantidade']; ?></span><br>
                            <span>Preço unitário: R$
                                <?php echo number_format((float)$item['preco_unitario'], 2, ',', '.'); ?>
                            </span>
                        </div>

                        <div class="pedido-valor">
                            R$ <?php echo number_format((float)$item['subtotal'], 2, ',', '.'); ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
