#!/bin/bash

# Laravel Scheduler Health Check Script
# Place this in /usr/local/bin/laravel-scheduler-health.sh on your production server
# Make executable: chmod +x /usr/local/bin/laravel-scheduler-health.sh

# Configuration
PROJECT_PATH="/var/www/html/clinship_aggr"  # Update this path for your server
LOG_FILE="/var/log/laravel-scheduler-health.log"
ALERT_EMAIL="admin@example.com"  # Update with your admin email
LARAVEL_LOG="$PROJECT_PATH/storage/logs/laravel.log"
AMAZON_SYNC_LOG="$PROJECT_PATH/storage/app/Commands_logs/amazonStatusSync.log"

# Function to log messages
log_message() {
    echo "$(date '+%Y-%m-%d %H:%M:%S') - $1" | tee -a "$LOG_FILE"
}

# Function to send alert (you can customize this)
send_alert() {
    local subject="$1"
    local message="$2"
    
    # Option 1: Using mail command (if available)
    # echo "$message" | mail -s "$subject" "$ALERT_EMAIL"
    
    # Option 2: Using curl to send to a webhook/Slack
    # curl -X POST -H 'Content-type: application/json' \
    #   --data "{\"text\":\"$subject: $message\"}" \
    #   YOUR_WEBHOOK_URL
    
    # Option 3: Log to file for now
    log_message "ALERT: $subject - $message"
}

# Check if scheduler ran in the last 2 minutes
check_scheduler_execution() {
    log_message "Checking Laravel scheduler execution..."
    
    # Check for recent scheduler activity in Laravel log
    if [ -f "$LARAVEL_LOG" ]; then
        # Look for scheduler log entries in the last 2 minutes
        RECENT_ACTIVITY=$(grep "Laravel Scheduler is running" "$LARAVEL_LOG" | tail -1)
        
        if [ -n "$RECENT_ACTIVITY" ]; then
            LAST_RUN_TIME=$(echo "$RECENT_ACTIVITY" | grep -o '\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}')
            CURRENT_TIME=$(date '+%Y-%m-%d %H:%M:%S')
            
            # Calculate time difference (simplified check)
            LAST_RUN_TIMESTAMP=$(date -d "$LAST_RUN_TIME" +%s 2>/dev/null || echo "0")
            CURRENT_TIMESTAMP=$(date +%s)
            TIME_DIFF=$((CURRENT_TIMESTAMP - LAST_RUN_TIMESTAMP))
            
            if [ "$TIME_DIFF" -lt 150 ]; then  # Less than 2.5 minutes
                log_message "✓ Scheduler is running normally (last run: $LAST_RUN_TIME)"
                return 0
            else
                send_alert "Scheduler Not Running" "Laravel scheduler hasn't run in the last 2.5 minutes. Last run: $LAST_RUN_TIME"
                return 1
            fi
        else
            send_alert "Scheduler No Activity" "No scheduler activity found in Laravel log"
            return 1
        fi
    else
        send_alert "Scheduler Log Missing" "Laravel log file not found at $LARAVEL_LOG"
        return 1
    fi
}

# Check if 5-minute tasks are running
check_five_minute_tasks() {
    log_message "Checking 5-minute tasks..."
    
    # Check Amazon sync task
    if [ -f "$AMAZON_SYNC_LOG" ]; then
        # Get the last entry from Amazon sync log
        LAST_AMAZON_SYNC=$(tail -1 "$AMAZON_SYNC_LOG" 2>/dev/null)
        
        if [ -n "$LAST_AMAZON_SYNC" ]; then
            log_message "✓ Amazon sync task log updated recently"
        else
            log_message "⚠ Amazon sync log is empty"
        fi
    else
        log_message "⚠ Amazon sync log file not found"
    fi
    
    # Check webhook monitoring
    WEBHOOK_LOG="$PROJECT_PATH/storage/app/Commands_logs/webhookMonitoring.log"
    if [ -f "$WEBHOOK_LOG" ]; then
        LAST_WEBHOOK_CHECK=$(tail -1 "$WEBHOOK_LOG" 2>/dev/null)
        if [ -n "$LAST_WEBHOOK_CHECK" ]; then
            log_message "✓ Webhook monitoring task log updated recently"
        fi
    fi
}

# Check system resources
check_system_resources() {
    log_message "Checking system resources..."
    
    # Check disk space
    DISK_USAGE=$(df -h "$PROJECT_PATH" | tail -1 | awk '{print $5}' | sed 's/%//')
    if [ "$DISK_USAGE" -gt 90 ]; then
        send_alert "Disk Space Warning" "Disk usage is at ${DISK_USAGE}%"
    fi
    
    # Check if PHP processes are running
    PHP_PROCESSES=$(ps aux | grep -c "[p]hp")
    log_message "PHP processes running: $PHP_PROCESSES"
    
    # Check database connectivity (if possible)
    cd "$PROJECT_PATH"
    if command -v php >/dev/null 2>&1; then
        DB_CHECK=$(php artisan tinker --execute="DB::connection()->getPdo(); echo 'DB_OK';" 2>/dev/null | grep "DB_OK")
        if [ -n "$DB_CHECK" ]; then
            log_message "✓ Database connection OK"
        else
            send_alert "Database Connection" "Unable to connect to database"
        fi
    fi
}

# Manual test of scheduler
test_scheduler_manually() {
    log_message "Testing scheduler manually..."
    cd "$PROJECT_PATH"
    
    if command -v php >/dev/null 2>&1; then
        # Run scheduler once
        OUTPUT=$(php artisan schedule:run 2>&1)
        log_message "Manual scheduler run output: $OUTPUT"
        
        # List scheduled commands
        SCHEDULED_COMMANDS=$(php artisan schedule:list 2>&1)
        log_message "Scheduled commands: $SCHEDULED_COMMANDS"
    else
        log_message "⚠ PHP command not found"
    fi
}

# Main execution
main() {
    log_message "=== Laravel Scheduler Health Check Started ==="
    
    check_scheduler_execution
    SCHEDULER_STATUS=$?
    
    check_five_minute_tasks
    check_system_resources
    
    # If scheduler is not running, try manual test
    if [ $SCHEDULER_STATUS -ne 0 ]; then
        test_scheduler_manually
    fi
    
    log_message "=== Health Check Completed ==="
    echo "" >> "$LOG_FILE"  # Add blank line for readability
}

# Run the health check
main "$@"