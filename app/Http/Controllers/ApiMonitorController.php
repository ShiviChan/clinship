<?php

namespace App\Http\Controllers;

use App\Services\AmazonApiService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ApiMonitorController extends Controller
{
    protected $amazonApiService;
    
    public function __construct(AmazonApiService $amazonApiService)
    {
        $this->amazonApiService = $amazonApiService;
    }
    
    /**
     * Get Amazon API status including rate limiter and token information
     */
    public function amazonApiStatus(Request $request): JsonResponse
    {
        try {
            $status = $this->amazonApiService->getApiStatus();
            
            return response()->json([
                'success' => true,
                'message' => 'Amazon API status retrieved successfully',
                'data' => $status,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve Amazon API status',
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString()
            ], 500);
        }
    }
    
    /**
     * Reset Amazon API rate limiter (for emergency use)
     */
    public function resetAmazonRateLimiter(Request $request): JsonResponse
    {
        try {
            // Simple API key check for security
            if ($request->header('X-Admin-Key') !== env('API_MONITOR_ADMIN_KEY', 'admin-key-here')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 401);
            }
            
            $this->amazonApiService->resetRateLimiter();
            
            return response()->json([
                'success' => true,
                'message' => 'Amazon API rate limiter reset successfully',
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reset Amazon API rate limiter',
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString()
            ], 500);
        }
    }
}