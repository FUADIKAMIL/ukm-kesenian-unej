import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../services/storage_service.dart';
import '../widgets/custom_button.dart';
import '../widgets/custom_textfield.dart';

class AddProductPage extends StatefulWidget {
  const AddProductPage({super.key});

  @override
  State<AddProductPage> createState() =>
      _AddProductPageState();
}

class _AddProductPageState extends State<AddProductPage> {
  final TextEditingController nameController =
  TextEditingController();

  final TextEditingController priceController =
  TextEditingController();

  final TextEditingController descriptionController =
  TextEditingController();

  final ApiService apiService = ApiService();
  final StorageService storageService = StorageService();

  bool isLoading = false;

  Future<void> saveProduct() async {
    setState(() {
      isLoading = true;
    });

    String? token = await storageService.getToken();

    if (token != null) {
      bool success = await apiService.addProduct(
        token,
        nameController.text,
        int.parse(priceController.text),
        descriptionController.text,
      );

      if (!mounted) return;

      if (success) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Produk berhasil ditambah'),
          ),
        );

        Navigator.pop(context);
      }
    }

    setState(() {
      isLoading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Tambah Produk'),
      ),
      body: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          children: [
            CustomTextField(
              controller: nameController,
              hint: 'Nama Produk',
            ),
            const SizedBox(height: 20),
            CustomTextField(
              controller: priceController,
              hint: 'Harga',
              keyboardType: TextInputType.number,
            ),
            const SizedBox(height: 20),
            CustomTextField(
              controller: descriptionController,
              hint: 'Deskripsi',
            ),
            const SizedBox(height: 30),
            isLoading
                ? const CircularProgressIndicator()
                : CustomButton(
              title: 'Simpan',
              onPressed: saveProduct,
            ),
          ],
        ),
      ),
    );
  }
}