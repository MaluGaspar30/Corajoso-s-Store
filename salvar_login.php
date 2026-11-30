<?php
session_start();
include "app/cons.php";
require_once "app/DLL.php";
require_once "enviar_email.php";

if (!isset($_SESSION['cpf_temp'])) {
    header('Location: cadastro1.php');
    exit;
}

extract($_POST);

$login = trim($login ?? '');
$senha = trim($senha ?? '');

$cpf_temp = preg_replace('/[^0-9]/', '', $_SESSION['cpf_temp']);

if ($login == "" || $senha == "") {
    header('Location: cadastro2.php');
    exit;
}

$senha_hash = password_hash($senha, PASSWORD_DEFAULT);

$consulta = "UPDATE usuarios SET login = '$login', senha = '$senha_hash' WHERE cpf = '$cpf_temp'";
banco($server, $user, $password, $db, $consulta);

$consulta_user = "SELECT * FROM usuarios WHERE cpf = '$cpf_temp'";
$resultado_user = banco($server, $user, $password, $db, $consulta_user);

if ($resultado_user && $resultado_user->num_rows > 0) {
    $usuario = $resultado_user->fetch_assoc();

    $_SESSION['usuario_logado'] = true;
    $_SESSION['usuario_id']     = $usuario['id_usuario'] ?? $usuario['id'];
    $_SESSION['usuario_nome']   = $usuario['nome'];
    $_SESSION['usuario_login']  = $usuario['login'];

    $_SESSION['dados_usuario'] = [
        'nome'     => $usuario['nome'],
        'email'    => $usuario['email'] ?? '',
        'cpf'      => $usuario['cpf'],
        'endereco' => $usuario['endereco'],
        'bairro'   => $usuario['bairro'],
        'cidade'   => $usuario['cidade'],
        'estado'   => $usuario['estado'],
        'cep'      => $usuario['cep']
    ];

    $nome_usuario  = trim($usuario['nome'] ?? $login);
    $email_usuario = trim($usuario['email'] ?? '');

    if ($email_usuario !== '') {
        $assunto = "Bem-vindo(a) à Corajoso's Store!";
        $corpoHtml = "
            <div style='font-family: Arial, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e6e6e6; border-radius: 10px; overflow: hidden;'>
                <div style='background: #b30000; color: #ffffff; padding: 18px 22px; text-align: center;'>
                    <div style='font-size: 13px; letter-spacing: 1px; text-transform: uppercase;'>Corajoso's Store</div>
                    <h2 style='margin: 6px 0 0 0; font-size: 22px; font-weight: bold;'>Cadastro Confirmado!</h2>
                </div>
                <div style='padding: 22px; color: #222222; line-height: 1.5; font-size: 15px;'>
                    <p style='margin-top: 0;'>Olá, <strong>$nome_usuario</strong>!</p>
                    <p>Seu cadastro na <strong>Corajoso's Store</strong> foi concluído com sucesso.</p>
                    <div style='background: #fff5f5; border-left: 4px solid #b30000; padding: 12px 14px; border-radius: 6px; margin: 16px 0;'>
                        <strong>Seu login de acesso:</strong> $login
                    </div>
                    <p style='margin-bottom: 0;'>Agora você já pode acessar a loja e fazer suas compras. Que Deus abençoe você!</p>
                </div>
            </div>
        ";

        $enviou = enviarEmailLoja($email_usuario, $nome_usuario, $assunto, $corpoHtml);
        if (!$enviou) {
            error_log("Falha ao enviar e-mail de cadastro para: $email_usuario");
        }
    }
}

$p_id = $produto_id ?? $_SESSION['produto_id_temp'] ?? null;

unset($_SESSION['cpf_temp']);
unset($_SESSION['produto_id_temp']);

if ($p_id) {
    if (!isset($_SESSION['carrinho'])) {
        $_SESSION['carrinho'] = [];
    }
    if (isset($_SESSION['carrinho'][$p_id])) {
        $_SESSION['carrinho'][$p_id]++;
    } else {
        $_SESSION['carrinho'][$p_id] = 1;
    }

    header('Location: carrinho.php');
    exit;
}

$_SESSION['sucesso_login'] = "Cadastro finalizado com sucesso!";
header('Location: index.php');
exit;
?>