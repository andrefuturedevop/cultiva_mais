<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['ingredientes'])) {
    header("Location: receitas_inteligentes.php");
    exit;
}

$ingredientes = $_POST['ingredientes'];

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}

foreach ($ingredientes as $ing) {
    $nome      = trim($ing['nome'] ?? '');
    $qtd_texto = strtolower(trim($ing['qtd_texto'] ?? ''));

    if ($nome === '') {
        continue;
    }

    // Quantidade padrão
    $qtd = 1;

    // Tenta extrair um número inteiro do texto (ex.: "2 unidades", "3 tomates")
    if (preg_match('/\b(\d+)\b/', $qtd_texto, $m)) {
        $qtd = max(1, (int)$m[1]);
    }

    // Procura produto pelo nome exato
    $sql = "
        SELECT produto_id, nome, preco, img_principal
        FROM Produtos
        WHERE nome = ? AND ativo = 1
        LIMIT 1
    ";
    $stmt = $conexao->prepare($sql);
    $stmt->bind_param("s", $nome);
    $stmt->execute();
    $stmt->bind_result($id, $nomeProd, $preco, $img);

    if ($stmt->fetch()) {
        $id    = (int)$id;
        $preco = (float)$preco;
        $stmt->close();

        if (!isset($_SESSION['carrinho'][$id])) {
            $_SESSION['carrinho'][$id] = [
                'nome'  => $nomeProd,
                'preco' => $preco,
                'qtd'   => 0,
                'img'   => $img
            ];
        }

        $_SESSION['carrinho'][$id]['qtd'] += $qtd;

    } else {
        $stmt->close();
    }
}



header("Location: carrinho.php");
exit;
