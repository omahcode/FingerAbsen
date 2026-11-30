import 'package:flutter/material.dart';
import '../config/constants.dart';
import '../models/attendance_model.dart';
import '../services/api_service.dart';

class CalendarScreen extends StatefulWidget {
  const CalendarScreen({super.key});

  @override
  State<CalendarScreen> createState() => _CalendarScreenState();
}

class _CalendarScreenState extends State<CalendarScreen> {
  final ApiService _apiService = ApiService();
  bool _isLoading = true;
  String? _errorMessage;

  int _selectedMonth = DateTime.now().month;
  int _selectedYear = DateTime.now().year;

  List<MonthlyDayModel> _days = [];
  MonthlyStatisticsModel? _statistics;

  @override
  void initState() {
    super.initState();
    _fetchMonthlyData();
  }

  Future<void> _fetchMonthlyData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    // Format month as YYYY-MM for the API
    final monthStr = '$_selectedYear-${_selectedMonth.toString().padLeft(2, '0')}';
    final res = await _apiService.getMonthlyAttendance(month: monthStr);

    if (!mounted) return;

    if (res['success'] == true) {
      setState(() {
        _days = (res['days'] as List<MonthlyDayModel>? ?? []);
        _statistics = res['statistics'] as MonthlyStatisticsModel?;
        _isLoading = false;
      });
    } else {
      setState(() {
        _errorMessage = res['message'] ?? 'Gagal memuat kalender presensi';
        _isLoading = false;
      });
    }
  }

  void _previousMonth() {
    setState(() {
      if (_selectedMonth == 1) {
        _selectedMonth = 12;
        _selectedYear--;
      } else {
        _selectedMonth--;
      }
    });
    _fetchMonthlyData();
  }

  void _nextMonth() {
    setState(() {
      if (_selectedMonth == 12) {
        _selectedMonth = 1;
        _selectedYear++;
      } else {
        _selectedMonth++;
      }
    });
    _fetchMonthlyData();
  }

  String _getMonthName(int month) {
    const months = [
      'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return months[month - 1];
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: _fetchMonthlyData,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _buildMonthSelector(),
            const SizedBox(height: 16),
            if (_statistics != null) _buildStatisticsCard(),
            const SizedBox(height: 16),
            if (_isLoading)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 40),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_errorMessage != null)
              _buildErrorWidget()
            else if (_days.isEmpty)
              _buildEmptyWidget()
            else
              _buildDaysList(),
          ],
        ),
      ),
    );
  }

  Widget _buildMonthSelector() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          IconButton(
            icon: const Icon(Icons.chevron_left_rounded, color: AppConstants.primary, size: 28),
            onPressed: _previousMonth,
          ),
          Text(
            '${_getMonthName(_selectedMonth)} $_selectedYear',
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: AppConstants.textDark,
            ),
          ),
          IconButton(
            icon: const Icon(Icons.chevron_right_rounded, color: AppConstants.primary, size: 28),
            onPressed: _nextMonth,
          ),
        ],
      ),
    );
  }

  Widget _buildStatisticsCard() {
    final stats = _statistics!;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Ringkasan Kehadiran',
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: AppConstants.textDark,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _buildStatItem(
                  label: 'Tepat Waktu',
                  count: stats.hadirTepatWaktu,
                  color: AppConstants.ontime,
                  icon: Icons.check_circle_outline,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildStatItem(
                  label: 'Terlambat',
                  count: stats.hadirTerlambat,
                  color: AppConstants.late,
                  icon: Icons.warning_amber_rounded,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildStatItem(
                  label: 'Izin/Sakit',
                  count: stats.izinSakit,
                  color: AppConstants.permission,
                  icon: Icons.assignment_outlined,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildStatItem(
                  label: 'Alpha',
                  count: stats.alpha,
                  color: AppConstants.absent,
                  icon: Icons.cancel_outlined,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildStatItem({
    required String label,
    required int count,
    required Color color,
    required IconData icon,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
      decoration: BoxDecoration(
        color: color.withOpacity(0.08),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(height: 4),
          Text(
            '$count',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: color,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 10,
              color: Colors.grey.shade700,
              fontWeight: FontWeight.w500,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDaysList() {
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: _days.length,
      separatorBuilder: (_, __) => const SizedBox(height: 8),
      itemBuilder: (context, index) {
        final day = _days[index];
        final isHolidayOrWeekend = day.isHoliday;

        Color badgeColor;
        switch (day.status) {
          case 'ontime':
            badgeColor = AppConstants.ontime;
            break;
          case 'late':
            badgeColor = AppConstants.late;
            break;
          case 'izin':
          case 'permission':
            badgeColor = AppConstants.permission;
            break;
          case 'holiday':
            badgeColor = AppConstants.holiday;
            break;
          default:
            badgeColor = AppConstants.absent;
        }

        return Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          decoration: BoxDecoration(
            color: isHolidayOrWeekend ? Colors.grey.shade50 : Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: isHolidayOrWeekend ? Colors.grey.shade200 : Colors.grey.shade300,
              width: 0.8,
            ),
          ),
          child: Row(
            children: [
              // Day number circle
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: isHolidayOrWeekend
                      ? Colors.grey.shade200
                      : AppConstants.primary.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                alignment: Alignment.center,
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      '${day.day}',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: isHolidayOrWeekend ? Colors.grey.shade600 : AppConstants.primary,
                      ),
                    ),
                    Text(
                      day.dayShort.length > 3 ? day.dayShort.substring(0, 3) : day.dayShort,
                      style: TextStyle(
                        fontSize: 9,
                        color: isHolidayOrWeekend ? Colors.grey.shade500 : AppConstants.primary,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),

              // Details
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: badgeColor.withOpacity(0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        day.label,
                        style: TextStyle(
                          color: badgeColor,
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    const SizedBox(height: 4),
                    if (day.checkinTime != '-' || day.checkoutTime != '-')
                      Text(
                        'Masuk: ${day.checkinTime}  •  Pulang: ${day.checkoutTime}',
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                      )
                    else if (day.notes != null)
                      Text(
                        'Alasan: ${day.notes}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                      )
                    else
                      Text(
                        isHolidayOrWeekend ? 'Hari Libur / Akhir Pekan' : 'Tidak Hadir',
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
                      ),
                  ],
                ),
              ),

              // Duration
              if (day.duration != '-')
                Text(
                  day.duration,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: Colors.grey.shade600,
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildErrorWidget() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 40),
        child: Column(
          children: [
            const Icon(Icons.error_outline, size: 48, color: Colors.redAccent),
            const SizedBox(height: 12),
            Text(_errorMessage ?? 'Terjadi kesalahan'),
            const SizedBox(height: 12),
            ElevatedButton(
              onPressed: _fetchMonthlyData,
              child: const Text('Coba Lagi'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyWidget() {
    return const Center(
      child: Padding(
        padding: EdgeInsets.symmetric(vertical: 40),
        child: Text('Tidak ada riwayat pada bulan ini.'),
      ),
    );
  }
}
