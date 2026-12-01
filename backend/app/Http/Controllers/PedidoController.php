<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoRequest;
use App\Http\Requests\UpdateStatusPedidoRequest;
use App\Http\Resources\PedidoResource;
use App\Models\Estoque;
use App\Models\Loja;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\StatusPedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PedidoController extends Controller
{
    private const RELACOES = ['status', 'loja', 'user', 'localEntrega', 'itens.produto', 'avaliacao'];

    /**
     * GET /pedidos: pedidos do comprador logado, mais recentes primeiro.
     */
    public function index(Request $request)
    {
        $pedidos = $request->user()->pedidos()
            ->with(self::RELACOES)
            ->latest()
            ->orderByDesc('id')
            ->get();

        return PedidoResource::collection($pedidos);
    }

    /**
     * GET /pedidos/{pedido}
     */
    public function show(Pedido $pedido)
    {
        Gate::authorize('view', $pedido);

        return new PedidoResource($pedido->load(self::RELACOES));
    }

    /**
     * POST /pedidos
     * Cria o pedido como "Novo". A baixa de estoque é feita pelo trigger
     * trg_itens_pedidos_after_insert ao inserir cada item.
     */
    public function store(StorePedidoRequest $request)
    {
        $dados = $request->validated();

        $pedido = DB::transaction(function () use ($dados, $request) {
            $pedido = Pedido::create([
                'user_id' => $request->user()->id,
                'loja_id' => $dados['loja_id'],
                'localizacao_id' => $dados['localizacao_id'] ?? null,
                'status_pedido_id' => StatusPedido::porSlug(StatusPedido::NOVO)->id,
                'pagamento' => $dados['pagamento'] ?? false,
            ]);

            $precos = Produto::whereIn('id', collect($dados['itens'])->pluck('produto_id'))->pluck('valor', 'id');

            foreach ($dados['itens'] as $item) {
                $pedido->itens()->create([
                    'produto_id' => $item['produto_id'],
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => $precos[$item['produto_id']],
                ]);
            }

            return $pedido;
        });

        return (new PedidoResource($pedido->load(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /lojas/{loja}/pedidos?status=novo: painel do vendedor.
     */
    public function porLoja(Request $request, Loja $loja)
    {
        Gate::authorize('update', $loja);

        $request->validate([
            'status' => ['sometimes', 'string', Rule::in(array_keys(StatusPedido::TRANSICOES))],
        ]);

        $pedidos = $loja->pedidos()
            ->with(self::RELACOES)
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status_pedido_id', StatusPedido::porSlug($request->input('status'))->id);
            })
            ->oldest()
            ->orderBy('id')
            ->get();

        return PedidoResource::collection($pedidos);
    }

    /**
     * PATCH /pedidos/{pedido}/status
     * Ao cancelar, devolve ao estoque o que o trigger tinha descontado.
     */
    public function atualizarStatus(UpdateStatusPedidoRequest $request, Pedido $pedido)
    {
        $novo = StatusPedido::porSlug($request->input('status'));

        DB::transaction(function () use ($pedido, $novo) {
            if ($novo->slug === StatusPedido::CANCELADO) {
                foreach ($pedido->itens as $item) {
                    Estoque::where('loja_id', $pedido->loja_id)
                        ->where('produto_id', $item->produto_id)
                        ->increment('quantidade', $item->quantidade);
                }
            }

            $pedido->update(['status_pedido_id' => $novo->id]);
        });

        return new PedidoResource($pedido->refresh()->load(self::RELACOES));
    }
}
