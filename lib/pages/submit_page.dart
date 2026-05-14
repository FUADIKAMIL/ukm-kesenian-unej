import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../services/storage_service.dart';
import '../widgets/custom_button.dart';
import '../widgets/custom_textfield.dart';

class SubmitPage extends StatefulWidget {
  const SubmitPage({super.key});

  @override
  State<SubmitPage> createState() => _SubmitPageState();
}

class _SubmitPageState extends State<SubmitPage> {
  final TextEditingController nameController =
  TextEditingController();

  final TextEditingController priceController =
  TextEditingController();

  final TextEditingController descriptionController =
  TextEditingController();

  final TextEditingController githubController =
  TextEditingController();

  final ApiService apiService = ApiService();
  final StorageService storageService = StorageService();

  bool isLoading = false;

  Future<void> submitTask() async {
    setState(() {
      isLoading = true;
    });

    String? token = await storageService.getToken();

    if (token != null) {
      bool success = await apiService.submitTask(
        token,
        nameController.text,
        int.parse(priceController.text),
        descriptionController.text,
        githubController.text,
      );

      if (!mounted) return;

      if (success) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Tugas berhasil dikirim'),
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
        title: const Text('Submit Tugas'),
      ),
      body: SingleChildScrollView(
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
            const SizedBox(height: 20),
            CustomTextField(
              controller: githubController,
              hint: 'Github URL',
            ),
            const SizedBox(height: 30),
            isLoading
                ? const CircularProgressIndicator()
                : CustomButton(
              title: 'Submit',
              onPressed: submitTask,
            ),
          ],
        ),
      ),
    );
  }
}