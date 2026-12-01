class LocalEntrega {
  final int id;
  final String nome;
  final String? descricao;
  final double latitude;
  final double longitude;

  const LocalEntrega({
    required this.id,
    required this.nome,
    this.descricao,
    required this.latitude,
    required this.longitude,
  });

  /// Formato de GET /api/localizacoes
  factory LocalEntrega.fromJson(Map<String, dynamic> json) {
    return LocalEntrega(
      id: json['id'] as int,
      nome: (json['descricao'] ?? '').toString(),
      descricao: json['referencia'] as String?,
      latitude: (json['latitude'] as num?)?.toDouble() ?? 0,
      longitude: (json['longitude'] as num?)?.toDouble() ?? 0,
    );
  }
}
