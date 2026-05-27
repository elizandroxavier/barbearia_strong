# 🪒 Barbearia Noir — Sistema de Agendamento
**Stack:** PHP 8+ · MySQL · HTML · CSS · JavaScript Vanilla

---

## 📁 Estrutura de Arquivos

```
barbearia/
├── index.php                  → Landing page pública
├── login.php                  → Login + Cadastro de cliente
├── logout.php                 → Encerra sessão
├── agendar.php                → Formulário de agendamento (multi-step)
├── agendamentos.php           → Painel do cliente (CRUD agendamentos)
├── admin.php                  → Painel do administrador
├── database.sql               → Script SQL completo (cria DB, tabelas e dados)
│
├── includes/
│   ├── config.php             → Configurações + conexão PDO + helpers
│   └── navbar.php             → Componente de navegação reutilizável
│
├── php/
│   ├── salvar_agendamento.php → POST: salva novo agendamento
│   ├── horarios_disponiveis.php → GET: retorna horários livres (AJAX)
│   ├── admin_servicos.php     → CRUD de serviços
│   └── admin_profissionais.php → CRUD de profissionais
│
├── css/
│   └── style.css              → Toda a estilização (tema Noir)
│
└── js/
    ├── main.js                → Scripts globais
    └── agendar.js             → Lógica de multi-step + AJAX de horários
```

---

## ⚡ Setup em 5 minutos

### 1. Pré-requisitos
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10+
- Servidor local: **XAMPP**, **Laragon** ou **WAMP**

### 2. Instalação

```bash
# Coloque a pasta dentro do seu servidor web
# Ex: C:/xampp/htdocs/barbearia

# Acesse o phpMyAdmin e importe o arquivo:
database.sql
```

Ou via terminal MySQL:
```sql
mysql -u root -p < database.sql
```

### 3. Configurar conexão

Edite `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'barbearia_noir');
define('DB_USER', 'root');       // seu usuário
define('DB_PASS', '');           // sua senha
define('SITE_URL', 'http://localhost/barbearia');
```

### 4. Acessar o sistema

- **Site:** http://localhost/barbearia
- **Admin:** http://localhost/barbearia/admin.php

---

## 👤 Usuários de Demonstração

| Tipo    | E-mail                  | Senha     |
|---------|-------------------------|-----------|
| Admin   | admin@barbearia.com     | admin123  |
| Cliente | carlos@email.com        | 123456    |
| Cliente | bruno@email.com         | 123456    |
| Cliente | diego@email.com         | 123456    |

---

## 🔧 Funcionalidades Implementadas

### Frontend
- [x] Landing page com hero, serviços e equipe
- [x] Formulário de agendamento em 4 etapas (multi-step)
- [x] Seleção visual de serviço e profissional
- [x] Busca de horários disponíveis via AJAX (sem recarregar)
- [x] Resumo de confirmação antes de salvar
- [x] Feedback com toast notifications
- [x] Responsivo para mobile
- [x] Animações de entrada e micro-interações
- [x] Máscara de telefone em JS

### Backend (PHP)
- [x] Autenticação com senha criptografada (bcrypt)
- [x] Sessões e controle de acesso (cliente vs admin)
- [x] Verificação de conflito de horário com duração do serviço
- [x] Sanitização de inputs (XSS prevention)
- [x] Respostas JSON para chamadas AJAX
- [x] PDO com prepared statements (SQL injection prevention)

### Banco de Dados (MySQL)
- [x] `usuarios` — clientes e administradores
- [x] `profissionais` — barbeiros/profissionais
- [x] `servicos` — catálogo com preço e duração
- [x] `agendamentos` — coração do sistema
- [x] UNIQUE constraint para evitar dupla reserva
- [x] Foreign keys com integridade referencial
- [x] Dados de exemplo já incluídos

### CRUD Completo
| Entidade       | Criar | Ler | Atualizar | Deletar |
|----------------|-------|-----|-----------|---------|
| Agendamentos   | ✅    | ✅  | ✅ (status)| ✅     |
| Serviços       | ✅    | ✅  | ✅         | ✅     |
| Profissionais  | ✅    | ✅  | ✅         | ✅     |
| Usuários       | ✅    | ✅  | —          | —      |

---

## 📐 Conceitos Praticados

### PHP
- PDO com prepared statements
- `password_hash()` / `password_verify()`
- Sessões (`$_SESSION`)
- Includes e funções reutilizáveis
- Resposta JSON para APIs internas

### MySQL
- CREATE TABLE com tipos corretos
- FOREIGN KEY e ON DELETE CASCADE
- UNIQUE KEY para evitar conflitos
- JOINs (INNER JOIN entre 4 tabelas)
- Lógica de verificação de sobreposição de horários com INTERVAL

### JavaScript
- Manipulação do DOM
- `fetch()` / AJAX assíncrono
- Validação de formulário client-side
- Máscara de input
- Intersection Observer para animações

---

## 🚀 Próximas Extensões Sugeridas

1. **Notificações por e-mail** — PHPMailer no agendamento
2. **Relatório financeiro** — gráfico de receita por mês
3. **Perfil do cliente** — editar dados pessoais
4. **Avaliações** — cliente avalia após atendimento
5. **WhatsApp** — link de confirmação automático
6. **Bloqueio de horários** — admin bloqueia dias/períodos
