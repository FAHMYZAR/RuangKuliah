# RuangKuliah

Katalog mata kuliah dan dosen pengampunya berbasis **Web Semantic**. Data disimpan
sebagai RDF triples di **Apache Jena Fuseki** (dataset `latihan_sparql`), dicari
memakai **SPARQL**, lalu ditampilkan oleh aplikasi **PHP** biasa — tanpa framework,
tanpa Composer/npm, dan tanpa data statis di halaman.

## Prasyarat

- PHP 8.x (`php -v`) — ekstensi cURL disarankan (fallback `file_get_contents` tersedia)
- Java (untuk Fuseki) + Apache Jena Fuseki — contoh di mesin ini versi 6.3.0
- Browser untuk membuka Fuseki UI dan halaman web

---

## Langkah 1 — Rancang ontology di Protégé

Ontology ID: `http://www.semanticweb.org/hp/ontologies/2023/9/kuliah`

**Classes**

| Class | Keterangan |
|---|---|
| `Kelas` | kelas induk semua mata kuliah |
| `Matakuliah` | subclass dari `Kelas` |
| `Seminar` | subclass dari `Kelas` |
| `Karyawan` | kelas induk semua pengajar |
| `Dosen` | subclass dari `Karyawan` |
| `Administrasi` | subclass dari `Karyawan` |

**Object property**

| Property | Domain → Range |
|---|---|
| `diPegangOleh` | `Kelas` → `Karyawan` (dosen pengampu sebuah kelas) |

**Datatype properties**

- Untuk kelas: `namaKelas`, `kode`, `sks`, `deskripsi`
- Untuk pengajar: `nama`, `jabatan`, `foto`

Simpan/export ontology dari Protégé sebagai `.owl` (RDF/XML). Hasil jadinya
sudah tersedia di repo ini sebagai `kuliah-latihan_sparql.owl` — file itu adalah
export dataset Fuseki saat ini (ontology + semua instance), untuk dibuka kembali
di Protégé. File itu **bukan** bagian dari aplikasi web.

## Langkah 2 — Buat dataset di Fuseki

Folder database fisik Fuseki adalah direktori **Jena TDB** (biner) di dalam
folder instalasi Fuseki, misalnya `run/databases/latihan_sparql`. Folder itu
jangan dibuka/diubah manual — selalu lewat Fuseki.

1. Jalankan Fuseki dari folder instalasinya, misalnya:

   ```bash
   ./fuseki-server
   ```

   Lalu buka `http://localhost:3030`.

2. Di UI Fuseki, buat dataset baru bernama **`latihan_sparql`**
   (storage persistent/TDB).

3. Isi dataset-nya. Ada dua cara, pilih salah satu:

   **a. Upload file dari UI Fuseki** — pada halaman dataset, gunakan fitur
   upload data dan pilih `kuliah-latihan_sparql.owl`.

   **b. Upload lewat Graph Store Protocol (terminal):**

   ```bash
   curl -X PUT \
     -H "Content-Type: application/rdf+xml" \
     --data-binary @kuliah-latihan_sparql.owl \
     http://localhost:3030/latihan_sparql/data
   ```

4. Verifikasi jumlah triples (harusnya **91**):

   ```sparql
   SELECT (COUNT(*) AS ?jumlah)
   WHERE { ?s ?p ?o }
   ```

Isi dataset saat ini: **6 mata kuliah** (CS-210, CS-215, CS-220, CS-301, CS-322,
CS-401) dan **4 pengajar**, terhubung lewat relasi `diPegangOleh`.

## Langkah 3 — Jalankan web-nya

Dari folder repo ini:

```bash
php -S localhost:8000
```

Lalu buka `http://localhost:8000/` di browser.

Tidak ada data cadangan/fallback: halaman hanya menampilkan hasil query ke
Fuseki. Kalau Fuseki mati, halaman menampilkan pesan bahwa katalog tidak bisa
dimuat.

## Langkah 4 — Contoh query SPARQL (untuk demo/presentasi)

Semua query ini bisa ditempel di halaman **SPARQL Query** pada UI Fuseki
(dataset `latihan_sparql`).

**Semua mata kuliah (termasuk subclass):**

