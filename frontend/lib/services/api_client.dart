import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'auth_service.dart';

/// Erro devolvido pela API, já com uma mensagem pronta para a tela.
class ApiException implements Exception {
  final int statusCode;
  final String message;

  ApiException(this.statusCode, this.message);

  @override
  String toString() => message;
}

/// Chamadas autenticadas à API: põe o token do Sanctum, codifica o corpo em
/// JSON e devolve o campo "data" das respostas (padrão dos Resources do Laravel).
class ApiClient {
  ApiClient._();

  static Map<String, String> get _headers {
    final token = AuthService.token;
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  static Uri _uri(String path, [Map<String, dynamic>? query]) {
    final base = Uri.parse('${ApiConfig.baseUrl}$path');
    if (query == null || query.isEmpty) return base;
    return base.replace(
      queryParameters: query.map((k, v) => MapEntry(k, v.toString())),
    );
  }

  static Future<dynamic> get(String path, {Map<String, dynamic>? query}) async {
    final response = await http.get(_uri(path, query), headers: _headers);
    return _tratar(response);
  }

  static Future<dynamic> post(String path, [Map<String, dynamic>? body]) async {
    final response = await http.post(
      _uri(path),
      headers: _headers,
      body: jsonEncode(body ?? {}),
    );
    return _tratar(response);
  }

  static Future<dynamic> put(String path, Map<String, dynamic> body) async {
    final response = await http.put(
      _uri(path),
      headers: _headers,
      body: jsonEncode(body),
    );
    return _tratar(response);
  }

  static Future<dynamic> patch(String path, Map<String, dynamic> body) async {
    final response = await http.patch(
      _uri(path),
      headers: _headers,
      body: jsonEncode(body),
    );
    return _tratar(response);
  }

  static Future<void> delete(String path) async {
    final response = await http.delete(_uri(path), headers: _headers);
    _tratar(response);
  }

  /// Lista de objetos do campo "data".
  static List<Map<String, dynamic>> lista(dynamic data) {
    if (data is! List) return const [];
    return data.whereType<Map>().map(Map<String, dynamic>.from).toList();
  }

  static dynamic _tratar(http.Response response) {
    final dynamic body = response.body.isEmpty
        ? null
        : _decodificar(response.body);

    if (response.statusCode >= 200 && response.statusCode < 300) {
      if (body is Map<String, dynamic> && body.containsKey('data')) {
        return body['data'];
      }
      return body;
    }

    throw ApiException(response.statusCode, _mensagemDeErro(response, body));
  }

  static dynamic _decodificar(String texto) {
    try {
      return jsonDecode(texto);
    } catch (_) {
      return null;
    }
  }

  /// Usa a primeira mensagem de validação (422) ou o "message" da resposta.
  static String _mensagemDeErro(http.Response response, dynamic body) {
    if (body is Map) {
      final errors = body['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final primeiro = errors.values.first;
        if (primeiro is List && primeiro.isNotEmpty) {
          return primeiro.first.toString();
        }
      }
      if (body['message'] != null) {
        return body['message'].toString();
      }
    }

    switch (response.statusCode) {
      case 401:
        return 'Sessão expirada. Faça login novamente.';
      case 403:
        return 'Você não tem permissão para essa ação.';
      case 404:
        return 'Não encontrado.';
      default:
        return 'Erro na comunicação com o servidor (${response.statusCode}).';
    }
  }
}
