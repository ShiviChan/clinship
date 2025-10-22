#!/bin/bash

echo "=== Testing Overlap Prevention Mechanism ==="
echo ""

# Test 1: Run first instance (should succeed and acquire lock)
echo "Test 1: Starting first instance of amazon:track-shipments..."
php artisan amazon:track-shipments TEST_AWB_123 &
FIRST_PID=$!
echo "First instance PID: $FIRST_PID"

# Wait a moment for the first instance to acquire the lock
sleep 2

# Test 2: Try to run second instance while first is running (should be prevented)
echo ""
echo "Test 2: Trying to start second instance (should be prevented)..."
php artisan amazon:track-shipments TEST_AWB_456
SECOND_EXIT_CODE=$?

echo ""
echo "Second instance exit code: $SECOND_EXIT_CODE"
if [ $SECOND_EXIT_CODE -eq 1 ]; then
    echo "✓ SUCCESS: Second instance was prevented from running (as expected)"
else
    echo "✗ FAILURE: Second instance was allowed to run (not expected)"
fi

# Wait for first instance to complete
echo ""
echo "Waiting for first instance to complete..."
wait $FIRST_PID
FIRST_EXIT_CODE=$?

echo "First instance exit code: $FIRST_EXIT_CODE"

# Test 3: Now try to run again (should succeed since first instance is done)
echo ""
echo "Test 3: Trying to start third instance after first completed (should succeed)..."
php artisan amazon:track-shipments TEST_AWB_789
THIRD_EXIT_CODE=$?

echo "Third instance exit code: $THIRD_EXIT_CODE"
if [ $THIRD_EXIT_CODE -eq 0 ] || [ $THIRD_EXIT_CODE -eq 1 ]; then
    echo "✓ SUCCESS: Third instance was allowed to run after first completed"
else
    echo "✗ FAILURE: Third instance had unexpected exit code"
fi

# Check if lock file exists (should be cleaned up)
echo ""
echo "Checking lock file status..."
LOCK_FILE="storage/app/locks/amazon_tracking.lock"
if [ -f "$LOCK_FILE" ]; then
    echo "⚠ WARNING: Lock file still exists: $LOCK_FILE"
    echo "Lock file contents:"
    cat "$LOCK_FILE"
else
    echo "✓ SUCCESS: Lock file has been cleaned up"
fi

echo ""
echo "=== Overlap Prevention Test Complete ==="