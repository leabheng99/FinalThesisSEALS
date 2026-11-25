import { createRouter, createWebHistory } from 'vue-router';

import Signin from '@/components/auth/Signin.vue';
import Profile from '@/components/auth/Profile.vue';

import Navbar from '@/components/includes/Navbar.vue';
import LeftSidebar from '@/components/includes/LeftSidebar.vue';
import Footer from '@/components/includes/Footer.vue';

import Dashboard from '@/components/pages/Dashboard.vue';
import BranchIndex from '@/components/pages/BranchIndex.vue';
import BranchCreate from '@/components/pages/BranchCreate.vue';
import BranchEdit from '@/components/pages/BranchEdit.vue';
import BranchShow from '@/components/pages/BranchShow.vue';
import ClassroomIndex from '@/components/pages/ClassroomIndex.vue';
import ClassroomCreate from '@/components/pages/ClassroomCreate.vue';
import ClassroomEdit from '@/components/pages/ClassroomEdit.vue';
import ClassroomShow from '@/components/pages/ClassroomShow.vue';
import UserIndex from '@/components/pages/UserIndex.vue';
import CourseIndex from '@/components/pages/CourseIndex.vue';
import TeacherIndex from '@/components/pages/TeacherIndex.vue';
import TeacherShow from '@/components/pages/TeacherShow.vue';
import ScheduleIndex from '@/components/pages/ScheduleIndex.vue';
import ScheduleCreate from '@/components/pages/ScheduleCreate.vue';
import ScheduleEdit from '@/components/pages/ScheduleEdit.vue';

// Larger, less frequently used screens are loaded on demand
const AcademicTermIndex = () => import('@/components/pages/AcademicTermIndex.vue');
const ClassIndex = () => import('@/components/pages/ClassIndex.vue');
const ClassCreate = () => import('@/components/pages/ClassCreate.vue');
const ClassEdit = () => import('@/components/pages/ClassEdit.vue');
const ClassShow = () => import('@/components/pages/ClassShow.vue');
const StudentIndex = () => import('@/components/pages/StudentIndex.vue');
const StudentCreate = () => import('@/components/pages/StudentCreate.vue');
const StudentEdit = () => import('@/components/pages/StudentEdit.vue');
const StudentShow = () => import('@/components/pages/StudentShow.vue');
const PaymentIndex = () => import('@/components/pages/PaymentIndex.vue');
const InvoicePrint = () => import('@/components/pages/InvoicePrint.vue');
const ReportIndex = () => import('@/components/pages/ReportIndex.vue');
const RoleIndex = () => import('@/components/pages/RoleIndex.vue');
const SettingIndex = () => import('@/components/pages/SettingIndex.vue');
const AuditLogIndex = () => import('@/components/pages/AuditLogIndex.vue');

// Authenticated page: AdminLTE layout (navbar + sidebar + footer) around the page component.
// meta.permission: a permission slug, or an array (any of them is enough).
function page(path, name, component, meta = {}, props = false) {
  return {
    path,
    name,
    components: { default: component, navbar: Navbar, left_sidebar: LeftSidebar, footer: Footer },
    props: { default: props },
    meta: { requiresAuth: true, layout: 'admin', ...meta },
  };
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'auth.signin',
      component: Signin,
      meta: { guestOnly: true, title: 'Sign In' },
    },

    page('/dashboard', 'dashboard', Dashboard, { title: 'Dashboard' }),
    page('/profile', 'profile', Profile, { title: 'Profile' }),

    // School structure (read for everyone signed in)
    page('/branches', 'branches', BranchIndex, { title: 'Branches' }),
    page('/branches/create', 'branches.create', BranchCreate, { title: 'Add Branch', permission: 'branches.manage' }),
    page('/branches/:id(\\d+)', 'branches.show', BranchShow, { title: 'Branch Details' }, true),
    page('/branches/:id(\\d+)/edit', 'branches.edit', BranchEdit, { title: 'Edit Branch', permission: 'branches.manage' }, true),

    page('/classrooms', 'classrooms', ClassroomIndex, { title: 'Classrooms' }),
    page('/classrooms/create', 'classrooms.create', ClassroomCreate, { title: 'Add Classroom', permission: 'classrooms.manage' }),
    page('/classrooms/:id(\\d+)', 'classrooms.show', ClassroomShow, { title: 'Classroom Details' }, true),
    page('/classrooms/:id(\\d+)/edit', 'classrooms.edit', ClassroomEdit, { title: 'Edit Classroom', permission: 'classrooms.manage' }, true),

    page('/courses', 'courses', CourseIndex, { title: 'Courses' }),
    page('/terms', 'terms', AcademicTermIndex, { title: 'Academic Terms' }),

    page('/teachers', 'teachers', TeacherIndex, { title: 'Teachers' }),
    page('/teachers/:id(\\d+)', 'teachers.show', TeacherShow, { title: 'Teacher Details' }, true),

    page('/schedules', 'schedules', ScheduleIndex, { title: 'Teaching Schedule' }),
    page('/schedules/create', 'schedules.create', ScheduleCreate, { title: 'Add Teaching Session', permission: 'schedules.manage' }),
    page('/schedules/:id(\\d+)/edit', 'schedules.edit', ScheduleEdit, { title: 'Edit Teaching Session', permission: 'schedules.manage' }, true),

    // Classes and students
    page('/classes', 'classes', ClassIndex, { title: 'Classes', permission: 'classes.view' }),
    page('/classes/create', 'classes.create', ClassCreate, { title: 'Add Class', permission: 'classes.manage' }),
    page('/classes/:id(\\d+)', 'classes.show', ClassShow, { title: 'Class Details', permission: 'classes.view' }, true),
    page('/classes/:id(\\d+)/edit', 'classes.edit', ClassEdit, { title: 'Edit Class', permission: 'classes.manage' }, true),

    page('/students', 'students', StudentIndex, { title: 'Students', permission: 'students.view' }),
    page('/students/create', 'students.create', StudentCreate, { title: 'Register Student', permission: 'students.manage' }),
    page('/students/:id(\\d+)', 'students.show', StudentShow, { title: 'Student Details', permission: 'students.view' }, true),
    page('/students/:id(\\d+)/edit', 'students.edit', StudentEdit, { title: 'Edit Student', permission: 'students.manage' }, true),

    // Finance
    page('/payments', 'payments', PaymentIndex, { title: 'Payments & Invoices', permission: 'payments.view' }),
    {
      // Printable invoice: no sidebar / navbar
      path: '/invoices/:id(\\d+)/print',
      name: 'invoices.print',
      component: InvoicePrint,
      props: true,
      meta: { requiresAuth: true, layout: 'print', title: 'Invoice', permission: 'payments.view' },
    },

    page('/reports', 'reports', ReportIndex, { title: 'Reports', permission: ['reports.students', 'reports.financial'] }),

    // Administration
    page('/users', 'users', UserIndex, { title: 'Users', permission: 'users.manage' }),
    page('/roles', 'roles', RoleIndex, { title: 'Roles & Permissions', permission: ['roles.manage', 'users.manage'] }),
    page('/settings', 'settings', SettingIndex, { title: 'School Settings', permission: 'settings.manage' }),
    page('/audit-logs', 'audit-logs', AuditLogIndex, { title: 'Audit Log', permission: 'audit_logs.view' }),

    { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
  ],
  scrollBehavior: () => ({ top: 0 }),
});

export default router;
