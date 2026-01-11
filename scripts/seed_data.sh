#!/bin/bash
# Sales Data Seeding Script - Runs Python generator and imports data

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
COMPOSE_FILE="$PROJECT_DIR/docker-compose.yml"

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

# Check if Docker containers are running
check_containers() {
    if ! docker compose -f "$COMPOSE_FILE" ps | grep -q "Up"; then
        echo -e "${RED}Error: Docker containers are not running. Please run ./manage.sh start first.${NC}"
        exit 1
    fi
}

# Check if data already exists
check_existing_data() {
    local php_container="sales-insight-php"
    
    count=$(docker compose -f "$COMPOSE_FILE" exec -T "$php_container" php artisan tinker --execute="echo App\Models\Account::count();" 2>/dev/null || echo "0")
    
    if [ "$count" -gt "0" ]; then
        echo -e "${YELLOW}Data already exists (found $count accounts).${NC}"
        read -p "Do you want to regenerate? This will delete existing data. (y/N): " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            echo -e "${GREEN}Skipping data generation.${NC}"
            exit 0
        fi
        
        # Truncate tables
        echo -e "${YELLOW}Clearing existing data...${NC}"
        docker compose -f "$COMPOSE_FILE" exec -T "$php_container" php artisan tinker --execute="
            App\Models\SalesData::truncate();
            App\Models\Deal::truncate();
            App\Models\Account::truncate();
        " 2>/dev/null || true
    fi
}

# Run Python data generator
generate_data() {
    echo -e "${CYAN}Step 1: Generating sales data with Python...${NC}"
    echo ""
    
    # Install Python dependencies if needed
    docker compose -f "$COMPOSE_FILE" exec -T python pip install -q -r /var/www/html/scripts/requirements.txt 2>/dev/null || \
        docker compose -f "$COMPOSE_FILE" exec -T python pip install -q tqdm 2>/dev/null || true
    
    # Run Python script
    docker compose -f "$COMPOSE_FILE" exec -T python python3 /var/www/html/scripts/generate_sales_data.py
    
    if [ $? -ne 0 ]; then
        echo -e "${RED}Error: Python data generation failed!${NC}"
        exit 1
    fi
    
    echo ""
    echo -e "${GREEN}Data generation complete!${NC}"
    echo ""
}

# Import data via Laravel
import_data() {
    echo -e "${CYAN}Step 2: Importing data into database...${NC}"
    echo ""
    
    docker compose -f "$COMPOSE_FILE" exec -T sales-insight-php php artisan db:import-sales
    
    if [ $? -ne 0 ]; then
        echo -e "${RED}Error: Data import failed!${NC}"
        exit 1
    fi
    
    echo ""
    echo -e "${GREEN}Data import complete!${NC}"
}

# Main execution
main() {
    check_containers
    check_existing_data
    generate_data
    import_data
    
    echo ""
    echo -e "${GREEN}Sales data seeding completed successfully!${NC}"
}

main
