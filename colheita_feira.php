<?php
session_start();
require 'config.php';

$mensagem = "";

/* BLOQUEIO: só ADMINISTRADOR ou FEIRANTE podem acessar */
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
$role = $_SESSION['role'] ?? 'CONSUMIDOR';
if (!in_array($role, ['ADMINISTRADOR', 'FEIRANTE'], true)) {
    echo "Você não tem permissão para acessar Gestão de Colheita e Feira. Apenas administradores ou feirantes.";
    exit;
}

// papel do usuário (dashboard correta)
$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

/* 1) Salvar nova colheita */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_colheita') {
    $produto      = trim($_POST['produto'] ?? '');
    $quantidade   = (float)($_POST['quantidade_colhida'] ?? 0);
    $unidade      = trim($_POST['unidade_colheita'] ?? '');
    $membroResp   = trim($_POST['membro_resp'] ?? '');
    $dataColheita = trim($_POST['data_colheita'] ?? '');

    if ($produto === '' || $quantidade <= 0 || $unidade === '' || $membroResp === '' || $dataColheita === '') {
        $mensagem = "Preencha todos os campos da colheita.";
    } else {
        $stmt = $conexao->prepare("
            INSERT INTO Colheitas (produto, quantidade, unidade, membro_resp, data_colheita)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sdsss", $produto, $quantidade, $unidade, $membroResp, $dataColheita);

        if ($stmt->execute()) {
            $mensagem = "Colheita registrada com sucesso!";
        } else {
            $mensagem = "Erro ao registrar colheita. Tente novamente.";
        }
        $stmt->close();
    }
}

/* 2) Estoque para venda (soma das colheitas por produto) */
$sqlEstoque = "
    SELECT 
        produto,
        SUM(quantidade) AS total_qtd,
        unidade
    FROM Colheitas
    GROUP BY produto, unidade
    ORDER BY produto
";
$estoque = $conexao->query($sqlEstoque);

/* 3) Resumo do mês atual */
$inicioMes = date('Y-m-01 00:00:00');
$fimMes    = date('Y-m-t 23:59:59');

$sqlTotalColhido = "
    SELECT COALESCE(SUM(quantidade), 0) AS total
    FROM Colheitas
    WHERE data_colheita BETWEEN ? AND ?
";
$stmt = $conexao->prepare($sqlTotalColhido);
$stmt->bind_param("ss", $inicioMes, $fimMes);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$totalColhidoMes = (float)$res['total'];
$stmt->close();

/* Total vendido e pedidos pendentes: usando tabelas de Pedidos, se existirem */
$totalVendidoMes = 0;
$totalPendentes  = 0;

if ($conexao && $conexao->query("SHOW TABLES LIKE 'Pedidos'")->num_rows > 0) {
    // Exemplo: soma valor_total dos pedidos CONCLUIDOS no mês
    $sqlVendidos = "
        SELECT COALESCE(SUM(valor_total), 0) AS total
        FROM Pedidos
        WHERE status = 'CONCLUIDO'
          AND data_pedido BETWEEN ? AND ?
    ";
    $stmt = $conexao->prepare($sqlVendidos);
    $stmt->bind_param("ss", $inicioMes, $fimMes);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $totalVendidoMes = (float)$res['total'];
    $stmt->close();

    // Pedidos pendentes
    $sqlPendentes = "SELECT COUNT(*) AS pendentes FROM Pedidos WHERE status = 'PENDENTE'";
    $res = $conexao->query($sqlPendentes)->fetch_assoc();
    $totalPendentes = (int)$res['pendentes'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gestão de Colheita e Feira • Cultiva+</title>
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
            right: 0;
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
        <a href="gestao_horta.php" class="nav-link">Gestão da Horta</a>
    </nav>
    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário'); ?></span>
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
        <h1>Gestão de Colheita e Feira</h1>
        <p>Acompanhe a colheita e organize as vendas na feira comunitária.</p>
    </section>

    <section class="perfil-vendedor-card">
        <h2>Registrar colheita</h2>
        <p style="margin-bottom:10px;">
            Use este formulário para registrar o que foi colhido. Essas informações
            podem alimentar o estoque de produtos disponíveis na Feira Virtual.
        </p>

        <?php if ($mensagem !== ''): ?>
            <p style="margin-bottom:10px;"><?php echo htmlspecialchars($mensagem); ?></p>
        <?php endif; ?>

        <form method="post" action="colheita_feira.php">
            <input type="hidden" name="acao" value="salvar_colheita">
            <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <div style="flex:1 1 220px;">
                    <label for="produto">Produto</label>
                    <input type="text" id="produto" name="produto" placeholder="Ex.: Cenoura" required>
                </div>
                <div style="flex:1 1 160px;">
                    <label for="quantidade_colhida">Quantidade colhida</label>
                    <input type="number" id="quantidade_colhida" name="quantidade_colhida" min="0" step="0.1" placeholder="Ex.: 15" required>
                </div>
                <div style="flex:1 1 140px;">
                    <label for="unidade_colheita">Unidade</label>
                    <input type="text" id="unidade_colheita" name="unidade_colheita" placeholder="kg, maços, un." required>
                </div>
                <div style="flex:1 1 200px;">
                    <label for="membro_resp">Responsável</label>
                    <input type="text" id="membro_resp" name="membro_resp" placeholder="Nome de quem colheu" required>
                </div>
                <div style="flex:1 1 200px;">
                    <label for="data_colheita">Data da colheita</label>
                    <input type="datetime-local" id="data_colheita" name="data_colheita" required>
                </div>
            </div>

            <button type="submit" class="btn btn-full" style="margin-top:14px;">
                Registrar colheita
            </button>
        </form>
    </section>

    <section class="perfil-vendedor-card" style="margin-top:20px;">
        <h2>Resumo do mês</h2>
        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Total colhido</h3>
                <p><strong><?php echo number_format($totalColhidoMes, 1, ',', '.'); ?></strong> (soma em todas as unidades).</p>
            </div>
            <div class="perfil-info-item">
                <h3>Total vendido</h3>
                <p><strong>R$ <?php echo number_format($totalVendidoMes, 2, ',', '.'); ?></strong> em pedidos concluídos.</p>
            </div>
            <div class="perfil-info-item">
                <h3>Pedidos pendentes</h3>
                <p><strong><?php echo $totalPendentes; ?></strong> aguardando processamento.</p>
            </div>
        </div>
    </section>

    <section class="perfil-vendedor-card" style="margin-top:20px;">
        <h2>Estoque geral para a feira</h2>
        <p class="produto-cat" style="margin-bottom:8px;">
            Quantidade total colhida por produto, para ajudar a planejar a oferta na Feira Virtual.
        </p>

        <div class="table-responsive">
            <table class="tabela-atividades">
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Quantidade</th>
                        <th>Unidade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($estoque && $estoque->num_rows > 0): ?>
                        <?php while ($e = $estoque->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($e['produto']); ?></td>
                                <td><?php echo number_format($e['total_qtd'], 1, ',', '.'); ?></td>
                                <td><?php echo htmlspecialchars($e['unidade']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3">Ainda não há colheitas registradas para cálculo de estoque.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