```sparql
PREFIX d: <http://www.semanticweb.org/hp/ontologies/2023/9/kuliah#>
PREFIX rdfs: <http://www.w3.org/2000/01/rdf-schema#>

SELECT ?nama ?kode ?sks ?deskripsi ?namaDosen
WHERE {
  ?kelas a/rdfs:subClassOf* d:Kelas ;
         d:namaKelas ?nama ;
         d:kode ?kode ;
         d:sks ?sks ;
         d:deskripsi ?deskripsi .
  OPTIONAL {
    ?kelas d:diPegangOleh ?dosen .
    OPTIONAL { ?dosen d:nama ?namaDosen }
  }
}
ORDER BY ?kode
```

> `a/rdfs:subClassOf* d:Kelas` (property path) wajib dipakai supaya subclass
> `Matakuliah` dan `Seminar` ikut tertangkap — pola `a d:Kelas` hanya cocok
> 1 mata kuliah.

**Hanya yang 3 SKS:**

```sparql
PREFIX d: <http://www.semanticweb.org/hp/ontologies/2023/9/kuliah#>

SELECT ?nama ?kode ?sks
WHERE {
  ?kelas d:namaKelas ?nama ;
         d:kode ?kode ;
         d:sks ?sks .
  FILTER(STR(?sks) = "3")
}
ORDER BY ?kode
```

**Pencarian kata kunci di nama mata kuliah** (ganti `"web"`):

```sparql
PREFIX d: <http://www.semanticweb.org/hp/ontologies/2023/9/kuliah#>

SELECT ?nama ?kode
WHERE {
  ?kelas d:namaKelas ?nama ;
         d:kode ?kode .
  FILTER(CONTAINS(LCASE(STR(?nama)), LCASE("web")))
}
ORDER BY ?kode
```

**Pencarian lewat nama dosen pengampu** (ganti `"beruang"`):

```sparql
PREFIX d: <http://www.semanticweb.org/hp/ontologies/2023/9/kuliah#>

SELECT ?nama ?kode ?namaDosen
WHERE {
  ?kelas d:namaKelas ?nama ;
         d:kode ?kode ;
         d:diPegangOleh ?dosen .
  ?dosen d:nama ?namaDosen .
  FILTER(CONTAINS(LCASE(STR(?namaDosen)), LCASE("beruang")))
}
ORDER BY ?kode
```

Pencarian di website memakai pola yang sama: satu `FILTER(... || ...)` atas
nama, kode, deskripsi, dan nama dosen.

## Langkah 5 — Export dataset untuk dibuka di Protégé

```bash
QUERY=$(python3 -c "import urllib.parse; print(urllib.parse.quote('CONSTRUCT { ?s ?p ?o } WHERE { ?s ?p ?o }'))")
curl -s "http://localhost:3030/latihan_sparql/sparql?query=$QUERY" \
  -H "Accept: application/rdf+xml" \
  -o kuliah-latihan_sparql.owl
```

Buka hasilnya di Protégé via **File → Open**. Mengedit file ini di Protégé
tidak otomatis mengubah Fuseki — untuk memuat hasil edit kembali, upload
ulang file `.owl` seperti Langkah 2.

## Struktur project

```
index.php                  halaman utama (query SPARQL + tampilan)
sparqllib.php              helper sparql_get() untuk memanggil endpoint Fuseki
kuliah-latihan_sparql.owl  export dataset untuk Protégé (bukan bagian web)
assets/css/style.css       styling
assets/js/app.js           scrollspy navbar + modal detail
assets/icons/              favicon RuangKuliah (topi toga)
AGENTS.md                  catatan teknis untuk agent/developer
README.md                  dokumen ini
```

## Troubleshooting

| Gejala | Penyebab & perbaikan |
|---|---|
| Halaman: “Katalog sedang tidak bisa dimuat” | Fuseki mati atau dataset `latihan_sparql` belum ada. Jalankan Fuseki (Langkah 2), cek `http://localhost:3030`. |
| Hasil query kosong padahal data ada | Kemungkinan datanya subclass (`Matakuliah`/`Seminar`) tapi query memakai `a d:Kelas` polos. Pakai `a/rdfs:subClassOf* d:Kelas`. |
| Filter SKS tidak menemukan data | `d:sks` tersimpan sebagai literal teks `"3"`. Pakai `STR(?sks) = "3"`, bukan `= 3`. |
| Port 8000 sudah dipakai | Server PHP lain sedang jalan. Hentikan proses lama atau pakai port lain, misalnya `php -S localhost:8001`. |
