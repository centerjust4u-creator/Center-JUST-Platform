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
    case ViewAuditLog = 'view-audit-log';
}
