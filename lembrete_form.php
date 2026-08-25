<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';

if (!isset($_GET['gato_id'])) {
    header('Location: dashboard.php');
    exit;
}

$gato_id = $_GET['gato_id'];

$stmt = $pdo->prepare("SELECT * FROM gatos WHERE id = ? AND usuario_id = ?");
$stmt->execute([$gato_id, $_SESSION['usuario_id']]);
$gato = $stmt->fetch();

if (!$gato) {
    die('Gato não encontrado.');
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo']);
    $data = $_POST['data'];
    $hora = $_POST['hora'] ?: '08:00';

    if ($titulo === '' || $data === '') {
        $erro = 'Preencha o título e a data do lembrete.';
    } else {
        $data_hora = $data . ' ' . $hora . ':00';

        $stmt = $pdo->prepare("
            INSERT INTO lembretes (gato_id, titulo, data_hora)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$gato_id, $titulo, $data_hora]);

        header('Location: gato_perfil.php?id=' . $gato_id . '&aba=lembretes');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Novo lembrete — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1>Novo lembrete — <?= htmlspecialchars($gato['nome']) ?></h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="POST" action="lembrete_form.php?gato_id=<?= $gato_id ?>">
      <label for="titulo">O que precisa ser feito?</label>
      <input type="text" id="titulo" name="titulo" placeholder="Ex: Aplicar antipulgas" required>

      <label for="data">Data</label>
      <input type="date" id="data" name="data" required>

      <label for="hora">Hora (opcional)</label>
      <input type="time" id="hora" name="hora">

      <div class="form-actions">
        <button type="submit">Criar lembrete</button>
        <a href="gato_perfil.php?id=<?= $gato_id ?>&aba=lembretes" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>

</body>
</html>