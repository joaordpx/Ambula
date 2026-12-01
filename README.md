# Ambula

> Marketplace mobile para vendedores ambulantes e lanchonetes de campus.

O comprador vê quem está vendendo **agora**, monta o pedido, escolhe o local de entrega no
campus e acompanha o status. O vendedor cria a loja, cuida do cardápio e do estoque e recebe
os pedidos separados por etapa: novos, em preparo e prontos.

![Flutter](https://img.shields.io/badge/Flutter-02569B?style=flat&logo=flutter&logoColor=white)
![Dart](https://img.shields.io/badge/Dart-0175C2?style=flat&logo=dart&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel%2012-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP%208.2+-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%7C%20SQLite-4479A1?style=flat&logo=mysql&logoColor=white)
![Status](https://img.shields.io/badge/status-em%20desenvolvimento-yellow?style=flat)

O repositório tem duas partes: o app em Flutter (`frontend/`) e a API REST em Laravel 12
(`backend/`), com autenticação por token via Laravel Sanctum.

## Screenshots

<!-- Salve os prints em docs/screenshots/ e troque cada célula por
     <img src="docs/screenshots/NOME.png" width="220"> -->

| Login | Home do comprador | Loja e cardápio |
|:---:|:---:|:---:|
| *em breve* | *em breve* | *em breve* |

| Carrinho e local de entrega | Meus pedidos | Painel do vendedor |
|:---:|:---:|:---:|
| *em breve* | *em breve* | *em breve* |

## Funcionalidades

**Comprador**
- Cadastro, login e logout (o logout revoga o token na API)
- Home com categorias, produtos de lojas abertas agora, lojas mais bem avaliadas e produtos
  mais pedidos
- Busca de produtos e lojas pelo nome
- Detalhe da loja (com o cardápio) e do produto
- Carrinho com itens de uma loja por vez
- Escolha do local de entrega entre os pontos do campus e confirmação do pedido
- Lista de pedidos em andamento e histórico (puxe a tela para atualizar)

**Vendedor**
- Criação da loja (uma por usuário)
- Ao entrar, quem tem loja escolhe se usa o app como comprador ou como vendedor
- Painel de pedidos por etapa: iniciar preparo, marcar como pronto, marcar como entregue ou
  cancelar
- Edição do nome e da descrição da loja, e um botão para abrir ou fechar a loja para pedidos
- Cardápio: cadastrar, editar e remover produtos, com categoria, preço e quantidade em estoque

**Regras garantidas pela API**
- Não aceita pedido em loja fechada, com produto de outra loja ou sem estoque suficiente
- O pedido anda uma etapa por vez: novo → em preparo → pronto → entregue. Ele pode ser
  cancelado enquanto está novo ou em preparo
- O vendedor só altera a própria loja, o próprio cardápio e os pedidos da própria loja.
  O comprador só pode cancelar o próprio pedido, e só enquanto ele ainda é novo
- Cancelar devolve ao estoque o que o pedido tinha descontado
- Cada pedido entregue pode receber uma avaliação, de 1 a 5, de quem comprou

## Arquitetura

```
frontend/                  app Flutter
  lib/
    config/api_config.dart   endereço da API (um lugar só)
    services/                chamadas à API (api_client.dart) e regras de cada tela
    models/                  modelos de domínio com fromJson
    view/                    telas do comprador e do vendedor
    home_comprador/          home dividida em seções
  test/                      teste de integração dos services com a API
backend/                   API REST em Laravel 12
  app/Http/Controllers/      Auth, Catalogo, Loja, Produto, Pedido, Avaliacao
  app/Http/Requests/         validação de cada endpoint (Form Requests)
  app/Http/Resources/        formato do JSON de resposta
  app/Policies/              LojaPolicy e PedidoPolicy
  app/Models/                Loja, Produto, Estoque, Pedido, ItensPedido, Avaliacao...
  database/migrations/       tabelas e triggers
  database/seeders/          dados de demonstração
  tests/Feature/             testes de feature (PHPUnit)
```

### Autenticação

`POST /api/register` e `POST /api/login` devolvem um token do **Laravel Sanctum**. O app
manda esse token no cabeçalho `Authorization: Bearer ...` em todas as outras chamadas, e
todas as outras rotas exigem o token (`auth:sanctum`). Sem token, a API responde `401` em
JSON. O token fica só na memória do app: ao fechar o app, é preciso entrar de novo.

### Modelo de dados

```mermaid
erDiagram
    users ||--o| loja : "é dono de"
    users ||--o{ pedido : faz
    users ||--o{ avaliacao : escreve
    localizacao ||--o{ loja : "fica em"
    localizacao ||--o{ pedido : "entrega em"
    loja ||--o{ estoque : tem
    produto ||--o{ estoque : "está em"
    categoria_produto ||--o{ produto : classifica
    loja ||--o{ pedido : recebe
    status_pedido ||--o{ pedido : "etapa de"
    pedido ||--|{ itens_pedidos : contém
    produto ||--o{ itens_pedidos : "aparece em"
    pedido ||--o| avaliacao : recebe
    loja ||--o{ avaliacao : recebe

    users {
        bigint id PK
        string name
        string email
        string telefone
        string cpf
        tinyint nivel
    }
    localizacao {
        bigint id PK
        string descricao
        string referencia
        decimal latitude
        decimal longitude
    }
    loja {
        bigint id PK
        bigint user_id
        bigint localizacao_id
        string nome
        string descricao
        string header
        boolean status "aberta ou fechada"
        decimal avaliacao "média, mantida por trigger"
    }
    categoria_produto {
        bigint id PK
        string descricao
    }
    produto {
        bigint id PK
        bigint categoria_produto_id
        string nome
        decimal valor
        string descricao
        string imagem
    }
    estoque {
        bigint id PK
        bigint loja_id
        bigint produto_id
        int quantidade "baixada por trigger"
    }
    status_pedido {
        bigint id PK
        string descricao
    }
    pedido {
        bigint id PK
        bigint user_id
        bigint loja_id
        bigint status_pedido_id
        bigint localizacao_id "local de entrega"
        boolean pagamento
    }
    itens_pedidos {
        bigint id PK
        bigint pedido_id
        bigint produto_id
        int quantidade
        decimal valor_unitario "preço na hora da compra"
    }
    avaliacao {
        bigint id PK
        bigint pedido_id
        bigint user_id
        bigint loja_id
        int nota
    }
```

O cardápio de uma loja são os produtos que têm linha na tabela `estoque` daquela loja.
Remover um produto do cardápio apaga só a linha de estoque: o produto continua no banco
porque pedidos antigos apontam para ele.

As colunas de relacionamento (`loja_id`, `user_id`...) não têm constraint de chave
estrangeira no banco; a integridade é garantida pela validação da API.

### Regras no banco (triggers)

A migration `create_triggers` cria três triggers, em MySQL/MariaDB e em SQLite:

| Trigger | Quando | O que faz |
|---|---|---|
| `trg_itens_pedidos_after_insert` | ao inserir um item de pedido | desconta a quantidade do estoque da loja do pedido |
| `trg_avaliacao_after_insert` | ao inserir uma avaliação | recalcula a nota média da loja |
| `trg_avaliacao_after_update` | ao alterar uma avaliação | recalcula a nota média da loja |

Por isso a API não mexe no estoque ao criar um pedido: ela valida se há estoque suficiente,
grava os itens e o banco faz a baixa. Os testes conferem esse efeito.

## API

Todas as rotas ficam sob `/api` e, exceto `register` e `login`, exigem o token. As respostas
de listas e objetos vêm dentro de `data`; erros de validação vêm com status `422` e o campo
`errors`.

| Método | Rota | Quem | O que faz |
|---|---|---|---|
| POST | `/register` | público | cria a conta e devolve o token |
| POST | `/login` | público | devolve o token e o usuário, com a loja se tiver |
| POST | `/logout` | logado | revoga o token atual |
| GET | `/me` | logado | dados do usuário e da loja dele |
| GET | `/categorias` | logado | categorias de produto |
| GET | `/localizacoes` | logado | pontos de entrega do campus, com coordenadas |
| GET | `/lojas` | logado | lista de lojas. Filtros: `busca`, `aberta=1`, `ordem=avaliacao` |
| POST | `/lojas` | logado sem loja | cria a loja do usuário |
| GET | `/minha-loja` | logado | loja do usuário com o cardápio |
| GET | `/lojas/{loja}` | logado | loja com o cardápio e o estoque |
| PUT/PATCH | `/lojas/{loja}` | dono | edita nome, descrição, imagem, local e `aberta` |
| GET | `/lojas/{loja}/produtos` | logado | cardápio da loja |
| POST | `/lojas/{loja}/produtos` | dono | cria um produto com a quantidade inicial em estoque |
| PUT/PATCH | `/lojas/{loja}/produtos/{produto}` | dono | edita o produto |
| DELETE | `/lojas/{loja}/produtos/{produto}` | dono | tira o produto do cardápio |
| PUT | `/lojas/{loja}/produtos/{produto}/estoque` | dono | define a quantidade em estoque |
| GET | `/produtos` | logado | busca em todas as lojas. Filtros: `busca`, `categoria_id`, `aberta=1` |
| GET | `/produtos/mais-amados` | logado | os 10 produtos mais pedidos |
| GET | `/pedidos` | logado | pedidos do comprador logado |
| POST | `/pedidos` | logado | cria um pedido: `loja_id`, `localizacao_id` e `itens` com `produto_id` e `quantidade` |
| GET | `/pedidos/{pedido}` | comprador ou dono da loja | detalhe do pedido |
| PATCH | `/pedidos/{pedido}/status` | dono da loja; o comprador só pode cancelar | muda a etapa (`novo`, `em_preparo`, `pronto`, `entregue`, `cancelado`) |
| GET | `/lojas/{loja}/pedidos` | dono | pedidos da loja. Filtro: `status` |
| POST | `/pedidos/{pedido}/avaliacao` | comprador, depois da entrega | nota de 1 a 5 |
| GET | `/lojas/{loja}/avaliacoes` | logado | avaliações da loja |

Exemplo de criação de pedido:

```http
POST /api/pedidos
Authorization: Bearer <token>
Content-Type: application/json

{
  "loja_id": 1,
  "localizacao_id": 3,
  "itens": [
    { "produto_id": 1, "quantidade": 2 },
    { "produto_id": 4, "quantidade": 1 }
  ]
}
```

## Como rodar

### Requisitos

- PHP 8.2 ou mais novo, com as extensões `pdo_sqlite` (ou `pdo_mysql`), e Composer
- Flutter 3.35 ou mais novo (Dart 3.9+)

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # PowerShell: New-Item database/database.sqlite
php artisan migrate --seed
php artisan serve                   # http://127.0.0.1:8000
```

O `.env.example` já vem configurado para **SQLite**.

Para usar **MySQL**, crie o banco e troque no `.env` antes do `migrate`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ambula
DB_USERNAME=root
DB_PASSWORD=
```

Para apagar tudo e voltar aos dados de demonstração: `php artisan migrate:fresh --seed`.

### Usuários de teste

O seed cria quatro lojas no campus com cardápio e estoque, pedidos em todas as etapas e
algumas avaliações. Todos os usuários usam a senha `ambula123`:

| Perfil | E-mail | O que tem |
|---|---|---|
| Comprador | `comprador@ambula.test` | pedidos em andamento e no histórico |
| Vendedor | `vendedor@ambula.test` | dono da **Nena Snacks**, com um pedido em cada coluna do painel |

Os donos das outras lojas também podem entrar: `doces@ambula.test` (Doces do João),
`lanches@ambula.test` (Lanches do CCET) e `cantina@ambula.test` (Cantina Central, que começa
fechada).

### App

```bash
cd frontend
flutter pub get
flutter run
```

O endereço da API fica em [`frontend/lib/config/api_config.dart`](frontend/lib/config/api_config.dart)
e é escolhido pela plataforma, considerando a API rodando com `php artisan serve`:

| Onde o app roda | URL usada |
|---|---|
| Emulador Android | `http://10.0.2.2:8000/api` (o `10.0.2.2` é o computador visto de dentro do emulador) |
| Web, Windows, macOS, Linux e simulador iOS | `http://127.0.0.1:8000/api` |

Para outro endereço, como um celular de verdade na mesma rede Wi-Fi, suba a API ouvindo na
rede e passe a URL ao rodar o app:

```bash
php artisan serve --host=0.0.0.0
flutter run --dart-define=API_BASE_URL=http://IP_DO_COMPUTADOR:8000/api
```

### Testes

```bash
cd backend
php artisan test
```

São 38 testes de feature que rodam num SQLite em memória: autenticação, criação de pedido com
a baixa de estoque feita pelo trigger, estoque insuficiente, loja fechada, etapas do pedido,
cancelamento devolvendo o estoque, avaliação recalculando a nota e as permissões do vendedor.

O app tem um teste de integração que usa os services contra a API de verdade, cobrindo o
fluxo do comprador e do vendedor. Ele precisa da API no ar com o banco recém-semeado, e é
pulado se a URL não for informada:

```bash
cd backend && php artisan migrate:fresh --seed && php artisan serve
cd frontend && flutter test --dart-define=API_BASE_URL=http://127.0.0.1:8000/api
```

## Status do projeto

| Parte | Situação |
|---|---|
| Telas do comprador e do vendedor | ✅ prontas |
| Cadastro, login, logout e sessão com token (Sanctum) | ✅ integrados à API |
| API de lojas, cardápio, estoque, pedidos e avaliações | ✅ pronta, com testes |
| Home, busca, loja, carrinho, pedidos e painel do vendedor no app | ✅ usam a API |
| Triggers de estoque e de avaliação | ✅ funcionando e testados em SQLite |
| MySQL | 🚧 as migrations e os triggers usam sintaxe compatível, mas os testes rodam só em SQLite |
| Avaliar um pedido pelo app | 🚧 a API existe; o app ainda não tem a tela |
| Editar conta | 🚧 a tela existe, mas ainda não salva na API |
| Histórico de pedidos do vendedor e botões "Ver mais" da home | 🚧 ainda não implementados |
| Fotos de produtos e lojas | 🚧 não há upload; o app mostra imagens de exemplo |

## Próximos passos

- [ ] Ambiente com Docker (API + MySQL) e rodar os testes também em MySQL
- [ ] Deploy da API
- [ ] Tela de avaliação do pedido no app
- [ ] Endpoint para editar a conta e ligar a tela "Editar conta"
- [ ] Guardar o token no aparelho para manter o login ao reabrir o app
- [ ] Filtrar a busca pela categoria tocada na home (a API já aceita `categoria_id`)
- [ ] Upload de fotos de produtos e da loja
- [ ] Atualizar os pedidos em tempo real (hoje é preciso puxar a tela)
- [ ] Constraints de chave estrangeira no banco
