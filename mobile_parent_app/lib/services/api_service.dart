import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../config/constants.dart';
import '../models/student_model.dart';
import '../models/attendance_model.dart';

class ApiService {
  static final ApiService _instance = ApiService._internal();
  factory ApiService() => _instance;
  ApiService._internal();

  Future<String> getBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(AppConstants.prefBaseUrlKey) ?? AppConstants.defaultBaseUrl;
  }

  Future<void> setBaseUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(AppConstants.prefBaseUrlKey, url.trim());
  }

  Future<int?> getSavedStudentId() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getInt(AppConstants.prefStudentIdKey);
  }

  Future<String?> getSavedStudentNis() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(AppConstants.prefStudentNisKey);
  }

  Future<Map<String, String>> _getHeaders() async {
    final studentId = await getSavedStudentId();
    final studentNis = await getSavedStudentNis();

    final headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    };

    if (studentId != null) {
      headers['X-Student-Id'] = studentId.toString();
    }
    if (studentNis != null) {
      headers['X-Student-NIS'] = studentNis;
    }

    return headers;
  }

  /// Cek data siswa berdasarkan NIS (live preview saat login)
  Future<Map<String, dynamic>> checkNis(String nis) async {
    final baseUrl = await getBaseUrl();
    final url = Uri.parse('$baseUrl/check-nis');

    try {
      final response = await http.post(
        url,
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'nis': nis.trim()}),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200 && data['found'] == true) {
        return {
          'success': true,
          'student': StudentModel.fromJson(data['student']),
        };
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Siswa tidak ditemukan.',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal terhubung ke server ($baseUrl). Periksa koneksi internet atau IP server.',
      };
    }
  }

  /// Login portal orang tua menggunakan NIS
  Future<Map<String, dynamic>> login(String nis) async {
    final baseUrl = await getBaseUrl();
    final url = Uri.parse('$baseUrl/login');

    try {
      final response = await http.post(
        url,
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'nis': nis.trim()}),
      );

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data['success'] == true) {
        final student = StudentModel.fromJson(data['student']);
        final prefs = await SharedPreferences.getInstance();

        await prefs.setInt(AppConstants.prefStudentIdKey, student.id);
        await prefs.setString(AppConstants.prefStudentNisKey, student.nis);
        await prefs.setString(AppConstants.prefStudentNameKey, student.name);
        await prefs.setString(AppConstants.prefStudentClassKey, student.className);

        return {
          'success': true,
          'student': student,
          'school_name': data['school_name'] ?? 'Sekolah Menengah Kejuruan',
          'message': data['message'] ?? 'Login berhasil.',
        };
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'NIS tidak valid.',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Koneksi ke server gagal: $e',
      };
    }
  }

  /// Mengambil data dashboard hari ini (real-time)
  Future<Map<String, dynamic>> getDashboard() async {
    final baseUrl = await getBaseUrl();
    final headers = await _getHeaders();
    final url = Uri.parse('$baseUrl/dashboard');

    try {
      final response = await http.get(url, headers: headers);
      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data['success'] == true) {
        return {
          'success': true,
          'student': StudentModel.fromJson(data['student']),
          'school_name': data['school_name'] ?? 'Sekolah Menengah Kejuruan',
          'today': TodayAttendanceModel.fromJson(data['today']),
          'schedule_config': data['schedule_config'] ?? {},
        };
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Gagal memuat dashboard.',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Terjadi kesalahan jaringan: $e',
      };
    }
  }

  /// Mengambil data rekap kehadiran bulanan
  Future<Map<String, dynamic>> getMonthlyAttendance({String? month}) async {
    final baseUrl = await getBaseUrl();
    final headers = await _getHeaders();
    final query = month != null ? '?month=$month' : '';
    final url = Uri.parse('$baseUrl/monthly$query');

    try {
      final response = await http.get(url, headers: headers);
      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data['success'] == true) {
        final daysList = (data['days'] as List)
            .map((item) => MonthlyDayModel.fromJson(item))
            .toList();
        final stats = MonthlyStatisticsModel.fromJson(data['statistics'] ?? {});

        return {
          'success': true,
          'selected_month': data['selected_month'],
          'month_name': data['month_name'],
          'prev_month': data['prev_month'],
          'next_month': data['next_month'],
          'statistics': stats,
          'days': daysList,
        };
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Gagal memuat rekap bulanan.',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal mengambil rekap: $e',
      };
    }
  }

  /// Mengirim permohonan izin atau sakit
  Future<Map<String, dynamic>> submitPermission({
    required String date,
    required String type,
    String? notes,
  }) async {
    final baseUrl = await getBaseUrl();
    final headers = await _getHeaders();
    final url = Uri.parse('$baseUrl/permission');

    try {
      final response = await http.post(
        url,
        headers: headers,
        body: jsonEncode({
          'date': date,
          'type': type,
          'notes': notes ?? '',
        }),
      );

      final data = jsonDecode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return {
          'success': true,
          'message': data['message'] ?? 'Izin berhasil dikirim.',
          'data': data['data'],
        };
      } else {
        return {
          'success': false,
          'message': data['message'] ?? 'Gagal mengirim keterangan izin.',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal mengirim form izin: $e',
      };
    }
  }

  /// Logout portal orang tua
  Future<void> logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(AppConstants.prefStudentIdKey);
    await prefs.remove(AppConstants.prefStudentNisKey);
    await prefs.remove(AppConstants.prefStudentNameKey);
    await prefs.remove(AppConstants.prefStudentClassKey);
  }
}
