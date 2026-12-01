import 'package:frontend/services/api_client.dart';

class MaisAmadosService {
  /// GET /api/produtos/mais-amados: produtos mais pedidos.
  static Future<List<Map<String, dynamic>>> fetchMaisAmados() async {
    final data = await ApiClient.get('/produtos/mais-amados');

    return ApiClient.lista(data).map((produto) {
      final loja = Map<String, dynamic>.from(produto['loja'] ?? {});
      return <String, dynamic>{
        'id': produto['id'],
        'lojaId': produto['loja_id'],
        'nomeProduto': produto['nome'],
        'nomeAmbulante': loja['nome'] ?? '',
        'lojaAberta': loja['aberta'] == true,
      };
    }).toList();
  }
}
