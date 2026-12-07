<?php
session_start();
require_once 'conexao.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'Sessão expirada. Faça login novamente.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$cepDestino = preg_replace('/\D/', '', $input['cep'] ?? '');

if (strlen($cepDestino) !== 8) {
    http_response_code(400);
    echo json_encode(['erro' => 'Informe um CEP válido com 8 dígitos.']);
    exit();
}

// 1. Consulta endereço no ViaCEP para validar o CEP e obter cidade/UF
$viaCepRaw = @file_get_contents("https://viacep.com.br/ws/{$cepDestino}/json/");
$viaCep = $viaCepRaw ? json_decode($viaCepRaw, true) : null;

if (!$viaCep || !empty($viaCep['erro'])) {
    http_response_code(404);
    echo json_encode(['erro' => 'CEP não encontrado.']);
    exit();
}

// 2. Valida itens e subtotal direto do banco
$carrinho = $_SESSION['carrinho'] ?? [];
if (empty($carrinho)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Seu carrinho está vazio.']);
    exit();
}

$subtotal = 0.0;
$productsPayload = [];
$stmtProd = $pdo->prepare("SELECT id, nome, preco FROM produtos WHERE id = :id LIMIT 1");

foreach ($carrinho as $id => $item) {
    $prodId = (int)($item['id'] ?? $id);
    $qtd = max(1, (int)($item['qtd'] ?? 1));

    $stmtProd->execute(['id' => $prodId]);
    $prodDb = $stmtProd->fetch();
    if (!$prodDb) {
        continue;
    }

    $preco = (float)$prodDb['preco'];
    $subtotal += $preco * $qtd;

    $productsPayload[] = [
        'id' => (string)$prodDb['id'],
        'width' => 16,
        'height' => 11,
        'length' => 24,
        'weight' => 0.8,
        'insurance_value' => $preco,
        'quantity' => $qtd
    ];
}

if (empty($productsPayload)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Não há produtos válidos no carrinho.']);
    exit();
}

// 3. Cotação na API do Melhor Envio (usa as constantes definidas em conexao.php)
$opcoesFrete = [];
$cepOrigem = defined('FRETE_CEP_ORIGEM') ? FRETE_CEP_ORIGEM : '39400000';
$token = defined('MELHOR_ENVIO_TOKEN') ? MELHOR_ENVIO_TOKEN : '';
$urlApi = defined('MELHOR_ENVIO_URL')
    ? MELHOR_ENVIO_URL
    : 'https://melhorenvio.com.br/api/v2/me/shipment/calculate';

if ($token !== '' && function_exists('curl_init')) {
    $payload = json_encode([
        'from' => ['postal_code' => $cepOrigem],
        'to' => ['postal_code' => $cepDestino],
        'products' => $productsPayload
    ]);

    $ch = curl_init($urlApi);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'User-Agent: TechStore (contato@techstore.com)'
        ],
        CURLOPT_TIMEOUT => 8
    ]);

    $respostaApi = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $respostaApi) {
        $cotacoes = json_decode($respostaApi, true);
        if (is_array($cotacoes)) {
            foreach ($cotacoes as $cot) {
                if (!empty($cot['error']) || !isset($cot['custom_price'])) {
                    continue;
                }
                $opcoesFrete[] = [
                    'servico' => $cot['name'] ?? 'Serviço de entrega',
                    'transportadora' => $cot['company']['name'] ?? 'Transportadora',
                    'valor' => (float)$cot['custom_price'],
                    'prazo_dias' => (int)($cot['custom_delivery_time'] ?? $cot['delivery_time'] ?? 5)
                ];
            }
        }
    }
}

// 4. Fallback local caso não haja token configurado ou a API não retorne opções
if (empty($opcoesFrete)) {
    $valorPadrao = ($subtotal >= 199.0 || $subtotal == 0.0) ? 0.0 : 29.90;
    $opcoesFrete[] = [
        'servico' => 'Entrega Padrão',
        'transportadora' => 'TechStore Logística',
        'valor' => $valorPadrao,
        'prazo_dias' => ($viaCep['uf'] ?? '') === 'MG' ? 3 : 7
    ];
}

// Ordena do menor para o maior valor de frete
usort($opcoesFrete, fn($a, $b) => $a['valor'] <=> $b['valor']);

$cepFormatado = substr($cepDestino, 0, 5) . '-' . substr($cepDestino, 5, 3);
$enderecoSugerido = trim(
    ($viaCep['logradouro'] ?? '') .
    (!empty($viaCep['bairro']) ? ' - ' . $viaCep['bairro'] : '')
);
$cidadeUf = ($viaCep['localidade'] ?? '') . '/' . ($viaCep['uf'] ?? '');

$_SESSION['frete_cotado'] = [
    'cep' => $cepFormatado,
    'endereco_sugerido' => $enderecoSugerido,
    'cidade_uf' => $cidadeUf,
    'opcoes' => $opcoesFrete
];

echo json_encode([
    'sucesso' => true,
    'cep' => $cepFormatado,
    'cidade_uf' => $cidadeUf,
    'endereco_sugerido' => $enderecoSugerido,
    'subtotal' => round($subtotal, 2),
    'opcoes' => $opcoesFrete
]);
