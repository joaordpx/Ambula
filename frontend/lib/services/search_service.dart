import 'dart:async';
import 'package:frontend/models/search_models.dart';
import 'package:frontend/services/api_client.dart';

/// service responsável pela busca de produtos e lojas.
class SearchService {
  /// GET /api/produtos?busca= e GET /api/lojas?busca= em paralelo.
  static Future<ResultadoBusca> search(String query) async {
    final termo = query.trim();

    final respostas = await Future.wait([
      ApiClient.get('/produtos', query: {'busca': termo}),
      ApiClient.get('/lojas', query: {'busca': termo}),
    ]);

    final produtos = ApiClient.lista(respostas[0]).map((p) {
      final loja = Map<String, dynamic>.from(p['loja'] ?? {});
      return Produto(
        id: p['id'] as int,
        lojaId: p['loja_id'] as int,
        nome: (p['nome'] ?? '').toString(),
        valor: (p['valor'] as num?)?.toDouble() ?? 0,
        lojaNome: (loja['nome'] ?? '').toString(),
        lojaAvaliacao: (loja['avaliacao'] as num?)?.toDouble() ?? 0,
        imagem: p['imagem'] as String?,
      );
    }).toList();

    final lojas = ApiClient.lista(respostas[1]).map(lojaDaApi).toList();

    return ResultadoBusca(produtos: produtos, lojas: lojas);
  }

  /// Converte o LojaResource no modelo de loja da busca.
  static Loja lojaDaApi(Map<String, dynamic> json) {
    return Loja(
      id: json['id'] as int,
      nome: (json['nome'] ?? '').toString(),
      categoria: (json['local_atuacao'] ?? '').toString(),
      status: json['status'] == 'aberta'
          ? 'Disponível agora'
          : 'Fechado no momento',
      descricao: (json['descricao'] ?? '').toString(),
      avaliacao: (json['avaliacao'] as num?)?.toDouble() ?? 0,
      imagem: json['header'] as String?,
    );
  }
}
