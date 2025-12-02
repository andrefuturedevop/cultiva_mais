<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Seu cadastro e LGPD • Cultiva+</title>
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
        <h1>Seu cadastro e LGPD</h1>
        <p>
            A Lei Geral de Proteção de Dados Pessoais (LGPD – Lei nº 13.709/2018) estabelece
            regras para o tratamento de dados pessoais no Brasil. No contexto do Cultiva+,
            isso significa cuidar das informações de moradores, feirantes e membros da horta.
        </p>

        <h3 style="margin-top:12px;">Quais dados podem ser coletados?</h3>
        <p>
            De forma geral, o sistema utiliza dados como nome, e-mail, telefone de contato e,
            quando aplicável, informações relacionadas a pedidos realizados na feira.
        </p>

        <h3 style="margin-top:12px;">Para que os dados são utilizados?</h3>
        <ul style="margin-top:4px;list-style:disc;padding-left:18px;">
            <li>Permitir o acesso autenticado de usuários.</li>
            <li>Comunicar atualizações de pedidos e atividades da horta.</li>
            <li>Gerar relatórios internos de uso da feira e da produção.</li>
        </ul>

        <h3 style="margin-top:12px;">Direitos do titular</h3>
        <p>
            Os usuários podem solicitar, à coordenação da horta, informações sobre seus dados,
            correção de cadastros ou exclusão quando aplicável, conforme a LGPD.
        </p>

        <h3 style="margin-top:12px;">Atualização do cadastro</h3>
        <p>
            Em breve, esta área terá uma página específica para que cada usuário visualize e
            atualize seus próprios dados cadastrais.
        </p>
        <p style="margin-top:6px;">
            <a href="cadastro_usuario.php" class="nav-link">Acessar página de cadastro (em breve)</a>
        </p>
    </section>
</main>

</body>
</html>
