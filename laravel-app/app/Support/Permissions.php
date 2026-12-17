<?php

namespace App\Support;

/**
 * Catalogue of permissions and the default permission set of each built-in role.
 *
 * Reading branches, classrooms, courses, teachers and the teaching schedule is open to every
 * signed-in user (limited to their own branch), so those modules only have "manage" permissions.
 *
 * Roles are stored in the `roles` table and their permissions in `permission_role`; this class is
 * only the seed / sync source (see the roles migrations and `php artisan app:sync-permissions`).
 */
final class Permissions
{
    /** The one Director: every permission, every branch. */
    public const DIRECTOR = 'director';
    /** Runs one branch: classrooms, classes, schedules, students, finance and reports of that branch. */
    public const MANAGER = 'manager';
    /** Daily operations of one branch: registration + payment, schedules, student information. */
    public const ADMIN = 'admin';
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
     * slug => [name, description, permissions]. The Director implicitly has every permission.
     *
     * Courses, academic terms, users, roles, settings and the audit log are school-wide, so only the
     * Director manages them. Every other role works inside ONE branch (users.branch_id).
     */
    public const ROLES = [
        self::DIRECTOR => ['Director', 'Full access to all branches, reports and administration.', ['*']],
        self::MANAGER => ['Manager', 'Manages the assigned branch: classrooms, classes, schedules, students, payments and reports.', [
            'classrooms.manage', 'schedules.manage', 'classes.view', 'classes.manage',
            'students.view', 'students.manage', 'enrollments.view', 'enrollments.manage', 'enrollments.override_capacity',
            'payments.view', 'payments.create', 'payments.void', 'payments.refund',
            'reports.students', 'reports.financial',
        ]],
        self::ADMIN => ['Admin', 'Daily operations of the assigned branch: registers students, records payments, manages schedules.', [
            'schedules.manage', 'classes.view', 'students.view', 'students.manage', 'enrollments.view', 'enrollments.manage',
            'payments.view', 'payments.create', 'reports.students',
        ]],
        self::TEACHER => ['Teacher', 'Views assigned classes and their student lists.', [
            'classes.view',
        ]],
        self::STAFF => ['Staff (view only)', 'Read-only access to the data of the assigned branch.', [
            'classes.view', 'students.view', 'enrollments.view',
        ]],
    ];

    /** Every role except the Director must be assigned to exactly one branch. */
    public static function requiresBranch(?string $roleSlug): bool
    {
        return $roleSlug !== self::DIRECTOR;
    }

    /** Roles whose users must be linked to a teacher record. */
    public const TEACHER_REQUIRED_ROLES = [self::TEACHER];
}
