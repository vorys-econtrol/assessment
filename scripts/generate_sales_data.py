#!/usr/bin/env python3
"""
Sales Data Generator - Python Multiprocessing Script
Generates realistic sales data for 10 years matching original static values.
"""

import csv
import json
import multiprocessing as mp
import random
from datetime import datetime, timedelta
from pathlib import Path
from typing import Dict, List, Tuple

from tqdm import tqdm

# Target metrics (matching original controller)
TARGET_MONTHLY_SALES = 125000
TARGET_OPEN_DEALS = 42
TARGET_ACTIVE_ACCOUNTS = 318

# Business patterns
BUSINESS_TYPES = [
    'Technologies', 'Solutions', 'Industries', 'Systems', 'Services',
    'Group', 'Partners', 'Enterprises', 'Consulting', 'Digital',
    'Global', 'Regional', 'National', 'International', 'Premier',
]

PRODUCT_CATEGORIES = [
    'Software License',
    'Consulting Services',
    'Support & Maintenance',
    'Implementation',
    'Training',
    'Integration',
    'Custom Development',
]

DEAL_NAMES = [
    'Annual Contract',
    'Quarterly Services',
    'Implementation Project',
    'Support Agreement',
    'Custom Development',
    'Integration Services',
    'Training Program',
    'Maintenance Contract',
]


def generate_account_name(company_name: str) -> str:
    """Generate realistic account name."""
    return f"{company_name} {random.choice(BUSINESS_TYPES)}"


def calculate_seasonal_multiplier(month: int) -> float:
    """Calculate seasonal multiplier for sales."""
    multipliers = {
        1: 0.85, 2: 0.85,  # Jan-Feb: Lower
        3: 0.95, 4: 0.95,  # Mar-Apr: Building up
        5: 1.0, 6: 1.0, 7: 1.0, 8: 1.0,  # May-Aug: Normal
        9: 1.1, 10: 1.1,  # Sep-Oct: Building
        11: 1.2, 12: 1.2,  # Nov-Dec: Peak season
    }
    return multipliers.get(month, 1.0)


def calculate_growth_multiplier(days_since_start: int, total_days: int) -> float:
    """Calculate growth multiplier (1.0 to 1.5 over 10 years)."""
    if total_days == 0:
        return 1.0
    return 1.0 + (days_since_start / total_days) * 0.5


def get_sales_count_for_day(date: datetime) -> int:
    """Get number of sales for a given day (realistic: 0-5)."""
    day_of_week = date.weekday()
    is_weekend = day_of_week >= 5  # Saturday=5, Sunday=6
    
    if is_weekend:
        rand_val = random.randint(1, 100)
        if rand_val <= 60:
            return 0
        elif rand_val <= 90:
            return 1
        return 2
    else:
        rand_val = random.randint(1, 100)
        if rand_val <= 20:
            return 1
        elif rand_val <= 60:
            return 2
        elif rand_val <= 85:
            return 3
        elif rand_val <= 95:
            return 4
        return 5


def calculate_daily_sales_target(date: datetime, start_date: datetime, total_days: int) -> float:
    """Calculate daily sales target with realistic business patterns."""
    base_target = 4166.67  # ~$4,166 to achieve ~$125k monthly
    
    # Seasonal patterns
    seasonal_mult = calculate_seasonal_multiplier(date.month)
    
    # Weekday pattern
    weekday_mult = 0.7 if date.weekday() >= 5 else 1.0
    
    # Growth trend
    days_since_start = (date - start_date).days
    growth_mult = calculate_growth_multiplier(days_since_start, total_days)
    
    # Random variation
    random_variation = random.uniform(0.85, 1.15)
    
    target = base_target * seasonal_mult * weekday_mult * growth_mult * random_variation
    
    # Clamp to realistic bounds
    return max(2000, min(18000, target))


