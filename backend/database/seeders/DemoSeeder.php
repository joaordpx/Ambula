<?php

namespace Database\Seeders;

use App\Models\Avaliacao;
use App\Models\CategoriaProduto;
use App\Models\Estoque;
use App\Models\ItensPedido;
use App\Models\Localizacao;
use App\Models\Loja;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\StatusPedido;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração: usuários de teste, lojas, cardápios com estoque,
 * alguns pedidos em etapas diferentes e avaliações.
 *
 * Itens de pedido e avaliações são inseridos depois do estoque, então os
 * triggers do banco descontam o estoque e recalculam a nota de cada loja.
 */
class DemoSeeder extends Seeder
{
    public const SENHA = 'ambula123';

    public function run(): void
    {
        $categorias = CategoriaProduto::pluck('id', 'descricao');
        $locais = Localizacao::pluck('id', 'descricao');
        $status = StatusPedido::pluck('id', 'descricao');

        $comprador = $this->usuario('Ana Compradora', 'comprador@ambula.test', '(38) 99100-0001', '100.000.000-01');
        $vendedor = $this->usuario('Nena Souza', 'vendedor@ambula.test', '(38) 99100-0002', '100.000.000-02');

        $lojas = [
            [
                'dono' => $vendedor,
                'nome' => 'Nena Snacks',
                'descricao' => 'Salgados assados e sucos naturais feitos no dia.',
                'status' => true,
                'local' => 'Entrada do Prédio 3 - CCET',
                'produtos' => [
                    ['Coxinha de frango', 6.50, 'Massa de batata com recheio de frango cremoso.', 'Salgados', 30],
                    ['Esfiha de carne', 6.00, 'Esfiha aberta assada, carne temperada.', 'Salgados', 25],
                    ['Pão de queijo (5 un.)', 7.00, 'Pão de queijo mineiro saindo do forno.', 'Salgados', 40],
                    ['Suco de laranja 300 ml', 6.00, 'Laranja espremida na hora, sem açúcar.', 'Bebidas', 20],
                    ['Combo coxinha + suco', 11.00, 'Uma coxinha de frango e um suco de 300 ml.', 'Promoções', 15],
                ],
            ],
            [
                'dono' => $this->usuario('João Batista', 'doces@ambula.test', '(38) 99100-0003', '100.000.000-03'),
                'nome' => 'Doces do João',
                'descricao' => 'Brownies, brigadeiros e bolos de pote.',
                'status' => true,
                'local' => 'Entrada do Prédio 2 - CCH',
                'produtos' => [
                    ['Brownie de chocolate', 7.50, 'Brownie molhadinho com gotas de chocolate.', 'Sobremesas', 20],
                    ['Brigadeiro gourmet (3 un.)', 6.00, 'Brigadeiro de chocolate belga.', 'Sobremesas', 30],
                    ['Bolo de pote de ninho', 10.00, 'Massa de baunilha com creme de leite ninho.', 'Sobremesas', 12],
                    ['Café coado 200 ml', 3.50, 'Café passado na hora.', 'Café', 40],
                ],
            ],
            [
                'dono' => $this->usuario('Carla Mendes', 'lanches@ambula.test', '(38) 99100-0004', '100.000.000-04'),
                'nome' => 'Lanches do CCET',
                'descricao' => 'Sanduíches naturais e lanches na chapa.',
                'status' => true,
                'local' => 'Praça de Alimentação',
                'produtos' => [
                    ['Sanduíche natural de frango', 9.00, 'Pão integral, frango desfiado, cenoura e alface.', 'Lanches', 15],
                    ['Misto quente', 7.00, 'Pão de forma, presunto e queijo na chapa.', 'Lanches', 25],
                    ['X-burguer', 14.00, 'Hambúrguer artesanal, queijo e salada.', 'Lanches', 10],
                    ['Refrigerante lata', 5.00, 'Lata de 350 ml, vários sabores.', 'Bebidas', 48],
                ],
            ],
            [
                'dono' => $this->usuario('Roberto Lima', 'cantina@ambula.test', '(38) 99100-0005', '100.000.000-05'),
                'nome' => 'Cantina Central',
                'descricao' => 'Cafeteria da biblioteca. Abre só à tarde.',
                'status' => false,
                'local' => 'Biblioteca Central',
                'produtos' => [
                    ['Cappuccino 250 ml', 8.00, 'Cappuccino cremoso com canela.', 'Café', 30],
                    ['Café expresso', 4.50, 'Expresso curto de grãos especiais.', 'Café', 50],
                    ['Pão na chapa', 5.00, 'Pão francês com manteiga na chapa.', 'Lanches', 20],
                ],
            ],
        ];

        $lojasCriadas = [];

        foreach ($lojas as $dados) {
            $loja = Loja::create([
                'nome' => $dados['nome'],
                'descricao' => $dados['descricao'],
                'status' => $dados['status'],
                'avaliacao' => 0,
                'localizacao_id' => $locais[$dados['local']],
                'user_id' => $dados['dono']->id,
            ]);

            foreach ($dados['produtos'] as [$nome, $valor, $descricao, $categoria, $quantidade]) {
                $produto = Produto::create([
                    'nome' => $nome,
                    'valor' => $valor,
                    'descricao' => $descricao,
                    'categoria_produto_id' => $categorias[$categoria],
                ]);

                Estoque::create([
                    'loja_id' => $loja->id,
                    'produto_id' => $produto->id,
                    'quantidade' => $quantidade,
                ]);
            }

            $lojasCriadas[$loja->nome] = $loja;
        }

        // Pedidos do comprador em etapas diferentes (o painel do vendedor
        // da Nena Snacks mostra um pedido em cada coluna)
        $nena = $lojasCriadas['Nena Snacks'];
        $doces = $lojasCriadas['Doces do João'];
        $lanches = $lojasCriadas['Lanches do CCET'];

        $this->pedido($comprador, $nena, $status['Novo'], ['Coxinha de frango' => 2, 'Suco de laranja 300 ml' => 1]);
        $this->pedido($comprador, $nena, $status['Em preparo'], ['Esfiha de carne' => 1]);
        $this->pedido($comprador, $nena, $status['Pronto'], ['Pão de queijo (5 un.)' => 1]);

        $entregueNena = $this->pedido($comprador, $nena, $status['Entregue'], ['Combo coxinha + suco' => 1], true);
        $entregueDoces = $this->pedido($comprador, $doces, $status['Entregue'], ['Brownie de chocolate' => 2], true);
        $entregueLanches = $this->pedido($comprador, $lanches, $status['Entregue'], ['X-burguer' => 1, 'Refrigerante lata' => 1], true);
        $this->pedido($comprador, $doces, $status['Cancelado'], ['Bolo de pote de ninho' => 1]);

        // Avaliações: o trigger recalcula loja.avaliacao
        $this->avaliar($comprador, $entregueNena, 5);
        $this->avaliar($comprador, $entregueDoces, 4);
        $this->avaliar($comprador, $entregueLanches, 5);
        $this->avaliar($vendedor, $this->pedido($vendedor, $doces, $status['Entregue'], ['Café coado 200 ml' => 2], true), 5);
    }

