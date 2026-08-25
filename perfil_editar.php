<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

$erro = '';
$sucesso = '';

if (isset($_GET['erro']) && $_GET['erro'] === 'senha_excluir') {
    $erro = 'Senha incorreta. A conta não foi excluída.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha_atual = $_POST['senha_atual'];
    $senha_nova = $_POST['senha_nova'];

    if ($nome === '' || $email === '') {
        $erro = 'Nome e e-mail são obrigatórios.';
    } elseif ($senha_nova !== '' && $senha_atual === '') {
        $erro = 'Pra definir uma nova senha, informe também a senha atual.';
    } elseif ($senha_nova !== '' && !password_verify($senha_atual, $usuario['senha_hash'])) {
        $erro = 'Senha atual incorreta.';
    } else {
        // confirma que o novo e-mail não pertence a outro usuário
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $usuario['id']]);

        if ($stmt->fetch()) {
            $erro = 'Esse e-mail já está sendo usado por outra conta.';
        } else {
            if ($senha_nova !== '') {
                $novo_hash = password_hash($senha_nova, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, senha_hash = ? WHERE id = ?");
                $stmt->execute([$nome, $email, $novo_hash, $usuario['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ? WHERE id = ?");
                $stmt->execute([$nome, $email, $usuario['id']]);
            }

            $_SESSION['usuario_nome'] = $nome;
            $usuario['nome'] = $nome;
            $usuario['email'] = $email;
            $sucesso = 'Dados atualizados com sucesso!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Minha conta — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1>Minha conta</h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <?php if ($sucesso): ?>
      <p class="erro" style="background:#DDEBE3; border-color:var(--pine); color:var(--pine-dark);">
        <?= htmlspecialchars($sucesso) ?>
      </p>
    <?php endif; ?>

    <form method="POST" action="perfil_editar.php">
      <label for="nome">Nome</label>
      <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($usuario['nome']) ?>" required>

      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>

      <label for="senha_nova">Nova senha (deixe em branco pra manter a atual)</label>
      <div class="senha-wrapper">
        <input type="password" id="senha_nova" name="senha_nova" minlength="6">
        <button type="button" class="toggle-senha" data-target="senha_nova" aria-label="Mostrar senha">👁</button>
      </div>

      <label for="senha_atual">Senha atual (só necessária se for trocar a senha)</label>
      <div class="senha-wrapper">
        <input type="password" id="senha_atual" name="senha_atual">
        <button type="button" class="toggle-senha" data-target="senha_atual" aria-label="Mostrar senha">👁</button>
      </div>

      <div class="form-actions">
        <button type="submit">Salvar alterações</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>

  <div class="auth-card danger-zone">
    <h1>Excluir conta</h1>
    <p style="color:var(--ink-soft); font-size:13.5px; margin-bottom:18px;">
      Isso apaga sua conta permanentemente, junto com todos os seus gatos e tudo que
      está registrado neles (vacinas, pesos, lembretes, ração). Não tem como desfazer.
    </p>

    <form method="POST" action="usuario_excluir.php" id="form-excluir-conta">
      <label for="senha_atual_excluir">Digite sua senha pra confirmar</label>
      <div class="senha-wrapper">
        <input type="password" id="senha_atual_excluir" name="senha_atual" required>
        <button type="button" class="toggle-senha" data-target="senha_atual_excluir" aria-label="Mostrar senha">👁</button>
      </div>

      <button type="submit" class="btn-excluir" style="margin-top:14px;">Excluir minha conta permanentemente</button>
    </form>
  </div>

  <script>
    document.querySelectorAll('.toggle-senha').forEach(btn => {
      btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const mostrando = input.type === 'text';
        input.type = mostrando ? 'password' : 'text';
        btn.textContent = mostrando ? '👁' : '🙈';
        btn.setAttribute('aria-label', mostrando ? 'Mostrar senha' : 'Ocultar senha');
      });
    });
    document.getElementById('form-excluir-conta').addEventListener('submit', function (e) {
      const confirmar = confirm('Tem certeza ABSOLUTA que quer excluir sua conta? Todos os seus gatos e registros serão apagados permanentemente.');
      if (!confirmar) {
        e.preventDefault();
      }
    });
  </script>

</body>
</html>