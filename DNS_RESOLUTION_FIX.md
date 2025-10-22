# DNS Resolution Timeout Fix - Action Plan

## 🔴 Problem Identified

**Error**: `cURL error 28: Resolving timed out after 10000 milliseconds`

**Root Cause**: DNS resolution for `api.amazon.com` is taking longer than 10 seconds (connect_timeout), causing the request to fail before even attempting to connect to the server.

**Impact**:
- Amazon API calls failing
- Order creation failures
- Token refresh failures
- Business disruption

---

## 🔍 Analysis

### Error Breakdown
```
cURL error 28: Resolving timed out after 10000 milliseconds
```

- **cURL error 28**: `CURLE_OPERATION_TIMEDOUT` - Operation timeout
- **"Resolving timed out"**: DNS resolution phase specifically
- **10000 milliseconds**: 10 seconds = `connect_timeout` configuration
- **Location**: `WebserviceController.php:1073` - Token refresh call

### Why This Happens
1. **DNS Server Issues**:
   - System DNS server is slow or unresponsive
   - Network congestion to DNS servers
   - DNS server overloaded

2. **Network Issues**:
   - Firewall blocking DNS queries
   - Network routing problems
   - ISP DNS issues

3. **System Issues**:
   - `/etc/resolv.conf` misconfigured
   - Too many DNS servers in config
   - DNS cache issues

---

## ✅ Immediate Solutions

### Solution 1: Increase DNS Resolution Timeout ⚡ QUICK FIX

Update `config/amazon.php` to separate DNS timeout from connect timeout:

```php
'api_timeouts' => [
    'connect_timeout' => env('AMAZON_CONNECT_TIMEOUT', 15),  // Increase from 10 to 15
    'request_timeout' => env('AMAZON_REQUEST_TIMEOUT', 30),
    'token_refresh_timeout' => env('AMAZON_TOKEN_TIMEOUT', 30),
],
```

### Solution 2: Configure Reliable DNS Servers 🎯 RECOMMENDED

**Edit `/etc/resolv.conf` on your server:**

```bash
# Backup current configuration
sudo cp /etc/resolv.conf /etc/resolv.conf.backup

# Edit resolv.conf
sudo nano /etc/resolv.conf
```

**Add Google DNS and Cloudflare DNS:**

```
# Google DNS (Primary)
nameserver 8.8.8.8
# Google DNS (Secondary)
nameserver 8.8.4.4
# Cloudflare DNS (Tertiary)
nameserver 1.1.1.1
```

**Make it immutable (prevent DHCP from overwriting):**

```bash
sudo chattr +i /etc/resolv.conf
```

### Solution 3: Use IP Address Resolution (Emergency Fallback)

If DNS continues to fail, you can hardcode IP addresses in `/etc/hosts`:

```bash
sudo nano /etc/hosts
```

Add:
```
# Amazon API endpoints (lookup IPs first)
# Get IPs with: nslookup api.amazon.com 8.8.8.8
54.239.28.85    api.amazon.com
# Get IPs with: nslookup sellingpartnerapi-eu.amazon.com 8.8.8.8
52.94.16.0      sellingpartnerapi-eu.amazon.com
```

**⚠️ WARNING**: IP addresses may change. This is emergency fallback only.

---

## 🛠️ Long-Term Solutions

### Solution 4: Implement DNS Health Monitoring

I've created `app/Services/DnsHealthCheck.php` that provides:

**Features**:
- Checks if Amazon hostnames can be resolved
- Tests DNS server connectivity
- Caches health status
- Generates diagnostic reports

**Usage**:

```php
$dnsCheck = new \App\Services\DnsHealthCheck();

// Check DNS health
$health = $dnsCheck->checkDnsHealth();

if (!$health['overall_healthy']) {
    Log::error("DNS issue detected", $health);
}

// Generate diagnostic report
$report = $dnsCheck->generateDiagnosticReport();
echo $report;
```

### Solution 5: Add DNS Pre-Check Before API Calls

Create a middleware or helper that checks DNS before making Amazon API calls:

