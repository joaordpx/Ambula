class Produto {
  final int id;
  final int lojaId;
  final String nome;
  final String descricao;
  final double preco;
  final String? imagem;
  final String? categoria;
  final int? categoriaId;

  /// Quantidade disponível no estoque da loja (vem da API)
  final int? quantidadeEstoque;

  Produto({
    required this.id,
    required this.lojaId,
    required this.nome,
    this.categoria,
    required this.descricao,
    required this.preco,
    this.imagem,
    this.categoriaId,
    this.quantidadeEstoque,
  });

  factory Produto.fromJson(Map<String, dynamic> json) {
    return Produto(
      id: json['id'],
      lojaId: json['loja_id'] as int,
      nome: json['nome'],
      descricao: json['descricao'] ?? '',
      preco: (json['preco'] ?? 0).toDouble(),
      imagem: json['imagem'] ?? '',
      categoria: json['categoria'] as String?,
      categoriaId: json['categoria_id'] as int?,
      quantidadeEstoque: json['quantidade_estoque'] as int?,
    );
  }
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'loja_id': lojaId,
      'nome': nome,
      'descricao': descricao,
      'preco': preco,
      'imagem': imagem,
      'categoria': categoria,
      'categoria_id': categoriaId,
      'quantidade_estoque': quantidadeEstoque,
    };
  }
}
