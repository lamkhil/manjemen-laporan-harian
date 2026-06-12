// PDF Beranda dibangun secara terstruktur (bukan screenshot satu gambar) supaya rapi:
//  - Kartu statistik digambar langsung (teks tajam).
//  - Tiap grafik dirasterisasi dari SVG-nya (vektor → tajam, tidak offside).
//  - Tabel (Verifikasi Teknis & daftar aktivitas) memakai autoTable → paginasi
//    otomatis, baris tidak pernah terpotong.
// Semua diproses di sisi browser (server tidak terbeban).

// Tangkap satu elemen grafik (svg + legend HTML recharts) menjadi PNG tajam.
// Per-elemen begini jauh lebih andal daripada men-screenshot seluruh halaman:
// tiap grafik punya ukuran px eksplisit sehingga tidak offside / terpotong.
async function captureEl(el, html2canvas) {
  const canvas = await html2canvas(el, {
    scale: 2.5,
    backgroundColor: '#ffffff',
    useCORS: true,
    logging: false,
  })
  return { dataUrl: canvas.toDataURL('image/png'), aspect: canvas.height / canvas.width }
}

/**
 * @param {Object} o
 * @param {HTMLElement} o.chartsEl  Wadah DOM berisi kartu-kartu grafik (DashboardCharts).
 * @param {string} o.title
 * @param {string} o.periodLabel
 * @param {Array<[string, string|number]>} o.stats  pasangan [label, nilai] untuk kartu.
 * @param {Array<Object>} o.perizinan  baris Verifikasi Teknis.
 * @param {Array<Object>|null} o.activities  daftar aktivitas (untuk versi Detail) atau null.
 * @param {string} o.filename
 */
