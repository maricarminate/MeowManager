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
    $item = trim($_POST['item']);
    $quantidade = trim($_POST['quantidade']);
    $data_registro = $_POST['data_registro'];
    $custo = $_POST['custo'] !== '' ? str_replace(',', '.', trim($_POST['custo'])) : null;

    if ($item === '' || $data_registro === '') {
        $erro = 'Preencha o item e a data do lançamento.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO racao_log (gato_id, item, quantidade, data_registro, custo)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$gato_id, $item, $quantidade, $data_registro, $custo]);

        header('Location: gato_perfil.php?id=' . $gato_id . '&aba=racao');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Novo lançamento — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1>Ração / petisco — <?= htmlspecialchars($gato['nome']) ?></h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="POST" action="racao_form.php?gato_id=<?= $gato_id ?>">
      <label for="item">Item</label>
      <input type="text" id="item" name="item" placeholder="Ex: Ração premium 3kg" required>

      <label for="quantidade">Quantidade</label>
      <input type="text" id="quantidade" name="quantidade" placeholder="Ex: 1 pacote, 12 un.">

      <label for="data_registro">Data</label>
      <input type="date" id="data_registro" name="data_registro" required>

      <label for="custo">Custo em R$ (opcional)</label>
      <input type="text" id="custo" name="custo" placeholder="Ex: 89,90">

      <div class="form-actions">
        <button type="submit">Registrar</button>
        <a href="gato_perfil.php?id=<?= $gato_id ?>&aba=racao" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>

</body>
</html>