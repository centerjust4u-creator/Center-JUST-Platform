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

    /**
     * The roles of people who work for the center.
     *
     * @return list<self>
     */
    public static function staff(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role !== self::Student));
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdministrator => __('Controls everything, including staff and permissions.'),
            self::AcademicAdministrator => __('Looks after years, subjects, courses, lectures and exams.'),
            self::Instructor => __('Teaches, and works only on the courses chosen for them.'),
            self::FinancialStaff => __('Reviews payments and sees financial reports.'),
            self::SupportStaff => __('Answers requests and sees student details.'),
            self::Student => __('Studies in the learning portal.'),
        };
    }
}
