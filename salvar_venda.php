<?php
session_start();
include "app/cons.php";
require_once "app/DLL.php";
require_once "enviar_email.php";

extract($_POST);

if (!isset($_SESSION['usuario_logado'])) {
    header('Location: login.php');
    exit;
}

$usuario = $_SESSION['dados_usuario']['nome'] ?? $_SESSION['usuario_nome'];
$data_venda = date('Y-m-d H:i:s');

$consulta = "INSERT INTO vendas (usuario, produto, valor, forma_pagamento, data_venda) VALUES ('$usuario', '$produto_nome', '$produto_valor', '$forma_pagamento', '$data_venda')";
banco($server, $user, $password, $db, $consulta);

$consulta = "SELECT * FROM vendas ORDER BY numero DESC LIMIT 1";
$resultado = banco($server, $user, $password, $db, $consulta);
$linha = $resultado->fetch_assoc();
$id_venda = $linha['numero'] ?? 1;

$email_cliente = trim($_SESSION['dados_usuario']['email'] ?? $_SESSION['usuario_email'] ?? '');
$produto_texto = strip_tags($produto_nome ?? '');
$valor_texto   = strip_tags($produto_valor ?? '');
$pagto_texto   = strip_tags($forma_pagamento ?? '');

if ($email_cliente !== '') {
    $assunto = "Confirmação do pedido #$id_venda — Corajoso's Store";
    $corpoHtml = "
        <div style='font-family: Arial, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e6e6e6; border-radius: 10px; overflow: hidden;'>
            <div style='background: #b30000; color: #ffffff; padding: 18px 22px; text-align: center;'>
                <div style='font-size: 13px; letter-spacing: 1px; text-transform: uppercase;'>Corajoso's Store</div>
                <h2 style='margin: 6px 0 0 0; font-size: 22px; font-weight: bold;'>Pedido #$id_venda Confirmado!</h2>
            </div>
            <div style='padding: 22px; color: #222222; line-height: 1.5; font-size: 15px;'>
                <p style='margin-top: 0;'>Olá, <strong>$usuario</strong>! Recebemos o seu pedido.</p>
                <div style='background: #fafafa; border: 1px solid #ececec; border-radius: 8px; padding: 14px 16px; margin: 16px 0;'>
                    <p style='margin: 0 0 8px 0;'><strong>Nº do Pedido:</strong> #$id_venda</p>
                    <p style='margin: 0 0 8px 0;'><strong>Produto:</strong> $produto_texto</p>
                    <p style='margin: 0 0 8px 0;'><strong>Forma de pagamento:</strong> $pagto_texto</p>
                    <p style='margin: 0; color: #b30000; font-size: 16px;'><strong>Total:</strong> $valor_texto</p>
                </div>
                <p style='margin-bottom: 0;'>Agradecemos a preferência. Que Deus abençoe sua casa!</p>
            </div>
        </div>
    ";

    $enviou = enviarEmailLoja($email_cliente, $usuario, $assunto, $corpoHtml);
    if (!$enviou) {
        error_log("Falha ao enviar confirmação do pedido #$id_venda para: $email_cliente");
    }
}

unset($_SESSION['carrinho']);
unset($_SESSION['produto_selecionado']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pedido Concluído - Corajoso’s Store</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <div class="navbar">
        <a href="index.php" class="logo">
            <img src="img/logo.png" alt="Logo">
            <span>Corajoso’s Store</span>
        </a>
        <nav>
            <a href="index.php">Produtos</a>
            <a href="carrinho.php"><img src="img/carrinho.png" alt="Carrinho"> Carrinho</a>
            <a href="login.php">Login</a>
        </nav>
    </div>
</header>
<div class="container">
    <div class="box-form" style="text-align: center;">
        <h2 style="color: #28a745;">Pedido Realizado com Sucesso!</h2>
        <p>Agradecemos a preferência. Que Deus abençoe sua casa!</p>
        <p><strong>Nº do Pedido:</strong> <?= htmlspecialchars((string) $id_venda, ENT_QUOTES, 'UTF-8') ?></p>
        <br>
        <a href="comprovante.php?pedido=<?= urlencode((string) $id_venda) ?>" class="btn btn-centro">Enviar comprovante de pagamento</a>
        <br><br>
        <a href="index.php" class="btn btn-centro">Voltar às compras</a>
    </div>
</div>
<footer>
    <div class="footer-conteudo">
        <div class="footer-contato">
            <h3>Contatos</h3>
            <p>Telefone: (73) 4002-8922</p>
            <p><a href="https://www.instagram.com/" target="_blank"><img class="instagram-footer" src="img/instagram.png" alt="Instagram"></a> Instagram</p>
        </div>
        <div class="footer-centro">
            <h3>Corajoso’s Store - 2026</h3>
            <p>Josué 1 : 9</p>
        </div>
    </div>
</footer>
</body>
</html>