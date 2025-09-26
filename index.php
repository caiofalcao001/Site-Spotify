<?php
// --- CONFIGURAÇÕES E CONEXÃO COM O BANCO DE DADOS ---

$servidor = "localhost";
$usuario = "root";
$senha = "Senai@118"; // <-- LEMBRE-SE DE VERIFICAR SUA SENHA
$banco = "spotify_db";

$conexao = new mysqli($servidor, $usuario, $senha, $banco);

if ($conexao->connect_error) {
    die("Falha na conexão: " . $conexao->connect_error);
}


// --- LÓGICA DE SALVAR/ATUALIZAR (POST) ---

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome_musica'];
    $artista = $_POST['artista'];
    $data = $_POST['data_lancamento'];

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $id = $_POST['id'];
        $sql = "UPDATE musicas SET nome = ?, artista = ?, data_lancamento = ? WHERE id = ?";
        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("sssi", $nome, $artista, $data, $id);
    } else {
        $sql = "INSERT INTO musicas (nome, artista, data_lancamento) VALUES (?, ?, ?)";
        $stmt = $conexao->prepare($sql);
        $stmt->bind_param("sss", $nome, $artista, $data);
    }
    
    $stmt->execute();
    $stmt->close();
    
    // Após salvar, redireciona para a lista de músicas
    header('Location: index.php?action=listar');
    exit;
}


// --- LÓGICA DE EXIBIÇÃO (GET) ---

// ALTERAÇÃO 1: A ação padrão agora é 'home'
$action = $_GET['action'] ?? 'home'; 

$musica_para_editar = null;
$musicas = [];

// Apenas busca a lista de músicas se a ação for 'listar' ou 'editar'
if ($action == 'listar' || $action == 'editar') {
    $sql = "SELECT * FROM musicas ORDER BY id DESC";
    $resultado = $conexao->query($sql);
    if ($resultado->num_rows > 0) {
        while($linha = $resultado->fetch_assoc()) {
            $musicas[] = $linha;
        }
    }
}

if ($action == 'editar' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT * FROM musicas WHERE id = ?";
    $stmt = $conexao->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $musica_para_editar = $resultado->fetch_assoc();
    $stmt->close();
}

$conexao->close();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Gerenciador de Músicas - Spotify com MySQL</title>
    <link rel="stylesheet" href="style.css">
    <style>
        table{width:100%;border-collapse:collapse;margin-top:20px}th,td{padding:12px 15px;border:1px solid #282828;text-align:left}th{background-color:#1DB954;color:#121212;font-weight:bold}tr:nth-child(even){background-color:#202020}.action-link{color:#1DB954;text-decoration:none;font-weight:bold}.action-link:hover{text-decoration:underline}
    </style>
</head>
<body>
<div class="container">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/26/Spotify_logo_with_text.svg/2560px-Spotify_logo_with_text.svg.png" alt="Spotify_logo_with_text" class="header-image" width="480">
    <hr>
    <nav class="navbar">
        <ul>
            <li><a href="index.php?action=home">Home</a></li>
            <li><a href="index.php?action=listar">Visualizar Músicas</a></li>
            <li><a href="index.php?action=cadastrar">Cadastrar Nova</a></li>
        </ul>
    </nav>
    <hr>

    <?php // --- ÁREA DE CONTEÚDO DINÂMICO --- ?>

    <?php if ($action == 'home'): ?>
        <h1>Bem-vindo ao seu Cadastro de Músicas</h1><br>
        <p class="justified">Este é um sistema simples para gerenciar sua coleção de músicas, agora conectado a um banco de dados MySQL. Use o menu de navegação acima para cadastrar uma nova música ou para visualizar as que já foram adicionadas.</p>
        <p class="citation">"A única coisa que você absolutamente tem que saber é onde encontrar a trilha sonora para cada momento da sua vida."</p> 
    <?php endif; ?>

    <?php if ($action == 'listar'): ?>
        <h1>Músicas Cadastradas</h1>
        <?php if (empty($musicas)): ?>
            <p style="text-align: center;">Nenhuma música cadastrada ainda. <a href="index.php?action=cadastrar" class="action-link">Cadastre a primeira!</a></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nome da Música</th>
                        <th>Artista</th>
                        <th>Data de Lançamento</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($musicas as $musica): ?>
                    <tr>
                        <td><?= htmlspecialchars($musica['nome']) ?></td>
                        <td><?= htmlspecialchars($musica['artista']) ?></td>
                        <td><?= date('d/m/Y', strtotime($musica['data_lancamento'])) ?></td>
                        <td>
                            <a href="index.php?action=editar&id=<?= $musica['id'] ?>" class="action-link">Editar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($action == 'cadastrar' || ($action == 'editar' && $musica_para_editar)): ?>
        <h1><?= $action == 'cadastrar' ? 'Cadastrar Nova Música' : 'Editar Música' ?></h1>
        <form action="index.php" method="POST" style="text-align: left; max-width: 500px; margin: auto;">
            <?php if ($action == 'editar'): ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($musica_para_editar['id']) ?>">
            <?php endif; ?>
            <div style="margin-bottom: 15px;">
                <label for="nome_musica" style="display: block; margin-bottom: 5px; color: #B3B3B3;">Nome da Música:</label>
                <input type="text" id="nome_musica" name="nome_musica" required value="<?= htmlspecialchars($musica_para_editar['nome'] ?? '') ?>" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #535353; background-color: #333; color: white;">
            </div>
            <div style="margin-bottom: 15px;">
                <label for="artista" style="display: block; margin-bottom: 5px; color: #B3B3B3;">Artista:</label>
                <input type="text" id="artista" name="artista" required value="<?= htmlspecialchars($musica_para_editar['artista'] ?? '') ?>" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #535353; background-color: #333; color: white;">
            </div>
            <div style="margin-bottom: 20px;">
                <label for="data_lancamento" style="display: block; margin-bottom: 5px; color: #B3B3B3;">Data de Lançamento:</label>
                <input type="date" id="data_lancamento" name="data_lancamento" required value="<?= htmlspecialchars($musica_para_editar['data_lancamento'] ?? '') ?>" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #535353; background-color: #333; color: white;">
            </div>
            <button type="submit" style="background-color: #1DB954; color: white; padding: 12px 20px; border: none; border-radius: 25px; font-weight: bold; cursor: pointer; width: 100%;">
                <?= $action == 'cadastrar' ? 'Cadastrar Música' : 'Salvar Alterações' ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="footer">
    © 2025 Spotify
</div>
</body>
</html>