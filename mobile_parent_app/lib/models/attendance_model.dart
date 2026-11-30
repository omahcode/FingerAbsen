class TodayAttendanceModel {
  final String date;
  final String dateFormatted;
  final String currentTime;
  final bool isHolidayOrWeekend;
  final AttendanceStatus arrival;
  final DepartureStatus departure;
  final PermissionDetail? permission;

  TodayAttendanceModel({
    required this.date,
    required this.dateFormatted,
    required this.currentTime,
    required this.isHolidayOrWeekend,
    required this.arrival,
    required this.departure,
    this.permission,
  });

  factory TodayAttendanceModel.fromJson(Map<String, dynamic> json) {
    return TodayAttendanceModel(
      date: json['date'] ?? '',
      dateFormatted: json['date_formatted'] ?? '',
      currentTime: json['current_time'] ?? '',
      isHolidayOrWeekend: json['is_holiday_or_weekend'] ?? false,
      arrival: AttendanceStatus.fromJson(json['arrival'] ?? {}),
      departure: DepartureStatus.fromJson(json['departure'] ?? {}),
      permission: json['permission'] != null ? PermissionDetail.fromJson(json['permission']) : null,
    );
  }
}

class AttendanceStatus {
  final String status; // 'ontime', 'late', 'absent', 'permission', 'holiday'
  final String label;
  final String time;
  final String? rawTime;

  AttendanceStatus({
    required this.status,
    required this.label,
    required this.time,
    this.rawTime,
  });

  factory AttendanceStatus.fromJson(Map<String, dynamic> json) {
    return AttendanceStatus(
      status: json['status'] ?? 'absent',
      label: json['label'] ?? 'Belum Hadir',
      time: json['time'] ?? '-',
      rawTime: json['raw_time'],
    );
  }
}

class DepartureStatus {
  final String status; // 'departed', 'in_school', 'not_arrived'
  final String label;
  final String time;
  final String? rawTime;
  final String studyDuration;

  DepartureStatus({
    required this.status,
    required this.label,
    required this.time,
    this.rawTime,
    required this.studyDuration,
  });

  factory DepartureStatus.fromJson(Map<String, dynamic> json) {
    return DepartureStatus(
      status: json['status'] ?? 'not_arrived',
      label: json['label'] ?? 'Belum Hadir di Sekolah',
      time: json['time'] ?? '-',
      rawTime: json['raw_time'],
      studyDuration: json['study_duration'] ?? '-',
    );
  }
}

class PermissionDetail {
  final String type;
  final String? notes;
  final String status;

  PermissionDetail({
    required this.type,
    this.notes,
    required this.status,
  });

  factory PermissionDetail.fromJson(Map<String, dynamic> json) {
    return PermissionDetail(
      type: json['type'] ?? '',
      notes: json['notes'],
      status: json['status'] ?? 'disetujui',
    );
  }
}

class MonthlyDayModel {
  final int day;
  final String date;
  final String dayName;
  final String dayShort;
  final String status; // 'ontime', 'late', 'izin', 'holiday', 'alpha', 'future'
  final String label;
  final String checkinTime;
  final String checkoutTime;
  final String duration;
  final String? notes;
  final bool isToday;
  final bool isFuture;
  final bool isHoliday;

  MonthlyDayModel({
    required this.day,
    required this.date,
    required this.dayName,
    required this.dayShort,
    required this.status,
    required this.label,
    required this.checkinTime,
    required this.checkoutTime,
    required this.duration,
    this.notes,
    required this.isToday,
    required this.isFuture,
    required this.isHoliday,
  });

  factory MonthlyDayModel.fromJson(Map<String, dynamic> json) {
    return MonthlyDayModel(
      day: json['day'] ?? 1,
      date: json['date'] ?? '',
      dayName: json['day_name'] ?? '',
      dayShort: json['day_short'] ?? '',
      status: json['status'] ?? 'none',
      label: json['label'] ?? '-',
      checkinTime: json['checkin_time'] ?? '-',
      checkoutTime: json['checkout_time'] ?? '-',
      duration: json['duration'] ?? '-',
      notes: json['notes'],
      isToday: json['is_today'] ?? false,
      isFuture: json['is_future'] ?? false,
      isHoliday: json['is_holiday'] ?? false,
    );
  }
}

class MonthlyStatisticsModel {
  final int hadirTepatWaktu;
  final int hadirTerlambat;
  final int totalHadir;
  final int izinSakit;
  final int alpha;

  MonthlyStatisticsModel({
    required this.hadirTepatWaktu,
    required this.hadirTerlambat,
    required this.totalHadir,
    required this.izinSakit,
    required this.alpha,
  });

  factory MonthlyStatisticsModel.fromJson(Map<String, dynamic> json) {
    return MonthlyStatisticsModel(
      hadirTepatWaktu: json['hadir_tepat_waktu'] ?? 0,
      hadirTerlambat: json['hadir_terlambat'] ?? 0,
      totalHadir: json['total_hadir'] ?? 0,
      izinSakit: json['izin_sakit'] ?? 0,
      alpha: json['alpha'] ?? 0,
    );
  }
}
