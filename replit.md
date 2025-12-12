# Pizzaria São Paulo - Sistema de Pedidos Online

## Visão Geral
Sistema completo de pedidos de pizza com fluxo wizard mobile (8 passos) e painel admin com autenticação segura, controle total do banco de dados e gerenciamento de pedidos com notificações.

**Stack:** PHP 8.2 + MySQL (HostGator/phpMyAdmin) + JavaScript puro (vanilla)

**IMPORTANTE:** Sistema configurado EXCLUSIVAMENTE para MySQL da Hostgator. Nenhum outro banco de dados é suportado.

## Status: ✅ MVP COMPLETO + MYSQL HOSTGATOR

### 🔗 Links de Acesso
- **Cliente:** `/cardapio/` - Fluxo wizard de pedidos
- **Admin Login:** `/admin/login.php`
  - 📱 Telefone: `27999999999`
  - 🔒 Senha: `admin123`
  - 🔄 Recuperar senha: Link disponível na tela de login
- **Admin Dashboard:** `/admin/dashboard.php`
- **Admin Clientes:** `/admin/clientes.php` - Gerenciar clientes e endereços
- **Configurações:** `/admin/configuracoes.php`

### 🍕 Cliente - Fluxo de Pedido (8 Passos)
1. **Tamanho** - Escolher P/M/G/GG
2. **Modo** - Escolher 1/2/3 sabores
3. **Sabores** - Selecionar pizzas (tradicionais/premium/doces)
4. **Carrinho** - Gerenciar pizzas (pode pedir várias diferentes)
5. **Adicionais** - Queijo extra, bacon, etc
6. **Bebidas** - Refrigerantes, água
7. **Endereço** - Selecionar ou cadastrar novo
8. **Revisão** - Confirmar e enviar pedido

### 👨‍💼 Admin - Painel Profissional + Autenticação Segura
**Design:** Sidebar preto fixo à esquerda (100vh) + conteúdo à direita

#### Segurança & Autenticação:
- ✅ **Login seguro** com Prepared Statements (sem SQL Injection)
- ✅ **Senhas criptografadas** com bcrypt
- ✅ **Recuperar Senha** - Sistema de token/sessão de recuperação
- ✅ **Registro de Admin** - Criação de novas contas administrativas
- ✅ **Sessões protegidas** - Redirecionamento automático se não autenticado

#### Funcionalidades:
1. **Dashboard** - Estatísticas: Total Pedidos, Pedidos Hoje, Clientes, Faturamento
2. **Gerenciar Pedidos** - Lista com notificações em tempo real, filtros e impressão
3. **Clientes** - Visualizar clientes e endereços cadastrados
4. **Configurações com CRUD Completo:**
   - 🍕 **Pizzas** - Adicionar, editar, deletar, categorizar
   - 🍹 **Bebidas** - Adicionar, editar, deletar, controlar estoque
   - 📍 **Bairros** - Adicionar, editar, deletar, configurar taxas e tempos
   - ➕ **Adicionais** - Adicionar, editar, deletar (extras e preços)
   - 🎁 **Promoções** - Adicionar, editar, deletar (nome, descrição, preços, descontos)
   - 📊 **Status** - Editar status de pedidos (nome, descrição, cor)

### 📂 Estrutura
```
/cardapio/index.php          → Interface wizard cliente
/admin/
  /login.php                 → Login com Prepared Statements ✅
  /registro.php              → Criar novo admin (Prepared Statements) ✅
  /recuperar_senha.php       → Recuperar senha com validação ✅
  /dashboard.php             → Dashboard com estatísticas
  /pedidos.php               → Gerenciamento com notificação e impressão
  /clientes.php              → Gerenciamento de clientes e endereços ✅
  /configuracoes.php         → CRUD completo de todos os dados ✅
/api/
  /admin_config.php          → CRUD API (criar, atualizar, deletar) ✅
  /clientes.php              → API clientes e estatísticas ✅
  /enderecos.php             → CRUD endereços ✅
  /criar_pedido.php          → Salva novo pedido
  /atualizar_status.php      → Atualiza status do pedido
  /get_pedidos.php           → Lista pedidos com filtros
/config/
  /database.php              → Conexão MySQL/PostgreSQL/SQLite
  /env.php                   → Carregador de variáveis de ambiente
  /register_corrigido.php    → Cadastro de clientes MySQL ✅
  /login_corrigido.php       → Login de clientes MySQL ✅
/migrations/
  /mysql_schema.sql          → Schema completo MySQL ✅
```

## 🗄️ Banco de Dados (MySQL - HostGator)

**Conexão:** Configurar via Replit Secrets ou arquivo .env

**Tabelas com Relacionamentos:**
- `usuarios` → Clientes e admins (id, nome, telefone, senha, tipo)
- `enderecos` → FK usuario_id → Endereços dos clientes
- `bairros` → Taxas de entrega por bairro
- `categorias` → Categorias de pizzas
- `produtos` → FK categoria_id → Pizzas com preços P/M/G/GG
- `bebidas_categorias` → Categorias de bebidas
- `bebidas` → FK categoria_id → Bebidas com preços
- `status_pedido` → Estados dos pedidos (Aguardando, Preparando, etc)
- `pedidos` → FK usuario_id, endereco_id, status_id → Pedidos
- `pedido_itens` → FK pedido_id, produto_id → Itens de pizza
- `pedido_bebidas` → FK pedido_id, bebida_id → Bebidas do pedido
- `motoboys` → Entregadores
- `entregas` → FK pedido_id, motoboy_id → Controle de entregas
- `adicionais` → Extras (catupiry, bacon, etc)
- `promocoes` → Ofertas especiais
- `admin_logs` → Logs administrativos

**Dados Iniciais:**
- 46 pizzas | 12 bebidas | 15 bairros | 6 status | 5 adicionais | 3 promoções
- Admin padrão: 27999999999 / admin123

## 🌍 Configuração de Ambiente

### Replit Secrets (Recomendado)
Configure as seguintes variáveis nos Secrets do Replit:

```
DB_TYPE=mysql
DB_MYSQL_HOST=seu-host.mysql.uhserver.com
DB_MYSQL_PORT=3306
DB_MYSQL_DATABASE=seu_banco_pizzaria
DB_MYSQL_USERNAME=seu_usuario_mysql
DB_MYSQL_PASSWORD=sua_senha_mysql
```

### Arquivo .env (Alternativa)
Copie `.env.example` para `.env` e configure as credenciais.

## 🔐 Segurança Implementada
- ✅ Prepared Statements em todas as queries (SQL Injection prevention)
- ✅ Bcrypt para hash de senhas (PASSWORD_BCRYPT)
- ✅ Session-based authentication
- ✅ Transações MySQL para consistência de dados
- ✅ XSS protection com htmlspecialchars()
- ✅ Validação de inputs no backend

## 📱 Responsivo
- Desktop: Sidebar fixo 250px + scroll conteúdo
- Tablet: Layout adaptado
- Mobile: Sidebar no topo + coluna

## Design System
- **Cor Primária:** Vermelho #DC2626
- **Cor de Sucesso:** Verde #10B981
- **Cor Info:** Azul #3B82F6
- **Cor Erro:** Vermelho #C33
- **Tipografia:** Inter sans-serif
- **Layout:** Sidebar fixo 250px + conteúdo responsivo

---
**Última atualização:** 03/12/2025 - Backend MySQL HostGator, API endereços corrigida, página clientes admin
