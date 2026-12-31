# web/tests/kasus.sh: uji fungsional Kasus 10 — Portal Berita Kampus (K-01..K-06)
# Di-source di akhir tests/fungsional.sh ($URL, $KUKI, $KERJA sudah siap).

kepala_b=$(curl -s -m 10 -D - -o /dev/null "$URL/berita")
kuki_b=$(grep -ci '^set-cookie:' <<<"$kepala_b")
cc_b=$(grep -i '^cache-control:' <<<"$kepala_b" | tr -d '\r' | cut -d' ' -f2-)
cek K-01 "200/0" "$(kode "$URL/berita")/$kuki_b" "publik /berita tanpa cookie, Cache-Control: $cc_b"

if [ ! -f "$KERJA/foto.png" ]; then
  base64 --decode > "$KERJA/foto.png" <<'PNG'
iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==
PNG
fi

t=$(token /berita/kelola)
read -r k tujuan <<<"$(kirim /berita \
  --form-string "_token=$t" \
  --form-string "judul=Berita Uji Kasus K-02" \
  --form-string "kategori=Kampus" \
  --form-string "ringkasan=Ringkasan uji fungsional modul portal berita kampus." \
  --form-string "isi=Isi lengkap berita uji dari web/tests/kasus.sh." \
  --form-string "status=terbit" \
  -F "foto=@$KERJA/foto.png;filename=liputan uji.png")"
cek K-02 "302 /berita/kelola" "$k ${tujuan#"$URL"}" "tulis berita + unggah foto S3 (redaksi masuk)"

api_b=$(curl -s -m 10 "$URL/api/berita")
jml_b=$(jq -r '.total // 0' <<<"$api_b")
slug_b=$(jq -r '.data[0].slug // ""' <<<"$api_b")
id_b=$(jq -r '.data[0].id // ""' <<<"$api_b")
cek K-03 ya "$([ "$jml_b" -ge 1 ] && echo ya || echo tidak)" "GET /api/berita berisi $jml_b artikel"
cek K-04 "200/200" "$(kode "$URL/berita/$slug_b")/$(kode "$URL/berita/$id_b/foto")" "halaman detail /berita/$slug_b & foto S3"

printf '<?php echo 1;' > "$KERJA/jahat-berita.png"
t=$(token /berita/kelola)
kirim /berita \
  --form-string "_token=$t" \
  --form-string "judul=Berita Foto Jahat" \
  --form-string "kategori=Kampus" \
  --form-string "ringkasan=Harus ditolak" \
  --form-string "isi=Harus ditolak" \
  --form-string "status=terbit" \
  -F "foto=@$KERJA/jahat-berita.png" >/dev/null
cek K-05 0 "$(curl -s -m 10 "$URL/api/berita" | grep -c 'Berita Foto Jahat')" "foto PHP berkedok .png ditolak"

cek K-06 419 "$(kode -b "$KUKI" -d 'judul=TanpaCSRF' "$URL/berita")" "POST /berita tanpa token CSRF ditolak"
