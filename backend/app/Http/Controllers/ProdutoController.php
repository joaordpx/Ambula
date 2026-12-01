<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProdutoRequest;
use App\Http\Requests\UpdateEstoqueRequest;
use App\Http\Requests\UpdateProdutoRequest;
use App\Http\Resources\ProdutoResource;
use App\Models\Estoque;
use App\Models\Loja;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdutoController extends Controller
{
    /**
     * GET /produtos?busca=&categoria_id=&aberta=1
     * Busca em todas as lojas. Cada produto vem com a loja que o vende.
     */
    public function index(Request $request)
    {
        $produtos = $this->consultaComLoja()
            ->when($request->filled('busca'), function ($query) use ($request) {
                $query->where('nome', 'like', '%'.$request->string('busca')->trim().'%');
            })
            ->when($request->filled('categoria_id'), fn ($q) => $q->where('categoria_produto_id', $request->integer('categoria_id')))
            ->when($request->has('aberta'), function ($query) use ($request) {
                $query->whereHas('estoques.loja', fn ($q) => $q->where('status', $request->boolean('aberta')));
            })
            ->orderBy('nome')
            ->limit(50)
            ->get();

        return ProdutoResource::collection($produtos);
    }

    /**
     * GET /produtos/mais-amados: os mais vendidos (soma das quantidades pedidas).
     */
    public function maisAmados()
    {
        $produtos = $this->consultaComLoja()
            ->withSum('itens as vendidos', 'quantidade')
            ->orderByDesc('vendidos')
            ->limit(10)
            ->get()
            ->filter(fn ($produto) => $produto->vendidos > 0)
            ->values();

        return ProdutoResource::collection($produtos);
    }

    /**
     * GET /lojas/{loja}/produtos: cardápio da loja com o estoque.
     */
    public function porLoja(Loja $loja)
    {
        return ProdutoResource::collection(
            $loja->produtos()->with('categoria')->orderBy('nome')->get()
        );
    }

    /**
     * POST /lojas/{loja}/produtos: cria o produto e a linha de estoque.
     */
    public function store(StoreProdutoRequest $request, Loja $loja)
    {
        $dados = $request->validated();

        $produto = DB::transaction(function () use ($dados, $loja) {
            $produto = Produto::create([
                'nome' => $dados['nome'],
                'valor' => $dados['valor'],
                'descricao' => $dados['descricao'] ?? '',
                'imagem' => $dados['imagem'] ?? null,
                'categoria_produto_id' => $dados['categoria_produto_id'],
            ]);

            $loja->produtos()->attach($produto->id, ['quantidade' => $dados['quantidade'] ?? 0]);

            return $produto;
        });

        return (new ProdutoResource($this->doCardapio($loja, $produto)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT/PATCH /lojas/{loja}/produtos/{produto}
     */
    public function update(UpdateProdutoRequest $request, Loja $loja, Produto $produto)
    {
        $dados = $request->validated();

        if (array_key_exists('descricao', $dados)) {
            $dados['descricao'] ??= '';
        }

        $produto->update($dados);

        return new ProdutoResource($this->doCardapio($loja, $produto));
    }

    /**
     * DELETE /lojas/{loja}/produtos/{produto}
     * Tira o produto do cardápio (remove o estoque). O produto continua no
     * banco porque pedidos antigos apontam para ele.
     */
    public function destroy(UpdateProdutoRequest $request, Loja $loja, Produto $produto)
    {
        $loja->produtos()->detach($produto->id);

        return response()->noContent();
    }

    /**
     * PUT /lojas/{loja}/produtos/{produto}/estoque
     */
    public function atualizarEstoque(UpdateEstoqueRequest $request, Loja $loja, Produto $produto)
    {
        Estoque::where('loja_id', $loja->id)
            ->where('produto_id', $produto->id)
            ->update(['quantidade' => $request->integer('quantidade')]);

        return new ProdutoResource($this->doCardapio($loja, $produto));
    }

    private function consultaComLoja()
    {
        return Produto::query()
            ->whereHas('estoques')
            ->with(['categoria', 'estoques.loja']);
    }

    private function doCardapio(Loja $loja, Produto $produto): Produto
    {
        return $loja->produtos()->with('categoria')->findOrFail($produto->id);
    }
}
