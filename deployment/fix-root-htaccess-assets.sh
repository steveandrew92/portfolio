#!/usr/bin/env bash
# Jalankan dari Mac: ssh steventandrean-hostinger 'bash -s' < deployment/fix-root-htaccess-assets.sh
# Menambah rule supaya /images, /fonts, /favicon.ico, /robots.txt di root domain
# diambil dari portfolio/public (sebelumnya 404, jadi foto, logo, dan font hilang).
set -euo pipefail
cd ~/domains/steventandrean.id/public_html

if grep -q 'portfolio/public/$1/$2' .htaccess; then
  echo "Rule sudah ada, tidak ada yang diubah."
  exit 0
fi

cp .htaccess ".htaccess.bak-$(date +%Y%m%d%H%M%S)"

awk '
  { print }
  /RewriteRule \^build\/\(\.\*\)\$ portfolio\/public\/build\/\$1 \[L\]/ && !done {
    match($0, /^[ \t]*/); ind = substr($0, 1, RLENGTH)
    print ind "RewriteRule ^(images|fonts)/(.*)$ portfolio/public/$1/$2 [L]"
    print ind "RewriteRule ^(favicon\\.ico|robots\\.txt)$ portfolio/public/$1 [L]"
    done = 1
  }
  END { if (!done) exit 3 }
' .htaccess > .htaccess.new || { rm -f .htaccess.new; echo "Rule build tidak ditemukan, .htaccess tidak diubah."; exit 1; }

mv .htaccess.new .htaccess
grep -n 'portfolio/public' .htaccess
echo "Selesai."
