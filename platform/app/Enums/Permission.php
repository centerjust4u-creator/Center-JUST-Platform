<?php

namespace App\Enums;

/** Everything a member of staff can be allowed to do. Role::permissions() says who gets what. */
enum Permission: string
{
    case ManageUsers = 'manage-users';
    case ManagePermissions = 'manage-permissions';
    case ViewStudents = 'view-students';
    case ManageStudents = 'manage-students';
    case ManageInstructors = 'manage-instructors';
    case ManageAcademicStructure = 'manage-academic-structure';
    case ManageCourses = 'manage-courses';
    case ManageLearningContent = 'manage-learning-content';
    case ManageQuestions = 'manage-questions';
    case ManageExams = 'manage-exams';
    case GradeExams = 'grade-exams';
    case ViewResults = 'view-results';
    case ManagePayments = 'manage-payments';
    case ViewFinancialReports = 'view-financial-reports';
    case ManageAnnouncements = 'manage-announcements';
    case ManageSupport = 'manage-support';
    case ManageSettings = 'manage-settings';
    case ManagePaymentInstructions = 'manage-payment-instructions';
    case ViewAuditLog = 'view-audit-log';

    /**
     * Permissions that let someone into the administration pages. The ones for lectures, questions and exams are not here,
     * because instructors have them too and use their own pages. The others wait for their pages in later phases.
     *
     * @return list<self>
     */
    public static function opensAdministration(): array
    {
        return [
            self::ManageUsers, self::ManagePermissions, self::ViewStudents, self::ManageStudents, self::ManageInstructors,
            self::ManageAcademicStructure, self::ManageCourses, self::ManageSupport, self::ManageSettings, self::ViewAuditLog,
            self::ManagePayments, self::ViewFinancialReports, self::ManagePaymentInstructions,
        ];
    }

    /** These two could be used to give oneself every other permission, so they stay with the super administrator. */
    public function canBeGiven(): bool
    {
        return ! in_array($this, [self::ManageUsers, self::ManagePermissions], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::ManageUsers => __('Add staff and choose their roles'),
            self::ManagePermissions => __('Change what each role may do'),
            self::ViewStudents => __('See the student list and details'),
            self::ManageStudents => __('Add, change and deactivate students, and open courses for them'),
            self::ManageInstructors => __('Manage instructor profiles'),
            self::ManageAcademicStructure => __('Manage academic years, subjects, chapters and topics'),
            self::ManageCourses => __('Manage all courses, prices and publication'),
            self::ManageLearningContent => __('Manage lectures and study materials'),
            self::ManageQuestions => __('Manage the question bank'),
            self::ManageExams => __('Create and publish exams'),
            self::GradeExams => __('Grade exam answers'),
            self::ViewResults => __('See exam results'),
            self::ManagePayments => __('Review and approve payments, which opens the course'),
            self::ViewFinancialReports => __('See payments and the money received'),
            self::ManageAnnouncements => __('Publish announcements'),
            self::ManageSupport => __('Answer course requests and messages'),
            self::ManageSettings => __('Change the contact details'),
            self::ManagePaymentInstructions => __('Change the account students send their payments to'),
            self::ViewAuditLog => __('See the activity record'),
        };
    }
}
