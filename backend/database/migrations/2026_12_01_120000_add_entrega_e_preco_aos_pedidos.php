<?php

use App\Models\Localizacao;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - localizacao: referência e coordenadas (o app mostra os locais no mapa)
     * - pedido: local de entrega escolhido pelo comprador
     * - itens_pedidos: preço do produto no momento da compra
     */
    public function up(): void
    {
        Schema::table('localizacao', function (Blueprint $table) {
            $table->string('referencia')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('pedido', function (Blueprint $table) {
            $table->foreignIdFor(Localizacao::class)->nullable();
        });

        Schema::table('itens_pedidos', function (Blueprint $table) {
            $table->decimal('valor_unitario')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('itens_pedidos', function (Blueprint $table) {
            $table->dropColumn('valor_unitario');
        });

        Schema::table('pedido', function (Blueprint $table) {
            $table->dropColumn('localizacao_id');
        });

        Schema::table('localizacao', function (Blueprint $table) {
            $table->dropColumn(['referencia', 'latitude', 'longitude']);
        });
    }
};
