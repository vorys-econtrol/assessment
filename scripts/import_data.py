#!/usr/bin/env python3
"""
Bulk Data Importer - Imports generated CSV/SQL files into MySQL via Laravel/PHP
"""

import json
import os
import subprocess
import sys
from pathlib import Path

def import_via_laravel_artisan(sql_file: str) -> bool:
    """Import SQL file using Laravel artisan command."""
    try:
        cmd = f"php artisan db:import {sql_file}"
        result = subprocess.run(cmd, shell=True, capture_output=True, text=True, cwd='/var/www/html')
        return result.returncode == 0
    except Exception as e:
        print(f"Error importing via Laravel: {e}")
        return False


def import_via_mysql_cli(sql_file: str, db_config: dict) -> bool:
    """Import SQL file directly via MySQL CLI."""
    try:
        host = db_config.get('host', 'mysql')
        port = db_config.get('port', '3306')
        database = db_config.get('database', 'sales_insight')
        user = db_config.get('username', 'sail')
        password = db_config.get('password', 'password')
        
        cmd = [
            'mysql',
            f'-h{host}',
            f'-P{port}',
            f'-u{user}',
            f'-p{password}',
            database,
            f'-e"source {sql_file}"'
        ]
        
        # Alternative approach: pipe SQL file
        with open(sql_file, 'r') as f:
            mysql_cmd = [
                'mysql',
                f'-h{host}',
                f'-P{port}',
                f'-u{user}',
                f'-p{password}',
                database
            ]
            result = subprocess.run(mysql_cmd, stdin=f, capture_output=True, text=True)
            return result.returncode == 0
            
    except Exception as e:
        print(f"Error importing via MySQL CLI: {e}")
        return False


def main():
    """Main import function."""
    data_dir = Path('/var/www/html/storage/app/seeder_data') #assume user is on docker control for now. 
    
    if not data_dir.exists():
        print("Error: Seeder data directory not found!")
        sys.exit(1)
    
    # Find SQL files
    sql_files = sorted(data_dir.glob('*.sql'))
    
    if not sql_files:
        print("Error: No SQL files found to import!")
        sys.exit(1)
    
    print(f"Found {len(sql_files)} SQL files to import")
    
    # Import in order: accounts, deals, sales_data
    accounts_sql = data_dir / 'accounts.sql'
    deals_sql = data_dir / 'deals.sql'
    sales_sql_files = sorted(data_dir.glob('sales_data_chunk_*.sql'))
    
    # Get DB config from environment or defaults
    #todo - maybe save to python helper if repeated usage. 
    db_config = {
        'host': os.getenv('DB_HOST', 'mysql'),
        'port': os.getenv('DB_PORT', '3306'),
        'database': os.getenv('DB_DATABASE', 'sales_insight'),
        'username': os.getenv('DB_USERNAME', 'sail'),
        'password': os.getenv('DB_PASSWORD', 'password'),
    }
    
    success = True
    
    if accounts_sql.exists():
        print(f"Importing accounts from {accounts_sql.name}...")
        if import_via_mysql_cli(str(accounts_sql), db_config):
            print("Accounts imported successfully")
        else:
            print("Failed to import accounts")
            success = False
    
    if deals_sql.exists():
        print(f"Importing deals from {deals_sql.name}...")
        if import_via_mysql_cli(str(deals_sql), db_config):
            print("Deals imported successfully")
        else:
            print("Failed to import deals")
            success = False
    
    for sales_file in sales_sql_files:
        print(f"Importing sales data from {sales_file.name}...")
        if import_via_mysql_cli(str(sales_file), db_config):
            print(f"{sales_file.name} imported successfully")
        else:
            print(f"Failed to import {sales_file.name}")
            success = False
    
    if success:
        print("\nAll data imported successfully!")
        sys.exit(0)
    else:
        print("\nSome imports failed!")
        sys.exit(1)


if __name__ == '__main__':
    main()
