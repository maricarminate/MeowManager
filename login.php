<?php
require 'config/db.php';
session_start();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];

        // atualiza a lista de "contas recentes" guardada no cookie
        // (só nome/e-mail, NUNCA a senha)
        $recentes = [];
        if (isset($_COOKIE['contas_recentes'])) {
            $recentes = json_decode($_COOKIE['contas_recentes'], true) ?: [];
        }

        // remove essa conta da lista se já estava (pra recolocar em 1º)
        $recentes = array_filter($recentes, fn($c) => $c['email'] !== $usuario['email']);

        array_unshift($recentes, ['nome' => $usuario['nome'], 'email' => $usuario['email']]);
        $recentes = array_slice($recentes, 0, 4); // guarda só as 4 últimas

        setcookie('contas_recentes', json_encode($recentes), time() + (60 * 60 * 24 * 30), '/');

        header('Location: dashboard.php');
        exit;
    } else {
        $erro = 'E-mail ou senha incorretos.';
    }
}

$recentes = [];
if (isset($_COOKIE['contas_recentes'])) {
    $recentes = json_decode($_COOKIE['contas_recentes'], true) ?: [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Entrar — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="auth-card">
    <h1>Entrar</h1>

    <?php if ($erro): ?>
      <p class="erro"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <?php if (!empty($recentes)): ?>
      <p style="font-family:var(--font-mono); font-size:11px; text-transform:uppercase; letter-spacing:0.08em; color:var(--ink-soft); margin-bottom:10px;">
        Contas recentes
      </p>
      <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:22px;">
        <?php foreach ($recentes as $conta): ?>
          <div class="conta-recente-wrap">
            <button type="button" class="conta-recente" data-email="<?= htmlspecialchars($conta['email']) ?>">
              <?= htmlspecialchars($conta['nome']) ?>
            </button>
            <button type="button" class="conta-remover" data-email="<?= htmlspecialchars($conta['email']) ?>" title="Remover conta salva" aria-label="Remover conta salva">×</button>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" required>

      <label for="senha">Senha</label>
      <div class="senha-wrapper">
        <input type="password" id="senha" name="senha" required>
        <button type="button" class="toggle-senha" data-target="senha" aria-label="Mostrar senha">👁</button>
      </div>

      <button type="submit">Entrar</button>
    </form>

    <p>Ainda não tem conta? <a href="cadastro.php">Cadastrar</a></p>
  </div>

  <script>
    document.querySelectorAll('.conta-recente').forEach(btn => {
      btn.addEventListener('click', () => {
        document.getElementById('email').value = btn.dataset.email;
        document.getElementById('senha').focus();
      });
    });

    function lerContasRecentes() {
      const match = document.cookie.match(/(?:^|; )contas_recentes=([^;]*)/);
      if (!match) return [];
      try {
        return JSON.parse(decodeURIComponent(match[1]));
      } catch (e) {
        return [];
      }
    }

    function salvarContasRecentes(lista) {
      const trintaDias = 60 * 60 * 24 * 30;
      document.cookie = 'contas_recentes=' + encodeURIComponent(JSON.stringify(lista)) + '; path=/; max-age=' + trintaDias;
    }

    document.querySelectorAll('.conta-remover').forEach(btn => {
      btn.addEventListener('click', () => {
        const email = btn.dataset.email;
        const restantes = lerContasRecentes().filter(c => c.email !== email);
        salvarContasRecentes(restantes);
        btn.closest('.conta-recente-wrap').remove();
      });
    });
    document.querySelectorAll('.toggle-senha').forEach(btn => {
      btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const mostrando = input.type === 'text';
        input.type = mostrando ? 'password' : 'text';
        btn.textContent = mostrando ? '👁' : '🙈';
        btn.setAttribute('aria-label', mostrando ? 'Mostrar senha' : 'Ocultar senha');
      });
    });
  </script>

</body>
</html>