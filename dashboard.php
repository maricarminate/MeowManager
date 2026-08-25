<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';
require 'includes/helpers.php';

$stmt = $pdo->prepare("SELECT * FROM gatos WHERE usuario_id = ? ORDER BY nome");
$stmt->execute([$_SESSION['usuario_id']]);
$gatos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Meus gatos — MeowManager</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="app">
    <aside class="tabs">
      <p class="brand">MeowManager</p>
      <a href="perfil_editar.php" class="brand-sub" title="Editar minha conta">
        Olá, <?= htmlspecialchars($_SESSION['usuario_nome']) ?>
      </a>

      <?php if (empty($gatos)): ?>
        <p>Você ainda não cadastrou nenhum gato.</p>
      <?php else: ?>
        <?php foreach ($gatos as $gato): ?>
          <a href="gato_perfil.php?id=<?= $gato['id'] ?>" class="cat-tab">
            <?php if (temFotoValida($gato)): ?>
              <img src="<?= htmlspecialchars($gato['foto']) ?>" alt="" class="cat-avatar cat-avatar-foto">
            <?php else: ?>
              <img src="<?= fotoPadrao($gato['id']) ?>" alt="" class="cat-avatar cat-avatar-foto">
            <?php endif; ?>
            <?= htmlspecialchars($gato['nome']) ?>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>

      <a href="gato_form.php" class="add-cat">+ Novo perfil</a>
      <a href="logout.php" class="add-cat">Sair</a>
    </aside>

    <main class="spread welcome-panel">
      <h1>Bem-vinda, <?= htmlspecialchars($_SESSION['usuario_nome']) ?>!</h1>
      <p>Selecione um gato pra ver a carteira de vacinação, peso, lembretes e ração.</p>

      <div class="cat-grid">
        <?php foreach ($gatos as $gato): ?>
          <a href="gato_perfil.php?id=<?= $gato['id'] ?>" class="cat-card">
            <?php if (temFotoValida($gato)): ?>
              <img src="<?= htmlspecialchars($gato['foto']) ?>" alt="<?= htmlspecialchars($gato['nome']) ?>" class="cat-avatar cat-avatar-foto">
            <?php else: ?>
              <img src="<?= fotoPadrao($gato['id']) ?>" alt="" class="cat-avatar cat-avatar-foto">
            <?php endif; ?>
            <div class="cat-card-name"><?= htmlspecialchars($gato['nome']) ?></div>
            <div class="cat-card-meta"><?= htmlspecialchars($gato['raca'] ?: 'SRD') ?></div>
          </a>
        <?php endforeach; ?>

        <a href="gato_form.php" class="cat-card cat-card-new">
          + Novo perfil
        </a>
      </div>
    </main>
  </div>

</body>
</html>