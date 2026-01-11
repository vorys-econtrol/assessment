#!/bin/bash

# Sales Insight Platform - Docker Compose Management Script
# Usage: ./manage.sh [start|stop|restart|status|logs]

set -e

COMPOSE_FILE="docker-compose.yml"
PROJECT_NAME="sales-insight"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

# Check if Docker is running
check_docker() {
    if ! docker info > /dev/null 2>&1; then
        echo -e "${RED}Error: Docker is not running. Please start Docker and try again.${NC}"
        exit 1
    fi
}

# Check if .env file exists
check_env_file() {
    if [ ! -f .env ]; then
        echo -e "${YELLOW}Warning: .env file not found. Creating from .env.example...${NC}"
        if [ -f .env.example ]; then
            cp .env.example .env
            echo -e "${GREEN}.env file created. Please update it with your configuration.${NC}"
        else
            echo -e "${RED}Error: .env.example not found. Please create .env manually.${NC}"
            exit 1
        fi
    fi
}

# Seed data with Python generator
seed_data() {
    local php_service="php"
    local python_service="python"
    
    # Check if data already exists (skip check during automated startup)
    local account_count=$(docker compose -f "$COMPOSE_FILE" exec -T "$php_service" php artisan tinker --execute="echo App\Models\Account::count();" 2>/dev/null || echo "0")
    
    if [ "$account_count" -gt "10" ] && [ -t 0 ]; then  # Only prompt if running interactively
        echo -e "${YELLOW}Data already exists (found $account_count accounts).${NC}"
        read -p "Regenerate data? This will delete existing data. (y/N): " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            echo -e "${GREEN}Skipping data generation.${NC}"
            return 0
        fi
        
        # Truncate tables
        echo -e "${YELLOW}Clearing existing data...${NC}"
        docker compose -f "$COMPOSE_FILE" exec -T "$php_service" php artisan tinker --execute="
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            App\Models\SalesData::truncate();
            App\Models\Deal::truncate();
            App\Models\Account::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        " 2>/dev/null || true
    elif [ "$account_count" -gt "10" ]; then
        # Non-interactive: automatically truncate
        echo -e "${YELLOW}Clearing existing data...${NC}"
        docker compose -f "$COMPOSE_FILE" exec -T "$php_service" php artisan tinker --execute="
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            App\Models\SalesData::truncate();
            App\Models\Deal::truncate();
            App\Models\Account::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        " 2>/dev/null || true
    fi
    
    echo -e "${CYAN}Generating sales data with Python (multiprocessing)...${NC}"
    echo ""
    
    # Install Python dependencies
    docker compose -f "$COMPOSE_FILE" exec -T "$python_service" pip install -q -r /var/www/html/scripts/requirements.txt 2>/dev/null || \
        docker compose -f "$COMPOSE_FILE" exec -T "$python_service" pip install -q tqdm 2>/dev/null || true
    
    # Run Python script (it will show its own progress with tqdm)
    docker compose -f "$COMPOSE_FILE" exec -T "$python_service" python3 /var/www/html/scripts/generate_sales_data.py
    
    if [ $? -ne 0 ]; then
        echo -e "${RED}Error: Python data generation failed!${NC}"
        return 1
    fi
    
    echo ""
    echo -e "${CYAN}Importing data into database...${NC}"
    
    # Import via Laravel artisan command
    docker compose -f "$COMPOSE_FILE" exec -T "$php_service" php artisan db:import-sales
    
    if [ $? -ne 0 ]; then
        echo -e "${RED}Error: Data import failed!${NC}"
        return 1
    fi
    
    echo ""
    echo -e "${GREEN}Data seeding complete!${NC}"
    return 0
}

