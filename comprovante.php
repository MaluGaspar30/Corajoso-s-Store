
<?php
session_start();

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    header('Location: login.php');
    exit;
}

include "app/cons.php";
require_once "app/DLL.php";

$pedido = isset($_GET['pedido']) ? preg_replace('/[^0-9]/', '', (string) $_GET['pedido']) : '';

if ($pedido === '') {
    exit('Número do pedido inválido.');
}

$usuario = $_SESSION['dados_usuario']['nome'] ?? $_SESSION['usuario_nome'] ?? '';

$consulta = "SELECT * FROM vendas WHERE numero = '$pedido'";
$resultado = banco($server, $user, $password, $db, $consulta);

if (!$resultado || $resultado->num_rows == 0) {
    exit('Pedido não encontrado.');
}

$venda = $resultado->fetch_assoc();

if ($venda['usuario'] !== $usuario) {
    exit('Você não tem autorização para enviar comprovante deste pedido.');
}

$qtd_carrinho = 0;
if (isset($_SESSION['carrinho']) && is_array($_SESSION['carrinho'])) {
    foreach ($_SESSION['carrinho'] as $qtd_item) {
        $qtd_carrinho += (int) $qtd_item;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Enviar comprovante - Corajoso’s Store</title>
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
            <a href="conta.php">Minha Conta</a>
        </nav>
    </div>
</header>

<div class="container">
    <div class="box-form">
        <h2>Enviar comprovante de pagamento</h2>

        <p><strong>Nº do Pedido:</strong> #<?= htmlspecialchars($pedido, ENT_QUOTES, 'UTF-8') ?></p>

        <p>Envie uma imagem (JPG ou PNG) ou PDF de até 2 MiB.</p>

        <form action="enviar_comprovante.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="pedido" value="<?= htmlspecialchars($pedido, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="arquivo">Escolha o comprovante:</label>
                <input type="file" id="arquivo" name="arquivo" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>

            <button type="submit" class="btn">Enviar comprovante</button>
        </form>

        <br>
        <p><a href="compras.php">Voltar para minhas compras</a></p>
    </div>
</div>
</body>
</html>
