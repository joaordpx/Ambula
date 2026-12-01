<?php

namespace Tests\Feature\Api;

use App\Models\Localizacao;

class PedidoTest extends ApiTestCase
{
    public function test_rotas_exigem_token(): void
    {
        $this->getJson('/api/pedidos')->assertUnauthorized();
        $this->postJson('/api/pedidos', [])->assertUnauthorized();
        $this->getJson('/api/lojas')->assertUnauthorized();
    }

    public function test_criar_pedido_baixa_o_estoque_e_calcula_o_total(): void
    {
        $loja = $this->loja();
        $coxinha = $this->produto('Coxinha de frango');
        $suco = $this->produto('Suco de laranja 300 ml');
        $local = Localizacao::where('descricao', 'Praça de Alimentação')->firstOrFail();

        $antesCoxinha = $this->estoque($loja, $coxinha);
        $antesSuco = $this->estoque($loja, $suco);

        $response = $this->logarComo($this->comprador())->postJson('/api/pedidos', [
            'loja_id' => $loja->id,
            'localizacao_id' => $local->id,
            'itens' => [
                ['produto_id' => $coxinha->id, 'quantidade' => 3],
                ['produto_id' => $suco->id, 'quantidade' => 2],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'novo')
            ->assertJsonPath('data.loja.id', $loja->id)
            ->assertJsonPath('data.local_entrega.id', $local->id)
            ->assertJsonPath('data.total', 3 * 6.5 + 2 * 6.0)
            ->assertJsonCount(2, 'data.itens');

        // baixa feita pelo trigger do banco
        $this->assertSame($antesCoxinha - 3, $this->estoque($loja, $coxinha));
        $this->assertSame($antesSuco - 2, $this->estoque($loja, $suco));
    }

    public function test_pedido_com_estoque_insuficiente_e_recusado_sem_mexer_no_estoque(): void
    {
        $loja = $this->loja();
        $coxinha = $this->produto('Coxinha de frango');
        $antes = $this->estoque($loja, $coxinha);

        $this->logarComo($this->comprador())->postJson('/api/pedidos', [
            'loja_id' => $loja->id,
            'itens' => [['produto_id' => $coxinha->id, 'quantidade' => $antes + 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('itens.0.quantidade');

        $this->assertSame($antes, $this->estoque($loja, $coxinha));
    }

    public function test_pedido_com_produto_de_outra_loja_e_recusado(): void
    {
        $this->logarComo($this->comprador())->postJson('/api/pedidos', [
            'loja_id' => $this->loja()->id,
            'itens' => [['produto_id' => $this->produto('Brownie de chocolate')->id, 'quantidade' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('itens.0.produto_id');
    }

    public function test_pedido_em_loja_fechada_e_recusado(): void
    {
        $this->logarComo($this->comprador())->postJson('/api/pedidos', [
            'loja_id' => $this->loja('Cantina Central')->id,
            'itens' => [['produto_id' => $this->produto('Café expresso')->id, 'quantidade' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('loja_id');
    }

    public function test_comprador_lista_apenas_os_proprios_pedidos(): void
    {
        $comprador = $this->comprador();

        $response = $this->logarComo($comprador)->getJson('/api/pedidos')->assertOk();

        $this->assertNotEmpty($response->json('data'));
        $this->assertSame(
            [$comprador->id],
            collect($response->json('data'))->pluck('cliente.id')->unique()->values()->all()
        );
    }

    public function test_vendedor_lista_os_pedidos_da_loja_por_status(): void
    {
        $loja = $this->loja();

        $this->logarComo($this->vendedor())
            ->getJson("/api/lojas/{$loja->id}/pedidos?status=novo")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'novo')
            ->assertJsonPath('data.0.cliente.nome', 'Ana Compradora');
    }

    public function test_vendedor_move_o_pedido_pelas_etapas(): void
    {
        $pedido = $this->loja()->pedidos()->whereHas('status', fn ($q) => $q->where('descricao', 'Novo'))->firstOrFail();
        $this->logarComo($this->vendedor());

        foreach (['em_preparo', 'pronto', 'entregue'] as $status) {
            $this->patchJson("/api/pedidos/{$pedido->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('data.status', $status);
        }
    }

    public function test_vendedor_nao_pula_etapas(): void
    {
        $pedido = $this->loja()->pedidos()->whereHas('status', fn ($q) => $q->where('descricao', 'Novo'))->firstOrFail();

        $this->logarComo($this->vendedor())
            ->patchJson("/api/pedidos/{$pedido->id}/status", ['status' => 'entregue'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_cancelar_devolve_o_estoque(): void
    {
        $loja = $this->loja();
        $coxinha = $this->produto('Coxinha de frango');
        $comprador = $this->comprador();
        $this->logarComo($comprador);

        $antes = $this->estoque($loja, $coxinha);

        $id = $this->postJson('/api/pedidos', [
            'loja_id' => $loja->id,
            'itens' => [['produto_id' => $coxinha->id, 'quantidade' => 4]],
        ])->assertCreated()->json('data.id');

        $this->assertSame($antes - 4, $this->estoque($loja, $coxinha));

        // o comprador pode cancelar enquanto o pedido é novo
        $this->patchJson("/api/pedidos/{$id}/status", ['status' => 'cancelado'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelado');

        $this->assertSame($antes, $this->estoque($loja, $coxinha));
    }

    public function test_comprador_nao_avanca_etapas_do_pedido(): void
    {
        $pedido = $this->loja()->pedidos()->whereHas('status', fn ($q) => $q->where('descricao', 'Novo'))->firstOrFail();

        $this->logarComo($this->comprador())
            ->patchJson("/api/pedidos/{$pedido->id}/status", ['status' => 'em_preparo'])
            ->assertForbidden();
    }

    public function test_avaliacao_atualiza_a_nota_da_loja(): void
    {
        $loja = $this->loja();
        $coxinha = $this->produto('Coxinha de frango');
        $comprador = $this->comprador();

        $id = $this->logarComo($comprador)->postJson('/api/pedidos', [
            'loja_id' => $loja->id,
            'itens' => [['produto_id' => $coxinha->id, 'quantidade' => 1]],
        ])->json('data.id');

        // não dá para avaliar antes da entrega
        $this->postJson("/api/pedidos/{$id}/avaliacao", ['nota' => 1])->assertForbidden();

        $this->logarComo($this->vendedor());
        foreach (['em_preparo', 'pronto', 'entregue'] as $status) {
            $this->patchJson("/api/pedidos/{$id}/status", ['status' => $status])->assertOk();
        }

        // seed: Nena Snacks tinha uma nota 5; com a nota 1 a média vai a 3
        $this->logarComo($comprador)->postJson("/api/pedidos/{$id}/avaliacao", ['nota' => 1])->assertCreated();
        $this->assertEquals(3.0, $loja->fresh()->avaliacao);

        // uma avaliação por pedido
        $this->postJson("/api/pedidos/{$id}/avaliacao", ['nota' => 5])->assertForbidden();
    }
}
