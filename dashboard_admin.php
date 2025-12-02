<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id']) || ($_SESSION['role'] ?? 'CONSUMIDOR') !== 'ADMINISTRADOR') {
    header("Location: login.php");
    exit;
}

$nomeUsuario  = $_SESSION['usuario_nome'] ?? 'Administrador';
$papelUsuario = 'ADMINISTRADOR';

// Indicadores principais
$totalUsuarios = 0;
$totalProdutosAtivos = 0;
$totalPedidos = 0;
$totalVendas = 0.0;

if ($conexao->query("SHOW TABLES LIKE 'Usuarios'")->num_rows > 0) {
    $res = $conexao->query("SELECT COUNT(*) AS total FROM Usuarios WHERE ativo = 1");
    $row = $res->fetch_assoc();
    $totalUsuarios = (int)$row['total'];
}

if ($conexao->query("SHOW TABLES LIKE 'Produtos'")->num_rows > 0) {
    $res = $conexao->query("SELECT COUNT(*) AS total FROM Produtos WHERE ativo = 1");
    $row = $res->fetch_assoc();
    $totalProdutosAtivos = (int)$row['total'];
}

if ($conexao->query("SHOW TABLES LIKE 'Pedidos'")->num_rows > 0) {
    $res = $conexao->query("SELECT COUNT(*) AS total, COALESCE(SUM(valor_total),0) AS soma FROM Pedidos");
    $row = $res->fetch_assoc();
    $totalPedidos = (int)$row['total'];
    $totalVendas  = (float)$row['soma'];
}

// Mural: Cultivos atuais
$cultivos = [];
if ($conexao->query("SHOW TABLES LIKE 'Plantios'")->num_rows > 0) {
    $sql = "
        SELECT cultura, data_plantio, previsao_colheita, status
        FROM Plantios
        ORDER BY data_plantio DESC
        LIMIT 5
    ";
    $res = $conexao->query($sql);
    while ($p = $res->fetch_assoc()) {
        $cultivos[] = $p;
    }
}

// Mural: Atividades recentes
$atividades = [];
if ($conexao->query("SHOW TABLES LIKE 'AtividadesIrrigacao'")->num_rows > 0) {
    $sql = "
        SELECT descricao, responsavel, data_hora, status
        FROM AtividadesIrrigacao
        ORDER BY data_hora DESC
        LIMIT 5
    ";
    $res = $conexao->query($sql);
    while ($a = $res->fetch_assoc()) {
        $atividades[] = $a;
    }
}

