<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\FingerprintTemplate;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    /**
     * Otorisasi akses Master Data Guru & Presensi Upacara
     */
    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        if (! $user || ! $user->canAccessTeachers()) {
            abort(403, 'Akses terbatas untuk Administrator dan Kepala Sekolah.');
        }
    }

    /**
     * Absensi manual upacara guru.
     */
    public function manualAbsence(Request $request)
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'date' => 'required|date',
            'time' => 'nullable|date_format:H:i',
        ]);

        $teacher = Teacher::find($validated['teacher_id']);
        $time = $validated['time'] ?? Carbon::now('Asia/Jakarta')->format('H:i');
        $timestamp = Carbon::parse($validated['date'].' '.$time, 'Asia/Jakarta')->toDateTimeString();

        AttendanceLog::create([
            'device_id' => null,
            'device_user_id' => $teacher->device_user_id,
            'teacher_id' => $teacher->id,
            'timestamp' => $timestamp,
            'status_code' => 0,
        ]);

        return redirect()->route('teachers.ceremony', ['date' => $validated['date']])
            ->with('success', "Absensi manual untuk {$teacher->name} ({$teacher->nip}) pada {$validated['date']} berhasil dicatat.");
    }

    /**
     * Tampilkan daftar guru (digunakan di halaman index).
     */
    public function index(Request $request)
    {
        $this->authorizeAccess();

        $query = Teacher::query()
            ->select('teachers.*')
            ->selectSub(function ($q) {
                $q->from('fingerprint_templates')
                    ->selectRaw('count(*)')
                    ->where(function ($sub) {
                        $sub->whereColumn('fingerprint_templates.teacher_id', 'teachers.id')
                            ->orWhere(function ($pinMatch) {
                                $pinMatch->whereNotNull('teachers.device_user_id')
                                    ->where('teachers.device_user_id', '!=', '')
                                    ->whereColumn('fingerprint_templates.device_user_id', 'teachers.device_user_id');
                            });
                    });
            }, 'fingerprint_templates_count');

        // Filter Kategori
        $selectedCategory = $request->query('category');
        if (! empty($selectedCategory)) {
            $query->where('category', $selectedCategory);
        }

        // Filter Status Sidik Jari
        $selectedFingerprint = $request->query('fingerprint');
        if ($selectedFingerprint === 'registered') {
            $query->having('fingerprint_templates_count', '>', 0);
        } elseif ($selectedFingerprint === 'unregistered') {
            $query->having('fingerprint_templates_count', '=', 0);
        }

        // Pencarian Nama / NIP
        $search = $request->query('search');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('device_user_id', 'like', "%{$search}%");
            });
        }

        $teachers = $query->orderBy('name')->get();

        $totalTeachers = Teacher::count();
        $registeredFpCount = Teacher::where(function ($q) {
            $q->whereHas('fingerprintTemplates')
                ->orWhere(function ($sub) {
                    $sub->whereNotNull('device_user_id')
                        ->where('device_user_id', '!=', '')
                        ->whereIn('device_user_id', FingerprintTemplate::select('device_user_id'));
                });
        })->count();
        $unregisteredFpCount = $totalTeachers - $registeredFpCount;

        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $todayAttendanceCount = AttendanceLog::whereNotNull('teacher_id')
            ->whereDate('timestamp', $today)
            ->distinct('teacher_id')
            ->count('teacher_id');

        // Nilai yang dibutuhkan di view ceremony
        $ontimeCount = $todayAttendanceCount; // atau hitung khusus jika ada log on‑time
        $unattendedCount = $totalTeachers - $todayAttendanceCount; // guru yang belum hadir
        $attendedCount = $todayAttendanceCount;
        // Untuk view ceremony, gunakan nama yang sama dengan yang dipakai di blade
        $ontimeCount = $todayAttendanceCount;
        $attendedCount = $todayAttendanceCount;

        return view('teachers.index', compact(
            'teachers',
            'selectedCategory',
            'selectedFingerprint',
            'search',
            'totalTeachers',
            'registeredFpCount',
            'unregisteredFpCount',
            'todayAttendanceCount'
        ));
    }

    /**
     * Tampilkan halaman presensi upacara guru.
     */
    public function ceremonyAttendance(Request $request)
    {
        $this->authorizeAccess();

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:ontime,late,attended,unattended'],
        ]);
        $date = $filters['date'] ?? Carbon::today('Asia/Jakarta')->toDateString();
        $statusFilter = $filters['status'] ?? '';

        $query = Teacher::query()
            ->select('teachers.*')
            ->selectSub(function ($q) {
                $q->from('fingerprint_templates')
                    ->selectRaw('count(*)')
                    ->where(function ($sub) {
                        $sub->whereColumn('fingerprint_templates.teacher_id', 'teachers.id')
                            ->orWhere(function ($pinMatch) {
                                $pinMatch->whereNotNull('teachers.device_user_id')
                                    ->where('teachers.device_user_id', '!=', '')
                                    ->whereColumn('fingerprint_templates.device_user_id', 'teachers.device_user_id');
                            });
                    });
            }, 'fingerprint_templates_count');

        // Filter Kategori
        $selectedCategory = $request->query('category');
        if (! empty($selectedCategory)) {
            $query->where('category', $selectedCategory);
        }

        // Filter Status Sidik Jari
        $selectedFingerprint = $request->query('fingerprint');
        if ($selectedFingerprint === 'registered') {
            $query->having('fingerprint_templates_count', '>', 0);
        } elseif ($selectedFingerprint === 'unregistered') {
            $query->having('fingerprint_templates_count', '=', 0);
        }

        // Pencarian Nama / NIP
        $search = $request->query('search');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('device_user_id', 'like', "%{$search}%");
            });
        }

        $teachers = $query->orderBy('name')->get();
        $manualTeachers = Teacher::query()
            ->select(['id', 'name', 'nip'])
            ->orderBy('name')
            ->get();

        $totalTeachers = Teacher::count();
        $registeredFpCount = Teacher::where(function ($q) {
            $q->whereHas('fingerprintTemplates')
                ->orWhere(function ($sub) {
                    $sub->whereNotNull('device_user_id')
                        ->where('device_user_id', '!=', '')
                        ->whereIn('device_user_id', FingerprintTemplate::select('device_user_id'));
                });
        })->count();
        $unregisteredFpCount = $totalTeachers - $registeredFpCount;

        // Jam upacara, gunakan setting bila ada, fallback ke nilai default
        $ceremonyStart = function_exists('setting') ? setting('ceremony_start') : null;
        $ceremonyEnd = function_exists('setting') ? setting('ceremony_end') : null;
        $ceremonyStart = $ceremonyStart ?? '06:00';
        $ceremonyEnd = $ceremonyEnd ?? '07:00';

        $attendanceLogs = AttendanceLog::query()
            ->whereIn('teacher_id', $teachers->modelKeys())
            ->whereDate('timestamp', $date)
            ->orderBy('timestamp')
            ->get()
            ->groupBy('teacher_id');

        $reportData = $teachers->map(function (Teacher $teacher) use ($attendanceLogs, $ceremonyEnd) {
            $attendanceLog = $attendanceLogs->get($teacher->id)?->first();
            $hasAttended = $attendanceLog !== null;
            $tapTime = $hasAttended ? Carbon::parse($attendanceLog->timestamp)->format('H:i') : null;

            return [
                'nip' => $teacher->nip,
                'name' => $teacher->name,
                'has_attended' => $hasAttended,
                'tap_time' => $tapTime,
                'is_ontime' => $hasAttended && $tapTime <= $ceremonyEnd,
            ];
        });

        $ontimeCount = $reportData->where('is_ontime', true)->count();
        $attendedCount = $reportData->where('has_attended', true)->count();
        $lateCount = $attendedCount - $ontimeCount;
        $unattendedCount = $teachers->count() - $attendedCount;
        $todayAttendanceCount = $attendedCount;

        $reportData = (match ($statusFilter) {
            'ontime' => $reportData->where('is_ontime', true),
            'late' => $reportData->where('has_attended', true)->where('is_ontime', false),
            'attended' => $reportData->where('has_attended', true),
            'unattended' => $reportData->where('has_attended', false),
            default => $reportData,
        })->values();

        return view('teachers.ceremony', compact(
            'teachers',
            'manualTeachers',
            'date',
            'statusFilter',
            'selectedCategory',
            'selectedFingerprint',
            'search',
            'totalTeachers',
            'registeredFpCount',
            'unregisteredFpCount',
            'todayAttendanceCount',
            'reportData',
            'ceremonyStart', 'ceremonyEnd',
            'lateCount',
            'unattendedCount',
            'ontimeCount',
            'attendedCount'
        ));
    }
}
