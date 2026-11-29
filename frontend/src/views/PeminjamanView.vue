<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'

const router = useRouter()
const bukus = ref([])
const pinjaman = ref([])
const bukuId = ref('')
const pesan = ref('')
const galat = ref('')

// buku_id -> judul, karena GET /peminjaman hanya mengembalikan buku_id
const judulById = computed(() =>
  Object.fromEntries(bukus.value.map((b) => [b.id, b.judul])),
)

async function muat() {
  const [b, p] = await Promise.all([api.get('/buku'), api.get('/peminjaman')])
  bukus.value = b.data.data
  pinjaman.value = p.data.data
}

// Ambil satu pesan galat dari balasan 422/403 Laravel
function bacaGalat(e) {
  const errors = e.response?.data?.errors
  if (errors) return Object.values(errors)[0][0]
  return e.response?.data?.message || 'Terjadi kesalahan'
}

async function pinjam() {
  pesan.value = ''
  galat.value = ''
  try {
    await api.post('/peminjaman', { buku_id: bukuId.value })
    pesan.value = 'Buku berhasil dipinjam'
    bukuId.value = ''
    await muat()
  } catch (e) {
    galat.value = bacaGalat(e)
  }
}

async function kembalikan(id) {
  pesan.value = ''
  galat.value = ''
  try {
    await api.patch(`/peminjaman/${id}/kembali`)
    pesan.value = 'Buku berhasil dikembalikan'
    await muat()
  } catch (e) {
    galat.value = bacaGalat(e)
  }
}

async function logout() {
  try {
    await api.post('/logout')
  } finally {
    localStorage.removeItem('token')
    router.push({ name: 'login' })
  }
}

onMounted(muat)
</script>

<template>
  <div class="container">
    <div class="header">
      <h1>Peminjaman Buku</h1>
      <div>
        <RouterLink to="/buku" style="margin-right: 1rem">Daftar Buku</RouterLink>
        <button class="secondary" @click="logout">Logout</button>
      </div>
    </div>

    <p v-if="pesan">{{ pesan }}</p>
    <p v-if="galat" class="error">{{ galat }}</p>

    <div class="card">
      <h3>Pinjam Buku</h3>
      <label>Pilih buku</label>
      <select v-model="bukuId" style="display:block; width:100%; padding:.5rem; margin:.25rem 0 .75rem">
        <option value="" disabled>-- pilih buku --</option>
        <option v-for="b in bukus" :key="b.id" :value="b.id">
          {{ b.judul }} (stok {{ b.stok }})
        </option>
      </select>
      <button @click="pinjam">Pinjam</button>
    </div>

    <div class="card">
      <h3>Pinjaman Saya</h3>
      <table>
        <thead>
          <tr><th>Buku</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <tr v-for="p in pinjaman" :key="p.id">
            <td>{{ judulById[p.buku_id] ?? 'Buku #' + p.buku_id }}</td>
            <td>{{ p.jatuh_tempo }}</td>
            <td>{{ p.dikembalikan_pada ? 'Dikembalikan' : 'Dipinjam' }}</td>
            <td>
              <button v-if="!p.dikembalikan_pada" @click="kembalikan(p.id)">Kembalikan</button>
            </td>
          </tr>
          <tr v-if="!pinjaman.length"><td colspan="4">Belum ada pinjaman</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</template>