<?php
session_start();
require 'config.php';

/* BLOQUEIO: só ADMINISTRADOR pode acessar Gestão da Horta */
if (!isset($_SESSION['usuario_id']) || ($_SESSION['role'] ?? 'CONSUMIDOR') !== 'ADMINISTRADOR') {
    header("Location: login.php");
    exit;
}

$nomeUser = $_SESSION['usuario_nome'] ?? 'Administrador';

/* 1) Indicadores de Plantio Organizado */
$totalCultivosPlanejados = 0;
$colheitasSemana = 0;

if ($conexao->query("SHOW TABLES LIKE 'Plantios'")->num_rows > 0) {
    $res = $conexao->query("SELECT COUNT(*) AS total FROM Plantios");
    $row = $res->fetch_assoc();
    $totalCultivosPlanejados = (int)$row['total'];

    $inicioSemana = date('Y-m-d 00:00:00', strtotime('monday this week'));
    $fimSemana    = date('Y-m-d 23:59:59', strtotime('sunday this week'));

    $stmt = $conexao->prepare("
        SELECT COUNT(*) AS total
        FROM Plantios
        WHERE previsao_colheita BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $inicioSemana, $fimSemana);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $colheitasSemana = (int)$row['total'];
    $stmt->close();
}

/* 2) Indicadores de Irrigação e Manutenção */
$atividadesHoje = 0;
$pendentesAtividade = 0;

if ($conexao->query("SHOW TABLES LIKE 'AtividadesIrrigacao'")->num_rows > 0) {
    $hojeInicio = date('Y-m-d 00:00:00');
    $hojeFim    = date('Y-m-d 23:59:59');

    $stmt = $conexao->prepare("
        SELECT COUNT(*) AS total
        FROM AtividadesIrrigacao
        WHERE data_hora BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $hojeInicio, $hojeFim);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $atividadesHoje = (int)$row['total'];
    $stmt->close();

    $res = $conexao->query("
        SELECT COUNT(*) AS total
        FROM AtividadesIrrigacao
        WHERE status = 'Pendente'
    ");
    $row = $res->fetch_assoc();
    $pendentesAtividade = (int)$row['total'];
}

/* 3) Indicadores de Colheita e Feira */
$produtosEmEstoque = 0;
$pedidosPendentes  = 0;

if ($conexao->query("SHOW TABLES LIKE 'Colheitas'")->num_rows > 0) {
    $res = $conexao->query("
        SELECT COUNT(DISTINCT produto) AS total_produtos
        FROM Colheitas
    ");
    $row = $res->fetch_assoc();
    $produtosEmEstoque = (int)$row['total_produtos'];
}

if ($conexao->query("SHOW TABLES LIKE 'Pedidos'")->num_rows > 0) {
    $res = $conexao->query("
        SELECT COUNT(*) AS pendentes
        FROM Pedidos
        WHERE status = 'PENDENTE'
    ");
    $row = $res->fetch_assoc();
    $pedidosPendentes = (int)$row['pendentes'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gestão da Horta • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-icons {
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
        }
        .icon-chip {
            width: 40px;
            height: 24px;
            border-radius: 999px;
            background: rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .icon-chip i,
        .header-icons a i,
        .header-icons button i {
            color: #ffffff;
            font-size: 1.3rem;
        }
        .icon-btn {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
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
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="gestao_horta.php" class="nav-link">Gestão da Horta</a>
    </nav>
    <div class="header-icons">
        <div class="icon-chip" title="<?php echo htmlspecialchars($nomeUser); ?>">
            <i class='bx bx-user'></i>
        </div>
        <form method="post" action="logout.php" style="margin:0;">
            <button type="submit" class="icon-btn" title="Sair">
                <i class='bx bx-log-out'></i>
            </button>
        </form>
    </div>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Gestão da Horta Comunitária</h1>
        <p>Acompanhe plantios, tarefas de manutenção e colheitas em um único painel.</p>
    </section>

    <section class="perfil-vendedor-card">
        <h2>Visão geral rápida</h2>

        <div class="gestao-grid">
            <div class="gestao-card">
                <h3>Plantio Organizado</h3>
                <p class="gestao-desc">Planejamento de cultivos e ciclos.</p>
                <div class="gestao-metrics">
                    <span>Cultivos planejados: <strong><?php echo $totalCultivosPlanejados; ?></strong></span>
                    <span>Colheitas na semana: <strong><?php echo $colheitasSemana; ?></strong></span>
                </div>
                <a href="plantio_organizado.php" class="btn btn-full gestao-btn">Ir para Plantio</a>
            </div>

            <div class="gestao-card">
                <h3>Irrigação e manutenção</h3>
                <p class="gestao-desc">Registro de irrigações e tarefas.</p>
                <div class="gestao-metrics">
                    <span>Atividades de hoje: <strong><?php echo $atividadesHoje; ?></strong></span>
                    <span>Pendentes: <strong><?php echo $pendentesAtividade; ?></strong></span>
                </div>
                <a href="irrigacao_controlada.php" class="btn btn-full gestao-btn">Ir para Irrigação</a>
            </div>

            <div class="gestao-card">
                <h3>Colheita e Feira</h3>
                <p class="gestao-desc">Estoque e produtos na feira.</p>
                <div class="gestao-metrics">
                    <span>Produtos em estoque: <strong><?php echo $produtosEmEstoque; ?></strong></span>
                    <span>Pedidos pendentes: <strong><?php echo $pedidosPendentes; ?></strong></span>
                </div>
                <a href="colheita_feira.php" class="btn btn-full gestao-btn">Ir para Colheita</a>
            </div>
        </div>
    </section>
</main>

</body>
</html>
