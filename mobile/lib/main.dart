import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';

import 'services/api_service.dart';

void main() {
  runApp(const MdmsApp());
}

class MdmsApp extends StatelessWidget {
  const MdmsApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'MDMS',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF14213D),
          secondary: const Color(0xFFFCA311),
        ),
      ),
      home: const LoginPage(),
    );
  }
}

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final ApiService api = ApiService();
  final TextEditingController email = TextEditingController();
  final TextEditingController password = TextEditingController();
  bool loading = false;
  String? error;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    if (await api.getToken() == null) return;
    try {
      final data = await api.me();
      if (!mounted) return;
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(builder: (_) => RolePage(
          role: data['user']['role'] as String,
          name: data['user']['full_name'] as String,
        )),
      );
    } catch (_) {
      await api.clearToken();
    }
  }

  Future<void> _login() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final data = await api.login(email.text.trim(), password.text);
      if (!mounted) return;
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(builder: (_) => RolePage(
          role: data['user']['role'] as String,
          name: data['user']['full_name'] as String,
        )),
      );
    } catch (exception) {
      setState(() => error = exception.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('MDMS Sign in')),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 420),
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.delivery_dining, size: 72, color: Color(0xFFFCA311)),
                const SizedBox(height: 18),
                TextField(
                  controller: email,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(
                    labelText: 'Email',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: password,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Password',
                    border: OutlineInputBorder(),
                  ),
                ),
                if (error != null) ...[
                  const SizedBox(height: 12),
                  Text(error!, style: const TextStyle(color: Colors.red)),
                ],
                const SizedBox(height: 16),
                FilledButton(
                  onPressed: loading ? null : _login,
                  child: loading
                      ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator())
                      : const Text('Sign in'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class RolePage extends StatefulWidget {
  const RolePage({required this.role, required this.name, super.key});

  final String role;
  final String name;

  @override
  State<RolePage> createState() => _RolePageState();
}

class _RolePageState extends State<RolePage> {
  final ApiService api = ApiService();
  bool loading = true;
  String? error;
  List<dynamic> items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final value = widget.role == 'customer'
          ? await api.orders()
          : widget.role == 'driver'
              ? await api.deliveries()
              : await api.merchants();
      setState(() => items = value);
    } catch (exception) {
      setState(() => error = exception.toString());
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _shareLocation() async {
    if (!await Geolocator.isLocationServiceEnabled()) {
      setState(() => error = 'Turn on device location.');
      return;
    }
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.denied ||
        permission == LocationPermission.deniedForever) {
      setState(() => error = 'Location permission was denied.');
      return;
    }
    final position = await Geolocator.getCurrentPosition();
    await api.reportLocation(
      latitude: position.latitude,
      longitude: position.longitude,
    );
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Location sent')),
      );
    }
  }

  Future<void> _logout() async {
    await api.logout();
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const LoginPage()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Welcome, ${widget.name}'),
        actions: [
          IconButton(onPressed: _logout, icon: const Icon(Icons.logout)),
        ],
      ),
      floatingActionButton: widget.role == 'driver'
          ? FloatingActionButton.extended(
              onPressed: _shareLocation,
              icon: const Icon(Icons.my_location),
              label: const Text('Send location'),
            )
          : null,
      body: RefreshIndicator(
        onRefresh: _load,
        child: loading
            ? const Center(child: CircularProgressIndicator())
            : error != null
                ? ListView(children: [
                    Padding(padding: const EdgeInsets.all(24), child: Text(error!)),
                  ])
                : items.isEmpty
                    ? const Center(child: Text('No records found'))
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: items.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 8),
                        itemBuilder: (context, index) {
                          final item = items[index] as Map<String, dynamic>;
                          final title = item['order_number'] ??
                              item['shop_name'] ??
                              item['name'] ??
                              'Record ${index + 1}';
                          final subtitle = item['status'] ??
                              item['delivery_status'] ??
                              item['address'] ??
                              widget.role;
                          return Card(
                            child: ListTile(
                              title: Text(title.toString()),
                              subtitle: Text(subtitle.toString()),
                            ),
                          );
                        },
                      ),
      ),
    );
  }
}