```php
// In WebserviceController before Amazon API calls
$dnsCheck = new \App\Services\DnsHealthCheck();
if ($dnsCheck->isDnsIssueActive()) {
    Log::error("DNS issue detected - cannot proceed with Amazon API call");
    throw new \Exception("DNS resolution issue - please check DNS configuration");
}
```

### Solution 6: Implement Exponential Backoff with DNS Retry

Enhance Guzzle client configuration:

```php
$client = new \GuzzleHttp\Client([
    'connect_timeout' => 15,  // Increased timeout
    'timeout' => 30,
    'curl' => [
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,  // Force IPv4 (faster)
        CURLOPT_DNS_CACHE_TIMEOUT => 120,  // Cache DNS for 2 minutes
    ],
]);
```

---

## 🔬 Diagnostic Commands

### Check Current DNS Configuration

```bash
# View DNS servers
cat /etc/resolv.conf

# Test DNS resolution
nslookup api.amazon.com
nslookup sellingpartnerapi-eu.amazon.com

# Test with specific DNS server
nslookup api.amazon.com 8.8.8.8

# Measure DNS resolution time
time nslookup api.amazon.com
```

### Check DNS Server Connectivity

```bash
# Ping Google DNS
ping -c 4 8.8.8.8

# Ping Cloudflare DNS
ping -c 4 1.1.1.1

# Test DNS query time
dig api.amazon.com @8.8.8.8
```

### Check Network Issues

```bash
# Traceroute to Amazon
traceroute api.amazon.com

# MTR (better than traceroute)
mtr --report api.amazon.com

# Check if DNS port (53) is blocked
sudo nmap -sU -p 53 8.8.8.8
```

### Application-Level Diagnostics

```bash
# Run DNS health check via tinker
php artisan tinker
>>> $dns = new \App\Services\DnsHealthCheck();
>>> $health = $dns->checkDnsHealth();
>>> print_r($health);
>>> echo $dns->generateDiagnosticReport();
```

---

## 📋 Implementation Checklist

### Immediate Actions (Do Now)

- [ ] **Increase connect timeout** to 15 seconds in `config/amazon.php`
- [ ] **Clear config cache**: `php artisan config:cache`
- [ ] **Check current DNS servers**: `cat /etc/resolv.conf`
- [ ] **Test DNS resolution**: `nslookup api.amazon.com`
- [ ] **Test with Google DNS**: `nslookup api.amazon.com 8.8.8.8`

### Short-Term Actions (Next 24 Hours)

- [ ] **Configure reliable DNS servers** (Google/Cloudflare) in `/etc/resolv.conf`
- [ ] **Make `/etc/resolv.conf` immutable**: `sudo chattr +i /etc/resolv.conf`
- [ ] **Monitor logs** for DNS errors: `tail -f storage/logs/laravel.log | grep "Resolving timed out"`
- [ ] **Test Amazon API calls** manually after DNS fix
- [ ] **Document DNS server changes** in server documentation

### Long-Term Actions (Next Week)

- [ ] **Implement DNS health monitoring** command
- [ ] **Add DNS pre-checks** before critical API calls
- [ ] **Set up alerts** for DNS resolution failures
- [ ] **Review network infrastructure** with hosting provider
- [ ] **Consider local DNS caching** (dnsmasq or systemd-resolved)

---

## 🚨 Monitoring & Alerts

### Add DNS Monitoring Command

Create a command to monitor DNS health:

```bash
php artisan make:command MonitorDnsHealth
```

**Schedule it to run every 5 minutes**:

```php
// In app/Console/Kernel.php
$schedule->command('dns:monitor')
         ->everyFiveMinutes()
         ->appendOutputTo(storage_path('app/Commands_logs/dns_monitor.log'));
```

### Alert When DNS Fails

Add to monitoring command:

```php
$dnsCheck = new DnsHealthCheck();
$health = $dnsCheck->checkDnsHealth();

if (!$health['overall_healthy']) {
    // Send alert email
    Mail::to('it@asnmcare.com')->send(new DnsIssueAlert($health));
}
```

---

## 🔧 Server-Level Fixes

### Option 1: Use Systemd-Resolved (Modern Linux)

