import 'package:flutter/material.dart';
import '../models/product_model.dart';
import '../services/api_service.dart';
import '../services/storage_service.dart';
import '../widgets/product_card.dart';
import 'add_product_page.dart';
import 'login_page.dart';
import 'submit_page.dart';

class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() =>
      _HomePageState();
}

class _HomePageState extends State<HomePage> {

  final ApiService apiService =
  ApiService();

  final StorageService storageService =
  StorageService();

  List<ProductModel> products = [];

  bool isLoading = true;

  @override
  void initState() {
    super.initState();
    loadProducts();
  }

  Future<void> loadProducts() async {

    String? token =
    await storageService.getToken();

    if (token != null) {

      products =
      await apiService.getProducts(
        token,
      );
    }

    setState(() {
      isLoading = false;
    });
  }

  Future<void> logout() async {

    await storageService.deleteToken();

    if (!mounted) return;

    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (_) =>
        const LoginPage(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {

    return Scaffold(

      appBar: AppBar(
        title: const Text(
          'Daftar Produk',
        ),

        actions: [

          IconButton(
            onPressed: logout,
            icon: const Icon(
              Icons.logout,
            ),
          ),

        ],
      ),

      body: isLoading

          ? const Center(
        child:
        CircularProgressIndicator(),
      )

          : RefreshIndicator(

        onRefresh: loadProducts,

        child: ListView(
          padding:
          const EdgeInsets.all(16),

          children: [

            ...products.map(

                  (e) => ProductCard(

                product: e,

                onDelete: () async {

                  String? token =
                  await storageService
                      .getToken();

                  if (token == null) return;

                  bool success =
                  await apiService
                      .deleteProduct(
                    token,
                    e.id,
                  );

                  if (success) {

                    loadProducts();

                    if (!mounted) return;

                    ScaffoldMessenger.of(
                      context,
                    ).showSnackBar(

                      const SnackBar(
                        content: Text(
                          'Produk berhasil dihapus',
                        ),
                      ),

                    );
                  }
                },
              ),
            ),
          ],
        ),
      ),

      floatingActionButton: Column(

        mainAxisAlignment:
        MainAxisAlignment.end,

        children: [

          FloatingActionButton(

            heroTag: 'add',

            onPressed: () {

              Navigator.push(
                context,

                MaterialPageRoute(
                  builder: (_) =>
                  const AddProductPage(),
                ),

              ).then(
                    (_) => loadProducts(),
              );
            },

            child: const Icon(
              Icons.add,
            ),
          ),

          const SizedBox(height: 16),

          FloatingActionButton(

            heroTag: 'submit',

            onPressed: () {

              Navigator.push(
                context,

                MaterialPageRoute(
                  builder: (_) =>
                  const SubmitPage(),
                ),
              );
            },

            child: const Icon(
              Icons.send,
            ),
          ),
        ],
      ),
    );
  }
}