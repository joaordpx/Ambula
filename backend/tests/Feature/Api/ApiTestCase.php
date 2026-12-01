<?php

namespace Tests\Feature\Api;

use App\Models\Estoque;
use App\Models\Loja;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Base dos testes da API: banco com o seed de demonstração.
 */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    protected function comprador(): User
    {
        return User::where('email', 'comprador@ambula.test')->firstOrFail();
    }

    protected function vendedor(): User
    {
        return User::where('email', 'vendedor@ambula.test')->firstOrFail();
    }

    protected function loja(string $nome = 'Nena Snacks'): Loja
    {
        return Loja::where('nome', $nome)->firstOrFail();
    }

    protected function produto(string $nome): Produto
    {
        return Produto::where('nome', $nome)->firstOrFail();
    }

    protected function estoque(Loja $loja, Produto $produto): int
    {
        return Estoque::where('loja_id', $loja->id)->where('produto_id', $produto->id)->value('quantidade');
    }

    protected function logarComo(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }
}
