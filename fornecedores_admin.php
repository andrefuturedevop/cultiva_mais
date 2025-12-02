<?php
session_start();
require 'config.php';

// Apenas administrador pode acessar
if (!isset($_SESSION['usuario_id']) || ($_SESSION['role'] ?? 'CONSUMIDOR') !== 'ADMINISTRADOR') {
    header("Location: login.php");
    exit;
}

$nomeUsuario = $_SESSION['usuario_nome'] ?? 'Administrador';

// 1) Tratar ação de ativar / inativar
if (isset($_GET['acao'], $_GET['id'])) {
    $acao = $_GET['acao'];
    $fid  = (int)$_GET['id'];

    if ($fid > 0 && in_array($acao, ['ativar', 'inativar'])) {
        $novoStatus = ($acao === 'ativar') ? 'ATIVO' : 'INATIVO';
        $stmt = $conexao->prepare("
            UPDATE Fornecedores
            SET status = ?
            WHERE fornecedor_id = ?
        ");
        $stmt->bind_param("si", $novoStatus, $fid);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: fornecedores_admin.php?status=" . urlencode($_GET['status'] ?? 'TODOS'));
    exit;
}

// 2) Filtro de status
$statusFiltro = $_GET['status'] ?? 'TODOS';
$condStatus   = "";
if (in_array($statusFiltro, ['ATIVO', 'INATIVO'])) {
    $condStatus = " WHERE f.status = ? ";
}

// 3) Consulta principal: fornecedores + usuário + notas + total produtos
$sql = "
    SELECT
        f.fornecedor_id,
        f.nome_fantasia,
        f.cidade,
        f.bairro,
        f.status,
        f.data_cadastro,
        u.nome  AS nome_usuario,
        u.email AS email_usuario,
        COALESCE(af.media_nota, 0)      AS media_nota,
        COALESCE(af.total_avaliacoes,0) AS total_avaliacoes,
        COALESCE(pinfo.qtd_produtos,0)  AS qtd_produtos
    FROM Fornecedores f
    JOIN Usuarios u        ON u.usuario_id = f.usuario_id
    LEFT JOIN (
        SELECT
            fornecedor_id,
            AVG(nota)  AS media_nota,
            COUNT(*)   AS total_avaliacoes
        FROM AvaliacoesFornecedor
        GROUP BY fornecedor_id
    ) af ON af.fornecedor_id = f.fornecedor_id
    LEFT JOIN (
        SELECT
            fornecedor_id,
            COUNT(*) AS qtd_produtos
        FROM Produtos
        WHERE ativo = 1
        GROUP BY fornecedor_id
    ) pinfo ON pinfo.fornecedor_id = f.fornecedor_id
    $condStatus
    ORDER BY f.data_cadastro DESC
";

if ($condStatus !== "") {
    $stmt = $conexao->prepare($sql);
    $stmt->bind_param("s", $statusFiltro);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conexao->query($sql);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Fornecedores • Cultiva+</title>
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
        <a href="feira.php" class="nav-link">Feira Virtual</a>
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
        <h1>Fornecedores cadastrados</h1>
        <p>Relatório dos fornecedores, produtos ativos e avaliações da comunidade.</p>
    </section>

    <!-- Filtros de status -->
    <section class="filtros-pedidos" style="margin-bottom:10px;">
        <a href="fornecedores_admin.php?status=TODOS"
           class="filtro-pill <?php echo $statusFiltro === 'TODOS' ? 'ativo' : ''; ?>">
            Todos
        </a>
        <a href="fornecedores_admin.php?status=ATIVO"
           class="filtro-pill <?php echo $statusFiltro === 'ATIVO' ? 'ativo' : ''; ?>">
            Ativos
        </a>
        <a href="fornecedores_admin.php?status=INATIVO"
           class="filtro-pill <?php echo $statusFiltro === 'INATIVO' ? 'ativo' : ''; ?>">
            Inativos
        </a>
    </section>

    <section class="perfil-vendedor-card">
        <?php if (!$result || $result->num_rows === 0): ?>
            <p>Não há fornecedores para o filtro selecionado.</p>
        <?php else: ?>
            <div class="tabela-admin-wrap">
                <table class="tabela-admin">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fornecedor</th>
                            <th>Usuário vinculado</th>
                            <th>Localização</th>
                            <th>Status</th>
                            <th>Produtos ativos</th>
                            <th>Média de notas</th>
                            <th>Cadastro</th>
                            <th style="min-width:130px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($f = $result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo (int)$f['fornecedor_id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($f['nome_fantasia']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($f['email_usuario']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($f['nome_usuario']); ?></td>
                                <td>
                                    <?php
                                    $loc = [];
                                    if ($f['bairro']) $loc[] = $f['bairro'];
                                    if ($f['cidade']) $loc[] = $f['cidade'];
                                    echo $loc ? htmlspecialchars(implode(' • ', $loc)) : '—';
                                    ?>
                                </td>
                                <td>
                                    <?php if ($f['status'] === 'ATIVO'): ?>
                                        <span class="badge-status badge-ativo">ATIVO</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-inativo">INATIVO</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo (int)$f['qtd_produtos']; ?></td>
                                <td>
                                    ★ <?php echo number_format((float)$f['media_nota'], 1, ',', '.'); ?><br>
                                    <small>(<?php echo (int)$f['total_avaliacoes']; ?> avaliação(ões))</small>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($f['data_cadastro'])); ?></td>
                                <td>
                                    <a href="fornecedor.php?id=<?php echo (int)$f['fornecedor_id']; ?>"
                                       class="btn-tabela btn-ver">
                                        Ver perfil
                                    </a>
                                    <?php if ($f['status'] === 'ATIVO'): ?>
                                        <a href="fornecedores_admin.php?acao=inativar&id=<?php echo (int)$f['fornecedor_id']; ?>&status=<?php echo urlencode($statusFiltro); ?>"
                                           class="btn-tabela btn-inativar">
                                            Inativar
                                        </a>
                                    <?php else: ?>
                                        <a href="fornecedores_admin.php?acao=ativar&id=<?php echo (int)$f['fornecedor_id']; ?>&status=<?php echo urlencode($statusFiltro); ?>"
                                           class="btn-tabela btn-ativar">
                                            Ativar
                                        </a>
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
