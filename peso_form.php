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
    $peso_kg = str_replace(',', '.', trim($_POST['peso_kg']));
    $data_registro = $_POST['data_registro'];

    if (!is_numeric($peso_kg) || $peso_kg <= 0 || $data_registro === '') {
        $erro = 'Informe um peso válido e a data do registro.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO pesos (gato_id, peso_kg, data_registro)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$gato_id, $peso_kg, $data_registro]);

        header('Location: gato_perfil.php?id=' . $gato_id . '&aba=peso');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Registrar peso — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1>Registrar peso — <?= htmlspecialchars($gato['nome']) ?></h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="POST" action="peso_form.php?gato_id=<?= $gato_id ?>">
      <label for="peso_kg">Peso (kg)</label>
      <input type="text" id="peso_kg" name="peso_kg" placeholder="Ex: 4,1" required>

      <label for="data_registro">Data do registro</label>
      <input type="date" id="data_registro" name="data_registro" required>

      <div class="form-actions">
        <button type="submit">Registrar</button>
        <a href="gato_perfil.php?id=<?= $gato_id ?>&aba=peso" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>

</body>
</html>