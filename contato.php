<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Contato • Cultiva+</title>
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
        <a href="feira.php" class="nav-link">Feira Virtual</a>
        <a href="gestao_horta.php" class="nav-link">Gestão da Horta</a>
    </nav>
</header>

<main class="feira-main">
    <section class="perfil-vendedor-card">
        <h1>Fale conosco</h1>
        <p>Use este formulário para entrar em contato com a equipe responsável pela horta comunitária.</p>

        <form method="post" action="#" style="margin-top:12px;">
            <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <div style="flex:1 1 260px;">
                    <label for="nome">Nome</label>
                    <input type="text" id="nome" name="nome" placeholder="Seu nome completo">
                </div>
                <div style="flex:1 1 260px;">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="voce@exemplo.com">
                </div>
            </div>

            <label for="mensagem" style="margin-top:10px;display:block;">Mensagem</label>
            <textarea id="mensagem" name="mensagem" rows="4" placeholder="Digite aqui sua dúvida, sugestão ou relato."
                      style="margin-bottom:10px;"></textarea>

            <button type="submit" class="btn btn-full" disabled>
                Enviar mensagem (demo)
            </button>
            <p style="margin-top:6px;font-size:0.85rem;">
                Esta página é demonstrativa: o envio real de e-mails não está habilitado nesta versão do sistema.
            </p>
        </form>
    </section>
</main>

</body>
</html>
