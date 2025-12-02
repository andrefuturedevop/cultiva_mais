<?php
$host    = "localhost";
$usuario = "root";
$senha   = "";
$banco   = "cultiva_mais";

$conexao = new mysqli($host, $usuario, $senha, $banco);

if ($conexao->connect_error) {
    die("Erro na conexão: " . $conexao->connect_error);
}

// Chave da API OpenAI – use variável de ambiente ou arquivo local fora do git
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY'));
?>