def generate_accounts_worker(args: Tuple[int, int]) -> List[Dict]:
    """Worker function to generate a batch of accounts."""
    start_idx, batch_size = args
    accounts = []
    random.seed()  # Ensure each worker has different seed
    
    for i in range(batch_size):
        account_num = start_idx + i + 1
        company_name = f"Company{account_num:04d}"
        business_type = random.choice(['Technologies', 'Solutions', 'Industries', 'Systems', 'Services',
                                      'Group', 'Partners', 'Enterprises', 'Consulting', 'Digital'])
        name = f"{company_name} {business_type}"
        email = f"{company_name.lower()}@example.com"
        
        # Status distribution: ~70% active, ~20% inactive, ~10% suspended
        status_rand = random.randint(1, 100)
        if status_rand <= 70:
            status = 'active'
            if random.randint(1, 100) <= 80:
                days_ago = random.randint(0, 30)
            else:
                days_ago = random.randint(31, 90)
        elif status_rand <= 90:
            status = 'inactive'
            days_ago = random.randint(90, 180)
        else:
            status = 'suspended'
            days_ago = random.randint(180, 365)
        
        last_active_at = (datetime.now() - timedelta(days=days_ago)).isoformat()
        created_at = (datetime.now() - timedelta(days=random.randint(0, 3650))).isoformat()
        deleted_at = None
        
        if random.randint(1, 10) <= 2:  # 20% deleted
            deleted_at = created_at if random.random() < 0.5 else (datetime.now() - timedelta(days=random.randint(1, 365))).isoformat()
        
        accounts.append({
            'name': name,
            'email': email,
            'status': status,
            'last_active_at': last_active_at,
            'created_at': created_at,
            'updated_at': created_at,
            'deleted_at': deleted_at,
        })
    
    return accounts


def generate_deals_worker(args: Tuple[int, int, List[int]]) -> List[Dict]:
    """Worker function to generate a batch of deals."""
    start_idx, batch_size, account_ids = args
    deals = []
    random.seed()  # Ensure each worker has different seed
    
    # Target distribution (will be managed globally, not per batch)
    # For simplicity, just generate with proper distribution per batch
    
    for i in range(batch_size):
        account_id = random.choice(account_ids)
        deal_num = start_idx + i + 1
        deal_name = f"{random.choice(DEAL_NAMES)} - Deal{deal_num:04d}"
        
        # Amount distribution
        amount_rand = random.randint(1, 100)
        if amount_rand <= 60:
            amount = round(random.uniform(10000, 50000), 2)
        elif amount_rand <= 85:
            amount = round(random.uniform(50000, 100000), 2)
        else:
            amount = round(random.uniform(100000, 500000), 2)
        
        # Determine status based on random distribution (will achieve ~35% open globally)
        status_rand = random.randint(1, 100)
        if status_rand <= 35:
            status = 'open'
            stage = 'prospecting' if random.randint(1, 100) <= 60 else 'negotiation'
            closed_at = None
            deleted_at = None
        elif status_rand <= 75:
            status = 'closed'
            stage = 'closed_won'
            closed_at = (datetime.now() - timedelta(days=random.randint(1, 730))).isoformat()
            deleted_at = None
        elif status_rand <= 95:
            status = 'closed'
            stage = 'closed_lost'
            closed_at = (datetime.now() - timedelta(days=random.randint(1, 730))).isoformat()
            deleted_at = None
        else:
            status = 'open'
            stage = 'prospecting'
            closed_at = None
            deleted_at = (datetime.now() - timedelta(days=random.randint(1, 365))).isoformat()
        
        created_at = (datetime.now() - timedelta(days=random.randint(1, 1095))).isoformat()
        
        deals.append({
            'account_id': account_id,
            'name': deal_name,
            'amount': amount,
            'stage': stage,
            'status': status,
            'closed_at': closed_at,
            'created_at': created_at,
            'updated_at': created_at,
            'deleted_at': deleted_at,
        })
    
    return deals


