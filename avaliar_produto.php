<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId  = $_SESSION['usuario_id'];
$produtoId  = (int) ($_GET['produto_id'] ?? 0);
$mensagem   = "";

// Se veio POST, salvar a avaliação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produtoId = (int) ($_POST['produto_id'] ?? 0);
    $nota      = (int) ($_POST['nota'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? "");

    if ($produtoId > 0 && $nota >= 1 && $nota <= 5) {
        $stmt = $conexao->prepare("
            INSERT INTO Avaliacoes (produto_id, usuario_id, nota, comentario)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iiis", $produtoId, $usuarioId, $nota, $comentario);
        $stmt->execute();
        $stmt->close();

        $mensagem = "Avaliação registrada com sucesso!";
    } else {
        $mensagem = "Dados inválidos. Escolha uma nota entre 1 e 5.";
    }
}

// Buscar dados básicos do produto
$nomeProduto = "";
if ($produtoId > 0) {
    $stmt = $conexao->prepare("SELECT nome FROM Produtos WHERE produto_id = ?");
    $stmt->bind_param("i", $produtoId);
    $stmt->execute();
    $stmt->bind_result($nomeProduto);
    $stmt->fetch();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Avaliar produto • Cultiva+</title>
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
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="dashboard.php" class="nav-link">Dashboard</a>
    </nav>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Avaliar produto</h1>
        <p>Produto: <?php echo htmlspecialchars($nomeProduto ?: 'Desconhecido'); ?></p>
        <?php if ($mensagem): ?>
            <p><?php echo htmlspecialchars($mensagem); ?></p>
        <?php endif; ?>
    </section>

    <section class="perfil-vendedor-card">
        <form method="post" action="avaliar_produto.php">
            <input type="hidden" name="produto_id" value="<?php echo (int)$produtoId; ?>">

            <label for="nota">Nota (1 a 5):</label>
            <select name="nota" id="nota" required>
                <option value="">Selecione...</option>
                <option value="1">1 - Muito ruim</option>
                <option value="2">2 - Ruim</option>
                <option value="3">3 - Ok</option>
                <option value="4">4 - Bom</option>
                <option value="5">5 - Excelente</option>
            </select>

            <label for="comentario">Comentário (opcional):</label>
            <textarea name="comentario" id="comentario" rows="4" placeholder="Escreva seu comentário..."></textarea>

            <button type="submit" class="btn btn-full" style="margin-top: 12px;">
                Enviar avaliação
            </button>
        </form>
    </section>
</main>

</body>
</html>
