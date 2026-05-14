class Validators {
  static String? required(String? value) {
    if (value == null || value.isEmpty) {
      return 'Field wajib diisi';
    }

    return null;
  }
}