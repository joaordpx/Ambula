import 'package:frontend/models/categoria_produto.dart';
import 'package:frontend/services/api_client.dart';

class CategoriaProdutoService {
  /// GET /api/categorias
  static Future<List<CategoriaProduto>> fetchCategorias() async {
    final data = await ApiClient.get('/categorias');
    return ApiClient.lista(data).map(CategoriaProduto.fromJson).toList();
  }
}
