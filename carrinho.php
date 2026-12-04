<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

$usuarioId = (int)$_SESSION['usuario_id'];

$stmtUser = $pdo->prepare("SELECT id, nome, email, endereco, cidade_uf, cep FROM usuarios WHERE id = :id LIMIT 1");
$stmtUser->execute(['id' => $usuarioId]);
$conta = $stmtUser->fetch();

if (isset($_GET['acao']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $acao = $_GET['acao'];

    if ($acao === 'inc' && isset($_SESSION['carrinho'][$id])) {
        $_SESSION['carrinho'][$id]['qtd']++;
    } elseif ($acao === 'dec' && isset($_SESSION['carrinho'][$id])) {
        $_SESSION['carrinho'][$id]['qtd']--;
        if ($_SESSION['carrinho'][$id]['qtd'] <= 0) {
            unset($_SESSION['carrinho'][$id]);
        }
    } elseif ($acao === 'del' && isset($_SESSION['carrinho'][$id])) {
        unset($_SESSION['carrinho'][$id]);
    }

    unset($_SESSION['frete_cotado']);
    header("Location: carrinho.php");
    exit();
}

$erroPedido = "";
$carrinho = $_SESSION['carrinho'] ?? [];

$subtotal = 0.0;
foreach ($carrinho as $item) {
    $subtotal += ((float)$item['preco'] * (int)$item['qtd']);
}
$frete = ($subtotal >= 199 || $subtotal == 0) ? 0.0 : 29.90;
$totalGeral = $subtotal + $frete;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['finalizar_compra'])) {
    if (empty($carrinho)) {
        $erroPedido = "Seu carrinho está vazio.";
    } else {
        try {
            $pdo->beginTransaction();

            $subtotalReal = 0.0;
            $itensValidados = [];
            $stmtProd = $pdo->prepare("SELECT id, nome, preco, estoque FROM produtos WHERE id = :id LIMIT 1");

            foreach ($carrinho as $item) {
                $prodId = (int)$item['id'];
                $qtd = max(1, (int)$item['qtd']);

                $stmtProd->execute(['id' => $prodId]);
                $prodDb = $stmtProd->fetch();

                if (!$prodDb) {
                    continue;
                }

                $precoUnit = (float)$prodDb['preco'];
                $subtotalReal += ($precoUnit * $qtd);
                $itensValidados[] = [
                    'produto_id' => (int)$prodDb['id'],
                    'quantidade' => $qtd,
                    'preco_unitario' => $precoUnit
                ];
            }

            if (empty($itensValidados)) {
                $pdo->rollBack();
                $erroPedido = "Não há itens válidos no carrinho.";
            } else {
                $idxFrete = (int)($_POST['frete_selecionado_idx'] ?? 0);
                $cotacaoSessao = $_SESSION['frete_cotado'] ?? null;

                if ($cotacaoSessao && isset($cotacaoSessao['opcoes'][$idxFrete])) {
                    $freteReal = (float)$cotacaoSessao['opcoes'][$idxFrete]['valor'];
                } else {
                    $freteReal = ($subtotalReal >= 199.0 || $subtotalReal == 0.0) ? 0.0 : 29.90;
                }

                $totalReal = $subtotalReal + $freteReal;

                $cepDigitado = preg_replace('/\D/', '', $_POST['cep_entrega'] ?? ($cotacaoSessao['cep'] ?? ($conta['cep'] ?? '')));
                if (strlen($cepDigitado) !== 8) {
                    $pdo->rollBack();
                    $erroPedido = "Informe um CEP válido com 8 dígitos para calcular e concluir a entrega.";
                } else {
                    $cepFormatado = substr($cepDigitado, 0, 5) . '-' . substr($cepDigitado, 5, 3);
                    $baseEndereco = trim((string)($cotacaoSessao['endereco_sugerido'] ?? ($conta['endereco'] ?? '')));
                    $cidadeUf = trim((string)($cotacaoSessao['cidade_uf'] ?? ($conta['cidade_uf'] ?? '')));
                    $enderecoEntrega = implode(', ', array_filter([
                        $baseEndereco,
                        $cidadeUf,
                        'CEP ' . $cepFormatado
                    ]));

                    $codigoPedido = '#' . random_int(10000, 99999);
                    $stmtPedido = $pdo->prepare("
                        INSERT INTO pedidos (codigo_pedido, usuario_id, subtotal, frete, total, status, endereco_entrega, cep_entrega)
                        VALUES (:codigo, :uid, :subtotal, :frete, :total, 'Pedido realizado', :endereco, :cep_entrega)
                    ");
                    $stmtPedido->execute([
                        'codigo' => $codigoPedido,
                        'uid' => $usuarioId,
                        'subtotal' => $subtotalReal,
                        'frete' => $freteReal,
                        'total' => $totalReal,
                        'endereco' => $enderecoEntrega,
                        'cep_entrega' => $cepFormatado
                    ]);
                    $pedidoId = (int)$pdo->lastInsertId();

                    $stmtItem = $pdo->prepare("
                        INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario)
                        VALUES (:pedido_id, :produto_id, :quantidade, :preco_unitario)
                    ");
                    $stmtEstoque = $pdo->prepare("
                        UPDATE produtos SET estoque = GREATEST(estoque - :qtd, 0) WHERE id = :pid
                    ");

                    foreach ($itensValidados as $item) {
                        $stmtItem->execute([
                            'pedido_id' => $pedidoId,
                            'produto_id' => $item['produto_id'],
                            'quantidade' => $item['quantidade'],
                            'preco_unitario' => $item['preco_unitario']
                        ]);
                        $stmtEstoque->execute([
                            'qtd' => $item['quantidade'],
                            'pid' => $item['produto_id']
                        ]);
                    }

                    $stmtLog = $pdo->prepare("
                        INSERT INTO rastreamento_logs (pedido_id, descricao)
                        VALUES (:pedido_id, 'Pedido confirmado no sistema')
                    ");
                    $stmtLog->execute(['pedido_id' => $pedidoId]);

                    $pdo->commit();
                    unset($_SESSION['carrinho'], $_SESSION['frete_cotado']);
                    header("Location: acompanhar_compras.php?novo=" . urlencode($codigoPedido));
                    exit();
                }
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erroPedido = "Não foi possível finalizar a compra.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechStore - Carrinho de Compras</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-main: #030b17; --bg-panel: #071326; --bg-card: #0a1930;
            --cyan: #00e5ff; --text-white: #ffffff; --text-muted: #94a3b8;
            --border-cyan: rgba(0, 229, 255, 0.3);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body {
            background: var(--bg-main); color: var(--text-white);
            min-height: 100vh; padding: 20px;
        }
        .wrapper { max-width: 1100px; margin: 0 auto; }
        .top-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 24px; flex-wrap: wrap; gap: 12px;
        }
        .btn-link {
            background: var(--bg-panel); color: var(--text-white); border: 1px solid var(--border-cyan);
            padding: 10px 16px; border-radius: 10px; text-decoration: none; font-weight: 600;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .grid-cart { display: grid; grid-template-columns: 1.6fr 1fr; gap: 20px; }
        .panel {
            background: var(--bg-panel); border: 1px solid var(--border-cyan);
            border-radius: 16px; padding: 20px;
        }
        .cart-row {
            display: flex; align-items: center; gap: 14px;
            background: var(--bg-card); padding: 12px; border-radius: 12px; margin-bottom: 12px;
        }
        .cart-row img { width: 64px; height: 64px; object-fit: contain; background: #040e1d; border-radius: 8px; padding: 4px; }
        .qty-controls { display: flex; align-items: center; gap: 8px; }
        .qty-btn {
            width: 28px; height: 28px; border-radius: 6px; border: 1px solid var(--border-cyan);
            background: var(--bg-panel); color: #fff; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; font-weight: 700;
        }
        .cep-box {
            margin-bottom: 14px; padding-bottom: 14px;
            border-bottom: 1px solid rgba(148,163,184,0.2);
        }
        .cep-row { display: flex; gap: 8px; margin-top: 6px; }
        .cep-row input { margin: 0 !important; flex: 1; }
        .btn-cep {
            background: rgba(0, 229, 255, 0.16); color: var(--cyan);
            border: 1px solid var(--border-cyan); border-radius: 10px;
            padding: 0 14px; font-weight: 700; cursor: pointer; white-space: nowrap;
        }
        .btn-cep:hover { background: rgba(0, 229, 255, 0.28); }
        .frete-options { display: flex; flex-direction: column; gap: 6px; margin-top: 10px; }
        .frete-option {
            display: flex; justify-content: space-between; align-items: center;
            background: var(--bg-card); border: 1px solid rgba(148,163,184,0.2);
            padding: 8px 10px; border-radius: 8px; font-size: 0.84rem; cursor: pointer;
        }
        .frete-option.active {
            border-color: var(--cyan);
            background: rgba(0, 229, 255, 0.1);
        }
        .summary-line { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.95rem; color: #cbd5e1; }
        .summary-total {
            display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: 800;
            border-top: 1px solid rgba(148,163,184,0.2); padding-top: 12px; margin-top: 12px;
        }
        input[type="text"] {
            width: 100%; padding: 11px 14px; border-radius: 10px;
            background: var(--bg-card); border: 1px solid var(--border-cyan);
            color: #fff; margin-top: 8px; margin-bottom: 14px; outline: none;
        }
        .btn-checkout {
            width: 100%; background: var(--cyan); color: #030b17; border: none;
            border-radius: 10px; padding: 13px; font-weight: 800; font-size: 1rem; cursor: pointer;
        }
        .error-box {
            background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444;
            color: #fca5a5; padding: 10px; border-radius: 8px; margin-bottom: 14px;
        }
        @media (max-width: 820px) { .grid-cart { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="top-bar">
        <h2><i class="fa-solid fa-cart-shopping" style="color:var(--cyan)"></i> Carrinho de compras</h2>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="dashboard.php" class="btn-link"><i class="fa-solid fa-arrow-left"></i> Voltar aos produtos</a>
            <a href="acompanhar_compras.php" class="btn-link"><i class="fa-solid fa-truck-fast"></i> Acompanhar compras</a>
        </div>
    </div>

    <?php if ($erroPedido): ?>
        <div class="error-box"><?= htmlspecialchars($erroPedido) ?></div>
    <?php endif; ?>

    <div class="grid-cart">
        <div class="panel">
            <h3 style="margin-bottom:16px;">Itens selecionados</h3>
            <?php if (empty($carrinho)): ?>
                <p style="color:var(--text-muted)">Seu carrinho está vazio. <a href="dashboard.php" style="color:var(--cyan)">Ver produtos</a>.</p>
            <?php else: ?>
                <?php foreach ($carrinho as $item): ?>
                    <div class="cart-row">
                        <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['nome']) ?>">
                        <div style="flex:1;">
                            <h4><?= htmlspecialchars($item['nome']) ?></h4>
                            <small style="color:var(--text-muted)">Cor: <?= htmlspecialchars($item['cor']) ?> • Unit.: R$ <?= number_format((float)$item['preco'], 2, ',', '.') ?></small>
                        </div>
                        <div class="qty-controls">
                            <a href="carrinho.php?acao=dec&id=<?= (int)$item['id'] ?>" class="qty-btn">-</a>
                            <span><?= (int)$item['qtd'] ?></span>
                            <a href="carrinho.php?acao=inc&id=<?= (int)$item['id'] ?>" class="qty-btn">+</a>
                        </div>
                        <div style="font-weight:700; min-width:95px; text-align:right;">
                            R$ <?= number_format((float)$item['preco'] * (int)$item['qtd'], 2, ',', '.') ?>
                        </div>
                        <a href="carrinho.php?acao=del&id=<?= (int)$item['id'] ?>" style="color:#f87171; margin-left:6px;"><i class="fa-regular fa-trash-can"></i></a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3 style="margin-bottom:16px;">Resumo do pedido</h3>

            <?php if (!empty($carrinho)): ?>
                <div class="cep-box">
                    <label for="cep_frete" style="font-size:0.85rem; color:var(--text-muted);">
                        CEP de entrega
                    </label>
                    <div class="cep-row">
                        <input type="text" id="cep_frete" maxlength="9" placeholder="00000-000"
                               value="<?= htmlspecialchars($conta['cep'] ?? '') ?>">
                        <button type="button" id="btnCalcularFrete" class="btn-cep">Calcular frete</button>
                    </div>
                    <small id="infoEnderecoCep" style="display:block; margin-top:6px; color:var(--cyan);"></small>
                    <div id="listaOpcoesFrete" class="frete-options"></div>
                </div>
            <?php endif; ?>

            <div class="summary-line">
                <span>Subtotal</span>
                <span id="resumoSubtotal">R$ <?= number_format($subtotal, 2, ',', '.') ?></span>
            </div>
            <div class="summary-line">
                <span>Frete</span>
                <span id="resumoFrete"><?= $frete == 0 ? 'Grátis' : 'R$ ' . number_format($frete, 2, ',', '.') ?></span>
            </div>
            <div class="summary-total">
                <span>Total</span>
                <span id="resumoTotal">R$ <?= number_format($totalGeral, 2, ',', '.') ?></span>
            </div>

            <?php if (!empty($carrinho)): ?>
                <form method="POST" action="" id="formCheckout" style="margin-top:16px;">
                    <input type="hidden" name="cep_entrega" id="inputCepEntrega" value="<?= htmlspecialchars($conta['cep'] ?? '') ?>">
                    <input type="hidden" name="frete_selecionado_idx" id="inputFreteIdx" value="0">
                    <button type="submit" name="finalizar_compra" class="btn-checkout">Finalizar compra</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const btnCalc = document.getElementById('btnCalcularFrete');
const inputCep = document.getElementById('cep_frete');
const listaOpcoes = document.getElementById('listaOpcoesFrete');
const infoCep = document.getElementById('infoEnderecoCep');
const elFrete = document.getElementById('resumoFrete');
const elTotal = document.getElementById('resumoTotal');
const hiddenCep = document.getElementById('inputCepEntrega');
const hiddenIdx = document.getElementById('inputFreteIdx');
const subtotalNum = <?= json_encode((float)$subtotal) ?>;

function formatBRL(val) {
    return val.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function aplicarOpcao(op, idx) {
    const valorFrete = Number(op.valor || 0);
    elFrete.textContent = valorFrete === 0 ? 'Grátis' : formatBRL(valorFrete);
    elTotal.textContent = formatBRL(subtotalNum + valorFrete);
    hiddenIdx.value = idx;

    document.querySelectorAll('.frete-option').forEach((el, i) => {
        el.classList.toggle('active', i === idx);
    });
}

if (btnCalc && inputCep) {
    inputCep.addEventListener('input', () => {
        if (hiddenCep) {
            hiddenCep.value = inputCep.value.trim();
        }
    });

    btnCalc.addEventListener('click', async () => {
        const cepLimpo = inputCep.value.replace(/\D/g, '');
        if (cepLimpo.length !== 8) {
            infoCep.textContent = 'Digite um CEP válido com 8 dígitos.';
            return;
        }

        btnCalc.disabled = true;
        btnCalc.textContent = 'Calculando...';
        listaOpcoes.innerHTML = '';

        try {
            const resp = await fetch('calcular_frete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cep: cepLimpo })
            });
            const data = await resp.json();

            if (!resp.ok || !data.sucesso) {
                infoCep.textContent = data.erro || 'Não foi possível calcular o frete.';
                return;
            }

            hiddenCep.value = data.cep;
            const partesInfo = [data.cidade_uf, data.endereco_sugerido].filter(Boolean);
            infoCep.textContent = partesInfo.join(' — ');

            if (Array.isArray(data.opcoes) && data.opcoes.length > 0) {
                data.opcoes.forEach((op, idx) => {
                    const card = document.createElement('div');
                    card.className = 'frete-option' + (idx === 0 ? ' active' : '');
                    const prazo = op.prazo_dias ? `${op.prazo_dias} dia(s) úteis` : '';
                    const valorFmt = Number(op.valor) === 0 ? 'Grátis' : formatBRL(Number(op.valor));
                    card.innerHTML = `
                        <div>
                            <strong>${op.servico}</strong>
                            <small style="display:block; color:#94a3b8;">${op.transportadora}${prazo ? ' • ' + prazo : ''}</small>
                        </div>
                        <strong>${valorFmt}</strong>
                    `;
                    card.addEventListener('click', () => aplicarOpcao(op, idx));
                    listaOpcoes.appendChild(card);
                });

                aplicarOpcao(data.opcoes[0], 0);
            }
        } catch (err) {
            infoCep.textContent = 'Erro ao consultar o servidor de frete.';
        } finally {
            btnCalc.disabled = false;
            btnCalc.textContent = 'Calcular frete';
        }
    });
}
</script>
</body>
</html>
```[cite: 6, 7, 8]

If the progress bar still does not appear or shipping still does not trigger, share a screenshot of the browser page or the `calcular_frete.php` response in DevTools -> Network for a more targeted check.