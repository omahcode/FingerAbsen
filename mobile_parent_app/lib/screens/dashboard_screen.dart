import 'package:flutter/material.dart';
import '../config/constants.dart';
import '../models/student_model.dart';
import '../models/attendance_model.dart';
import '../services/api_service.dart';
import 'calendar_screen.dart';
import 'permission_screen.dart';
import 'login_screen.dart';

class DashboardScreen extends StatefulWidget {
  final StudentModel? initialStudent;

  const DashboardScreen({super.key, this.initialStudent});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final ApiService _apiService = ApiService();
  int _currentTabIndex = 0;

  StudentModel? _student;
  TodayAttendanceModel? _todayData;
  String _schoolName = 'Sekolah Menengah Kejuruan';
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _student = widget.initialStudent;
    _fetchDashboardData();
  }

  Future<void> _fetchDashboardData() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    final res = await _apiService.getDashboard();

    if (mounted) {
      if (res['success'] == true) {
        setState(() {
          _student = res['student'];
          _todayData = res['today'];
          _schoolName = res['school_name'] ?? _schoolName;
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = res['message'];
          _isLoading = false;
        });
      }
    }
  }

  void _handleLogout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Keluar dari Portal?'),
        content: const Text('Anda akan mengakhiri sesi pantauan ananda di perangkat ini.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppConstants.absent, foregroundColor: Colors.white),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (confirm == true) {
      await _apiService.logout();
      if (mounted) {
        Navigator.of(context).pushReplacement(
          MaterialPageRoute(builder: (_) => const LoginScreen()),
        );
      }
    }
  }

  Widget _buildHomeTab() {
    if (_isLoading && _todayData == null) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null && _todayData == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(Icons.cloud_off, size: 48, color: Colors.grey),
              const SizedBox(height: 12),
              Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.grey)),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: _fetchDashboardData,
                icon: const Icon(Icons.refresh),
                label: const Text('Coba Lagi'),
              ),
            ],
          ),
        ),
      );
    }

    final today = _todayData!;

    return RefreshIndicator(
      onRefresh: _fetchDashboardData,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Student Profile Header Card
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [AppConstants.primary, Color(0xFF312E81)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(22),
                boxShadow: [
                  BoxShadow(
                    color: AppConstants.primary.withOpacity(0.35),
                    blurRadius: 16,
                    offset: const Offset(0, 8),
                  ),
                ],
              ),
              child: Column(
                children: [
                  Row(
                    children: [
                      CircleAvatar(
                        radius: 28,
                        backgroundColor: Colors.white.withOpacity(0.2),
                        backgroundImage: _student?.photoUrl != null ? NetworkImage(_student!.photoUrl!) : null,
                        child: _student?.photoUrl == null
                            ? Text(
                                _student?.name.isNotEmpty == true ? _student!.name[0].toUpperCase() : 'S',
                                style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: Colors.white),
                              )
                            : null,
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              _student?.name ?? 'Nama Siswa',
                              style: const TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: Colors.white,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              'NIS: ${_student?.nis ?? "-"} • Kelas ${_student?.className ?? "-"}',
                              style: TextStyle(
                                fontSize: 12,
                                color: Colors.white.withOpacity(0.85),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              _schoolName,
                              style: TextStyle(
                                fontSize: 11,
                                color: Colors.white.withOpacity(0.65),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.12),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            const Text('🔥', style: TextStyle(fontSize: 16)),
                            const SizedBox(width: 6),
                            const Text(
                              'Streak Kehadiran:',
                              style: TextStyle(fontSize: 12, color: Colors.white, fontWeight: FontWeight.w600),
                            ),
                          ],
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: Colors.amber.shade400,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            '${_student?.streak ?? 0} Hari Berturut-turut',
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Colors.black87,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),

            // Date Subheader
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  today.dateFormatted,
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: AppConstants.textDark),
                ),
                Text(
                  today.currentTime,
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppConstants.textMuted),
                ),
              ],
            ),

            const SizedBox(height: 12),

            // 1. Status Kedatangan Card
            _buildStatusCard(
              title: 'STATUS KEDATANGAN',
              icon: Icons.login_rounded,
              statusLabel: today.arrival.label,
              statusColor: _getStatusColor(today.arrival.status),
              timeText: today.arrival.time,
              subtitle: 'Scan presensi masuk sekolah',
            ),

            const SizedBox(height: 12),

            // 2. Status Kepulangan Card
            _buildStatusCard(
              title: 'STATUS KEPULANGAN',
              icon: Icons.logout_rounded,
              statusLabel: today.departure.label,
              statusColor: today.departure.status == 'departed' ? AppConstants.ontime : AppConstants.permission,
              timeText: today.departure.time,
              subtitle: 'Durasi belajar: ${today.departure.studyDuration}',
            ),

            const SizedBox(height: 20),

            // Quick Action Buttons Grid
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: () => setState(() => _currentTabIndex = 2), // Go to Permission
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: AppConstants.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                        side: const BorderSide(color: AppConstants.border),
                      ),
                      elevation: 0,
                    ),
                    icon: const Icon(Icons.note_add_outlined, size: 18),
                    label: const Text('Ajukan Izin / Sakit', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: () => setState(() => _currentTabIndex = 1), // Go to Calendar
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: AppConstants.primary,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                        side: const BorderSide(color: AppConstants.border),
                      ),
                      elevation: 0,
                    ),
                    icon: const Icon(Icons.calendar_month_outlined, size: 18),
                    label: const Text('Rekap Kalender', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Color _getStatusColor(String status) {
    switch (status) {
      case 'ontime':
        return AppConstants.ontime;
      case 'late':
        return AppConstants.late;
      case 'permission':
      case 'izin':
        return AppConstants.permission;
      case 'holiday':
        return AppConstants.holiday;
      default:
        return AppConstants.absent;
    }
  }

  Widget _buildStatusCard({
    required String title,
    required IconData icon,
    required String statusLabel,
    required Color statusColor,
    required String timeText,
    required String subtitle,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppConstants.cardBg,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppConstants.border),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Icon(icon, size: 16, color: statusColor),
                  const SizedBox(width: 6),
                  Text(
                    title,
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: AppConstants.textMuted,
                      letterSpacing: 0.6,
                    ),
                  ),
                ],
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withOpacity(0.12),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  statusLabel,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: statusColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            timeText,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w900,
              color: AppConstants.textDark,
              letterSpacing: -0.5,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            subtitle,
            style: const TextStyle(fontSize: 12, color: AppConstants.textMuted),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppConstants.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        elevation: 0.5,
        title: Text(
          _currentTabIndex == 0
              ? 'Portal Orang Tua'
              : (_currentTabIndex == 1 ? 'Rekap Presensi' : 'Permohonan Izin'),
          style: const TextStyle(color: AppConstants.textDark, fontSize: 16, fontWeight: FontWeight.bold),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh, color: AppConstants.textDark),
            tooltip: 'Segarkan',
            onPressed: _fetchDashboardData,
          ),
          IconButton(
            icon: const Icon(Icons.logout_rounded, color: AppConstants.absent),
            tooltip: 'Keluar',
            onPressed: _handleLogout,
          ),
        ],
      ),
      body: IndexedStack(
        index: _currentTabIndex,
        children: [
          _buildHomeTab(),
          const CalendarScreen(),
          PermissionScreen(
            onSubmitted: () {
              setState(() => _currentTabIndex = 0);
              _fetchDashboardData();
            },
          ),
        ],
      ),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentTabIndex,
        onTap: (index) => setState(() => _currentTabIndex = index),
        selectedItemColor: AppConstants.primary,
        unselectedItemColor: AppConstants.textMuted,
        backgroundColor: Colors.white,
        elevation: 8,
        selectedLabelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 11),
        unselectedLabelStyle: const TextStyle(fontSize: 11),
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.home_outlined),
            activeIcon: Icon(Icons.home_rounded),
            label: 'Beranda',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.calendar_month_outlined),
            activeIcon: Icon(Icons.calendar_month_rounded),
            label: 'Kalender',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.edit_calendar_outlined),
            activeIcon: Icon(Icons.edit_calendar_rounded),
            label: 'Surat Izin',
          ),
        ],
      ),
    );
  }
}