def generate_sales_for_day_worker(args: Tuple[datetime, datetime, int, List[int], List[int]]) -> List[Dict]:
    """Worker function to generate sales for a single day."""
    date, start_date, total_days, account_ids, deal_ids = args
    random.seed()  # Ensure each worker has different seed
    
    sales = []
    daily_target = calculate_daily_sales_target(date, start_date, total_days)
    sales_count = get_sales_count_for_day(date)
    
    if sales_count == 0:
        return sales
    
    remaining_target = daily_target
    
    for i in range(sales_count):
        if i == sales_count - 1:
            amount = max(1000, remaining_target)
        else:
            percentage = random.uniform(0.20, 0.60)
            amount = max(1000, remaining_target * percentage)
            remaining_target -= amount
        
        # Add variation
        variation = random.uniform(0.80, 1.20)
        amount = round(amount * variation, 2)
        amount = max(1000, min(50000, amount))
        
        account_id = random.choice(account_ids)
        deal_id = None
        if deal_ids and random.randint(1, 100) <= 40:
            deal_id = random.choice(deal_ids)
        
        sales.append({
            'sale_date': date.strftime('%Y-%m-%d'),
            'account_id': account_id,
            'deal_id': deal_id,  # Will be NULL if None
            'amount': amount,
            'currency': 'USD',
            'product_category': random.choice(PRODUCT_CATEGORIES),
            'created_at': date.strftime('%Y-%m-%d %H:%M:%S'),
            'updated_at': date.strftime('%Y-%m-%d %H:%M:%S'),
        })
    
    return sales


