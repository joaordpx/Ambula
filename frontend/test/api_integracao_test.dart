// Teste de integração: roda os services do app contra a API de verdade.
// Só roda com a API no ar e o banco recém-semeado:
//   cd backend && php artisan migrate:fresh --seed && php artisan serve
//   cd frontend && flutter test --dart-define=API_BASE_URL=http://127.0.0.1:8000/api
// Sem o --dart-define ele é pulado.
import 'package:flutter_test/flutter_test.dart';
import 'package:frontend/models/pedido.dart';
import 'package:frontend/services/auth_service.dart';
import 'package:frontend/services/carrinho_service.dart';
import 'package:frontend/services/categoria_produto_service.dart';
import 'package:frontend/services/disponiveis_agora_service.dart';
import 'package:frontend/services/local_entrega_service.dart';
import 'package:frontend/services/loja_service.dart';
import 'package:frontend/services/lojas_populares_service.dart';
import 'package:frontend/services/mais_amados_service.dart';
import 'package:frontend/services/pedido_service.dart';
import 'package:frontend/services/search_discovery_service.dart';
import 'package:frontend/services/search_service.dart';

void main() {
  test(
    'fluxo comprador e vendedor contra a API',
    skip: !const bool.hasEnvironment('API_BASE_URL'),
    () async {
      // comprador
      final login = await AuthService.login(
        email: 'comprador@ambula.test',
        password: 'ambula123',
      );
      expect(login['token'], isNotNull);

      final categorias = await CategoriaProdutoService.fetchCategorias();
      expect(categorias.length, 6);

      final disponiveis = await DisponiveisAgoraService.fetchDisponiveisAgora();
      expect(disponiveis, isNotEmpty);
      expect(disponiveis.first['ambulante']['foto'], isA<String>());

      final populares = await LojasPopularesService.fetchLojasPopulares();
      expect(populares.first['nome'], isNotEmpty);

      final amados = await MaisAmadosService.fetchMaisAmados();
      expect(amados, isNotEmpty);

      final busca = await SearchService.search('coxinha');
      expect(busca.produtos.first.lojaNome, 'Nena Snacks');

      final descoberta = await SearchDiscoveryService.loadDiscoveryData();
      expect(descoberta.lojasMaisBemAvaliadas, isNotEmpty);

      final locais = await LocalEntregaService.listarLocais();
      expect(locais.first.latitude, isNot(0));

      final lojaId = busca.produtos.first.lojaId;
      final detalhe = await LojaService().getDetalhesLoja(lojaId);
      expect(detalhe.loja.disponivelAgora, isTrue);
      final coxinha = detalhe.produtos.firstWhere(
        (p) => p.nome.contains('Coxinha'),
      );
      final estoqueAntes = coxinha.quantidadeEstoque!;

      CarrinhoService.clear();
      CarrinhoService.state.lojaId = lojaId;
      CarrinhoService.state.lojaNome = detalhe.loja.nome;
      CarrinhoService.state.itens.add(
        CartItem(
          produtoId: coxinha.id,
          nome: coxinha.nome,
          preco: coxinha.preco,
          quantidade: 2,
        ),
      );
      final pedido = await PedidoService.criarPedidoFromCart(
        localEntrega: locais.first,
      );
      expect(pedido.status, PedidoStatus.novo);
      expect(pedido.total, closeTo(coxinha.preco * 2, 0.001));
      expect(pedido.localEntregaDescricao, locais.first.nome);

      await PedidoService.carregarPedidosComprador();
      expect(
        PedidoService.pedidosEmAndamento.any((p) => p.id == pedido.id),
        isTrue,
      );

      final depois = await LojaService().getDetalhesLoja(lojaId);
      expect(
        depois.produtos.firstWhere((p) => p.id == coxinha.id).quantidadeEstoque,
        estoqueAntes - 2,
      );
      await AuthService.logout();

      // vendedor
      final loginVendedor = await AuthService.login(
        email: 'vendedor@ambula.test',
        password: 'ambula123',
      );
      LojaService.definirLojaAtual(
        Map<String, dynamic>.from(loginVendedor['user']['loja']),
      );
      expect(LojaService.lojaAtual!.id, lojaId);

      await PedidoService.carregarPedidosDaLoja(lojaId);
      expect(
        PedidoService.pedidosNovosDaLoja(lojaId).any((p) => p.id == pedido.id),
        isTrue,
      );

      await PedidoService.moverParaEmPreparo(pedido.id);
      expect(
        PedidoService.pedidosEmPreparoDaLoja(
          lojaId,
        ).any((p) => p.id == pedido.id),
        isTrue,
      );

      final novo = await LojaService().criarProduto(
        lojaId: lojaId,
        nome: 'Teste smoke',
        descricao: '',
        preco: 1.5,
        categoriaId: categorias.first.id,
        quantidade: 3,
      );
      final editado = await LojaService().atualizarProduto(
        lojaId: lojaId,
        produtoId: novo.id,
        nome: 'Teste smoke 2',
        descricao: 'x',
        preco: 2,
        categoriaId: categorias.first.id,
        quantidade: 7,
      );
      expect(editado.quantidadeEstoque, 7);
      expect(editado.preco, 2);
      await LojaService().removerProduto(lojaId: lojaId, produtoId: novo.id);

      final fechada = await LojaService().atualizarDisponibilidade(
        lojaId: lojaId,
        aberta: false,
      );
      expect(fechada.disponivelAgora, isFalse);
      await LojaService().atualizarDisponibilidade(
        lojaId: lojaId,
        aberta: true,
      );

      // outra loja: a API recusa
      await expectLater(
        LojaService().atualizarDadosLoja(lojaId: lojaId + 1, nome: 'x'),
        throwsA(
          predicate(
            (e) =>
                e.toString().contains('permissão') ||
                e.toString().contains('authorized'),
          ),
        ),
      );

      await AuthService.logout();
    },
  );
}
