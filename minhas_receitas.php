<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = $_SESSION['usuario_id'];

$sql = "
    SELECT 
        log_id,
        produto,
        pergunta,
        data_hora
    FROM ReceitasLog
    WHERE usuario_id = ?
    ORDER BY data_hora DESC
    LIMIT 20
";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$logs = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Minhas receitas sugeridas • Cultiva+</title>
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
        <a href="dashboard.php" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="minhas_receitas.php" class="nav-link">Minhas receitas</a>
    </nav>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Minhas receitas sugeridas</h1>
        <p>Últimas consultas que você fez ao módulo de receitas inteligentes.</p>
    </section>

    <section class="perfil-vendedor-card">
        <?php if ($logs->num_rows === 0): ?>
            <p>Você ainda não pediu nenhuma sugestão de receita.</p>
        <?php else: ?>
            <ul class="lista-pedidos">
                <?php while ($row = $logs->fetch_assoc()): ?>
                    <li class="pedido-item">
                        <div>
                            <strong>
                                <?php echo htmlspecialchars($row['produto'] ?? 'Ingredientes livres'); ?>
                            </strong><br>
                            <span>
                                Pergunta: <?php echo htmlspecialchars($row['pergunta']); ?>
                            </span><br>
                            <span>
                                Em: <?php echo date('d/m/Y H:i', strtotime($row['data_hora'])); ?>
                            </span>
                        </div>
                        <div>
                            <a href="receitas_comunidade.php" class="nav-link">Receitas da comunidade</a>

                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