def generate_accounts(num_accounts: int = 450, num_workers: int = None) -> List[Dict]:
    """Generate accounts using multiprocessing."""
    if num_workers is None:
        num_workers = min(mp.cpu_count(), 8)
    
    batch_size = max(50, num_accounts // (num_workers * 2))
    batches = [(i * batch_size, min(batch_size, num_accounts - i * batch_size)) 
               for i in range((num_accounts + batch_size - 1) // batch_size)]
    
    accounts = []
    with mp.Pool(num_workers) as pool:
        results = list(tqdm(
            pool.imap(generate_accounts_worker, batches),
            total=len(batches),
            desc="Generating accounts",
            unit="batch"
        ))
        for batch_accounts in results:
            accounts.extend(batch_accounts)
    
    return accounts


def generate_deals(num_deals: int = 120, account_ids: List[int] = None, num_workers: int = None) -> List[Dict]:
    """Generate deals using multiprocessing."""
    if num_workers is None:
        num_workers = min(mp.cpu_count(), 8)
    
    if account_ids is None:
        account_ids = list(range(1, 451))  # Default account IDs
    
    batch_size = max(20, num_deals // (num_workers * 2))
    batches = [(i * batch_size, min(batch_size, num_deals - i * batch_size), account_ids)
               for i in range((num_deals + batch_size - 1) // batch_size)]
    
    deals = []
    with mp.Pool(num_workers) as pool:
        results = list(tqdm(
            pool.imap(generate_deals_worker, batches),
            total=len(batches),
            desc="Generating deals",
            unit="batch"
        ))
        for batch_deals in results:
            deals.extend(batch_deals)
    
    return deals


def generate_sales_data(start_date: datetime, end_date: datetime, account_ids: List[int], deal_ids: List[int], num_workers: int = None) -> List[Dict]:
    """Generate sales data for date range using multiprocessing."""
    if num_workers is None:
        num_workers = min(mp.cpu_count(), 4)  # Fewer workers for date iteration
    
    current_date = start_date
    dates = []
    while current_date <= end_date:
        dates.append(current_date)
        current_date += timedelta(days=1)
    
    total_days = (end_date - start_date).days
    
    # Prepare arguments for workers
    args_list = [(date, start_date, total_days, account_ids, deal_ids) for date in dates]
    
    # Process in chunks to avoid memory issues
    chunk_size = 100  # Process 100 days at a time
    all_sales = []
    
    for chunk_start in range(0, len(args_list), chunk_size):
        chunk = args_list[chunk_start:chunk_start + chunk_size]
        with mp.Pool(num_workers) as pool:
            results = list(tqdm(
                pool.imap(generate_sales_for_day_worker, chunk),
                total=len(chunk),
                desc=f"Generating sales (days {chunk_start+1}-{min(chunk_start+chunk_size, len(args_list))})",
                unit="day",
                leave=False
            ))
            for day_sales in results:
                all_sales.extend(day_sales)
    
    return all_sales


def write_csv(filename: str, data: List[Dict], fieldnames: List[str]):
    """Write data to CSV file."""
    with open(filename, 'w', newline='', encoding='utf-8') as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames, extrasaction='ignore')
        writer.writeheader()
        writer.writerows(data)


def write_sql_dump(filename: str, table: str, data: List[Dict], fieldnames: List[str]):
    """Write SQL INSERT statements to file."""
    with open(filename, 'w', encoding='utf-8') as f:
        f.write(f"-- SQL Dump for {table}\n")
        f.write(f"-- Generated: {datetime.now().isoformat()}\n\n")
        f.write("SET FOREIGN_KEY_CHECKS=0;\n")
        f.write(f"TRUNCATE TABLE `{table}`;\n\n")
        
        if not data:
            f.write(f"-- No data to insert for {table}\n")
            f.write("SET FOREIGN_KEY_CHECKS=1;\n")
            return
        
        # Batch inserts for performance (500 records per statement)
        batch_size = 500
        for i in range(0, len(data), batch_size):
            batch = data[i:i+batch_size]
            values = []
            for row in batch:
                row_values = []
                for field in fieldnames:
                    value = row.get(field)
                    if value is None or value == '':
                        row_values.append('NULL')
                    elif isinstance(value, str):
                        # Escape single quotes, backslashes, and special chars
                        escaped = value.replace('\\', '\\\\').replace("'", "''").replace('\n', '\\n').replace('\r', '\\r')
                        row_values.append(f"'{escaped}'")
                    elif isinstance(value, (int, float)):
                        # Format floats with 2 decimals for amounts
                        if isinstance(value, float) and field == 'amount':
                            row_values.append(f"{value:.2f}")
                        else:
                            row_values.append(str(value))
                    elif isinstance(value, bool):
                        row_values.append('1' if value else '0')
                    else:
                        escaped = str(value).replace('\\', '\\\\').replace("'", "''")
                        row_values.append(f"'{escaped}'")
                values.append(f"({', '.join(row_values)})")
            
            f.write(f"INSERT INTO `{table}` ({', '.join([f'`{f}`' for f in fieldnames])}) VALUES\n")
            f.write(",\n".join(values))
            f.write(";\n\n")
        
        f.write("SET FOREIGN_KEY_CHECKS=1;\n")


def main():
    """Main function to generate all sales data."""
    print("=" * 70)
    print("Sales Data Generator - Python Multiprocessing")
    print("=" * 70)
    print()
    
    # Create output directory (works in Docker and locally)
    if Path('/var/www/html').exists():
        base_path = Path('/var/www/html')
    else:
        base_path = Path(__file__).parent.parent
    
    output_dir = base_path / 'storage/app/seeder_data'
    output_dir.mkdir(parents=True, exist_ok=True)
    
    # Configuration
    num_accounts = 450
    num_deals = 120
    start_date = datetime.now() - timedelta(days=3650)  # 10 years ago
    end_date = datetime.now()
    
    print(f"Configuration:")
    print(f"  - Accounts: {num_accounts}")
    print(f"  - Deals: {num_deals}")
    print(f"  - Date Range: {start_date.date()} to {end_date.date()} ({(end_date - start_date).days} days)")
    print(f"  - Workers: {mp.cpu_count()}")
    print()
    
    # Generate accounts
    print("Step 1: Generating accounts...")
    accounts = generate_accounts(num_accounts)
    print(f"Generated {len(accounts)} accounts")
    
    # Save accounts SQL (primary output for bulk import)
    accounts_sql = output_dir / 'accounts.sql'
    write_sql_dump(str(accounts_sql), 'accounts', accounts,
                   ['name', 'email', 'status', 'last_active_at', 'created_at', 'updated_at', 'deleted_at'])
    print(f"Created SQL dump: {accounts_sql}")
    
    # Generate account IDs (will be assigned by database, use sequential for now)
    # Note: After import, IDs will be auto-generated by MySQL
    account_ids = list(range(1, len(accounts) + 1))
    
    # Generate deals (use account IDs sequentially)
    print("\nStep 2: Generating deals...")
    deals = generate_deals(num_deals, account_ids)
    print(f"Generated {len(deals)} deals")
    
    # Save deals SQL
    deals_sql = output_dir / 'deals.sql'
    write_sql_dump(str(deals_sql), 'deals', deals,
                   ['account_id', 'name', 'amount', 'stage', 'status', 'closed_at', 'created_at', 'updated_at', 'deleted_at'])
    print(f"Created SQL dump: {deals_sql}")
    
    # Generate deal IDs (will be auto-generated, use placeholder range)
    deal_ids = list(range(1, num_deals + 1))  # Placeholder IDs
    
    # Generate sales data
    print(f"\nStep 3: Generating sales data for {(end_date - start_date).days} days...")
    sales = generate_sales_data(start_date, end_date, account_ids, deal_ids)
    print(f"Generated {len(sales)} sales records")
    
    # Sales data SQL in chunks (too large for single file)
    print("\nStep 4: Creating SQL dumps for bulk import...")
    sales_chunk_size = 10000
    chunk_count = 0
    for chunk_idx in range(0, len(sales), sales_chunk_size):
        chunk = sales[chunk_idx:chunk_idx + sales_chunk_size]
        chunk_num = chunk_idx // sales_chunk_size + 1
        chunk_file = output_dir / f'sales_data_chunk_{chunk_num}.sql'
        
        # For first chunk, include TRUNCATE
        if chunk_idx == 0:
            write_sql_dump(str(chunk_file), 'sales_data', chunk,
                           ['sale_date', 'account_id', 'deal_id', 'amount', 'currency', 'product_category', 'created_at', 'updated_at'])
        else:
            # Subsequent chunks just have INSERT (no TRUNCATE)
            with open(chunk_file, 'w', encoding='utf-8') as f:
                values = []
                for row in chunk:
                    row_values = []
                    for field in ['sale_date', 'account_id', 'deal_id', 'amount', 'currency', 'product_category', 'created_at', 'updated_at']:
                        value = row.get(field)
                        if value is None or value == '':
                            row_values.append('NULL')
                        elif isinstance(value, str):
                            # Escape single quotes, backslashes, and special chars
                            escaped = value.replace('\\', '\\\\').replace("'", "''").replace('\n', '\\n').replace('\r', '\\r')
                            row_values.append(f"'{escaped}'")
                        elif isinstance(value, (int, float)):
                            # Format floats with 2 decimals for amounts
                            if isinstance(value, float) and field == 'amount':
                                row_values.append(f"{value:.2f}")
                            else:
                                row_values.append(str(value))
                        else:
                            escaped = str(value).replace('\\', '\\\\').replace("'", "''")
                            row_values.append(f"'{escaped}'")
                    values.append(f"({', '.join(row_values)})")
                
                f.write(f"INSERT INTO `sales_data` (`sale_date`, `account_id`, `deal_id`, `amount`, `currency`, `product_category`, `created_at`, `updated_at`) VALUES\n")
                f.write(",\n".join(values))
                f.write(";\n")
        
        chunk_count += 1
        print(f"Created SQL dump: {chunk_file} (chunk {chunk_num}, {len(chunk)} records)")
    
    print()
    print("=" * 70)
    print("Data generation complete!")
    print(f"Output directory: {output_dir}")
    print(f"Generated {len(accounts)} accounts, {len(deals)} deals, {len(sales)} sales records")
    print(f"Created {chunk_count + 2} SQL files for bulk import")
    print("=" * 70)


if __name__ == '__main__':
    main()
