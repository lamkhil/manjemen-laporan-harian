import { useState } from 'react'
import { getStoredUser, roleLabel, updateProfile } from '../api/auth'
import { notify } from '../lib/toast'

export default function ProfilePage() {
  const [me, setMe] = useState(getStoredUser())

  const [profile, setProfile] = useState({ name: me?.name || '', email: me?.email || '' })
  const [savingProfile, setSavingProfile] = useState(false)
  const [profileErr, setProfileErr] = useState('')

  const [pwd, setPwd] = useState({ current_password: '', password: '', password_confirmation: '' })
  const [savingPwd, setSavingPwd] = useState(false)
  const [pwdErr, setPwdErr] = useState('')

  function readErr(err, fallback) {
    const errs = err?.response?.data?.errors
    if (errs) return Object.values(errs).flat().join(', ')
    return err?.response?.data?.message || fallback
  }

  async function saveProfile(e) {
    e.preventDefault()
    setProfileErr(''); setSavingProfile(true)
    try {
      const updated = await updateProfile({ name: profile.name, email: profile.email || null })
      setMe(updated)
      notify('Profil diperbarui.')
    } catch (err) {
      setProfileErr(readErr(err, 'Gagal menyimpan profil.'))
    } finally { setSavingProfile(false) }
  }

  async function savePassword(e) {
    e.preventDefault()
    setPwdErr('')
    if (pwd.password !== pwd.password_confirmation) {
      setPwdErr('Konfirmasi password tidak cocok.'); return
    }
    setSavingPwd(true)
    try {
      const updated = await updateProfile(pwd)
      setMe(updated)
      setPwd({ current_password: '', password: '', password_confirmation: '' })
      notify('Password berhasil diubah.')
    } catch (err) {
      setPwdErr(readErr(err, 'Gagal mengubah password.'))
    } finally { setSavingPwd(false) }
  }

  const unit = me?.default_sub_bidang?.name || me?.bidang?.name || '—'
  const loket = me?.default_loket?.name

  return (
    <div className="space-y-4">
      <div>
        <h1 className="page-title">Pengaturan Profil</h1>
        <p className="page-sub mt-0.5">Ubah data diri & password akun Anda.</p>
      </div>

      {/* Info akun (read-only) */}
      <div className="card p-4 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
        <div>
          <div className="text-xs text-slate-500">NIP / NIK</div>
          <div className="font-mono text-slate-800 mt-0.5">{me?.nip || '-'}</div>
        </div>
        <div>
          <div className="text-xs text-slate-500">Role</div>
          <div className="font-medium text-slate-800 mt-0.5">{roleLabel(me?.role)}</div>
        </div>
        <div>
          <div className="text-xs text-slate-500">Unit</div>
          <div className="font-medium text-slate-800 mt-0.5">{unit}</div>
        </div>
        <div>
          <div className="text-xs text-slate-500">Loket</div>
          <div className="font-medium text-slate-800 mt-0.5">{loket || '—'}</div>
        </div>
      </div>

      {/* Data diri */}
      <form className="card p-4 space-y-3" onSubmit={saveProfile}>
        <div className="font-semibold text-slate-800">Data Diri</div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label className="label">Nama</label>
            <input className="input" required value={profile.name} onChange={(e) => setProfile({ ...profile, name: e.target.value })} />
          </div>
          <div>
            <label className="label">Email <span className="text-slate-400 font-normal">(opsional)</span></label>
            <input className="input" type="email" value={profile.email} onChange={(e) => setProfile({ ...profile, email: e.target.value })} />
          </div>
        </div>
        {profileErr && <div className="text-xs text-red-600">{profileErr}</div>}
        <div className="flex justify-end">
          <button className="btn-primary" disabled={savingProfile}>{savingProfile ? 'Menyimpan…' : 'Simpan'}</button>
        </div>
      </form>

      {/* Ubah password */}
      <form className="card p-4 space-y-3" onSubmit={savePassword}>
        <div className="font-semibold text-slate-800">Ubah Password</div>
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label className="label">Password Saat Ini</label>
            <input className="input" type="password" required autoComplete="current-password"
              value={pwd.current_password} onChange={(e) => setPwd({ ...pwd, current_password: e.target.value })} />
          </div>
          <div>
            <label className="label">Password Baru</label>
            <input className="input" type="password" required minLength={6} autoComplete="new-password"
              value={pwd.password} onChange={(e) => setPwd({ ...pwd, password: e.target.value })} />
          </div>
          <div>
            <label className="label">Konfirmasi Password</label>
            <input className="input" type="password" required minLength={6} autoComplete="new-password"
              value={pwd.password_confirmation} onChange={(e) => setPwd({ ...pwd, password_confirmation: e.target.value })} />
          </div>
        </div>
        <p className="text-[11px] text-slate-400">Minimal 6 karakter.</p>
        {pwdErr && <div className="text-xs text-red-600">{pwdErr}</div>}
        <div className="flex justify-end">
          <button className="btn-primary" disabled={savingPwd}>{savingPwd ? 'Menyimpan…' : 'Ubah Password'}</button>
        </div>
      </form>
    </div>
  )
}
