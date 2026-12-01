<?php

namespace Tests\Feature\Api;

class CatalogoTest extends ApiTestCase
{
    public function test_categorias_e_locais(): void
    {
        $this->logarComo($this->comprador());

        $this->getJson('/api/categorias')->assertOk()->assertJsonCount(6, 'data');
        $this->getJson('/api/localizacoes')->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data' => [['id', 'descricao', 'latitude', 'longitude']]]);
    }

    public function test_lojas_abertas_por_avaliacao(): void
    {
        $response = $this->logarComo($this->comprador())
            ->getJson('/api/lojas?aberta=1&ordem=avaliacao')
            ->assertOk();

        $lojas = collect($response->json('data'));

        $this->assertCount(3, $lojas);
        $this->assertTrue($lojas->every(fn ($l) => $l['status'] === 'aberta'));
        $this->assertSame($lojas->pluck('avaliacao')->sortDesc()->values()->all(), $lojas->pluck('avaliacao')->all());
    }

    public function test_detalhe_da_loja_traz_o_cardapio(): void
    {
        $loja = $this->loja();

        $this->logarComo($this->comprador())
            ->getJson("/api/lojas/{$loja->id}")
            ->assertOk()
            ->assertJsonPath('data.nome', 'Nena Snacks')
            ->assertJsonCount(5, 'data.produtos')
            ->assertJsonPath('data.produtos.0.loja_id', $loja->id);
    }

    public function test_busca_de_produtos_traz_a_loja(): void
    {
        $this->logarComo($this->comprador())
            ->getJson('/api/produtos?busca=brownie')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'Brownie de chocolate')
            ->assertJsonPath('data.0.loja.nome', 'Doces do João');
    }

    public function test_mais_amados_ordenados_por_vendas(): void
    {
        $response = $this->logarComo($this->comprador())->getJson('/api/produtos/mais-amados')->assertOk();

        $vendidos = collect($response->json('data'))->pluck('vendidos');

        $this->assertNotEmpty($vendidos);
        $this->assertSame($vendidos->sortDesc()->values()->all(), $vendidos->all());
    }

    public function test_me_traz_a_loja_do_vendedor(): void
    {
        $this->logarComo($this->vendedor())
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.loja.nome', 'Nena Snacks');
    }
}
