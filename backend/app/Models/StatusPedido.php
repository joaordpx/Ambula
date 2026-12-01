<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class StatusPedido extends Model
{
    use HasFactory;

    public const NOVO = 'novo';
    public const EM_PREPARO = 'em_preparo';
    public const PRONTO = 'pronto';
    public const ENTREGUE = 'entregue';
    public const CANCELADO = 'cancelado';

    /**
     * Para cada etapa, as etapas para onde o pedido pode ir.
     */
    public const TRANSICOES = [
        self::NOVO => [self::EM_PREPARO, self::CANCELADO],
        self::EM_PREPARO => [self::PRONTO, self::CANCELADO],
        self::PRONTO => [self::ENTREGUE],
        self::ENTREGUE => [],
        self::CANCELADO => [],
    ];

    protected $table = 'status_pedido';

    protected $fillable = [
        'descricao',
    ];

    protected $appends = ['slug'];

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    /**
     * "Em preparo" -> "em_preparo"
     */
    public function getSlugAttribute(): string
    {
        return Str::slug($this->descricao, '_');
    }

    public static function porSlug(string $slug): self
    {
        return static::all()->firstOrFail(fn (self $status) => $status->slug === $slug);
    }

    public function podeIrPara(string $slug): bool
    {
        return in_array($slug, self::TRANSICOES[$this->slug] ?? [], true);
    }
}
