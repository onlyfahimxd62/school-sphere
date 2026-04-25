import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/student_api.dart';
import '../main.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final clientAsync = ref.watch(apiClientProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Home')),
      body: clientAsync.when(
        data: (client) {
          final api = StudentApi(client);
          return FutureBuilder<List<dynamic>>(
            future: api.notices(),
            builder: (context, snap) {
              if (!snap.hasData) return const Center(child: CircularProgressIndicator());
              final notices = snap.data!;
              if (notices.isEmpty) return const Center(child: Text('No notices yet.'));
              return ListView.separated(
                separatorBuilder: (_, __) => const Divider(height: 1),
                itemCount: notices.length,
                itemBuilder: (_, i) {
                  final n = notices[i] as Map<String, dynamic>;
                  return ListTile(
                    title: Text(n['title']?.toString() ?? ''),
                    subtitle: Text(n['published_at']?.toString() ?? ''),
                  );
                },
              );
            },
          );
        },
        error: (e, _) => Center(child: Text('Error: $e')),
        loading: () => const Center(child: CircularProgressIndicator()),
      ),
    );
  }
}
