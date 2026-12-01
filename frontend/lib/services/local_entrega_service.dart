import 'package:frontend/models/local_entrega.dart';
import 'package:frontend/services/api_client.dart';

class LocalEntregaService {
  /// Última lista carregada, para buscar um local pelo id sem nova requisição.
  static List<LocalEntrega> _locais = [];

  /// GET /api/localizacoes
  static Future<List<LocalEntrega>> listarLocais() async {
    final data = await ApiClient.get('/localizacoes');
    _locais = ApiClient.lista(data).map(LocalEntrega.fromJson).toList();
    return _locais;
  }

  /// Busca um local específico pelo ID (útil na tela de resumo do pedido).
  static LocalEntrega? getById(int id) {
    for (final local in _locais) {
      if (local.id == id) return local;
    }
    return null;
  }
}