# Start services
start_services() {
    check_docker
    check_env_file
    
    echo -e "${GREEN}Starting Sales Insight Platform...${NC}"
    echo ""
    
    # Build and start services in detached mode
    echo -e "${YELLOW}[1/5] Building and starting Docker containers...${NC}"
    docker compose -f "$COMPOSE_FILE" up -d --build
    
    echo -e "${YELLOW}[2/5] Waiting for MySQL to be ready...${NC}"
    sleep 10
    
    # Wait for MySQL healthcheck
    local max_attempts=30
    local attempt=0
    while [ $attempt -lt $max_attempts ]; do
        if docker compose -f "$COMPOSE_FILE" exec -T mysql mysqladmin ping -h localhost -u root -ppassword > /dev/null 2>&1; then
            break
        fi
        attempt=$((attempt + 1))
        sleep 2
    done
    
    # Install PHP dependencies if needed
    echo -e "${YELLOW}[3/5] Checking PHP dependencies...${NC}"
    docker compose -f "$COMPOSE_FILE" exec -T php composer install --no-interaction --quiet || true
    
    # Run migrations
    echo -e "${YELLOW}[4/6] Running database migrations...${NC}"
    docker compose -f "$COMPOSE_FILE" exec -T php php artisan migrate --force --quiet || {
        echo -e "${YELLOW}Waiting a bit more for MySQL...${NC}"
        sleep 10
        docker compose -f "$COMPOSE_FILE" exec -T php php artisan migrate --force --quiet || true
    }
    
    # Generate app key if needed
    docker compose -f "$COMPOSE_FILE" exec -T php php artisan key:generate --force --quiet || true
    
    # Generate wayfinder routes (needed for frontend)
    echo -e "${CYAN}Generating wayfinder routes...${NC}"
    docker compose -f "$COMPOSE_FILE" exec -T php php artisan wayfinder:generate --with-form --quiet || true
    
    # Seed database (creates test user and sales data)
    echo -e "${YELLOW}[5/6] Seeding database (test user and sales data)...${NC}"
    docker compose -f "$COMPOSE_FILE" exec -T php php artisan db:seed --force --quiet || true
    
    # Seed data with Python (if seeder didn't run sales data, or for regeneration)
    echo -e "${YELLOW}[6/6] Generating and importing sales data...${NC}"
    seed_data
    
    echo ""
    echo -e "${GREEN}✓ Services started successfully!${NC}"
    echo ""
    
    # Show completion ASCII art for 5 seconds
    show_completion_art
    
    echo -e "${BLUE}Your site is ready. URLs are:${NC}"
    echo -e "  • Laravel App:    ${GREEN}http://localhost:8000${NC}"
    echo -e "  • Vite Dev Server: ${GREEN}http://localhost:5173${NC}"
    echo -e "  • phpMyAdmin:     ${GREEN}http://localhost:8080${NC}"
    echo -e "  • MySQL:          ${GREEN}localhost:3306${NC}"
    echo -e "  • Redis:          ${GREEN}localhost:6379${NC}"
    echo ""
    echo -e "${CYAN}Test User Credentials (for local dev):${NC}"
    echo -e "  • Email:    ${GREEN}test@example.com${NC}"
    echo -e "  • Password: ${GREEN}password${NC}"
    echo ""
    echo -e "${YELLOW}To view logs, run: ./manage.sh logs${NC}"
    echo -e "${YELLOW}To stop services, run: ./manage.sh stop${NC}"
    
    # Try to open browser (works on macOS and Linux with xdg-open)
    if command -v open > /dev/null; then
        sleep 2
        open http://localhost:8000 2>/dev/null || true
    elif command -v xdg-open > /dev/null; then
        sleep 2
        xdg-open http://localhost:8000 2>/dev/null || true
    fi
}

# Stop services
stop_services() {
    check_docker
    
    echo -e "${YELLOW}Stopping Sales Insight Platform...${NC}"
    docker compose -f "$COMPOSE_FILE" down
    
    echo -e "${GREEN}✓ Services stopped successfully!${NC}"
}

# Restart services
restart_services() {
    echo -e "${YELLOW}Restarting Sales Insight Platform...${NC}"
    stop_services
    sleep 2
    start_services
}

