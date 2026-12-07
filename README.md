# TechStore — Loja Virtual de Tecnologia

Aplicação web responsiva de e-commerce voltada para produtos de tecnologia, desenvolvida em **PHP**, **MySQL**, **HTML5**, **CSS3** e **JavaScript**, com autenticação de usuários, navegação por categorias e busca, carrinho em sessão, cotação de frete por CEP com contingência automática, checkout transacional e acompanhamento de pedidos com barra visual de progresso.

---

## Identificação do Projeto

* **Sistema:** TechStore — Loja Virtual de Tecnologia
* **Curso / Turma:** Técnico em Desenvolvimento de Sistemas — Proz Educação (`251BTTDS`)
* **Orientador:** Professor Luciano Rocha
* **Local / Ano:** Montes Claros — 2026
* **Integrantes:** Kauã Matheus Pereira dos Santos/ Alexandre Mendes Teixeira

---

## Contextualização, Problema e Público-Alvo

* **Problema identificado:** Pequenos comércios de tecnologia frequentemente dependem de processos manuais ou soluções desconectadas para exibir o catálogo, validar o CEP e calcular o frete com transparência, e dar visibilidade ao andamento do pedido após a compra. Além disso, sistemas sem validação no servidor ou sem plano de contingência para APIs externas ficam sujeitos a inconsistências de preço, estoque ou falhas de cotação.
* **Objetivo do sistema:** Desenvolver uma aplicação web de e-commerce integrada a um banco de dados relacional e a serviços externos de CEP e frete, oferecendo cadastro e login autenticados, catálogo filtrável, carrinho de compras, checkout transacional com baixa de estoque e rastreamento de pedidos[cite: 1, 2, 4, 6].
* **Público-alvo:** Consumidores finais que buscam produtos de tecnologia (*Smartphones*, *Notebooks*, *Fones*, *Smart TV*, *Games* e *Acessórios*) com clareza nos valores e no status da entrega, bem como estabelecimentos que necessitam de uma base web estruturada para vendas e acompanhamento de pedidos[cite: 1, 2, 4, 6].

---

## Principais Funcionalidades

* **Autenticação e Sessão (`index.php`, `cadastro.php`, `logout.php`):** Cadastro e login de usuários com `password_hash()` e `password_verify()`, controle de sessão via `$_SESSION` e exibição dos dados da conta e endereço na barra lateral.
* **Catálogo, Filtros e Busca (`dashboard.php`):** Consulta de produtos integrados às categorias (`Smartphones`, `Notebooks`, `Fones`, `Smart TV`, `Games`, `Acessórios`), busca por termo, filtragem por categoria e adição ao carrinho respeitando o estoque disponível.
* **Carrinho de Compras (`carrinho.php`):** Incremento (`+`), decremento (`-`) e remoção de itens, atualização automática de subtotal, frete e total, além de seleção da opção de frete retornada.
* **Cálculo de Frete com Validação e Fallback (`calcular_frete.php`):** Validação de CEP com 8 dígitos, consulta ao **ViaCEP** para obtenção/validação de endereço, integração via **cURL** com a API do **Melhor Envio** (sandbox/produção) e **fallback local** caso a API externa não retorne opções (ex.: frete grátis a partir de R$ 199,00 ou valor padrão de R$ 29,90 abaixo desse patamar)[cite: 4, 6].
* **Checkout Transacional (`carrinho.php`):** Uso de transação PDO (`beginTransaction`, `commit`, `rollBack`) para revalidar preços e estoque no banco, gravar o registro em `pedidos` (com código `#` e `cep_entrega`), inserir os itens em `pedido_itens`, abater o estoque de `produtos` (`GREATEST(estoque - qtd, 0)`) e registrar o log inicial em `rastreamento_logs`.
* **Acompanhamento de Compras e Pós-Venda (`acompanhar_compras.php`):** Exibição dos pedidos do usuário com **barra visual de progresso em etapas** (*Em análise*, *Saiu para entrega*, *Já chegou*), histórico de eventos em `rastreamento_logs`, confirmação de recebimento e solicitação de reembolso com atualização de status e log no banco.

---

## Tecnologias Utilizadas

