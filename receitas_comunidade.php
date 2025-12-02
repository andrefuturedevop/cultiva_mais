<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = (int)$_SESSION['usuario_id'];
$mensagem  = "";

// papel do usuário para linkar dashboard correta
$role = $_SESSION['role'] ?? 'CONSUMIDOR';
$dashboardUrl = 'dashboard_cliente.php';
if ($role === 'ADMINISTRADOR') {
    $dashboardUrl = 'dashboard_admin.php';
} elseif ($role === 'FEIRANTE') {
    $dashboardUrl = 'dashboard_vendedor.php';
}

/* 1) Salvar nova receita da comunidade */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_receita') {
    $titulo       = trim($_POST['titulo'] ?? '');
    $ingredientes = trim($_POST['ingredientes'] ?? '');
    $modo_preparo = trim($_POST['modo_preparo'] ?? '');

    if ($titulo === '' || $ingredientes === '' || $modo_preparo === '') {
        $mensagem = "Preencha todos os campos para cadastrar a receita.";
    } else {
        $stmt = $conexao->prepare("
            INSERT INTO ReceitasComunidade (usuario_id, titulo, ingredientes, modo_preparo)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("isss", $usuarioId, $titulo, $ingredientes, $modo_preparo);
        if ($stmt->execute()) {
            $mensagem = "Receita cadastrada com sucesso!";
        } else {
            $mensagem = "Erro ao salvar receita. Tente novamente.";
        }
        $stmt->close();
    }
}

/* 2) Buscar receitas já cadastradas pela comunidade */
$sql = "
    SELECT 
        r.receita_id,
        r.titulo,
        r.ingredientes,
        r.modo_preparo,
        r.criado_em,
        u.nome AS autor
    FROM ReceitasComunidade r
    JOIN Usuarios u ON u.usuario_id = r.usuario_id
    ORDER BY r.criado_em DESC
";
$receitas = $conexao->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Receitas da Comunidade • Cultiva+</title>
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
            right: 40px;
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
        <a href="index.html" class="nav-link">Início</a>
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="meus_pedidos.php" class="nav-link">Meus pedidos</a>
    </nav>

    <div class="header-icons">
        <button type="button" class="user-mini user-menu-trigger">
            <i class='bx bx-user'></i>
            <span>
                <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário'); ?>
            </span>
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

        <a href="carrinho.php" class="cart-icon" style="text-decoration:none;">
            <i class='bx bx-cart'></i>
        </a>
    </div>
</header>

<main class="feira-main">
    <section class="feira-hero">
        <h1>Receitas da Comunidade</h1>
        <p>Compartilhe suas receitas com a horta comunitária e veja as receitas de outras pessoas.</p>
    </section>

    <section class="perfil-vendedor-card">
        <h2 style="margin-bottom: 12px;">Cadastrar nova receita</h2>

        <?php if ($mensagem !== ''): ?>
            <p style="margin-bottom:10px;"><?php echo htmlspecialchars($mensagem); ?></p>
        <?php endif; ?>

        <form method="post" action="receitas_comunidade.php">
            <input type="hidden" name="acao" value="salvar_receita">

            <label for="titulo">Título da receita</label>
            <input
                type="text"
                id="titulo"
                name="titulo"
                required
                placeholder="Ex.: Sopa de cenoura com tomate"
                style="margin-bottom:10px;"
            >

            <label for="ingredientes">Ingredientes</label>
            <textarea
                id="ingredientes"
                name="ingredientes"
                rows="4"
                required
                placeholder="Liste os ingredientes e quantidades. Ex.:&#10;- 2 cenouras&#10;- 3 tomates italianos&#10;- 1 cebola média"
                style="margin-bottom:10px;"
            ></textarea>

            <label for="modo_preparo">Modo de preparo</label>
            <textarea
                id="modo_preparo"
                name="modo_preparo"
                rows="5"
                required
                placeholder="Descreva passo a passo como preparar a receita."
                style="margin-bottom:10px;"
            ></textarea>

            <button type="submit" class="btn btn-full" style="margin-top: 8px;">
                Salvar receita
            </button>
        </form>
    </section>

    <section class="perfil-vendedor-card" style="margin-top: 20px;">
        <h2>Receitas da comunidade</h2>

        <?php if (!$receitas || $receitas->num_rows === 0): ?>
            <p style="margin-top:10px;">Ainda não há receitas cadastradas. Seja o primeiro a compartilhar!</p>
        <?php else: ?>
            <div class="feira-grid" style="margin-top: 16px;">
                <?php while ($r = $receitas->fetch_assoc()): ?>
                    <?php
                        // primeira linha dos ingredientes como termo de busca
                        $primeiraLinha = trim(strtok($r['ingredientes'], "\n"));
                        $primeiraLinha = ltrim($primeiraLinha, "-• ");
                    ?>
                    <article class="produto-card">
                        <div class="produto-info">
                            <h3><?php echo htmlspecialchars($r['titulo']); ?></h3>
                            <p class="produto-cat">
                                Por <?php echo htmlspecialchars($r['autor']); ?> •
                                <?php echo date('d/m/Y H:i', strtotime($r['criado_em'])); ?>
                            </p>

                            <h4 style="margin-top:8px;">Ingredientes</h4>
                            <p style="white-space:pre-wrap;">
                                <?php echo nl2br(htmlspecialchars($r['ingredientes'])); ?>
                            </p>

                            <h4 style="margin-top:8px;">Modo de preparo</h4>
                            <p style="white-space:pre-wrap;">
                                <?php echo nl2br(htmlspecialchars($r['modo_preparo'])); ?>
                            </p>

                            <div style="margin-top:10px;">
                                <a
                                    href="feira.php?busca=<?php echo urlencode($primeiraLinha); ?>"
                                    class="btn"
                                >
                                    Ver produtos na feira
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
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
