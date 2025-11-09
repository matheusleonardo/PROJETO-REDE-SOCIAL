<?php
// CONFIGURAÇÕES DE SESSÃO SEGURA
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.gc_maxlifetime', 3600);

session_start();

// TIMEOUT POR INATIVIDADE
if (isset($_SESSION['ultimo_acesso']) && (time() - $_SESSION['ultimo_acesso'] > 900)) {
    session_unset();
    session_destroy();
    header('Location: index.php?erro=timeout'); // Redireciona para si mesmo com a msg de erro
    exit;
}
$_SESSION['ultimo_acesso'] = time();

// FUNÇÃO PARA REGENERAR ID DE SESSÃO
function regenerarSessaoSegura() {
    if (!isset($_SESSION['regenerated'])) {
        session_regenerate_id(true);
        $_SESSION['regenerated'] = true;
    }
}

function lerUsuarios() {
    $arquivo = 'usuarios.json';
    if (!file_exists($arquivo)) {
        return []; 
    }
    $dados = @file_get_contents($arquivo);
    if ($dados === false) {
        return null; 
    }
    $usuarios = json_decode($dados, true);
    if (json_last_error() !== JSON_ERROR_NONE && $dados !== '') {
         return null; 
    }
    return is_array($usuarios) ? $usuarios : [];
}


// ----- LÓGICA DE LOGIN E MENSAGENS -----
$error = '';
$success = '';

if (isset($_GET['erro'])) {
    if ($_GET['erro'] === 'sessaoinvalida') {
        $error = "Acesso negado. Por favor, faça o login para continuar.";
    }
    if ($_GET['erro'] === 'timeout') {
        $error = "Sua sessão expirou por inatividade. Faça o login novamente.";
    }
}

// Verifica se veio do cadastro bem-sucedido
if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'sucesso') {
    $success = "Cadastro realizado com sucesso! Faça o login.";
}

// Lógica de login...
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL) ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Preencha email e senha";
    } else {
        $usuarios = lerUsuarios();
        
        if ($usuarios === null) {
            $error = "Erro crítico: Não foi possível ler o arquivo 'usuarios.json'.";
        } elseif (empty($usuarios)) {
             $error = "Nenhum usuário cadastrado. Por favor, cadastre-se primeiro.";
        } else {
            $usuarioEncontrado = null;
            foreach ($usuarios as $user) {
                if (isset($user['email']) && $user['email'] === $email) {
                    $usuarioEncontrado = $user;
                    break;
                }
            }

            // Verifica a senha
            if ($usuarioEncontrado && isset($usuarioEncontrado['password']) && $password === $usuarioEncontrado['password']) {
                
                $_SESSION['usuario_logado'] = [
                    'email'    => $usuarioEncontrado['email'],
                    'name'     => $usuarioEncontrado['name'],
                    'username' => $usuarioEncontrado['username'],
                    'birth'    => $usuarioEncontrado['birth'],
                    'gender'   => $usuarioEncontrado['gender']
                ];
                
                regenerarSessaoSegura();
                header('Location: feed.php');
                exit;

            } else {
                $error = "Email ou senha inválidos";
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Login</h1>
    <?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
    <?php if($success) echo "<p style='color:green;'>$success</p>"; ?>

    <form method="POST">
        <label>Email:</label>
        <input type="email" name="email" required>
        <label>Senha:</label>
        <input type="password" name="password" required>
        <button type="submit">Entrar</button>
    </form>
    <p><a href="cadastro.php">Cadastrar-se</a></p>
</div>
</body>
</html>