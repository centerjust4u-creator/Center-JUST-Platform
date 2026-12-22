<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Instructor;
use LogicException;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    public function test_each_role_has_exactly_its_own_permissions(): void
    {
        foreach (Role::cases() as $role) {
            $user = $this->staff($role);
            foreach (Permission::cases() as $permission) {
                $expected = $role === Role::SuperAdministrator || in_array($permission, $role->permissions(), true);
                $this->assertSame($expected, $user->can($permission), "$role->value / $permission->value");
            }
        }
    }

    public function test_a_draft_course_is_visible_only_to_people_who_work_on_it(): void
    {
        $course = Course::firstWhere('slug', 'ai-law');
        $course->update(['status' => CourseStatus::Draft]);
        $assigned = $this->staff(Role::Instructor);
        $other = $this->staff(Role::Instructor);
        foreach ([$assigned, $other] as $user) {
            Instructor::create(['user_id' => $user->id, 'name_en' => $user->name, 'name_ar' => $user->name]);
        }
        $assigned->refresh()->instructor->courses()->attach($course);

        $this->actingAs($assigned)->get('/courses/ai-law')->assertOk()->assertSee('The course is not published');
        $this->actingAs($this->staff(Role::AcademicAdministrator))->get('/courses/ai-law')->assertOk();
        $this->actingAs($this->staff(Role::SuperAdministrator))->get('/courses/ai-law')->assertOk();
        foreach ([$other, $this->student(), $this->staff(Role::FinancialStaff), $this->staff(Role::SupportStaff)] as $user) {
            $this->actingAs($user->refresh())->get('/courses/ai-law')->assertNotFound();
        }
        $this->assertFalse($assigned->can('update', $course));
    }

    public function test_important_changes_are_recorded_without_secrets(): void
    {
        $owner = $this->staff(Role::SuperAdministrator);
        $this->actingAs($owner);
        $course = Course::firstWhere('slug', 'ai-law');
        $course->update(['price_egp' => 900]);
        $entry = AuditLog::where(['action' => 'updated', 'subject_id' => $course->id])->sole();
        $this->assertSame($owner->id, $entry->user_id);
        $this->assertNull($entry->changes['price_egp']['from']);

        $owner->update(['password' => 'a-new-password']);
        $entry = AuditLog::where(['action' => 'updated', 'subject_id' => $owner->id])->sole();
        $this->assertSame(['password' => 'changed'], $entry->changes);

        $this->assertDatabaseHas(AuditLog::class, ['action' => 'role-added', 'subject_id' => $owner->id]);
        $this->expectException(LogicException::class);
        $entry->delete();
    }
}
