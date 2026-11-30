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
        ]);

        $teacher = Teacher::find($validated['teacher_id']);
        $timestamp = Carbon::parse($validated['date'])->setTime(6, 0, 0)->toDateTimeString();

        AttendanceLog::create([
            'teacher_id' => $teacher->id,
            'timestamp' => $timestamp,
            'status_code' => 0,
        ]);

        return redirect()->route('teachers.ceremony')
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
        if (!empty($selectedCategory)) {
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
        if (!empty($search)) {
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
        $ontimeCount   = $todayAttendanceCount; // atau hitung khusus jika ada log on‑time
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
        if (!empty($selectedCategory)) {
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
        if (!empty($search)) {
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
        $ontimeCount   = $todayAttendanceCount; // atau hitung khusus jika ada log on‑time
        $unattendedCount = $totalTeachers - $todayAttendanceCount; // guru yang belum hadir
        $attendedCount = $todayAttendanceCount;
        // Untuk view ceremony, gunakan nama yang sama dengan yang dipakai di blade
        $ontimeCount = $todayAttendanceCount;
        $attendedCount = $todayAttendanceCount;

        // Jam upacara, gunakan setting bila ada, fallback ke nilai default
        $ceremonyStart = function_exists('setting') ? setting('ceremony_start') : null;
        $ceremonyEnd   = function_exists('setting') ? setting('ceremony_end') : null;
        $ceremonyStart = $ceremonyStart ?? '06:00';
        $ceremonyEnd   = $ceremonyEnd   ?? '07:00';

        return view('teachers.ceremony', compact(
            'teachers',
            'selectedCategory',
            'selectedFingerprint',
            'search',
            'totalTeachers',
            'registeredFpCount',
            'unregisteredFpCount',
            'todayAttendanceCount',
            'ceremonyStart', 'ceremonyEnd',
            'unattendedCount',
            'ontimeCount',
            'attendedCount'
        ));
    }
}
