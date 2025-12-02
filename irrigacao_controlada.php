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
    echo "Você não tem permissão para acessar Irrigação e Manutenção. Apenas administradores ou feirantes.";
    exit;
}

// papel do usuário para dashboard
$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

/* 1) Salvar nova atividade de irrigação/manutenção */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_atividade') {
    $descricao   = trim($_POST['descricao_atividade'] ?? '');
    $responsavel = trim($_POST['responsavel'] ?? '');
    $dataHora    = trim($_POST['data_hora'] ?? '');
    $status      = trim($_POST['status'] ?? 'pendente');

    if ($descricao === '' || $responsavel === '' || $dataHora === '') {
        $mensagem = "Preencha descrição, responsável e data/hora da atividade.";
    } else {
        $statusBanco = ($status === 'concluida') ? 'Concluída' : 'Pendente';

        $stmt = $conexao->prepare("
            INSERT INTO AtividadesIrrigacao (descricao, responsavel, data_hora, status)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("ssss", $descricao, $responsavel, $dataHora, $statusBanco);

        if ($stmt->execute()) {
            $mensagem = "Atividade registrado com sucesso!";
        } else {
            $mensagem = "Erro ao registrar atividade. Tente novamente.";
        }
        $stmt->close();
    }
}

/* 2) Buscar atividades recentes */
$sqlAtividades = "
    SELECT 
        atividade_id,
        descricao,
        responsavel,
        data_hora,
        status
    FROM AtividadesIrrigacao
    ORDER BY data_hora DESC
    LIMIT 20
";
$atividades = $conexao->query($sqlAtividades);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Irrigação e Manutenção • Cultiva+</title>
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
        <h1>Irrigação e Manutenção</h1>
        <p>Registre quem regou, quando e quais áreas receberam água.</p>
    </section>

    <section class="perfil-vendedor-card">
        <h2>Registro rápido de atividade</h2>
        <p style="margin-bottom:10px;">
            Use este formulário para registrar rapidamente irrigações e outras tarefas de manutenção.
            O histórico detalhado fica registrado abaixo.
        </p>

        <?php if ($mensagem !== ''): ?>
            <p style="margin-bottom:10px;"><?php echo htmlspecialchars($mensagem); ?></p>
        <?php endif; ?>

        <form method="post" action="irrigacao_controlada.php">
            <input type="hidden" name="acao" value="salvar_atividade">

            <label for="descricao_atividade">O que foi feito?</label>
            <textarea
                id="descricao_atividade"
                name="descricao_atividade"
                rows="3"
                placeholder="Ex.: Reguei o canteiro 3 e adubei o 4."
                style="margin-bottom:10px;"
                required
            ></textarea>

            <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <div style="flex:1 1 200px;">
                    <label for="responsavel">Responsável</label>
                    <input type="text" id="responsavel" name="responsavel" placeholder="Ex.: Ana" required>
                </div>
                <div style="flex:1 1 220px;">
                    <label for="data_hora">Data e hora</label>
                    <input type="datetime-local" id="data_hora" name="data_hora" required>
                </div>
                <div style="flex:1 1 160px;">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="pendente">Pendente</option>
                        <option value="concluida">Concluída</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-full" style="margin-top:14px;">
                Registrar atividade
            </button>
        </form>
    </section>

    <section class="perfil-vendedor-card" style="margin-top:20px;">
        <h2>Atividades recentes</h2>
        <p class="produto-cat" style="margin-bottom:8px;">
            Últimas tarefas registradas na horta.
        </p>

        <div class="table-responsive">
            <table class="tabela-atividades">
                <thead>
                    <tr>
                        <th>Atividade</th>
                        <th>Quem fez</th>
                        <th>Quando</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($atividades && $atividades->num_rows > 0): ?>
                        <?php while ($a = $atividades->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a['descricao']); ?></td>
                                <td><?php echo htmlspecialchars($a['responsavel']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($a['data_hora'])); ?></td>
                                <td><?php echo htmlspecialchars($a['status']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">Ainda não há atividades registradas.</td>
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
