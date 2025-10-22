# Production Server Cron Setup Guide

## Overview
This guide ensures that Laravel's scheduled tasks run properly on your production server. The current application has several scheduled tasks that need to run every 5 minutes.

## Current Scheduled Tasks (Every 5 Minutes)
- Amazon shipment tracking (`amazon:track-shipments`)
- Amazon order resync (currently commented out)

## 1. Server-Level Cron Setup

### For Ubuntu/Debian Servers:

```bash
# 1. SSH into your production server
ssh your-server-user@your-server-ip

# 2. Open crontab for editing
crontab -e

# 3. Add this line to run Laravel scheduler every minute:
* * * * * cd /path/to/your/laravel/project && /usr/bin/php artisan schedule:run >> /dev/null 2>&1

# Example with actual paths:
* * * * * cd /var/www/html/clinship_aggr && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

### For CentOS/RHEL Servers:

```bash
# 1. SSH into your production server
ssh your-server-user@your-server-ip

# 2. Open crontab for editing
crontab -e

# 3. Add the same cron entry
* * * * * cd /path/to/your/laravel/project && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

### Alternative: Using www-data user (Recommended)

```bash
# Edit crontab for www-data user (web server user)
sudo crontab -u www-data -e

# Add the cron entry
* * * * * cd /var/www/html/clinship_aggr && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

## 2. Find Correct Paths on Your Server

### Find PHP Path:
```bash
which php
# or
whereis php
# Common paths: /usr/bin/php, /usr/local/bin/php, /opt/php/bin/php
```

### Find Project Path:
```bash
# Usually in one of these locations:
# /var/www/html/clinship_aggr
# /home/username/clinship_aggr
# /opt/lampp/htdocs/clinship_aggr
```

## 3. Enhanced Cron Entry with Logging

For production, use this enhanced version with proper logging:

```bash
# Enhanced cron entry with logging and error handling
* * * * * cd /var/www/html/clinship_aggr && /usr/bin/php artisan schedule:run >> /var/log/laravel-scheduler.log 2>&1

# Or with date stamps
* * * * * cd /var/www/html/clinship_aggr && echo "$(date): Running scheduler" >> /var/log/laravel-scheduler.log && /usr/bin/php artisan schedule:run >> /var/log/laravel-scheduler.log 2>&1
```

## 4. Docker/Container Deployment

### If using Docker Compose:

Add this to your `docker-compose.yml`:

```yaml
services:
  scheduler:
    build: .
    volumes:
      - .:/var/www/html
    command: php artisan schedule:work
    depends_on:
      - app
      - db
```

### Or add cron to your Dockerfile:

```dockerfile
# Install cron
RUN apt-get update && apt-get install -y cron

# Add crontab file
COPY crontab /etc/cron.d/laravel-scheduler
RUN chmod 0644 /etc/cron.d/laravel-scheduler
RUN crontab /etc/cron.d/laravel-scheduler

# Start cron service
CMD cron && php-fpm
```

Create a `crontab` file:
```
* * * * * cd /var/www/html && php artisan schedule:run >> /var/log/cron.log 2>&1
```

## 5. Verification Steps

### Test Laravel Scheduler:
```bash
# SSH into server and test manually
cd /var/www/html/clinship_aggr
php artisan schedule:run

# Check if commands are listed
php artisan schedule:list
```

### Monitor Cron Execution:
```bash
# Check system cron logs
sudo tail -f /var/log/cron.log

# Check Laravel scheduler logs
tail -f /var/log/laravel-scheduler.log

# Check application-specific logs
tail -f storage/logs/laravel.log
```

## 6. Common Production Issues & Solutions

### Issue 1: Permission Problems
```bash
# Fix permissions
sudo chown -R www-data:www-data /var/www/html/clinship_aggr
sudo chmod -R 755 /var/www/html/clinship_aggr
sudo chmod -R 777 /var/www/html/clinship_aggr/storage
sudo chmod -R 777 /var/www/html/clinship_aggr/bootstrap/cache
```

### Issue 2: Environment Variables
```bash
# Ensure .env file exists and has correct values
cd /var/www/html/clinship_aggr
ls -la .env
```

### Issue 3: PHP Extensions
```bash
# Check required extensions are installed
php -m | grep -E "(mysql|pdo|curl|json|mbstring)"
```

### Issue 4: Timezone Issues
```bash
# Check server timezone
timedatectl status
# or
date

# Set timezone if needed
sudo timedatectl set-timezone Asia/Kolkata
```

## 7. Monitoring & Alerting

### Create a monitoring script:
```bash
#!/bin/bash
# File: /usr/local/bin/check-laravel-scheduler.sh

LOG_FILE="/var/log/laravel-scheduler.log"
LAST_RUN=$(tail -1 $LOG_FILE | cut -d' ' -f1-2)
CURRENT_TIME=$(date "+%Y-%m-%d %H:%M")

# Check if scheduler ran in last 2 minutes
if [[ $(date -d "$CURRENT_TIME" +%s) -gt $(date -d "$LAST_RUN + 2 minutes" +%s) ]]; then
    echo "Laravel scheduler appears to be stuck!"
    # Send alert email or notification
fi
```

### Add to crontab to run every 5 minutes:
```bash
*/5 * * * * /usr/local/bin/check-laravel-scheduler.sh
```

## 8. Testing Commands

### Test specific commands:
```bash
# Test the 5-minute commands specifically
php artisan amazon:track-shipments
php artisan webhook:monitor-failures
```

### Test with verbose output:
```bash
php artisan schedule:run -v
```

## 9. Production Checklist

- [ ] SSH access to production server
- [ ] Correct PHP path identified
- [ ] Correct project path identified
- [ ] Crontab entry added
- [ ] Permissions set correctly
- [ ] .env file configured
- [ ] Database connection working
- [ ] Storage directories writable
- [ ] Logs directory accessible
- [ ] Test scheduler manually
- [ ] Monitor logs for execution
- [ ] Set up alerting (optional)

## 10. Specific Configuration for Your Application

Based on your current `Kernel.php`, these tasks will run every 5 minutes once cron is set up:

1. **Amazon Tracking** (`amazon:track-shipments`) - Every 5 minutes
2. **Webhook Monitoring** (`webhook:monitor-failures`) - Every 10 minutes
3. **Stale Orders Monitor** (`orders:monitor-stale`) - Every hour

Make sure your production server can:
- Connect to Amazon tracking APIs
- Access your database
- Write to log files in `storage/app/Commands_logs/`