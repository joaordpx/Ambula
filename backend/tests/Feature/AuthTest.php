<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registro_retorna_usuario_e_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Ana Compradora',
            'email' => 'ana@example.com',
            'password' => 'segredo123',
            'telefone' => '(38) 99999-0000',
            'cpf' => '111.222.333-44',
            'nivel' => 0,
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'ana@example.com')
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_login_com_senha_errada_retorna_401(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'senha-errada',
        ])->assertUnauthorized();
    }

    public function test_login_me_e_logout_revogam_o_token(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_sem_token_retorna_401(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_api_responde_401_em_json_mesmo_sem_header_accept(): void
    {
        $this->get('/api/me')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_rota_de_debug_nao_existe(): void
    {
        $this->getJson('/api/debug-path')->assertNotFound();
    }
}
