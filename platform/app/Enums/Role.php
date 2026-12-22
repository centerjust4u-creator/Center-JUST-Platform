<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdministrator = 'super-administrator';
    case AcademicAdministrator = 'academic-administrator';
    case Instructor = 'instructor';
    case FinancialStaff = 'financial-staff';
    case SupportStaff = 'support-staff';
    case Student = 'student';

    /**
     * The starting permissions of each role.
     *
     * The super administrator is allowed everything in AppServiceProvider, so the list is empty here.
     * Instructors hold their permissions only for the courses assigned to them; the policies check that.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdministrator, self::Student => [],
            self::AcademicAdministrator => [
                Permission::ManageAcademicStructure,
                Permission::ManageCourses,
                Permission::ManageLearningContent,
                Permission::ManageQuestions,
                Permission::ManageExams,
                Permission::GradeExams,
                Permission::ViewResults,
                Permission::ManageAnnouncements,
            ],
            self::Instructor => [
                Permission::ManageLearningContent,
                Permission::ManageQuestions,
                Permission::ManageExams,
                Permission::GradeExams,
                Permission::ViewResults,
            ],
            self::FinancialStaff => [Permission::ManagePayments, Permission::ViewFinancialReports],
            self::SupportStaff => [Permission::ViewStudents, Permission::ManageSupport],
        };
    }

    public function label(): string
    {
        return __(match ($this) {
            self::SuperAdministrator => 'Super Administrator',
            self::AcademicAdministrator => 'Academic Administrator',
            self::Instructor => 'Instructor',
            self::FinancialStaff => 'Financial Staff',
            self::SupportStaff => 'Support Staff',
            self::Student => 'Student',
        });
    }
}
