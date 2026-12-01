import 'package:frontend/models/pedido.dart';
import 'package:frontend/services/api_client.dart';
import 'package:frontend/services/carrinho_service.dart';
import 'package:frontend/models/local_entrega.dart';

class PedidoService {
  /// Última lista carregada da API. As telas leem pelos getters abaixo
  /// depois de chamar [carregarPedidosComprador] ou [carregarPedidosDaLoja].
  static List<Pedido> _pedidos = [];

  // ================== CARREGAMENTO ==================

  /// GET /api/pedidos: pedidos do comprador logado.
  static Future<List<Pedido>> carregarPedidosComprador() async {
    final data = await ApiClient.get('/pedidos');
    _pedidos = ApiClient.lista(data).map(Pedido.fromJson).toList();
    return todos;
  }

  /// GET /api/lojas/{id}/pedidos: pedidos da loja do vendedor.
  static Future<List<Pedido>> carregarPedidosDaLoja(int lojaId) async {
    final data = await ApiClient.get('/lojas/$lojaId/pedidos');
    _pedidos = ApiClient.lista(data).map(Pedido.fromJson).toList();
    return todos;
  }

  // ================== GETTERS COMUNS (COMPRADOR) ==================

  /// Todos os pedidos carregados.
  static List<Pedido> get todos => List.unmodifiable(_pedidos);

  /// Para tela do **comprador** – “Pedidos em andamento”
  /// (tudo que ainda não foi entregue nem cancelado).
  static List<Pedido> get pedidosEmAndamento =>
      _pedidos.where((p) => p.isEmAndamentoComprador).toList();

  /// Para tela do **comprador** – “Histórico”
  /// (apenas pedidos entregues ou cancelados).
  static List<Pedido> get historico => _pedidos
      .where(
        (p) =>
            p.status == PedidoStatus.entregue ||
            p.status == PedidoStatus.cancelado,
      )
      .toList();

  // ================== GETTERS GENÉRICOS (KANBAN VENDEDOR) ==================

  /// Todos os pedidos com status "Novo"
  static List<Pedido> get pedidosNovos =>
      _pedidos.where((p) => p.status == PedidoStatus.novo).toList();

  /// Todos os pedidos com status "Em preparo"
  static List<Pedido> get pedidosEmPreparo =>
      _pedidos.where((p) => p.status == PedidoStatus.emPreparo).toList();

  /// Todos os pedidos com status "Pronto"
  static List<Pedido> get pedidosProntos =>
      _pedidos.where((p) => p.status == PedidoStatus.pronto).toList();

  /// Todos os pedidos com status "Entregue"
  static List<Pedido> get pedidosEntregues =>
      _pedidos.where((p) => p.status == PedidoStatus.entregue).toList();

  // ================== GETTERS PARA VENDEDOR (FILTRADOS POR LOJA) ==================

  /// Pedidos **novos** de uma loja específica – coluna "Novos" do kanban.
  static List<Pedido> pedidosNovosDaLoja(int lojaId) =>
      pedidosNovos.where((p) => p.lojaId == lojaId).toList();

  /// Pedidos **em preparo** de uma loja específica – coluna "Em preparo".
  static List<Pedido> pedidosEmPreparoDaLoja(int lojaId) =>
      pedidosEmPreparo.where((p) => p.lojaId == lojaId).toList();

  /// Pedidos **prontos** de uma loja específica – coluna "Prontos para retirada".
  static List<Pedido> pedidosProntosDaLoja(int lojaId) =>
      pedidosProntos.where((p) => p.lojaId == lojaId).toList();

  /// Pedidos **entregues** de uma loja específica.
  static List<Pedido> pedidosEntreguesDaLoja(int lojaId) =>
      pedidosEntregues.where((p) => p.lojaId == lojaId).toList();

  // ================== CRIAÇÃO ==================

  /// POST /api/pedidos a partir do carrinho atual. A API valida loja aberta
  /// e estoque, e o banco dá baixa no estoque.
  static Future<Pedido> criarPedidoFromCart({
    required LocalEntrega localEntrega,
    String? clienteNome,
    String? clienteTelefone,
  }) async {
    final carrinho = CarrinhoService.state;

    // segurança extra: não criar pedido sem loja ou sem itens
    if (carrinho.isEmpty || carrinho.lojaId == null) {
      throw Exception('Carrinho vazio ou loja não definida.');
    }

    final data = await ApiClient.post('/pedidos', {
      'loja_id': carrinho.lojaId,
      'localizacao_id': localEntrega.id,
      'itens': carrinho.itens
          .map(
            (item) => {
              'produto_id': item.produtoId,
              'quantidade': item.quantidade,
            },
          )
          .toList(),
    });

    final pedido = Pedido.fromJson(Map<String, dynamic>.from(data));
    _pedidos.insert(0, pedido);
    return pedido;
  }

  // ================== ATUALIZAÇÃO DE STATUS (PAINEL VENDEDOR) ==================

  /// PATCH /api/pedidos/{id}/status e atualiza a lista em memória.
  static Future<void> atualizarStatus(
    int pedidoId,
    PedidoStatus novoStatus,
  ) async {
    final data = await ApiClient.patch('/pedidos/$pedidoId/status', {
      'status': novoStatus.slug,
    });

    final atualizado = Pedido.fromJson(Map<String, dynamic>.from(data));
    final index = _pedidos.indexWhere((p) => p.id == pedidoId);
    if (index != -1) {
      _pedidos[index] = atualizado;
    }
  }

  /// Botão "Iniciar preparo" na coluna "Novos".
  static Future<void> moverParaEmPreparo(int pedidoId) =>
      atualizarStatus(pedidoId, PedidoStatus.emPreparo);

  /// Botão "Marcar como pronto" na coluna "Em preparo".
  static Future<void> moverParaPronto(int pedidoId) =>
      atualizarStatus(pedidoId, PedidoStatus.pronto);

  /// Botão "Marcar como entregue" na coluna "Prontos".
  static Future<void> moverParaEntregue(int pedidoId) =>
      atualizarStatus(pedidoId, PedidoStatus.entregue);

  /// Botão "Cancelar" (o estoque volta para a loja).
  static Future<void> cancelarPedido(int pedidoId) =>
      atualizarStatus(pedidoId, PedidoStatus.cancelado);

  /// Limpa a lista em memória (logout).
  static void limpar() => _pedidos = [];
}
