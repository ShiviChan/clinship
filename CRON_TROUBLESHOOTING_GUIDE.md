# Laravel Cron Troubleshooting Guide for Production Servers

## Quick Diagnostic Commands

### 1. Check if cron is running
```bash
# Check cron service status
sudo systemctl status cron        # Ubuntu/Debian
sudo systemctl status crond       # CentOS/RHEL

# Start cron if not running
sudo systemctl start cron
sudo systemctl enable cron        # Enable auto-start
```

### 2. Verify crontab entries
```bash
# Check current user's crontab
crontab -l

# Check www-data user's crontab
sudo crontab -u www-data -l

# Check system-wide cron
sudo cat /etc/crontab
```

### 3. Test Laravel scheduler manually
```bash
cd /var/www/html/clinship_aggr
php artisan schedule:list          # See all scheduled commands
php artisan schedule:run           # Run scheduler once
php artisan schedule:run -v        # Verbose output
```

## Common Issues and Solutions

### Issue 1: "Command not found" errors

**Symptoms:**
- Cron logs show "php: command not found"
- Scheduled tasks not executing

**Solutions:**
```bash
# Find PHP path
which php
whereis php

# Update crontab with full PHP path
* * * * * cd /var/www/html/clinship_aggr && /usr/bin/php artisan schedule:run

# Alternative: Set PATH in crontab
PATH=/usr/local/bin:/usr/bin:/bin
* * * * * cd /var/www/html/clinship_aggr && php artisan schedule:run
```

### Issue 2: Permission denied errors

**Symptoms:**
- "Permission denied" in cron logs
- Log files not being created/updated

**Solutions:**
```bash
# Fix Laravel permissions
sudo chown -R www-data:www-data /var/www/html/clinship_aggr
sudo chmod -R 755 /var/www/html/clinship_aggr
sudo chmod -R 775 /var/www/html/clinship_aggr/storage
sudo chmod -R 775 /var/www/html/clinship_aggr/bootstrap/cache

# Create log directories if missing
sudo mkdir -p /var/www/html/clinship_aggr/storage/app/Commands_logs
sudo chown www-data:www-data /var/www/html/clinship_aggr/storage/app/Commands_logs
```

### Issue 3: Environment variables not loaded

**Symptoms:**
- Database connection errors in cron
- Missing configuration values

**Solutions:**
```bash
# Verify .env file exists and is readable
cd /var/www/html/clinship_aggr
ls -la .env
cat .env | grep -E "(DB_|APP_)"

# Update crontab to load environment
* * * * * cd /var/www/html/clinship_aggr && php artisan schedule:run --env=production

# Or source .env in crontab
* * * * * cd /var/www/html/clinship_aggr && /bin/bash -c '. .env && php artisan schedule:run'
```

### Issue 4: Database connection failures

**Symptoms:**
- "Connection refused" errors
- MySQL/database timeout errors

**Solutions:**
```bash
# Test database connection
cd /var/www/html/clinship_aggr
php artisan tinker
>>> DB::connection()->getPdo();

# Check database service
sudo systemctl status mysql       # or mariadb
sudo systemctl restart mysql

# Verify database credentials in .env
grep -E "DB_" .env

# Test connection with mysql client
mysql -h localhost -u your_db_user -p your_db_name
```

### Issue 5: Memory or timeout issues

**Symptoms:**
- Commands timing out
- "Maximum execution time exceeded"
- Out of memory errors

**Solutions:**
```bash
# Check PHP memory and time limits
php -i | grep -E "(memory_limit|max_execution_time)"

# Update php.ini for CLI
sudo nano /etc/php/7.3/cli/php.ini  # Adjust version as needed
# Set:
memory_limit = 512M
max_execution_time = 300

# Or use command-line options
* * * * * cd /var/www/html/clinship_aggr && php -d memory_limit=512M -d max_execution_time=300 artisan schedule:run
```

### Issue 6: Multiple servers running same cron

**Symptoms:**
- Duplicate task executions
- Lock file conflicts

