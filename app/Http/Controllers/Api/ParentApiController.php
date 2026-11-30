<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPermission;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentApiController extends Controller
{
    /**
     * Helper untuk mengambil data siswa dari Request (Header X-Student-Id, query student_id, atau NIS).
     */
    protected function getStudentFromRequest(Request $request): ?Student
    {
        $studentId = $request->header('X-Student-Id')
            ?? $request->input('student_id')
            ?? $request->query('student_id');

        if ($studentId) {
            return Student::with(['schoolClass.major'])->find($studentId);
        }

        $nis = $request->header('X-Student-NIS')
            ?? $request->input('nis')
            ?? $request->query('nis');

        if ($nis) {
            return Student::with(['schoolClass.major'])
                ->where(function ($q) use ($nis) {
                    $q->where('nis', $nis)
                        ->orWhere('device_user_id', $nis);
                })
                ->first();
        }

        return null;
    }

    /**
     * Cek data siswa berdasarkan NIS secara real-time (untuk preview saat login).
     */
    public function checkNis(Request $request): JsonResponse
    {
        $nisInput = trim((string) $request->input('nis', $request->query('nis', '')));

        if ($nisInput === '') {
            return response()->json([
                'success' => false,
                'message' => 'NIS wajib diisi.',
            ], 422);
        }

        $student = Student::with(['schoolClass.major'])
            ->where(function ($q) use ($nisInput) {
                $q->where('nis', $nisInput)
                    ->orWhere('device_user_id', $nisInput);
            })
            ->first();

        if (! $student) {
            return response()->json([
                'success' => false,
                'found' => false,
                'message' => 'Siswa dengan NIS tersebut tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'found' => true,
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis ?? $student->device_user_id,
                'name' => $student->name,
                'class_name' => $student->schoolClass?->name ?? 'Belum ada kelas',
                'major_name' => $student->schoolClass?->major?->name ?? null,
                'photo_url' => $student->photo_url,
            ],
        ]);
    }

    /**
     * Login Portal Orang Tua menggunakan NIS.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'nis' => 'required|string',
        ], [
            'nis.required' => 'Nomor Induk Siswa (NIS) wajib diisi.',
        ]);

        $nisInput = trim($request->input('nis'));

        $student = Student::with(['schoolClass.major'])
            ->where(function ($q) use ($nisInput) {
                $q->where('nis', $nisInput)
                    ->orWhere('device_user_id', $nisInput);
            })
            ->first();

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'NIS tidak ditemukan dalam basis data sekolah.',
            ], 404);
        }

        $schoolName = Setting::get('school_name', 'Sekolah Menengah Kejuruan');

        return response()->json([
            'success' => true,
            'message' => "Selamat datang, wali murid dari {$student->name}.",
            'token' => base64_encode("parent_{$student->id}_".time()),
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis ?? $student->device_user_id,
                'name' => $student->name,
                'class_name' => $student->schoolClass?->name ?? '-',
                'major_name' => $student->schoolClass?->major?->name ?? '-',
                'photo_url' => $student->photo_url,
            ],
            'school_name' => $schoolName,
        ]);
    }

    /**
     * Data Dashboard Real-time Presensi Hari Ini.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $student = $this->getStudentFromRequest($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Identitas siswa tidak ditemukan atau sesi tidak sah.',
            ], 401);
        }

        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $currentTimeWib = Carbon::now('Asia/Jakarta')->format('H:i');
        $checkinStart = Setting::get('checkin_start', '06:00');
        $checkinEnd = Setting::get('checkin_end', '07:15');
        $checkoutStart = Setting::get('checkout_start', '14:00');
        $checkoutEnd = Setting::get('checkout_end', '18:00');
        $schoolName = Setting::get('school_name', 'Sekolah Menengah Kejuruan');
        $isHolidayOrWeekend = Setting::isHolidayOrWeekend($today);

        // Data Presensi Hari Ini
        $todayCheckin = AttendanceLog::where('student_id', $student->id)
            ->whereDate('timestamp', $today)
            ->where('status_code', 0)
            ->orderBy('timestamp', 'asc')
            ->first();

        $todayCheckout = AttendanceLog::where('student_id', $student->id)
            ->whereDate('timestamp', $today)
            ->where('status_code', 1)
            ->orderBy('timestamp', 'desc')
            ->first();

        $todayPermission = StudentPermission::where('student_id', $student->id)
            ->whereDate('date', $today)
            ->first();

        // Hitung Status Kedatangan
        if ($todayPermission) {
            $arrivalStatus = 'permission';
            $arrivalLabel = $todayPermission->type;
            $arrivalTime = 'Disampaikan Ortu';
        } elseif ($todayCheckin) {
            $checkinTime = Carbon::parse($todayCheckin->timestamp)->format('H:i');
            $isOntime = $checkinTime <= $checkinEnd;
            $arrivalStatus = $isOntime ? 'ontime' : 'late';
            $arrivalLabel = $isOntime ? 'Hadir Tepat Waktu' : 'Hadir Terlambat';
            $arrivalTime = $checkinTime.' WIB';
        } elseif ($isHolidayOrWeekend) {
            $arrivalStatus = 'holiday';
            $arrivalLabel = 'Libur Akhir Pekan';
            $arrivalTime = '-';
        } else {
            $arrivalStatus = 'absent';
            $arrivalLabel = 'Belum Hadir';
            $arrivalTime = '-';
        }

        // Hitung Status Kepulangan & Durasi
        $studyDuration = '-';
        if ($todayCheckout) {
            $checkoutTime = Carbon::parse($todayCheckout->timestamp)->format('H:i');
            $departureStatus = 'departed';
            $departureLabel = 'Sudah Pulang Sekolah';
            $departureTime = $checkoutTime.' WIB';

            if ($todayCheckin) {
                $start = Carbon::parse($todayCheckin->timestamp);
                $end = Carbon::parse($todayCheckout->timestamp);
                $diffMinutes = $start->diffInMinutes($end);
                $hours = floor($diffMinutes / 60);
                $minutes = $diffMinutes % 60;
                $studyDuration = ($hours > 0 ? "{$hours} Jam " : '')."{$minutes} Menit";
            }
        } elseif ($todayCheckin) {
            $departureStatus = 'in_school';
            $departureLabel = 'Sedang Berada di Sekolah';
            $departureTime = 'Mengikuti Pembelajaran';

            $start = Carbon::parse($todayCheckin->timestamp);
            $now = Carbon::now('Asia/Jakarta');
            $diffMinutes = $start->diffInMinutes($now);
            $hours = floor($diffMinutes / 60);
            $minutes = $diffMinutes % 60;
            $studyDuration = ($hours > 0 ? "{$hours} Jam " : '')."{$minutes} Menit (Berjalan)";
        } else {
            $departureStatus = 'not_arrived';
            $departureLabel = 'Belum Hadir di Sekolah';
            $departureTime = '-';
        }

        // Streak Kehadiran
        $streak = $student->calculateConsecutiveStreak($today);

        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis ?? $student->device_user_id,
                'name' => $student->name,
                'class_name' => $student->schoolClass?->name ?? '-',
                'major_name' => $student->schoolClass?->major?->name ?? '-',
                'photo_url' => $student->photo_url,
                'streak' => $streak,
            ],
            'school_name' => $schoolName,
            'today' => [
                'date' => $today,
                'date_formatted' => Carbon::parse($today)->translatedFormat('l, d F Y'),
                'current_time' => $currentTimeWib.' WIB',
                'is_holiday_or_weekend' => $isHolidayOrWeekend,
                'arrival' => [
                    'status' => $arrivalStatus,
                    'label' => $arrivalLabel,
                    'time' => $arrivalTime,
                    'raw_time' => $todayCheckin ? Carbon::parse($todayCheckin->timestamp)->format('H:i') : null,
                ],
                'departure' => [
                    'status' => $departureStatus,
                    'label' => $departureLabel,
                    'time' => $departureTime,
                    'raw_time' => $todayCheckout ? Carbon::parse($todayCheckout->timestamp)->format('H:i') : null,
                    'study_duration' => $studyDuration,
                ],
                'permission' => $todayPermission ? [
                    'type' => $todayPermission->type,
                    'notes' => $todayPermission->notes,
                    'status' => $todayPermission->status,
                ] : null,
            ],
            'schedule_config' => [
                'checkin_start' => $checkinStart,
                'checkin_end' => $checkinEnd,
                'checkout_start' => $checkoutStart,
                'checkout_end' => $checkoutEnd,
            ],
        ]);
    }

    /**
     * Rekap Kehadiran Bulanan (Kalender Presensi).
     */
    public function monthly(Request $request): JsonResponse
    {
        $student = $this->getStudentFromRequest($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Identitas siswa tidak ditemukan atau sesi tidak sah.',
            ], 401);
        }

        $selectedMonth = $request->input('month', $request->query('month', Carbon::today('Asia/Jakarta')->format('Y-m')));

        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth, 'Asia/Jakarta')->startOfMonth();
        } catch (\Throwable $e) {
            $monthCarbon = Carbon::today('Asia/Jakarta')->startOfMonth();
            $selectedMonth = $monthCarbon->format('Y-m');
        }

        $prevMonth = $monthCarbon->copy()->subMonth()->format('Y-m');
        $nextMonth = $monthCarbon->copy()->addMonth()->format('Y-m');
        $monthName = $monthCarbon->translatedFormat('F Y');
        $daysInMonth = $monthCarbon->daysInMonth;
        $startOfMonth = $monthCarbon->copy()->startOfMonth();
        $endOfMonth = $monthCarbon->copy()->endOfMonth();
        $checkinEnd = Setting::get('checkin_end', '07:15');
        $todayStr = Carbon::today('Asia/Jakarta')->toDateString();

        $monthLogs = AttendanceLog::where('student_id', $student->id)
            ->whereBetween('timestamp', [$startOfMonth->toDateTimeString(), $endOfMonth->copy()->endOfDay()->toDateTimeString()])
            ->orderBy('timestamp', 'asc')
            ->get()
            ->groupBy(fn ($item) => Carbon::parse($item->timestamp)->toDateString());

        $monthPermissions = StudentPermission::where('student_id', $student->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->date)->toDateString());

        $monthlyDays = [];
        $statsHadir = 0;
        $statsTerlambat = 0;
        $statsIzin = 0;
        $statsAlpha = 0;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $currentDay = $monthCarbon->copy()->day($day);
            $dStr = $currentDay->toDateString();
            $isToday = $dStr === $todayStr;
            $isFuture = $dStr > $todayStr;
            $isHoliday = Setting::isHolidayOrWeekend($dStr);

            $dayLogs = $monthLogs->get($dStr);
            $dayPerm = $monthPermissions->get($dStr);

            $checkin = $dayLogs ? $dayLogs->where('status_code', 0)->first() : null;
            $checkout = $dayLogs ? $dayLogs->where('status_code', 1)->last() : null;

            $status = 'none';
            $statusLabel = '-';
            $checkinTime = $checkin ? Carbon::parse($checkin->timestamp)->format('H:i') : null;
            $checkoutTime = $checkout ? Carbon::parse($checkout->timestamp)->format('H:i') : null;
            $notes = null;

            if ($dayPerm) {
                $status = 'izin';
                $statusLabel = $dayPerm->type;
                $notes = $dayPerm->notes;
                if (! $isFuture) {
                    $statsIzin++;
                }
            } elseif ($checkin) {
                if ($checkinTime <= $checkinEnd) {
                    $status = 'ontime';
                    $statusLabel = 'Hadir Tepat Waktu';
                    $statsHadir++;
                } else {
                    $status = 'late';
                    $statusLabel = 'Hadir Terlambat';
                    $statsTerlambat++;
                }
            } elseif ($isHoliday) {
                $status = 'holiday';
                $statusLabel = 'Libur';
            } elseif ($isFuture) {
                $status = 'future';
                $statusLabel = 'Akan Datang';
            } else {
                $status = 'alpha';
                $statusLabel = 'Tidak Hadir (Alpha)';
                $statsAlpha++;
            }

            $durationStr = '-';
            if ($checkin && $checkout) {
                $diff = Carbon::parse($checkin->timestamp)->diffInMinutes(Carbon::parse($checkout->timestamp));
                $h = floor($diff / 60);
                $m = $diff % 60;
                $durationStr = ($h > 0 ? "{$h}j " : '')."{$m}m";
            }

            $monthlyDays[] = [
                'day' => $day,
                'date' => $dStr,
                'day_name' => $currentDay->translatedFormat('l'),
                'day_short' => $currentDay->translatedFormat('D'),
                'status' => $status,
                'label' => $statusLabel,
                'checkin_time' => $checkinTime ? $checkinTime.' WIB' : '-',
                'checkout_time' => $checkoutTime ? $checkoutTime.' WIB' : '-',
                'duration' => $durationStr,
                'notes' => $notes,
                'is_today' => $isToday,
                'is_future' => $isFuture,
                'is_holiday' => $isHoliday,
                'day_of_week' => $currentDay->dayOfWeekIso,
            ];
        }

        return response()->json([
            'success' => true,
            'selected_month' => $selectedMonth,
            'month_name' => $monthName,
            'prev_month' => $prevMonth,
            'next_month' => $nextMonth,
            'statistics' => [
                'hadir_tepat_waktu' => $statsHadir,
                'hadir_terlambat' => $statsTerlambat,
                'total_hadir' => $statsHadir + $statsTerlambat,
                'izin_sakit' => $statsIzin,
                'alpha' => $statsAlpha,
            ],
            'days' => $monthlyDays,
        ]);
    }

    /**
     * Kirim permohonan keterangan izin atau sakit dari orang tua.
     */
    public function storePermission(Request $request): JsonResponse
    {
        $student = $this->getStudentFromRequest($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Identitas siswa tidak ditemukan atau sesi tidak sah.',
            ], 401);
        }

        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:Sakit,Izin,Izin Ada Keperluan Keluarga,Izin Lainnya',
            'notes' => 'nullable|string|max:1000',
        ], [
            'date.required' => 'Tanggal izin wajib ditentukan.',
            'type.required' => 'Pilih keterangan izin atau sakit.',
            'type.in' => 'Jenis izin tidak valid.',
        ]);

        $permission = StudentPermission::updateOrCreate(
            [
                'student_id' => $student->id,
                'date' => $request->date,
            ],
            [
                'type' => $request->type,
                'notes' => $request->notes,
                'status' => 'disetujui',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Permohonan keterangan {$permission->type} berhasil disimpan dan diverifikasi.",
            'data' => [
                'id' => $permission->id,
                'date' => $permission->date,
                'type' => $permission->type,
                'notes' => $permission->notes,
                'status' => $permission->status,
            ],
        ]);
    }

    /**
     * Data profil siswa lengkap.
     */
    public function profile(Request $request): JsonResponse
    {
        $student = $this->getStudentFromRequest($request);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Identitas siswa tidak ditemukan.',
            ], 401);
        }

        $schoolName = Setting::get('school_name', 'Sekolah Menengah Kejuruan');

        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis ?? $student->device_user_id,
                'device_user_id' => $student->device_user_id,
                'name' => $student->name,
                'class_name' => $student->schoolClass?->name ?? '-',
                'major_name' => $student->schoolClass?->major?->name ?? '-',
                'parent_phone' => $student->parent_phone,
                'photo_url' => $student->photo_url,
            ],
            'school_name' => $schoolName,
        ]);
    }
}
