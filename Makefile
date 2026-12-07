.PHONY: dev up down logs setup-api probe services api web admin stop-api

ROOT := $(shell pwd)
COMPOSE := docker compose -f docker-compose.dev.yml
API_PID := $(ROOT)/.api-server.pid

dev: up setup-api api probe
	@echo ""
	@echo "Dev stack running. Press Ctrl+C in the api terminal or run 'make stop-api'."
	@echo "  Web:      pnpm --filter @werkstattos/web dev"
	@echo "  Admin:    pnpm --filter @werkstattos/admin dev"
	@echo "  Mailpit:  http://localhost:8025"

up:
	$(COMPOSE) up -d
	@echo "Waiting for containers..."
	@sleep 3

down:
	$(COMPOSE) down
	-$(MAKE) stop-api

logs:
	$(COMPOSE) logs -f

setup-api:
	@chmod +x docker/dev/wait-and-migrate.sh docker/dev/probe.sh
	@./docker/dev/wait-and-migrate.sh

api:
	@if [ -f $(API_PID) ] && kill -0 $$(cat $(API_PID)) 2>/dev/null; then \
		echo "API already running (pid $$(cat $(API_PID)))"; \
	else \
		rm -f $(API_PID); \
		cd api && nohup php artisan serve --host=127.0.0.1 --port=8000 >> /tmp/werkstattos-api.log 2>&1 & \
		echo $$! > $(API_PID); \
		sleep 2; \
		if kill -0 $$(cat $(API_PID)) 2>/dev/null; then \
			echo "API started at http://127.0.0.1:8000"; \
		else \
			echo "API failed to start — check /tmp/werkstattos-api.log"; \
			exit 1; \
		fi; \
	fi

stop-api:
	@if [ -f $(API_PID) ]; then \
		kill $$(cat $(API_PID)) 2>/dev/null || true; \
		rm -f $(API_PID); \
		echo "API stopped"; \
	fi

probe:
	@chmod +x docker/dev/probe.sh
	@./docker/dev/probe.sh

services:
	@echo "Postgres   localhost:5432"
	@echo "Redis      localhost:6379"
	@echo "MinIO      http://localhost:9000 (console :9001, bucket: werkstattos)"
	@echo "Mailpit    http://localhost:8025"
	@echo "Gotenberg  http://localhost:3100"

web:
	pnpm --filter @werkstattos/web dev

admin:
	pnpm --filter @werkstattos/admin dev

e2e:
	pnpm e2e:install
	pnpm e2e

prod-config:
	POSTGRES_PASSWORD=dev MINIO_ROOT_PASSWORD=dev ACME_EMAIL=ops@example.test \
		docker compose -f docker/production/compose.prod.yml config --quiet