```bash
# Check if systemd-resolved is running
systemctl status systemd-resolved

# Configure DNS servers
sudo nano /etc/systemd/resolved.conf
```

Add:
```
[Resolve]
DNS=8.8.8.8 8.8.4.4 1.1.1.1
FallbackDNS=9.9.9.9
```

```bash
# Restart service
sudo systemctl restart systemd-resolved

# Verify
resolvectl status
```

### Option 2: Install dnsmasq (DNS Cache)

```bash
# Install dnsmasq
sudo apt-get install dnsmasq

# Configure upstream DNS
sudo nano /etc/dnsmasq.conf
```

Add:
```
server=8.8.8.8
server=8.8.4.4
cache-size=1000
```

```bash
# Start service
sudo systemctl start dnsmasq
sudo systemctl enable dnsmasq

# Point system to local DNS cache
echo "nameserver 127.0.0.1" | sudo tee /etc/resolv.conf
sudo chattr +i /etc/resolv.conf
```

### Option 3: Increase System DNS Timeout

Edit `/etc/nsswitch.conf`:

```bash
sudo nano /etc/nsswitch.conf
```

Change:
```
hosts: files dns
```

To:
```
hosts: files dns [TIMEOUT=2]
```

---

## 📊 Expected Results After Fix

### Before Fix
```
[ERROR] cURL error 28: Resolving timed out after 10000 milliseconds
- DNS resolution: 10+ seconds (timeout)
- Success rate: < 50%
```

### After Fix
```
[INFO] DNS resolution successful
- DNS resolution: < 100ms
- Success rate: > 99%
```

---

## 🆘 Emergency Workaround

If DNS issues persist and business is impacted:

**1. Increase timeout drastically** (temporary):

```php
// In .env
AMAZON_CONNECT_TIMEOUT=30
AMAZON_REQUEST_TIMEOUT=60
AMAZON_TOKEN_TIMEOUT=60
```

```bash
php artisan config:cache
```

**2. Add hosts file entries** (temporary):

```bash
# Get current IPs
nslookup api.amazon.com 8.8.8.8
nslookup sellingpartnerapi-eu.amazon.com 8.8.8.8

# Add to /etc/hosts
sudo nano /etc/hosts
```

**3. Contact hosting provider**:

- Report DNS resolution issues
- Request DNS server review
- Check if firewall is blocking port 53
- Verify network routing

---

## 📞 Who to Contact

### Internal Team
- **IT Team**: it@asnmcare.com
- **DevOps**: (if applicable)

### External Support
- **Hosting Provider**: Contact support about DNS issues
- **ISP**: If using dedicated server, contact ISP
- **Amazon SP-API Support**: Report if issue persists after DNS fix

---

## 📝 Prevention Measures

1. **Use Reliable DNS Servers**: Always use Google (8.8.8.8) or Cloudflare (1.1.1.1)
2. **Monitor DNS Health**: Implement automated DNS monitoring
3. **Set Appropriate Timeouts**: 15s for connect, 30s for request
4. **Enable DNS Caching**: Use dnsmasq or systemd-resolved
5. **Implement Retry Logic**: Retry with exponential backoff on DNS failures
6. **Alert on DNS Issues**: Email alerts when DNS resolution fails
7. **Document DNS Config**: Keep DNS configuration documented
8. **Regular Testing**: Test DNS resolution in monitoring scripts

---

## ✅ Success Criteria

The DNS issue is resolved when:

1. ✅ `nslookup api.amazon.co.uk` returns IP in < 100ms
2. ✅ `nslookup sellingpartnerapi-eu.amazon.com` returns IP in < 100ms
3. ✅ Amazon API calls succeed without timeout errors
4. ✅ No "Resolving timed out" errors in logs
5. ✅ DNS health check reports "HEALTHY"
6. ✅ Order creation success rate > 99%

---

**Priority**: 🔴 CRITICAL - Immediate action required

**Estimated Fix Time**: 15-30 minutes for DNS server configuration

**Impact After Fix**: Immediate improvement in API call success rate

---

For questions or assistance, contact: it@asnmcare.com
