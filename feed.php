<?php
// CONFIGURAÇÕES DE SESSÃO SEGURA
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.gc_maxlifetime', 3600);

session_start();

// TIMEOUT POR INATIVIDADE (15 min)
if (isset($_SESSION['ultimo_acesso']) && (time() - $_SESSION['ultimo_acesso'] > 900)) {
    session_unset();
    session_destroy();
    header('Location: index.php?erro=timeout'); //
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

function lerPosts() {
    $arquivo = 'posts.json';
    if (!file_exists($arquivo)) {
        return [];
    }
    $dados = file_get_contents($arquivo);
    $posts = json_decode($dados, true);
    return is_array($posts) ? $posts : [];
}

function salvarPosts($posts) {
    $arquivo = 'posts.json';
    $dados = json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($arquivo, $dados) === false) {
        return false;
    }
    return true;
}

function adicionarPost($posts, $nome, $username, $texto) {
    $texto = trim(strip_tags($texto));
    if ($texto !== '') {
        $novoPost = [
            'autor'    => $nome,
            'username' => $username,
            'conteudo' => $texto,
            'likes'    => [] 
        ];
        $posts[] = $novoPost;
    }
    return $posts;
}

function curtirPost($posts, $id, $username) { 
    if (isset($posts[$id])) {
        if (!is_array($posts[$id]['likes'])) {
            $posts[$id]['likes'] = [];
        }
        $likeIndex = array_search($username, $posts[$id]['likes']);
        if ($likeIndex === false) {
            $posts[$id]['likes'][] = $username;
        } else {
            unset($posts[$id]['likes'][$likeIndex]);
            $posts[$id]['likes'] = array_values($posts[$id]['likes']); 
        }
    }
    return $posts;
}

// ---------------------- EXECUÇÃO ----------------------

$usuario = $_SESSION['usuario_logado'];
$name = $usuario['name'];
$username = $usuario['username']; 

$posts = lerPosts();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['novoPost'])) {
        $novoTexto = $_POST['novoPost'] ?? '';
        $posts = adicionarPost($posts, $name, $username, $novoTexto);
        salvarPosts($posts);
        header('Location: feed.php'); 
        exit;
    }

    if (isset($_POST['curtir'])) {
        $postId = filter_input(INPUT_POST, 'curtir', FILTER_VALIDATE_INT);
        if ($postId !== false && $postId >= 0) {
            $posts = curtirPost($posts, $postId, $username); 
            salvarPosts($posts);
            header('Location: feed.php'); 
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Feed - Rede Social</title>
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
        <div class="perfil">
            <img src="https://i.pravatar.cc/150?u=<?php echo htmlspecialchars($username); ?>" alt="Foto de Perfil" />
            <div>
                <div class="nome"><?php echo htmlspecialchars($name); ?></div>
                <div class="usuario">@<?php echo htmlspecialchars($username); ?></div>
            </div>
            
            <div style="margin-left: auto;">
                <a href="perfil.php" class="btn-link" style="margin-top: 0;">Meu Perfil</a>
            </div>
        </div>

        <div class="campo-postagem">
            <form method="POST">
                <textarea name="novoPost" placeholder="Quais são as novidades?"></textarea>
                <button type="submit">Postar</button>
            </form>
        </div>

        <div class="postagens">
            <?php if (empty($posts)): ?>
                <p class="postagem-vazia">Ainda não há nenhuma postagem. Seja o primeiro!</p>
            <?php else: ?>
                <?php 
                $postsExibicao = array_reverse($posts, true); 
                $currentUser = $_SESSION['usuario_logado']['username']; 
                ?>
                <?php foreach ($postsExibicao as $id => $post): ?>
                    <?php
                    $postLikes = (isset($post['likes']) && is_array($post['likes'])) ? $post['likes'] : [];
                    $usuarioJaCurtiu = in_array($currentUser, $postLikes);
                    $likeCount = count($postLikes);
                    ?>
                    <div class="postagem">
                        <div class="cabecalho">
                            <img src="https://i.pravatar.cc/150?u=<?php echo htmlspecialchars($post['username']); ?>" alt="Usuário" />
                            <div><?php echo htmlspecialchars($post['autor']); ?> (@<?php echo htmlspecialchars($post['username']); ?>)</div>
                        </div>
                        <div class="conteudo"><?php echo htmlspecialchars($post['conteudo']); ?></div>
                        <div class="interacoes">
                            <form method="POST" style="display:inline;">
                                <button type="submit" name="curtir" value="<?php echo $id; ?>">
                                    <?php if ($usuarioJaCurtiu): ?>
                                        ❤️ Descurtir (<?php echo $likeCount; ?>)
                                    <?php else: ?>
                                        🤍 Curtir (<?php echo $likeCount; ?>)
                                    <?php endif; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>