<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';
require 'includes/helpers.php';

$erro = '';
$editando = false;
$gato = ['nome' => '', 'raca' => '', 'sexo' => 'F', 'data_nascimento' => '', 'castrado' => 0, 'foto' => null];

if (isset($_GET['id'])) {
    $editando = true;
    $stmt = $pdo->prepare("SELECT * FROM gatos WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$_GET['id'], $_SESSION['usuario_id']]);
    $gato = $stmt->fetch();

    if (!$gato) {
        die('Gato não encontrado.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $raca = trim($_POST['raca']);
    $sexo = $_POST['sexo'];
    $data_nascimento = $_POST['data_nascimento'] ?: null;
    $castrado = isset($_POST['castrado']) ? 1 : 0;
    $foto_path = $gato['foto']; // mantém a foto atual, a menos que uma nova seja enviada

    if ($nome === '') {
        $erro = 'O nome é obrigatório.';
    }

    // processa o upload, se veio um arquivo
    if (!$erro && isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $permitidos = ['image/jpeg', 'image/png', 'image/webp'];
        $tipo = mime_content_type($_FILES['foto']['tmp_name']);

        if (!in_array($tipo, $permitidos)) {
            $erro = 'A foto precisa ser um arquivo JPG, PNG ou WEBP.';
        } elseif ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
            $erro = 'A foto precisa ter no máximo 5MB.';
        } else {
            $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $nome_arquivo = 'gato_' . uniqid() . '.' . $extensao;
            $destino = 'uploads/gatos/' . $nome_arquivo;

            if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                // se estava editando e já tinha uma foto antiga, apaga pra não acumular lixo
                if ($editando && !empty($gato['foto']) && file_exists($gato['foto'])) {
                    unlink($gato['foto']);
                }
                $foto_path = $destino;
            } else {
                $erro = 'Não foi possível salvar a foto. Confira se a pasta uploads/gatos/ existe.';
            }
        }
    }

    if (!$erro) {
        if ($editando) {
            $stmt = $pdo->prepare("
                UPDATE gatos SET nome = ?, raca = ?, sexo = ?, data_nascimento = ?, castrado = ?, foto = ?
                WHERE id = ? AND usuario_id = ?
            ");
            $stmt->execute([$nome, $raca, $sexo, $data_nascimento, $castrado, $foto_path, $_POST['id'], $_SESSION['usuario_id']]);
            header('Location: gato_perfil.php?id=' . $_POST['id']);
            exit;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO gatos (usuario_id, nome, raca, sexo, data_nascimento, castrado, foto)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['usuario_id'], $nome, $raca, $sexo, $data_nascimento, $castrado, $foto_path]);
            header('Location: gato_perfil.php?id=' . $pdo->lastInsertId());
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title><?= $editando ? 'Editar' : 'Novo' ?> gato — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1><?= $editando ? 'Editar gato' : 'Novo perfil de gato' ?></h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="POST" action="gato_form.php<?= $editando ? '?id=' . $gato['id'] : '' ?>" enctype="multipart/form-data">
      <?php if ($editando): ?>
        <input type="hidden" name="id" value="<?= $gato['id'] ?>">
      <?php endif; ?>

      <label for="foto" class="foto-circle" title="Clique para escolher uma foto">
        <?php if (temFotoValida($gato)): ?>
          <img src="<?= htmlspecialchars($gato['foto']) ?>" alt="" id="foto-preview">
        <?php elseif ($editando): ?>
          <img src="<?= fotoPadrao($gato['id']) ?>" alt="" id="foto-preview">
        <?php else: ?>
          <img src="assets/img/gato-padrao-verde.svg" alt="" id="foto-preview">
        <?php endif; ?>
        <span class="foto-circle-badge">📷</span>
      </label>
      <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" class="foto-input-hidden">
      <p class="foto-hint">Clique no círculo pra <?= !empty($gato['foto']) ? 'trocar a' : 'escolher uma' ?> foto</p>

      <label for="nome">Nome</label>
      <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($gato['nome']) ?>" required>

      <label for="raca">Raça</label>
      <input type="text" id="raca" name="raca" value="<?= htmlspecialchars($gato['raca']) ?>">

      <label for="sexo">Sexo</label>
      <select id="sexo" name="sexo">
        <option value="F" <?= $gato['sexo'] === 'F' ? 'selected' : '' ?>>Fêmea</option>
        <option value="M" <?= $gato['sexo'] === 'M' ? 'selected' : '' ?>>Macho</option>
      </select>

      <label for="data_nascimento">Data de nascimento</label>
      <input type="date" id="data_nascimento" name="data_nascimento" value="<?= $gato['data_nascimento'] ?>">

      <label>
        <input type="checkbox" name="castrado" <?= $gato['castrado'] ? 'checked' : '' ?>>
        Castrado(a)
      </label>

      <div class="form-actions">
        <button type="submit"><?= $editando ? 'Salvar alterações' : 'Criar perfil' ?></button>
        <a href="<?= $editando ? 'gato_perfil.php?id=' . $gato['id'] : 'dashboard.php' ?>" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>

    <?php if ($editando): ?>
      <form method="POST" action="gato_excluir.php" id="form-excluir" style="margin-top:20px;">
        <input type="hidden" name="id" value="<?= $gato['id'] ?>">
        <button type="submit" class="btn-excluir">Excluir gato</button>
      </form>

      <script>
        document.getElementById('form-excluir').addEventListener('submit', function (e) {
          const confirmar = confirm('Tem certeza que quer excluir <?= addslashes($gato['nome']) ?>? Isso apaga também todas as vacinas, pesos, lembretes e registros de ração dele. Essa ação não pode ser desfeita.');
          if (!confirmar) {
            e.preventDefault();
          }
        });
      </script>
    <?php endif; ?>
  </div>
  <script>
    document.getElementById('foto').addEventListener('change', function (e) {
      const arquivo = e.target.files[0];
      if (!arquivo) return;

      const leitor = new FileReader();
      leitor.onload = function (evento) {
        document.getElementById('foto-preview').src = evento.target.result;
      };
      leitor.readAsDataURL(arquivo);
    });
  </script>

</body>
</html>