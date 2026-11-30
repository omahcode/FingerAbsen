@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-2 sm:px-4 lg:px-6 pb-20 sm:pb-12">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center text-white shadow-md shadow-blue-500/20 shrink-0">
                <i class="fas fa-sliders-h text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-gray-900 tracking-tight">
                    Pengaturan Jam & Sistem
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                    Kelola jam presensi, hari sekolah, mode layar TV, serta kalender libur & kegiatan.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('tv.index') }}" target="_blank" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 text-purple-700 font-bold px-3.5 py-2 rounded-xl text-xs sm:text-sm border border-purple-200 shadow-sm transition active:scale-95">
                <i class="fas fa-tv text-purple-600"></i>
                <span>Buka Layar TV</span>
            </a>
        </div>
    </div>

    <!-- Navigation Tabs (Mobile-Friendly Horizontal Scrollable) -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="flex gap-2 overflow-x-auto pb-2 scrollbar-none no-scrollbar text-xs sm:text-sm font-semibold" aria-label="Tabs" id="settings-tab-nav">
            <button type="button" onclick="switchSettingsTab('schedule')" id="tab-btn-schedule" class="tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-150 whitespace-nowrap bg-blue-600 text-white shadow-md shadow-blue-500/20">
                <i class="fas fa-clock text-xs"></i>
                <span>Jam & Hari Sekolah</span>
            </button>

            <button type="button" onclick="switchSettingsTab('tv')" id="tab-btn-tv" class="tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-150 whitespace-nowrap bg-white text-gray-700 hover:bg-gray-50 border border-gray-200">
                <i class="fas fa-tv text-purple-500 text-xs"></i>
                <span>Display Layar TV</span>
            </button>

            <button type="button" onclick="switchSettingsTab('events')" id="tab-btn-events" class="tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-150 whitespace-nowrap bg-white text-gray-700 hover:bg-gray-50 border border-gray-200">
                <i class="fas fa-campground text-emerald-500 text-xs"></i>
                <span>Hari Khusus & Libur</span>
                <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-emerald-800 font-mono">{{ $schoolEvents->count() }}</span>
            </button>

            <button type="button" onclick="switchSettingsTab('streak')" id="tab-btn-streak" class="tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-150 whitespace-nowrap bg-white text-gray-700 hover:bg-gray-50 border border-gray-200">
                <i class="fas fa-fire text-amber-500 text-xs"></i>
                <span>Simulasi Streak</span>
                @if($manualStreakStudents->count() > 0)
                <span class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-800 font-mono">{{ $manualStreakStudents->count() }}</span>
                @endif
            </button>
        </nav>
    </div>

    <!-- MAIN FORM: PENGATURAN JAM & TV MODE -->
    <form action="{{ route('settings.update') }}" method="POST" id="main-settings-form">
        @csrf

        <!-- ========================================== -->
        <!-- TAB 1: JAM & HARI SEKOLAH -->
        <!-- ========================================== -->
        <div id="tab-content-schedule" class="tab-content space-y-5">
            <!-- Identitas Lembaga / Sekolah -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-school"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Identitas Sekolah</h3>
                        <p class="text-xs text-gray-500">Nama resmi yang tercantum pada dokumen laporan presensi.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Nama Sekolah / Instansi</label>
                    <input 
                        type="text" 
                        name="school_name" 
                        value="{{ old('school_name', $settings['school_name']) }}" 
                        required 
                        placeholder="Contoh: SMK Negeri 1 Jakarta"
                        class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-300 rounded-xl text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition"
                    >
                </div>
            </div>

            <!-- Hari Efektif Masuk Sekolah -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold shrink-0">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-gray-900">Hari Efektif Masuk Sekolah</h3>
                            <p class="text-xs text-gray-500">Hari yang tidak dicentang otomatis dianggap libur (streak siswa aman).</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="setPresetDays([1,2,3,4,5])" class="text-xs font-semibold px-2.5 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg border border-blue-200 transition active:scale-95">
                            5 Hari (Sen-Jum)
                        </button>
                        <button type="button" onclick="setPresetDays([1,2,3,4,5,6])" class="text-xs font-semibold px-2.5 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg border border-indigo-200 transition active:scale-95">
                            6 Hari (Sen-Sab)
                        </button>
                    </div>
                </div>

                @php
                    $activeDays = $settings['school_days'] ?? [1, 2, 3, 4, 5];
                    $dayList = [
                        1 => ['name' => 'Senin', 'desc' => 'Sekolah'],
                        2 => ['name' => 'Selasa', 'desc' => 'Sekolah'],
                        3 => ['name' => 'Rabu', 'desc' => 'Sekolah'],
                        4 => ['name' => 'Kamis', 'desc' => 'Sekolah'],
                        5 => ['name' => 'Jumat', 'desc' => 'Sekolah'],
                        6 => ['name' => 'Sabtu', 'desc' => 'Weekend'],
                        0 => ['name' => 'Minggu', 'desc' => 'Weekend'],
                    ];
                @endphp

                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2.5">
                    @foreach($dayList as $dayKey => $dayInfo)
                    @php $isChecked = in_array($dayKey, $activeDays, false); @endphp
                    <label class="relative flex flex-col items-center justify-center p-3 rounded-xl border-2 cursor-pointer transition select-none text-center {{ $isChecked ? 'border-blue-500 bg-blue-50/60 shadow-sm' : 'border-gray-200 bg-gray-50 opacity-75' }} hover:border-blue-400">
                        <input 
                            type="checkbox" 
                            name="school_days[]" 
                            value="{{ $dayKey }}" 
                            class="day-checkbox sr-only"
                            {{ $isChecked ? 'checked' : '' }}
                            onchange="updateDayCardStyle(this)"
                        >
                        <div class="day-check-icon w-6 h-6 rounded-full flex items-center justify-center text-xs mb-1.5 {{ $isChecked ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-400' }}">
                            <i class="fas {{ $isChecked ? 'fa-check' : 'fa-times' }}"></i>
                        </div>
                        <span class="text-xs font-bold text-gray-900">{{ $dayInfo['name'] }}</span>
                        <span class="day-status-text text-[10px] font-semibold mt-0.5 {{ $isChecked ? 'text-blue-600' : 'text-gray-400' }}">
                            {{ $isChecked ? 'Masuk' : 'Libur' }}
                        </span>
                    </label>
                    @endforeach
                </div>
            </div>

            <!-- Rentang Jam Absen Masuk -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold shrink-0">
                            <i class="fas fa-sign-in-alt"></i>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-gray-900">Rentang Jam Absen Masuk</h3>
                            <p class="text-xs text-gray-500">Jam buka mesin masuk dan batas toleransi keterlambatan siswa.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hidden sm:inline-block">
                        Presensi Masuk
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="far fa-clock text-emerald-500 mr-1"></i> Jam Mulai Buka Masuk
                        </label>
                        <input 
                            type="time" 
                            name="checkin_start" 
                            value="{{ old('checkin_start', $settings['checkin_start']) }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Mesin mulai menerima tap (Contoh: 06:00).</p>
                    </div>

                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-check-circle text-emerald-500 mr-1"></i> Batas Tepat Waktu
                        </label>
                        <input 
                            type="time" 
                            name="checkin_end" 
                            value="{{ old('checkin_end', $settings['checkin_end']) }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Lewat dari jam ini dihitung terlambat (Contoh: 07:15).</p>
                    </div>

                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-exclamation-triangle text-amber-500 mr-1"></i> Batas Akhir Masuk
                        </label>
                        <input 
                            type="time" 
                            name="checkin_late_end" 
                            value="{{ old('checkin_late_end', $settings['checkin_late_end']) }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Maksimal toleransi masuk terlambat (Contoh: 08:30).</p>
                    </div>
                </div>
            </div>

            <!-- Rentang Jam Absen Pulang -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm font-bold shrink-0">
                            <i class="fas fa-sign-out-alt"></i>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-gray-900">Rentang Jam Absen Pulang</h3>
                            <p class="text-xs text-gray-500">Waktu siswa mulai diizinkan melakukan tap fingerprint pulang sekolah.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hidden sm:inline-block">
                        Presensi Pulang
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="far fa-clock text-rose-500 mr-1"></i> Jam Mulai Boleh Pulang
                        </label>
                        <input 
                            type="time" 
                            name="checkout_start" 
                            value="{{ old('checkout_start', $settings['checkout_start']) }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-rose-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Status otomatis berubah menjadi Pulang (Contoh: 14:00).</p>
                    </div>

                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-door-closed text-rose-500 mr-1"></i> Batas Akhir Absen Pulang
                        </label>
                        <input 
                            type="time" 
                            name="checkout_end" 
                            value="{{ old('checkout_end', $settings['checkout_end']) }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-rose-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Batas mesin menutup absensi hari ini (Contoh: 18:00).</p>
                    </div>
                </div>
            </div>

            <!-- Rentang Jam Presensi Upacara Guru -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100 border-l-4 border-l-amber-500">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold shrink-0">
                            <i class="fas fa-flag"></i>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-gray-900">Batas Jam Presensi Upacara Dewan Guru</h3>
                            <p class="text-xs text-gray-500">Batas jam pelaksanaan upacara bendera hari Senin atau kegiatan apel dewan guru.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hidden sm:inline-block">
                        Upacara Guru
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-3">
                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="far fa-clock text-amber-500 mr-1"></i> Jam Mulai Upacara
                        </label>
                        <input 
                            type="time" 
                            name="ceremony_start" 
                            value="{{ old('ceremony_start', $settings['ceremony_start'] ?? '06:00') }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-amber-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Presensi upacara dibuka (Contoh: 06:00).</p>
                    </div>

                    <div class="bg-gray-50/80 p-3 rounded-xl border border-gray-200/80">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-flag-checkered text-amber-500 mr-1"></i> Batas Akhir Upacara (Tepat Waktu)
                        </label>
                        <input 
                            type="time" 
                            name="ceremony_end" 
                            value="{{ old('ceremony_end', $settings['ceremony_end'] ?? '07:00') }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-amber-500 focus:outline-none"
                        >
                        <p class="text-[11px] text-gray-400 mt-1">Lewat dari jam ini dihitung lewat jam / terlambat upacara (Contoh: 07:00).</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100">
                    <label class="flex items-start gap-2.5 cursor-pointer select-none">
                        <input 
                            type="checkbox" 
                            name="ceremony_strict" 
                            value="1" 
                            class="rounded border-gray-300 text-amber-600 focus:ring-amber-500 h-4 w-4 mt-0.5"
                            {{ old('ceremony_strict', $settings['ceremony_strict'] ?? '1') == '1' ? 'checked' : '' }}
                        >
                        <div>
                            <span class="text-xs font-bold text-gray-800 block">
                                Batas Ketat Mesin (Hanya Menerima Tap di Jam 06:00 - 07:00)
                            </span>
                            <span class="text-[11px] text-gray-500 block mt-0.5">
                                Mesin fingerprint khusus guru otomatis mengabaikan/menolak tap di luar batas jam upacara agar data presensi upacara akurat.
                            </span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Tombol Simpan Form Tab 1 -->
            <div class="flex justify-end pt-2">
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-blue-500/20 transition active:scale-95 text-sm">
                    <i class="fas fa-save"></i>
                    <span>Simpan Pengaturan Jadwal</span>
                </button>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: MODE LAYAR TV -->
        <!-- ========================================== -->
        <div id="tab-content-tv" class="tab-content hidden space-y-5">
            <!-- Header Sambutan TV -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-heading"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Teks Sambutan Header TV</h3>
                        <p class="text-xs text-gray-500">Judul besar dan subjudul yang muncul di bagian atas layar TV absensi.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Judul Utama TV</label>
                        <input 
                            type="text" 
                            name="tv_title" 
                            value="{{ old('tv_title', $settings['tv_title']) }}" 
                            placeholder="Contoh: SELAMAT DATANG DI JURUSAN PPLG"
                            class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-300 rounded-xl text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-purple-500 focus:outline-none transition"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Subjudul TV</label>
                        <input 
                            type="text" 
                            name="tv_subtitle" 
                            value="{{ old('tv_subtitle', $settings['tv_subtitle']) }}" 
                            placeholder="Contoh: Sistem Informasi Presensi Biometrik"
                            class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-300 rounded-xl text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-purple-500 focus:outline-none transition"
                        >
                    </div>
                </div>
            </div>

            <!-- Running Text Pengumuman -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Running Text (Teks Berjalan Pengumuman)</h3>
                        <p class="text-xs text-gray-500">Teks berjalan di footer layar mode TV untuk motivasi atau info penting.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">
                            <i class="fas fa-calendar-day text-emerald-500 mr-1"></i> Running Text Hari Efektif Sekolah
                        </label>
                        <input 
                            type="text" 
                            name="tv_running_text" 
                            value="{{ old('tv_running_text', $settings['tv_running_text']) }}" 
                            placeholder="Contoh: Selamat Datang! Batas absensi masuk tepat waktu adalah pukul 07:15 WIB. Tingkatkan kedisiplinan!"
                            class="w-full py-2.5 px-3.5 bg-gray-50 border border-gray-300 rounded-xl text-sm text-gray-900 focus:bg-white focus:ring-2 focus:ring-purple-500 focus:outline-none transition"
                        >
                    </div>

                    <div class="bg-indigo-50/60 p-3.5 rounded-xl border border-indigo-200">
                        <label class="block text-xs font-bold text-indigo-900 mb-1.5 flex items-center justify-between">
                            <span><i class="fas fa-umbrella-beach text-indigo-600 mr-1"></i> Running Text Khusus Hari Libur / Akhir Pekan</span>
                            <span class="bg-indigo-200 text-indigo-800 text-[10px] font-bold px-2 py-0.5 rounded">Otomatis Ganti Saat Libur</span>
                        </label>
                        <input 
                            type="text" 
                            name="tv_weekend_text" 
                            value="{{ old('tv_weekend_text', $settings['tv_weekend_text'] ?? 'Selamat Berakhir Pekan! Manfaatkan waktu istirahat bersama keluarga...') }}" 
                            placeholder="Ucapan santai saat hari libur..."
                            class="w-full py-2.5 px-3.5 bg-white border border-indigo-300 rounded-xl text-sm text-gray-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition"
                        >
                    </div>
                </div>
            </div>

            <!-- Tampilan Carousel & Tema TV -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-palette"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Tema & Durasi Slide Layar TV</h3>
                        <p class="text-xs text-gray-500">Konfigurasi visual dan perpindahan slide carousel otomatis.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Durasi Slide -->
                    <div class="bg-gray-50/80 p-3.5 rounded-xl border border-gray-200">
                        <label class="block text-xs font-bold text-gray-700 mb-1 flex items-center justify-between">
                            <span><i class="fas fa-stopwatch text-indigo-500 mr-1"></i> Durasi Tiap Slide (Carousel)</span>
                        </label>
                        <div class="relative mt-1">
                            <input 
                                type="number" 
                                id="tv_slide_interval_input"
                                name="tv_slide_interval" 
                                min="3" 
                                max="600" 
                                value="{{ old('tv_slide_interval', $settings['tv_slide_interval']) }}" 
                                required 
                                class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-purple-500 focus:outline-none"
                            >
                            <span class="absolute right-3 top-2 text-xs text-gray-400 font-medium">detik</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                            <span class="text-[11px] text-gray-500 font-medium">Pilih Cepat:</span>
                            <button type="button" onclick="setSlideInterval(10)" class="text-[11px] bg-white hover:bg-purple-50 text-purple-700 font-semibold px-2 py-0.5 rounded border border-purple-200 transition">10s</button>
                            <button type="button" onclick="setSlideInterval(15)" class="text-[11px] bg-white hover:bg-purple-50 text-purple-700 font-semibold px-2 py-0.5 rounded border border-purple-200 transition">15s</button>
                            <button type="button" onclick="setSlideInterval(20)" class="text-[11px] bg-white hover:bg-purple-50 text-purple-700 font-semibold px-2 py-0.5 rounded border border-purple-200 transition">20s</button>
                            <button type="button" onclick="setSlideInterval(30)" class="text-[11px] bg-white hover:bg-purple-50 text-purple-700 font-semibold px-2 py-0.5 rounded border border-purple-200 transition">30s</button>
                            <button type="button" onclick="setSlideInterval(60)" class="text-[11px] bg-white hover:bg-purple-50 text-purple-700 font-semibold px-2 py-0.5 rounded border border-purple-200 transition">1m</button>
                        </div>
                    </div>

                    <!-- Tema Tampilan & Fullscreen -->
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">
                                <i class="fas fa-adjust text-purple-600 mr-1"></i> Mode Tema Tampilan Layar TV
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center p-2.5 bg-white border-2 rounded-xl cursor-pointer transition {{ ($settings['tv_theme'] ?? 'dark') !== 'light' ? 'border-purple-600 bg-purple-50/30' : 'border-gray-200 hover:border-purple-300' }}">
                                    <input type="radio" name="tv_theme" value="dark" {{ ($settings['tv_theme'] ?? 'dark') !== 'light' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 focus:ring-purple-500">
                                    <div class="ml-2">
                                        <span class="text-xs font-bold text-gray-800 flex items-center gap-1"><i class="fas fa-moon text-indigo-500"></i> Dark Mode</span>
                                        <span class="text-[10px] text-gray-400 block">Cyber Glow</span>
                                    </div>
                                </label>

                                <label class="flex items-center p-2.5 bg-white border-2 rounded-xl cursor-pointer transition {{ ($settings['tv_theme'] ?? 'dark') === 'light' ? 'border-purple-600 bg-purple-50/30' : 'border-gray-200 hover:border-purple-300' }}">
                                    <input type="radio" name="tv_theme" value="light" {{ ($settings['tv_theme'] ?? 'dark') === 'light' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 focus:ring-purple-500">
                                    <div class="ml-2">
                                        <span class="text-xs font-bold text-gray-800 flex items-center gap-1"><i class="fas fa-sun text-amber-500"></i> Light Mode</span>
                                        <span class="text-[10px] text-gray-400 block">Clean & Cerah</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <label class="flex items-center p-2.5 bg-indigo-50/70 border border-indigo-200 rounded-xl cursor-pointer hover:bg-indigo-50 transition">
                            <input type="checkbox" name="tv_auto_fullscreen" value="1" {{ ($settings['tv_auto_fullscreen'] ?? '1') == '1' ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500">
                            <div class="ml-2.5">
                                <span class="text-xs font-bold text-indigo-900 flex items-center">
                                    <i class="fas fa-expand-arrows-alt text-indigo-600 mr-1"></i> Otomatis Layar Penuh (Auto Fullscreen)
                                </span>
                                <p class="text-[10px] text-indigo-700/80">Fullscreen saat layar dibuka atau pertama di-klik.</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Gamifikasi & Skema Poin Kehadiran -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Gamifikasi & Skema Poin Kehadiran</h3>
                        <p class="text-xs text-gray-500">Sistem pemberian poin untuk peringkat podium leaderboard TV.</p>
                    </div>
                </div>

                <div class="bg-amber-50/60 border border-amber-200 rounded-xl p-4 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-amber-900 mb-2">Metode Perhitungan Poin:</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-start p-3 bg-white border-2 rounded-xl cursor-pointer transition {{ ($settings['tv_point_mode'] ?? 'tiered') === 'tiered' ? 'border-amber-500 bg-amber-50/30' : 'border-gray-200 hover:border-amber-300' }}">
                                <input type="radio" name="tv_point_mode" value="tiered" {{ ($settings['tv_point_mode'] ?? 'tiered') === 'tiered' ? 'checked' : '' }} class="mt-0.5 w-4 h-4 text-amber-600 focus:ring-amber-500">
                                <div class="ml-2.5">
                                    <span class="text-xs font-bold text-gray-800 block">Poin Bertingkat Dinamis</span>
                                    <p class="text-[11px] text-gray-500 mt-0.5">Makin pagi datang, makin tinggi poin yang didapat (Gradasi waktu menit ke menit).</p>
                                </div>
                            </label>

                            <label class="flex items-start p-3 bg-white border-2 rounded-xl cursor-pointer transition {{ ($settings['tv_point_mode'] ?? 'tiered') === 'flat' ? 'border-amber-500 bg-amber-50/30' : 'border-gray-200 hover:border-amber-300' }}">
                                <input type="radio" name="tv_point_mode" value="flat" {{ ($settings['tv_point_mode'] ?? 'tiered') === 'flat' ? 'checked' : '' }} class="mt-0.5 w-4 h-4 text-amber-600 focus:ring-amber-500">
                                <div class="ml-2.5">
                                    <span class="text-xs font-bold text-gray-800 block">Poin Rata (Flat)</span>
                                    <p class="text-[11px] text-gray-500 mt-0.5">Semua siswa yang datang tepat waktu mendapat nilai poin sama.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2 border-t border-amber-200/60">
                        <div>
                            <label class="block text-xs font-bold text-amber-900 mb-1">
                                <i class="fas fa-star text-amber-500 mr-1"></i> Poin Maksimal (Datang Paling Awal)
                            </label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="tv_points_ontime" 
                                    min="1" 
                                    max="100" 
                                    value="{{ old('tv_points_ontime', $settings['tv_points_ontime'] ?? '11') }}" 
                                    required 
                                    class="w-full py-2 px-3 bg-white border border-amber-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-amber-500 focus:outline-none"
                                >
                                <span class="absolute right-3 top-2 text-xs text-amber-600 font-bold">pt</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-amber-900 mb-1">
                                <i class="fas fa-clock text-rose-500 mr-1"></i> Poin Terlambat (Lewat Batas Jam)
                            </label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="tv_points_late" 
                                    min="0" 
                                    max="100" 
                                    value="{{ old('tv_points_late', $settings['tv_points_late'] ?? '0') }}" 
                                    required 
                                    class="w-full py-2 px-3 bg-white border border-amber-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-amber-500 focus:outline-none"
                                >
                                <span class="absolute right-3 top-2 text-xs text-rose-600 font-bold">pt</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide yang Ditampilkan di TV -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Slide yang Ditampilkan di Layar TV</h3>
                        <p class="text-xs text-gray-500">Pilih slide mana saja yang ingin diputar dalam rotasi layar TV.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <label class="flex items-center p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-purple-50/70 hover:border-purple-300 transition">
                        <input type="checkbox" name="tv_show_welcome" value="1" {{ $settings['tv_show_welcome'] == '1' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 rounded border-gray-300 focus:ring-purple-500">
                        <div class="ml-2.5">
                            <span class="text-xs font-bold text-gray-800 block">1. Sambutan</span>
                            <span class="text-[10px] text-gray-400">Header & Jam</span>
                        </div>
                    </label>

                    <label class="flex items-center p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-purple-50/70 hover:border-purple-300 transition">
                        <input type="checkbox" name="tv_show_daily" value="1" {{ $settings['tv_show_daily'] == '1' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 rounded border-gray-300 focus:ring-purple-500">
                        <div class="ml-2.5">
                            <span class="text-xs font-bold text-gray-800 block">2. Kehadiran Hari Ini</span>
                            <span class="text-[10px] text-gray-400">Log Realtime</span>
                        </div>
                    </label>

                    <label class="flex items-center p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-purple-50/70 hover:border-purple-300 transition">
                        <input type="checkbox" name="tv_show_weekly" value="1" {{ $settings['tv_show_weekly'] == '1' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 rounded border-gray-300 focus:ring-purple-500">
                        <div class="ml-2.5">
                            <span class="text-xs font-bold text-gray-800 block">3. Peringkat Minggu</span>
                            <span class="text-[10px] text-gray-400">Top Mingguan</span>
                        </div>
                    </label>

                    <label class="flex items-center p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-purple-50/70 hover:border-purple-300 transition">
                        <input type="checkbox" name="tv_show_monthly" value="1" {{ $settings['tv_show_monthly'] == '1' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 rounded border-gray-300 focus:ring-purple-500">
                        <div class="ml-2.5">
                            <span class="text-xs font-bold text-gray-800 block">4. Peringkat Bulan</span>
                            <span class="text-[10px] text-gray-400">Top Bulanan</span>
                        </div>
                    </label>

                    <label class="flex items-center p-3 bg-gray-50 border border-gray-200 rounded-xl cursor-pointer hover:bg-purple-50/70 hover:border-purple-300 transition">
                        <input type="checkbox" name="tv_show_hof" value="1" {{ $settings['tv_show_hof'] == '1' ? 'checked' : '' }} class="w-4 h-4 text-purple-600 rounded border-gray-300 focus:ring-purple-500">
                        <div class="ml-2.5">
                            <span class="text-xs font-bold text-gray-800 block">5. Hall of Fame</span>
                            <span class="text-[10px] text-gray-400">Streak Abadi</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Tombol Simpan Form Tab 2 -->
            <div class="flex justify-end pt-2">
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-purple-500/20 transition active:scale-95 text-sm">
                    <i class="fas fa-save"></i>
                    <span>Simpan Pengaturan TV</span>
                </button>
            </div>
        </div>

        <!-- STICKY ACTION BAR FOR MOBILE / DESKTOP (Tab 1 & 2) -->
        <div id="sticky-save-bar" class="fixed bottom-0 left-0 right-0 z-40 bg-white/90 backdrop-blur-md border-t border-gray-200 p-3 sm:hidden flex items-center justify-between shadow-2xl">
            <span class="text-xs font-bold text-gray-700">Perubahan Pengaturan</span>
            <button type="submit" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold py-2 px-5 rounded-xl shadow transition active:scale-95">
                <i class="fas fa-save"></i>
                <span>Simpan</span>
            </button>
        </div>
    </form>

    <!-- ========================================== -->
    <!-- TAB 3: HARI KHUSUS & LIBUR SEKOLAH -->
    <!-- ========================================== -->
    <div id="tab-content-events" class="tab-content hidden space-y-5">
        <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-campground"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Jadwal Kemah / Ekspram & Libur Sekolah</h3>
                        <p class="text-xs text-gray-500">Streak kehadiran siswa yang bersangkutan otomatis terlindungi dan tidak akan putus.</p>
                    </div>
                </div>
            </div>

            <!-- Tombol Preset Cepat (Quick Actions) -->
            <div class="mb-5 bg-emerald-50/70 border border-emerald-200/80 p-3.5 rounded-xl">
                <div class="text-xs font-bold text-emerald-900 uppercase tracking-wider mb-2 flex items-center">
                    <i class="fas fa-magic text-emerald-600 mr-1.5"></i> Preset Cepat (Otomatis Isi Formulir):
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <button type="button" onclick="fillEventPreset('kemah_10')" class="text-left p-2.5 bg-white hover:bg-emerald-100 text-emerald-900 font-bold rounded-lg border border-emerald-300 text-xs shadow-sm transition active:scale-95">
                        🏕️ Kemah Kelas 10 (3 Hari)
                    </button>
                    <button type="button" onclick="fillEventPreset('kemah_11')" class="text-left p-2.5 bg-white hover:bg-emerald-100 text-emerald-900 font-bold rounded-lg border border-emerald-300 text-xs shadow-sm transition active:scale-95">
                        🏕️ Kemah Kelas 11 (3 Hari)
                    </button>
                    <button type="button" onclick="fillEventPreset('libur_1w')" class="text-left p-2.5 bg-white hover:bg-emerald-100 text-emerald-900 font-bold rounded-lg border border-emerald-300 text-xs shadow-sm transition active:scale-95">
                        🏖️ Libur Sekolah 1 Minggu
                    </button>
                    <button type="button" onclick="fillEventPreset('libur_2w')" class="text-left p-2.5 bg-white hover:bg-emerald-100 text-emerald-900 font-bold rounded-lg border border-emerald-300 text-xs shadow-sm transition active:scale-95">
                        🏖️ Libur Semester 2 Minggu
                    </button>
                </div>
            </div>

            <!-- Form Tambah Hari Khusus / Libur -->
            <form action="{{ route('school-events.store') }}" method="POST" id="form-school-event" class="space-y-4 mb-6 bg-slate-50 p-4 sm:p-5 rounded-xl border border-slate-200">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-5">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-tag text-emerald-600 mr-1"></i> Nama Kegiatan / Libur:
                        </label>
                        <input 
                            type="text" 
                            name="title" 
                            id="event_title" 
                            required 
                            placeholder="Contoh: Kemah Blok Pramuka Kelas 10" 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        >
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-info-circle text-blue-500 mr-1"></i> Jenis Acara:
                        </label>
                        <select name="type" id="event_type" required class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="event">🏕️ Kegiatan / Kemah / Ekspram</option>
                            <option value="holiday">🏖️ Libur Sekolah</option>
                            <option value="dispensation">📋 Dispensasi Khusus</option>
                        </select>
                    </div>

                    <div class="md:col-span-4">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-users text-indigo-500 mr-1"></i> Berlaku Untuk:
                        </label>
                        <select name="target_type" id="event_target_type" required onchange="handleTargetTypeChange(this.value)" class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="grade">Khusus Tingkat Kelas (10, 11, atau 12)</option>
                            <option value="all">Semua Siswa (Seluruh Sekolah)</option>
                            <option value="class">Khusus Kelas Tertentu</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-3" id="grade_level_wrapper">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-layer-group text-purple-600 mr-1"></i> Pilih Tingkat:
                        </label>
                        <select name="grade_level" id="event_grade_level" class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="10">Kelas 10 (Sepuluh)</option>
                            <option value="11">Kelas 11 (Sebelas)</option>
                            <option value="12">Kelas 12 (Dua Belas)</option>
                        </select>
                    </div>

                    <div class="md:col-span-3 hidden" id="class_picker_wrapper">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-chalkboard text-purple-600 mr-1"></i> Pilih Kelas:
                        </label>
                        <select name="school_class_id" id="event_school_class_id" class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-calendar-day text-emerald-600 mr-1"></i> Tanggal Mulai:
                        </label>
                        <input 
                            type="date" 
                            name="start_date" 
                            id="event_start_date" 
                            value="{{ date('Y-m-d') }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        >
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            <i class="fas fa-calendar-check text-emerald-600 mr-1"></i> Tanggal Selesai:
                        </label>
                        <input 
                            type="date" 
                            name="end_date" 
                            id="event_end_date" 
                            value="{{ date('Y-m-d') }}" 
                            required 
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        >
                    </div>

                    <div class="md:col-span-3">
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-lg text-sm shadow transition flex items-center justify-center gap-1.5 active:scale-95">
                            <i class="fas fa-plus-circle"></i> Tambah Jadwal
                        </button>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <label class="flex items-center cursor-pointer select-none">
                        <input type="checkbox" name="preserve_streak" value="1" checked class="w-4 h-4 text-emerald-600 rounded border-gray-300 focus:ring-emerald-500">
                        <span class="ml-2 text-xs font-bold text-gray-700 flex items-center">
                            <i class="fas fa-shield-alt text-emerald-600 mr-1"></i> Lindungi Streak Siswa
                            <span class="text-[11px] font-normal text-gray-500 ml-1 hidden sm:inline">(Tidak memutus rekor kehadiran)</span>
                        </span>
                    </label>
                    <div class="w-full sm:w-auto">
                        <input 
                            type="text" 
                            name="description" 
                            id="event_description" 
                            placeholder="Keterangan tambahan (opsional)" 
                            class="w-full sm:w-72 py-1.5 px-3 text-xs bg-white border border-gray-300 rounded-lg text-gray-700 focus:ring-1 focus:ring-emerald-500 focus:outline-none"
                        >
                    </div>
                </div>
            </form>

            <!-- Tabel / Card List Daftar Hari Khusus & Libur -->
            <div>
                <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-3 flex items-center justify-between">
                    <span>Daftar Hari Khusus & Libur Terjadwal ({{ $schoolEvents->count() }})</span>
                </h4>

                @if($schoolEvents->count() > 0)
                <!-- Responsive View: Table for Desktop, Card List for Mobile -->
                <div class="hidden sm:block overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-left text-xs text-gray-600">
                        <thead class="bg-slate-100 text-gray-700 uppercase font-semibold text-[10px]">
                            <tr>
                                <th class="p-3">Kegiatan / Libur</th>
                                <th class="p-3">Sasaran</th>
                                <th class="p-3">Rentang Tanggal</th>
                                <th class="p-3 text-center">Durasi</th>
                                <th class="p-3 text-center">Status</th>
                                <th class="p-3 text-center">Streak</th>
                                <th class="p-3 text-center w-20">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @php
                                $todayStr = \Carbon\Carbon::today('Asia/Jakarta')->toDateString();
                            @endphp
                            @foreach($schoolEvents as $event)
                            @php
                                $startStr = $event->start_date ? $event->start_date->toDateString() : '';
                                $endStr = $event->end_date ? $event->end_date->toDateString() : '';
                                $isActive = ($startStr <= $todayStr && $endStr >= $todayStr);
                                $isUpcoming = ($startStr > $todayStr);
                                $durationDays = $event->start_date && $event->end_date 
                                    ? $event->start_date->diffInDays($event->end_date) + 1 
                                    : 1;
                            @endphp
                            <tr class="hover:bg-slate-50 transition {{ $isActive ? 'bg-emerald-50/40' : '' }}">
                                <td class="p-3">
                                    <div class="font-bold text-gray-800 text-xs flex items-center gap-1.5">
                                        @if($event->type === 'holiday')
                                            <span>🏖️</span>
                                        @elseif($event->type === 'event')
                                            <span>🏕️</span>
                                        @else
                                            <span>📋</span>
                                        @endif
                                        {{ $event->title }}
                                    </div>
                                    @if($event->description)
                                        <div class="text-[10px] text-gray-400 mt-0.5">{{ $event->description }}</div>
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if($event->target_type === 'all')
                                        <span class="bg-teal-100 text-teal-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Semua Siswa</span>
                                    @elseif($event->target_type === 'grade')
                                        <span class="bg-indigo-100 text-indigo-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Kelas {{ $event->grade_level }}</span>
                                    @elseif($event->target_type === 'class')
                                        <span class="bg-purple-100 text-purple-800 font-bold px-2 py-0.5 rounded-full text-[10px]">{{ $event->schoolClass->name ?? 'Kelas Khusus' }}</span>
                                    @endif
                                </td>
                                <td class="p-3 whitespace-nowrap font-medium text-gray-700">
                                    {{ $event->start_date ? $event->start_date->translatedFormat('d M Y') : '-' }} s/d {{ $event->end_date ? $event->end_date->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="p-3 text-center font-bold font-mono text-gray-700">
                                    {{ $durationDays }} Hari
                                </td>
                                <td class="p-3 text-center whitespace-nowrap">
                                    @if($isActive)
                                        <span class="bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-full text-[10px]">● Berlangsung</span>
                                    @elseif($isUpcoming)
                                        <span class="bg-blue-100 text-blue-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Akan Datang</span>
                                    @else
                                        <span class="bg-gray-100 text-gray-500 font-medium px-2 py-0.5 rounded-full text-[10px]">Selesai</span>
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    @if($event->preserve_streak)
                                        <span class="text-emerald-600 font-semibold text-[11px]"><i class="fas fa-shield-alt"></i> Aman</span>
                                    @else
                                        <span class="text-gray-400 text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    <form action="{{ route('school-events.destroy', $event->id) }}" method="POST" data-confirm="Hapus jadwal hari khusus '{{ $event->title }}'?" data-title="Hapus Hari Khusus" data-danger="true" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-1.5 rounded-lg text-xs transition" title="Hapus">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="sm:hidden space-y-2.5">
                    @foreach($schoolEvents as $event)
                    @php
                        $startStr = $event->start_date ? $event->start_date->toDateString() : '';
                        $endStr = $event->end_date ? $event->end_date->toDateString() : '';
                        $isActive = ($startStr <= $todayStr && $endStr >= $todayStr);
                    @endphp
                    <div class="bg-white p-3.5 rounded-xl border border-gray-200 shadow-sm {{ $isActive ? 'border-l-4 border-l-emerald-500 bg-emerald-50/20' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h5 class="font-bold text-gray-900 text-xs">{{ $event->title }}</h5>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    {{ $event->start_date ? $event->start_date->format('d M') : '-' }} - {{ $event->end_date ? $event->end_date->format('d M Y') : '-' }}
                                </p>
                            </div>
                            <form action="{{ route('school-events.destroy', $event->id) }}" method="POST" data-confirm="Hapus jadwal '{{ $event->title }}'?" data-title="Hapus Hari Khusus" data-danger="true">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 bg-red-50 p-1.5 rounded-lg text-xs">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </div>
                        <div class="flex items-center gap-2 mt-2 pt-2 border-t border-gray-100 text-[10px]">
                            <span class="px-2 py-0.5 rounded bg-gray-100 font-bold text-gray-700">
                                {{ $event->target_type === 'all' ? 'Semua Siswa' : ($event->target_type === 'grade' ? 'Kelas '.$event->grade_level : ($event->schoolClass->name ?? 'Kelas')) }}
                            </span>
                            @if($event->preserve_streak)
                            <span class="text-emerald-700 font-semibold"><i class="fas fa-shield-alt"></i> Streak Aman</span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-center py-6 bg-slate-50 rounded-xl border border-dashed border-slate-200 text-xs text-gray-400">
                    <i class="fas fa-calendar-times text-2xl text-gray-300 block mb-1.5"></i>
                    Belum ada jadwal hari khusus, kegiatan kemah, atau libur panjang yang ditambahkan.
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 4: SIMULASI & UJI COBA STREAK -->
    <!-- ========================================== -->
    <div id="tab-content-streak" class="tab-content hidden space-y-5">
        <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm border border-gray-100">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="fas fa-flask"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900">Uji Coba & Simulasi Streak Siswa (Mode TV)</h3>
                        <p class="text-xs text-gray-500">Isi streak manual untuk menguji tampilan podium juara (Juara 1, 2, 3) di layar TV.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('settings.manual_streak.simulate_top3') }}" method="POST" data-confirm="Buat data simulasi otomatis untuk 3 siswa (Streak 15, 12, 10 hari) agar podium TV langsung terisi?" data-title="Simulasi Cepat Top 3" data-icon="question">
                        @csrf
                        <button type="submit" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5 active:scale-95 shadow-sm">
                            <i class="fas fa-magic text-indigo-600"></i> ⚡ Simulasi Top 3
                        </button>
                    </form>

                    @if($manualStreakStudents->count() > 0)
                    <form action="{{ route('settings.manual_streak.reset') }}" method="POST" data-confirm="Reset semua streak simulasi siswa kembali ke 0?" data-title="Reset Semua Streak" data-danger="true" data-icon="warning">
                        @csrf
                        <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5 active:scale-95 shadow-sm">
                            <i class="fas fa-trash-alt text-red-600"></i> Reset ({{ $manualStreakStudents->count() }})
                        </button>
                    </form>
                    @endif
                </div>
            </div>

            <!-- Form Tambah / Update Streak Siswa -->
            <form action="{{ route('settings.manual_streak.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end mb-6 bg-slate-50 p-4 rounded-xl border border-slate-200">
                @csrf
                <div class="md:col-span-6">
                    <label class="block text-xs font-bold text-gray-700 mb-1">
                        <i class="fas fa-user-graduate text-blue-500 mr-1"></i> Pilih Siswa:
                    </label>
                    <select name="student_id" required class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="">-- Pilih Siswa yang Ingin Diuji --</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">
                                {{ $st->name }} ({{ $st->schoolClass->name ?? '-' }}) {{ $st->manual_streak > 0 ? "— [{$st->manual_streak} Hari]" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-gray-700 mb-1">
                        <i class="fas fa-fire text-amber-500 mr-1"></i> Jumlah Streak (Hari):
                    </label>
                    <div class="relative">
                        <input 
                            type="number" 
                            name="manual_streak" 
                            min="0" 
                            max="365" 
                            value="10" 
                            required 
                            placeholder="Contoh: 10"
                            class="w-full py-2 px-3 bg-white border border-gray-300 rounded-lg text-sm text-gray-900 font-mono font-bold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        >
                        <span class="absolute right-3 top-2 text-xs text-gray-400 font-medium">hari</span>
                    </div>
                </div>

                <div class="md:col-span-3">
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-lg shadow-sm transition text-sm flex items-center justify-center gap-1.5 active:scale-95">
                        <i class="fas fa-plus-circle"></i> Terapkan Streak
                    </button>
                </div>
            </form>

            <!-- Daftar Siswa yang Memiliki Manual Streak -->
            @if($manualStreakStudents->count() > 0)
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2 flex items-center">
                    <i class="fas fa-list-ol text-indigo-500 mr-1.5"></i> Siswa dengan Streak Simulasi Aktif ({{ $manualStreakStudents->count() }}):
                </h4>
                <div class="overflow-x-auto border border-gray-200 rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-100 text-gray-700 font-bold border-b">
                                <th class="p-2.5 w-12 text-center">#</th>
                                <th class="p-2.5">Nama Siswa</th>
                                <th class="p-2.5">Kelas</th>
                                <th class="p-2.5 text-center">Streak Simulasi</th>
                                <th class="p-2.5 text-center">Poin Tambahan</th>
                                <th class="p-2.5 text-center w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($manualStreakStudents as $index => $ms)
                            <tr class="hover:bg-indigo-50/40 transition">
                                <td class="p-2.5 text-center font-mono font-bold text-indigo-600">#{{ $index + 1 }}</td>
                                <td class="p-2.5 font-bold text-gray-800">{{ $ms->name }}</td>
                                <td class="p-2.5 text-gray-500">{{ $ms->schoolClass->name ?? '-' }}</td>
                                <td class="p-2.5 text-center">
                                    <span class="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full font-mono text-[11px] inline-flex items-center gap-1">
                                        <i class="fas fa-fire text-amber-500 text-[10px]"></i> {{ $ms->manual_streak }} Hari
                                    </span>
                                </td>
                                <td class="p-2.5 text-center font-mono font-bold text-emerald-600">+{{ $ms->manual_streak * ((int)($settings['tv_points_ontime'] ?? 10)) }} pt</td>
                                <td class="p-2.5 text-center">
                                    <form action="{{ route('settings.manual_streak.reset') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $ms->id }}">
                                        <button type="submit" class="text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 px-2 py-1 rounded text-[11px] font-semibold transition" title="Hapus Streak">
                                            <i class="fas fa-times mr-0.5"></i> Reset
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @else
            <div class="text-center py-5 bg-gray-50 rounded-xl border border-dashed border-gray-200 text-xs text-gray-400">
                <i class="fas fa-info-circle mr-1"></i> Belum ada streak simulasi manual yang diatur.
            </div>
            @endif
        </div>
    </div>
</div>

<script>
    // Tab Switching Logic with Persistence & URL Hash Support
    function switchSettingsTab(tabKey) {
        const tabs = ['schedule', 'tv', 'events', 'streak'];
        tabs.forEach(t => {
            const btn = document.getElementById(`tab-btn-${t}`);
            const content = document.getElementById(`tab-content-${t}`);
            if (!btn || !content) return;

            if (t === tabKey) {
                content.classList.remove('hidden');
                btn.className = 'tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-150 whitespace-nowrap bg-blue-600 text-white shadow-md shadow-blue-500/20';
            } else {
                content.classList.add('hidden');
                btn.className = 'tab-btn flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-150 whitespace-nowrap bg-white text-gray-700 hover:bg-gray-50 border border-gray-200';
            }
        });

        // Hide/Show Sticky Save Bar based on tab (only for form tabs schedule & tv)
        const stickyBar = document.getElementById('sticky-save-bar');
        if (stickyBar) {
            if (tabKey === 'schedule' || tabKey === 'tv') {
                stickyBar.classList.remove('hidden');
            } else {
                stickyBar.classList.add('hidden');
            }
        }

        window.location.hash = tabKey;
        try {
            localStorage.setItem('active_settings_tab', tabKey);
        } catch (e) {}
    }

    // Auto-restore active tab on page load
    document.addEventListener('DOMContentLoaded', function() {
        const hash = window.location.hash.replace('#', '');
        const savedTab = localStorage.getItem('active_settings_tab');
        const initialTab = ['schedule', 'tv', 'events', 'streak'].includes(hash) 
            ? hash 
            : (['schedule', 'tv', 'events', 'streak'].includes(savedTab) ? savedTab : 'schedule');
        switchSettingsTab(initialTab);
    });

    // Helper functions
    function updateDayCardStyle(checkbox) {
        const label = checkbox.closest('label');
        if (!label) return;
        const iconDiv = label.querySelector('.day-check-icon');
        const icon = iconDiv ? iconDiv.querySelector('i') : null;
        const textSpan = label.querySelector('.day-status-text');

        if (checkbox.checked) {
            label.classList.remove('border-gray-200', 'bg-gray-50', 'opacity-75');
            label.classList.add('border-blue-500', 'bg-blue-50/60', 'shadow-sm');
            if (iconDiv) {
                iconDiv.classList.remove('bg-gray-200', 'text-gray-400');
                iconDiv.classList.add('bg-blue-600', 'text-white');
            }
            if (icon) {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-check');
            }
            if (textSpan) {
                textSpan.classList.remove('text-gray-400');
                textSpan.classList.add('text-blue-600');
                textSpan.textContent = 'Masuk';
            }
        } else {
            label.classList.remove('border-blue-500', 'bg-blue-50/60', 'shadow-sm');
            label.classList.add('border-gray-200', 'bg-gray-50', 'opacity-75');
            if (iconDiv) {
                iconDiv.classList.remove('bg-blue-600', 'text-white');
                iconDiv.classList.add('bg-gray-200', 'text-gray-400');
            }
            if (icon) {
                icon.classList.remove('fa-check');
                icon.classList.add('fa-times');
            }
            if (textSpan) {
                textSpan.classList.remove('text-blue-600');
                textSpan.classList.add('text-gray-400');
                textSpan.textContent = 'Libur';
            }
        }
    }

    function setPresetDays(activeDays) {
        document.querySelectorAll('.day-checkbox').forEach(cb => {
            const val = parseInt(cb.value, 10);
            cb.checked = activeDays.includes(val);
            updateDayCardStyle(cb);
        });
    }

    function setSlideInterval(sec) {
        const input = document.getElementById('tv_slide_interval_input');
        if (input) {
            input.value = sec;
            input.classList.add('ring-2', 'ring-purple-500');
            setTimeout(() => input.classList.remove('ring-2', 'ring-purple-500'), 600);
        }
    }

    function handleTargetTypeChange(val) {
        const gradeWrapper = document.getElementById('grade_level_wrapper');
        const classWrapper = document.getElementById('class_picker_wrapper');

        if (val === 'grade') {
            gradeWrapper.classList.remove('hidden');
            classWrapper.classList.add('hidden');
        } else if (val === 'class') {
            gradeWrapper.classList.add('hidden');
            classWrapper.classList.remove('hidden');
        } else {
            gradeWrapper.classList.add('hidden');
            classWrapper.classList.add('hidden');
        }
    }

    function fillEventPreset(preset) {
        const today = new Date();
        const formatDate = (d) => {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        const titleInput = document.getElementById('event_title');
        const typeSelect = document.getElementById('event_type');
        const targetTypeSelect = document.getElementById('event_target_type');
        const gradeSelect = document.getElementById('event_grade_level');
        const startDateInput = document.getElementById('event_start_date');
        const endDateInput = document.getElementById('event_end_date');
        const descInput = document.getElementById('event_description');

        const startDate = new Date(today);
        let endDate = new Date(today);

        if (preset === 'kemah_10') {
            titleInput.value = 'Kemah Pramuka / Ekspram Kelas 10';
            typeSelect.value = 'event';
            targetTypeSelect.value = 'grade';
            gradeSelect.value = '10';
            endDate.setDate(startDate.getDate() + 2);
            if (descInput) descInput.value = 'Kegiatan Kemah Khusus Kelas 10 (Streak kelas 10 tetap terjaga)';
        } else if (preset === 'kemah_11') {
            titleInput.value = 'Kemah / Kegiatan Luar Kelas 11';
            typeSelect.value = 'event';
            targetTypeSelect.value = 'grade';
            gradeSelect.value = '11';
            endDate.setDate(startDate.getDate() + 2);
            if (descInput) descInput.value = 'Kegiatan Khusus Kelas 11 (Streak kelas 11 tetap terjaga)';
        } else if (preset === 'libur_1w') {
            titleInput.value = 'Libur Sekolah (1 Minggu)';
            typeSelect.value = 'holiday';
            targetTypeSelect.value = 'all';
            endDate.setDate(startDate.getDate() + 6);
            if (descInput) descInput.value = 'Libur sekolah bersama 1 minggu (Streak semua siswa aman)';
        } else if (preset === 'libur_2w') {
            titleInput.value = 'Libur Semester / Panjang (2 Minggu)';
            typeSelect.value = 'holiday';
            targetTypeSelect.value = 'all';
            endDate.setDate(startDate.getDate() + 13);
            if (descInput) descInput.value = 'Libur sekolah bersama 2 minggu (Streak semua siswa aman)';
        }

        startDateInput.value = formatDate(startDate);
        endDateInput.value = formatDate(endDate);
        handleTargetTypeChange(targetTypeSelect.value);

        const form = document.getElementById('form-school-event');
        if (form) {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            form.classList.add('ring-2', 'ring-emerald-500');
            setTimeout(() => form.classList.remove('ring-2', 'ring-emerald-500'), 1000);
        }
    }
</script>
@endsection
