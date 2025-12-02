<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = (int)$_SESSION['usuario_id'];
$role      = $_SESSION['role'] ?? 'CONSUMIDOR';

// Só FEIRANTE ou ADMINISTRADOR podem gerenciar produtos
if (!in_array($role, ['FEIRANTE', 'ADMINISTRADOR'])) {
    echo "Você não tem permissão para gerenciar produtos. Apenas feirantes ou administradores.";
    exit;
}

// Decide dashboard correta para usar nos links
$dashboardUrl = ($role === 'ADMINISTRADOR') ? 'dashboard_admin.php' : 'dashboard_vendedor.php';

// Verifica se este usuário é um fornecedor ativo
$stmt = $conexao->prepare("
    SELECT fornecedor_id, nome_fantasia, status
    FROM Fornecedores
    WHERE usuario_id = ? AND status = 'ATIVO'
");
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$dadosForn = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$dadosForn) {
    // Usuário não é fornecedor ativo
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>Meus produtos • Cultiva+</title>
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
            <a href="index.html" class="nav-link">Início</a>
            <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
            <a href="feira.php" class="nav-link">Feira Virtual</a>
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
        <section class="perfil-vendedor-card">
            <h1>Meus produtos</h1>
            <p>
                Seu usuário ainda não está cadastrado como <strong>fornecedor ativo</strong> da horta comunitária.
            </p>
            <p style="margin-top:6px;">
                Procure a coordenação da horta ou um administrador do sistema para que o seu
                cadastro de fornecedor seja criado e vinculado à sua conta. Somente fornecedores
                podem cadastrar produtos na feira virtual.
            </p>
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
    <?php
    exit;
}

// Se chegou aqui, é fornecedor ativo
$fornecedorId   = (int)$dadosForn['fornecedor_id'];
$nomeFornecedor = $dadosForn['nome_fantasia'];

// tratar novo cadastro simples
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_produto') {
    $nome      = trim($_POST['nome'] ?? '');
    $preco     = (float) ($_POST['preco'] ?? 0);
    $estoque   = (int) ($_POST['estoque'] ?? 0);
    $categoria = trim($_POST['categoria'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');

    if ($nome !== '' && $preco > 0) {
        $stmt = $conexao->prepare("
            INSERT INTO Produtos (fornecedor_id, usuario_id, nome, descricao, preco, estoque, categoria, ativo)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->bind_param("iissdis", $fornecedorId, $usuarioId, $nome, $descricao, $preco, $estoque, $categoria);
        $stmt->execute();
        $stmt->close();

        header("Location: meus_produtos.php");
        exit;
    }
}

// listar produtos do fornecedor
$sql = "
    SELECT produto_id, nome, preco, estoque, categoria
    FROM Produtos
    WHERE fornecedor_id = ?
    ORDER BY nome ASC
";
$stmt = $conexao->prepare($sql);
$stmt->bind_param("i", $fornecedorId);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meus produtos • Cultiva+</title>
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
        <a href="index.html" class="nav-link">Início</a>
        <a href="<?php echo $dashboardUrl; ?>" class="nav-link">Dashboard</a>
        <a href="feira.php" class="nav-link">Feira Virtual</a>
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
        <h1>Meus produtos</h1>
        <p>Cadastrar e gerenciar produtos da feira.</p>
        <p>
            Fornecedor: <?php echo htmlspecialchars($nomeFornecedor); ?>
            (usuário: <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? ''); ?>,
             perfil: <?php echo htmlspecialchars($role); ?>)
        </p>
    </section>

    <section style="margin-bottom: 12px;">
        <button class="perfil-badge" type="button">
            <i class='bx bx-id-card'></i>
            Perfil: <?php echo htmlspecialchars($role); ?>
        </button>
    </section>

    <section class="produto-form">
        <h2>Novo produto</h2>
        <form method="post" action="meus_produtos.php" class="form-produto">
            <input type="hidden" name="acao" value="salvar_produto">

            <input type="text" name="nome" placeholder="Nome do produto" required>
            <input type="text" name="categoria" placeholder="Categoria (folhosa, legume, fruta...)" required>
            <input type="number" step="0.01" name="preco" placeholder="Preço (R$)" required>
            <input type="number" name="estoque" placeholder="Estoque disponível" required>
            <textarea name="descricao" rows="3" placeholder="Descrição curta"></textarea>

            <button type="submit" class="btn btn-full">Salvar produto</button>
        </form>
    </section>

    <section class="produto-lista">
        <h2>Produtos cadastrados</h2>

        <?php if ($result->num_rows === 0): ?>
            <p>Você ainda não cadastrou nenhum produto.</p>
        <?php else: ?>
            <ul class="lista-produtos">
                <?php while ($p = $result->fetch_assoc()): ?>
                    <li class="item-prod">
                        <div>
                            <strong><?php echo htmlspecialchars($p['nome']); ?></strong>
                            <p>Categoria: <?php echo htmlspecialchars($p['categoria']); ?></p>
                            <p>Estoque: <?php echo (int)$p['estoque']; ?></p>
                        </div>
                        <div class="item-preco">
                            <span>R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?></span>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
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
