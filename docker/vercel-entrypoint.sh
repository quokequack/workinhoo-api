#!/bin/sh
set -eu

# O ambiente da Vercel injeta as variáveis em runtime. Não faça migrate aqui:
# várias instâncias podem iniciar simultaneamente durante um deploy/scale-out.
php artisan config:clear >/dev/null
php artisan route:clear >/dev/null
php artisan view:clear >/dev/null

exec "$@"
