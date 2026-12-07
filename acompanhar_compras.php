<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

$usuarioId = (int)$_SESSION['usuario_id'];
$novoCodigo = trim($_GET['novo'] ?? '');
$mensagemFeedback = '';
$tipoFeedback = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pedido_id'], $_POST['acao_pedido'])) {
    $pedidoId = (int)$_POST['pedido_id'];
    $acaoPedido = $_POST['acao_pedido'];

    $stmtCheck = $pdo->prepare("SELECT id, codigo_pedido, status FROM pedidos WHERE id = :pid AND usuario_id = :uid LIMIT 1");
    $stmtCheck->execute(['pid' => $pedidoId, 'uid' => $usuarioId]);
    $pedidoAlvo = $stmtCheck->fetch();

    if ($pedidoAlvo) {
        $statusAtual = $pedidoAlvo['status'];

        if ($acaoPedido === 'confirmar') {
            if ($statusAtual === 'Entregue') {
                $mensagemFeedback = "O pedido {$pedidoAlvo['codigo_pedido']} já foi confirmado como entregue.";
            } elseif ($statusAtual === 'Reembolsado' || $statusAtual === 'Cancelado') {
                $mensagemFeedback = "Não é possível confirmar entrega de um pedido {$statusAtual}.";
                $tipoFeedback = 'erro';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmtUpd = $pdo->prepare("UPDATE pedidos SET status = 'Entregue' WHERE id = :pid AND usuario_id = :uid");
                    $stmtUpd->execute(['pid' => $pedidoId, 'uid' => $usuarioId]);

                    $stmtLog = $pdo->prepare("INSERT INTO rastreamento_logs (pedido_id, descricao) VALUES (:pid, 'Recebimento confirmado pelo cliente')");
                    $stmtLog->execute(['pid' => $pedidoId]);

                    $pdo->commit();
                    $mensagemFeedback = "Recebimento do pedido {$pedidoAlvo['codigo_pedido']} confirmado com sucesso!";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $mensagemFeedback = "Erro ao confirmar o recebimento.";
                    $tipoFeedback = 'erro';
                }
            }
        } elseif ($acaoPedido === 'reembolso') {
            if ($statusAtual === 'Reembolsado') {
                $mensagemFeedback = "O reembolso do pedido {$pedidoAlvo['codigo_pedido']} já foi solicitado.";
            } else {
                $pdo->beginTransaction();
                try {
                    $stmtUpd = $pdo->prepare("UPDATE pedidos SET status = 'Reembolsado' WHERE id = :pid AND usuario_id = :uid");
                    $stmtUpd->execute(['pid' => $pedidoId, 'uid' => $usuarioId]);

                    $stmtLog = $pdo->prepare("INSERT INTO rastreamento_logs (pedido_id, descricao) VALUES (:pid, 'Reembolso solicitado pelo cliente')");
                    $stmtLog->execute(['pid' => $pedidoId]);

                    $pdo->commit();
                    $mensagemFeedback = "Reembolso solicitado para o pedido {$pedidoAlvo['codigo_pedido']}.";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $mensagemFeedback = "Erro ao solicitar o reembolso.";
                    $tipoFeedback = 'erro';
                }
            }
        }
    }
}

