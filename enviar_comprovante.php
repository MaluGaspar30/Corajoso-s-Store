
<?php
session_start();

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Envie o comprovante pelo formulário.');
}

include "app/cons.php";
require_once "app/DLL.php";

$pedido = isset($_POST['pedido']) ? preg_replace('/[^0-9]/', '', (string) $_POST['pedido']) : '';

if ($pedido === '') {
    exit('Número do pedido inválido.');
}

// Verifica se o pedido existe e pertence ao usuário conectado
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

if (!isset($_FILES['arquivo']) || !is_array($_FILES['arquivo'])) {
    exit('Arquivo não recebido. Verifique o php.ini.');
}

$arquivo = $_FILES['arquivo'];

if ($arquivo['error'] !== UPLOAD_ERR_OK) {
    if ($arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        exit('Nenhum arquivo foi selecionado para o envio.');
    }

    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE) {
        exit('O arquivo excedeu o limite máximo permitido pelo servidor (upload_max_filesize).');
    }

    exit('Falha no upload. Código: ' . $arquivo['error']);
}

$limite = 2 * 1024 * 1024;

if ($arquivo['size'] <= 0 || $arquivo['size'] > $limite) {
    exit('O arquivo deve ter até 2 MiB.');
}

$tipos = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
];

$info = finfo_open(FILEINFO_MIME_TYPE);

if ($info === false) {
    exit('A verificação de arquivo falhou.');
}

$mime = finfo_file($info, $arquivo['tmp_name']);
finfo_close($info);

if ($mime === false || !isset($tipos[$mime])) {
    exit('Formato inválido: use JPG, PNG ou PDF.');
}

$pasta = __DIR__ . '/uploads/';

if (!is_dir($pasta)) {
    if (!mkdir($pasta, 0755, true)) {
        exit('Não foi possível criar a pasta de uploads.');
    }
}

$nomeNovo = bin2hex(random_bytes(16));
$nomeNovo .= '.' . $tipos[$mime];

$origem = $arquivo['tmp_name'];
$destino = $pasta . $nomeNovo;

if (move_uploaded_file($origem, $destino)) {

    $dataHora = date('Y-m-d H:i:s');
    $tamanhoBytes = (int) $arquivo['size'];

    $linhaRegistro = $dataHora . ' | ' . $nomeNovo . ' | ' . $tamanhoBytes . ' bytes | Pedido #' . $pedido . ' | Usuário: ' . $usuario . "\n";

    file_put_contents(__DIR__ . '/registro.txt', $linhaRegistro, FILE_APPEND | LOCK_EX);

    $sucesso = true;

} else {
    $sucesso = false;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante - Corajoso’s Store</title>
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

            <a href="carrinho.php">
                <img src="img/carrinho.png" alt="Carrinho">
                Carrinho
            </a>

            <a href="conta.php">Minha Conta</a>
        </nav>
    </div>
</header>

<div class="container">

    <div class="box-form">

        <?php if ($sucesso): ?>

            <h2>Comprovante enviado!</h2>

            <div class="aviso-bencao">
                <p><strong>✓ Envio realizado com sucesso!</strong></p>
                <p>Recebemos seu comprovante de pagamento.</p>
            </div>

            <p>
                O comprovante do seu pedido foi registrado em nossa loja.
                Agradecemos pela preferência!
            </p>

            <p style="text-align: center; margin: 20px 0;">
                <strong>Número do pedido:</strong>
                <strong>#<?= htmlspecialchars($pedido, ENT_QUOTES, 'UTF-8') ?></strong>
            </p>

            <a href="compras.php" class="btn">
                Voltar para minhas compras
            </a>

            <br><br>

            <p style="text-align: center;">
                <a href="index.php">Continuar comprando</a>
            </p>

        <?php else: ?>

            <h2>Não foi possível enviar</h2>

            <div class="erro-msg">
                Ocorreu um erro ao salvar seu comprovante. Tente novamente.
            </div>

            <a href="compras.php" class="btn">
                Voltar para minhas compras
            </a>

        <?php endif; ?>

    </div>

</div>

<footer>
    <div class="footer-conteudo">

        <div class="footer-centro">
            <h3>Corajosos Store - 2026</h3>
            <p>Josué 1 : 9</p>
        </div>

    </div>
</footer>

</body>
</html>
