<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentApiTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $major = Major::create(['name' => 'Pengembangan Perangkat Lunak']);
        $this->class = SchoolClass::create(['name' => 'XII PPLG 1', 'major_id' => $major->id]);

        $this->student = Student::create([
            'name' => 'Ahmad Fajar',
            'nis' => '102938',
            'device_user_id' => '102938',
            'school_class_id' => $this->class->id,
            'privilege' => '0',
            'parent_phone' => '081234567890',
        ]);
    }

    public function test_check_nis_endpoint_returns_student_data(): void
    {
        $response = $this->postJson('/api/parent/check-nis', [
            'nis' => '102938',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'found' => true,
                'student' => [
                    'id' => $this->student->id,
                    'name' => 'Ahmad Fajar',
                    'class_name' => 'XII PPLG 1',
                ],
            ]);
    }

    public function test_check_nis_endpoint_returns_404_when_not_found(): void
    {
        $response = $this->postJson('/api/parent/check-nis', [
            'nis' => '999999',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'found' => false,
            ]);
    }

    public function test_login_endpoint_authenticates_student(): void
    {
        $response = $this->postJson('/api/parent/login', [
            'nis' => '102938',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'student' => [
                    'id' => $this->student->id,
                    'name' => 'Ahmad Fajar',
                ],
            ]);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_dashboard_endpoint_returns_attendance_status(): void
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        AttendanceLog::create([
            'student_id' => $this->student->id,
            'device_user_id' => $this->student->device_user_id,
            'timestamp' => "{$today} 06:45:00",
            'status_code' => 0,
        ]);

        $response = $this->withHeaders([
            'X-Student-Id' => $this->student->id,
        ])->getJson('/api/parent/dashboard');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'student' => [
                    'id' => $this->student->id,
                    'name' => 'Ahmad Fajar',
                ],
                'today' => [
                    'arrival' => [
                        'status' => 'ontime',
                        'label' => 'Hadir Tepat Waktu',
                    ],
                ],
            ]);
    }

    public function test_monthly_attendance_endpoint(): void
    {
        $response = $this->withHeaders([
            'X-Student-Id' => $this->student->id,
        ])->getJson('/api/parent/monthly?month='.Carbon::today('Asia/Jakarta')->format('Y-m'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'selected_month',
                'statistics' => [
                    'hadir_tepat_waktu',
                    'hadir_terlambat',
                    'total_hadir',
                    'izin_sakit',
                    'alpha',
                ],
                'days',
            ]);
    }

    public function test_store_permission_endpoint(): void
    {
        $response = $this->withHeaders([
            'X-Student-Id' => $this->student->id,
        ])->postJson('/api/parent/permission', [
            'date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'type' => 'Sakit',
            'notes' => 'Demam tinggi dan istirahat dokter',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'type' => 'Sakit',
                    'status' => 'disetujui',
                ],
            ]);

        $this->assertDatabaseHas('student_permissions', [
            'student_id' => $this->student->id,
            'type' => 'Sakit',
            'notes' => 'Demam tinggi dan istirahat dokter',
        ]);
    }
}
