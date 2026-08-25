<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $gato_id = $_POST['gato_id'];

    // confirma que o lembrete pertence a um gato do usuário logado antes de mexer
    $stmt = $pdo->prepare("
        SELECT lembretes.id FROM lembretes
        JOIN gatos ON gatos.id = lembretes.gato_id
        WHERE lembretes.id = ? AND gatos.usuario_id = ?
    ");
    $stmt->execute([$id, $_SESSION['usuario_id']]);

    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE lembretes SET concluido = 1 WHERE id = ?");
        $stmt->execute([$id]);
    }

    header('Location: gato_perfil.php?id=' . $gato_id . '&aba=lembretes');
    exit;
}

header('Location: dashboard.php');
exit;