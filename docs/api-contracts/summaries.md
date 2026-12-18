# API Contract — Pengaturan Ringkasan Terjadwal

Skenario test: [test-cases/summaries.md](../test-cases/summaries.md) · Rule: BR-B08, BR-B09, BR-B11, BR-D01…D04 · Konvensi umum: [README](README.md)

| Method | Path               | Fungsi                                     | Peran         | Ability | Status  |
| ------ | ------------------ | ------------------------------------------ | ------------- | ------- | ------- |
| GET    | `/family/settings` | baca preferensi ringkasan terjadwal        | semua anggota | `read`  | ✅ baru |
| PATCH  | `/family/settings` | ubah preferensi ringkasan mingguan/bulanan | Owner, Admin  | `write` | ✅ baru |

---

### GET `/family/settings`

**Response `200`**

```json
{
    "data": {
        "weekly_summary_enabled": true,
        "monthly_summary_enabled": true
    },
    "meta": {
        "can_manage": true
    }
}
```

---

### PATCH `/family/settings`

| Field                     | Tipe    | Wajib | Aturan                      |
| ------------------------- | ------- | ----- | --------------------------- |
| `weekly_summary_enabled`  | boolean | tidak | aktifkan ringkasan mingguan |
| `monthly_summary_enabled` | boolean | tidak | aktifkan ringkasan bulanan  |

**Response `200`** — `{ "message": "Pengaturan keluarga disimpan.", "data": { "weekly_summary_enabled": true, "monthly_summary_enabled": false } }`.

| Status | Field | Pesan                                    | Rule   |
| ------ | ----- | ---------------------------------------- | ------ |
| 403    | —     | Member, Viewer, atau token tanpa `write` | BR-B09 |
| 422    | field | nilai bukan boolean                      |        |
