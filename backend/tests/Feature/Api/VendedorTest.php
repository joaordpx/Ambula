<?php

namespace Tests\Feature\Api;

use App\Models\CategoriaProduto;
use App\Models\User;

class VendedorTest extends ApiTestCase
{
    public function test_usuario_sem_loja_cria_a_sua(): void
    {
        $user = User::factory()->create();

        $this->logarComo($user)->postJson('/api/lojas', [
            'nome' => 'Açaí do Bloco B',
            'descricao' => 'Açaí na tigela com adicionais.',
        ])->assertCreated()
            ->assertJsonPath('data.nome', 'Açaí do Bloco B')
            ->assertJsonPath('data.status', 'aberta')
            ->assertJsonPath('data.user_id', $user->id);

        $this->getJson('/api/minha-loja')->assertOk()->assertJsonPath('data.nome', 'Açaí do Bloco B');
    }

    public function test_vendedor_nao_cria_segunda_loja(): void
    {
        $this->logarComo($this->vendedor())->postJson('/api/lojas', [
            'nome' => 'Outra loja',
            'descricao' => 'Teste',
        ])->assertForbidden();
    }

    public function test_dono_edita_a_propria_loja_e_fecha(): void
    {
        $loja = $this->loja();

        $this->logarComo($this->vendedor())->patchJson("/api/lojas/{$loja->id}", [
            'descricao' => 'Nova descrição',
            'aberta' => false,
        ])->assertOk()
            ->assertJsonPath('data.descricao', 'Nova descrição')
            ->assertJsonPath('data.aberta', false);
    }

    public function test_vendedor_nao_edita_loja_de_outro(): void
    {
        $outra = $this->loja('Doces do João');

        $this->logarComo($this->vendedor())
            ->patchJson("/api/lojas/{$outra->id}", ['nome' => 'Invadida'])
            ->assertForbidden();

        $this->assertSame('Doces do João', $outra->fresh()->nome);
    }

    public function test_dono_gerencia_o_cardapio_e_o_estoque(): void
    {
        $loja = $this->loja();
        $categoria = CategoriaProduto::where('descricao', 'Salgados')->firstOrFail();
        $this->logarComo($this->vendedor());

        $id = $this->postJson("/api/lojas/{$loja->id}/produtos", [
            'nome' => 'Pastel de queijo',
            'valor' => 8.5,
            'descricao' => 'Pastel frito na hora.',
            'categoria_produto_id' => $categoria->id,
            'quantidade' => 12,
        ])->assertCreated()
            ->assertJsonPath('data.loja_id', $loja->id)
            ->assertJsonPath('data.categoria', 'Salgados')
            ->assertJsonPath('data.quantidade_estoque', 12)
            ->json('data.id');

        $this->patchJson("/api/lojas/{$loja->id}/produtos/{$id}", ['valor' => 9])
            ->assertOk()
            ->assertJsonPath('data.preco', 9);

        $this->putJson("/api/lojas/{$loja->id}/produtos/{$id}/estoque", ['quantidade' => 30])
            ->assertOk()
            ->assertJsonPath('data.quantidade_estoque', 30);

        $this->deleteJson("/api/lojas/{$loja->id}/produtos/{$id}")->assertNoContent();

        $this->getJson("/api/lojas/{$loja->id}/produtos")
            ->assertOk()
            ->assertJsonMissing(['nome' => 'Pastel de queijo']);
    }

    public function test_vendedor_nao_mexe_no_cardapio_de_outra_loja(): void
    {
        $outra = $this->loja('Doces do João');
        $brownie = $this->produto('Brownie de chocolate');
        $categoria = CategoriaProduto::firstOrFail();
        $this->logarComo($this->vendedor());

        $this->postJson("/api/lojas/{$outra->id}/produtos", [
            'nome' => 'Intruso',
            'valor' => 1,
            'categoria_produto_id' => $categoria->id,
        ])->assertForbidden();

        $this->patchJson("/api/lojas/{$outra->id}/produtos/{$brownie->id}", ['valor' => 0.01])->assertForbidden();
        $this->putJson("/api/lojas/{$outra->id}/produtos/{$brownie->id}/estoque", ['quantidade' => 0])->assertForbidden();
        $this->deleteJson("/api/lojas/{$outra->id}/produtos/{$brownie->id}")->assertForbidden();
    }

    public function test_produto_de_outra_loja_nao_e_acessado_pela_rota_da_propria_loja(): void
    {
        $loja = $this->loja();
        $brownie = $this->produto('Brownie de chocolate');

        $this->logarComo($this->vendedor())
            ->patchJson("/api/lojas/{$loja->id}/produtos/{$brownie->id}", ['valor' => 0.01])
            ->assertNotFound();
    }

    public function test_vendedor_nao_ve_nem_move_pedidos_de_outra_loja(): void
    {
        $outra = $this->loja('Doces do João');
        $pedido = $outra->pedidos()->firstOrFail();
        $this->logarComo($this->vendedor());

        $this->getJson("/api/lojas/{$outra->id}/pedidos")->assertForbidden();
        $this->patchJson("/api/pedidos/{$pedido->id}/status", ['status' => 'em_preparo'])->assertForbidden();
    }
}
