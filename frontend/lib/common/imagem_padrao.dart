/// Imagens de exemplo para produtos e lojas que ainda não têm foto cadastrada.
class ImagemPadrao {
  ImagemPadrao._();

  static String produto(dynamic url, dynamic id) =>
      _ouPadrao(url, 'https://picsum.photos/seed/ambula-produto-$id/400/300');

  static String loja(dynamic url, dynamic id) =>
      _ouPadrao(url, 'https://i.pravatar.cc/150?u=ambula-loja-$id');

  static String _ouPadrao(dynamic url, String padrao) {
    final texto = url?.toString() ?? '';
    return texto.isEmpty ? padrao : texto;
  }
}
