<?php
session_start();
require 'config.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$usuarioId = (int)$_SESSION['usuario_id'];
$produtoId = (int)($_GET['produto_id'] ?? 0);

if ($produtoId <= 0) {
    header("Location: feira.php");
    exit;
}

// Verifica se já é favorito
$stmt = $conexao->prepare("
    SELECT favorito_id 
    FROM Favoritos 
    WHERE usuario_id = ? AND produto_id = ?
");
$stmt->bind_param("ii", $usuarioId, $produtoId);
$stmt->execute();
$res = $stmt->get_result();
$jaFav = $res->fetch_assoc();
$stmt->close();

if ($jaFav) {
    // Remove dos favoritos
    $stmt = $conexao->prepare("
        DELETE FROM Favoritos 
        WHERE favorito_id = ?
    ");
    $stmt->bind_param("i", $jaFav['favorito_id']);
    $stmt->execute();
    $stmt->close();
} else {
    // Adiciona aos favoritos
    $stmt = $conexao->prepare("
        INSERT INTO Favoritos (usuario_id, produto_id)
        VALUES (?, ?)
    ");
    $stmt->bind_param("ii", $usuarioId, $produtoId);
    $stmt->execute();
    $stmt->close();
}

header("Location: feira.php");
exit;
