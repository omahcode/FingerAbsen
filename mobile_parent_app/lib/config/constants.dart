import 'package:flutter/material.dart';

class AppConstants {
  // Default Base URL ke Laravel API (Untuk Android Emulator gunakan 10.0.2.2, untuk HP fisik gunakan IP LAN laptop/server)
  static const String defaultBaseUrl = 'http://10.0.2.2:8000/api/parent';
  static const String prefBaseUrlKey = 'custom_base_url';
  static const String prefStudentIdKey = 'saved_student_id';
  static const String prefStudentNisKey = 'saved_student_nis';
  static const String prefStudentNameKey = 'saved_student_name';
  static const String prefStudentClassKey = 'saved_student_class';

  // Warna Tema Aplikasi
  static const Color primary = Color(0xFF4338CA); // Indigo 700
  static const Color primaryLight = Color(0xFF6366F1); // Indigo 500
  static const Color accent = Color(0xFF10B981); // Emerald 500
  static const Color background = Color(0xFFF8FAFC); // Slate 50
  static const Color cardBg = Colors.white;
  static const Color textDark = Color(0xFF0F172A); // Slate 900
  static const Color textMuted = Color(0xFF64748B); // Slate 500
  static const Color border = Color(0xFFE2E8F0); // Slate 200

  // Status Colors
  static const Color ontime = Color(0xFF10B981); // Emerald
  static const Color late = Color(0xFFF59E0B); // Amber
  static const Color absent = Color(0xFFEF4444); // Red
  static const Color permission = Color(0xFF3B82F6); // Blue
  static const Color holiday = Color(0xFF8B5CF6); // Purple
}