* **Front-end:** HTML5 semântico, CSS3 (variáveis `:root`, Grid, Flexbox, animações e `@media queries` para responsividade) e JavaScript (`fetch` API para consulta assíncrona de CEP e frete)[cite: 1, 2, 4, 6].
* **Back-end:** PHP com controle de sessão (`session_start()`), **PDO** com *prepared statements* e transações SQL, e **cURL** para consumo de serviços HTTP/JSON[cite: 1, 2, 4, 6].
* **Banco de dados:** MySQL (`techstore`, `utf8mb4_unicode_ci`) com modelagem relacional e chaves estrangeiras[cite: 1, 4, 6].
* **APIs, Ícones e Fontes:** **ViaCEP**, **API Melhor Envio**, **Font Awesome (6.4.0)** e **Google Fonts (`Inter`)**[cite: 1, 2, 4, 6].
* **Ambiente e Versionamento:** Servidor local PHP/MySQL (ex.: XAMPP/phpMyAdmin), VS Code e Git/GitHub[cite: 6].

---

## Arquitetura e Integração entre Componentes

O sistema segue uma arquitetura web cliente-servidor em camadas lógicas:

1. **Camada de Apresentação:** As páginas PHP renderizam HTML/CSS/JS responsivo e enviam ações por formulários (`POST`), links (`GET`) e requisições assíncronas (`fetch` JSON) a partir do navegador[cite: 1, 2, 4, 6].
2. **Camada de Aplicação:** `conexao.php` centraliza a conexão PDO e configurações; os scripts de tela validam a sessão do usuário e as regras de negócio; `calcular_frete.php` atua como endpoint JSON de cotação de frete[cite: 1, 2, 4, 6].
3. **Camada de Dados:** O MySQL persiste usuários, categorias, produtos, favoritos, pedidos, itens de pedido e logs de rastreamento com integridade referencial[cite: 2, 4, 6].

**Fluxo de integração no checkout e frete:**
* O front-end em `carrinho.php` envia o CEP de 8 dígitos via `fetch` para `calcular_frete.php`[cite: 4, 6].
* `calcular_frete.php` valida o CEP, consulta o ViaCEP, monta a solicitação com os itens do carrinho para o Melhor Envio e aplica o fallback local se necessário[cite: 4, 6].
* Ao confirmar a compra, o PHP revalida os preços atuais em `produtos` e executa toda a gravação dentro de uma transação MySQL[cite: 4, 6].

---

## Estrutura do Banco de Dados (`techstore`)

O script `database.sql` estrutura as tabelas relacionais do sistema[cite: 6]:

* **`usuarios`:** Dados cadastrais (`nome`, `email` `UNIQUE`, senha com hash), endereço (`endereco`, `cidade_uf`, `cep`) e data de criação.
* **`categorias`:** Categorias de produtos do catálogo[cite: 1, 6].
* **`produtos`:** Itens da loja com `categoria_id` (`FK`), `nome`, `cor`, `preco`, `estoque`, `avaliacoes`, `imagem_url` e `destaque`[cite: 1, 6].
* **`favoritos`:** Relacionamento `N:N` entre `usuarios` e `produtos`[cite: 6].
* **`pedidos`:** Cabeçalho do pedido com `codigo_pedido` (`UNIQUE`), `usuario_id` (`FK`), `subtotal`, `frete`, `total`, `status`, `endereco_entrega`, `cep_entrega` e `data_pedido`[cite: 2, 4, 6].
* **`pedido_itens`:** Itens vinculados a `pedidos` (`FK`) e `produtos` (`FK`), registrando `quantidade` e `preco_unitario` no momento da compra[cite: 2, 4, 6].
* **`rastreamento_logs`:** Histórico de eventos vinculados a `pedidos` (`FK`) com `descricao` e `data_evento`[cite: 2, 6].

---

## Estrutura de Pastas e Arquivos

TCC-NomeDoProjeto/
├── README.md
├── database.sql
├── conexao.php
├── index.php
├── cadastro.php
├── dashboard.php
├── carrinho.php
├── calcular_frete.php
├── acompanhar_compras.php
├── logout.php
├── docs/
│   ├── requisitos.md
│   ├── arquitetura.png
│   ├── banco-der.png
│   └── prototipos/
│       ├── tela-inicial.png
│       ├── tela-cadastro.png
│       └── tela-consulta.png
├── frontend/
├── backend/
└── app/
