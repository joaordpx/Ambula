<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\LojaController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\ProdutoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', function (Request $request) {
        return response()->json([
            'user' => $request->user()->load('loja'),
        ]);
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    // Tabelas de apoio
    Route::get('/categorias', [CatalogoController::class, 'categorias']);
    Route::get('/localizacoes', [CatalogoController::class, 'localizacoes']);

    // Lojas
    Route::get('/lojas', [LojaController::class, 'index']);
    Route::post('/lojas', [LojaController::class, 'store']);
    Route::get('/minha-loja', [LojaController::class, 'minha']);
    Route::get('/lojas/{loja}', [LojaController::class, 'show']);
    Route::match(['put', 'patch'], '/lojas/{loja}', [LojaController::class, 'update']);

    // Produtos e estoque
    Route::get('/produtos', [ProdutoController::class, 'index']);
    Route::get('/produtos/mais-amados', [ProdutoController::class, 'maisAmados']);
    Route::get('/lojas/{loja}/produtos', [ProdutoController::class, 'porLoja']);
    Route::post('/lojas/{loja}/produtos', [ProdutoController::class, 'store']);
    Route::scopeBindings()->group(function () {
        Route::match(['put', 'patch'], '/lojas/{loja}/produtos/{produto}', [ProdutoController::class, 'update']);
        Route::delete('/lojas/{loja}/produtos/{produto}', [ProdutoController::class, 'destroy']);
        Route::put('/lojas/{loja}/produtos/{produto}/estoque', [ProdutoController::class, 'atualizarEstoque']);
    });

    // Pedidos
    Route::get('/pedidos', [PedidoController::class, 'index']);
    Route::post('/pedidos', [PedidoController::class, 'store']);
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show']);
    Route::patch('/pedidos/{pedido}/status', [PedidoController::class, 'atualizarStatus']);
    Route::get('/lojas/{loja}/pedidos', [PedidoController::class, 'porLoja']);

    // Avaliações
    Route::post('/pedidos/{pedido}/avaliacao', [AvaliacaoController::class, 'store']);
    Route::get('/lojas/{loja}/avaliacoes', [AvaliacaoController::class, 'porLoja']);
});
