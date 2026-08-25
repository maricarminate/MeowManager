<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];

    // confirma que o gato pertence ao usuário logado antes de excluir
    $stmt = $pdo->prepare("SELECT * FROM gatos WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$id, $_SESSION['usuario_id']]);
    $gato = $stmt->fetch();

    if ($gato) {
        // apaga o arquivo de foto do servidor, se existir
        if (!empty($gato['foto']) && file_exists($gato['foto'])) {
            unlink($gato['foto']);
        }

        // as tabelas vacinas, pesos, lembretes e racao_log têm
        // ON DELETE CASCADE, então excluir o gato já apaga tudo
        // relacionado a ele automaticamente
        $stmt = $pdo->prepare("DELETE FROM gatos WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$id, $_SESSION['usuario_id']]);
    }
}

header('Location: dashboard.php');
exit;