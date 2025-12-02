<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Central de Dúvidas • Cultiva+</title>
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
        <h1>Central de Dúvidas</h1>
        <p>Encontre aqui respostas rápidas para as principais perguntas sobre o Cultiva+.</p>

        <h3 style="margin-top:14px;">Como acessar a Feira Virtual?</h3>
        <p>
            Acesse o menu superior e clique em <strong>Feira Virtual</strong>. Caso tenha login,
            você poderá montar seu carrinho e finalizar pedidos.
        </p>

        <h3 style="margin-top:14px;">Quem pode registrar plantios e atividades?</h3>
        <p>
            Apenas usuários autorizados pela coordenação da horta têm acesso às telas de
            <strong>Plantio Organizado</strong>, <strong>Irrigação</strong> e <strong>Colheita e Feira</strong>.
        </p>

        <h3 style="margin-top:14px;">Os dados da horta são públicos?</h3>
        <p>
            As informações de gestão (plantios, atividades internas, colheitas) são acessíveis
            somente para os membros com login. Moradores e compradores veem apenas o catálogo
            de produtos disponível na feira.
        </p>

        <h3 style="margin-top:14px;">Ainda ficou com dúvida?</h3>
        <p>
            Use a página <a href="contato.php" class="nav-link">Fale conosco</a> para enviar
            uma mensagem para a equipe responsável pela horta.
        </p>
    </section>
</main>

</body>
</html>
