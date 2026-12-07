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

$cotacaoAtual = $_SESSION['frete_cotado'] ?? null;
if ($cotacaoAtual && !empty($cotacaoAtual['opcoes'][0])) {
    $frete = (float)$cotacaoAtual['opcoes'][0]['valor'];
} else {
    $frete = ($subtotal >= 199 || $subtotal == 0) ? 0.0 : 29.90;
}
$totalGeral = $subtotal + $frete;

$enderecoInputPadrao = '';
if ($cotacaoAtual) {
    $enderecoInputPadrao = implode(', ', array_filter([
        $cotacaoAtual['cidade_uf'] ?? '',
        !empty($cotacaoAtual['cep']) ? 'CEP ' . $cotacaoAtual['cep'] : ''
    ]));
} else {
    $enderecoInputPadrao = implode(', ', array_filter([
        $conta['cidade_uf'] ?? '',
        !empty($conta['cep']) ? 'CEP ' . $conta['cep'] : ''
    ]));
}
$cepPadrao = $cotacaoAtual['cep'] ?? ($conta['cep'] ?? '');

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

                $rawCep = $_POST['cep_entrega'] ?: ($_POST['endereco_entrega'] ?? '');
                $matchCep = [];
                preg_match('/\d{8}/', preg_replace('/\D/', '', $rawCep), $matchCep);
                $cepDigitado = $matchCep[0] ?? preg_replace('/\D/', '', $cotacaoSessao['cep'] ?? ($conta['cep'] ?? ''));

                if (strlen($cepDigitado) !== 8) {
                    $pdo->rollBack();
                    $erroPedido = "Informe um CEP válido com 8 dígitos e clique em Calcular para concluir a entrega.";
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
            border-radius: 16px; padding: 22px;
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
        .summary-line { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.95rem; color: #cbd5e1; }
        .summary-total {
            display: flex; justify-content: space-between; font-size: 1.25rem; font-weight: 800;
            border-top: 1px solid rgba(148,163,184,0.2); padding-top: 14px; margin-top: 12px; margin-bottom: 18px;
        }
        .endereco-box {
            margin-bottom: 16px;
        }
        .endereco-label {
            display: block;
            font-size: 0.88rem;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .endereco-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }
        .endereco-row input[type="text"] {
            flex: 1;
            width: 100%;
            padding: 11px 14px;
            border-radius: 10px;
            background: var(--bg-card);
            border: 1px solid var(--border-cyan);
            color: #fff;
            outline: none;
            font-size: 0.92rem;
        }
        .endereco-row input[type="text"]:focus {
            border-color: var(--cyan);
            box-shadow: 0 0 10px rgba(0, 229, 255, 0.2);
        }
        .btn-calcular {
            background: rgba(0, 229, 255, 0.14);
            color: var(--cyan);
            border: 1px solid var(--cyan);
            border-radius: 10px;
            padding: 0 16px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            white-space: nowrap;
            transition: 0.2s;
        }
        .btn-calcular:hover:not(:disabled) {
            background: rgba(0, 229, 255, 0.25);
        }
        .btn-calcular:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .info-cep {
            display: block;
            margin-top: 7px;
            font-size: 0.82rem;
            color: var(--cyan);
            min-height: 16px;
        }
        .frete-options {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-top: 10px;
        }
        .frete-option {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-card);
            border: 1px solid rgba(148,163,184,0.22);
            padding: 9px 12px;
            border-radius: 9px;
            font-size: 0.84rem;
            cursor: pointer;
            transition: 0.2s;
        }
        .frete-option.active {
            border-color: var(--cyan);
            background: rgba(0, 229, 255, 0.12);
        }
        .btn-checkout {
            width: 100%; background: var(--cyan); color: #030b17; border: none;
            border-radius: 10px; padding: 14px; font-weight: 800; font-size: 1rem; cursor: pointer;
            transition: 0.2s;
        }
        .btn-checkout:hover {
            filter: brightness(1.06);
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
                <form method="POST" action="" id="formCheckout">
                    <div class="endereco-box">
                        <label for="endereco_entrega_input" class="endereco-label">
                            Endereço de entrega
                        </label>
                        <div class="endereco-row">
                            <input
                                type="text"
                                id="endereco_entrega_input"
                                name="endereco_entrega"
                                placeholder="Ex: Montes Claros, CEP 39400000"
                                value="<?= htmlspecialchars($enderecoInputPadrao) ?>"
                            >
                            <button type="button" id="btnCalcularFrete" class="btn-calcular">Calcular</button>
                        </div>
                        <small id="infoEnderecoCep" class="info-cep">
                            <?php if ($cotacaoAtual && !empty($cotacaoAtual['cidade_uf'])): ?>
                                <?= htmlspecialchars(implode(' — ', array_filter([$cotacaoAtual['cidade_uf'], $cotacaoAtual['endereco_sugerido'] ?? '']))) ?>
                            <?php endif; ?>
                        </small>
                        <div id="listaOpcoesFrete" class="frete-options">
                            <?php if ($cotacaoAtual && !empty($cotacaoAtual['opcoes'])): ?>
                                <?php foreach ($cotacaoAtual['opcoes'] as $idx => $op): ?>
                                    <div class="frete-option <?= $idx === 0 ? 'active' : '' ?>" data-idx="<?= (int)$idx ?>" data-valor="<?= (float)$op['valor'] ?>">
                                        <div>
                                            <strong><?= htmlspecialchars($op['servico']) ?></strong>
                                            <small style="display:block; color:#94a3b8;">
                                                <?= htmlspecialchars($op['transportadora']) ?>
                                                <?= !empty($op['prazo_dias']) ? ' • ' . (int)$op['prazo_dias'] . ' dia(s) úteis' : '' ?>
                                            </small>
                                        </div>
                                        <strong><?= (float)$op['valor'] == 0 ? 'Grátis' : 'R$ ' . number_format((float)$op['valor'], 2, ',', '.') ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <input type="hidden" name="cep_entrega" id="inputCepEntrega" value="<?= htmlspecialchars($cepPadrao) ?>">
                    <input type="hidden" name="frete_selecionado_idx" id="inputFreteIdx" value="0">
                    <button type="submit" name="finalizar_compra" class="btn-checkout">Finalizar compra</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const btnCalc = document.getElementById('btnCalcularFrete');
const inputEndereco = document.getElementById('endereco_entrega_input');
const listaOpcoes = document.getElementById('listaOpcoesFrete');
const infoCep = document.getElementById('infoEnderecoCep');
const elFrete = document.getElementById('resumoFrete');
const elTotal = document.getElementById('resumoTotal');
const hiddenCep = document.getElementById('inputCepEntrega');
const hiddenIdx = document.getElementById('inputFreteIdx');
const subtotalNum = <?= json_encode((float)$subtotal) ?>;
const temCotacaoInicial = <?= json_encode(!empty($cotacaoAtual)) ?>;

let ultimoCepCalculado = '';
let timerDigitacao = null;

function formatBRL(val) {
    return val.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function extrairCep(texto) {
    const digitos = (texto || '').replace(/\D/g, '');
    const match = digitos.match(/\d{8}/);
    return match ? match[0] : '';
}

function aplicarOpcao(valorFreteNum, idx) {
    const valorFrete = Number(valorFreteNum || 0);
    elFrete.textContent = valorFrete === 0 ? 'Grátis' : formatBRL(valorFrete);
    elTotal.textContent = formatBRL(subtotalNum + valorFrete);
    hiddenIdx.value = idx;

    document.querySelectorAll('.frete-option').forEach((el, i) => {
        el.classList.toggle('active', i === idx);
    });
}

async function calcularFreteAutomatico(forcar = false) {
    if (!inputEndereco || !btnCalc) return;

    const cepLimpo = extrairCep(inputEndereco.value);
    if (cepLimpo.length !== 8) {
        if (forcar) {
            infoCep.style.color = '#f87171';
            infoCep.textContent = 'Informe um CEP válido com 8 dígitos no campo de entrega.';
        }
        return;
    }

    if (!forcar && cepLimpo === ultimoCepCalculado) {
        return;
    }

    ultimoCepCalculado = cepLimpo;
    btnCalc.disabled = true;
    btnCalc.textContent = 'Calculando...';
    infoCep.style.color = '#00e5ff';
    infoCep.textContent = 'Buscando opções de entrega...';
    listaOpcoes.innerHTML = '';

    try {
        const resp = await fetch('calcular_frete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cep: cepLimpo })
        });
        const data = await resp.json();

        if (!resp.ok || !data.sucesso) {
            ultimoCepCalculado = '';
            infoCep.style.color = '#f87171';
            infoCep.textContent = data.erro || 'Não foi possível calcular o frete.';
            return;
        }

        infoCep.style.color = '#00e5ff';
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
                card.addEventListener('click', () => aplicarOpcao(Number(op.valor), idx));
                listaOpcoes.appendChild(card);
            });

            aplicarOpcao(Number(data.opcoes[0].valor), 0);
        }
    } catch (err) {
        ultimoCepCalculado = '';
        infoCep.style.color = '#f87171';
        infoCep.textContent = 'Erro ao consultar o servidor de frete.';
    } finally {
        btnCalc.disabled = false;
        btnCalc.textContent = 'Calcular';
    }
}

document.querySelectorAll('.frete-option').forEach((card, idx) => {
    card.addEventListener('click', () => aplicarOpcao(card.dataset.valor, idx));
});

if (btnCalc && inputEndereco) {
    inputEndereco.addEventListener('input', () => {
        const cepEncontrado = extrairCep(inputEndereco.value);
        if (hiddenCep && cepEncontrado.length === 8) {
            hiddenCep.value = `${cepEncontrado.slice(0, 5)}-${cepEncontrado.slice(5)}`;
        }

        clearTimeout(timerDigitacao);
        if (cepEncontrado.length === 8) {
            timerDigitacao = setTimeout(() => calcularFreteAutomatico(false), 500);
        }
    });

    btnCalc.addEventListener('click', () => calcularFreteAutomatico(true));

    window.addEventListener('DOMContentLoaded', () => {
        const cepInicial = extrairCep(inputEndereco.value);
        if (cepInicial.length === 8) {
            if (temCotacaoInicial) {
                ultimoCepCalculado = cepInicial;
            } else {
                calcularFreteAutomatico(false);
            }
        }
    });
}
</script>
</body>
</html>