export async function exportDashboardPdf(o) {
  const { jsPDF } = await import('jspdf')
  const { default: autoTable } = await import('jspdf-autotable')
  const { default: html2canvas } = await import('html2canvas')

  const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' })
  const pageW = pdf.internal.pageSize.getWidth()
  const pageH = pdf.internal.pageSize.getHeight()
  const M = 12 // margin
  const usableW = pageW - M * 2
  let y = M

  const ensure = (need) => {
    if (y + need > pageH - M) { pdf.addPage(); y = M }
  }

  // ── Judul ──
  pdf.setFont('helvetica', 'bold'); pdf.setFontSize(15)
  pdf.text(o.title, pageW / 2, y + 5, { align: 'center' })
  pdf.setFont('helvetica', 'normal'); pdf.setFontSize(10); pdf.setTextColor(110)
  pdf.text(o.periodLabel, pageW / 2, y + 11, { align: 'center' })
  pdf.setTextColor(20)
  y += 18

  // ── Kartu statistik (3 kolom) ──
  const cols = 3
  const gap = 4
  const boxW = (usableW - gap * (cols - 1)) / cols
  const boxH = 16
  o.stats.forEach((s, i) => {
    const col = i % cols
    if (col === 0) ensure(boxH + gap)
    const x = M + col * (boxW + gap)
    const top = y
    pdf.setDrawColor(225); pdf.setFillColor(248, 250, 252)
    pdf.roundedRect(x, top, boxW, boxH, 1.5, 1.5, 'FD')
    pdf.setFontSize(8); pdf.setTextColor(110)
    pdf.text(String(s[0]), x + 3, top + 5, { maxWidth: boxW - 6 })
    pdf.setFont('helvetica', 'bold'); pdf.setFontSize(13); pdf.setTextColor(20)
    pdf.text(String(s[1]), x + 3, top + 12, { maxWidth: boxW - 6 })
    pdf.setFont('helvetica', 'normal')
    if (col === cols - 1 || i === o.stats.length - 1) y += boxH + gap
  })
  y += 2

  // ── Grafik (2 per baris) ──
  const cards = o.chartsEl ? Array.from(o.chartsEl.querySelectorAll('.card')) : []
  const charts = []
  for (const card of cards) {
    const titleEl = card.querySelector('.font-semibold')
    const wrap = card.querySelector('.recharts-wrapper')
    const title = titleEl ? titleEl.textContent.trim() : ''
    charts.push(wrap ? { title, ...(await captureEl(wrap, html2canvas)) } : { title, empty: true })
  }

  const cgap = 6
  const cW = (usableW - cgap) / 2
  for (let i = 0; i < charts.length; i += 2) {
    const pair = [charts[i], charts[i + 1]].filter(Boolean)
    const rowH = Math.max(...pair.map((c) => (c.empty ? 28 : cW * c.aspect))) + 7
    ensure(rowH)
    pair.forEach((c, j) => {
      const x = M + j * (cW + cgap)
      pdf.setFont('helvetica', 'bold'); pdf.setFontSize(9); pdf.setTextColor(40)
      pdf.text(c.title, x, y + 4, { maxWidth: cW })
      pdf.setFont('helvetica', 'normal')
      if (c.empty) {
        pdf.setDrawColor(230); pdf.setFillColor(250, 250, 250)
        pdf.roundedRect(x, y + 6, cW, 22, 1.5, 1.5, 'FD')
        pdf.setTextColor(150); pdf.setFontSize(8)
        pdf.text('Belum ada data.', x + cW / 2, y + 18, { align: 'center' })
        pdf.setTextColor(20)
      } else {
        pdf.addImage(c.dataUrl, 'PNG', x, y + 6, cW, cW * c.aspect)
      }
    })
    y += rowH
  }

  // ── Tabel Verifikasi Teknis ──
  if (o.perizinan && o.perizinan.length) {
    const n = (v) => Number(v) || 0
    const body = o.perizinan.map((r) => [r.name, n(r.berkas_masuk), n(r.proses), n(r.selesai)])
    const tot = o.perizinan.reduce((a, r) => [a[0] + n(r.berkas_masuk), a[1] + n(r.proses), a[2] + n(r.selesai)], [0, 0, 0])
    body.push(['Total Keseluruhan', tot[0], tot[1], tot[2]])
    ensure(20)
    pdf.setFont('helvetica', 'bold'); pdf.setFontSize(11)
    pdf.text('Rekap Proses Verifikasi Teknis (Perizinan)', M, y + 3)
    pdf.setFont('helvetica', 'normal')
    autoTable(pdf, {
      startY: y + 6,
      margin: { left: M, right: M },
      head: [['Jenis Layanan', 'Berkas Masuk', 'Proses', 'Selesai']],
      body,
      styles: { fontSize: 9, cellPadding: 2 },
      headStyles: { fillColor: [30, 41, 59] },
      columnStyles: { 1: { halign: 'center' }, 2: { halign: 'center' }, 3: { halign: 'center' } },
      didParseCell: (d) => { if (d.row.index === body.length - 1) d.cell.styles.fontStyle = 'bold' },
    })
    y = pdf.lastAutoTable.finalY + 6
  }

  // ── Daftar aktivitas (Detail) ──
  if (o.activities && o.activities.length) {
    const fmtD = (s) => (s || '').slice(0, 10)
    const body = o.activities.map((it, i) => [
      i + 1,
      fmtD(it.report?.report_date),
      (it.time || '').slice(0, 5) || '-',
      it.category?.name || '-',
      it.applicant_name || it.location || '-',
      it.jenis_layanan?.name || it.purpose || (it.notes || '').slice(0, 80) || '-',
      Number(it.jumlah || 1),
      it.report?.user?.name || '-',
      it.loket?.name || '-',
    ])
    ensure(16)
    pdf.setFont('helvetica', 'bold'); pdf.setFontSize(11)
    pdf.text(`Daftar Aktivitas (${o.activities.length})`, M, y + 3)
    pdf.setFont('helvetica', 'normal')
    autoTable(pdf, {
      startY: y + 6,
      margin: { left: M, right: M },
      head: [['No', 'Tanggal', 'Waktu', 'Kategori', 'Pemohon / Lokasi', 'Jenis / Catatan', 'Jml', 'Pelapor', 'Loket']],
      body,
      styles: { fontSize: 7.5, cellPadding: 1.5, overflow: 'linebreak' },
      headStyles: { fillColor: [30, 41, 59] },
      columnStyles: {
        0: { cellWidth: 8, halign: 'center' },
        1: { cellWidth: 16 },
        2: { cellWidth: 10 },
        6: { cellWidth: 9, halign: 'center' },
      },
    })
    y = pdf.lastAutoTable.finalY + 4
  }

  // Nomor halaman.
  const pages = pdf.internal.getNumberOfPages()
  for (let p = 1; p <= pages; p++) {
    pdf.setPage(p)
    pdf.setFontSize(8); pdf.setTextColor(120)
    pdf.text(`Halaman ${p} dari ${pages}`, pageW / 2, pageH - 6, { align: 'center' })
  }

  pdf.save(o.filename)
}
