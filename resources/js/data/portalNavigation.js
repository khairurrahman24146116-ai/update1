import { can } from '../permissions.js'

export function getPortalNavigation(user) {
  const role = user?.role
  const items = []

  const push = (item) => {
    if (item.permission && !can(user, item.permission)) return
    if (item.roles && !item.roles.includes(role)) return
    items.push(item)
  }

  push({ to: '/app/admin', icon: 'dashboard', label: 'Dashboard', roles: ['admin_utama', 'admin'] })
  push({ to: '/app/operator/akun', icon: 'manage_accounts', label: 'Akun & Hak Akses', roles: ['admin_utama', 'operator'], permission: 'users.view' })
  push({ to: '/app/admin/students?status=aktif', icon: 'school', label: 'Data Santri', roles: ['admin_utama', 'admin'], permission: 'students.view' })
  push({ to: '/app/admin/teachers', icon: 'person', label: 'Data Guru', roles: ['admin_utama', 'admin', 'operator'], permission: 'teachers.view' })
  push({ to: '/app/kepala/guru', icon: 'person', label: 'Data Guru', roles: ['kepala_sekolah'], permission: 'teachers.view' })
  push({ to: '/app/admin/kelas', icon: 'meeting_room', label: 'Kelas', roles: ['admin_utama', 'admin'], permission: 'classrooms.view' })
  push({ to: '/app/admin/mapel', icon: 'menu_book', label: 'Mata Pelajaran', roles: ['admin_utama', 'admin'], permission: 'subjects.view' })
  push({ to: '/app/admin/schedules', icon: 'calendar_month', label: 'Jadwal Pelajaran', roles: ['admin_utama', 'admin'], permission: 'schedules.view' })
  push({ to: '/app/bendahara', icon: 'account_balance_wallet', label: 'Keuangan', roles: ['admin_utama', 'admin', 'bendahara_lpi', 'bendahara_sma'], permission: 'finance.view' })
  push({ to: '/app/admin/settings', icon: 'settings', label: 'Pengaturan', roles: ['admin_utama', 'admin'], permission: 'settings.site.manage' })

  push({ to: '/app/guru', icon: 'dashboard', label: 'Dashboard', roles: ['guru'] })
  push({ to: '/app/guru/jadwal', icon: 'calendar_month', label: 'Jadwal Mengajar', roles: ['guru'] })
  push({ to: '/app/guru/absensi', icon: 'fact_check', label: 'Absensi', roles: ['guru'] })
  push({ to: '/app/guru/nilai', icon: 'edit_note', label: 'Input Nilai', roles: ['guru'] })
  push({ to: '/app/guru/akhlak', icon: 'diversity_3', label: 'Kesejahteraan Santri', roles: ['guru'], when: (u) => u?.can_manage_akhlak === true })

  push({ to: '/app/wali-murid', icon: 'dashboard', label: 'Dashboard', roles: ['wali_murid'] })
  push({ to: '/app/wali-murid/nilai', icon: 'school', label: 'Nilai Anak', roles: ['wali_murid'] })
  push({ to: '/app/wali-murid/surat', icon: 'mail', label: 'Surat Masuk', roles: ['wali_murid'] })
  push({ to: '/app/wali-murid/pertemuan', icon: 'groups', label: 'Pertemuan', roles: ['wali_murid'] })
  push({ to: '/app/wali-murid/akhlak', icon: 'diversity_3', label: 'Akhlak & Izin', roles: ['wali_murid'], permission: 'welfare.view' })

  const seen = new Set()
  return items.filter((item) => {
    if (item.when && !item.when(user)) return false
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