$stmtPedidos = $pdo->prepare("
    SELECT * FROM pedidos
    WHERE usuario_id = :uid
    ORDER BY data_pedido DESC, id DESC
");
$stmtPedidos->execute(['uid' => $usuarioId]);
$pedidos = $stmtPedidos->fetchAll();

$stmtItens = $pdo->prepare("
    SELECT pi.quantidade, pi.preco_unitario, p.nome, p.cor, p.imagem_url
    FROM pedido_itens pi
    JOIN produtos p ON pi.produto_id = p.id
    WHERE pi.pedido_id = :pid
");

$stmtLogs = $pdo->prepare("
    SELECT descricao, data_evento
    FROM rastreamento_logs
    WHERE pedido_id = :pid
    ORDER BY data_evento ASC, id ASC
");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechStore - Acompanhar Compras</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-main: #030b17; --bg-panel: #071326; --bg-card: #0a1930;
            --cyan: #00e5ff; --text-white: #ffffff; --text-muted: #94a3b8;
            --border-cyan: rgba(0, 229, 255, 0.3);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: var(--bg-main); color: var(--text-white); min-height: 100vh; padding: 20px; }
        .wrapper { max-width: 1050px; margin: 0 auto; }
        .top-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 24px; flex-wrap: wrap; gap: 12px;
        }
        .btn-link {
            background: var(--bg-panel); color: var(--text-white); border: 1px solid var(--border-cyan);
            padding: 10px 16px; border-radius: 10px; text-decoration: none; font-weight: 600;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .alert-ok {
            background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981;
            color: #6ee7b7; padding: 12px 16px; border-radius: 10px; margin-bottom: 18px;
        }
        .alert-erro {
            background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444;
            color: #fca5a5; padding: 12px 16px; border-radius: 10px; margin-bottom: 18px;
        }
        .order-card {
            background: var(--bg-panel); border: 1px solid var(--border-cyan);
            border-radius: 16px; padding: 20px; margin-bottom: 18px;
        }
        .order-top {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 10px; padding-bottom: 14px;
            border-bottom: 1px solid rgba(148,163,184,0.15); margin-bottom: 14px;
        }
        .status-badge {
            background: rgba(0, 229, 255, 0.16); color: var(--cyan);
            border: 1px solid var(--border-cyan); padding: 5px 12px;
            border-radius: 999px; font-size: 0.82rem; font-weight: 700;
        }
        .status-badge.entregue {
            background: rgba(16, 185, 129, 0.16); color: #6ee7b7; border-color: #10b981;
        }
        .status-badge.reembolsado, .status-badge.cancelado {
            background: rgba(239, 68, 68, 0.16); color: #fca5a5; border-color: #ef4444;
        }

        /* Barra visual de progresso da entrega */
        .progress-box {
            background: var(--bg-card);
            border: 1px solid rgba(0, 229, 255, 0.2);
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-bottom: 12px;
        }
        .progress-track {
            position: relative;
            height: 6px;
            background: rgba(148, 163, 184, 0.18);
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 14px;
        }
        .progress-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #0099cc, var(--cyan));
            box-shadow: 0 0 14px rgba(0, 229, 255, 0.65);
            transition: width 0.5s ease;
            position: relative;
        }
        .progress-fill::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
            animation: shine 2.2s infinite;
        }
        .progress-fill.done {
            background: linear-gradient(90deg, #059669, #10b981);
            box-shadow: 0 0 14px rgba(16, 185, 129, 0.55);
        }
        .progress-fill.alert {
            background: linear-gradient(90deg, #dc2626, #ef4444);
            box-shadow: 0 0 14px rgba(239, 68, 68, 0.5);
        }
        .progress-steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .p-step {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .p-dot {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--bg-panel);
            border: 1px solid rgba(148, 163, 184, 0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            flex-shrink: 0;
        }
        .p-step.active .p-dot {
            border-color: var(--cyan);
            color: var(--cyan);
            box-shadow: 0 0 10px rgba(0, 229, 255, 0.45);
            animation: pulseDot 1.6s infinite;
        }
        .p-step.active {
            color: #ffffff;
            font-weight: 600;
        }
        .p-step.done .p-dot {
            background: #10b981;
            border-color: #10b981;
            color: #030b17;
            box-shadow: none;
            animation: none;
        }
        .p-step.done {
            color: #a7f3d0;
        }
        @keyframes shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.12); }
        }

        .order-cols { display: grid; grid-template-columns: 1.2fr 1fr; gap: 18px; }
        .item-mini {
            display: flex; align-items: center; gap: 10px;
            background: var(--bg-card); padding: 10px; border-radius: 10px; margin-bottom: 8px;
        }
        .item-mini img { width: 52px; height: 46px; object-fit: contain; background: #040e1d; border-radius: 6px; padding: 3px; }
        .log-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .log-list li {
            background: var(--bg-card); padding: 10px 12px; border-radius: 10px;
            border-left: 3px solid var(--cyan); font-size: 0.88rem;
        }
        .log-date { display: block; font-size: 0.76rem; color: var(--text-muted); margin-top: 2px; }
        .order-actions {
            display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px;
            padding-top: 14px; border-top: 1px solid rgba(148,163,184,0.15);
        }
        .btn-confirm {
            background: #10b981; color: #030b17; border: none; padding: 9px 14px;
            border-radius: 9px; font-weight: 700; font-size: 0.85rem; cursor: pointer;
            display: inline-flex; align-items: center; gap: 7px;
        }
        .btn-confirm:hover:not(:disabled) { filter: brightness(1.08); }
        .btn-refund {
            background: rgba(239, 68, 68, 0.14); color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.45); padding: 9px 14px;
            border-radius: 9px; font-weight: 700; font-size: 0.85rem; cursor: pointer;
            display: inline-flex; align-items: center; gap: 7px;
        }
        .btn-refund:hover:not(:disabled) { background: rgba(239, 68, 68, 0.25); color: #fff; }
        .btn-confirm:disabled, .btn-refund:disabled {
            opacity: 0.45; cursor: not-allowed;
        }
        @media (max-width: 780px) {
            .order-cols { grid-template-columns: 1fr; }
            .progress-steps { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="top-bar">
        <h2><i class="fa-solid fa-truck-fast" style="color:var(--cyan)"></i> Acompanhar compras</h2>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="dashboard.php" class="btn-link"><i class="fa-solid fa-box-open"></i> Produtos</a>
            <a href="carrinho.php" class="btn-link"><i class="fa-solid fa-cart-shopping"></i> Carrinho de compras</a>
        </div>
    </div>

    <?php if ($novoCodigo !== ''): ?>
        <div class="alert-ok">
            Pedido <strong><?= htmlspecialchars($novoCodigo) ?></strong> registrado com sucesso!
        </div>
    <?php endif; ?>

    <?php if ($mensagemFeedback !== ''): ?>
        <div class="<?= $tipoFeedback === 'erro' ? 'alert-erro' : 'alert-ok' ?>">
            <?= htmlspecialchars($mensagemFeedback) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($pedidos)): ?>
        <div class="order-card" style="text-align:center; color:var(--text-muted);">
            Você ainda não possui compras registradas.
        </div>
    <?php else: ?>
        <?php foreach ($pedidos as $ped): ?>
            <?php
            $stmtItens->execute(['pid' => $ped['id']]);
            $itensPedido = $stmtItens->fetchAll();

            $stmtLogs->execute(['pid' => $ped['id']]);
            $logsPedido = $stmtLogs->fetchAll();

            $statusLower = mb_strtolower($ped['status']);
            $badgeClass = '';
            if ($statusLower === 'entregue') {
                $badgeClass = 'entregue';
            } elseif ($statusLower === 'reembolsado' || $statusLower === 'cancelado') {
                $badgeClass = 'reembolsado';
            }

            $jaEntregue = ($statusLower === 'entregue');
            $jaReembolsado = ($statusLower === 'reembolsado');

            $descricoesLogs = array_map(
                fn($l) => mb_strtolower($l['descricao'] ?? ''),
                $logsPedido
            );
            $textoLogs = implode(' | ', $descricoesLogs);

            $etapaAtual = 1; // 1 = Em análise, 2 = Saiu para entrega, 3 = Já chegou
            $porcentagemBarra = 20;
            $fillClass = '';
            $rotuloEtapa = 'Em análise';

            if ($statusLower === 'reembolsado' || $statusLower === 'cancelado') {
                $etapaAtual = 1;
                $porcentagemBarra = 100;
                $fillClass = 'alert';
                $rotuloEtapa = ucfirst($ped['status']);
            } elseif ($statusLower === 'entregue' || str_contains($textoLogs, 'entregue') || str_contains($textoLogs, 'recebimento confirmado')) {
                $etapaAtual = 3;
                $porcentagemBarra = 100;
                $fillClass = 'done';
                $rotuloEtapa = 'Já chegou';
            } elseif (
                in_array($statusLower, ['em trânsito', 'em preparação', 'a caminho'], true) ||
                str_contains($textoLogs, 'saiu para entrega') ||
                str_contains($textoLogs, 'em transporte') ||
                str_contains($textoLogs, 'coletado')
            ) {
                $etapaAtual = 2;
                $porcentagemBarra = 62;
                $rotuloEtapa = 'Saiu para entrega';
            }
            ?>
            <div class="order-card">
                <div class="order-top">
                    <div>
                        <strong>Pedido <?= htmlspecialchars($ped['codigo_pedido']) ?></strong>
                        <small style="color:var(--text-muted); margin-left:10px;">
                            <?= date('d/m/Y H:i', strtotime($ped['data_pedido'])) ?>
                        </small>
                    </div>
                    <div style="display:flex; align-items:center; gap:14px;">
                        <strong>Total: R$ <?= number_format((float)$ped['total'], 2, ',', '.') ?></strong>
                        <span class="status-badge <?= $badgeClass ?>"><?= htmlspecialchars($ped['status']) ?></span>
                    </div>
                </div>

                <p style="font-size:0.84rem; color:var(--text-muted); margin-bottom:14px;">
                    <i class="fa-solid fa-location-dot" style="color:var(--cyan)"></i>
                    Entrega: <?= htmlspecialchars($ped['endereco_entrega']) ?>
                </p>

                <div class="progress-box">
                    <div class="progress-header">
                        <span>
                            <i class="fa-solid fa-route" style="color:var(--cyan)"></i>
                            Status visual: <strong style="color:#fff"><?= htmlspecialchars($rotuloEtapa) ?></strong>
                        </span>
                        <strong style="color:var(--cyan)"><?= (int)$porcentagemBarra ?>%</strong>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill <?= $fillClass ?>" style="width: <?= (int)$porcentagemBarra ?>%;"></div>
                    </div>

                    <div class="progress-steps">
                        <div class="p-step <?= $etapaAtual > 1 ? 'done' : 'active' ?>">
                            <span class="p-dot"><i class="fa-solid <?= $etapaAtual > 1 ? 'fa-check' : 'fa-magnifying-glass' ?>"></i></span>
                            <span>Em análise</span>
                        </div>

                        <div class="p-step <?= $etapaAtual > 2 ? 'done' : ($etapaAtual === 2 ? 'active' : '') ?>">
                            <span class="p-dot"><i class="fa-solid <?= $etapaAtual > 2 ? 'fa-check' : 'fa-truck-fast' ?>"></i></span>
                            <span>Saiu para entrega</span>
                        </div>

                        <div class="p-step <?= $etapaAtual === 3 ? 'done active' : '' ?>">
                            <span class="p-dot"><i class="fa-solid fa-box-check"></i></span>
                            <span>Já chegou</span>
                        </div>
                    </div>
                </div>

                <div class="order-cols">
                    <div>
                        <h4 style="margin-bottom:10px; font-size:0.92rem;">Itens do pedido</h4>
                        <?php foreach ($itensPedido as $it): ?>
                            <div class="item-mini">
                                <img src="<?= htmlspecialchars($it['imagem_url']) ?>" alt="<?= htmlspecialchars($it['nome']) ?>">
                                <div style="flex:1;">
                                    <div style="font-size:0.88rem; font-weight:600;"><?= htmlspecialchars($it['nome']) ?></div>
                                    <small style="color:var(--text-muted)">Qtd: <?= (int)$it['quantidade'] ?> • R$ <?= number_format((float)$it['preco_unitario'], 2, ',', '.') ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div>
                        <h4 style="margin-bottom:10px; font-size:0.92rem;">Rastreamento</h4>
                        <?php if (empty($logsPedido)): ?>
                            <p style="color:var(--text-muted); font-size:0.85rem;">Sem eventos de rastreamento ainda.</p>
                        <?php else: ?>
                            <ul class="log-list">
                                <?php foreach ($logsPedido as $lg): ?>
                                    <li>
                                        <?= htmlspecialchars($lg['descricao']) ?>
                                        <span class="log-date"><?= date('d/m/Y H:i', strtotime($lg['data_evento'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="order-actions">
                    <form method="POST" action="" style="display:inline;">
                        <input type="hidden" name="pedido_id" value="<?= (int)$ped['id'] ?>">
                        <input type="hidden" name="acao_pedido" value="confirmar">
                        <button type="submit" class="btn-confirm" <?= ($jaEntregue || $jaReembolsado) ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-circle-check"></i>
                            <?= $jaEntregue ? 'Entrega confirmada' : 'Confirmar entrega' ?>
                        </button>
                    </form>

                    <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Deseja realmente solicitar o reembolso deste pedido?');">
                        <input type="hidden" name="pedido_id" value="<?= (int)$ped['id'] ?>">
                        <input type="hidden" name="acao_pedido" value="reembolso">
                        <button type="submit" class="btn-refund" <?= $jaReembolsado ? 'disabled' : '' ?>>
                            <i class="fa-solid fa-rotate-left"></i>
                            <?= $jaReembolsado ? 'Reembolso solicitado' : 'Solicitar reembolso' ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
