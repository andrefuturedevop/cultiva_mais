<?php
session_start();
require 'config.php';

// Apenas administrador
if (!isset($_SESSION['usuario_id']) || ($_SESSION['role'] ?? 'CONSUMIDOR') !== 'ADMINISTRADOR') {
    header("Location: login.php");
    exit;
}

$nomeUsuario = $_SESSION['usuario_nome'] ?? 'Administrador';
$msg = '';

// 1) Tratar ações: aprovar / recusar
if (isset($_GET['acao'], $_GET['id'])) {
    $acao = $_GET['acao'];
    $sid  = (int)$_GET['id'];

    if ($sid > 0 && in_array($acao, ['aprovar','recusar'])) {
        // Busca a solicitação
        $stmt = $conexao->prepare("
            SELECT email, status
            FROM SolicitarAdmin
            WHERE solicitacao_id = ?
        ");
        $stmt->bind_param("i", $sid);
        $stmt->execute();
        $sol = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($sol) {
            if ($acao === 'recusar') {
                $novoStatus = 'RECUSADO';
                $stmt = $conexao->prepare("
                    UPDATE SolicitarAdmin
                    SET status = ?
                    WHERE solicitacao_id = ?
                ");
                $stmt->bind_param("si", $novoStatus, $sid);
                $stmt->execute();
                $stmt->close();
                $msg = 'Solicitação marcada como recusada.';
            } else { // aprovar
                // tenta achar usuário com o e-mail informado
                $email = $sol['email'];
                $stmt = $conexao->prepare("
                    SELECT usuario_id
                    FROM Usuarios
                    WHERE email = ?
                    LIMIT 1
                ");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $resUser = $stmt->get_result();
                $usuario = $resUser->fetch_assoc();
                $stmt->close();

                if ($usuario) {
                    $uid = (int)$usuario['usuario_id'];
                    // Atualiza role para ADMINISTRADOR
                    $novaRole = 'ADMINISTRADOR';
                    $stmt = $conexao->prepare("
                        UPDATE Usuarios
                        SET role = ?
                        WHERE usuario_id = ?
                    ");
                    $stmt->bind_param("si", $novaRole, $uid);
                    $stmt->execute();
                    $stmt->close();

                    $novoStatus = 'APROVADO';
                    $stmt = $conexao->prepare("
                        UPDATE SolicitarAdmin
                        SET status = ?
                        WHERE solicitacao_id = ?
                    ");
                    $stmt->bind_param("si", $novoStatus, $sid);
                    $stmt->execute();
                    $stmt->close();

                    $msg = 'Solicitação aprovada e usuário promovido a ADMINISTRADOR.';
                } else {
                    // Não há usuário com esse e-mail, apenas marca como APROVADO
                    $novoStatus = 'APROVADO';
                    $stmt = $conexao->prepare("
                        UPDATE SolicitarAdmin
                        SET status = ?
                        WHERE solicitacao_id = ?
                    ");
                    $stmt->bind_param("si", $novoStatus, $sid);
                    $stmt->execute();
                    $stmt->close();

                    $msg = 'Solicitação aprovada, mas ainda não existe usuário com esse e-mail.';
                }
            }
        }
    }

    header("Location: solicitacoes_admin.php?msg=" . urlencode($msg));
    exit;
}

// Mensagem vinda do redirect
if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

// 2) Carregar solicitações
$statusFiltro = $_GET['status'] ?? 'PENDENTE';
$condStatus   = "";
if (in_array($statusFiltro, ['PENDENTE','APROVADO','RECUSADO'])) {
    $condStatus = " WHERE s.status = ? ";
}

$sql = "
    SELECT
        s.solicitacao_id,
        s.nome,
        s.email,
        s.telefone,
        s.motivo,
        s.experiencia,
        s.envolvimento,
        s.data_pedido,
        s.status
    FROM SolicitarAdmin s
    $condStatus
    ORDER BY s.data_pedido DESC
";

if ($condStatus !== "") {
    $stmt = $conexao->prepare($sql);
    $stmt->bind_param("s", $statusFiltro);
    $stmt->execute();
    $solicitacoes = $stmt->get_result();
    $stmt->close();
} else {
    $solicitacoes = $conexao->query($sql);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Solicitações de administrador • Cultiva+</title>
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
    <a href="index.html" class="logo">
        <i class='bx bx-leaf'></i>
        <span>Cultiva+</span>
    </a>
    <nav class="navbar">
        <a href="dashboard_admin.php" class="nav-link">Dashboard</a>
        <a href="fornecedores_admin.php" class="nav-link">Fornecedores</a>
    </nav>
    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($nomeUsuario); ?></span>
        </button>

        <div class="user-menu" id="userMenu">
            <a href="dashboard_admin.php" class="user-menu-item">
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
        <h1>Solicitações de acesso administrador</h1>
        <p>Analise e aprove os pedidos para perfil de administrador.</p>
    </section>

    <?php if ($msg !== ''): ?>
        <div class="login-error" style="background:#145c43;margin-bottom:10px;">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <!-- Filtros -->
    <section class="filtros-pedidos" style="margin-bottom:10px;">
        <a href="solicitacoes_admin.php?status=PENDENTE"
           class="filtro-pill <?php echo $statusFiltro === 'PENDENTE' ? 'ativo' : ''; ?>">
            Pendentes
        </a>
        <a href="solicitacoes_admin.php?status=APROVADO"
           class="filtro-pill <?php echo $statusFiltro === 'APROVADO' ? 'ativo' : ''; ?>">
            Aprovadas
        </a>
        <a href="solicitacoes_admin.php?status=RECUSADO"
           class="filtro-pill <?php echo $statusFiltro === 'RECUSADO' ? 'ativo' : ''; ?>">
            Recusadas
        </a>
    </section>

    <section class="perfil-vendedor-card">
        <?php if (!$solicitacoes || $solicitacoes->num_rows === 0): ?>
            <p>Não há solicitações para o filtro selecionado.</p>
        <?php else: ?>
            <div class="tabela-admin-wrap">
                <table class="tabela-admin">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Contato</th>
                            <th>Envolvimento</th>
                            <th>Motivo do pedido</th>
                            <th>Data</th>
                            <th style="min-width:130px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($s = $solicitacoes->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo (int)$s['solicitacao_id']; ?></td>
                                <td><?php echo htmlspecialchars($s['nome']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($s['email']); ?></strong><br>
                                    <?php echo htmlspecialchars($s['telefone'] ?: '—'); ?>
                                </td>
                                <td>
                                    <?php
                                    echo $s['envolvimento']
                                         ? nl2br(htmlspecialchars($s['envolvimento']))
                                         : '—';
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    echo nl2br(htmlspecialchars($s['motivo']));
                                    if ($s['experiencia']) {
                                        echo "<br><small><strong>Experiência:</strong> " .
                                            nl2br(htmlspecialchars($s['experiencia'])) .
                                            "</small>";
                                    }
                                    ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($s['data_pedido'])); ?></td>
                                <td class="acoes-cell">
                                    <?php if ($s['status'] === 'PENDENTE'): ?>
                                        <div class="acoes-wrapper">
                                            <a href="solicitacoes_admin.php?acao=aprovar&id=<?php echo (int)$s['solicitacao_id']; ?>&status=<?php echo urlencode($statusFiltro); ?>"
                                               class="btn-tabela btn-ativar">
                                                <i class='bx bx-check'></i> Aprovar
                                            </a>
                                            <a href="solicitacoes_admin.php?acao=recusar&id=<?php echo (int)$s['solicitacao_id']; ?>&status=<?php echo urlencode($statusFiltro); ?>"
                                               class="btn-tabela btn-inativar">
                                                <i class='bx bx-x'></i> Recusar
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge-status <?php echo $s['status']==='APROVADO' ? 'badge-ativo':'badge-inativo'; ?>">
                                            <?php echo htmlspecialchars($s['status']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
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
