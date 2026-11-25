<?php

namespace App\Support;

/**
 * Catalogue of permissions and the default permission set of each built-in role.
 *
 * Reading branches, classrooms, courses, teachers and the teaching schedule is open to every
 * signed-in user, so those modules only have "manage" permissions.
 *
 * Roles are stored in the `roles` table and their permissions in `permission_role`; this class is
 * only the seed / sync source (see the roles migration and `php artisan app:sync-permissions`).
 */
final class Permissions
{
    public const SUPER_ADMIN = 'super_admin';
    public const BRANCH_ADMIN = 'branch_admin';
    public const REGISTRAR = 'registrar';
    public const ACCOUNTANT = 'accountant';
    public const TEACHER = 'teacher';
    public const STAFF = 'staff';

    /** slug => [group, label] */
    public const ALL = [
        'branches.manage' => ['School', 'Create, edit and delete branches'],
        'classrooms.manage' => ['School', 'Create, edit and delete classrooms'],
        'courses.manage' => ['School', 'Manage courses and course levels'],
        'teachers.manage' => ['School', 'Manage teachers'],
        'schedules.manage' => ['School', 'Manage the teaching schedule'],
        'terms.manage' => ['School', 'Manage academic terms'],
        'classes.view' => ['Classes', 'View classes and class student lists'],
        'classes.manage' => ['Classes', 'Create, edit and close classes'],
        'students.view' => ['Students', 'View students and their enrollments'],
        'students.manage' => ['Students', 'Register and edit students'],
        'enrollments.view' => ['Enrollments', 'View enrollments'],
        'enrollments.manage' => ['Enrollments', 'Enroll students and change enrollment status'],
        'enrollments.override_capacity' => ['Enrollments', 'Enroll into a FULL class (approved override)'],
        'enrollments.cross_branch' => ['Enrollments', 'Enroll a student into a class of another branch'],
        'payments.view' => ['Finance', 'View payments and invoices'],
        'payments.create' => ['Finance', 'Receive payments and issue invoices'],
        'payments.void' => ['Finance', 'Void (correct) a payment and its invoice'],
        'payments.refund' => ['Finance', 'Record refunds'],
        'reports.students' => ['Reports', 'Student and class capacity reports'],
        'reports.financial' => ['Reports', 'Financial reports'],
        'users.manage' => ['Administration', 'Manage user accounts'],
        'roles.manage' => ['Administration', 'Change role permissions'],
        'settings.manage' => ['Administration', 'Change school settings (name, logo, exchange rate)'],
        'audit_logs.view' => ['Administration', 'View the audit log'],
    ];

    /**
     * slug => [name, description, permissions]. The super admin implicitly has every permission.
     */
    public const ROLES = [
        self::SUPER_ADMIN => ['Super Admin', 'Full system access.', ['*']],
        self::BRANCH_ADMIN => ['Branch Admin', 'Manages the assigned branch: classrooms, classes, students, payments and reports.', [
            'classrooms.manage', 'schedules.manage', 'classes.view', 'classes.manage',
            'students.view', 'students.manage', 'enrollments.view', 'enrollments.manage', 'enrollments.override_capacity',
            'payments.view', 'payments.create', 'payments.void', 'payments.refund',
            'reports.students', 'reports.financial',
        ]],
        self::REGISTRAR => ['Registrar', 'Registers students and manages enrollments.', [
            'classes.view', 'students.view', 'students.manage', 'enrollments.view', 'enrollments.manage',
            'payments.view', 'reports.students',
        ]],
        self::ACCOUNTANT => ['Accountant', 'Receives payments, issues invoices and views financial reports.', [
            'classes.view', 'students.view', 'enrollments.view',
            'payments.view', 'payments.create', 'payments.void', 'payments.refund', 'reports.financial',
        ]],
        self::TEACHER => ['Teacher', 'Views assigned classes and their student lists.', [
            'classes.view',
        ]],
        self::STAFF => ['Staff (view only)', 'Read-only access to school data.', [
            'classes.view', 'students.view', 'enrollments.view',
        ]],
    ];

    /** Roles whose users must be assigned to one branch. */
    public const BRANCH_REQUIRED_ROLES = [self::BRANCH_ADMIN];

    /** Roles whose users must be linked to a teacher record. */
    public const TEACHER_REQUIRED_ROLES = [self::TEACHER];
}
