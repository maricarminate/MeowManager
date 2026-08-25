<?php
require 'includes/auth.php';
verificarLogin();
require 'config/db.php';
require 'includes/helpers.php';

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

// busca o gato, garantindo que pertence ao usuário logado
$stmt = $pdo->prepare("SELECT * FROM gatos WHERE id = ? AND usuario_id = ?");
$stmt->execute([$_GET['id'], $_SESSION['usuario_id']]);
$gato = $stmt->fetch();

if (!$gato) {
    die('Gato não encontrado.');
}

// define qual aba deve abrir ativa (padrão: vacinação)
$abas_validas = ['vacinacao', 'peso', 'lembretes', 'racao'];
$aba_ativa = $_GET['aba'] ?? 'vacinacao';
if (!in_array($aba_ativa, $abas_validas)) {
    $aba_ativa = 'vacinacao';
}

// vacinas, com dias restantes até a próxima dose já calculados no MySQL
$stmt = $pdo->prepare("
    SELECT *, DATEDIFF(proxima_dose, CURDATE()) AS dias_restantes
    FROM vacinas
    WHERE gato_id = ?
    ORDER BY data_aplicacao DESC
");
$stmt->execute([$gato['id']]);
$vacinas = $stmt->fetchAll();

$tem_alerta = false;
foreach ($vacinas as $v) {
    if ($v['dias_restantes'] !== null && $v['dias_restantes'] <= 7) {
        $tem_alerta = true;
        break;
    }
}

// histórico de peso
$stmt = $pdo->prepare("SELECT * FROM pesos WHERE gato_id = ? ORDER BY data_registro ASC");
$stmt->execute([$gato['id']]);
$pesos = $stmt->fetchAll();

// lembretes pendentes
$stmt = $pdo->prepare("
    SELECT *, DATEDIFF(data_hora, NOW()) AS dias_restantes
    FROM lembretes
    WHERE gato_id = ? AND concluido = 0
    ORDER BY data_hora ASC
");
$stmt->execute([$gato['id']]);
$lembretes = $stmt->fetchAll();

// ração e petiscos
$stmt = $pdo->prepare("SELECT * FROM racao_log WHERE gato_id = ? ORDER BY data_registro DESC");
$stmt->execute([$gato['id']]);
$racao = $stmt->fetchAll();

$total_mes = 0;
foreach ($racao as $r) {
    if (date('Y-m', strtotime($r['data_registro'])) === date('Y-m')) {
        $total_mes += $r['custo'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($gato['nome']) ?> — MeowManage</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <div class="app">
    <aside class="tabs">
      <p class="brand">MeowManage</p>
      <a href="perfil_editar.php" class="brand-sub" title="Editar minha conta">
        Olá, <?= htmlspecialchars($_SESSION['usuario_nome']) ?>
      </a>
      <a href="dashboard.php" class="add-cat">← voltar</a>
    </aside>

    <main class="spread">

      <div class="profile-header">
        <div class="profile-photo">
          <?php if (temFotoValida($gato)): ?>
            <img src="<?= htmlspecialchars($gato['foto']) ?>" alt="<?= htmlspecialchars($gato['nome']) ?>" class="profile-photo-img">
          <?php else: ?>
            <img src="<?= fotoPadrao($gato['id']) ?>" alt="" class="profile-photo-img">
          <?php endif; ?>
        </div>
        <div>
          <h1 class="profile-name"><?= htmlspecialchars($gato['nome']) ?></h1>
          <p class="profile-meta">
            <?= htmlspecialchars($gato['raca'] ?: 'SRD') ?> ·
            <?= $gato['sexo'] === 'F' ? 'FÊMEA' : 'MACHO' ?> ·
            <?= $gato['castrado'] ? 'CASTRADO(A)' : 'NÃO CASTRADO(A)' ?>
            · <a href="gato_form.php?id=<?= $gato['id'] ?>" class="editar-link">editar</a>
          </p>
          <div class="chip-row">
            <?php if ($tem_alerta): ?>
              <span class="chip warn"><span class="chip-dot"></span>Vacina vencendo em breve</span>
            <?php else: ?>
              <span class="chip"><span class="chip-dot"></span>Vacinas em dia</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <nav class="section-tabs">
        <button class="<?= $aba_ativa === 'vacinacao' ? 'active' : '' ?>" data-panel="vacinacao">Carteira de vacinação</button>
        <button class="<?= $aba_ativa === 'peso' ? 'active' : '' ?>" data-panel="peso">Histórico de peso</button>
        <button class="<?= $aba_ativa === 'lembretes' ? 'active' : '' ?>" data-panel="lembretes">Lembretes</button>
        <button class="<?= $aba_ativa === 'racao' ? 'active' : '' ?>" data-panel="racao">Ração &amp; petiscos</button>
      </nav>

      <!-- VACINAÇÃO -->
      <section class="panel <?= $aba_ativa === 'vacinacao' ? 'active' : '' ?>" id="vacinacao">
        <h2 class="section-title">Carimbos de vacina</h2>
        <p class="section-sub">Bordas tracejadas em vermelho indicam reforço em até 7 dias.</p>

        <div class="stamps-grid">
          <?php foreach ($vacinas as $vacina): ?>
            <?php $vencendo = $vacina['dias_restantes'] !== null && $vacina['dias_restantes'] <= 7; ?>
            <div class="stamp <?= $vencendo ? 'due' : '' ?>">
              <div class="stamp-name"><?= htmlspecialchars($vacina['nome']) ?></div>
              <div class="stamp-date">
                <?= date('d/m/Y', strtotime($vacina['data_aplicacao'])) ?>
                <?php if ($vencendo): ?>
                  <br>vence em <?= $vacina['dias_restantes'] ?>d
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>

          <a href="vacina_form.php?gato_id=<?= $gato['id'] ?>" class="stamp add-stamp">+ registrar</a>
        </div>
      </section>

      <!-- PESO -->
      <section class="panel <?= $aba_ativa === 'peso' ? 'active' : '' ?>" id="peso">
        <h2 class="section-title">Histórico de peso</h2>
        <p class="section-sub">Registro mensal, papel quadriculado como numa ficha clínica.</p>

        <?php if (empty($pesos)): ?>
          <p>Nenhum peso registrado ainda.</p>
        <?php else: ?>
          <?php
            $peso_atual = end($pesos);
            $valores = array_column($pesos, 'peso_kg');
            $min = min($valores);
            $max = max($valores);

            $margem = ($max - $min) * 0.2 ?: 0.5;
            $min -= $margem;
            $max += $margem;

            $largura = 480;
            $altura = 140;
            $n = count($pesos);
            $pontos = [];

            foreach ($pesos as $i => $p) {
                $x = $n > 1 ? ($i / ($n - 1)) * $largura : $largura / 2;
                $y = $altura - (($p['peso_kg'] - $min) / ($max - $min)) * $altura;
                $pontos[] = [round($x, 1), round($y, 1)];
            }
            $pontos_str = implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $pontos));
          ?>
          <div class="graph-card">
            <p class="weight-current">
              Peso atual <strong><?= number_format($peso_atual['peso_kg'], 2, ',', '.') ?> kg</strong>
              · última pesagem em <?= date('d/m/Y', strtotime($peso_atual['data_registro'])) ?>
            </p>
            <svg viewBox="0 0 <?= $largura ?> <?= $altura ?>" width="100%" height="160" preserveAspectRatio="none">
              <polyline points="<?= $pontos_str ?>" fill="none" stroke="#3F5B4A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
              <?php foreach ($pontos as $p): ?>
                <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="4" fill="#3F5B4A"/>
              <?php endforeach; ?>
            </svg>
          </div>
        <?php endif; ?>

        <br>
        <a href="peso_form.php?gato_id=<?= $gato['id'] ?>" class="add-cat">+ registrar peso</a>
      </section>

      <!-- LEMBRETES -->
      <section class="panel <?= $aba_ativa === 'lembretes' ? 'active' : '' ?>" id="lembretes">
        <h2 class="section-title">Lembretes</h2>
        <p class="section-sub">Post-its da rotina — remédio, consulta, banho.</p>

        <?php if (empty($lembretes)): ?>
          <p>Nenhum lembrete pendente.</p>
        <?php else: ?>
          <div class="reminders-list">
            <?php foreach ($lembretes as $lembrete): ?>
              <div class="sticky">
                <span class="sticky-date">
                  <?= date('d/m', strtotime($lembrete['data_hora'])) ?> ·
                  <?= date('H\hi', strtotime($lembrete['data_hora'])) ?>
                </span>
                <span class="sticky-title"><?= htmlspecialchars($lembrete['titulo']) ?></span>
                <form method="POST" action="lembrete_concluir.php" style="margin-top:10px;">
                  <input type="hidden" name="id" value="<?= $lembrete['id'] ?>">
                  <input type="hidden" name="gato_id" value="<?= $gato['id'] ?>">
                  <button type="submit" style="font-size:11px;">✓ concluído</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <br>
        <a href="lembrete_form.php?gato_id=<?= $gato['id'] ?>" class="add-cat">+ novo lembrete</a>
      </section>

      <!-- RAÇÃO -->
      <section class="panel <?= $aba_ativa === 'racao' ? 'active' : '' ?>" id="racao">
        <h2 class="section-title">Ração &amp; petiscos do mês</h2>
        <p class="section-sub">Lançamentos como num livro-caixa, fácil de comparar mês a mês.</p>

        <?php if (empty($racao)): ?>
          <p>Nenhum lançamento registrado ainda.</p>
        <?php else: ?>
          <table class="ledger">
            <thead>
              <tr><th>Item</th><th>Quantidade</th><th>Data</th><th>Custo</th></tr>
            </thead>
            <tbody>
              <?php foreach ($racao as $r): ?>
                <tr>
                  <td><?= htmlspecialchars($r['item']) ?></td>
                  <td><?= htmlspecialchars($r['quantidade']) ?></td>
                  <td><?= date('d/m/Y', strtotime($r['data_registro'])) ?></td>
                  <td><?= $r['custo'] ? 'R$ ' . number_format($r['custo'], 2, ',', '.') : '—' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>

          <p style="margin-top:14px; font-family: var(--font-mono); font-size:13px;">
            Total gasto este mês: <strong>R$ <?= number_format($total_mes, 2, ',', '.') ?></strong>
          </p>
        <?php endif; ?>

        <br>
        <a href="racao_form.php?gato_id=<?= $gato['id'] ?>" class="add-cat">+ novo lançamento</a>
      </section>

    </main>
  </div>

  <script src="assets/js/app.js"></script>
</body>
</html>