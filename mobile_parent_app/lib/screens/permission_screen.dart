import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../config/constants.dart';
import '../services/api_service.dart';

class PermissionScreen extends StatefulWidget {
  final VoidCallback? onSubmitted;

  const PermissionScreen({
    super.key,
    this.onSubmitted,
  });

  @override
  State<PermissionScreen> createState() => _PermissionScreenState();
}

class _PermissionScreenState extends State<PermissionScreen> {
  final _formKey = GlobalKey<FormState>();
  final ApiService _apiService = ApiService();

  DateTime _selectedDate = DateTime.now();
  String _permissionType = 'sakit';
  final TextEditingController _notesController = TextEditingController();

  bool _isSubmitting = false;

  final List<Map<String, String>> _permissionOptions = [
    {'value': 'sakit', 'label': 'Sakit'},
    {'value': 'izin', 'label': 'Izin Keperluan Keluarga'},
    {'value': 'dispensasi', 'label': 'Dispensasi Kegiatan'},
    {'value': 'lainnya', 'label': 'Izin Lainnya'},
  ];

  @override
  void dispose() {
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _selectDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime.now().subtract(const Duration(days: 30)),
      lastDate: DateTime.now().add(const Duration(days: 60)),
    );
    if (picked != null) {
      setState(() => _selectedDate = picked);
    }
  }

  Future<void> _submitPermission() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSubmitting = true);

    final formatter = DateFormat('yyyy-MM-dd');
    final response = await _apiService.submitPermission(
      date: formatter.format(_selectedDate),
      type: _permissionType,
      notes: _notesController.text.trim(),
    );

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (response['success'] == true) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(response['message'] ?? 'Pengajuan izin berhasil dikirim'),
          backgroundColor: AppConstants.ontime,
        ),
      );
      _notesController.clear();
      widget.onSubmitted?.call();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(response['message'] ?? 'Gagal mengirim permohonan'),
          backgroundColor: AppConstants.absent,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final dateFormatter = DateFormat('dd MMMM yyyy');

    return SingleChildScrollView(
      padding: const EdgeInsets.all(20),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Info Banner
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppConstants.primary.withOpacity(0.08),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppConstants.primary.withOpacity(0.2)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.info_outline_rounded, color: AppConstants.primary),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'Pemberitahuan izin/sakit akan diverifikasi oleh pihak sekolah dan dicatat dalam riwayat presensi.',
                      style: TextStyle(
                        fontSize: 13,
                        color: AppConstants.primary.withOpacity(0.9),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),

            // Date Selection
            const Text(
              'Tanggal Izin / Tidak Hadir',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppConstants.textDark),
            ),
            const SizedBox(height: 8),
            InkWell(
              onTap: _selectDate,
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.grey.shade300),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.calendar_today_outlined, color: AppConstants.primary, size: 20),
                    const SizedBox(width: 12),
                    Text(
                      dateFormatter.format(_selectedDate),
                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
                    ),
                    const Spacer(),
                    const Icon(Icons.arrow_drop_down, color: AppConstants.textMuted),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 20),

            // Type of Permission
            const Text(
              'Jenis Pengajuan',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppConstants.textDark),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: _permissionOptions.map((opt) {
                final isSelected = _permissionType == opt['value'];
                return ChoiceChip(
                  label: Text(opt['label']!),
                  selected: isSelected,
                  selectedColor: AppConstants.primary,
                  labelStyle: TextStyle(
                    color: isSelected ? Colors.white : AppConstants.textDark,
                    fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                  ),
                  backgroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                    side: BorderSide(
                      color: isSelected ? AppConstants.primary : Colors.grey.shade300,
                    ),
                  ),
                  onSelected: (val) {
                    if (val) {
                      setState(() => _permissionType = opt['value']!);
                    }
                  },
                );
              }).toList(),
            ),
            const SizedBox(height: 20),

            // Notes / Reason
            const Text(
              'Keterangan / Alasan',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppConstants.textDark),
            ),
            const SizedBox(height: 8),
            TextFormField(
              controller: _notesController,
              maxLines: 4,
              decoration: InputDecoration(
                hintText: 'Contoh: Mengalami demam dan batuk pilek, sedang istirahat di rumah...',
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide(color: Colors.grey.shade300),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide(color: Colors.grey.shade300),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppConstants.primary, width: 1.5),
                ),
              ),
              validator: (val) {
                if (val == null || val.trim().isEmpty) {
                  return 'Keterangan permohonan harus diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 30),

            // Submit Button
            ElevatedButton(
              onPressed: _isSubmitting ? null : _submitPermission,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppConstants.primary,
                padding: const EdgeInsets.symmetric(vertical: 16),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
                elevation: 2,
              ),
              child: _isSubmitting
                  ? const SizedBox(
                      height: 22,
                      width: 22,
                      child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5),
                    )
                  : const Text(
                      'Kirim Pengajuan Izin',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Colors.white),
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
