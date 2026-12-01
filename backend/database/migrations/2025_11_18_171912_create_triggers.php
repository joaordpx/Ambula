<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Regras de negócio mantidas no banco.
     *
     * O corpo BEGIN ... END; abaixo é aceito tanto pelo MySQL/MariaDB
     * (via DB::unprepared, sem precisar de DELIMITER) quanto pelo SQLite.
     * Em outros drivers os triggers não são criados.
     */
    private const DRIVERS_SUPORTADOS = ['mysql', 'mariadb', 'sqlite'];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), self::DRIVERS_SUPORTADOS, true)) {
            return;
        }

        // Desconta do estoque da loja ao inserir um item de pedido
        DB::unprepared('
            CREATE TRIGGER trg_itens_pedidos_after_insert
            AFTER INSERT ON itens_pedidos
            FOR EACH ROW
            BEGIN
                UPDATE estoque
                SET quantidade = quantidade - NEW.quantidade
                WHERE loja_id = (
                    SELECT loja_id
                    FROM pedido
                    WHERE id = NEW.pedido_id
                )
                AND produto_id = NEW.produto_id;
            END;
        ');

        // Recalcula a nota média da loja ao inserir uma avaliação
        DB::unprepared('
            CREATE TRIGGER trg_avaliacao_after_insert
            AFTER INSERT ON avaliacao
            FOR EACH ROW
            BEGIN
                UPDATE loja
                SET avaliacao = (
                    SELECT AVG(nota) FROM avaliacao WHERE loja_id = NEW.loja_id
                )
                WHERE id = NEW.loja_id;
            END;
        ');

        // Recalcula a nota média da loja ao atualizar uma avaliação
        DB::unprepared('
            CREATE TRIGGER trg_avaliacao_after_update
            AFTER UPDATE ON avaliacao
            FOR EACH ROW
            BEGIN
                UPDATE loja
                SET avaliacao = (
                    SELECT AVG(nota) FROM avaliacao WHERE loja_id = NEW.loja_id
                )
                WHERE id = NEW.loja_id;
            END;
        ');
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), self::DRIVERS_SUPORTADOS, true)) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_itens_pedidos_after_insert;');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_avaliacao_after_insert;');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_avaliacao_after_update;');
    }
};
