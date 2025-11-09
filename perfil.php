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
    header('Location: index.php?erro=timeout');
    exit;
}
$_SESSION['ultimo_acesso'] = time();

// VALIDAÇÃO: VERIFICA SE O USUÁRIO ESTÁ LOGADO
if (!isset($_SESSION['usuario_logado'])) {
    header('Location: index.php?erro=sessaoinvalida'); //
    exit;
}


function regenerarSessaoSegura() {
    if (!isset($_SESSION['regenerated'])) {
        session_regenerate_id(true);
        $_SESSION['regenerated'] = true;
    }
}
regenerarSessaoSegura();

// CARREGA INFORMAÇÕES DO USUÁRIO LOGADO
$usuario = $_SESSION['usuario_logado'];
$name = $usuario['name'];
$username = $usuario['username'];
$email = $usuario['email'];
$birth = $usuario['birth'];   
$gender = $usuario['gender']; 

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meu Perfil - Rede Social</title>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <aside>
        <div class="nav-icons">
            <a href="feed.php">
                <img src="https://cdn-icons-png.flaticon.com/512/25/25694.png" alt="Início" />
            </a>
            <img src="https://cdn-icons-png.flaticon.com/512/54/54481.png" alt="Buscar" />
            <img src="https://cdn-icons-png.flaticon.com/512/1828/1828817.png" alt="Curtir" />
            <a href="perfil.php">
                <img src="https://cdn-icons-png.flaticon.com/512/1077/1077063.png" alt="Perfil" />
            </a>
        </div>
        <form action="logout.php" method="post">
            <button class="logout-btn" type="submit">Sair</button>
        </form>
    </aside>
    <main>
        <div class="perfil" style="padding-bottom: 1.5rem; border-bottom: 1px solid #eee;">
            <img src="https://i.pravatar.cc/150?u=<?php echo htmlspecialchars($username); ?>" alt="Foto de Perfil" />
            <div>
                <div class="nome"><?php echo htmlspecialchars($name); ?></div>
                <div class="usuario">@<?php echo htmlspecialchars($username); ?></div>
            </div>
            
            <div style="margin-left: auto;">
                <button>Editar Perfil</button>
            </div>
        </div>

        <div class="profile-details-card">
            <h2>Informações da Conta</h2>
            
            <div class="detail-item">
                <span class="detail-label">Nome Completo</span>
                <span class="detail-value"><?php echo htmlspecialchars($name); ?></span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Nome de Usuário</span>
                <span class="detail-value">@<?php echo htmlspecialchars($username); ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Email de Login</span>
                <span class="detail-value"><?php echo htmlspecialchars($email); ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Data de Nascimento</span>
                <span class="detail-value">
                    <?php 
                        $dataNasc = date_create($birth);
                        echo date_format($dataNasc, 'd/m/Y'); 
                    ?>
                </span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Gênero</span>
                <span class="detail-value"><?php echo htmlspecialchars(ucfirst($gender)); ?></span>
            </div>
            
        </div>
        
    </main>
</body>
</html>