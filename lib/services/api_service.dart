import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/product_model.dart';
import '../utils/constants.dart';

class ApiService {
  Future<String?> login(
      String username,
      String password,
      ) async {
    final url = Uri.parse('$baseUrl/api/auth/login');

    final response = await http.post(
      url,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: jsonEncode({
        'username': username,
        'password': password,
      }),
    );

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return data['data']['token'];
    }

    return null;
  }

  Future<List<ProductModel>> getProducts(
      String token,
      ) async {
    final url = Uri.parse('$baseUrl/api/products');

    final response = await http.get(
      url,
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);

      final List products = data['data']['products'];

      return products
          .map((e) => ProductModel.fromJson(e))
          .toList();
    }

    return [];
  }

  Future<bool> addProduct(
      String token,
      String name,
      int price,
      String description,
      ) async {
    final url = Uri.parse('$baseUrl/api/products');

    final response = await http.post(
      url,
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: jsonEncode({
        'name': name,
        'price': price,
        'description': description,
      }),
    );

    return response.statusCode == 200 ||
        response.statusCode == 201;
  }

  Future<bool> deleteProduct(
      String token,
      int id,
      ) async {

    final url = Uri.parse(
      '$baseUrl/api/products/$id',
    );

    final response = await http.delete(
      url,
      headers: {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      },
    );

    print(response.body);

    return response.statusCode == 200;
  }

  Future<bool> submitTask(
      String token,
      String name,
      int price,
      String description,
      String githubUrl,
      ) async {
    final url = Uri.parse(
      '$baseUrl/api/products/submit',
    );

    final response = await http.post(
      url,
      headers: {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: jsonEncode({
        'name': name,
        'price': price,
        'description': description,
        'github_url': githubUrl,
      }),
    );

    return response.statusCode == 200 ||
        response.statusCode == 201;
  }
}