<?php
// se já estiver logado, não faz sentido ficar na tela de boas-vindas
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MeowManager — Diário de cuidados felinos</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="hero">
    <p class="hero-brand">MeowManager</p>

    <h1 class="hero-title">O diário de cuidados do seu gato, só que digital.</h1>
    <p class="hero-sub">
      Crie um perfil pra cada gatinho e acompanhe vacinas, peso, lembretes de rotina
      e gastos com ração — tudo num só lugar, com a cara de um diário de cuidados de verdade.
    </p>

    <div class="hero-actions">
      <a href="cadastro.php" class="btn btn-primary">Criar minha conta</a>
      <a href="login.php" class="btn btn-secondary">Já tenho conta</a>
    </div>

    <div class="feature-grid">
      <div class="feature-card">
        <div class="feature-stamp">💉</div>
        <h3>Carteira de vacinação</h3>
        <p>Registre cada dose e receba alerta quando o reforço estiver chegando.</p>
      </div>
      <div class="feature-card">
        <div class="feature-stamp">⚖️</div>
        <h3>Histórico de peso</h3>
        <p>Acompanhe a evolução do peso mês a mês com um gráfico simples.</p>
      </div>
      <div class="feature-card">
        <div class="feature-stamp">⏰</div>
        <h3>Lembretes</h3>
        <p>Remédio de pulga, consulta veterinária — nada passa despercebido.</p>
      </div>
      <div class="feature-card">
        <div class="feature-stamp">🐾</div>
        <h3>Ração &amp; petiscos</h3>
        <p>Anote as compras do mês e veja quanto está gastando com cada gato.</p>
      </div>
    </div>
  </div>

</body>
</html>