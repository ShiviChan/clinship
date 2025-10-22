# Amazon Access Token Fix - Summary

## Issue Description
The application was experiencing 401/403 Unauthorized errors when making API calls to Amazon Selling Partner API:
```
production.ERROR: Failed to process order: Client error: POST https://sellingpartnerapi-eu.amazon.com/shipping/v2/oneClickShipment resulted in a 403 Forbidden response:
{
  "errors": [
    {
      "code": "Unauthorized",
      "message": "Access to requested resource is denied.",
      "details": "..."
    }
  ]
}
```

## Root Causes Identified

1. **Inconsistent Token Endpoint URLs**: Different files were using different Amazon token API endpoints:
   - `WebserviceController.php` was using `https://api.amazon.co.uk/auth/o2/token`  
   - `FetchAmazonShipmentStatus.php` was using `https://api.amazon.com/auth/o2/token`

2. **Missing Required Headers**: The token requests were missing the required `Content-Type: application/x-www-form-urlencoded` header

3. **Poor Token Caching Strategy**: 
   - Simple cache key `amazon_access_token` without expiry management
   - No proactive token refresh (tokens were only refreshed after they expired)
   - Cache was set for 59 minutes but tokens expire in 60 minutes, causing race conditions

4. **Inadequate Error Handling**: Limited error handling and logging for token request failures

## Changes Made

### 1. WebserviceController.php
- **Fixed token endpoint URL** to use consistent `https://api.amazon.com/auth/o2/token`
- **Added required headers**: `Content-Type: application/x-www-form-urlencoded` and `Accept: application/json`
- **Improved caching strategy**: 
  - Changed from simple `amazon_access_token` to `amazon_access_token_data` with expiry information
  - Implemented proactive refresh (refresh 5 minutes before expiry)
  - Cache tokens for 55 minutes to ensure 5-minute buffer before expiry
- **Enhanced error handling**: Better status code checking, JSON validation, and error reporting
- **Updated both methods**: `getAccessToken()` and `getAmazonAccessToken()`

### 2. ProcessAmazonWebhook.php  
- **Fixed token endpoint URL** to use consistent `https://api.amazon.com/auth/o2/token`
- **Added required headers**: `Content-Type: application/x-www-form-urlencoded` and `Accept: application/json`
- **Updated caching strategy**: 
  - Changed to use `amazon_access_token_data` with expiry tracking
  - Implemented proactive refresh logic
- **Improved error handling**: Better status code validation and response parsing

### 3. Token Management Strategy
- **Unified cache key**: All components now use `amazon_access_token_data` 
- **Expiry tracking**: Store token with `expires_at` timestamp for better management
- **Proactive refresh**: Refresh tokens 5 minutes before expiry to prevent 403 errors
- **Consistent URL**: All components use `https://api.amazon.com/auth/o2/token`

## Testing Results

✅ **Access Token Generation Test**: Successfully obtained fresh access token
✅ **API Authentication Test**: Confirmed 400 response for invalid tracking ID (authentication passed)
✅ **Shipment Creation Test**: Successfully created shipment with 200 response

## Files Modified

1. `/app/Http/Controllers/WebserviceController.php`
   - Fixed `getAccessToken()` method
   - Fixed `getAmazonAccessToken()` method

2. `/app/Jobs/ProcessAmazonWebhook.php`
   - Fixed `getAccessToken()` method

## Configuration Used

The following Amazon API credentials are configured in `.env`:
- `AMAZON_REFRESH_TOKEN`: Long-term refresh token for obtaining access tokens
- `AMAZON_CLIENT_ID`: Amazon application client ID  
- `AMAZON_CLIENT_SECRET`: Amazon application client secret

## Impact

- **Resolved 401/403 errors**: API calls now authenticate successfully
- **Improved reliability**: Proactive token refresh prevents authentication failures
- **Better error handling**: More detailed error reporting for troubleshooting
- **Consistent behavior**: All components use same token management strategy

## Recommendations

1. **Monitor token refresh logs** to ensure proactive refresh is working correctly
2. **Set up alerts** for token refresh failures to catch authentication issues early
3. **Consider implementing token refresh retries** for additional resilience
4. **Review other API integrations** to ensure they follow similar patterns

## Next Steps

The access token issue has been resolved. The application should now successfully authenticate with Amazon Selling Partner API and process orders without 401/403 errors.