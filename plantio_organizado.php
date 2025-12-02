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
    // se quiser, pode mandar para outra página em vez de ecoar a mensagem
    echo "Você não tem permissão para acessar o Plantio Organizado. Apenas administradores ou feirantes.";
    exit;
}

$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

/* 1) Salvar novo plantio */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_plantio') {
    $cultura        = trim($_POST['cultura'] ?? '');
    $dataPlantio    = trim($_POST['data_plantio'] ?? '');
    $cicloDias      = (int)($_POST['ciclo_dias'] ?? 0);
    $qtdEstimada    = (float)($_POST['qtd_estimada'] ?? 0);
    $unidade        = trim($_POST['unidade'] ?? '');

    if ($cultura === '' || $dataPlantio === '' || $cicloDias <= 0 || $qtdEstimada <= 0 || $unidade === '') {
        $mensagem = "Preencha todos os campos do planejamento.";
    } else {
        // calcula previsão de colheita: data_plantio + ciclo_dias
        $dataColheita = date('Y-m-d', strtotime($dataPlantio . " + {$cicloDias} days"));

        $stmt = $conexao->prepare("
            INSERT INTO Plantios (cultura, data_plantio, ciclo_dias, qtd_estimada, unidade, status, previsao_colheita)
            VALUES (?, ?, ?, ?, ?, 'Semente', ?)
        ");
        $stmt->bind_param("ssidsd", $cultura, $dataPlantio, $cicloDias, $qtdEstimada, $unidade, $dataColheita);

        if ($stmt->execute()) {
            $mensagem = "Planejamento de plantio registrado com sucesso!";
        } else {
            $mensagem = "Erro ao salvar o plantio. Tente novamente.";
        }
        $stmt->close();
    }
}

/* 2) Buscar plantios atuais */
$sqlPlantios = "
    SELECT 
        plantio_id,
        cultura,
        data_plantio,
        ciclo_dias,
        qtd_estimada,
        unidade,
        status,
        previsao_colheita
    FROM Plantios
    ORDER BY data_plantio DESC
";
$plantios = $conexao->query($sqlPlantios);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Plantio Organizado • Cultiva+</title>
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
        <h1>Plantio Organizado</h1>
        <p>Planeje o que plantar em cada canteiro, evitando desperdícios e faltas.</p>
    </section>

    <section class="perfil-vendedor-card">
        <h2>Planejamento de novo plantio</h2>
        <p style="margin-bottom:10px;">
            Registre aqui os próximos cultivos da horta. Essas informações podem depois ser
            usadas no painel de gestão para acompanhar o ciclo de vida das culturas.
        </p>

        <?php if ($mensagem !== ''): ?>
            <p style="margin-bottom:10px;"><?php echo htmlspecialchars($mensagem); ?></p>
        <?php endif; ?>

        <form method="post" action="plantio_organizado.php" style="margin-top:10px;">
            <input type="hidden" name="acao" value="salvar_plantio">

            <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <div style="flex:2 1 260px;">
                    <label for="cultura">Nome da cultura</label>
                    <input type="text" id="cultura" name="cultura" placeholder="Ex: Cenoura Nantesa" required>
                </div>

                <div style="flex:1 1 200px;">
                    <label for="data_plantio">Data de plantio</label>
                    <input type="date" id="data_plantio" name="data_plantio" required>
                </div>

                <div style="flex:1 1 160px;">
                    <label for="ciclo_dias">Ciclo (dias)</label>
                    <input type="number" id="ciclo_dias" name="ciclo_dias" min="1" placeholder="Ex: 60" required>
                </div>

                <div style="flex:1 1 180px;">
                    <label for="qtd_estimada">Qtd. estimada</label>
                    <input type="number" id="qtd_estimada" name="qtd_estimada" min="0" step="0.1" placeholder="Ex: 20" required>
                </div>

                <div style="flex:1 1 160px;">
                    <label for="unidade">Unidade</label>
                    <input type="text" id="unidade" name="unidade" placeholder="Ex: maços, kg" required>
                </div>
            </div>

            <button type="submit" class="btn btn-full" style="margin-top:14px;">
                Registrar planejamento
            </button>
        </form>
    </section>

    <section class="perfil-vendedor-card" style="margin-top:20px;">
        <h2>Cultivos atuais</h2>
        <p class="produto-cat" style="margin-bottom:8px;">
            Lista dos plantios cadastrados e suas previsões de colheita.
        </p>

        <div class="table-responsive">
            <table class="tabela-cultivos">
                <thead>
                    <tr>
                        <th>Cultura</th>
                        <th>Data de plantio</th>
                        <th>Status</th>
                        <th>Prev. colheita</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($plantios && $plantios->num_rows > 0): ?>
                        <?php while ($p = $plantios->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p['cultura']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($p['data_plantio'])); ?></td>
                                <td><?php echo htmlspecialchars($p['status']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($p['previsao_colheita'])); ?></td>
                                <td>
                                    <span class="produto-cat">Detalhes em desenvolvimento</span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">Ainda não há plantios cadastrados.</td>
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
