import 'package:frontend/common/imagem_padrao.dart';
import 'package:frontend/services/api_client.dart';

class DisponiveisAgoraService {
  /// GET /api/produtos?aberta=1: produtos de lojas abertas agora.
  static Future<List<Map<String, dynamic>>> fetchDisponiveisAgora() async {
    final data = await ApiClient.get('/produtos', query: {'aberta': 1});

    return ApiClient.lista(data).take(10).map((produto) {
      final loja = Map<String, dynamic>.from(produto['loja'] ?? {});
      return <String, dynamic>{
        'id': produto['id'],
        'loja_id': produto['loja_id'],
        'nome': produto['nome'],
        'imagem': ImagemPadrao.produto(produto['imagem'], produto['id']),
        'ambulante': {
          'nome': loja['nome'] ?? '',
          'foto': ImagemPadrao.loja(loja['header'], loja['id']),
        },
        'status_loja': loja['aberta'] == true ? 'aberto' : 'fechado',
      };
    }).toList();
  }
}