// Mural: Colheitas
$colheitas = [];
if ($conexao->query("SHOW TABLES LIKE 'Colheitas'")->num_rows > 0) {
    $sql = "
        SELECT produto, quantidade, unidade, membro_resp, data_colheita
        FROM Colheitas
        ORDER BY data_colheita DESC
        LIMIT 5
    ";
    $res = $conexao->query($sql);
    while ($c = $res->fetch_assoc()) {
        $colheitas[] = $c;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin • Cultiva+</title>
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
        <a href="index.html" class="nav-link">Início</a>
        <a href="dashboard_admin.php" class="nav-link">Dashboard admin</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_pedidos.php" class="nav-link">Meus pedidos</a>
    </nav>
    <div class="header-icons">
        <span class="perfil-badge">
            <i class='bx bx-user'></i>
            <?php echo htmlspecialchars($nomeUsuario); ?>
        </span>
    </div>
</header>

<main class="dash-main">

    <!-- Cabeçalho com perfil -->
    <section class="perfil-vendedor-card">
        <div class="perfil-header">
            <div class="perfil-avatar">
                <i class='bx bx-user'></i>
            </div>
            <div>
                <h2>Olá, <?php echo htmlspecialchars($nomeUsuario); ?> 👋</h2>
                <p class="perfil-role">Perfil: <?php echo htmlspecialchars($papelUsuario); ?></p>
                <p class="perfil-email">Bem-vindo ao painel administrativo do Cultiva+. Aqui você acompanha a horta e a feira comunitária.</p>
            </div>
        </div>

        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Usuários cadastrados</h3>
                <p><strong><?php echo $totalUsuarios; ?></strong> com acesso ao Cultiva+.</p>
            </div>
            <div class="perfil-info-item">
                <h3>Produtos ativos</h3>
                <p><strong><?php echo $totalProdutosAtivos; ?></strong> disponíveis na feira virtual.</p>
            </div>
            <div class="perfil-info-item">
                <h3>Pedidos registrados</h3>
                <p><strong><?php echo $totalPedidos; ?></strong> pedidos.<br>
                   Total em vendas: <strong>R$ <?php echo number_format($totalVendas, 2, ',', '.'); ?></strong></p>
            </div>
        </div>
    </section>

    <!-- Atalhos principais admin -->
    <section class="dash-grid">
        <a href="feira.php" class="dash-card">
            <i class='bx bx-store-alt'></i>
            <h3>Abrir Feira Virtual</h3>
            <p>Ver produtos disponíveis e pedidos na feira.</p>
        </a>

        <a href="meus_produtos.php" class="dash-card">
            <i class='bx bx-package'></i>
            <h3>Meus produtos</h3>
            <p>Cadastrar e gerenciar os produtos da feira.</p>
        </a>

        <a href="meus_pedidos.php" class="dash-card">
            <i class='bx bx-clipboard'></i>
            <h3>Meus pedidos</h3>
            <p>Visualizar o histórico de pedidos.</p>
        </a>

        <a href="fornecedores_admin.php" class="dash-card">
            <i class='bx bx-id-card'></i>
            <h3>Fornecedores</h3>
            <p>Gerenciar cadastro de fornecedores da horta.</p>
        </a>

        <a href="solicitacoes_admin.php" class="dash-card">
            <i class='bx bx-crown'></i>
            <h3>Solicitações de admin</h3>
            <p>Ver e aprovar pedidos de acesso administrador.</p>
        </a>

        <a href="plantio_organizado.php" class="dash-card">
            <i class='bx bx-leaf'></i>
            <h3>Plantio organizado</h3>
            <p>Planejar e acompanhar os cultivos.</p>
        </a>

        <a href="irrigacao_controlada.php" class="dash-card">
            <i class='bx bx-droplet'></i>
            <h3>Irrigação controlada</h3>
            <p>Registrar e acompanhar as rotinas de irrigação.</p>
        </a>

        <a href="colheita_feira.php" class="dash-card">
            <i class='bx bx-basket'></i>
            <h3>Colheita & feira</h3>
            <p>Conectar colheitas com a oferta na feira virtual.</p>
        </a>

        <a href="receitas_comunidade.php" class="dash-card">
            <i class='bx bx-food-menu'></i>
            <h3>Receitas da comunidade</h3>
            <p>Ver como a comunidade utiliza os produtos da horta.</p>
        </a>
    </section>

    <!-- Mural 3 colunas -->
    <section class="perfil-vendedor-card">
        <h2>Mural da horta</h2>
        <p class="produto-cat" style="margin-bottom:8px;">
            Resumo rápido dos principais movimentos da horta.
        </p>

        <div class="mural-3col">
            <!-- Cultivos atuais -->
            <div class="mural-col">
                <h3>Cultivos atuais</h3>
                <?php if (count($cultivos) > 0): ?>
                    <ul class="mural-list">
                        <?php foreach ($cultivos as $p): ?>
                            <li class="mural-item">
                                <div class="mural-top">
                                    <span class="mural-nome"><?php echo htmlspecialchars($p['cultura']); ?></span>
                                    <span class="mural-data">Plantio: <?php echo date('d/m', strtotime($p['data_plantio'])); ?></span>
                                </div>
                                <div class="mural-msg">
                                    Status: <?php echo htmlspecialchars($p['status']); ?><br>
                                    Prev. colheita: <?php echo date('d/m/Y', strtotime($p['previsao_colheita'])); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mural-vazio">Nenhum plantio registrado ainda.</p>
                <?php endif; ?>
            </div>

            <!-- Atividades recentes -->
            <div class="mural-col">
                <h3>Atividades recentes</h3>
                <?php if (count($atividades) > 0): ?>
                    <ul class="mural-list">
                        <?php foreach ($atividades as $a): ?>
                            <li class="mural-item">
                                <div class="mural-top">
                                    <span class="mural-nome"><?php echo htmlspecialchars($a['responsavel']); ?></span>
                                    <span class="mural-data"><?php echo date('d/m H:i', strtotime($a['data_hora'])); ?></span>
                                </div>
                                <div class="mural-msg">
                                    <?php echo htmlspecialchars($a['descricao']); ?><br>
                                    Status: <?php echo htmlspecialchars($a['status']); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mural-vazio">Nenhuma atividade registrada hoje.</p>
                <?php endif; ?>
            </div>

            <!-- Colheita e Feira -->
            <div class="mural-col">
                <h3>Colheita e Feira</h3>
                <?php if (count($colheitas) > 0): ?>
                    <ul class="mural-list">
                        <?php foreach ($colheitas as $c): ?>
                            <li class="mural-item">
                                <div class="mural-top">
                                    <span class="mural-nome"><?php echo htmlspecialchars($c['produto']); ?></span>
                                    <span class="mural-data"><?php echo date('d/m H:i', strtotime($c['data_colheita'])); ?></span>
                                </div>
                                <div class="mural-msg">
                                    Quantidade: <?php echo number_format($c['quantidade'], 2, ',', '.'); ?>
                                    <?php echo htmlspecialchars($c['unidade']); ?><br>
                                    Responsável: <?php echo htmlspecialchars($c['membro_resp']); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mural-vazio">Ainda não há colheitas registradas.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

</main>

</body>
</html>