# Show status
show_status() {
    check_docker
    
    echo -e "${BLUE}Sales Insight Platform Status:${NC}"
    echo ""
    docker compose -f "$COMPOSE_FILE" ps
}

# Show logs
show_logs() {
    check_docker
    
    if [ -z "$1" ]; then
        echo -e "${YELLOW}Showing logs for all services (Ctrl+C to exit)...${NC}"
        docker compose -f "$COMPOSE_FILE" logs -f
    else
        echo -e "${YELLOW}Showing logs for service: $1 (Ctrl+C to exit)...${NC}"
        docker compose -f "$COMPOSE_FILE" logs -f "$1"
    fi
}

# Cleanup Docker (remove unused resources)
cleanup_docker() {
    check_docker
    
    echo -e "${YELLOW}Cleaning up Docker unused resources...${NC}"
    echo -e "${YELLOW}This will remove:${NC}"
    echo "  • Unused images"
    echo "  • Stopped containers"
    echo "  • Unused volumes"
    echo "  • Build cache"
    echo ""
    read -p "Continue? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        docker system prune -a --volumes --force
        echo -e "${GREEN}✓ Docker cleanup complete!${NC}"
        
        echo ""
        echo -e "${BLUE}Current Docker disk usage:${NC}"
        docker system df
    else
        echo -e "${YELLOW}Cleanup cancelled.${NC}"
    fi
}

# Show completion ASCII art for 5 seconds with quote and progress bar
show_completion_art() {
    local duration=5
    local interval=0.1
    local steps=$((duration * 10))
    local current=0
    
    # Clear screen and show art
    clear
    echo -e "${CYAN}"
    if [ -f "art.txt" ]; then
        cat art.txt
    else
        echo "ASCII art not found"
    fi
    echo -e "${NC}"
    echo ""
    
    # Show quote centered
    local quote="Your focus determines your reality"
    local quote_length=${#quote}
    local terminal_width=$(tput cols 2>/dev/null || echo 80)
    local padding=$(( (terminal_width - quote_length) / 2 ))
    
    printf "%${padding}s" ""
    echo -e "${YELLOW}\"${quote}\"${NC}"
    echo ""
    
    # Show progress bar that updates over 5 seconds
    for ((i=0; i<=steps; i++)); do
        local progress=$((i * 100 / steps))
        local filled=$((i * 50 / steps))
        local empty=$((50 - filled))
        
        # Move cursor to beginning of line and print progress bar
        printf "\r${CYAN}["
        printf "%${filled}s" | tr ' ' '='
        printf "%${empty}s" | tr ' ' ' '
        printf "] ${progress}%%${NC}"
        
        sleep $interval
    done
    echo ""  # New line after progress bar
    
    sleep 0.5
    clear
}

# Main script logic
case "${1:-}" in
    start)
        start_services
        ;;
    stop)
        stop_services
        ;;
    restart)
        restart_services
        ;;
    status)
        show_status
        ;;
    logs)
        show_logs "$2"
        ;;
    cleanup)
        cleanup_docker
        ;;
    seed)
        check_docker
        seed_data
        ;;
    *)
        echo -e "${BLUE}Sales Insight Platform - Docker Compose Manager${NC}"
        echo ""
        echo "Usage: ./manage.sh [command]"
        echo ""
        echo "Commands:"
        echo "  start     - Start all services in detached mode"
        echo "  stop      - Stop all services"
        echo "  restart   - Restart all services"
        echo "  status    - Show status of all services"
        echo "  logs      - Show logs (optionally specify service: php, nginx, node, mysql, redis)"
        echo "  cleanup   - Clean up unused Docker resources (images, containers, volumes, cache)"
        echo "  seed      - Run Python data generator and import (can be run separately)"
        echo ""
        echo "Examples:"
        echo "  ./manage.sh start"
        echo "  ./manage.sh logs php"
        echo "  ./manage.sh restart"
        echo "  ./manage.sh cleanup"
        echo "  ./manage.sh seed"
        exit 1
        ;;
esac
