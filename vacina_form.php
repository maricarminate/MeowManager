<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';

if (!isset($_GET['gato_id'])) {
    header('Location: dashboard.php');
    exit;
}

$gato_id = $_GET['gato_id'];

// confirma que o gato existe e pertence ao usuário logado
$stmt = $pdo->prepare("SELECT * FROM gatos WHERE id = ? AND usuario_id = ?");
$stmt->execute([$gato_id, $_SESSION['usuario_id']]);
$gato = $stmt->fetch();

if (!$gato) {
    die('Gato não encontrado.');
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $data_aplicacao = $_POST['data_aplicacao'];
    $proxima_dose = $_POST['proxima_dose'] ?: null;

    if ($nome === '' || $data_aplicacao === '') {
        $erro = 'Preencha ao menos o nome da vacina e a data de aplicação.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO vacinas (gato_id, nome, data_aplicacao, proxima_dose)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$gato_id, $nome, $data_aplicacao, $proxima_dose]);

        header('Location: gato_perfil.php?id=' . $gato_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Registrar vacina — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1>Registrar vacina — <?= htmlspecialchars($gato['nome']) ?></h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="POST" action="vacina_form.php?gato_id=<?= $gato_id ?>">
      <label for="nome">Nome da vacina</label>
      <input type="text" id="nome" name="nome" placeholder="Ex: V4 Felina, Raiva, Antipulgas" required>

      <label for="data_aplicacao">Data de aplicação</label>
      <input type="date" id="data_aplicacao" name="data_aplicacao" required>

      <label for="proxima_dose">Próxima dose (opcional)</label>
      <input type="date" id="proxima_dose" name="proxima_dose">

      <div class="form-actions">
        <button type="submit">Registrar</button>
        <a href="gato_perfil.php?id=<?= $gato_id ?>" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>

</body>
</html>