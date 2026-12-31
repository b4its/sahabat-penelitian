# ==============================================================================
# Vel Engine - Laravel Engine — Makefile
# Project: sapenelitian
# Services: Nginx, PHP 8.4-FPM, MySQL 8.4, Redis, phpMyAdmin, Node/NPM
# ==============================================================================

SHELL := /bin/bash
.DEFAULT_GOAL := help

# Muat variabel dari .env jika ada
ifneq (,$(wildcard ./.env))
    include .env
    export
endif

COMPOSE      ?= docker compose
APP_SERVICE  ?= app

# Port Configuration
APP_PORT     ?= 32615
VITE_PORT    ?= 21724
DB_PORT      ?= 43996
PMA_PORT     ?= 15213
REDIS_PORT   ?= 27798

DB_DATABASE  ?= sapenelitian
DB_USERNAME  ?= sapenelitian
DB_PASSWORD  ?= secret

# Styling Output Terminal
C_RESET  := \033[0m
C_BOLD   := \033[1m
C_GREEN  := \033[32m
C_CYAN   := \033[36m
C_YELLOW := \033[33m
C_RED    := \033[31m

# Interactive TTY Detection
INTERACTIVE := $(shell [ -t 0 ] && [ -t 1 ] && echo 1 || echo 0)
ifeq ($(INTERACTIVE),1)
    DOCKER_EXEC := $(COMPOSE) exec
else
    DOCKER_EXEC := $(COMPOSE) exec -T
endif

DOCKER_APP_EXEC := $(DOCKER_EXEC) -w /var/www/html $(APP_SERVICE)

# ==============================================================================
# HELP (Default)
# ==============================================================================
.PHONY: help
help: ## Tampilkan daftar lengkap seluruh perintah yang tersedia
	@echo ""
	@echo -e "  $(C_BOLD)$(C_CYAN)🚀 sapenelitian // Vel Engine Command Center$(C_RESET)"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z0-9_-]+:.*?## / { \
		printf "  \033[32m%-22s\033[0m %s\n", $$1, $$2 \
	}' $(MAKEFILE_LIST)
	@echo ""
	@echo -e "  $(C_BOLD)Contoh Pemakaian:$(C_RESET)"
	@echo "    make up                     # Jalankan semua container di background"
	@echo "    make shell-php              # Masuk ke interactive terminal PHP container"
	@echo "    make shell-db               # Masuk ke bash container MySQL Database"
	@echo "    make mysql                  # Masuk langsung ke interactive MySQL CLI"
	@echo "    make dev                    # Jalankan Vite dev server (HMR)"
	@echo "    make info                   # Tampilkan URL & info port lengkap"
	@echo ""
	@echo -e "  $(C_BOLD)Contoh Pemakaian VPS ($(VPS_DOMAIN)):$(C_RESET)"
	@echo "    make vps                    # Nyalakan & deploy semua container VPS"
	@echo "    make vps-shell              # Masuk ke interactive terminal PHP container VPS"
	@echo "    make vps-shell-php          # Masuk ke interactive terminal PHP container VPS"
	@echo "    make vps-shell-db           # Masuk ke bash container MySQL Database VPS"
	@echo "    make vps-mysql              # Masuk langsung ke interactive MySQL CLI VPS"
	@echo "    make vps-dev                # Jalankan Vite dev server (HMR) di VPS"
	@echo "    make vps-info               # Tampilkan URL domain & info port lengkap VPS"
	@echo ""

# ==============================================================================
# LIFECYCLE & CONTAINER MANAGEMENT
# ==============================================================================
.PHONY: up
up: env ## Nyalakan seluruh stack docker di background
	@echo -e "$(C_CYAN)🚀 Menyalakan seluruh service Docker (sapenelitian)...$(C_RESET)"
	$(COMPOSE) up -d --build
	@echo -e "$(C_GREEN)✔ Stack berhasil berjalan!$(C_RESET)"
	@echo -e "  • Web App    : $(C_BOLD)http://localhost:$(APP_PORT)$(C_RESET)"
	@echo -e "  • phpMyAdmin : $(C_BOLD)http://localhost:$(PMA_PORT)$(C_RESET)"
	@echo -e "  • Vite Dev   : $(C_BOLD)http://localhost:$(VITE_PORT)$(C_RESET)"
	@echo -e "  • MySQL Host : $(C_BOLD)127.0.0.1:$(DB_PORT)$(C_RESET)"

.PHONY: down
down: ## Matikan seluruh container (volume data MySQL & Redis tetap aman)
	@echo -e "$(C_YELLOW)🛑 Menghentikan seluruh container...$(C_RESET)"
	$(COMPOSE) down
	@echo -e "$(C_GREEN)✔ Seluruh container telah dimatikan.$(C_RESET)"

.PHONY: down-v
down-v: ## Matikan container dan HAPUS SEMUA VOLUME database (Destruktif!)
	@echo -e "$(C_RED)⚠ Menghapus seluruh container & volume database...$(C_RESET)"
	$(COMPOSE) down -v --remove-orphans
	@echo -e "$(C_GREEN)✔ Volume database & container telah dibersihkan.$(C_RESET)"

.PHONY: restart
restart: ## Restart seluruh service container
	@echo -e "$(C_CYAN)🔄 Me-restart seluruh container...$(C_RESET)"
	$(COMPOSE) restart
	@echo -e "$(C_GREEN)✔ Seluruh container berhasil di-restart.$(C_RESET)"

.PHONY: build
build: ## Build ulang image container Dockerfile
	$(COMPOSE) build

.PHONY: rebuild
rebuild: ## Build ulang image container dari awal (tanpa cache)
	$(COMPOSE) build --no-cache

.PHONY: ps status
status: ## Tampilkan status terkini container, healthcheck, dan alokasi port
	@echo ""
	@echo -e "  $(C_BOLD)$(C_CYAN)📊 Status Container & Port Mapping (sapenelitian)$(C_RESET)"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@$(COMPOSE) ps --format "table {{.Name}}\t{{.Status}}\t{{.Ports}}"
	@echo ""

ps: status

.PHONY: info
info: ## Tampilkan ringkasan URL, port, kredensial database, dan versi software
	@echo ""
	@echo -e "  $(C_BOLD)$(C_CYAN)📌 INFORMASI SETUP & PORT — sapenelitian$(C_RESET)"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@printf "  %-24s : \033[32m%s\033[0m\n" "Web Application" "http://localhost:$(APP_PORT)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "phpMyAdmin" "http://localhost:$(PMA_PORT)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "Vite Dev Server" "http://localhost:$(VITE_PORT)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "MySQL Database" "127.0.0.1:$(DB_PORT)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "Redis Cache" "127.0.0.1:$(REDIS_PORT)"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@echo -e "  $(C_BOLD)Kredensial Database:$(C_RESET)"
	@echo "    Database  : $(DB_DATABASE)"
	@echo "    Username  : $(DB_USERNAME)"
	@echo "    Password  : $(DB_PASSWORD)"
	@echo "    Root Pass : root"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@echo -e "  $(C_BOLD)Versi Perangkat Lunak di Container:$(C_RESET)"
	@if $(COMPOSE) ps --status running --services 2>/dev/null | grep -qx "$(APP_SERVICE)"; then \
		echo -n "    PHP               : "; $(DOCKER_EXEC) $(APP_SERVICE) php -r "echo PHP_VERSION . PHP_EOL;"; \
		echo -n "    Laravel           : "; $(DOCKER_EXEC) $(APP_SERVICE) php artisan --version 2>/dev/null || echo "Tersedia"; \
		echo -n "    Composer          : "; $(DOCKER_EXEC) $(APP_SERVICE) composer --version --no-ansi 2>/dev/null | grep -m1 "Composer version" | cut -d' ' -f1-3 || echo "Tersedia"; \
		echo -n "    Node.js           : "; $(DOCKER_EXEC) $(APP_SERVICE) node -v; \
		echo -n "    NPM               : "; $(DOCKER_EXEC) $(APP_SERVICE) npm -v; \
	else \
		echo "    (Nyalakan stack dengan 'make up' untuk melihat rincian versi)"; \
	fi
	@echo ""

# ==============================================================================
# SHELL ACCESS
# ==============================================================================
.PHONY: shell-php shell
shell-php: ## Buka terminal bash di container PHP sebagai developer (non-root)
	@if ! $(COMPOSE) ps --status running --services 2>/dev/null | grep -qx "$(APP_SERVICE)"; then \
		echo -e "$(C_YELLOW)Container belum berjalan, menyalakan stack terlebih dahulu...$(C_RESET)"; \
		$(COMPOSE) up -d; \
	fi
	$(DOCKER_APP_EXEC) bash

shell: shell-php ## Alias untuk make shell-php

.PHONY: shell-php-root root
shell-php-root: ## Buka terminal bash di container PHP sebagai ROOT
	$(DOCKER_EXEC) -u 0 -w /var/www/html $(APP_SERVICE) bash

root: shell-php-root ## Alias untuk make shell-php-root

.PHONY: shell-db
shell-db: ## Buka terminal bash di container MySQL Database
	$(DOCKER_EXEC) db bash

.PHONY: mysql db-cli
mysql: ## Masuk langsung ke interactive MySQL CLI prompt
	$(DOCKER_EXEC) db mysql -u$(DB_USERNAME) -p$(DB_PASSWORD) $(DB_DATABASE)

db-cli: mysql ## Alias untuk make mysql

.PHONY: shell-nginx
shell-nginx: ## Buka terminal shell di container Nginx
	$(DOCKER_EXEC) nginx sh

.PHONY: shell-redis redis-cli
shell-redis: ## Buka interactive redis-cli di container Redis
	$(DOCKER_EXEC) redis redis-cli

redis-cli: shell-redis ## Alias untuk make shell-redis

# ==============================================================================
# LARAVEL, COMPOSER & NPM CLI
# ==============================================================================
.PHONY: artisan art
artisan: ## Jalankan perintah php artisan (Contoh: make artisan cmd="migrate")
	@$(DOCKER_APP_EXEC) php artisan $(cmd)

art: ## Alias ringkas untuk make artisan
	@$(DOCKER_APP_EXEC) php artisan $(cmd)

.PHONY: composer
composer: ## Jalankan perintah composer (Contoh: make composer cmd="require livewire/livewire")
	@$(DOCKER_APP_EXEC) composer $(cmd)

.PHONY: npm
npm: ## Jalankan perintah npm (Contoh: make npm cmd="install")
	@$(DOCKER_APP_EXEC) npm $(cmd)

.PHONY: dev
dev: ## Jalankan Vite development server (HMR)
	@echo -e "$(C_CYAN)🚀 Menjalankan Vite dev server di http://localhost:$(VITE_PORT)...$(C_RESET)"
	$(DOCKER_APP_EXEC) npm run dev -- --host 0.0.0.0 --port 5173

.PHONY: build-assets
build-assets: ## Build frontend assets untuk production (npm run build)
	$(DOCKER_APP_EXEC) npm run build

.PHONY: tinker
tinker: ## Buka Laravel Interactive Tinker Shell
	$(DOCKER_APP_EXEC) php artisan tinker

.PHONY: test
test: ## Jalankan test suite aplikasi (Pest / PHPUnit)
	$(DOCKER_APP_EXEC) php artisan test

.PHONY: migrate
migrate: ## Jalankan migrasi database (php artisan migrate)
	$(DOCKER_APP_EXEC) php artisan migrate

.PHONY: migrate-fresh
migrate-fresh: ## Reset database dan jalankan migrasi ulang beserta seeder
	$(DOCKER_APP_EXEC) php artisan migrate:fresh --seed

.PHONY: migrate-rollback
migrate-rollback: ## Rollback batch migrasi terakhir
	$(DOCKER_APP_EXEC) php artisan migrate:rollback

.PHONY: seed
seed: ## Jalankan database seeder (php artisan db:seed)
	$(DOCKER_APP_EXEC) php artisan db:seed

.PHONY: key
key: ## Generate application key baru (php artisan key:generate)
	$(DOCKER_APP_EXEC) php artisan key:generate

.PHONY: storage-link
storage-link: ## Buat symbolic link public storage (php artisan storage:link)
	$(DOCKER_APP_EXEC) php artisan storage:link

.PHONY: clear
clear: ## Bersihkan semua cache Laravel (config, route, view, event)
	$(DOCKER_APP_EXEC) php artisan optimize:clear

.PHONY: optimize
optimize: ## Cache config, route, dan view untuk performa maksimal
	$(DOCKER_APP_EXEC) php artisan optimize

.PHONY: perm
perm: ## Perbaiki hak akses direktori storage dan bootstrap/cache
	@echo -e "$(C_CYAN)Mengatur hak akses storage & bootstrap/cache...$(C_RESET)"
	$(DOCKER_EXEC) -u 0 $(APP_SERVICE) chown -R 1000:1000 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
	$(DOCKER_EXEC) -u 0 $(APP_SERVICE) chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
	@echo -e "$(C_GREEN)✔ Hak akses berhasil diperbaiki.$(C_RESET)"

# ==============================================================================
# LOGS & MONITORING
# ==============================================================================
.PHONY: logs
logs: ## Pantau log realtime semua container (Ctrl+C untuk keluar)
	$(COMPOSE) logs -f --tail=100

.PHONY: logs-php logs-app
logs-php: ## Pantau log container PHP
	$(COMPOSE) logs -f --tail=100 $(APP_SERVICE)

logs-app: logs-php ## Alias untuk make logs-php

.PHONY: logs-nginx
logs-nginx: ## Pantau log container Nginx
	$(COMPOSE) logs -f --tail=100 nginx

.PHONY: logs-db
logs-db: ## Pantau log container MySQL Database
	$(COMPOSE) logs -f --tail=100 db

.PHONY: logs-redis
logs-redis: ## Pantau log container Redis
	$(COMPOSE) logs -f --tail=100 redis

.PHONY: logs-pma
logs-pma: ## Pantau log container phpMyAdmin
	$(COMPOSE) logs -f --tail=100 phpmyadmin

# ==============================================================================
# ENVIRONMENT SETUP
# ==============================================================================
.PHONY: env
env: ## Buat file .env dari .env.example bila belum ada
	@if [ ! -f .env ]; then \
		cp .env.example .env; \
		echo "$(C_GREEN)✔ File .env dibuat dari .env.example$(C_RESET)"; \
	fi

# ==============================================================================
# VPS PRODUCTION DEPLOYMENT & MANAGEMENT (sahabatpenelitian.id)
# ==============================================================================
VPS_HOST    ?= 179.197.253.219
VPS_USER    ?= root
VPS_DIR     ?= /root/deploy/sahabatpenelitian
VPS_DOMAIN  ?= sahabatpenelitian.id
VPS_COMPOSE ?= docker compose -f docker-compose.vps.yml

IS_VPS := $(shell ip addr 2>/dev/null | grep -q "$(VPS_HOST)" && echo 1 || echo 0)
ifeq ($(INTERACTIVE),1)
    VPS_DOCKER_EXEC := $(VPS_COMPOSE) exec
    VPS_SSH         := ssh -t $(VPS_USER)@$(VPS_HOST)
else
    VPS_DOCKER_EXEC := $(VPS_COMPOSE) exec -T
    VPS_SSH         := ssh $(VPS_USER)@$(VPS_HOST)
endif
VPS_APP_EXEC := $(VPS_DOCKER_EXEC) -w /var/www/html $(APP_SERVICE)

define run_on_vps
	@if [ "$(IS_VPS)" = "1" ]; then \
		$(1); \
	else \
		$(VPS_SSH) "cd $(VPS_DIR) && make $@ $(if $(cmd),cmd='$(cmd)',)"; \
	fi
endef

.PHONY: vps-ssh
vps-ssh: ## Masuk ke terminal SSH VPS (Alpine Linux)
	$(VPS_SSH) "cd $(VPS_DIR) && exec bash -l"

.PHONY: vps-env
vps-env: ## Buat file .env VPS dari .env.vps.example bila belum ada
	@if [ ! -f .env ]; then \
		cp .env.vps.example .env; \
		echo -e "$(C_GREEN)✔ File .env VPS dibuat dari .env.vps.example$(C_RESET)"; \
	fi

.PHONY: vps vps-up
vps: ## Nyalakan & deploy seluruh stack VPS (Docker, assets, migrate, optimize)
ifeq ($(IS_VPS),1)
	@$(MAKE) vps-env
	@echo -e "$(C_CYAN)🚀 Menyalakan & men-deploy stack VPS ($(VPS_DOMAIN))...$(C_RESET)"
	@mkdir -p storage/framework/{sessions,views,cache} storage/logs bootstrap/cache vendor node_modules public/build
	@rm -f public/hot bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php bootstrap/cache/packages.php bootstrap/cache/services.php
	@chown -R 1000:1000 .env public storage bootstrap/cache vendor node_modules public/build
	@chmod -R 775 storage bootstrap/cache
	$(VPS_COMPOSE) up -d --build
	@$(VPS_DOCKER_EXEC) nginx nginx -s reload 2>/dev/null || true
	@$(VPS_DOCKER_EXEC) caddy caddy reload --config /etc/caddy/Caddyfile 2>/dev/null || true
	$(VPS_APP_EXEC) composer install --no-dev --optimize-autoloader --no-interaction
	@if grep -q "^APP_KEY=$$" .env; then \
		$(VPS_APP_EXEC) php artisan key:generate --force; \
	fi
	$(VPS_APP_EXEC) npm ci --ignore-scripts --no-audit --no-fund
	$(VPS_APP_EXEC) npm run build
	@if [ ! -L public/storage ]; then \
		$(VPS_APP_EXEC) php artisan storage:link; \
	fi
	$(VPS_APP_EXEC) php artisan migrate --force
	$(VPS_APP_EXEC) php artisan optimize
	@chown -R 1000:1000 storage bootstrap/cache public/build vendor node_modules 2>/dev/null || true
	@echo -e "$(C_GREEN)✔ VPS berhasil dijalankan!$(C_RESET)"
	@echo -e "  • Domain : $(C_BOLD)https://$(VPS_DOMAIN)$(C_RESET)"
	@echo -e "  • IP VPS : $(C_BOLD)http://$(VPS_HOST)$(C_RESET)"
else
	$(VPS_SSH) "cd $(VPS_DIR) && make vps"
endif

vps-up: vps ## Alias untuk make vps

.PHONY: vps-down
vps-down: ## Matikan seluruh container VPS (data database & SSL tetap aman)
	$(call run_on_vps,$(VPS_COMPOSE) down)

.PHONY: vps-restart
vps-restart: ## Restart seluruh service container VPS
	$(call run_on_vps,$(VPS_COMPOSE) restart)

.PHONY: vps-ps vps-status
vps-status: ## Tampilkan status container & port mapping VPS
	$(call run_on_vps,$(VPS_COMPOSE) ps --format "table {{.Name}}\t{{.Status}}\t{{.Ports}}")

vps-ps: vps-status ## Alias untuk make vps-status

.PHONY: vps-info
vps-info: ## Tampilkan URL domain, IP, port, & info versi software VPS
ifeq ($(IS_VPS),1)
	@echo ""
	@echo -e "  $(C_BOLD)$(C_CYAN)📌 INFORMASI VPS HOSTING — $(VPS_DOMAIN)$(C_RESET)"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@printf "  %-24s : \033[32m%s\033[0m\n" "Domain Utama" "https://$(VPS_DOMAIN)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "WWW Domain" "https://www.$(VPS_DOMAIN)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "IP Publik VPS" "http://$(VPS_HOST)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "MySQL (Localhost VPS)" "127.0.0.1:$(DB_PORT)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "phpMyAdmin (Tunnel)" "127.0.0.1:$(PMA_PORT)"
	@printf "  %-24s : \033[32m%s\033[0m\n" "Redis (Localhost VPS)" "127.0.0.1:$(REDIS_PORT)"
	@echo "  ──────────────────────────────────────────────────────────────────"
	@if $(VPS_COMPOSE) ps --status running --services 2>/dev/null | grep -qx "$(APP_SERVICE)"; then \
		echo -n "    PHP               : "; $(VPS_DOCKER_EXEC) $(APP_SERVICE) php -r "echo PHP_VERSION . PHP_EOL;"; \
		echo -n "    Laravel           : "; $(VPS_DOCKER_EXEC) $(APP_SERVICE) php artisan --version 2>/dev/null || echo "Tersedia"; \
		echo -n "    Node.js           : "; $(VPS_DOCKER_EXEC) $(APP_SERVICE) node -v; \
	else \
		echo "    (Nyalakan stack dengan 'make vps' untuk melihat rincian versi)"; \
	fi
	@echo ""
else
	$(VPS_SSH) "cd $(VPS_DIR) && make vps-info"
endif

.PHONY: vps-shell vps-shell-php
vps-shell-php: ## Masuk ke interactive terminal PHP container VPS
	$(call run_on_vps,$(VPS_APP_EXEC) bash)

vps-shell: vps-shell-php ## Alias untuk make vps-shell-php

.PHONY: vps-shell-php-root vps-root
vps-shell-php-root: ## Masuk ke terminal bash container PHP VPS sebagai ROOT
	$(call run_on_vps,$(VPS_DOCKER_EXEC) -u 0 -w /var/www/html $(APP_SERVICE) bash)

vps-root: vps-shell-php-root ## Alias untuk make vps-shell-php-root

.PHONY: vps-shell-db
vps-shell-db: ## Masuk ke bash container MySQL Database VPS
	$(call run_on_vps,$(VPS_DOCKER_EXEC) db bash)

.PHONY: vps-mysql vps-db-cli
vps-mysql: ## Masuk langsung ke interactive MySQL CLI VPS
	$(call run_on_vps,$(VPS_DOCKER_EXEC) db mysql -u$(DB_USERNAME) -p$(DB_PASSWORD) $(DB_DATABASE))

vps-db-cli: vps-mysql ## Alias untuk make vps-mysql

.PHONY: vps-shell-nginx
vps-shell-nginx: ## Masuk ke shell container Nginx VPS
	$(call run_on_vps,$(VPS_DOCKER_EXEC) nginx sh)

.PHONY: vps-shell-caddy
vps-shell-caddy: ## Masuk ke shell container Caddy VPS
	$(call run_on_vps,$(VPS_DOCKER_EXEC) caddy sh)

.PHONY: vps-shell-redis vps-redis-cli
vps-shell-redis: ## Masuk ke interactive redis-cli container Redis VPS
	$(call run_on_vps,$(VPS_DOCKER_EXEC) redis redis-cli)

vps-redis-cli: vps-shell-redis ## Alias untuk make vps-shell-redis

.PHONY: vps-dev
vps-dev: ## Jalankan Vite dev server (HMR) di container VPS
	$(call run_on_vps,$(VPS_APP_EXEC) npm run dev -- --host 0.0.0.0 --port 5173)

.PHONY: vps-build-assets
vps-build-assets: ## Build frontend assets untuk production di VPS
	$(call run_on_vps,$(VPS_APP_EXEC) npm run build)

.PHONY: vps-artisan
vps-artisan: ## Jalankan php artisan di VPS (Contoh: make vps-artisan cmd="migrate")
	$(call run_on_vps,$(VPS_APP_EXEC) php artisan $(cmd))

.PHONY: vps-migrate
vps-migrate: ## Jalankan migrasi database di VPS
	$(call run_on_vps,$(VPS_APP_EXEC) php artisan migrate --force)

.PHONY: vps-clear
vps-clear: ## Bersihkan semua cache Laravel di VPS
	$(call run_on_vps,$(VPS_APP_EXEC) php artisan optimize:clear)

.PHONY: vps-optimize
vps-optimize: ## Cache config, route, dan view Laravel di VPS
	$(call run_on_vps,$(VPS_APP_EXEC) php artisan optimize)

.PHONY: vps-perm
vps-perm: ## Perbaiki hak akses storage & bootstrap/cache di VPS
	$(call run_on_vps,$(VPS_DOCKER_EXEC) -u 0 $(APP_SERVICE) chown -R 1000:1000 /var/www/html/storage /var/www/html/bootstrap/cache && $(VPS_DOCKER_EXEC) -u 0 $(APP_SERVICE) chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache)

.PHONY: vps-logs vps-logs-php vps-logs-nginx vps-logs-caddy vps-logs-db vps-logs-redis
vps-logs: ## Pantau log realtime semua container VPS
	$(call run_on_vps,$(VPS_COMPOSE) logs -f --tail=100)

vps-logs-php: ## Pantau log container PHP VPS
	$(call run_on_vps,$(VPS_COMPOSE) logs -f --tail=100 $(APP_SERVICE))

vps-logs-nginx: ## Pantau log container Nginx VPS
	$(call run_on_vps,$(VPS_COMPOSE) logs -f --tail=100 nginx)

vps-logs-caddy: ## Pantau log container Caddy (SSL/HTTPS) VPS
	$(call run_on_vps,$(VPS_COMPOSE) logs -f --tail=100 caddy)

vps-logs-db: ## Pantau log container MySQL Database VPS
	$(call run_on_vps,$(VPS_COMPOSE) logs -f --tail=100 db)

vps-logs-redis: ## Pantau log container Redis VPS
	$(call run_on_vps,$(VPS_COMPOSE) logs -f --tail=100 redis)
