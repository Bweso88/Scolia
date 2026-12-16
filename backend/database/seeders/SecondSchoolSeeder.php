<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\AnnouncementTarget;
use App\Models\AttendanceRecord;
use App\Models\BehaviorObservation;
use App\Models\Homework;
use App\Models\Plan;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Subject;
use App\Models\Subscription;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\Tenant;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/**
 * Deuxième école de démonstration, à seeder en plus de DemoSeeder : sert
 * uniquement à prouver visuellement la marque blanche (deux écoles, deux
 * identités de couleur) sur des captures d'écran — jamais destiné à la
 * production.
 *
 * Identifiants (mot de passe identique) :
 *   - direction@saintexupery.test
 *   - prof@saintexupery.test
 *   - parent@saintexupery.test
 *   Mot de passe : demo1234
 */
class SecondSchoolSeeder extends Seeder
{
    private const PASSWORD = 'demo1234';

    public function run(): void
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Collège Saint-Exupéry',
            'slug' => 'saint-exupery',
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        $schoolYear = SchoolYear::factory()->for($tenant)->create();

        $tenant->settings()->create([
            'display_name' => 'Collège Saint-Exupéry',
            'primary_color' => '#0F766E',
            'secondary_color' => '#F97316',
            'phone' => '+242 06 111 11 11',
            'email' => 'contact@saintexupery.test',
            'address' => 'Avenue de la Paix, Brazzaville',
            'current_school_year_id' => $schoolYear->id,
        ]);

        $plan = Plan::firstOrCreate(
            ['code' => 'standard'],
            [
                'name' => 'Standard',
                'max_students' => 500,
                'price_amount' => 350000,
                'price_currency' => 'XAF',
                'billing_period' => 'yearly',
                'is_active' => true,
            ]
        );

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => now()->startOfYear(),
            'current_period_end' => now()->addYear(),
            'students_count_cache' => 2,
        ]);

        $class = SchoolClass::factory()->for($tenant)->for($schoolYear, 'schoolYear')->create(['name' => 'CE2']);

        $maths = Subject::factory()->for($tenant)->create(['name' => 'Mathématiques']);
        $sciences = Subject::factory()->for($tenant)->create(['name' => 'Sciences']);

        $directionUser = User::factory()->for($tenant)->create([
            'name' => 'Grâce Mouanda',
            'email' => 'direction@saintexupery.test',
            'password' => Hash::make(self::PASSWORD),
        ]);
        $directionUser->assignRole('school_admin');

        $teacherUser = User::factory()->for($tenant)->create([
            'name' => 'Serge Ngoma',
            'email' => 'prof@saintexupery.test',
            'password' => Hash::make(self::PASSWORD),
        ]);
        $teacherUser->assignRole('teacher');

        $teacher = Teacher::factory()->for($tenant)->create(['user_id' => $teacherUser->id]);

        TeacherAssignment::create([
            'tenant_id' => $tenant->id,
            'teacher_id' => $teacher->id,
            'school_class_id' => $class->id,
            'subject_id' => $maths->id,
        ]);

        $class->update(['homeroom_teacher_id' => $teacher->id]);

        $parentUser = User::factory()->for($tenant)->create([
            'name' => 'Christelle Bemba',
            'email' => 'parent@saintexupery.test',
            'password' => Hash::make(self::PASSWORD),
        ]);
        $parentUser->assignRole('parent');

        $child = Student::factory()->for($tenant)->for($class, 'schoolClass')->create([
            'first_name' => 'Exauce',
            'last_name' => 'Bemba',
            'gender' => 'm',
            'activated_at' => now(),
        ]);
        StudentGuardian::create([
            'tenant_id' => $tenant->id,
            'student_id' => $child->id,
            'user_id' => $parentUser->id,
            'relationship_type' => 'mère',
            'is_primary_contact' => true,
        ]);

        $secondChild = Student::factory()->for($tenant)->for($class, 'schoolClass')->create([
            'first_name' => 'Divine',
            'last_name' => 'Bemba',
            'gender' => 'f',
            'activated_at' => now(),
        ]);
        StudentGuardian::create([
            'tenant_id' => $tenant->id,
            'student_id' => $secondChild->id,
            'user_id' => $parentUser->id,
            'relationship_type' => 'mère',
            'is_primary_contact' => true,
        ]);

        Homework::factory()->for($tenant)->create([
            'school_class_id' => $class->id,
            'subject_id' => $maths->id,
            'teacher_id' => $teacher->id,
            'title' => 'Problèmes de partage',
            'instructions' => 'Exercices 10 à 15, page 48.',
            'due_date' => today()->addDays(3),
        ]);

        Homework::factory()->for($tenant)->create([
            'school_class_id' => $class->id,
            'subject_id' => $sciences->id,
            'teacher_id' => $teacher->id,
            'title' => 'Le cycle de l\'eau',
            'instructions' => 'Dessiner le schéma vu en classe.',
            'due_date' => today()->addWeek(),
        ]);

        BehaviorObservation::factory()->for($tenant)->create([
            'student_id' => $child->id,
            'author_user_id' => $teacherUser->id,
            'category' => 'positive',
            'title' => 'Excellent esprit d\'équipe',
            'description' => "Exauce a très bien collaboré pendant le travail de groupe en sciences.",
        ]);

        AttendanceRecord::factory()->for($tenant)->create([
            'student_id' => $secondChild->id,
            'type' => 'absence',
            'date' => today()->subDay(),
            'recorded_by_user_id' => $teacherUser->id,
        ]);

        $announcement = Announcement::factory()->for($tenant)->create([
            'author_user_id' => $directionUser->id,
            'title' => 'Journée portes ouvertes',
            'body' => "Les portes ouvertes du collège auront lieu le 15 décembre, de 9h à 13h.",
        ]);
        AnnouncementTarget::create([
            'tenant_id' => $tenant->id,
            'announcement_id' => $announcement->id,
            'target_type' => 'all',
        ]);

        TimetableSlot::factory()->for($tenant)->create([
            'school_class_id' => $class->id,
            'subject_id' => $maths->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => now()->dayOfWeekIso,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $this->command?->info(
            'Deuxième école de démo créée — direction@saintexupery.test / prof@saintexupery.test / parent@saintexupery.test (mot de passe : '.self::PASSWORD.')'
        );
    }
}
