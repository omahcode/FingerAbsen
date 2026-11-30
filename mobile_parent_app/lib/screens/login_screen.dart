import 'dart:async';
import 'package:flutter/material.dart';
import '../config/constants.dart';
import '../models/student_model.dart';
import '../services/api_service.dart';
import 'dashboard_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final TextEditingController _nisController = TextEditingController();
  final ApiService _apiService = ApiService();

  Timer? _debounceTimer;
  bool _isCheckingNis = false;
  bool _isLoading = false;
  StudentModel? _previewStudent;
  String? _errorMessage;

  @override
  void dispose() {
    _debounceTimer?.cancel();
    _nisController.dispose();
    super.dispose();
  }

  void _onNisChanged(String value) {
    _debounceTimer?.cancel();
    setState(() {
      _errorMessage = null;
    });

    if (value.trim().length < 3) {
      setState(() {
        _previewStudent = null;
        _isCheckingNis = false;
      });
      return;
    }

    _debounceTimer = Timer(const Duration(milliseconds: 500), () async {
      setState(() => _isCheckingNis = true);
      final res = await _apiService.checkNis(value);
      if (mounted) {
        setState(() {
          _isCheckingNis = false;
          if (res['success'] == true) {
            _previewStudent = res['student'];
            _errorMessage = null;
          } else {
            _previewStudent = null;
            _errorMessage = res['message'];
          }
        });
      }
    });
  }

  Future<void> _handleLogin() async {
    final nis = _nisController.text.trim();
    if (nis.isEmpty) {
      setState(() => _errorMessage = 'Silakan masukkan NIS siswa.');
      return;
    }

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    final res = await _apiService.login(nis);

    if (mounted) {
      setState(() => _isLoading = false);

      if (res['success'] == true) {
        Navigator.of(context).pushReplacement(
          MaterialPageRoute(
            builder: (_) => DashboardScreen(initialStudent: res['student']),
          ),
        );
      } else {
        setState(() {
          _errorMessage = res['message'] ?? 'Login gagal. Periksa kembali NIS ananda.';
        });
      }
    }
  }

  void _showServerSettingsDialog() async {
    final currentUrl = await _apiService.getBaseUrl();
    final urlController = TextEditingController(text: currentUrl);

    if (!mounted) return;

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Konfigurasi Alamat Server', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Sesuaikan alamat IP server Laravel tempat fingerprint web berjalan:',
              style: TextStyle(fontSize: 12, color: AppConstants.textMuted),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: urlController,
              decoration: const InputDecoration(
                labelText: 'API Base URL',
                hintText: 'http://192.168.1.100:8000/api/parent',
                border: OutlineInputBorder(),
                isDense: true,
              ),
              style: const TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 8),
            const Text(
              '• Emulator Android: http://10.0.2.2:8000/api/parent\n• HP Fisik: Gunakan IP Wi-Fi laptop (contoh: http://192.168.1.x:8000/api/parent)',
              style: TextStyle(fontSize: 11, color: Colors.grey),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () async {
              await _apiService.setBaseUrl(urlController.text);
              if (ctx.mounted) {
                Navigator.pop(ctx);
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Alamat server berhasil diperbarui.')),
                );
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // Warna hijau untuk preview card (pengganti Colors.emerald yang tidak ada di Flutter)
    const previewGreen = Color(0xFF10B981);

    return Scaffold(
      backgroundColor: AppConstants.background,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.settings_outlined, color: AppConstants.textMuted),
            tooltip: 'Ganti Server IP',
            onPressed: _showServerSettingsDialog,
          ),
        ],
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                // Header Logo
                Container(
                  width: 76,
                  height: 76,
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [AppConstants.primary, AppConstants.primaryLight],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(22),
                    boxShadow: [
                      BoxShadow(
                        color: AppConstants.primary.withOpacity(0.3),
                        blurRadius: 18,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: const Icon(
                    Icons.fingerprint,
                    color: Colors.white,
                    size: 44,
                  ),
                ),
                const SizedBox(height: 20),

                // Title
                const Text(
                  'Portal Wali Murid',
                  style: TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.w900,
                    color: AppConstants.textDark,
                    letterSpacing: -0.5,
                  ),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Pantau kehadiran ananda secara langsung dan real-time dari mesin fingerprint sekolah.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 13,
                    color: AppConstants.textMuted,
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 32),

                // Form Login Card
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: AppConstants.cardBg,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: AppConstants.border),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withOpacity(0.03),
                        blurRadius: 20,
                        offset: const Offset(0, 6),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'MASUK DENGAN NIS SISWA',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          color: AppConstants.textMuted,
                          letterSpacing: 0.8,
                        ),
                      ),
                      const SizedBox(height: 10),

                      TextField(
                        controller: _nisController,
                        keyboardType: TextInputType.number,
                        onChanged: _onNisChanged,
                        onSubmitted: (_) => _handleLogin(),
                        decoration: InputDecoration(
                          hintText: 'Ketik Nomor Induk Siswa (NIS)...',
                          prefixIcon: const Icon(Icons.badge_outlined, color: AppConstants.primary),
                          suffixIcon: _isCheckingNis
                              ? const Padding(
                                  padding: EdgeInsets.all(12),
                                  child: SizedBox(
                                    width: 18,
                                    height: 18,
                                    child: CircularProgressIndicator(strokeWidth: 2),
                                  ),
                                )
                              : null,
                          filled: true,
                          fillColor: AppConstants.background,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: const BorderSide(color: AppConstants.border),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: const BorderSide(color: AppConstants.border),
                          ),
                          focusedBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: const BorderSide(color: AppConstants.primary, width: 2),
                          ),
                        ),
                      ),

                      if (_errorMessage != null) ...[
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            const Icon(Icons.error_outline, size: 14, color: AppConstants.absent),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                _errorMessage!,
                                style: const TextStyle(fontSize: 12, color: AppConstants.absent),
                              ),
                            ),
                          ],
                        ),
                      ],

                      // Live Preview Siswa Card
                      if (_previewStudent != null) ...[
                        const SizedBox(height: 16),
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: previewGreen.withOpacity(0.08),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: previewGreen.withOpacity(0.3)),
                          ),
                          child: Row(
                            children: [
                              CircleAvatar(
                                radius: 22,
                                backgroundColor: previewGreen.withOpacity(0.2),
                                backgroundImage: _previewStudent!.photoUrl != null
                                    ? NetworkImage(_previewStudent!.photoUrl!)
                                    : null,
                                child: _previewStudent!.photoUrl == null
                                    ? Text(
                                        _previewStudent!.name.isNotEmpty
                                            ? _previewStudent!.name[0].toUpperCase()
                                            : 'S',
                                        style: const TextStyle(fontWeight: FontWeight.bold, color: previewGreen),
                                      )
                                    : null,
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      _previewStudent!.name,
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.bold,
                                        color: AppConstants.textDark,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      'Kelas ${_previewStudent!.className} ${(_previewStudent!.majorName != null) ? "(${_previewStudent!.majorName})" : ""}',
                                      style: const TextStyle(fontSize: 11, color: AppConstants.textMuted),
                                    ),
                                  ],
                                ),
                              ),
                              const Icon(Icons.check_circle, color: previewGreen, size: 20),
                            ],
                          ),
                        ),
                      ],

                      const SizedBox(height: 20),

                      // Submit Button
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton(
                          onPressed: _isLoading ? null : _handleLogin,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppConstants.primary,
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                            elevation: 2,
                          ),
                          child: _isLoading
                              ? const SizedBox(
                                  width: 22,
                                  height: 22,
                                  child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white),
                                )
                              : const Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Text(
                                      'Masuk ke Portal',
                                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                                    ),
                                    SizedBox(width: 8),
                                    Icon(Icons.arrow_forward, size: 18),
                                  ],
                                ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 28),
                const Text(
                  'Hadirin Sekalian © Fingerprint Absensi Real-time',
                  style: TextStyle(fontSize: 11, color: AppConstants.textMuted),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