**Solutions:**
In your `Kernel.php`, ensure you have:
```php
$schedule->command('your-command')
    ->everyFiveMinutes()
    ->onOneServer()              // Only run on one server
    ->withoutOverlapping(30);    // Prevent overlapping executions
```

### Issue 7: Timezone issues

**Symptoms:**
- Commands running at wrong times
- Scheduled times not matching server time

**Solutions:**
```bash
# Check server timezone
timedatectl status
date

# Set correct timezone
sudo timedatectl set-timezone Asia/Kolkata

# Verify Laravel timezone in config/app.php
grep timezone config/app.php

# Or set in .env
echo "APP_TIMEZONE=Asia/Kolkata" >> .env
```

## Debugging Steps

### Step 1: Enable detailed logging
```bash
# Add to crontab for detailed logging
* * * * * cd /var/www/html/clinship_aggr && php artisan schedule:run >> /var/log/laravel-cron.log 2>&1

# Monitor the log
tail -f /var/log/laravel-cron.log
```

### Step 2: Test individual commands
```bash
cd /var/www/html/clinship_aggr

# Test your 5-minute commands
php artisan amazon:track-shipments
php artisan webhook:monitor-failures
php artisan amazon:resync-orders
```

### Step 3: Check system logs
```bash
# Check cron system logs
sudo tail -f /var/log/cron.log
sudo tail -f /var/log/syslog | grep cron

# Check Laravel application logs
tail -f /var/www/html/clinship_aggr/storage/logs/laravel.log
```

### Step 4: Verify command existence
```bash
cd /var/www/html/clinship_aggr

# List all available artisan commands
php artisan list

# Check specific commands exist
php artisan list | grep -E "(amazon|webhook|orders)"
```

## Monitoring and Maintenance

### Daily monitoring script
Create `/usr/local/bin/daily-cron-check.sh`:
```bash
#!/bin/bash
LOG_DIR="/var/www/html/clinship_aggr/storage/app/Commands_logs"
YESTERDAY=$(date -d "yesterday" +%Y-%m-%d)

echo "=== Daily Cron Report for $YESTERDAY ==="

# Check if logs were updated yesterday
find $LOG_DIR -name "*.log" -newermt "$YESTERDAY 00:00" -not -newermt "$YESTERDAY 23:59" -exec echo "Updated: {}" \;

# Count entries in each log
for log in $LOG_DIR/*.log; do
    if [ -f "$log" ]; then
        count=$(grep -c "$YESTERDAY" "$log" 2>/dev/null || echo "0")
        echo "$(basename $log): $count entries"
    fi
done
```

### Weekly cleanup script
```bash
#!/bin/bash
# Clean old log files (keep last 30 days)
find /var/www/html/clinship_aggr/storage/logs/ -name "*.log" -mtime +30 -delete
find /var/www/html/clinship_aggr/storage/app/Commands_logs/ -name "*.log" -mtime +30 -delete
```

## Production Checklist

When deploying to production, verify:

- [ ] System cron service is running
- [ ] Crontab entry is added for correct user (www-data recommended)
- [ ] PHP path is correct in crontab
- [ ] Project path is correct in crontab
- [ ] All required directories exist and have correct permissions
- [ ] .env file is present and configured
- [ ] Database connection works
- [ ] All required PHP extensions are installed
- [ ] Timezone is correctly set
- [ ] Log directories are writable
- [ ] Test commands work manually
- [ ] Monitor logs for 24 hours after deployment

## Emergency Commands

### Stop all scheduled tasks temporarily
```bash
# Comment out crontab entry
crontab -e
# Add # at beginning of line

# Or remove crontab entirely
crontab -r
```

### Force kill stuck processes
```bash
# Find PHP artisan processes
ps aux | grep "php.*artisan"

# Kill specific process
sudo kill -9 PID_NUMBER

# Kill all artisan processes (use carefully!)
sudo pkill -f "php.*artisan"
```

### Reset Laravel scheduler cache
```bash
cd /var/www/html/clinship_aggr
php artisan cache:clear
php artisan config:clear
php artisan schedule:clear-cache  # If available in your Laravel version
```