    private function usuario(string $nome, string $email, string $telefone, string $cpf): User
    {
        return User::create([
            'name' => $nome,
            'email' => $email,
            'password' => self::SENHA,
            'telefone' => $telefone,
            'cpf' => $cpf,
            'nivel' => 0,
        ]);
    }

    /**
     * @param  array<string, int>  $itens  nome do produto => quantidade
     */
    private function pedido(User $comprador, Loja $loja, int $statusId, array $itens, bool $pago = false): Pedido
    {
        $pedido = Pedido::create([
            'user_id' => $comprador->id,
            'loja_id' => $loja->id,
            'status_pedido_id' => $statusId,
            'pagamento' => $pago,
            // entrega no mesmo ponto onde a loja fica
            'localizacao_id' => $loja->localizacao_id,
        ]);

        foreach ($itens as $nome => $quantidade) {
            $produto = $loja->produtos()->where('nome', $nome)->firstOrFail();

            ItensPedido::create([
                'pedido_id' => $pedido->id,
                'produto_id' => $produto->id,
                'quantidade' => $quantidade,
                'valor_unitario' => $produto->valor,
            ]);
        }

        return $pedido;
    }

    private function avaliar(User $autor, Pedido $pedido, int $nota): void
    {
        Avaliacao::create([
            'pedido_id' => $pedido->id,
            'user_id' => $autor->id,
            'loja_id' => $pedido->loja_id,
            'nota' => $nota,
        ]);
    }
}
