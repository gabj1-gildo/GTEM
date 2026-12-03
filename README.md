# GTEM — Gestão do Transporte Escolar Municipal de Pirapora/MG

O **GTEM** é uma plataforma web integrada concebida para informatizar, auditar e otimizar a operação do transporte escolar público da **Secretaria Municipal de Educação de Pirapora/MG (SEMED)**, desenvolvida em parceria acadêmica com o **IFNMG — Campus Pirapora**.

O sistema substitui controles manuais descentralizados por fluxos transacionais com controle de lotação de assentos, fila de espera automatizada, portal público da família com proteção LGPD, chamada diária embarcada, planejamento de escalas sem conflito (algoritmo anti-cascata), radar preventivo de frota/condutores, relatórios oficiais (padrão SETE/MEC, atendimento escolar e custos patrimoniais) e trilha de auditoria.

---

## Stack Tecnológica

- **Backend:** PHP 8.4 + Laravel (Action Pattern, FormRequests, RBAC e bloqueio pessimista transacional)
- **Frontend:** Vue 3 (`<script setup lang="ts">`) + Inertia.js 2 + TypeScript + Tailwind CSS + Vite
- **Banco de Dados:** PostgreSQL (compatível com PostgreSQL nativo em VPS e Supabase Session Pooler; suporte a SQLite em memória para execução rápida da suíte de testes)
- **Documentos & Planilhas:** DomPDF (`barryvdh/laravel-dompdf`) para Termos de Autorização e PhpSpreadsheet / Laravel Excel para exportações `.xlsx` OpenXML (padrão SETE, Atendimento e Custos)
- **Testes Automatizados:** Pest PHP (testes unitários e de integração/feature)

---

## Pré-requisitos

- **PHP** `>= 8.3` (recomendado `8.4`) com extensões `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `gd`, `zip` e `xml`
- **Composer** `>= 2.7`
- **Node.js** `>= 20` e **npm** `>= 10`
- **PostgreSQL** `>= 15` (para homologação/produção)

---

## Instalação e Configuração (`.env`)

1. Instale as dependências PHP e JavaScript:
   ```bash
   composer install
   npm install
   ```

2. Copie o arquivo de exemplo de variáveis de ambiente e gere a chave criptográfica da aplicação:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Configure a conexão com **PostgreSQL** no `.env`:
   ```dotenv
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=gtem
   DB_USERNAME=postgres
   DB_PASSWORD=sua_senha_segura
   DB_SCHEMA=public
   ```

4. Configure o provedor de **E-mail (2FA OTP e Redefinição de Senha)** no `.env`:
   - O sistema utiliza exclusivamente as abstrações nativas `Mail` e `Password` do Laravel, sem acoplamento direto de código a SDKs proprietários.
   - **Uso com Resend (padrão em `.env.example`):**
     ```dotenv
     MAIL_MAILER=resend
     RESEND_API_KEY=re_sua_chave
     MAIL_FROM_ADDRESS="transporte.escolar@pirapora.mg.gov.br"
     MAIL_FROM_NAME="GTEM - SEMED Pirapora"
     ```
   - **Alternância imediata para SMTP institucional da Prefeitura/SEMED (zero alteração de código):**
     ```dotenv
     MAIL_MAILER=smtp
     MAIL_SCHEME=tls
     MAIL_HOST=smtp.pirapora.mg.gov.br
     MAIL_PORT=587
     MAIL_USERNAME="transporte.escolar@pirapora.mg.gov.br"
     MAIL_PASSWORD="senha_smtp_institucional"
     MAIL_FROM_ADDRESS="transporte.escolar@pirapora.mg.gov.br"
     MAIL_FROM_NAME="GTEM - SEMED Pirapora"
     ```

5. Configure a política de **Autenticação em Dois Fatores (2FA) e Dispositivos Confiáveis**:
   ```dotenv
   # Papéis internos que exigem desafio OTP por e-mail no login:
   GTEM_2FA_REQUIRED_ROLES=admin,atendente,gestor_frota,motorista,monitor

   # Prazo em dias do cookie criptografado (HttpOnly + SameSite=Lax) "Confiar neste dispositivo":
   # A alteração da senha do operador revoga automaticamente todos os dispositivos confiáveis.
   GTEM_2FA_TRUSTED_DAYS=30
   ```

6. Execute as migrações do banco de dados:
   ```bash
   php artisan migrate
   ```

---

## Execução, Build e Testes

- **Ambiente de desenvolvimento:**
  ```bash
  composer dev
  ```
  *(Ou em terminais separados: `php artisan serve` e `npm run dev`)*

- **Verificação estática TypeScript (`vue-tsc`) e build de produção (Vite):**
  ```bash
  npm run build
  ```

- **Execução completa da suíte de testes automatizados (Unit + Feature via Pest):**
  ```bash
  composer test
  ```

---

## Privacidade (LGPD) e Higiene de Dados

- Credenciais locais (`.env`), planilhas operacionais legadas com dados reais de cidadãos (`planilhas/*.xlsx`) e documentos digitalizados assinados (`storage/app/private/`) são estritamente ignorados no controle de versão via `.gitignore` e nunca devem ser comitados.
- Perfis operacionais de campo (`motorista` e `monitor`) operam sob minimização estrita de dados pessoais, recebendo apenas as informações essenciais de embarque das linhas vinculadas.

---

## Licença

Este projeto é software livre licenciado sob os termos da **GNU General Public License v3.0 (GPLv3)** (ou posterior). Consulte o arquivo [LICENSE](LICENSE) na raiz deste repositório para ler o texto integral oficial da licença.
