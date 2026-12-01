<?php

namespace Tests\Feature;

use App\Models\Estoque;
use App\Models\Loja;
use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedETriggersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_usuarios_de_teste_conseguem_logar(): void
    {
        foreach (['comprador@ambula.test', 'vendedor@ambula.test'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'ambula123'])
                ->assertOk()
                ->assertJsonStructure(['token']);
        }
    }

    public function test_vendedor_de_teste_tem_loja(): void
    {
        $this->postJson('/api/login', ['email' => 'vendedor@ambula.test', 'password' => 'ambula123'])
            ->assertJsonPath('user.is_vendedor', true)
            ->assertJsonPath('user.loja.nome', 'Nena Snacks');
    }

    public function test_trigger_desconta_estoque_dos_itens_do_seed(): void
    {
        // Seed: estoque inicial 30 e um pedido com 2 coxinhas
        $coxinha = Produto::where('nome', 'Coxinha de frango')->firstOrFail();

        $this->assertSame(28, Estoque::where('produto_id', $coxinha->id)->value('quantidade'));
    }

    public function test_trigger_recalcula_nota_media_da_loja(): void
    {
        // Seed: Doces do João recebe notas 4 e 5
        $this->assertEquals(4.5, Loja::where('nome', 'Doces do João')->value('avaliacao'));
    }
}
