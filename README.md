# Ambula

Marketplace mobile para vendedores ambulantes e lanchonetes de campus.

- `frontend/`: app Flutter
- `backend/`: API em Laravel 12

## Rodando o backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # o .env de exemplo usa SQLite
php artisan migrate --seed
php artisan serve                # http://127.0.0.1:8000
```

Para recriar o banco do zero com os dados de demonstração: `php artisan migrate:fresh --seed`.

## Usuários de teste

Criados pelo seed (`DemoSeeder`), todos com a senha `ambula123`:

| Perfil | E-mail | O que tem |
|---|---|---|
| Comprador | `comprador@ambula.test` | pedidos em todas as etapas e avaliações feitas |
| Vendedor | `vendedor@ambula.test` | dono da loja **Nena Snacks** (pedidos novo, em preparo e pronto) |

Os donos das outras lojas de demonstração também entram com `ambula123`: `doces@ambula.test`, `lanches@ambula.test` e `cantina@ambula.test`.

## App

A URL da API fica em `frontend/lib/config/api_config.dart`:

- emulador Android: `http://10.0.2.2:8000/api`
- web, desktop e simulador iOS: `http://127.0.0.1:8000/api`
- outro endereço: `flutter run --dart-define=API_BASE_URL=http://SEU_IP:8000/api`

## Testes

```bash
cd backend
php artisan test
```
