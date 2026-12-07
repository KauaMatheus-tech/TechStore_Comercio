<?php
session_start();
require_once 'conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}

$erro = "";
$sucesso = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $endereco = trim($_POST['endereco'] ?? '');
    $cidade_uf = trim($_POST['cidade_uf'] ?? '');
    $cep = trim($_POST['cep'] ?? '');

    if (!empty($nome) && !empty($email) && !empty($senha)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = "Informe um e-mail válido.";
        } elseif (strlen($senha) < 6) {
            $erro = "A senha deve ter pelo menos 6 caracteres.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);

            if ($stmt->rowCount() > 0) {
                $erro = "Este e-mail já está cadastrado.";
            } else {
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $stmtInsert = $pdo->prepare("
                    INSERT INTO usuarios (nome, email, senha, endereco, cidade_uf, cep)
                    VALUES (:nome, :email, :senha, :endereco, :cidade_uf, :cep)
                ");
                $ok = $stmtInsert->execute([
                    'nome' => $nome,
                    'email' => $email,
                    'senha' => $senhaHash,
                    'endereco' => $endereco !== '' ? $endereco : null,
                    'cidade_uf' => $cidade_uf !== '' ? $cidade_uf : null,
                    'cep' => $cep !== '' ? $cep : null,
                ]);

                if ($ok) {
                    $sucesso = "Cadastro realizado com sucesso! Você já pode fazer login.";
                } else {
                    $erro = "Erro ao cadastrar usuário.";
                }
            }
        }
    } else {
        $erro = "Preencha nome, e-mail e senha.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechStore - Cadastro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-dark: #030b17;
            --bg-card: rgba(10, 25, 47, 0.75);
            --cyan: #00e5ff;
            --cyan-hover: #00b8d4;
            --text-main: #ffffff;
            --text-muted: #94a3b8;
            --border-glow: rgba(0, 229, 255, 0.35);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body {
            background: radial-gradient(circle at 20% 30%, #091e3a 0%, var(--bg-dark) 70%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }
        .container {
            width: 100%; max-width: 1150px;
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 40px; padding: 20px; align-items: center;
        }
        .brand-section { display: flex; flex-direction: column; align-items: center; text-align: center; }
        .logo-icon { font-size: 4.5rem; color: var(--cyan); filter: drop-shadow(0 0 15px rgba(0, 229, 255, 0.6)); margin-bottom: 10px; }
        .brand-title { font-size: 3.5rem; font-weight: 800; font-style: italic; }
        .brand-title span { color: var(--cyan); }
        .brand-subtitle { color: #e2e8f0; font-size: 1.15rem; margin-top: 5px; margin-bottom: 25px; }
        .divider-glow { width: 120px; height: 2px; background: linear-gradient(90deg, transparent, var(--cyan), transparent); margin-bottom: 30px; }
        .features { display: flex; flex-direction: column; gap: 18px; text-align: left; margin-bottom: 40px; }
        .feature-item { display: flex; align-items: center; gap: 15px; font-size: 1.05rem; }
        .feature-item i { color: var(--cyan); font-size: 1.4rem; }
        .auth-card {
            background: var(--bg-card); border: 1px solid var(--border-glow);
            border-radius: 20px; padding: 40px; backdrop-filter: blur(12px);
            box-shadow: 0 0 35px rgba(0, 229, 255, 0.12); max-width: 480px; width: 100%; margin: 0 auto;
        }
        .avatar-circle {
            width: 82px; height: 82px; border-radius: 50%; border: 2px solid var(--cyan);
            display: flex; align-items: center; justify-content: center; margin: 0 auto 18px;
            color: var(--cyan); font-size: 2.2rem; box-shadow: 0 0 20px rgba(0, 229, 255, 0.35);
        }
        .auth-card h2 { text-align: center; font-size: 1.85rem; margin-bottom: 6px; }
        .auth-card p.sub { text-align: center; color: var(--text-muted); font-size: 0.95rem; margin-bottom: 24px; }
        .error-msg {
            background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444;
            color: #fca5a5; padding: 10px; border-radius: 8px; font-size: 0.85rem;
            margin-bottom: 16px; text-align: center;
        }
        .success-msg {
            background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981;
            color: #6ee7b7; padding: 10px; border-radius: 8px; font-size: 0.85rem;
            margin-bottom: 16px; text-align: center;
        }
        .input-group { position: relative; margin-bottom: 15px; }
        .input-group i.left-icon {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted);
        }
        .input-group input {
            width: 100%; padding: 13px 16px 13px 44px; background: rgba(15, 31, 56, 0.7);
            border: 1px solid rgba(148, 163, 184, 0.25); border-radius: 10px;
            color: #fff; font-size: 0.95rem; outline: none;
        }
        .input-group input:focus {
            border-color: var(--cyan); box-shadow: 0 0 12px rgba(0, 229, 255, 0.25);
        }
        .two-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .btn-primary {
            width: 100%; padding: 14px; background: var(--cyan); color: #030b17; border: none;
            border-radius: 10px; font-size: 1.05rem; font-weight: 700; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            box-shadow: 0 0 20px rgba(0, 229, 255, 0.4); transition: 0.3s; margin-top: 6px;
        }
        .btn-primary:hover { background: var(--cyan-hover); }
        .switch-text { text-align: center; margin-top: 22px; font-size: 0.9rem; color: #cbd5e1; }
        .switch-text a { color: var(--cyan); font-weight: 600; text-decoration: none; }
        @media (max-width: 860px) {
            .container { grid-template-columns: 1fr; }
            .brand-section { display: none; }
            .two-cols { grid-template-columns: 1fr; gap: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="brand-section">
        <div class="logo-icon"><i class="fa-solid fa-cart-shopping"></i></div>
        <h1 class="brand-title">Tech<span>Store</span></h1>
        <p class="brand-subtitle">Tecnologia ao seu alcance</p>
        <div class="divider-glow"></div>
        <div class="features">
            <div class="feature-item"><i class="fa-solid fa-shield-halved"></i><span>Compra segura</span></div>
            <div class="feature-item"><i class="fa-solid fa-bolt"></i><span>Entrega rápida</span></div>
            <div class="feature-item"><i class="fa-solid fa-headset"></i><span>Suporte especializado</span></div>
        </div>
    </div>

    <div class="auth-card">
        <div class="avatar-circle"><i class="fa-solid fa-user-plus"></i></div>
        <h2>Criar conta</h2>
        <p class="sub">Cadastre-se para começar a comprar</p>

        <?php if ($erro): ?>
            <div class="error-msg"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="success-msg"><?= htmlspecialchars($sucesso) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <i class="fa-regular fa-user left-icon"></i>
                <input type="text" name="nome" placeholder="Nome completo" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required>
            </div>
            <div class="input-group">
                <i class="fa-regular fa-envelope left-icon"></i>
                <input type="email" name="email" placeholder="Seu melhor e-mail" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="input-group">
                <i class="fa-solid fa-lock left-icon"></i>
                <input type="password" name="senha" placeholder="Crie uma senha (mín. 6 caracteres)" required>
            </div>
            <div class="input-group">
                <i class="fa-solid fa-location-dot left-icon"></i>
                <input type="text" name="endereco" placeholder="Endereço para entrega (opcional)" value="<?= htmlspecialchars($_POST['endereco'] ?? '') ?>">
            </div>
            <div class="two-cols">
                <div class="input-group">
                    <i class="fa-solid fa-city left-icon"></i>
                    <input type="text" name="cidade_uf" placeholder="Cidade/UF (ex: Montes Claros/MG)" value="<?= htmlspecialchars($_POST['cidade_uf'] ?? '') ?>">
                </div>
                <div class="input-group">
                    <i class="fa-solid fa-mail-bulk left-icon"></i>
                    <input type="text" name="cep" placeholder="CEP (ex: 39400-000)" value="<?= htmlspecialchars($_POST['cep'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-user-check"></i> Cadastrar
            </button>
        </form>

        <p class="switch-text">
            Já tem uma conta? <a href="index.php">Faça login</a>
        </p>
    </div>
</div>
</body>
</html>

