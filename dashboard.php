<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

$usuarioId = (int)$_SESSION['usuario_id'];

// Busca dados completos da conta no banco
$stmtUser = $pdo->prepare("SELECT id, nome, email, endereco, cidade_uf, cep, criado_em FROM usuarios WHERE id = :id LIMIT 1");
$stmtUser->execute(['id' => $usuarioId]);
$conta = $stmtUser->fetch();

if (!$conta) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$_SESSION['usuario'] = $conta['nome'];
$_SESSION['usuario_email'] = $conta['email'];

// Filtro de Categoria e Busca
$categoriaAtiva = $_GET['cat'] ?? 'Todos';
$busca = trim($_GET['busca'] ?? '');

// Ação rápida de adicionar produto ao carrinho
if (isset($_GET['acao']) && $_GET['acao'] === 'add' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmtProd = $pdo->prepare("SELECT * FROM produtos WHERE id = :id AND estoque > 0 LIMIT 1");
    $stmtProd->execute(['id' => $id]);
    $prod = $stmtProd->fetch();

    if ($prod) {
        if (!isset($_SESSION['carrinho'])) {
            $_SESSION['carrinho'] = [];
        }
        $qtdAtual = $_SESSION['carrinho'][$id]['qtd'] ?? 0;
        if ($qtdAtual + 1 <= (int)$prod['estoque']) {
            if (isset($_SESSION['carrinho'][$id])) {
                $_SESSION['carrinho'][$id]['qtd']++;
            } else {
                $_SESSION['carrinho'][$id] = [
                    'id' => (int)$prod['id'],
                    'nome' => $prod['nome'],
                    'cor' => $prod['cor'],
                    'preco' => (float)$prod['preco'],
                    'estoque' => (int)$prod['estoque'],
                    'qtd' => 1,
                    'img' => $prod['imagem_url']
                ];
            }
        }
    }

    $redirectParams = [];
    if ($categoriaAtiva !== 'Todos') {
        $redirectParams['cat'] = $categoriaAtiva;
    }
    if ($busca !== '') {
        $redirectParams['busca'] = $busca;
    }
    $queryString = !empty($redirectParams) ? '?' . http_build_query($redirectParams) : '';
    header("Location: dashboard.php" . $queryString);
    exit();
}

// Consulta produtos do banco
$sql = "SELECT p.*, c.nome AS categoria
        FROM produtos p
        JOIN categorias c ON p.categoria_id = c.id
        WHERE 1=1";
$params = [];

if ($categoriaAtiva !== 'Todos') {
    $sql .= " AND c.nome = :cat";
    $params['cat'] = $categoriaAtiva;
}

if ($busca !== '') {
    $sql .= " AND (p.nome LIKE :busca OR p.cor LIKE :busca OR c.nome LIKE :busca)";
    $params['busca'] = "%$busca%";
}

$sql .= " ORDER BY p.destaque DESC, p.id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll();

// Total de itens no carrinho para o badge do botão
$carrinho = $_SESSION['carrinho'] ?? [];
$totalItensCarrinho = 0;
foreach ($carrinho as $item) {
    $totalItensCarrinho += (int)$item['qtd'];
}

