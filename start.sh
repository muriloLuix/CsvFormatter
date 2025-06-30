#!/bin/bash

# Garante que o cache de config esteja ok (evita problemas em produção)
php artisan config:cache

# Inicia o servidor Laravel
php artisan serve --host 0.0.0.0 --port 10000
