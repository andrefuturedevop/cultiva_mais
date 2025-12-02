<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Guia rápido para feirantes • Cultiva+</title>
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
        <h1>Guia rápido para feirantes</h1>
        <p>
            Este guia resume os passos básicos para utilizar o Cultiva+ como feirante da horta
            comunitária.
        </p>

        <h3 style="margin-top:12px;">1. Acesso ao sistema</h3>
        <ul style="margin-top:4px;list-style:disc;padding-left:18px;">
            <li>Acesse o endereço da plataforma informado pela coordenação da horta.</li>
            <li>Entre com seu usuário e senha, caso tenha cadastro.</li>
        </ul>

        <h3 style="margin-top:12px;">2. Consultar produtos disponíveis</h3>
        <ul style="margin-top:4px;list-style:disc;padding-left:18px;">
            <li>Clique em <strong>Feira Virtual</strong> para visualizar os produtos em estoque.</li>
            <li>Use os filtros ou a busca para encontrar itens específicos.</li>
        </ul>

        <h3 style="margin-top:12px;">3. Registrar colheitas e atualizar estoque</h3>
        <ul style="margin-top:4px;list-style:disc;padding-left:18px;">
            <li>Na área de gestão, acesse <strong>Colheita e Feira</strong>.</li>
            <li>Registre novas colheitas informando produto, quantidade e responsável.</li>
            <li>Os produtos aparecerão automaticamente na Feira Virtual conforme o fluxo definido pela coordenação.</li>
        </ul>

        <h3 style="margin-top:12px;">4. Acompanhar pedidos</h3>
        <ul style="margin-top:4px;list-style:disc;padding-left:18px;">
            <li>Use a tela de <strong>Meus pedidos</strong> (quando disponível para feirantes) para acompanhar os pedidos dos moradores.</li>
            <li>Registre a entrega e o pagamento conforme o processo da horta.</li>
        </ul>

        <p style="margin-top:12px;">
            Em caso de dúvidas sobre o fluxo da feira ou divisão da produção entre os feirantes,
            consulte a coordenação da horta ou use a página <a href="contato.php" class="nav-link">Fale conosco</a>.
        </p>
    </section>
</main>

</body>
</html>
