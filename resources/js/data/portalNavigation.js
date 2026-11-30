import { can, canAny, hasAdminAreaAccess, hasFinanceAccess, isAdminUtama } from '../permissions.js'

const AREA_BY_ROLE = {
  admin_utama: 'admin',
  admin: 'admin',
  operator: 'admin',
  kepala_sekolah: 'kepala',
  guru: 'guru',
  wali_murid: 'wali',
  bendahara: 'finance',
  bendahara_lpi: 'finance',
  bendahara_sma: 'finance',
}

const TEACHER_MANAGE = ['teachers.create', 'teachers.update', 'teachers.delete']
const STUDENT_MANAGE = ['students.create', 'students.update', 'students.delete', 'students.import', 'students.export']
const CLASSROOM_MANAGE = ['classrooms.create', 'classrooms.update', 'classrooms.delete']
const SUBJECT_MANAGE = ['subjects.create', 'subjects.update', 'subjects.delete']
const SCHEDULE_MANAGE = ['schedules.create', 'schedules.update', 'schedules.delete']
const SETTINGS_ACCESS = [
  'settings.site.manage', 'settings.landing.manage', 'settings.homepage.manage',
  'content.news.view', 'content.news.update',
  'content.gallery.view', 'content.gallery.update',
  'content.structure.view', 'content.structure.update',
]
const PPDB_ACCESS = [
  'ppdb.registrations.view', 'ppdb.registrations.update', 'ppdb.registrations.delete', 'ppdb.registrations.export',
]
const PPDB_WAVES_ACCESS = ['ppdb.waves.view', 'ppdb.waves.create', 'ppdb.waves.update', 'ppdb.waves.delete']

function areaOf(user) {
  return AREA_BY_ROLE[user?.role] || null
}

export function getPortalNavigation(user) {
  const area = areaOf(user)
  const items = []

  const push = (item) => {
    if (item.adminOnly && !isAdminUtama(user)) return
    if (item.area && item.area !== area) return
    if (item.permission && !can(user, item.permission)) return
    if (item.permissions && !canAny(user, item.permissions)) return
    if (item.when && !item.when(user)) return
    items.push(item)
  }

  push({ to: '/app/admin', icon: 'dashboard', label: 'Dashboard', area: 'admin', when: (u) => hasAdminAreaAccess(u) })
  push({ to: '/app/operator/akun', icon: 'manage_accounts', label: 'Akun & Hak Akses', area: 'admin', permission: 'users.view' })
  push({ to: '/app/admin/students?status=aktif', icon: 'school', label: 'Data Santri', area: 'admin', permissions: STUDENT_MANAGE })
  push({ to: '/app/admin/teachers', icon: 'person', label: 'Data Guru', area: 'admin', permissions: TEACHER_MANAGE })
  push({ to: '/app/kepala/guru', icon: 'person', label: 'Data Guru', area: 'kepala', permission: 'teachers.view' })
  push({ to: '/app/admin/kelas', icon: 'meeting_room', label: 'Kelas', area: 'admin', permissions: CLASSROOM_MANAGE })
  push({ to: '/app/admin/mapel', icon: 'menu_book', label: 'Mata Pelajaran', area: 'admin', permissions: SUBJECT_MANAGE })
  push({ to: '/app/admin/schedules', icon: 'calendar_month', label: 'Jadwal Pelajaran', area: 'admin', permissions: SCHEDULE_MANAGE })
  push({ to: '/app/bendahara', icon: 'account_balance_wallet', label: 'Keuangan', when: (u) => hasFinanceAccess(u) && can(u, 'finance.view') })
  push({ to: '/app/admin/ppdb', icon: 'groups', label: 'PPDB', permissions: PPDB_ACCESS })
  push({ to: '/app/admin/settings?tab=ppdb', icon: 'edit_note', label: 'PPDB & Gelombang', permissions: PPDB_WAVES_ACCESS })
  push({ to: '/app/admin/settings', icon: 'settings', label: 'Pengaturan', area: 'admin', permissions: SETTINGS_ACCESS })
  push({ to: '/app/admin/activity-logs', icon: 'history', label: 'Log Aktivitas', area: 'admin', permission: 'logs.view', adminOnly: true })

  push({ to: '/app/guru', icon: 'dashboard', label: 'Dashboard', area: 'guru' })
  push({ to: '/app/guru/jadwal', icon: 'calendar_month', label: 'Jadwal Mengajar', area: 'guru' })
  push({ to: '/app/guru/absensi', icon: 'fact_check', label: 'Absensi', area: 'guru' })
  push({ to: '/app/guru/nilai', icon: 'edit_note', label: 'Input Nilai', area: 'guru' })
  push({ to: '/app/guru/akhlak', icon: 'diversity_3', label: 'Kesejahteraan Santri', area: 'guru', when: (u) => u?.can_manage_akhlak === true })

  push({ to: '/app/wali-murid', icon: 'dashboard', label: 'Dashboard', area: 'wali' })
  push({ to: '/app/wali-murid/nilai', icon: 'school', label: 'Nilai Anak', area: 'wali' })
  push({ to: '/app/wali-murid/surat', icon: 'mail', label: 'Surat Masuk', area: 'wali' })
  push({ to: '/app/wali-murid/pertemuan', icon: 'groups', label: 'Pertemuan', area: 'wali' })
  push({ to: '/app/wali-murid/akhlak', icon: 'diversity_3', label: 'Akhlak & Izin', area: 'wali', permission: 'welfare.view' })

  const seen = new Set()
  return items.filter((item) => {
    const key = item.to + '|' + item.label
    if (seen.has(key)) return false
    seen.add(key)
    return true
  })
}

export function isNavActive(route, item) {
  const path = route.path
  const to = item.to.split('?')[0]
  if (to === '/app/admin') return path === '/app/admin'
  if (to === '/app/guru') return path === '/app/guru'
  if (to === '/app/wali-murid') return path === '/app/wali-murid'
  if (to === '/app/bendahara') return path === '/app/bendahara' || path.startsWith('/app/bendahara/')
  return path === to || path.startsWith(to + '/')
}
