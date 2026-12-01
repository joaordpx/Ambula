<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLojaRequest;
use App\Http\Requests\UpdateLojaRequest;
use App\Http\Resources\LojaResource;
use App\Models\Loja;
use Illuminate\Http\Request;

class LojaController extends Controller
{
    /**
     * GET /lojas?busca=&aberta=1&ordem=avaliacao
     */
    public function index(Request $request)
    {
        $lojas = Loja::with('localizacao')
            ->when($request->filled('busca'), function ($query) use ($request) {
                $termo = '%'.$request->string('busca')->trim().'%';
                $query->where(fn ($q) => $q->where('nome', 'like', $termo)->orWhere('descricao', 'like', $termo));
            })
            ->when($request->has('aberta'), fn ($q) => $q->where('status', $request->boolean('aberta')))
            ->when(
                $request->input('ordem') === 'avaliacao',
                fn ($q) => $q->orderByDesc('avaliacao'),
                fn ($q) => $q->orderBy('nome'),
            )
            ->get();

        return LojaResource::collection($lojas);
    }

    /**
     * GET /lojas/{loja}: dados da loja com o cardápio.
     */
    public function show(Loja $loja)
    {
        return new LojaResource($loja->load(['localizacao', 'produtos.categoria']));
    }

    /**
     * GET /minha-loja: loja do usuário logado (404 se ainda não criou).
     */
    public function minha(Request $request)
    {
        $loja = $request->user()->loja()->firstOrFail();

        return $this->show($loja);
    }

    /**
     * POST /lojas
     */
    public function store(StoreLojaRequest $request)
    {
        $dados = $request->validated();

        $loja = $request->user()->loja()->create([
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'],
            'header' => $dados['header'] ?? null,
            'status' => $dados['aberta'] ?? true,
            'localizacao_id' => $dados['localizacao_id'] ?? null,
            'avaliacao' => 0,
        ]);

        return (new LojaResource($loja->load(['localizacao', 'produtos.categoria'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT/PATCH /lojas/{loja}: só o dono.
     */
    public function update(UpdateLojaRequest $request, Loja $loja)
    {
        $dados = $request->validated();

        if (array_key_exists('aberta', $dados)) {
            $dados['status'] = $dados['aberta'];
            unset($dados['aberta']);
        }

        $loja->update($dados);

        return $this->show($loja);
    }
}
