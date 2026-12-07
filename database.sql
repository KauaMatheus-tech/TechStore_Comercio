CREATE TABLE `favoritos` (
  `usuario_id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL,
  `codigo_pedido` varchar(20) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `frete` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `status` enum('Pedido realizado','Em preparação','Em trânsito','Entregue','Reembolsado','Cancelado') DEFAULT 'Pedido realizado',
  `endereco_entrega` varchar(255) NOT NULL,
  `cep_entrega` varchar(15) DEFAULT NULL,
  `data_pedido` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `pedidos`
--

INSERT INTO `pedidos` (`id`, `codigo_pedido`, `usuario_id`, `subtotal`, `frete`, `total`, `status`, `endereco_entrega`, `cep_entrega`, `data_pedido`) VALUES
(1, '#54872', 1, 5348.00, 0.00, 5348.00, 'Em trânsito', 'Rua das Flores, 123 - Centro, Montes Claros/MG - CEP 39400-000', NULL, '2025-10-26 17:32:00'),
(2, '#85510', 2, 7798.00, 0.00, 7798.00, 'Reembolsado', 'Rua Martiliano, 100', NULL, '2026-11-23 18:33:25'),
(3, '#37243', 2, 3997.00, 0.00, 3997.00, 'Entregue', '39403400', NULL, '2026-12-04 01:04:33'),
(4, '#63289', 2, 3899.00, 0.00, 3899.00, 'Pedido realizado', '39400000', NULL, '2026-12-07 08:59:35');

-- --------------------------------------------------------

--
-- Estrutura para tabela `pedido_itens`
--

CREATE TABLE `pedido_itens` (
  `id` int(11) NOT NULL,
  `pedido_id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `pedido_itens`
--

INSERT INTO `pedido_itens` (`id`, `pedido_id`, `produto_id`, `quantidade`, `preco_unitario`) VALUES
(5, 3, 11, 1, 1799.00),
(6, 3, 19, 1, 1699.00),
(7, 3, 17, 1, 499.00),
(8, 4, 10, 1, 3899.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `produtos`
--

CREATE TABLE `produtos` (
  `id` int(11) NOT NULL,
  `categoria_id` int(11) NOT NULL,
  `nome` varchar(120) NOT NULL,
  `cor` varchar(40) DEFAULT 'Preto',
  `preco` decimal(10,2) NOT NULL,
  `estoque` int(11) NOT NULL DEFAULT 10,
  `avaliacoes` int(11) DEFAULT 0,
  `imagem_url` text NOT NULL,
  `destaque` tinyint(1) DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `produtos`
--

INSERT INTO `produtos` (`id`, `categoria_id`, `nome`, `cor`, `preco`, `estoque`, `avaliacoes`, `imagem_url`, `destaque`, `criado_em`) VALUES
(9, 1, 'iPhone 15 128GB', 'Preto', 4999.00, 15, 124, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2272%22 y=%2216%22 width=%2256%22 height=%22128%22 rx=%2210%22 fill=%22%23112240%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Crect x=%2278%22 y=%2224%22 width=%2244%22 height=%22106%22 rx=%225%22 fill=%22%230a192f%22/%3E%3Ccircle cx=%2290%22 cy=%2236%22 r=%225%22 fill=%22%2300e5ff%22/%3E%3Ccircle cx=%2290%22 cy=%2248%22 r=%225%22 fill=%22%2338bdf8%22/%3E%3Ctext x=%22100%22 y=%2286%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2211%22 font-weight=%22bold%22%3EiPhone 15%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(10, 1, 'Samsung Galaxy S24 256GB', 'Grafite', 3899.00, 11, 95, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2270%22 y=%2216%22 width=%2260%22 height=%22128%22 rx=%228%22 fill=%22%231e293b%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Ccircle cx=%2284%22 cy=%2232%22 r=%224%22 fill=%22%2300e5ff%22/%3E%3Ccircle cx=%2284%22 cy=%2244%22 r=%224%22 fill=%22%2300e5ff%22/%3E%3Ccircle cx=%2284%22 cy=%2256%22 r=%224%22 fill=%22%2300e5ff%22/%3E%3Ctext x=%22100%22 y=%2292%22 text-anchor=%22middle%22 fill=%22%23e2e8f0%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EGalaxy S24%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(11, 1, 'Xiaomi Redmi Note 13 Pro', 'Azul', 1799.00, 21, 140, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2272%22 y=%2216%22 width=%2256%22 height=%22128%22 rx=%2210%22 fill=%22%230f294a%22 stroke=%22%2338bdf8%22 stroke-width=%222.5%22/%3E%3Crect x=%2279%22 y=%2224%22 width=%2224%22 height=%2236%22 rx=%226%22 fill=%22%23061429%22 stroke=%22%2300e5ff%22 stroke-width=%221.5%22/%3E%3Ctext x=%22100%22 y=%2294%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3ERedmi Note 13%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(12, 2, 'Notebook Acer Aspire 5', 'Prata', 2799.00, 8, 98, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2242%22 y=%2230%22 width=%22116%22 height=%2276%22 rx=%226%22 fill=%22%23112240%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Crect x=%2224%22 y=%22108%22 width=%22152%22 height=%2210%22 rx=%224%22 fill=%22%2394a3b8%22/%3E%3Ctext x=%22100%22 y=%2272%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2211%22 font-weight=%22bold%22%3EAcer Aspire 5%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(13, 2, 'Notebook Lenovo IdeaPad 3i', 'Cinza', 2399.00, 14, 73, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2242%22 y=%2230%22 width=%22116%22 height=%2276%22 rx=%226%22 fill=%22%231e293b%22 stroke=%22%2338bdf8%22 stroke-width=%222.5%22/%3E%3Crect x=%2224%22 y=%22108%22 width=%22152%22 height=%2210%22 rx=%224%22 fill=%22%2364748b%22/%3E%3Ctext x=%22100%22 y=%2272%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2211%22 font-weight=%22bold%22%3ELenovo IdeaPad%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(14, 2, 'MacBook Air M2 13\"', 'Meia-noite', 6899.00, 6, 182, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2244%22 y=%2228%22 width=%22112%22 height=%2278%22 rx=%226%22 fill=%22%230f172a%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Crect x=%2222%22 y=%22108%22 width=%22156%22 height=%229%22 rx=%224%22 fill=%22%23cbd5e1%22/%3E%3Ctext x=%22100%22 y=%2270%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2211%22 font-weight=%22bold%22%3EMacBook Air M2%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(15, 3, 'Fone JBL Tune 520BT', 'Preto', 349.00, 30, 76, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Cpath d=%22M56 92 V74 A44 44 0 0 1 144 74 V92%22 fill=%22none%22 stroke=%22%2300e5ff%22 stroke-width=%226%22/%3E%3Crect x=%2244%22 y=%2278%22 width=%2222%22 height=%2238%22 rx=%228%22 fill=%22%23112240%22 stroke=%22%2300e5ff%22 stroke-width=%222%22/%3E%3Crect x=%22134%22 y=%2278%22 width=%2222%22 height=%2238%22 rx=%228%22 fill=%22%23112240%22 stroke=%22%2300e5ff%22 stroke-width=%222%22/%3E%3Ctext x=%22100%22 y=%22138%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EJBL Tune 520BT%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(16, 3, 'AirPods Pro 2ª Geração', 'Branco', 1899.00, 18, 154, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2268%22 y=%2234%22 width=%2264%22 height=%2274%22 rx=%2216%22 fill=%22%23e2e8f0%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Cline x1=%2268%22 y1=%2256%22 x2=%22132%22 y2=%2256%22 stroke=%22%230f172a%22 stroke-width=%222%22/%3E%3Ctext x=%22100%22 y=%22134%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EAirPods Pro 2%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(17, 3, 'Headset Gamer HyperX Cloud III', 'Preto/Vermelho', 499.00, 19, 88, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Cpath d=%22M56 90 V72 A44 44 0 0 1 144 72 V90%22 fill=%22none%22 stroke=%22%23ef4444%22 stroke-width=%226%22/%3E%3Crect x=%2244%22 y=%2276%22 width=%2224%22 height=%2240%22 rx=%228%22 fill=%22%231e293b%22 stroke=%22%2300e5ff%22 stroke-width=%222%22/%3E%3Crect x=%22132%22 y=%2276%22 width=%2224%22 height=%2240%22 rx=%228%22 fill=%22%231e293b%22 stroke=%22%2300e5ff%22 stroke-width=%222%22/%3E%3Ctext x=%22100%22 y=%22138%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EHyperX Cloud III%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(18, 4, 'Smart TV 55\" 4K UHD', 'Preto', 2499.00, 10, 63, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2230%22 y=%2224%22 width=%22140%22 height=%2286%22 rx=%225%22 fill=%22%230f172a%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Cline x1=%2275%22 y1=%22110%22 x2=%2262%22 y2=%22124%22 stroke=%22%2394a3b8%22 stroke-width=%223%22/%3E%3Cline x1=%22125%22 y1=%22110%22 x2=%22138%22 y2=%22124%22 stroke=%22%2394a3b8%22 stroke-width=%223%22/%3E%3Ctext x=%22100%22 y=%2271%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2211%22 font-weight=%22bold%22%3ESmart TV 55%22 4K%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(19, 4, 'Smart TV 43\" Full HD', 'Preto', 1699.00, 14, 52, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2238%22 y=%2228%22 width=%22124%22 height=%2278%22 rx=%225%22 fill=%22%23112240%22 stroke=%22%2338bdf8%22 stroke-width=%222.5%22/%3E%3Cline x1=%22100%22 y1=%22106%22 x2=%22100%22 y2=%22122%22 stroke=%22%2394a3b8%22 stroke-width=%224%22/%3E%3Cline x1=%2276%22 y1=%22122%22 x2=%22124%22 y2=%22122%22 stroke=%22%2394a3b8%22 stroke-width=%224%22/%3E%3Ctext x=%22100%22 y=%2271%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3ESmart TV 43%22 FHD%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(20, 4, 'Smart TV 65\" QLED 4K', 'Cinza', 3799.00, 7, 119, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2224%22 y=%2220%22 width=%22152%22 height=%2292%22 rx=%225%22 fill=%22%230a1930%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Ctext x=%22100%22 y=%2270%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2211%22 font-weight=%22bold%22%3ESmart TV 65%22 QLED%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(21, 5, 'Console PlayStation 5', 'Branco', 3999.00, 5, 210, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2276%22 y=%2222%22 width=%2248%22 height=%2296%22 rx=%2214%22 fill=%22%23e2e8f0%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Crect x=%2292%22 y=%2228%22 width=%2216%22 height=%2284%22 rx=%224%22 fill=%22%230f172a%22/%3E%3Ctext x=%22100%22 y=%22138%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EPlayStation 5%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(22, 5, 'Controle DualSense Wireless', 'Branco', 449.00, 25, 132, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2246%22 y=%2246%22 width=%22108%22 height=%2264%22 rx=%2226%22 fill=%22%23e2e8f0%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Ccircle cx=%2274%22 cy=%2278%22 r=%229%22 fill=%22%231e293b%22/%3E%3Ccircle cx=%22126%22 cy=%2278%22 r=%229%22 fill=%22%2300e5ff%22/%3E%3Ctext x=%22100%22 y=%22134%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EDualSense%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(23, 5, 'Nintendo Switch OLED', 'Branco', 2199.00, 11, 167, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2242%22 y=%2244%22 width=%22116%22 height=%2268%22 rx=%2212%22 fill=%22%230f172a%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Crect x=%2242%22 y=%2244%22 width=%2222%22 height=%2268%22 rx=%2210%22 fill=%22%23e2e8f0%22/%3E%3Crect x=%22136%22 y=%2244%22 width=%2222%22 height=%2268%22 rx=%2210%22 fill=%22%23e2e8f0%22/%3E%3Ctext x=%22100%22 y=%22134%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3ESwitch OLED%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(24, 6, 'Smartwatch Amazfit GTS 4', 'Preto', 1099.00, 20, 87, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2284%22 y=%2214%22 width=%2232%22 height=%22132%22 rx=%226%22 fill=%22%231e293b%22/%3E%3Crect x=%2268%22 y=%2242%22 width=%2264%22 height=%2276%22 rx=%2214%22 fill=%22%230a1930%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Ctext x=%22100%22 y=%2285%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EGTS 4%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(25, 6, 'Câmera GoPro HERO12', 'Preto', 2299.00, 12, 54, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2254%22 y=%2238%22 width=%2292%22 height=%2274%22 rx=%2212%22 fill=%22%231e293b%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Ccircle cx=%22108%22 cy=%2275%22 r=%2222%22 fill=%22%23061429%22 stroke=%22%2338bdf8%22 stroke-width=%223%22/%3E%3Ctext x=%22100%22 y=%22134%22 text-anchor=%22middle%22 fill=%22%23ffffff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3EGoPro HERO12%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(26, 6, 'Mouse Gamer Logitech G502', 'Preto', 299.00, 25, 91, 'data:image/svg+xml;utf8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22160%22 viewBox=%220 0 200 160%22%3E%3Crect width=%22200%22 height=%22160%22 rx=%2212%22 fill=%22%23061429%22/%3E%3Crect x=%2274%22 y=%2228%22 width=%2252%22 height=%2296%22 rx=%2224%22 fill=%22%23112240%22 stroke=%22%2300e5ff%22 stroke-width=%222.5%22/%3E%3Cline x1=%22100%22 y1=%2228%22 x2=%22100%22 y2=%2268%22 stroke=%22%2300e5ff%22 stroke-width=%222%22/%3E%3Ctext x=%22100%22 y=%22142%22 text-anchor=%22middle%22 fill=%22%2300e5ff%22 font-family=%22Arial%22 font-size=%2210%22 font-weight=%22bold%22%3ELogitech G502%3C/text%3E%3C/svg%3E', 1, '2026-12-03 20:22:57'),
(27, 1, 'Samsung Galaxy S24 Ultra 256GB', 'Titânio Cinza', 6499.00, 12, 185, 'https://placehold.co/160x140/07152b/00e5ff?text=Galaxy+S24+Ultra', 1, '2026-12-07 08:53:29'),
(28, 1, 'Xiaomi Redmi Note 13 Pro 5G', 'Preto', 1899.00, 22, 142, 'https://placehold.co/160x140/07152b/00e5ff?text=Redmi+Note+13+Pro', 0, '2026-12-07 08:53:29'),
(29, 1, 'Motorola Edge 50 Pro 256GB', 'Lavanda', 2699.00, 14, 89, 'https://placehold.co/160x140/07152b/00e5ff?text=Moto+Edge+50+Pro', 0, '2026-12-07 08:53:29'),
(30, 2, 'MacBook Air M2 13\" 256GB', 'Meia-noite', 6999.00, 6, 156, 'https://placehold.co/160x140/07152b/00e5ff?text=MacBook+Air+M2', 1, '2026-12-07 08:53:29'),
(31, 2, 'Notebook Gamer Lenovo LOQ RTX 3050', 'Cinza', 4399.00, 9, 114, 'https://placehold.co/160x140/07152b/00e5ff?text=Lenovo+LOQ+RTX', 1, '2026-12-07 08:53:29'),
(32, 2, 'Notebook Dell Inspiron 15 i5', 'Prata', 3199.00, 11, 74, 'https://placehold.co/160x140/07152b/00e5ff?text=Dell+Inspiron+15', 0, '2026-12-07 08:53:29'),
(33, 3, 'Apple AirPods Pro (2ª Geração)', 'Branco', 1799.00, 18, 203, 'https://placehold.co/160x140/07152b/00e5ff?text=AirPods+Pro+2', 1, '2026-12-07 08:53:29'),
(34, 3, 'Headset Gamer HyperX Cloud II', 'Preto/Vermelho', 499.00, 25, 167, 'https://placehold.co/160x140/07152b/00e5ff?text=HyperX+Cloud+II', 0, '2026-12-07 08:53:29'),
(35, 3, 'Fone Sony WH-1000XM5 ANC', 'Preto', 2199.00, 7, 132, 'https://placehold.co/160x140/07152b/00e5ff?text=Sony+WH-1000XM5', 0, '2026-12-07 08:53:29'),
(36, 4, 'Smart TV LG OLED Evo 55\" 4K', 'Preto', 5299.00, 5, 91, 'https://placehold.co/160x140/07152b/00e5ff?text=LG+OLED+55', 1, '2026-12-07 08:53:29'),
(37, 4, 'Smart TV Samsung QLED 65\" 4K', 'Preto', 4499.00, 8, 84, 'https://placehold.co/160x140/07152b/00e5ff?text=Samsung+QLED+65', 0, '2026-12-07 08:53:29'),
(38, 5, 'Nintendo Switch OLED 64GB', 'Branco', 2149.00, 15, 198, 'https://placehold.co/160x140/07152b/00e5ff?text=Switch+OLED', 1, '2026-12-07 08:53:29'),
(39, 5, 'Controle DualSense PS5', 'Branco', 399.00, 35, 240, 'https://placehold.co/160x140/07152b/00e5ff?text=DualSense+PS5', 0, '2026-12-07 08:53:29'),
(40, 5, 'Xbox Series S 512GB', 'Branco', 2499.00, 10, 175, 'https://placehold.co/160x140/07152b/00e5ff?text=Xbox+Series+S', 0, '2026-12-07 08:53:29'),
(41, 6, 'Teclado Mecânico Redragon Kumara RGB', 'Preto', 229.00, 30, 189, 'https://placehold.co/160x140/07152b/00e5ff?text=Redragon+Kumara', 0, '2026-12-07 08:53:29'),
(42, 6, 'SSD Kingston NV2 1TB NVMe M.2', 'Azul', 429.00, 28, 310, 'https://placehold.co/160x140/07152b/00e5ff?text=SSD+Kingston+1TB', 0, '2026-12-07 08:53:29');

-- --------------------------------------------------------

--
-- Estrutura para tabela `rastreamento_logs`
--

CREATE TABLE `rastreamento_logs` (
  `id` int(11) NOT NULL,
  `pedido_id` int(11) NOT NULL,
  `descricao` varchar(150) NOT NULL,
  `data_evento` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `rastreamento_logs`
--

INSERT INTO `rastreamento_logs` (`id`, `pedido_id`, `descricao`, `data_evento`) VALUES
(1, 1, 'Pedido em separação', '2025-10-14 15:05:00'),
(2, 1, 'Coletado pela transportadora', '2025-10-14 19:32:00'),
(3, 1, 'Em transporte', '2025-10-15 11:17:00'),
(4, 1, 'Saiu para entrega', '2025-10-15 13:24:00'),
(5, 2, 'Pedido confirmado no sistema', '2026-11-23 18:33:25'),
(6, 3, 'Pedido confirmado no sistema', '2026-12-04 01:04:34'),
(7, 4, 'Pedido confirmado no sistema', '2026-12-07 08:59:35'),
(8, 2, 'Reembolso solicitado pelo cliente', '2026-12-07 09:05:02'),
(9, 3, 'Recebimento confirmado pelo cliente', '2026-12-07 09:05:19');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `endereco` varchar(255) DEFAULT NULL,
  `cidade_uf` varchar(100) DEFAULT NULL,
  `cep` varchar(15) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `endereco`, `cidade_uf`, `cep`, `criado_em`) VALUES
(1, 'Kauã Matheus', 'kaua@techstore.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rua das Flores, 123 - Centro', 'Montes Claros/MG', '39400-000', '2026-11-16 23:49:30'),
(2, 'Kauã Matheus Pereira dos Santos', 'kauamatheus190200@gmail.com', '$2y$10$EzMGTbvu/2OAWR13Z0bGMu7VkWI2.pLReb9bNSIj81e2R2i4xv3aW', NULL, NULL, NULL, '2026-11-17 00:10:13'),
(3, 'Alexandre', 'xande18@gmail.com', '$2y$10$dGydINmexl3WJunEScscjeDGeQLY71UdzK75g1cgTmP3E1k0bXVfO', NULL, 'Montes Claros', '39400000', '2026-12-07 08:34:50');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nome` (`nome`);

--
-- Índices de tabela `favoritos`
--
ALTER TABLE `favoritos`
  ADD PRIMARY KEY (`usuario_id`,`produto_id`),
  ADD KEY `produto_id` (`produto_id`);

--
-- Índices de tabela `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_pedido` (`codigo_pedido`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `pedido_itens`
--
ALTER TABLE `pedido_itens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pedido_id` (`pedido_id`),
  ADD KEY `produto_id` (`produto_id`);

--
-- Índices de tabela `produtos`
--
ALTER TABLE `produtos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categoria_id` (`categoria_id`);

--
-- Índices de tabela `rastreamento_logs`
--
ALTER TABLE `rastreamento_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pedido_id` (`pedido_id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `pedido_itens`
--
ALTER TABLE `pedido_itens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `produtos`
--
ALTER TABLE `produtos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT de tabela `rastreamento_logs`
--
ALTER TABLE `rastreamento_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `favoritos`
--
ALTER TABLE `favoritos`
  ADD CONSTRAINT `favoritos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favoritos_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `pedido_itens`
--
ALTER TABLE `pedido_itens`
  ADD CONSTRAINT `pedido_itens_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pedido_itens_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`);

--
-- Restrições para tabelas `produtos`
--
ALTER TABLE `produtos`
  ADD CONSTRAINT `produtos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `rastreamento_logs`
--
ALTER TABLE `rastreamento_logs`
  ADD CONSTRAINT `rastreamento_logs_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE;
COMMIT;
