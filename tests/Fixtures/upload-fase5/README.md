# Fixture enkripsi Fase 5

File di folder ini dibuat dari kode `app/Services/FileEncryptionService.php` pada tag `fase-5` (commit `8396c25`), memakai worktree terpisah.

- `plaintext.txt` adalah isi asli.
- `plaintext.txt.fenc` adalah file terenkripsi format FENC Fase 5.
- `metadata.json` menyimpan `key_id`, HMAC isi, dan ukuran.
- `test-key.hex` adalah kunci uji sekali pakai dalam bentuk hex.

Kunci ini **hanya untuk fixture tes**. Jangan memakai, menyalin, atau menganggapnya sebagai kunci environment nyata. Fixture hanya membuktikan bahwa kode saat ini masih dapat mendekripsi file yang dibuat kode Fase 5.
