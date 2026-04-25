import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'api/api_client.dart';
import 'screens/login_screen.dart';

final apiClientProvider = FutureProvider<ApiClient>((ref) => ApiClient.create());

void main() {
  runApp(const ProviderScope(child: SchoolSphereApp()));
}

class SchoolSphereApp extends StatelessWidget {
  const SchoolSphereApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'School Sphere',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorSchemeSeed: const Color(0xFF4F46E5),
        fontFamily: 'HindSiliguri',
      ),
      home: const LoginScreen(),
    );
  }
}
