import 'dart:async';
import 'package:frontend/models/loja.dart';
import 'package:frontend/models/produto.dart';
import 'package:frontend/models/loja_detalhe.dart';
import 'package:frontend/services/api_client.dart';

class LojaService {
  LojaService();

  /// Loja do usuário logado (preenchida no login, no /minha-loja ou ao criar).
  static Loja? _lojaAtual;

  /// Getter simples para outras telas (perfil, etc.)
  static Loja? get lojaAtual => _lojaAtual;

  /// Indica se o usuário já possui loja criada
  static bool get hasLoja => _lojaAtual != null;

  /// Guarda a loja que veio no login/me (ou limpa no logout).
  static void definirLojaAtual(Map<String, dynamic>? json) {
    _lojaAtual = json == null ? null : Loja.fromJson(_comStatus(json));
  }

  /// POST /api/lojas: cria a loja do usuário logado (usado na CriarLojaView)
  static Future<Loja> criarLoja({
    required String nome,
    required String descricao,
  }) async {
    final data = await ApiClient.post('/lojas', {
      'nome': nome,
      'descricao': descricao,
    });

    _lojaAtual = Loja.fromJson(Map<String, dynamic>.from(data));
    return _lojaAtual!;
  }

  /// GET /api/lojas/{id}: loja com o cardápio. Usado na tela de detalhes
  /// da loja (comprador) e também no painel/config do vendedor.
  Future<LojaDetalhe> getDetalhesLoja(int lojaId) async {
    final data = Map<String, dynamic>.from(
      await ApiClient.get('/lojas/$lojaId'),
    );
    return _detalhe(data);
  }

  /// GET /api/minha-loja: loja do usuário logado (sem cardápio)
  Future<Loja> getMinhaLoja() async {
    final data = Map<String, dynamic>.from(await ApiClient.get('/minha-loja'));
    _lojaAtual = Loja.fromJson(data);
    return _lojaAtual!;
  }

  /// Abre/fecha a loja para pedidos
  Future<Loja> atualizarDisponibilidade({
    required int lojaId,
    required bool aberta,
  }) {
    return _atualizar(lojaId, {'aberta': aberta});
  }

  /// Atualiza nome e/ou descrição da loja
  Future<Loja> atualizarDadosLoja({
    required int lojaId,
    String? nome,
    String? descricao,
    bool? aberta,
  }) {
    return _atualizar(lojaId, {
      if (nome != null) 'nome': nome,
      if (descricao != null) 'descricao': descricao,
      if (aberta != null) 'aberta': aberta,
    });
  }

  // ================== CARDÁPIO ==================

  /// POST /api/lojas/{id}/produtos
  Future<Produto> criarProduto({
    required int lojaId,
    required String nome,
    required String descricao,
    required double preco,
    required int categoriaId,
    required int quantidade,
  }) async {
    final data = await ApiClient.post('/lojas/$lojaId/produtos', {
      'nome': nome,
      'descricao': descricao,
      'valor': preco,
      'categoria_produto_id': categoriaId,
      'quantidade': quantidade,
    });
    return Produto.fromJson(Map<String, dynamic>.from(data));
  }

  /// PATCH /api/lojas/{id}/produtos/{produto} e, se vier, o estoque
  Future<Produto> atualizarProduto({
    required int lojaId,
    required int produtoId,
    required String nome,
    required String descricao,
    required double preco,
    required int categoriaId,
    int? quantidade,
  }) async {
    dynamic data = await ApiClient.patch('/lojas/$lojaId/produtos/$produtoId', {
      'nome': nome,
      'descricao': descricao,
      'valor': preco,
      'categoria_produto_id': categoriaId,
    });

    if (quantidade != null) {
      data = await ApiClient.put('/lojas/$lojaId/produtos/$produtoId/estoque', {
        'quantidade': quantidade,
      });
    }

    return Produto.fromJson(Map<String, dynamic>.from(data));
  }

  /// DELETE /api/lojas/{id}/produtos/{produto}: tira do cardápio
  Future<void> removerProduto({required int lojaId, required int produtoId}) {
    return ApiClient.delete('/lojas/$lojaId/produtos/$produtoId');
  }

  Future<Loja> _atualizar(int lojaId, Map<String, dynamic> campos) async {
    final data = Map<String, dynamic>.from(
      await ApiClient.patch('/lojas/$lojaId', campos),
    );
    final loja = Loja.fromJson(data);
    if (_lojaAtual == null || _lojaAtual!.id == loja.id) {
      _lojaAtual = loja;
    }
    return loja;
  }

  static LojaDetalhe _detalhe(Map<String, dynamic> data) {
    final produtos = ApiClient.lista(
      data['produtos'],
    ).map(Produto.fromJson).toList();
    return LojaDetalhe(loja: Loja.fromJson(data), produtos: produtos);
  }

  /// A loja que vem dentro do usuário (login/me) é o model cru, com
  /// "status" booleano; a do LojaResource já vem como 'aberta'/'fechada'.
  static Map<String, dynamic> _comStatus(Map<String, dynamic> json) {
    final status = json['status'];
    if (status is bool || status is int) {
      return {
        ...json,
        'status': (status == true || status == 1) ? 'aberta' : 'fechada',
      };
    }
    return json;
  }
}
