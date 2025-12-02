<?php
session_start();
require 'config.php';

/* 0) Exigir login */
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId   = (int)$_SESSION['usuario_id'];
$roleSess    = $_SESSION['role'] ?? 'CONSUMIDOR';
$usuarioNome = $_SESSION['usuario_nome'] ?? 'Usuário';

/* 1) Descobrir fornecedor ligado ao usuário logado */
$stmt = $conexao->prepare("
    SELECT fornecedor_id
    FROM Fornecedores
    WHERE usuario_id = ? AND status = 'ATIVO'
    LIMIT 1
");
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$stmt->bind_result($fornecedorIdUsuario);
$stmt->fetch();
$stmt->close();

/*
   Se o usuário não tem fornecedor cadastrado, você pode:
   - redirecionar para perfil_vendedor.php (para criar)
   - ou mostrar mensagem.
   Aqui vamos só mostrar mensagem e sair.
*/
if (!$fornecedorIdUsuario) {
    echo "Nenhum fornecedor ativo encontrado para o usuário logado.";
    exit;
}

/* 2) Se veio um id na URL diferente do fornecedor logado, corrige para o correto */
$fornecedorIdGet = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$fornecedorId    = $fornecedorIdUsuario; // SEMPRE o do usuário logado
if ($fornecedorIdGet !== $fornecedorIdUsuario) {
    header("Location: fornecedor.php?id=".$fornecedorIdUsuario);
    exit;
}

/* 3) Dados do fornecedor */
$stmt = $conexao->prepare("
    SELECT f.fornecedor_id, f.nome_fantasia, f.descricao, f.cidade, f.bairro,
           f.data_cadastro, f.status,
           u.nome AS nome_usuario
    FROM Fornecedores f
    JOIN Usuarios u ON u.usuario_id = f.usuario_id
    WHERE f.fornecedor_id = ? AND f.status = 'ATIVO'
");
$stmt->bind_param("i", $fornecedorId);
$stmt->execute();
$dadosFornecedor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$dadosFornecedor) {
    echo "Fornecedor não encontrado ou inativo.";
    exit;
}

/* 4) Produtos ativos do fornecedor */
$produtos = [];
if ($conexao->query("SHOW TABLES LIKE 'Produtos'")->num_rows > 0) {
    $stmt = $conexao->prepare("
        SELECT produto_id, nome, descricao, preco, estoque, categoria
        FROM Produtos
        WHERE fornecedor_id = ? AND ativo = 1
        ORDER BY nome
    ");
    $stmt->bind_param("i", $fornecedorId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($p = $res->fetch_assoc()) {
        $produtos[] = $p;
    }
    $stmt->close();
}

/* 5) Média de avaliações */
$mediaNota = null;
$totalAvaliacoes = 0;
if ($conexao->query("SHOW TABLES LIKE 'AvaliacoesFornecedor'")->num_rows > 0) {
    $stmt = $conexao->prepare("
        SELECT AVG(nota) AS media, COUNT(*) AS total
        FROM AvaliacoesFornecedor
        WHERE fornecedor_id = ?
    ");
    $stmt->bind_param("i", $fornecedorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $mediaNota       = $row['media'] !== null ? (float)$row['media'] : null;
    $totalAvaliacoes = (int)$row['total'];
}

/* 6) Últimas avaliações */
$avaliacoes = [];
if ($totalAvaliacoes > 0) {
    $stmt = $conexao->prepare("
        SELECT a.nota, a.comentario, a.data_avaliacao,
               u.nome AS nome_avaliador
        FROM AvaliacoesFornecedor a
        JOIN Usuarios u ON u.usuario_id = a.usuario_id
        WHERE a.fornecedor_id = ?
        ORDER BY a.data_avaliacao DESC
        LIMIT 5
    ");
    $stmt->bind_param("i", $fornecedorId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($a = $res->fetch_assoc()) {
        $avaliacoes[] = $a;
    }
    $stmt->close();
}

/* 7) Permitir novo comentário se usuário logado */
$usuarioLogado = true; // já garantido lá em cima
$mensagemAvaliacao = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_avaliacao'])) {
    $nota       = (int)($_POST['nota'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');
    $uid        = $usuarioId;

    if ($nota < 1 || $nota > 5) {
        $mensagemAvaliacao = 'Selecione uma nota de 1 a 5.';
    } else {
        $stmt = $conexao->prepare("
            INSERT INTO AvaliacoesFornecedor (fornecedor_id, usuario_id, nota, comentario)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iiis", $fornecedorId, $uid, $nota, $comentario);
        if ($stmt->execute()) {
            header("Location: fornecedor.php?id=".$fornecedorId);
            exit;
        } else {
            $mensagemAvaliacao = 'Erro ao registrar avaliação.';
        }
        $stmt->close();
    }
}

/* 8) Dashboard correta para o menu de usuário */
$dashboardUrl = 'dashboard_cliente.php';
if ($roleSess === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($roleSess === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Fornecedor • <?php echo htmlspecialchars($dadosFornecedor['nome_fantasia']); ?> • Cultiva+</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .header-icons {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }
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
        .user-menu {
            position: absolute;
            top: 52px;
            right: 0;
            min-width: 170px;
            border-radius: 12px;
            background: rgba(0,0,0,0.92);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 16px 38px rgba(0,0,0,0.7);
            padding: 4px 0;
            display: none;
            z-index: 50;
            overflow: hidden;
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
            background: transparent;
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
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
    </nav>
    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span><?php echo htmlspecialchars($usuarioNome); ?></span>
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
    <!-- Bloco principal com dados do fornecedor -->
    <section class="perfil-vendedor-card">
        <div class="perfil-header">
            <div class="perfil-avatar">
                <i class='bx bx-store'></i>
            </div>
            <div>
                <h2><?php echo htmlspecialchars($dadosFornecedor['nome_fantasia']); ?></h2>
                <p class="perfil-role">
                    Responsável: <?php echo htmlspecialchars($dadosFornecedor['nome_usuario']); ?>
                </p>
                <p class="perfil-email">
                    Localização:
                    <?php
                    $loc = [];
                    if ($dadosFornecedor['bairro']) $loc[] = $dadosFornecedor['bairro'];
                    if ($dadosFornecedor['cidade']) $loc[] = $dadosFornecedor['cidade'];
                    echo $loc ? htmlspecialchars(implode(' • ', $loc)) : 'Não informado';
                    ?>
                </p>
                <p style="font-size:0.85rem;color:#c6d6cf;margin-top:4px;">
                    Cadastro desde <?php echo date('d/m/Y', strtotime($dadosFornecedor['data_cadastro'])); ?>
                </p>
            </div>
        </div>

        <div class="perfil-info-grid">
            <div class="perfil-info-item">
                <h3>Sobre o fornecedor</h3>
                <p>
                    <?php
                    echo $dadosFornecedor['descricao']
                        ? nl2br(htmlspecialchars($dadosFornecedor['descricao']))
                        : 'Fornecedor cadastrado na horta comunitária para oferta de produtos na feira virtual.';
                    ?>
                </p>
            </div>

            <div class="perfil-info-item">
                <h3>Produtos ativos</h3>
                <p>
                    <strong><?php echo count($produtos); ?></strong> produtos cadastrados na feira.
                </p>
            </div>

            <div class="perfil-info-item">
                <h3>Avaliação da comunidade</h3>
                <?php if ($mediaNota !== null): ?>
                    <p>
                        <strong><?php echo number_format($mediaNota, 1, ',', '.'); ?> / 5</strong> estrelas<br>
                        <?php echo $totalAvaliacoes; ?> avaliação(ões).
                    </p>
                <?php else: ?>
                    <p>Ainda não há avaliações para este fornecedor.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Produtos do fornecedor -->
    <section class="perfil-vendedor-card">
        <h2>Produtos deste fornecedor</h2>
        <?php if (count($produtos) > 0): ?>
            <div class="feira-grid">
                <?php foreach ($produtos as $p): ?>
                    <div class="produto-card">
                        <h3><?php echo htmlspecialchars($p['nome']); ?></h3>
                        <p class="produto-desc">
                            <?php echo htmlspecialchars($p['descricao']); ?>
                        </p>
                        <p class="produto-cat">
                            Categoria: <?php echo htmlspecialchars($p['categoria'] ?? '—'); ?>
                        </p>
                        <p class="produto-meta">
                            <span class="produto-preco">
                                R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?>
                            </span>
                            <span class="produto-estoque">
                                Estoque: <?php echo (int)$p['estoque']; ?>
                            </span>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="mural-vazio">Este fornecedor ainda não possui produtos ativos na feira.</p>
        <?php endif; ?>
    </section>

    <!-- Avaliações da comunidade -->
    <section class="perfil-vendedor-card">
        <h2>Avaliações da comunidade</h2>

        <?php if (count($avaliacoes) > 0): ?>
            <ul class="mural-list">
                <?php foreach ($avaliacoes as $av): ?>
                    <li class="mural-item">
                        <div class="mural-top">
                            <span class="mural-nome">
                                <?php echo htmlspecialchars($av['nome_avaliador']); ?>
                            </span>
                            <span class="mural-data">
                                <?php echo date('d/m/Y H:i', strtotime($av['data_avaliacao'])); ?>
                            </span>
                        </div>
                        <div class="mural-msg">
                            Nota: <strong><?php echo (int)$av['nota']; ?>/5</strong><br>
                            <?php
                            echo $av['comentario']
                                ? nl2br(htmlspecialchars($av['comentario']))
                                : 'Sem comentário adicional.';
                            ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="mural-vazio">Ainda não há avaliações registradas.</p>
        <?php endif; ?>

        <?php if ($mensagemAvaliacao !== ''): ?>
            <div class="login-error" style="margin-top:12px;">
                <?php echo htmlspecialchars($mensagemAvaliacao); ?>
            </div>
        <?php endif; ?>

        <hr style="margin:14px 0;border:none;border-top:1px solid rgba(255,255,255,0.08);">
        <h3 style="font-size:1rem;margin-bottom:6px;">Avaliar este fornecedor</h3>

        <form method="post">
            <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                <label>
                    Nota:
                    <select name="nota" required>
                        <option value="">Selecione</option>
                        <?php for ($i=1; $i<=5; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
                <label style="flex:1 1 260px;">
                    Comentário (opcional):
                    <textarea name="comentario" rows="2" style="width:100%;resize:vertical;"></textarea>
                </label>
                <button type="submit" name="nova_avaliacao" class="btn">
                    Enviar avaliação
                </button>
            </div>
        </form>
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
