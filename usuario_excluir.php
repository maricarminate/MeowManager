<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

$senha_atual = $_POST['senha_atual'] ?? '';

if (!password_verify($senha_atual, $usuario['senha_hash'])) {
    // senha errada: volta pra tela de edição com aviso
    header('Location: perfil_editar.php?erro=senha_excluir');
    exit;
}

// apaga as fotos de todos os gatos do usuário antes de excluir tudo
$stmt = $pdo->prepare("SELECT foto FROM gatos WHERE usuario_id = ? AND foto IS NOT NULL");
$stmt->execute([$usuario['id']]);
$fotos = $stmt->fetchAll();

foreach ($fotos as $f) {
    if (!empty($f['foto']) && file_exists($f['foto'])) {
        unlink($f['foto']);
    }
}

// exclui o usuário — o ON DELETE CASCADE apaga em cadeia:
// gatos -> vacinas, pesos, lembretes, racao_log
$stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
$stmt->execute([$usuario['id']]);

session_destroy();
header('Location: index.php?conta_excluida=1');
exit;
