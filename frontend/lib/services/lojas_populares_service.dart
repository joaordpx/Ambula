import 'package:frontend/services/api_client.dart';

class LojasPopularesService {
  /// GET /api/lojas?ordem=avaliacao: lojas ordenadas pela nota média.
  static Future<List<Map<String, dynamic>>> fetchLojasPopulares() async {
    final data = await ApiClient.get('/lojas', query: {'ordem': 'avaliacao'});

    return ApiClient.lista(data)
        .map(
          (loja) => <String, dynamic>{
            'id': loja['id'],
            'nome': loja['nome'],
            'avaliacao': loja['avaliacao'],
            'header': loja['header'],
          },
        )
        .toList();
  }
}
