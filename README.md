# 🐾 MeowManage

Diário de cuidados e rotina felina — um app web onde tutores de gatos podem criar um perfil pra cada gatinho e acompanhar carteira de vacinação, histórico de peso, lembretes de rotina e gastos com ração/petiscos.

## ✨ Sobre o design

A identidade visual foi pensada como a versão digital de um carnê de vacinação físico: fundo em tom de papel kraft, vacinas registradas como "carimbos", peso acompanhado num gráfico estilo papel quadriculado, lembretes como post-its e os gastos com ração lançados como um livro-caixa.

## 🛠️ Tecnologias

- **HTML5** e **CSS3** (sem frameworks — CSS puro, com variáveis customizadas)
- **JavaScript** (vanilla, sem bibliotecas)
- **PHP** (com PDO para acesso ao banco)
- **MySQL**

## ⚙️ Funcionalidades

- Cadastro e login de usuários, com senha criptografada (`password_hash`/`password_verify`)
- Atalho de "contas recentes" no login (guarda nome/e-mail em cookie, nunca a senha)
- Edição de conta (nome, e-mail, senha) e exclusão de conta com confirmação por senha
- CRUD completo de perfis de gato, incluindo upload de foto com prévia instantânea
- Ilustração padrão alternando entre 4 cores quando o gato não tem foto cadastrada
- Carteira de vacinação com alerta visual para doses vencendo em até 7 dias
- Histórico de peso com gráfico gerado dinamicamente em SVG a partir dos dados do banco
- Lembretes de rotina (remédio, consulta, etc.) com opção de marcar como concluído
- Registro de ração e petiscos, com total de gastos calculado por mês
- Exclusão de gato com confirmação, removendo também foto e todos os registros relacionados

## 🗂️ Estrutura de pastas

```
MeowManager/
├── config/
│   └── db.php                 # conexão PDO com o banco
├── includes/
│   ├── auth.php                # verificação de login
│   └── helpers.php             # funções auxiliares (fotos padrão)
├── assets/
│   ├── css/style.css
│   ├── js/app.js
│   └── img/
│       ├── gato-padrao-verde.svg
│       ├── gato-padrao-bege.svg
│       ├── gato-padrao-mostarda.svg
│       └── gato-padrao-vermelho.svg
├── uploads/
│   └── gatos/                  # fotos enviadas pelos usuários
├── database/
│   └── schema.sql              # estrutura das tabelas
├── index.php                   # landing page
├── login.php
├── cadastro.php
├── logout.php
├── dashboard.php
├── perfil_editar.php
├── usuario_excluir.php
├── gato_form.php               # criar/editar gato
├── gato_excluir.php
├── gato_perfil.php             # tela principal com as 4 abas
├── vacina_form.php
├── peso_form.php
├── lembrete_form.php
├── lembrete_concluir.php
└── racao_form.php
```

## 🚀 Como rodar localmente

1. Instale o [XAMPP](https://www.apachefriends.org/) (ou equivalente com Apache + MySQL + PHP)
2. Copie a pasta do projeto para dentro de `htdocs/`
3. Inicie os módulos **Apache** e **MySQL** no painel do XAMPP
4. Acesse `localhost/phpmyadmin`, crie um banco chamado `meowmanager` e importe o arquivo `database/schema.sql`
5. Crie a pasta `uploads/gatos/` na raiz do projeto (usada para as fotos enviadas)
6. Acesse `localhost/meowmanager/` no navegador

## 🗃️ Modelo de dados

O banco tem 6 tabelas: `usuarios`, `gatos`, `vacinas`, `pesos`, `lembretes` e `racao_log`. Todas as tabelas filhas de `gatos` (e `gatos` em relação a `usuarios`) usam `ON DELETE CASCADE`, então excluir um gato ou uma conta já apaga automaticamente todos os registros relacionados.

## 👩‍💻 Autoria

Desenvolvido por Mariana Santos Carminate.
