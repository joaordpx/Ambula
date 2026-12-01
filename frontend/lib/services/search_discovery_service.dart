import 'dart:async';
import 'package:frontend/models/search_models.dart';
import 'package:frontend/services/api_client.dart';
import 'package:frontend/services/search_service.dart';

/// Service responsável pelos dados do modo "descoberta"
/// (categorias + lojas mais bem avaliadas).
class SearchDiscoveryService {
  static Future<DadosDescoberta> loadDiscoveryData() async {
    final respostas = await Future.wait([
      ApiClient.get('/categorias'),
      ApiClient.get('/lojas', query: {'ordem': 'avaliacao'}),
    ]);

    final categorias = ApiClient.lista(respostas[0])
        .map(
          (c) => CategoriaProduto(
            id: c['id'] as int?,
            descricao: (c['descricao'] ?? '').toString(),
            imagem: c['imagem'] as String?,
          ),
        )
        .toList();

    final lojas = ApiClient.lista(
      respostas[1],
    ).take(5).map(SearchService.lojaDaApi).toList();

    return DadosDescoberta(
      categorias: categorias,
      lojasMaisBemAvaliadas: lojas,
    );
  }
}