// Total de pedidos do usuário para o badge de acompanhar compras
$stmtPedidos = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE usuario_id = :uid");
$stmtPedidos->execute(['uid' => $usuarioId]);
$totalPedidos = (int)$stmtPedidos->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechStore - Produtos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-main: #030b17;
            --bg-panel: #071326;
            --bg-card: #0a1930;
            --cyan: #00e5ff;
            --cyan-hover: #00b8d4;
            --text-white: #ffffff;
            --text-muted: #94a3b8;
            --border-cyan: rgba(0, 229, 255, 0.3);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body {
            background-color: var(--bg-main);
            color: var(--text-white);
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
            gap: 20px;
            padding: 18px;
        }
        .sidebar {
            background: #07162c;
            border: 1px solid var(--border-cyan);
            border-radius: 18px;
            padding: 22px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
            height: fit-content;
            position: sticky;
            top: 18px;
        }
        .logo-box { display: flex; align-items: center; gap: 12px; margin-bottom: 22px; }
        .logo-box i { font-size: 1.8rem; color: var(--cyan); }
        .logo-box h1 { font-size: 1.45rem; font-style: italic; font-weight: 800; }
        .logo-box h1 span { color: var(--cyan); }

        .account-box {
            background: rgba(10, 25, 48, 0.9);
            border: 1px solid rgba(0, 229, 255, 0.22);
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 18px;
        }
        .account-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .account-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(0, 229, 255, 0.14);
            border: 1px solid var(--cyan);
            color: var(--cyan);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .account-name { font-weight: 700; font-size: 0.98rem; }
        .account-email { font-size: 0.8rem; color: var(--text-muted); word-break: break-all; }
        .account-details {
            border-top: 1px solid rgba(148, 163, 184, 0.15);
            padding-top: 10px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 0.8rem;
            color: #cbd5e1;
        }
        .account-details span { display: flex; align-items: flex-start; gap: 8px; }
        .account-details i { color: var(--cyan); margin-top: 2px; width: 14px; }

        .nav-menu { display: flex; flex-direction: column; gap: 8px; }
        .nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border-radius: 10px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 0.92rem;
            transition: 0.2s;
        }
        .nav-item div { display: flex; align-items: center; gap: 12px; }
        .nav-item.active, .nav-item:hover {
            background: rgba(0, 229, 255, 0.18);
            border-left: 3px solid var(--cyan);
            color: #fff;
        }
        .badge-cyan {
            background: var(--cyan);
            color: #030b17;
            font-weight: 700;
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 12px;
        }
        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 11px 14px;
            border-radius: 10px;
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: 0.2s;
        }
        .logout-btn:hover { background: rgba(239, 68, 68, 0.25); color: #fff; }

        .main-content { display: flex; flex-direction: column; gap: 20px; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .search-bar { flex: 1; min-width: 260px; max-width: 480px; position: relative; }
        .search-bar input {
            width: 100%;
            background: var(--bg-panel);
            border: 1px solid var(--border-cyan);
            border-radius: 10px;
            padding: 11px 16px 11px 40px;
            color: #fff;
            outline: none;
        }
        .search-bar i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--cyan);
        }
        .top-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .btn-action-primary {
            background: var(--cyan);
            color: #030b17;
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }
        .btn-action-primary:hover { background: var(--cyan-hover); }
        .btn-action-secondary {
            background: var(--bg-panel);
            color: var(--text-white);
            border: 1px solid var(--border-cyan);
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }
        .btn-action-secondary:hover { background: rgba(0, 229, 255, 0.14); }

        .categories {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
        }
        .cat-card {
            background: var(--bg-panel);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 12px;
            padding: 13px 8px;
            text-align: center;
            text-decoration: none;
            color: #cbd5e1;
            font-size: 0.85rem;
            transition: 0.2s;
        }
        .cat-card.active, .cat-card:hover {
            background: var(--cyan);
            color: #030b17;
            border-color: var(--cyan);
            font-weight: 700;
        }
        .cat-card i { color: var(--cyan); display: block; margin-bottom: 6px; font-size: 1.05rem; }
        .cat-card.active i, .cat-card:hover i { color: #030b17; }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        .product-card {
            background: var(--bg-panel);
            border: 1px solid var(--border-cyan);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
        }
        .product-card img {
            width: 100%;
            height: 130px;
            object-fit: contain;
            border-radius: 8px;
            background: #040e1d;
            padding: 6px;
        }
        .prod-cat { font-size: 0.75rem; color: var(--cyan); font-weight: 600; margin-bottom: 4px; }
        .prod-title { font-size: 0.98rem; margin-bottom: 4px; }
        .prod-meta { font-size: 0.78rem; color: var(--text-muted); margin-bottom: 8px; }
        .price { font-size: 1.12rem; font-weight: 800; margin-bottom: 10px; }
        .btn-buy {
            display: block;
            width: 100%;
            background: var(--cyan);
            color: #030b17;
            border-radius: 8px;
            padding: 9px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            font-size: 0.85rem;
            transition: 0.2s;
        }
        .btn-buy:hover { background: var(--cyan-hover); }
        .empty-box {
            grid-column: 1 / -1;
            background: var(--bg-panel);
            border: 1px solid var(--border-cyan);
            border-radius: 14px;
            padding: 36px;
            text-align: center;
            color: var(--text-muted);
        }

        @media (max-width: 1200px) {
            .products-grid { grid-template-columns: repeat(3, 1fr); }
            .categories { grid-template-columns: repeat(4, 1fr); }
        }
        @media (max-width: 900px) {
            body { grid-template-columns: 1fr; }
            .sidebar { position: static; }
            .products-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 560px) {
            .products-grid { grid-template-columns: 1fr; }
            .categories { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div>
            <div class="logo-box">
                <i class="fa-solid fa-cart-shopping"></i>
                <div>
                    <h1>Tech<span>Store</span></h1>
                    <small style="color:var(--text-muted)">Loja Virtual</small>
                </div>
            </div>

            <div class="account-box">
                <div class="account-header">
                    <div class="account-avatar"><i class="fa-regular fa-user"></i></div>
                    <div>
                        <div class="account-name"><?= htmlspecialchars($conta['nome']) ?></div>
                        <div class="account-email"><?= htmlspecialchars($conta['email']) ?></div>
                    </div>
                </div>
                <div class="account-details">
                    <span>
                        <i class="fa-solid fa-location-dot"></i>
                        <span><?= htmlspecialchars($conta['endereco'] ?: 'Endereço não informado') ?></span>
                    </span>
                    <span>
                        <i class="fa-solid fa-city"></i>
                        <span><?= htmlspecialchars($conta['cidade_uf'] ?: 'Cidade/UF não informada') ?></span>
                    </span>
                    <span>
                        <i class="fa-solid fa-mail-bulk"></i>
                        <span>CEP: <?= htmlspecialchars($conta['cep'] ?: 'Não informado') ?></span>
                    </span>
                </div>
            </div>

            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-item active">
                    <div><i class="fa-solid fa-box-open"></i> Produtos</div>
                </a>
                <a href="carrinho.php" class="nav-item">
                    <div><i class="fa-solid fa-cart-shopping"></i> Carrinho de compras</div>
                    <span class="badge-cyan"><?= $totalItensCarrinho ?></span>
                </a>
                <a href="acompanhar_compras.php" class="nav-item">
                    <div><i class="fa-solid fa-truck-fast"></i> Acompanhar compras</div>
                    <span class="badge-cyan"><?= $totalPedidos ?></span>
                </a>
            </nav>
        </div>

        <a href="logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i> Sair da conta
        </a>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <form method="GET" action="dashboard.php" class="search-bar">
                <?php if ($categoriaAtiva !== 'Todos'): ?>
                    <input type="hidden" name="cat" value="<?= htmlspecialchars($categoriaAtiva) ?>">
                <?php endif; ?>
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="busca" placeholder="Buscar produto na loja..." value="<?= htmlspecialchars($busca) ?>">
            </form>

            <div class="top-actions">
                <a href="carrinho.php" class="btn-action-primary">
                    <i class="fa-solid fa-cart-shopping"></i>
                    Carrinho de compras (<?= $totalItensCarrinho ?>)
                </a>
                <a href="acompanhar_compras.php" class="btn-action-secondary">
                    <i class="fa-solid fa-truck-fast"></i>
                    Acompanhar compras
                </a>
            </div>
        </header>

        <section class="categories">
            <?php
            $cats = [
                'Todos' => 'fa-border-all',
                'Smartphones' => 'fa-mobile-screen-button',
                'Notebooks' => 'fa-laptop',
                'Fones' => 'fa-headphones',
                'Smart TV' => 'fa-tv',
                'Games' => 'fa-gamepad',
                'Acessórios' => 'fa-clock'
            ];
            foreach ($cats as $nomeCat => $icone):
                $ativo = ($categoriaAtiva === $nomeCat) ? 'active' : '';
                $urlParams = ['cat' => $nomeCat];
                if ($busca !== '') {
                    $urlParams['busca'] = $busca;
                }
            ?>
                <a href="dashboard.php?<?= http_build_query($urlParams) ?>" class="cat-card <?= $ativo ?>">
                    <i class="fa-solid <?= $icone ?>"></i>
                    <span><?= htmlspecialchars($nomeCat) ?></span>
                </a>
            <?php endforeach; ?>
        </section>

        <section>
            <div class="products-header">
                <h3>Produtos <?= $categoriaAtiva !== 'Todos' ? '— ' . htmlspecialchars($categoriaAtiva) : '' ?></h3>
                <small style="color:var(--text-muted)"><?= count($produtos) ?> produto(s) encontrado(s)</small>
            </div>

            <div class="products-grid">
                <?php if (empty($produtos)): ?>
                    <div class="empty-box">
                        Nenhum produto encontrado para o filtro selecionado.
                    </div>
                <?php else: ?>
                    <?php foreach ($produtos as $prod): ?>
                        <?php
                        $addParams = ['acao' => 'add', 'id' => $prod['id']];
                        if ($categoriaAtiva !== 'Todos') {
                            $addParams['cat'] = $categoriaAtiva;
                        }
                        if ($busca !== '') {
                            $addParams['busca'] = $busca;
                        }
                        ?>
                        <div class="product-card">
                            <img src="<?= htmlspecialchars($prod['imagem_url']) ?>" alt="<?= htmlspecialchars($prod['nome']) ?>">
                            <div>
                                <div class="prod-cat"><?= htmlspecialchars($prod['categoria']) ?></div>
                                <h4 class="prod-title"><?= htmlspecialchars($prod['nome']) ?></h4>
                                <div class="prod-meta">Cor: <?= htmlspecialchars($prod['cor']) ?> • Estoque: <?= (int)$prod['estoque'] ?></div>
                                <div class="price">R$ <?= number_format((float)$prod['preco'], 2, ',', '.') ?></div>
                                <a href="dashboard.php?<?= http_build_query($addParams) ?>" class="btn-buy">
                                    Adicionar ao carrinho
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
